<?php
require_once __DIR__ . '/includes/layout.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    flash('error', 'No member selected.');
    redirect('members.php');
}

$member = db_fetch_one("SELECT * FROM members WHERE id = ?", 'i', [$id]);
if (!$member) {
    public_header('Member Not Found');
    echo '<div class="card"><p class="text-muted">Member not found. <a href="members.php">Back to directory</a></p></div>';
    public_footer();
    exit;
}

$cycle   = get_active_cycle();
$cycleId = $cycle ? (int) $cycle['id'] : 0;
$totals  = $cycle ? member_totals($id, $cycleId) : null;
$streaks = $cycle ? member_streaks($id, $cycleId) : null;

$weeks  = $cycle ? member_eligible_weeks($id, $cycleId) : [];
$allocs = $cycle ? member_week_allocations($id, $cycleId) : [];
$excs   = $cycle ? member_week_exceptions($id, $cycleId) : [];
$today  = current_date();

// Fetch the member's specific weekly amount for calculation
$memberWeeklyCents = money_to_cents($member['weekly_amount']);

$currentWeek = $cycle ? get_current_week($cycleId) : null;
$currentWeekId = $currentWeek ? (int) $currentWeek['id'] : null;

// ---- Ranking badges ----
$contributorRank = null;
$consistencyRank = null;
if ($cycle) {
    foreach (rank_contributors($cycleId) as $r) {
        if ((int) $r['member']['id'] === $id) { $contributorRank = $r; break; }
    }
    foreach (rank_consistency($cycleId) as $r) {
        if ((int) $r['member']['id'] === $id) { $consistencyRank = $r; break; }
    }
}

// ---- Cycle progress ----
$totalWeeks = $cycle ? count(get_cycle_weeks($cycleId)) : 0;
$weeksSoFar = 0;
if ($currentWeek) {
    $weeksSoFar = (int) $currentWeek['week_number'];
} elseif ($cycle && current_date() > $cycle['end_date']) {
    $weeksSoFar = $totalWeeks;
}
$cycleProgressPct = $totalWeeks > 0 ? round($weeksSoFar / $totalWeeks * 100, 1) : 0;

// ---- Current-week status ----
$currentWeekStatus = null;
if ($currentWeek) {
    $wid = (int) $currentWeek['id'];
    $row = $allocs[$wid] ?? ['total_cents' => 0, 'earliest_payment_date' => null];
    // FIX: Pass the 6th argument (memberWeeklyCents)
    $currentWeekStatus = determine_week_status(
        $currentWeek, $row['total_cents'], $row['earliest_payment_date'],
        isset($excs[$wid]), $today, $memberWeeklyCents
    );
}

// ---- Summary sentence parts ----
$onTime = $totals['weeks_paid']    ?? 0;
$prepaid = $totals['weeks_prepaid'] ?? 0;
$partial = $totals['weeks_partial'] ?? 0;
$missed  = $totals['weeks_unpaid']  ?? 0;
$excused = $totals['weeks_excused'] ?? 0;
$upcoming = $totals['weeks_upcoming'] ?? 0;

$photo = photo_url($member['profile_photo']);

// Mode: admin chrome when an admin is logged in AND arrived via ?from=admin.
$isAdminMode = current_admin() !== null && ($_GET['from'] ?? '') === 'admin';

if ($isAdminMode) {
    admin_header($member['full_name']);
} else {
    public_header($member['full_name']);
}
?>

