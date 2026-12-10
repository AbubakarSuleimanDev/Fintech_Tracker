<?php
require_once __DIR__ . '/../includes/layout.php';
$admin = require_admin();
$cycle = get_active_cycle();

// Handle reversal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['reverse_id'])) {
    $txId = (int) $_POST['reverse_id'];
    $reason = trim($_POST['reason'] ?? '');
    if ($reason === '') {
        flash('error', 'A reason is required to reverse a payment.');
        redirect('reversals.php');
    }
    $tx = db_fetch_one("SELECT * FROM payment_transactions WHERE id = ? AND status = 'valid'", 'i', [$txId]);
    if (!$tx) {
        flash('error', 'Payment not found or already reversed.');
        redirect('reversals.php');
    }
    $conn = db();
    try {
        $conn->begin_transaction();
        db_exec("UPDATE payment_transactions
                 SET status = 'reversed', reversed_by = ?, reversed_at = NOW(), reversal_reason = ?
                 WHERE id = ?",
                'isi', [(int)$admin['id'], $reason, $txId]);
        db_exec("UPDATE payment_allocations SET is_reset = 1
                 WHERE payment_transaction_id = ?",
                'i', [$txId]);
        $conn->commit();
        flash('success', 'Payment reversed. Any prior allocations are now void.');
    } catch (Throwable $ex) {
        $conn->rollback();
        flash('error', 'Reversal failed: ' . $ex->getMessage());
    }
    redirect('reversals.php');
}

$payments = db_fetch_all(
    "SELECT pt.*, m.full_name, m.id AS member_id
     FROM payment_transactions pt
     JOIN members m ON m.id = pt.member_id
     WHERE pt.cycle_id = ? AND pt.is_reset = 0
     ORDER BY pt.created_at DESC",
    'i', [(int) $cycle['id']]
);

admin_header('Payments & Reversals');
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

    /* Clear button styling */
    .search-clear-btn {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        background: var(--gray-200);
        color: var(--gray-600);
        border: none;
        border-radius: 50%;
        width: 20px;
        height: 20px;
        font-size: 12px;
        display: none; /* Hidden by default */
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background 0.2s;
    }
    .search-clear-btn:hover {
        background: var(--gray-400);
        color: var(--white);
    }
</style>

<div class="card">
    <div style="display: flex; align-items: center; margin-bottom: var(--sp-3);">
        <h2 style="margin: 0;">Payment Reversals</h2>
        <button type="button" class="info-toggle-btn" onclick="toggleInfo('info-reversal')" title="About Reversals">i</button>
    </div>

    <div id="info-reversal" class="info-content">
        Every recorded payment for the current cycle is listed below. Reversing a payment preserves the audit trail (it doesn't delete the transaction) but voids the allocations, removing those weeks from the member's paid balance.
    </div>

    <div class="search-bar" style="margin-bottom: var(--sp-4); position: relative;">
        <input type="text" id="reversal-search" placeholder="Filter by member name…" autocomplete="off" style="padding-right: 35px;">
        <button type="button" id="clear-search-btn" class="search-clear-btn" title="Clear search">✕</button>
    </div>

    <?php if (empty($payments)): ?>
        <p class="text-muted text-center" style="padding: var(--sp-5);">No payments recorded yet.</p>
    <?php else: ?>
        <div class="table-wrap" style="box-shadow:none;">
            <table class="data" id="reversals-table">
                <thead>
                    <tr>
                        <th>Member</th>
                        <th>Amount</th>
                        <th>Payment date</th>
                        <th>Status</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $p): ?>
                        <tr class="payment-row" <?= $p['status'] === 'reversed' ? ' style="opacity:0.6;"' : '' ?>>
                            <td class="member-name"><a href="../member.php?id=<?= (int)$p['member_id'] ?>"><?= e($p['full_name']) ?></a></td>
                            <td class="mono"><?= e(format_money(money_to_cents($p['amount_received']))) ?></td>
                            <td><?= e(format_date($p['payment_date'])) ?></td>
                            <td>
                                <?php if ($p['status'] === 'valid'): ?>
                                    <span class="badge badge-paid">Valid</span>
                                <?php else: ?>
                                    <span class="badge badge-unpaid">Reversed</span>
                                    <?php if ($p['reversal_reason']): ?>
                                        <small class="text-muted" style="display:block; margin-top: var(--sp-1);"><?= e($p['reversal_reason']) ?></small>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td class="text-right">
                                <?php if ($p['status'] === 'valid'): ?>
                                    <button type="button" class="btn btn-sm btn-danger" 
                                            onclick="openReverseModal(<?= (int)$p['id'] ?>, '<?= e(addslashes($p['full_name'])) ?>', '<?= e(format_money(money_to_cents($p['amount_received']))) ?>')">
                                        Reverse
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <!-- Empty state shown when client-side search finds no matches -->
                    <tr id="no-results-row" style="display: none;">
                        <td colspan="5" class="text-center text-muted" style="padding: var(--sp-5);">No payments match your search.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Reversal Modal -->
