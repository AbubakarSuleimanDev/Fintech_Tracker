<?php
require_once __DIR__ . '/../includes/layout.php';
$admin = require_admin();
$cycle = get_active_cycle();
$errors = [];

// Payment configuration uses the existing system_settings table as its only source of truth.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];
$paymentSettings = get_payment_settings();
$paymentForm = $paymentSettings;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_payment_settings') {
    $submittedToken = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($csrfToken, $submittedToken)) {
        $errors[] = 'Your session security check failed. Refresh the page and try again.';
    } else {
        $bankName = trim((string) ($_POST['bank_name'] ?? ''));
        $accountName = trim((string) ($_POST['account_name'] ?? ''));
        $accountNumberInput = trim((string) ($_POST['account_number'] ?? ''));
        $phoneInput = trim((string) ($_POST['treasurer_whatsapp'] ?? ''));
        $enabled = isset($_POST['payment_details_enabled']) ? '1' : '0';

        $paymentForm = [
            'bank_name' => $bankName,
            'account_name' => $accountName,
            'account_number' => $accountNumberInput,
            'treasurer_whatsapp' => $phoneInput,
            'payment_details_enabled' => $enabled,
        ];

        if ($bankName === '') $errors[] = 'Bank name is required.';
        elseif (mb_strlen($bankName) > 120) $errors[] = 'Bank name must not exceed 120 characters.';

        if ($accountName === '') $errors[] = 'Account name is required.';
        elseif (mb_strlen($accountName) > 160) $errors[] = 'Account name must not exceed 160 characters.';

        // Keep the account number as a string so leading zeroes are preserved.
        $accountNumber = preg_replace('/[\s-]+/', '', $accountNumberInput);
        if ($accountNumber === '' || !preg_match('/^\d{5,34}$/', $accountNumber)) {
            $errors[] = 'Enter an account number containing 5 to 34 digits. Leading zeroes are preserved.';
        }

        // Store an international number in +E.164 form; wa.me uses its digits-only equivalent.
        $phoneDigits = preg_replace('/[\s().-]+/', '', $phoneInput);
        if (strpos($phoneDigits, '00') === 0) $phoneDigits = '+' . substr($phoneDigits, 2);
        if (!preg_match('/^\+?[1-9]\d{7,14}$/', $phoneDigits)) {
            $errors[] = 'Enter a valid international WhatsApp number, including its country code (for example, +234...).';
        } else {
            $phoneDigits = '+' . ltrim($phoneDigits, '+');
        }

        if (!$errors) {
            $conn = db();
            try {
                $conn->begin_transaction();
                $values = [
                    'payment.bank_name' => $bankName,
                    'payment.account_name' => $accountName,
                    'payment.account_number' => $accountNumber,
                    'payment.treasurer_whatsapp' => $phoneDigits,
                    'payment.details_enabled' => $enabled,
                ];

                foreach ($values as $key => $value) {
                    db_exec(
                        "INSERT INTO system_settings (setting_key, setting_value, updated_by)
                         VALUES (?, ?, ?)
                         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)",
                        'ssi', [$key, $value, (int) $admin['id']]
                    );
                }

                db_exec(
                    "INSERT INTO audit_logs (administrator_id, action, entity_type, entity_id, description)
                     VALUES (?, 'payment_settings_updated', 'system_settings', NULL, ?)",
                    'is',
                    [(int) $admin['id'], 'Updated organisation payment details; Pay Now is ' . ($enabled === '1' ? 'enabled' : 'disabled') . '.']
                );
                $conn->commit();
                flash('success', 'Payment settings saved successfully.');
                redirect('settings.php#payment-settings');
            } catch (Throwable $ex) {
                $conn->rollback();
                error_log('Payment settings update failed: ' . $ex->getMessage());
                $errors[] = 'Payment settings could not be saved. Please try again.';
            }
        }
    }
}

// --- Change password ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_password') {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $row = db_fetch_one("SELECT password_hash FROM administrators WHERE id = ?", 'i', [(int)$admin['id']]);
    if (!password_verify($current, $row['password_hash'])) {
        $errors[] = 'Current password is incorrect.';
    } elseif (strlen($new) < PASSWORD_MIN_LENGTH) {
        $errors[] = 'New password must be at least ' . PASSWORD_MIN_LENGTH . ' characters.';
    } elseif ($new !== $confirm) {
        $errors[] = 'New passwords do not match.';
    } else {
        db_exec("UPDATE administrators SET password_hash = ? WHERE id = ?",
                'si', [password_hash($new, PASSWORD_BCRYPT), (int)$admin['id']]);
        flash('success', 'Password updated.');
        redirect('settings.php');
    }
}