<!-- HERO BAND -->
<section class="member-hero<?= $isAdminMode ? ' in-admin' : '' ?>">
    <div class="<?= $isAdminMode ? '' : 'container' ?>">
        
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--sp-4); flex-wrap: wrap; gap: var(--sp-2);">
            <!-- <a href="<?= $isAdminMode ? BASE_URL.'/admin/members.php' : BASE_URL.'/members.php' ?>" class="back-link" style="color: #fff; margin-bottom: 0;">
                ← Back to <?= $isAdminMode ? 'admin member list' : 'directory' ?>
            </a> -->
            
            <?php if ($isAdminMode && $member['profile_photo']): ?>
                <button type="button" class="admin-remove-photo" onclick="removePhoto()">✕ Remove Photo</button>
            <?php endif; ?>
        </div>

        <div class="member-hero-inner">
            <!-- Clickable Avatar -->
            <div class="member-hero-avatar" 
                 id="member-avatar"
                 data-photo-url="<?= $photo ? e($photo) : '' ?>"
                 data-member-id="<?= (int)$member['id'] ?>"
                 title="Click to view, double-click to upload">
                <?php if ($photo): ?>
                    <img src="<?= e($photo) ?>" alt="Profile Photo" id="avatar-img">
                <?php else: ?>
                    <span><?= e(avatar_initials($member['full_name'])) ?></span>
                <?php endif; ?>
            </div>

            <div class="member-hero-text">
                <h1><?= e($member['full_name']) ?></h1>

                <!-- Display Member's Weekly Amount -->
                <div class="member-hero-weekly" style="margin-bottom: var(--sp-2);">
                    <span class="weekly-chip" style="display:inline-block; padding:4px 12px; border-radius:999px; background: var(--green-bg); color: var(--green); font-weight:600; font-size:0.9rem;">
                        Weekly: <?= e(format_money_short($memberWeeklyCents)) ?>
                    </span>
                </div>

                <div class="member-hero-badges">
                    <?php if ($contributorRank): ?>
                        <?php if ($contributorRank['rank'] === 1): ?>
                            <span class="badge badge-gold">🏆 Gold Contributor</span>
                        <?php elseif ($contributorRank['rank'] === 2): ?>
                            <span class="badge badge-silver">Silver Contributor</span>
                        <?php elseif ($contributorRank['rank'] === 3): ?>
                            <span class="badge badge-bronze">Bronze Contributor</span>
                        <?php elseif ($contributorRank['rank'] <= 10): ?>
                            <span class="badge badge-upcoming">Top <?= (int) $contributorRank['rank'] ?> Contributor</span>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($consistencyRank && $consistencyRank['rank'] <= 3): ?>
                        <span class="badge badge-gold">⭐ Most Consistent #<?= (int) $consistencyRank['rank'] ?></span>
                    <?php endif; ?>
                </div>

                <?php if ($cycle && $weeksSoFar > 0): 
                    $paidWeeksCount = $onTime + $prepaid;
                    $paymentPct = round(($paidWeeksCount / $weeksSoFar) * 100, 1);
                ?>
                    <div class="member-hero-progress">
                        <div class="member-hero-progress-bar">
                            <div style="width: <?= min(100, $paymentPct) ?>%;"></div>
                        </div>
                        <small>
                            <?php if ($paidWeeksCount >= $weeksSoFar): ?>
                                All due weeks paid (<?= (int)$paidWeeksCount ?> total)
                            <?php else: ?>
                                <?= (int) $paidWeeksCount ?> of <?= (int) $weeksSoFar ?> weeks paid
                            <?php endif; ?>
                        </small>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- HIDDEN UPLOAD INPUT -->
<input type="file" id="photo-upload-input" accept="image/jpeg, image/png, image/webp" style="display: none;">

<!-- PHOTO PREVIEW MODAL -->
<div class="photo-modal" id="photo-preview-modal">
    <button type="button" class="photo-modal-close" onclick="closePreview()">×</button>
    <img src="" alt="Profile Preview" id="photo-preview-img">
</div>

