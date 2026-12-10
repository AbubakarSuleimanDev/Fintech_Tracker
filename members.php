<?php
require_once __DIR__ . '/includes/layout.php';

$cycle = get_active_cycle();
$cycleId = $cycle ? (int) $cycle['id'] : 0;

$filter = $_GET['filter'] ?? 'all';

$where = ["m.status = 'active'"];
$params = [];
$types = '';

if ($cycle) {
    $where[] = "m.joined_at <= ?";
    $params[] = $cycle['end_date'];
    $types .= 's';
}

$members = db_fetch_all(
    "SELECT m.* FROM members m WHERE " . implode(' AND ', $where) . " ORDER BY m.full_name ASC",
    $types, $params
);

// --- Calculate current week for outstanding math ---
$currentWeek = $cycle ? get_current_week($cycleId) : null;
$currentWeekNum = $currentWeek ? (int)$currentWeek['week_number'] : ($cycle ? count(get_cycle_weeks($cycleId)) : 0);

$rows = [];
foreach ($members as $m) {
    $t = $cycle ? member_totals((int) $m['id'], $cycleId) : null;

    // Calculate "Outstanding right now"
    if ($t && $cycle) {
        $joinedDate = new DateTime($m['joined_at']);
        $startDate = new DateTime($cycle['start_date']);

        $weeksDue = 0;
        if ($joinedDate <= $startDate) {
            $weeksDue = $currentWeekNum;
        } else {
            $diff = $joinedDate->diff(new DateTime($currentWeek['start_date'] ?? date('Y-m-d')));
            $weeksDue = max(0, $currentWeekNum - $diff->days / 7);
            $weeksDue = floor($weeksDue);
        }

        $memberWeeklyCents = money_to_cents($m['weekly_amount']);
        $expectedSoFar = $weeksDue * $memberWeeklyCents;
        
        $currentOutstanding = max(0, $expectedSoFar - $t['paid_cents']);
        $t['outstanding_cents'] = $currentOutstanding;
        $t['is_up_to_date'] = ($currentOutstanding === 0);
    }

    $rows[] = ['member' => $m, 'totals' => $t];
}

if ($filter === 'up_to_date') {
    $rows = array_values(array_filter($rows, fn($r) => $r['totals'] && $r['totals']['is_up_to_date'] === true));
}
if ($filter === 'outstanding') {
    $rows = array_values(array_filter($rows, fn($r) => $r['totals'] && ($r['totals']['outstanding_cents'] > 0)));
}

public_header('Members');
?>