// --- Reset cycle (3-layer) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset_cycle') {
    if (!$cycle) {
        $errors[] = 'No active cycle to reset.';
    } elseif (!reset_gate_open((int)$cycle['id'])) {
        $errors[] = 'Reset is only available after the cycle end date (' . format_date($cycle['end_date']) . ').';
    } else {
        $typed = $_POST['typed_confirm'] ?? '';
        $pwd   = $_POST['admin_password'] ?? '';
        $newStart = $_POST['new_start'] ?? '';
        $newEnd   = $_POST['new_end'] ?? '';
        $newAmount = $_POST['new_amount'] ?? '';

        if ($typed !== 'RESET CYCLE') $errors[] = 'Type exactly "RESET CYCLE" to confirm.';
        $adminRow = db_fetch_one("SELECT password_hash FROM administrators WHERE id = ?", 'i', [(int)$admin['id']]);
        if (!password_verify($pwd, $adminRow['password_hash'])) $errors[] = 'Administrator password is incorrect.';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $newStart)) $errors[] = 'New cycle start date is invalid.';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $newEnd))   $errors[] = 'New cycle end date is invalid.';
        if (strtotime($newEnd) < strtotime($newStart))       $errors[] = 'End date must be on or after start date.';
        $newCents = money_to_cents($newAmount);
        if ($newCents <= 0) $errors[] = 'New weekly amount must be greater than zero.';

        if (empty($errors)) {
            $conn = db();
            try {
                $conn->begin_transaction();
                // Snapshot totals to audit
                $collected = (string) db_fetch_value(
                    "SELECT COALESCE(SUM(amount_received),0) FROM payment_transactions
                     WHERE cycle_id=? AND status='valid' AND is_reset=0",
                    'i', [(int)$cycle['id']]
                );
                db_exec(
                    "INSERT INTO audit_logs (administrator_id, action, entity_type, entity_id, description)
                     VALUES (?, 'cycle_reset', 'cycle', ?, ?)",
                    'iis',
                    [(int)$admin['id'], (int)$cycle['id'],
                     "Cycle reset. Prior collected: {$collected}"]
                );
                // Soft-delete cycle data
                db_exec("UPDATE contribution_weeks SET is_reset = 1 WHERE cycle_id = ?", 'i', [(int)$cycle['id']]);
                db_exec("UPDATE payment_allocations SET is_reset = 1 WHERE payment_transaction_id IN
                         (SELECT id FROM payment_transactions WHERE cycle_id = ?)", 'i', [(int)$cycle['id']]);
                db_exec("UPDATE payment_transactions SET is_reset = 1 WHERE cycle_id = ?", 'i', [(int)$cycle['id']]);
                db_exec("UPDATE week_exceptions SET is_reset = 1 WHERE cycle_id = ?", 'i', [(int)$cycle['id']]);
                db_exec("UPDATE cycles SET status='reset', reset_at=NOW(), reset_by=? WHERE id=?",
                        'ii', [(int)$admin['id'], (int)$cycle['id']]);
                // Reactivate all archived members
                db_exec("UPDATE members SET status='active', archived_at=NULL WHERE status='archived'");
                // New cycle
                db_exec(
                    "INSERT INTO cycles (name, start_date, end_date, weekly_amount, status, created_by)
                     VALUES (?, ?, ?, ?, 'active', ?)",
                    'ssssi',
                    ['Cycle ' . ($cycle['id'] + 1), $newStart, $newEnd, cents_to_money($newCents), (int)$admin['id']]
                );
                $newCycleId = db_last_id();
                // Generate weeks
                $sd = new DateTime($newStart);
                $ed = new DateTime($newEnd);
                $weekNum = 1;
                while ($sd <= $ed) {
                    $weekStart = $sd->format('Y-m-d');
                    $weekEndDt = clone $sd; $weekEndDt->modify('+6 days');
                    $weekEnd = $weekEndDt->format('Y-m-d');
                    if ($weekEnd > $newEnd) $weekEnd = $newEnd;
                    db_exec(
                        "INSERT INTO contribution_weeks
                         (cycle_id, week_number, start_date, end_date, due_date, expected_amount)
                         VALUES (?, ?, ?, ?, ?, ?)",
                        'iissss',
                        [$newCycleId, $weekNum, $weekStart, $weekEnd, $weekEnd, cents_to_money($newCents)]
                    );
                    $sd->modify('+7 days');
                    $weekNum++;
                }
                $conn->commit();
                flash('success', 'Cycle reset complete. New cycle created with ' . ($weekNum - 1) . ' weeks.');
                redirect('dashboard.php');
            } catch (Throwable $ex) {
                $conn->rollback();
                $errors[] = 'Reset failed: ' . $ex->getMessage();
            }
        }
    }
}