<main class="<?= $isAdminMode ? 'admin-content' : 'site-main' ?>">
    <div class="<?= $isAdminMode ? '' : 'container' ?>">

    <?php if ($cycle && $totals): ?>

        <!-- PRIMARY STATUS -->
        <div class="member-stat-grid">
            <div class="member-stat">
                <div class="member-stat-label">Total Paid</div>
                <div class="member-stat-value" style="color: var(--green);">
                    <?= e(format_money($totals['paid_cents'])) ?>
                </div>
                <div class="member-stat-sub">
                    of <?= e(format_money($totals['expected_cents'])) ?> expected
                </div>
            </div>

            <div class="member-stat">
                <div class="member-stat-label">Consistency</div>
                <div class="member-stat-value">
                    <?= $totals['consistency_pct'] !== null ? e($totals['consistency_pct']) . '%' : '—' ?>
                </div>
                <div class="member-stat-sub">
                    <?php if ($streaks && $streaks['current_streak'] > 0): ?>
                        <?= (int) $streaks['current_streak'] ?>-week current streak
                    <?php elseif ($streaks && $streaks['longest_streak'] > 0): ?>
                        Longest: <?= (int) $streaks['longest_streak'] ?> weeks
                    <?php else: ?>
                        No payments yet
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- CURRENT WEEK CALLOUT -->
        <?php if ($currentWeek && $currentWeekStatus): ?>
            <?php
            $cwStatusMap = [
                'paid'           => ['Paid', 'var(--green)', 'var(--green-bg)'],
                'prepaid'        => ['Prepaid', 'var(--blue)', 'var(--blue-bg)'],
                'partially_paid' => ['Partially paid', 'var(--amber)', 'var(--amber-bg)'],
                'unpaid'         => ['Not yet paid', 'var(--red)', 'var(--red-bg)'],
                'upcoming'       => ['Upcoming', 'var(--gray-600)', 'var(--gray-100)'],
                'excused'        => ['Excused', 'var(--navy)', 'var(--navy-3)'],
            ];
            [$cwLabel, $cwColor, $cwBg] = $cwStatusMap[$currentWeekStatus] ?? ['—', 'var(--gray-600)', 'var(--gray-100)'];
            $cwAlloc = $allocs[(int) $currentWeek['id']] ?? ['earliest_payment_date' => null];
            ?>
            <div class="member-current-callout" style="background: <?= $cwBg ?>; border-left-color: <?= $cwColor ?>;">
                <div class="member-current-label">Current Week</div>
                <div class="member-current-body">
                    <strong>Week <?= (int) $currentWeek['week_number'] ?></strong>
                    <span class="badge" style="background: <?= $cwColor ?>; color: #fff; margin-left: var(--sp-2);">
                        <?= e($cwLabel) ?>
                    </span>
                </div>
            </div>
        <?php endif; ?>

        <!-- WEEKLY HISTORY TABLE -->
        <div class="card mt-4">
            <div class="flex-between mb-3" style="flex-wrap: wrap; gap: var(--sp-3);">
                <h2 style="margin: 0;">Weekly History</h2>
            </div>

            <?php if (empty($weeks)): ?>
                <p class="text-muted text-center" style="padding: var(--sp-5);">
                    No weeks yet — this member joined after the cycle started.
                </p>
            <?php else: ?>

                <!-- Desktop table -->
                <div class="table-wrap member-history-table" style="box-shadow: none;">
                    <table class="data member-history">
                        <thead>
                            <tr>
                                <th>Week</th>
                                <th>Period</th>
                                <th class="text-right">Paid</th>
                                <th>Status</th>
                                <th>Payment Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $lastMonth = null;
                            foreach ($weeks as $w):
                                $wid = (int) $w['id'];
                                $row = $allocs[$wid] ?? ['total_cents' => 0, 'earliest_payment_date' => null];
                                $isExcused = isset($excs[$wid]);
                                // FIX: Pass memberWeeklyCents
                                $status = determine_week_status($w, $row['total_cents'], $row['earliest_payment_date'], $isExcused, $today, $memberWeeklyCents);
                                $cellClass = 'cell-' . str_replace('_', '-', $status);
                                $cellSym = ['paid'=>'✓','prepaid'=>'✓','partially_paid'=>'◐','unpaid'=>'✗','upcoming'=>'·','excused'=>'⊘'][$status] ?? '?';
                                $statusLabel = ['paid'=>'Paid','prepaid'=>'Prepaid','partially_paid'=>'Partial','unpaid'=>'Unpaid','upcoming'=>'Upcoming','excused'=>'Excused'][$status] ?? $status;

                                $monthLabel = date('F Y', strtotime($w['start_date']));
                                $isCurrent = ($wid === $currentWeekId);
                                $rowId = $isCurrent ? ' id="current-week-row"' : '';

                                if ($monthLabel !== $lastMonth):
                                    $lastMonth = $monthLabel;
                            ?>
                                <tr class="month-divider">
                                    <td colspan="5"><span><?= e($monthLabel) ?></span></td>
                                </tr>
                                <?php endif; ?>

                                <tr<?= $rowId ?> class="<?= $isCurrent ? 'current-week-row' : '' ?>">
                                    <td><strong>W<?= (int) $w['week_number'] ?></strong></td>
                                    <td class="text-sm"><?= e(format_week_range($w['start_date'], $w['end_date'])) ?></td>
                                    <td class="text-right mono"><?= e(format_money_short($row['total_cents'])) ?></td>
                                    <td>
                                        <span class="cell <?= $cellClass ?>"><?= $cellSym ?></span>
                                        <small class="text-muted" style="margin-left: var(--sp-2);"><?= e($statusLabel) ?></small>
                                    </td>
                                    <td class="text-sm text-muted">
                                        <?= $row['earliest_payment_date'] ? e(format_date($row['earliest_payment_date'])) : '—' ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile card list -->
                <div class="member-history-cards">
                    <?php
                    $lastMonthMobile = null;
                    foreach ($weeks as $w):
                        $wid = (int) $w['id'];
                        $row = $allocs[$wid] ?? ['total_cents' => 0, 'earliest_payment_date' => null];
                        $isExcused = isset($excs[$wid]);
                        // FIX: Pass memberWeeklyCents
                        $status = determine_week_status($w, $row['total_cents'], $row['earliest_payment_date'], $isExcused, $today, $memberWeeklyCents);
                        $cellClass = 'cell-' . str_replace('_', '-', $status);
                        $cellSym = ['paid'=>'✓','prepaid'=>'✓','partially_paid'=>'◐','unpaid'=>'✗','upcoming'=>'·','excused'=>'⊘'][$status] ?? '?';
                        $statusLabel = ['paid'=>'Paid','prepaid'=>'Prepaid','partially_paid'=>'Partial','unpaid'=>'Unpaid','upcoming'=>'Upcoming','excused'=>'Excused'][$status] ?? $status;

                        $monthLabel = date('F Y', strtotime($w['start_date']));
                        $isCurrent = ($wid === $currentWeekId);
                        $rowId = $isCurrent ? ' id="current-week-row-mobile"' : '';

                        if ($monthLabel !== $lastMonthMobile):
                            $lastMonthMobile = $monthLabel;
                    ?>
                        <div class="mobile-month-divider"><?= e($monthLabel) ?></div>
                    <?php endif; ?>
                        <div<?= $rowId ?> class="member-history-card <?= $isCurrent ? 'current-week-row' : '' ?>">
                            <div class="mhc-left">
                                <strong>Week <?= (int) $w['week_number'] ?></strong>
                                <small><?= e(format_week_range($w['start_date'], $w['end_date'])) ?></small>
                            </div>
                            <div class="mhc-middle">
                                <span class="mono"><?= e(format_money_short($row['total_cents'])) ?></span>
                            </div>
                            <div class="mhc-right">
                                <span class="cell <?= $cellClass ?>"><?= $cellSym ?></span>
                                <small><?= e($statusLabel) ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

            <?php endif; ?>
        </div>

    <?php elseif (!$cycle): ?>
        <div class="card">
            <p class="text-muted">No active cycle. Contribution history will appear once a cycle is active.</p>
        </div>
    <?php endif; ?>

    </div>
