<?php
require_once __DIR__ . '/../includes/layout.php';
$admin = require_admin();
$cycle = get_active_cycle();
if (!$cycle) { admin_header('Record Payment'); echo '<div class="card">No active cycle.</div>'; admin_footer(); exit; }
$cycleId = (int) $cycle['id'];

$selectedMemberId = (int) ($_GET['member_id'] ?? $_POST['member_id'] ?? 0);
$amountInput = trim($_POST['amount'] ?? $_GET['amount'] ?? '');
$paymentDate = $_POST['payment_date'] ?? current_date();

$selectedMember = $selectedMemberId ? db_fetch_one("SELECT * FROM members WHERE id = ?", 'i', [$selectedMemberId]) : null;

$errors = [];
$preview = null;

// Auto-fill the amount based on the member's specific weekly amount
$amountPrefill = $amountInput;
if ($amountPrefill === '' && $selectedMember && empty($_POST['confirm'])) {
    $amountPrefill = $selectedMember['weekly_amount'];
}

if (($selectedMemberId > 0) && ($amountInput !== '') && empty($_POST['confirm'])) {
    $cents = money_to_cents($amountInput);
    if ($cents <= 0) {
        $errors[] = 'Amount must be greater than zero.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $paymentDate)) {
        $errors[] = 'Invalid payment date.';
    } else {
        $preview = preview_allocation($selectedMemberId, $cycleId, $cents, $paymentDate);
    }
}

if (!empty($_POST['confirm']) && $selectedMemberId > 0 && $amountInput !== '') {
    $cents = money_to_cents($amountInput);
    if ($cents <= 0) {
        $errors[] = 'Amount must be greater than zero.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $paymentDate)) {
        $errors[] = 'Invalid payment date.';
    } else {
        $conn = db();
        try {
            $conn->begin_transaction();
            db_exec(
                "INSERT INTO payment_transactions
                 (cycle_id, member_id, amount_received, payment_date, recorded_by, status)
                 VALUES (?, ?, ?, ?, ?, 'valid')",
                'iissi',
                [$cycleId, $selectedMemberId, cents_to_money($cents), $paymentDate, (int)$admin['id']]
            );
            $txId = db_last_id();
            $allocated = auto_allocate_payment($txId, $selectedMemberId, $cycleId, $cents, $paymentDate);
            $credit = $cents - $allocated;
            $conn->commit();
            flash('success', sprintf(
                'Payment recorded: %s. Allocated: %s. %s',
                format_money($cents), format_money($allocated),
                $credit > 0 ? 'Credit: ' . format_money($credit) : ''
            ));
            redirect('payments.php');
        } catch (Throwable $ex) {
            $conn->rollback();
            $errors[] = 'Failed to save payment: ' . $ex->getMessage();
        }
    }
}

$showPreview = ($preview && $selectedMember);

admin_header('Record Payment');
?>

<style>
    .info-toggle-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: var(--gray-100);
        color: var(--gray-600);
        font-size: 0.75rem;
        font-weight: bold;
        cursor: pointer;
        border: 1px solid var(--gray-200);
        transition: all 0.2s ease;
        vertical-align: middle;
        margin-left: var(--sp-2);
    }
    .info-toggle-btn:hover {
        background: var(--navy-3);
        color: var(--navy);
    }
    .info-content {
        display: none;
        margin-top: var(--sp-3);
        margin-bottom: var(--sp-4);
        padding: var(--sp-3) var(--sp-4);
        background: var(--gray-50);
        border-left: 3px solid var(--navy-2);
        border-radius: 0 var(--radius) var(--radius) 0;
        font-size: 0.875rem;
        color: var(--gray-600);
        animation: fadeIn 0.2s ease;
    }
    .info-content.is-visible {
        display: block;
    }
    .combobox-wrap {
        position: relative;
    }
</style>