$gateOpen = $cycle && reset_gate_open((int)$cycle['id']);

admin_header('Settings');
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
    margin-left: var(--sp-2);
}

.info-toggle-btn:hover {
    background: var(--navy-3);
    color: var(--navy);
}

.info-content {
    display: none;
    margin-top: var(--sp-3);
    padding: var(--sp-3) var(--sp-4);
    background: var(--gray-50);
    border-left: 3px solid var(--navy-2);
    border-radius: 0 var(--radius) var(--radius) 0;
    font-size: 0.875rem;
    color: var(--gray-600);
}

.info-content.is-visible {
    display: block;
}
</style>
<?php foreach ($errors as $err): ?>
    <div class="flash flash-error mb-3"><?= e($err) ?></div>
<?php endforeach; ?>

<section class="card mb-4" id="payment-settings">
    <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:1rem; flex-wrap:wrap;">
        <div>
            <h2 style="margin-top:0;">Payment Details</h2>
            <p class="text-muted text-sm">Manage the bank account and treasurer contact members will see when Pay Now is introduced.</p>
        </div>
        <span class="badge <?= $paymentSettings['payment_details_enabled'] === '1' ? 'badge-paid' : 'badge-upcoming' ?>">
            <?= $paymentSettings['payment_details_enabled'] === '1' ? 'Pay Now enabled' : 'Pay Now disabled' ?>
        </span>
    </div>

    <form method="post" action="settings.php#payment-settings" autocomplete="off">
        <input type="hidden" name="action" value="save_payment_settings">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="form-grid">
            <div class="form-row" style="margin:0;">
                <label for="payment-bank-name">Bank Name</label>
                <input id="payment-bank-name" type="text" name="bank_name" maxlength="120" required value="<?= e($paymentForm['bank_name']) ?>" placeholder="Enter bank name">
            </div>
            <div class="form-row" style="margin:0;">
                <label for="payment-account-name">Account Name</label>
                <input id="payment-account-name" type="text" name="account_name" maxlength="160" required value="<?= e($paymentForm['account_name']) ?>" placeholder="Enter beneficiary name">
            </div>
            <div class="form-row" style="margin:0;">
                <label for="payment-account-number">Account Number</label>
                <input id="payment-account-number" type="text" name="account_number" inputmode="numeric" autocomplete="off" maxlength="34" required value="<?= e($paymentForm['account_number']) ?>" placeholder="Enter account number">
            </div>
            <div class="form-row" style="margin:0;">
                <label for="payment-treasurer-whatsapp">Treasurer's WhatsApp Number</label>
                <input id="payment-treasurer-whatsapp" type="tel" name="treasurer_whatsapp" inputmode="tel" autocomplete="tel" maxlength="24" required value="<?= e(($paymentForm['treasurer_whatsapp'] !== '' || $_SERVER['REQUEST_METHOD'] === 'POST') ? $paymentForm['treasurer_whatsapp'] : '') ?>" placeholder="+234...">
                <!-- <small class="text-muted">Use international format with country code (+234).</small> -->
            </div>
        </div>

        <div class="form-row" style="margin-top:1rem;">
            <label style="display:flex; align-items:center; gap:.6rem; font-weight:600;">
                <input type="checkbox" name="payment_details_enabled" value="1" <?= $paymentForm['payment_details_enabled'] === '1' ? 'checked' : '' ?> style="width:18px; height:18px;">
                Enable Pay Now payment details
            </label>
            <!-- <small class="text-muted">Leave disabled until the bank details and treasurer number have been checked and confirmed.</small> -->
        </div>

        <div class="form-actions">
            <button type="submit" class="btn">Save Payment Settings</button>
        </div>
    </form>