<div class="card">
    <h1 style="margin-top: 0;">Members</h1>
    <!-- <p class="text-muted" style="margin-bottom: var(--sp-4);">Search and inspect any member's weekly contribution record.</p> -->

    <div class="search-bar" style="margin: 0 0 var(--sp-4);">
        <input type="text" id="member-search" placeholder="Search by member name..." autocomplete="off">
    </div>

    <div class="filter-pills">
        <a href="?filter=all" class="filter-pill <?= $filter === 'all' ? 'active' : '' ?>">All</a>
        <a href="?filter=up_to_date" class="filter-pill <?= $filter === 'up_to_date' ? 'active' : '' ?>">Paid Up</a>
        <a href="?filter=outstanding" class="filter-pill <?= $filter === 'outstanding' ? 'active' : '' ?>">Owing</a>
    </div>

    <?php if (empty($rows)): ?>
        <div class="text-center" style="padding: var(--sp-6);">
            <p class="text-muted">No members found.</p>
        </div>
    <?php else: ?>
        
        <!-- DESKTOP TABLE (Hidden on Mobile) -->
        <div class="table-wrap desktop-only" style="box-shadow: none;">
            <table class="data" id="members-table">
                <thead>
                    <tr>
                        <th></th>
                        <th>Name</th>
                        <th>Joined</th>
                        <th class="text-right">Total Paid</th>
                        <th class="text-right">Outstanding</th>
                        <th>Status</th>
                        <th class="text-right"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r):
                        $m = $r['member']; $t = $r['totals'];
                    ?>
                        <tr data-name="<?= e(mb_strtolower($m['full_name'])) ?>">
                            <td>
                                <div class="avatar">
                                    <?php if ($u = photo_url($m['profile_photo'])): ?>
                                        <img src="<?= e($u) ?>" alt="">
                                    <?php else: ?>
                                        <?= e(avatar_initials($m['full_name'])) ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><strong><?= e($m['full_name']) ?></strong></td>
                            <td class="text-muted text-sm"><?= e(format_date($m['joined_at'])) ?></td>
                            <td class="text-right mono"><?= $t ? e(format_money($t['paid_cents'])) : '—' ?></td>
                            <td class="text-right mono">
                                <?php if ($t && $t['outstanding_cents'] > 0): ?>
                                    <span style="color: var(--red);"><?= e(format_money($t['outstanding_cents'])) ?></span>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($t && $t['is_up_to_date'] === true): ?>
                                    <span class="badge badge-paid">Up to date</span>
                                <?php elseif ($t && $t['is_up_to_date'] === false): ?>
                                    <span class="badge badge-unpaid">Outstanding</span>
                                <?php else: ?>
                                    <span class="badge badge-upcoming">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right">
                                <a href="member.php?id=<?= (int) $m['id'] ?>" class="btn btn-sm btn-ghost">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- MOBILE CARDS (Hidden on Desktop) -->
        <div class="mobile-card-list mobile-only">
            <?php foreach ($rows as $r):
                $m = $r['member']; $t = $r['totals'];
            ?>
                <a href="member.php?id=<?= (int) $m['id'] ?>" class="member-card" data-name="<?= e(mb_strtolower($m['full_name'])) ?>">
                    <div class="member-card-avatar">
                        <?php if ($u = photo_url($m['profile_photo'])): ?>
                            <img src="<?= e($u) ?>" alt="">
                        <?php else: ?>
                            <?= e(avatar_initials($m['full_name'])) ?>
                        <?php endif; ?>
                    </div>
                    
                    <div class="member-card-info">
                        <div class="member-card-name"><?= e($m['full_name']) ?></div>
                        <div class="member-card-dates">Joined <?= e(format_date($m['joined_at'])) ?></div>
                        
                        <div class="member-card-stats">
                            <span>Paid: <strong><?= $t ? e(format_money($t['paid_cents'])) : '—' ?></strong></span>
                            <?php if ($t && $t['outstanding_cents'] > 0): ?>
                                <span class="text-red">Owe: <strong><?= e(format_money($t['outstanding_cents'])) ?></strong></span>
                            <?php else: ?>
                                <span class="text-muted">No dues</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="member-card-status">
                        <?php if ($t && $t['is_up_to_date'] === true): ?>
                            <span class="badge badge-paid">Up to date</span>
                        <?php elseif ($t && $t['is_up_to_date'] === false): ?>
                            <span class="badge badge-unpaid">Owing</span>
                        <?php endif; ?>
                        <div class="chevron">›</div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <div id="member-search-empty" class="text-center" style="padding: var(--sp-6); display: none;">
            <p class="text-muted">No members match your search.</p>
        </div>
    <?php endif; ?>
</div>

<script>
(function () {
    var input    = document.getElementById('member-search');
    var emptyMsg = document.getElementById('member-search-empty');
    if (!input) return;

    // Select both desktop rows and mobile cards
    var searchables = document.querySelectorAll('[data-name]');

    function applyFilter() {
        var q = input.value.trim().toLowerCase();
        var visible = 0;

        searchables.forEach(function (el) {
            var match = q === '' || el.getAttribute('data-name').indexOf(q) !== -1;
            el.style.display = match ? '' : 'none';
            if (match) visible++;
        });

        if (emptyMsg) {
            emptyMsg.style.display = visible === 0 ? '' : 'none';
        }
    }

    var timer;
    input.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(applyFilter, 120);
    });

    // Restore from URL
    var params = new URLSearchParams(window.location.search);
    if (params.get('q')) {
        input.value = params.get('q');
        applyFilter();
    }
})();
</script>
<?php public_footer(); ?>