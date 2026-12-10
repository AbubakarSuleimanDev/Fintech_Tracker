<?php
require_once __DIR__ . '/../includes/layout.php';
$admin = require_admin();
$cycle = get_active_cycle();

admin_header('Dashboard');

if (!$cycle) {
    echo '<div class="card"><p>No active cycle. Please run the seed script.</p></div>';
    admin_footer();
    exit;
}
$cycleId = (int) $cycle['id'];
$summary = current_week_summary($cycleId);
$totals = db_fetch_all(
    "SELECT m.id, m.full_name, m.joined_at, m.status
     FROM members m WHERE m.joined_at <= ?
     ORDER BY m.full_name ASC",
    's', [$cycle['end_date']]
);
$activeCount = 0;
$archivedCount = 0;
foreach ($totals as $m) {
    if ($m['status'] === 'active') $activeCount++; else $archivedCount++;
}

$recent = db_fetch_all(
    "SELECT pt.id, pt.amount_received, pt.payment_date, pt.created_at,
            m.full_name, m.id AS member_id
     FROM payment_transactions pt
     JOIN members m ON m.id = pt.member_id
     WHERE pt.cycle_id = ? AND pt.status = 'valid' AND pt.is_reset = 0
     ORDER BY pt.created_at DESC, pt.id DESC
     LIMIT 10",
    'i', [$cycleId]
);
?>
<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-label">Active Members</div>
        <div class="stat-value"><?= $activeCount ?></div>
        <div class="stat-sub"><?= $archivedCount ?> archived</div>
    </div>
    <?php if ($summary): ?>
        <div class="stat-card">
            <div class="stat-label">Expected This Week</div>
            <div class="stat-value"><?= e($summary['expected']) ?></div>
            <div class="stat-sub">Week <?= (int)$summary['week']['week_number'] ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Collected This Week</div>
            <div class="stat-value" style="color: var(--green);"><?= e($summary['collected']) ?></div>
            <div class="stat-sub"><?= $summary['progress_pct'] ?>% of expected</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Outstanding This Week</div>
            <div class="stat-value" style="color: var(--red);"><?= e($summary['outstanding']) ?></div>
            <div class="stat-sub"><?= $summary['not_paid_count'] ?> not paid</div>
        </div>
    <?php else: ?>
        <div class="stat-card">
            <div class="stat-label">Current Week</div>
            <div class="stat-value">—</div>
            <div class="stat-sub">Cycle not currently running</div>
        </div>
    <?php endif; ?>
</div>

<div class="card mt-4">
    <div class="flex-between mb-3">
        <h2 style="margin:0;">Recent Payments</h2>
        <a href="../admin/payments.php" class="btn btn-sm">Record Payment</a>
    </div>
    <?php if (empty($recent)): ?>
        <p class="text-muted">No payments recorded yet.</p>
    <?php else: ?>
        <div class="table-wrap" style="box-shadow:none;">
            <table class="data">
                <thead>
                    <tr>
                        <th>Member</th>
                        <th>Amount</th>
                        <th>Payment Date</th>
                        <th>Recorded</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent as $r): ?>
                        <tr>
                            <td><a href="../member.php?id=<?= (int)$r['member_id'] ?>"><?= e($r['full_name']) ?></a></td>
                            <td class="mono"><?= e(format_money(money_to_cents($r['amount_received']))) ?></td>
                            <td><?= e(format_date($r['payment_date'])) ?></td>
                            <td class="text-muted text-sm"><?= e(format_date($r['created_at'], 'M j, Y g:ia')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php admin_footer(); ?>