<div class="card">
    <div style="display: flex; align-items: center; margin-bottom: var(--sp-2);">
        <h2 style="margin: 0;">Record a Payment</h2>
        <button type="button" class="info-toggle-btn" onclick="toggleInfo('info-payment')" title="How this works">i</button>
    </div>

    <div id="info-payment" class="info-content">
        Enter the amount received. The system spreads it across the member's unpaid weeks,
        oldest first — including future weeks (that becomes a prepayment). Anything beyond the cycle's remaining
        weeks stays as credit.
    </div>

    <?php foreach ($errors as $err): ?>
        <div class="flash flash-error" style="margin-bottom: var(--sp-3);"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" action="payments.php">
        <div class="form-row combobox-wrap">
            <label for="member-search">Member</label>
            <input type="text" id="member-search"
                   placeholder="Start typing a name…"
                   value="<?= (!$showPreview && $selectedMember) ? e($selectedMember['full_name']) : '' ?>"
                   autocomplete="off">
            <input type="hidden" id="member_id" name="member_id"
                   value="<?= (!$showPreview && $selectedMemberId) ? $selectedMemberId : '' ?>">
            <div id="member-search-results" class="combobox-dropdown"></div>
        </div>

        <div class="form-row">
            <label for="amount">Amount received (₦)</label>
            <input type="number" step="1" min="1" name="amount" id="amount" inputmode="numeric"
                placeholder="e.g. 200" value="<?= $showPreview ? '' : e($amountPrefill) ?>" required>
            <?php if (!$showPreview && $selectedMember): ?>
                <small class="text-muted">
                    Pre-filled with member's weekly amount (<?= e(format_money_short(money_to_cents($selectedMember['weekly_amount']))) ?>).
                    Change it for partial or extra payments.
                </small>
            <?php endif; ?>
        </div>
        <div class="form-row">
            <label for="payment_date">Date received</label>
            <input type="date" name="payment_date" id="payment_date" value="<?= e($paymentDate) ?>" required>
            <small class="text-muted">Use the actual date the money was received. Past dates are fine for backfilling.</small>
        </div>
        <button type="submit" class="btn btn-lg mt-3">Preview allocation</button>
    </form>
</div>

<?php if ($showPreview): ?>
    <div class="card" style="margin-top: var(--sp-4);">
        <h3>Preview for <?= e($selectedMember['full_name']) ?></h3>
        <p class="text-muted">
            <strong><?= e(format_money(money_to_cents($amountInput))) ?></strong> received on
            <strong><?= e(format_date($paymentDate)) ?></strong>
            · allocated <strong><?= e(format_money($preview['allocated_cents'])) ?></strong>
            · credit <strong><?= e(format_money($preview['credit_cents'])) ?></strong>
        </p>

        <?php if (empty($preview['plan'])): ?>
            <p class="text-muted">Nothing to allocate — either all weeks are paid or no eligible weeks remain.</p>
        <?php else: ?>
            <div class="preview-list">
                <?php foreach ($preview['plan'] as $row):
                    $w = $row['week'];
                    $cellClass = 'cell-' . str_replace('_', '-', $row['will_be'] === 'partial' ? 'partially_paid' : $row['will_be']);
                    $sym = ['paid'=>'✓','prepaid'=>'✓','partial'=>'◐'][$row['will_be']] ?? '?';
                ?>
                    <div class="preview-row">
                        <div>
                            <strong>Week <?= (int)$w['week_number'] ?></strong>
                            · <?= e(format_week_range($w['start_date'], $w['end_date'])) ?>
                        </div>
                        <div style="display:flex; align-items:center; gap: var(--sp-3);">
                            <span class="mono">+<?= e(format_money_short($row['allocate_cents'])) ?></span>
                            <span class="cell <?= $cellClass ?>"><?= $sym ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if ($preview['credit_cents'] > 0): ?>
                <p><strong>Credit:</strong> <?= e(format_money($preview['credit_cents'])) ?>
                    will remain unallocated.</p>
            <?php endif; ?>
        <?php endif; ?>

        <form method="post" action="payments.php" style="margin-top: var(--sp-4);">
            <input type="hidden" name="member_id" value="<?= (int)$selectedMemberId ?>">
            <input type="hidden" name="amount" value="<?= e($amountInput) ?>">
            <input type="hidden" name="payment_date" value="<?= e($paymentDate) ?>">
            <input type="hidden" name="confirm" value="1">
            <div class="modal-actions">
                <a href="payments.php" class="btn btn-ghost">Cancel</a>
                <button type="submit" class="btn btn-success">Confirm &amp; save</button>
            </div>
        </form>
    </div>
<?php endif; ?>

<script src="../assets/js/search.js"></script>
<script>
    function toggleInfo(id) {
        var el = document.getElementById(id);
        if (el) {
            el.classList.toggle('is-visible');
        }
    }

    LiveSearch.attach({
        input:    '#member-search',
        results:  '#member-search-results',
        endpoint: '../api/search-members.php',
        mode:     'combobox',
        hidden:   '#member_id',
        scope:    'admin'
    });
</script>
<?php admin_footer(); ?>