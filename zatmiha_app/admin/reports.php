<?php
require_once __DIR__ . '/../includes/layout.php';
$admin = require_admin();
$cycle = get_active_cycle();
$cycleId = (int) $cycle['id'];

if (isset($_GET['export'])) {
    $type = $_GET['export'];
    header('Content-Type: text/csv; charset=utf-8');
    $filename = 'daairatul-' . $type . '-' . date('Y-m-d') . '.csv';
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');

    if ($type === 'ledger') {
        fputcsv($out, ['Member', 'Joined', 'Status', 'Expected (₦)', 'Paid (₦)', 'Outstanding (₦)', 'Weeks Paid', 'Weeks Prepaid', 'Weeks Partial', 'Weeks Unpaid', 'Consistency %']);
        $members = db_fetch_all("SELECT * FROM members ORDER BY full_name ASC");
        foreach ($members as $m) {
            $t = member_totals((int)$m['id'], $cycleId);
            if (!$t) continue;
            fputcsv($out, [
                $m['full_name'], $m['joined_at'], $m['status'],
                $t['expected'], $t['paid'], $t['outstanding'],
                $t['weeks_paid'], $t['weeks_prepaid'], $t['weeks_partial'], $t['weeks_unpaid'],
                $t['consistency_pct'] ?? 'n/a',
            ]);
        }
    }

    if ($type === 'weekly') {
        fputcsv($out, ['Week', 'Start', 'End', 'Expected (₦)', 'Collected (₦)', 'Outstanding (₦)', 'Paid', 'Not paid', 'Progress %']);
        foreach (get_cycle_weeks($cycleId) as $w) {
            $wid = (int) $w['id'];
            $exp = money_to_cents($w['expected_amount']);
            $members = db_fetch_all("SELECT id FROM members WHERE joined_at <= ?", 's', [$w['end_date']]);
            $allocRows = db_fetch_all(
                "SELECT pa.member_id, SUM(pa.allocated_amount) AS total
                 FROM payment_allocations pa
                 JOIN payment_transactions pt ON pt.id = pa.payment_transaction_id
                 WHERE pa.contribution_week_id = ? AND pt.status = 'valid'
                   AND pa.is_reset = 0 AND pt.is_reset = 0
                 GROUP BY pa.member_id",
                'i', [$wid]
            );
            $allocs = [];
            foreach ($allocRows as $r) $allocs[(int)$r['member_id']] = money_to_cents($r['total']);
            $totExp = $totCol = $paid = $notPaid = 0;
            foreach ($members as $m) {
                $totExp += $exp;
                $a = $allocs[(int)$m['id']] ?? 0;
                $totCol += min($a, $exp);
                if ($a >= $exp) $paid++; else $notPaid++;
            }
            fputcsv($out, [
                $w['week_number'], $w['start_date'], $w['end_date'],
                cents_to_money($totExp), cents_to_money($totCol),
                cents_to_money(max(0, $totExp - $totCol)),
                $paid, $notPaid,
                $totExp > 0 ? round($totCol / $totExp * 100, 2) : 0,
            ]);
        }
    }

    if ($type === 'payments') {
        fputcsv($out, ['Member', 'Amount (₦)', 'Payment date', 'Status', 'Recorded at', 'Reference']);
        $rows = db_fetch_all(
            "SELECT pt.*, m.full_name FROM payment_transactions pt
             JOIN members m ON m.id = pt.member_id
             WHERE pt.cycle_id = ? AND pt.is_reset = 0
             ORDER BY pt.payment_date ASC, pt.id ASC",
            'i', [$cycleId]
        );
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['full_name'], $r['amount_received'], $r['payment_date'],
                $r['status'], $r['created_at'], $r['reference'] ?? '',
            ]);
        }
    }

    if ($type === 'contributors') {
        fputcsv($out, ['Rank', 'Member', 'Total contributed (₦)']);
        foreach (rank_contributors($cycleId) as $r) {
            fputcsv($out, [$r['rank'], $r['member']['full_name'], $r['total']]);
        }
    }

    if ($type === 'consistency') {
        fputcsv($out, ['Rank', 'Member', 'Longest streak', 'Consistency %']);
        foreach (rank_consistency($cycleId) as $r) {
            fputcsv($out, [$r['rank'], $r['member']['full_name'], $r['streak'], $r['consistency_pct']]);
        }
    }

    fclose($out);
    exit;
}

admin_header('Reports');
?>
<div class="card">
    <h2 style="margin-top:0;">Download Reports</h2>
    <p class="text-muted">All reports are generated from live database records.</p>

    <div class="stat-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
        <a href="?export=ledger" class="card" style="text-decoration:none; display:block;">
            <h3 style="margin-top:0;">Member Ledger</h3>
            <p class="text-muted text-sm" style="margin:0;">Per-member totals across the cycle.</p>
        </a>
        <a href="?export=weekly" class="card" style="text-decoration:none; display:block;">
            <h3 style="margin-top:0;">Weekly Summary</h3>
            <p class="text-muted text-sm" style="margin:0;">Week-by-week collection totals.</p>
        </a>
        <a href="?export=payments" class="card" style="text-decoration:none; display:block;">
            <h3 style="margin-top:0;">All Payments</h3>
            <p class="text-muted text-sm" style="margin:0;">Every transaction recorded this cycle.</p>
        </a>
        <a href="?export=contributors" class="card" style="text-decoration:none; display:block;">
            <h3 style="margin-top:0;">Top Contributors</h3>
            <p class="text-muted text-sm" style="margin:0;">Ranked by total amount.</p>
        </a>
        <a href="?export=consistency" class="card" style="text-decoration:none; display:block;">
            <h3 style="margin-top:0;">Consistency Ranking</h3>
            <p class="text-muted text-sm" style="margin:0;">Ranked by streak and consistency.</p>
        </a>
    </div>
</div>
<?php admin_footer(); ?>