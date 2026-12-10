<?php
require_once __DIR__ . '/includes/layout.php';

$cycle = get_active_cycle();

public_header('Rankings');

if (!$cycle) {
    echo '<div class="card"><p class="text-muted">No active cycle.</p></div>';
    public_footer();
    exit;
}

$cycleId = (int) $cycle['id'];
$contributors = rank_contributors($cycleId);
$consistent   = rank_consistency($cycleId);
?>

<style>
    /* Minimalist App Leaderboard Styles */
    .app-header {
        margin: var(--sp-4) 0 var(--sp-5);
    }
    .app-header h1 {
        font-size: 1.75rem;
        font-weight: 800;
        color: var(--navy);
        margin: 0;
    }
    
    .leaderboard-section {
        margin-bottom: var(--sp-6);
    }
    
    .section-title {
        display: flex;
        align-items: center;
        font-size: 1.1rem;
        font-weight: 700;
        color: var(--navy);
        margin-bottom: var(--sp-3);
        padding-left: var(--sp-1);
    }
    
    .info-toggle-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        background: var(--gray-200);
        color: var(--gray-600);
        font-size: 0.7rem;
        font-weight: bold;
        cursor: pointer;
        border: none;
        margin-left: var(--sp-2);
    }
    .info-content {
        display: none;
        margin-bottom: var(--sp-3);
        padding: var(--sp-3);
        background: var(--gray-50);
        border-left: 3px solid var(--navy-2);
        border-radius: 0 var(--radius) var(--radius) 0;
        font-size: 0.85rem;
        color: var(--gray-600);
    }
    .info-content.is-visible { display: block; }

    /* Leaderboard List Items */
    .rank-list {
        display: flex;
        flex-direction: column;
        background: var(--white);
        border-radius: var(--radius-lg);
        overflow: hidden;
        box-shadow: var(--shadow-sm);
    }
    
    .rank-item {
        display: flex;
        align-items: center;
        padding: var(--sp-3) var(--sp-4);
        border-bottom: 1px solid var(--gray-100);
    }
    .rank-item:last-child { border-bottom: none; }
    
    .rank-pos {
        font-size: 1.1rem;
        font-weight: 800;
        color: var(--gray-400);
        width: 30px;
        flex-shrink: 0;
    }
    .rank-item.top-1 .rank-pos { color: #EAB308; } /* Gold */
    .rank-item.top-2 .rank-pos { color: #94A3B8; } /* Silver */
    .rank-item.top-3 .rank-pos { color: #B45309; } /* Bronze */

    .rank-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: var(--green-bg);
        color: var(--green);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 0.9rem;
        margin-right: var(--sp-3);
        flex-shrink: 0;
    }
    .rank-avatar img {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
    }

    .rank-details {
        flex: 1;
        min-width: 0; /* Prevents squishing */
    }
    .rank-name {
        font-weight: 600;
        font-size: 0.95rem;
        color: var(--navy);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .rank-sub {
        font-size: 0.75rem;
        color: var(--gray-500);
        margin-top: 2px;
    }

    .rank-right {
        text-align: right;
        margin-left: var(--sp-2);
        flex-shrink: 0;
    }
    .rank-total {
        font-weight: 700;
        color: var(--navy);
        font-size: 1rem;
    }
    
    .badge-sm {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 0.65rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
</style>

<div class="app-header">
    <h2 style="font-weight: 700; border-bottom: 4px solid var(--amber); width: fit-content;">Leaderboard</h2>
</div>

<!-- <div class="app-header">
    <h2 style="font-weight: 700;">Rankings</h2>
</div> -->
<!-- HIGHEST CONTRIBUTORS -->
<div class="leaderboard-section">
    <div class="section-title">
        <!-- 🏆 Highest Contributors -->
          Highest Contributors
        <button type="button" class="info-toggle-btn" onclick="toggleInfo('info-contributors')">i</button>
    </div>
    
    <div id="info-contributors" class="info-content">
        Ranked by total amount contributed during this cycle.
    </div>

    <?php if (empty($contributors)): ?>
        <p class="text-muted">No contributions recorded yet.</p>
    <?php else: ?>
        <div class="rank-list">
            <?php foreach ($contributors as $r): ?>
                <div class="rank-item <?= $r['rank'] <= 3 ? 'top-' . $r['rank'] : '' ?>">
                    <!-- <div class="rank-pos">#<?= $r['rank'] ?></div> -->
                    <div class="rank-pos"><?= $r['rank'] ?></div>
                    
                    <div class="rank-avatar">
                        <?php if ($u = photo_url($r['member']['profile_photo'])): ?>
                            <img src="<?= e($u) ?>" alt="">
                        <?php else: ?>
                            <?= e(avatar_initials($r['member']['full_name'])) ?>
                        <?php endif; ?>
                    </div>
                    
                    <div class="rank-details">
                        <div class="rank-name">
                            <a href="member.php?id=<?= (int) $r['member']['id'] ?>" style="color: inherit; text-decoration: none;">
                                <?= e($r['member']['full_name']) ?>
                            </a>
                        </div>
                    </div>
                    
                    <div class="rank-right">
                        <div class="rank-total"><?= e(format_money_short($r['total_cents'])) ?></div>
                        <?php if ($r['rank'] === 1): ?><span class="badge-sm badge-gold" style="background:#fef08a; color:#854d0e;">Gold</span><?php endif; ?>
                        <?php if ($r['rank'] === 2): ?><span class="badge-sm badge-silver" style="background:#e2e8f0; color:#475569;">Silver</span><?php endif; ?>
                        <?php if ($r['rank'] === 3): ?><span class="badge-sm badge-bronze" style="background:#fed7aa; color:#9a3412;">Bronze</span><?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- MOST CONSISTENT PAYERS -->
<div class="leaderboard-section">
    <div class="section-title">
        <!-- ⭐ Most Consistent Payers -->
          Most Consistent Payers
        <button type="button" class="info-toggle-btn" onclick="toggleInfo('info-consistency')">i</button>
    </div>
    
    <div id="info-consistency" class="info-content">
        Ranked by on-time payment rate, then eventual fulfilment rate, then longest consecutive on-time streak. Prepaid contributions count as on time; late payments still count when eventually settled.
    </div>

    <?php if (empty($consistent)): ?>
        <p class="text-muted">No contributions recorded yet.</p>
    <?php else: ?>
        <div class="rank-list">
            <?php foreach ($consistent as $r): ?>
                <div class="rank-item <?= $r['rank'] <= 3 ? 'top-' . $r['rank'] : '' ?>">
                    <!-- <div class="rank-pos">#<?= $r['rank'] ?></div> -->
                     <div class="rank-pos"><?= $r['rank'] ?></div>
                    
                    <div class="rank-avatar">
                        <?php if ($u = photo_url($r['member']['profile_photo'])): ?>
                            <img src="<?= e($u) ?>" alt="">
                        <?php else: ?>
                            <?= e(avatar_initials($r['member']['full_name'])) ?>
                        <?php endif; ?>
                    </div>
                    
                    <div class="rank-details">
                        <div class="rank-name">
                            <a href="member.php?id=<?= (int) $r['member']['id'] ?>" style="color: inherit; text-decoration: none;">
                                <?= e($r['member']['full_name']) ?>
                            </a>
                        </div>
                        <div class="rank-sub">
                            <?= e($r['on_time_pct']) ?>% on time · <?= e($r['eventual_fulfilment_pct']) ?>% fulfilled · <?= (int) $r['streak'] ?>-week on-time streak
                        </div>
                    </div>
                    
                    <div class="rank-right">
                        <?php if ($r['rank'] === 1): ?><span class="badge-sm badge-gold" style="background:#fef08a; color:#854d0e;">Top</span><?php endif; ?>
                        <?php if ($r['rank'] === 2): ?><span class="badge-sm badge-silver" style="background:#e2e8f0; color:#475569;">2nd</span><?php endif; ?>
                        <?php if ($r['rank'] === 3): ?><span class="badge-sm badge-bronze" style="background:#fed7aa; color:#9a3412;">3rd</span><?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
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