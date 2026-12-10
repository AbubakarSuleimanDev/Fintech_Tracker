<?php
require_once __DIR__ . '/includes/layout.php';

$cycle = get_active_cycle();

public_header('Contributions');

if (!$cycle) {
    echo '<div class="card"><p class="text-muted">No active contribution cycle.</p></div>';
    public_footer();
    exit;
}

$cycleId = (int) $cycle['id'];
$weeks = get_cycle_weeks($cycleId);
$today = current_date();

$currentWeekId = null;
foreach ($weeks as $w) {
    if ($w['start_date'] <= $today && $w['end_date'] >= $today) {
        $currentWeekId = (int) $w['id'];
        break;
    }
}

$summaries = all_member_summaries($cycleId);

$memberAllocs = [];
foreach ($summaries as $mid => $s) {
    $memberAllocs[$mid] = member_week_allocations($mid, $cycleId);
    $memberAllocs[$mid . '_exc'] = member_week_exceptions($mid, $cycleId);
}
?>

<style>
    /* Inline styles for the info toggle */
    .info-toggle-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: var(--gray-200);
        color: var(--gray-600);
        font-size: 0.85rem;
        font-weight: bold;
        cursor: pointer;
        border: none;
        transition: all 0.2s ease;
        margin-left: auto;
    }
    .info-toggle-btn:hover {
        background: var(--gray-300);
        color: var(--navy);
    }
    .info-content {
        display: none;
        margin-top: var(--sp-3);
        padding: var(--sp-3) var(--sp-4);
        background: var(--gray-50);
        border-left: 3px solid var(--navy-2);
        border-radius: 0 var(--radius) var(--radius) 0;
        animation: fadeIn 0.2s ease;
    }
    .info-content.is-visible {
        display: block;
    }

    /* Make the Total Paid column sticky on the right for easier mobile reading */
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

<!-- Sleek Header without the bulky white card -->
<div class="flex-between" style="margin-top: var(--sp-2); margin-bottom: var(--sp-4); padding: 0 var(--sp-1);">
    <div>
        <h1 style="margin: 0 0 var(--sp-1); font-size: 1.5rem;">Weekly Contributions</h1>
        <p class="text-muted text-sm" style="margin: 0;">
            <!-- <?= e($cycle['name']) ?> · <?= e(format_date($cycle['start_date'])) ?> → <?= e(format_date($cycle['end_date'])) ?> -->
            <?= e(format_date($cycle['start_date'])) ?> → <?= e(format_date($cycle['end_date'])) ?>
        </p>
    </div>
    <button type="button" class="info-toggle-btn" onclick="toggleInfo('info-legend')" title="View Status Key">i</button>
</div>

<!-- Hidden Legend Toggle -->
<div id="info-legend" class="info-content" style="margin-bottom: var(--sp-4);">
    <div class="legend" style="margin: 0;">
        <span class="legend-item"><span class="cell cell-paid">✓</span> Paid</span>
        <span class="legend-item"><span class="cell cell-prepaid">✓</span> Prepaid</span>
        <span class="legend-item"><span class="cell cell-partial">◐</span> Partial</span>
        <span class="legend-item"><span class="cell cell-unpaid">✗</span> Unpaid</span>
        <span class="legend-item"><span class="cell cell-upcoming">·</span> Upcoming</span>
        <span class="legend-item"><span class="cell cell-excused">⊘</span> Excused</span>
    </div>
    <p class="text-muted text-sm mt-3" style="margin-bottom: 0;">
        A blue ✓ with an arrow means the member paid <strong>before</strong> that week started. 
        The amber column is the current week.
    </p>
</div>

<!-- The Table (kept as requested) -->
<div class="matrix-wrap">
    <table class="matrix">
        <thead>
            <tr>
                <th class="member-col">Member</th>
                <th>Weekly</th>
                <?php foreach ($weeks as $w):
                    $isCurrent = ((int) $w['id'] === $currentWeekId);
                ?>
                    <th<?= $isCurrent ? ' class="current-week"' : '' ?>
                        title="Week <?= (int) $w['week_number'] ?>: <?= e(format_week_range($w['start_date'], $w['end_date'])) ?>">
                        W<?= (int) $w['week_number'] ?>
                    </th>
                <?php endforeach; ?>
                <th>Paid ₦</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($summaries as $mid => $s):
                $m = $s['member']; $totals = $s['totals'];
                $allocs = $memberAllocs[$mid];
                $exc    = $memberAllocs[$mid . '_exc'];
                $memberWeeklyCents = money_to_cents($m['weekly_amount']);
            ?>
                <tr>
                    <td class="member-col">
                        <a href="member.php?id=<?= (int) $m['id'] ?>"><?= e($m['full_name']) ?></a>
                    </td>
                    <td class="mono text-sm text-muted text-center">
                        <?= e(format_money_short($memberWeeklyCents)) ?>
                    </td>
                    <?php foreach ($weeks as $w):
                        $wid = (int) $w['id'];
                        $row = $allocs[$wid] ?? ['total_cents' => 0, 'earliest_payment_date' => null];
                        $status = determine_week_status($w, $row['total_cents'], $row['earliest_payment_date'], isset($exc[$wid]), $today, $memberWeeklyCents);
                        $cellClass = 'cell-' . str_replace('_', '-', $status);
                        $cellSym = ['paid'=>'✓','prepaid'=>'✓','partially_paid'=>'◐','unpaid'=>'✗','upcoming'=>'·','excused'=>'⊘'][$status] ?? '?';
                        $isCurrent = ($wid === $currentWeekId);
                    ?>
                        <td<?= $isCurrent ? ' class="current-week"' : '' ?>>
                            <span class="cell <?= $cellClass ?>" title="<?= e($status) ?>"><?= $cellSym ?></span>
                        </td>
                    <?php endforeach; ?>
                    <td class="text-right mono"><?= e(format_money_short($totals['paid_cents'])) ?></td>
                </tr>
            <?php endforeach; ?>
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

<?php public_footer(); ?>