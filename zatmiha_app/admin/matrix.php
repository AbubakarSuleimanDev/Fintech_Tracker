<?php
require_once __DIR__ . '/../includes/layout.php';
$admin = require_admin();
$cycle = get_active_cycle();
if (!$cycle) {
    admin_header('Payment Matrix');
    echo '<div class="card"><p>No active cycle. Please run the seed script.</p></div>';
    admin_footer();
    exit;
}
$cycleId = (int) $cycle['id'];
$weeks   = get_cycle_weeks($cycleId);
$today   = current_date();
$currentWeekId = null;
foreach ($weeks as $w) {
    if ($w['start_date'] <= $today && $w['end_date'] >= $today) {
        $currentWeekId = (int) $w['id'];
        break;
    }
}

$summaries = all_member_summaries($cycleId);

// Build per-week allocation lookup per member
$memberAllocs = [];
foreach ($summaries as $mid => $s) {
    $memberAllocs[$mid] = member_week_allocations($mid, $cycleId);
    $memberAllocs[$mid . '_exc'] = member_week_exceptions($mid, $cycleId);
}

admin_header('Payment Matrix');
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

    /* Sticky right column for totals */
    @media (min-width: 768px) {
        table.matrix th:last-child,
        table.matrix td:last-child {
            position: sticky;
            right: 0;
            background: var(--white);
            box-shadow: -2px 0 4px rgba(0,0,0,0.05);
            z-index: 1;
        }
        table.matrix thead th:last-child {
            background: var(--gray-50);
            z-index: 2;
        }
        table.matrix tbody tr:hover td:last-child {
            background: var(--gray-50);
        }
    }
</style>

<div class="card">
    <div style="display: flex; align-items: center; margin-bottom: var(--sp-2);">
        <h2 style="margin: 0;">Payment Matrix</h2>
        <button type="button" class="info-toggle-btn" onclick="toggleInfo('info-matrix')" title="View Status Key">i</button>
    </div>
    
    <p class="text-muted" style="margin-bottom: var(--sp-4);">
        <?= e($cycle['name']) ?> · <?= format_date($cycle['start_date']) ?> → <?= format_date($cycle['end_date']) ?>
    </p>

    <div id="info-matrix" class="info-content">
        <div class="legend" style="margin: 0 0 var(--sp-3) 0;">
            <span class="legend-item"><span class="cell cell-paid">✓</span> Paid</span>
            <span class="legend-item"><span class="cell cell-prepaid">✓</span> Prepaid (ahead)</span>
            <span class="legend-item"><span class="cell cell-partial">◐</span> Partial</span>
            <span class="legend-item"><span class="cell cell-unpaid">✗</span> Unpaid</span>
            <span class="legend-item"><span class="cell cell-upcoming">·</span> Upcoming</span>
            <span class="legend-item"><span class="cell cell-excused">⊘</span> Excused</span>
        </div>
        <p style="margin: 0;">
            Each column is one week. Green ✓ = paid on or during the week.
            Blue ✓ (with arrow) = paid <em>before</em> the week started (prepaid).
            The amber column is the current week.
        </p>
    </div>
</div>

<div class="matrix-wrap" style="margin-top: var(--sp-4);">
    <table class="matrix">
        <thead>
            <tr>
                <th class="member-col">Member</th>
                <th>Weekly</th>
                <?php foreach ($weeks as $w):
                    $isCurrent = ((int) $w['id'] === $currentWeekId);
                ?>
                    <th<?= $isCurrent ? ' class="current-week"' : '' ?>
                        title="Week <?= (int)$w['week_number'] ?>: <?= e(format_week_range($w['start_date'], $w['end_date'])) ?>">
                        W<?= (int)$w['week_number'] ?>
                    </th>
                <?php endforeach; ?>
                <th>Paid ₦</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($summaries as $mid => $s):
                $m = $s['member'];
                $totals = $s['totals'];
                $allocs = $memberAllocs[$mid];
                $exc    = $memberAllocs[$mid . '_exc'];
                $memberWeeklyCents = money_to_cents($m['weekly_amount']);
            ?>
                <tr>
                    <td class="member-col">
                        <a href="../member.php?id=<?= (int)$m['id'] ?>&from=admin"><?= e($m['full_name']) ?></a>
                        <?php if ($m['status'] === 'archived'): ?>
                            <span class="badge badge-upcoming">Archived</span>
                        <?php endif; ?>
                    </td>
                    <td class="mono text-sm text-muted text-center">
                        <?= e(format_money_short($memberWeeklyCents)) ?>
                    </td>
                    <?php foreach ($weeks as $w):
                        $wid = (int) $w['id'];
                        $row = $allocs[$wid] ?? ['total_cents' => 0, 'earliest_payment_date' => null];
                        $isExcused = isset($exc[$wid]);
                        
                        // FIX: Pass the 6th argument (memberWeeklyCents)
                        $status = determine_week_status($w, $row['total_cents'], $row['earliest_payment_date'], $isExcused, $today, $memberWeeklyCents);
                        
                        $cellClass = 'cell-' . str_replace('_', '-', $status);
                        $cellSym = [
                            'paid' => '✓', 'prepaid' => '✓', 'partially_paid' => '◐',
                            'unpaid' => '✗', 'upcoming' => '·', 'excused' => '⊘',
                        ][$status] ?? '?';
                        $isCurrent = ($wid === $currentWeekId);
                    ?>
                        <td<?= $isCurrent ? ' class="current-week"' : '' ?>>
                            <span class="cell <?= $cellClass ?>" title="Week <?= (int)$w['week_number'] ?>: <?= e($status) ?>">
                                <?= $cellSym ?>
                            </span>
                        </td>
                    <?php endforeach; ?>
                    <td class="text-right mono"><?= e(format_money_short($totals['paid_cents'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($summaries)): ?>
                <tr><td colspan="<?= count($weeks) + 3 ?>" class="text-center text-muted" style="padding: var(--sp-6);">
                    No members yet. <a href="members.php">Add the first member</a>.
                </td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
    function toggleInfo(id) {
        var el = document.getElementById(id);
        if (el) {
            el.classList.toggle('is-visible');
        }
    }
</script>

<?php admin_footer(); ?>