</main>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        var avatar = document.getElementById('member-avatar');
        var fileInput = document.getElementById('photo-upload-input');
        var memberId = avatar.getAttribute('data-member-id');
        var photoUrl = avatar.getAttribute('data-photo-url');
        
        var modal = document.getElementById('photo-preview-modal');
        var modalImg = document.getElementById('photo-preview-img');

        var clickTimeout = null;
        var pressTimeout = null;
        var isLongPress = false;

        avatar.addEventListener('click', function(e) {
            e.preventDefault();
            if (isLongPress) { isLongPress = false; return; }
            if (clickTimeout !== null) {
                clearTimeout(clickTimeout);
                clickTimeout = null;
                triggerUpload();
            } else {
                clickTimeout = setTimeout(function() {
                    clickTimeout = null;
                    openPreview();
                }, 250);
            }
        });

        avatar.addEventListener('mousedown', startPress);
        avatar.addEventListener('touchstart', startPress, {passive: true});
        avatar.addEventListener('mouseup', cancelPress);
        avatar.addEventListener('mouseleave', cancelPress);
        avatar.addEventListener('touchend', cancelPress);
        avatar.addEventListener('touchcancel', cancelPress);

        function startPress(e) {
            isLongPress = false;
            pressTimeout = setTimeout(function() {
                isLongPress = true;
                triggerUpload();
            }, 600);
        }

        function cancelPress() {
            if (pressTimeout) { clearTimeout(pressTimeout); pressTimeout = null; }
        }

        function openPreview() {
            if (!photoUrl) return; 
            modalImg.src = photoUrl;
            modal.classList.add('is-open');
        }

        window.closePreview = function() { modal.classList.remove('is-open'); };
        modal.addEventListener('click', function(e) { if (e.target === modal) closePreview(); });
        document.addEventListener('keydown', function(e) { if (e.key === 'Escape') closePreview(); });

        function triggerUpload() { fileInput.click(); }

        fileInput.addEventListener('change', function() {
            if (!this.files || !this.files[0]) return;
            uploadFile(this.files[0]);
        });

        function uploadFile(file) {
            var formData = new FormData();
            formData.append('photo', file);
            formData.append('member_id', memberId);
            formData.append('action', 'upload');

            avatar.style.opacity = '0.5';

            fetch('<?= BASE_URL ?>/api/upload-photo.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                avatar.style.opacity = '1';
                if (data.ok) {
                    window.location.reload();
                } else {
                    alert('Upload failed: ' + data.error);
                }
            })
            .catch(err => {
                avatar.style.opacity = '1';
                alert('Upload failed. Check your connection.');
                console.error(err);
            });
        }

        var jumpBtns = document.querySelectorAll('[data-jump-current]');
        jumpBtns.forEach(function (btn) {
            btn.addEventListener('click', function (ev) {
                ev.preventDefault();
                var target = document.getElementById('current-week-row') || document.getElementById('current-week-row-mobile');
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    target.classList.add('highlight-flash');
                    setTimeout(function () { target.classList.remove('highlight-flash'); }, 1500);
                }
            });
        });
    });

    window.removePhoto = function() {
        if (!confirm('Are you sure you want to remove this profile picture?')) return;

        var formData = new FormData();
        formData.append('member_id', document.getElementById('member-avatar').getAttribute('data-member-id'));
        formData.append('action', 'remove');

        fetch('<?= BASE_URL ?>/api/upload-photo.php', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if (data.ok) {
                window.location.reload();
            } else {
                alert('Failed to remove: ' + data.error);
            }
        });
    };
</script>

<?php
if ($isAdminMode) {
    admin_footer();
} else {
    public_footer();
}
?>