</section>

<div class="card mb-4">

    <div style="display:flex; align-items:center; margin-bottom:var(--sp-3);">
        <h2 style="margin:0;">Current Cycle</h2>

        <button
            type="button"
            class="info-toggle-btn"
            onclick="toggleInfo('info-cycle')"
            title="About the current cycle"
            aria-label="Show or hide current cycle information"
            aria-controls="info-cycle"
            aria-expanded="false"
        >i</button>
    </div>

    <?php if ($cycle): ?>

        

        <div id="info-cycle" class="info-content">
            <p>
                <strong><?= e($cycle['name']) ?></strong>
                · <?= e(format_date($cycle['start_date'])) ?>
                → <?= e(format_date($cycle['end_date'])) ?>
            </p>

            <?= count(get_cycle_weeks((int)$cycle['id'])) ?> weeks generated.

            The reset action unlocks on
            <strong>
                <?= e(format_date(date(
                    'Y-m-d',
                    strtotime($cycle['end_date'] . ' +1 day')
                ))) ?>
            </strong>.
        </div>

    <?php else: ?>

        <p class="text-muted">No active cycle.</p>

    <?php endif; ?>

</div>


<div class="card mb-4">
    <h2 style="margin-top:0;">Change Password</h2>
    <form method="post" action="settings.php">
        <input type="hidden" name="action" value="change_password">
        <div class="form-grid">
            <div class="form-row" style="margin:0;">
                <label>Current password</label>
                <input type="password" name="current_password" required>
            </div>
            <div class="form-row" style="margin:0;">
                <label>New password (min <?= PASSWORD_MIN_LENGTH ?>)</label>
                <input type="password" name="new_password" required minlength="<?= PASSWORD_MIN_LENGTH ?>">
            </div>
            <div class="form-row" style="margin:0;">
                <label>Confirm new password</label>
                <input type="password" name="confirm_password" required>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn">Update password</button>
        </div>
    </form>
</div>

<div class="card" style="border: 2px solid var(--red);">
    <h2 style="margin-top:0; color: var(--red);">⚠ Reset Cycle</h2>
    <?php if (!$gateOpen): ?>
        <p class="text-muted">
            This action is locked until the current cycle ends.
            <?php if ($cycle): ?>
                Available from <strong><?= e(format_date(date('Y-m-d', strtotime($cycle['end_date'] . ' +1 day')))) ?></strong>.
            <?php endif; ?>
        </p>
        <button class="btn btn-danger" disabled>Reset cycle (locked)</button>
    <?php else: ?>
        <p><strong>This will permanently clear all contribution records for the current cycle.</strong>
            Members will be reactivated and a new cycle will begin.
            This cannot be undone from the interface.</p>

        <form method="post" action="settings.php"
              onsubmit="return confirm('Are you absolutely sure? This will wipe all current-cycle payment data.');">
            <input type="hidden" name="action" value="reset_cycle">
            <div class="form-row">
                <label>Type <code>RESET CYCLE</code> to confirm</label>
                <input type="text" name="typed_confirm" required autocomplete="off" autocapitalize="characters">
            </div>
            <div class="form-row">
                <label>Administrator password</label>
                <input type="password" name="admin_password" required>
            </div>
            <h3 class="mt-4">New cycle details</h3>
            <div class="form-grid">
                <div class="form-row" style="margin:0;">
                    <label>Start date (Sunday)</label>
                    <input type="date" name="new_start" required>
                </div>
                <div class="form-row" style="margin:0;">
                    <label>End date (Saturday)</label>
                    <input type="date" name="new_end" required>
                </div>
                <div class="form-row" style="margin:0;">
                    <label>Weekly amount (₦)</label>
                    <input type="text" name="new_amount" required value="<?= e($cycle['weekly_amount']) ?>">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-danger">Reset cycle</button>
            </div>
        </form>
    <?php endif; ?>
</div>

<script>
function toggleInfo(id) {
    const el = document.getElementById(id);
    if (!el) return;

    const button = document.querySelector(
        '[aria-controls="' + id + '"]'
    );

    el.classList.toggle('is-visible');

    if (button) {
        button.setAttribute(
            'aria-expanded',
            el.classList.contains('is-visible') ? 'true' : 'false'
        );
    }
}
</script>
<?php admin_footer(); ?>