<div class="modal-backdrop" id="reverse-modal">
    <div class="modal">
        <h3 style="color: var(--red); margin-top: 0;">Reverse Payment?</h3>
        <p>You are about to reverse the payment of <strong id="modal-amount"></strong> for <strong id="modal-name"></strong>.</p>
        <p class="text-muted text-sm">This will void all allocations and cannot be undone from the interface.</p>
        
        <form method="post" action="reversals.php">
            <input type="hidden" name="reverse_id" id="modal-tx-id" value="">
            <div class="form-row">
                <label>Reason for reversal (Required)</label>
                <input type="text" name="reason" id="modal-reason" required placeholder="e.g. Recorded by mistake">
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" onclick="closeReverseModal()">Cancel</button>
                <button type="submit" class="btn btn-danger">Confirm Reversal</button>
            </div>
        </form>
    </div>
</div>

<script>
    // --- Info Toggle ---
    function toggleInfo(id) {
        var el = document.getElementById(id);
        if (el) {
            el.classList.toggle('is-visible');
        }
    }

    // --- Modal Logic ---
    var modal = document.getElementById('reverse-modal');
    
    window.openReverseModal = function(id, name, amount) {
        document.getElementById('modal-tx-id').value = id;
        document.getElementById('modal-name').textContent = name;
        document.getElementById('modal-amount').textContent = amount;
        document.getElementById('modal-reason').value = '';
        modal.classList.add('is-open');
        document.getElementById('modal-reason').focus();
    }

    window.closeReverseModal = function() {
        modal.classList.remove('is-open');
    }

    modal.addEventListener('click', function(e) {
        if (e.target === modal) closeReverseModal();
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal.classList.contains('is-open')) closeReverseModal();
    });

    // --- Client-side Live Filter & Clear Button ---
    // Scoped strictly to the reversals table body to avoid global conflicts
    (function() {
        var input = document.getElementById('reversal-search');
        var clearBtn = document.getElementById('clear-search-btn');
        var table = document.getElementById('reversals-table');
        var noResultsRow = document.getElementById('no-results-row');

        if (!input || !table) return;
        
        var tbody = table.querySelector('tbody');

        function filterTable() {
            var q = input.value.trim().toLowerCase();
            var visibleCount = 0;

            // Toggle clear button visibility
            if (clearBtn) {
                clearBtn.style.display = input.value.length > 0 ? 'flex' : 'none';
            }

            // Select only the payment rows inside this table
            var rows = tbody.querySelectorAll('tr.payment-row');
            
            rows.forEach(function(row) {
                var nameCell = row.querySelector('.member-name');
                var name = nameCell ? nameCell.textContent.trim().toLowerCase() : '';
                
                // Use includes() for modern, safe substring matching
                var matches = name.includes(q);

                if (matches) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            // Toggle the "No results" message
            if (noResultsRow) {
                noResultsRow.style.display = (visibleCount === 0 && q !== '') ? '' : 'none';
            }
        }

        input.addEventListener('input', filterTable);

        // Clear button logic
        if (clearBtn) {
            clearBtn.addEventListener('click', function() {
                input.value = '';
                filterTable(); 
                input.focus(); 
            });
        }
    })();
</script>

<?php admin_footer(); ?>