<?php
require_once __DIR__ . '/includes/layout.php';

$cycle = get_active_cycle();
$summary = $cycle ? current_week_summary((int) $cycle['id']) : null;
$cycleId = $cycle ? (int) $cycle['id'] : 0;

// Pay Now is shown only when an administrator has enabled and completed the settings.
$paymentSettings = get_payment_settings();
$whatsappDigits = preg_replace('/\D+/', '', $paymentSettings['treasurer_whatsapp']);
$paymentReady = $paymentSettings['payment_details_enabled'] === '1'
    && trim($paymentSettings['bank_name']) !== ''
    && trim($paymentSettings['account_name']) !== ''
    && preg_match('/^\d{5,34}$/', preg_replace('/\D+/', '', $paymentSettings['account_number']))
    && preg_match('/^[1-9]\d{7,14}$/', $whatsappDigits);

// Summary cards
$activeCount = $cycle
    ? (int) db_fetch_value(
        "SELECT COUNT(*) FROM members
         WHERE joined_at <= ? AND status = 'active'",
        's', [$cycle['end_date']]
      )
    : 0;

$totalsAgg = ['expected' => 0, 'paid' => 0, 'outstanding' => 0];
if ($cycle) {
    $all = all_member_summaries($cycleId);
    foreach ($all as $s) {
        $totalsAgg['expected']    += $s['totals']['expected_cents'];
        $totalsAgg['outstanding'] += $s['totals']['outstanding_cents'];
    }
    
    // FIX: Pull the exact cash received directly from the transaction table
    $totalsAgg['paid'] = money_to_cents((string) db_fetch_value(
        "SELECT COALESCE(SUM(amount_received), 0)
         FROM payment_transactions
         WHERE cycle_id=? AND status='valid' AND is_reset=0",
        'i', [$cycleId]
    ));
}

// Top 3 contributors + top 3 consistent
$topContributors = $cycle ? array_slice(rank_contributors($cycleId), 0, 3) : [];
$topConsistent   = $cycle ? array_slice(rank_consistency($cycleId), 0, 3) : [];

// Recent payments
$recent = $cycle ? db_fetch_all(
    "SELECT pt.id, pt.amount_received, pt.payment_date, pt.created_at,
            m.full_name, m.id AS member_id
     FROM payment_transactions pt
     JOIN members m ON m.id = pt.member_id
     WHERE pt.cycle_id = ? AND pt.status = 'valid' AND pt.is_reset = 0
     ORDER BY pt.created_at DESC, pt.id DESC
     LIMIT 5",
    'i', [$cycleId]
) : [];

public_header('Home', (bool) $paymentReady);
?>

<div class="dashboard-home">
<!-- <section class="mobile-screen-heading" aria-labelledby="mobile-home-title">
    <div class="mobile-screen-heading-copy">
        <span class="mobile-kicker">PUBLIC CONTRIBUTION PORTAL</span>
        <h1 id="mobile-home-title">Contribution overview</h1>
        <p>Follow weekly collections, member activity and contribution consistency.</p>
    </div>
    <span class="mobile-heading-mark" aria-hidden="true">ZT</span>
</section> -->

<?php if ($cycle): ?>
    <section class="current-week">
        <span class="week-label">CURRENT CONTRIBUTION WEEK</span>
        <?php if ($summary): ?>
            <h2>Week <?= (int) $summary['week']['week_number'] ?> - <span class="week-date"><?= e(format_week_range($summary['week']['start_date'], $summary['week']['end_date'])) ?></span></h2>

            <!-- New inline layout for stats -->
            <div class="week-stats-row">
                <div class="week-stat-box">
                    <div class="week-stat-label">Expected</div>
                    <div class="week-stat-value"><?= e($summary['expected']) ?></div>
                </div>
                <div class="week-stat-box">
                    <div class="week-stat-label">Collected</div>
                    <div class="week-stat-value"><?= e($summary['collected']) ?></div>
                </div>
            </div>

            <div class="progress">
                <div class="progress-bar" style="width: <?= min(100, $summary['progress_pct']) ?>%;"></div>
            </div>
            <div class="progress-meta">
                <span><?= e($summary['progress_pct']) ?>% collected</span>
                <span><?= (int) $summary['paid_count'] ?> of <?= (int) ($summary['paid_count'] + $summary['not_paid_count']) ?> members paid</span>
            </div>
        <?php else: ?>
            <h2>Cycle not currently running</h2>
            <p class="week-dates">Next cycle has not started or current cycle has ended.</p>
        <?php endif; ?>
    </section>
<?php endif; ?>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-label">Active Members</div>
        <div class="stat-value"><?= (int) $activeCount ?></div>
        <div class="stat-sub">Contributing this cycle</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Expected</div>
        <div class="stat-value"><?= e(format_money_short($totalsAgg['expected'])) ?></div>
        <div class="stat-sub">Across full cycle</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Collected</div>
        <div class="stat-value" style="color: var(--green);"><?= e(format_money_short($totalsAgg['paid'])) ?></div>
        <div class="stat-sub">Recorded to date</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Outstanding</div>
        <div class="stat-value" style="color: var(--red);"><?= e(format_money_short($totalsAgg['outstanding'])) ?></div>
        <div class="stat-sub">Still owed</div>
    </div>
</div>

<div class="card">
    <h2 style="margin-top: 0;">Find a Member</h2>
    <div class="search-bar" style="margin: 0 0 var(--sp-4);">
        <input type="text" id="home-member-search" placeholder="Search by member name…" autocomplete="off">
    </div>
    
    <div id="home-member-results"></div>

    <p class="text-muted text-sm mt-3" style="margin-bottom: 0;">
        <a href="members.php">Browse all members →</a>
    </p>
</div>

<?php if (!empty($topContributors)): ?>
<div class="card mt-4">
    <div class="flex-between mb-3">
        <h2 style="margin: 0;">🏆 Highest Contributors</h2>
        <a href="rankings.php#contributors" class="btn btn-sm btn-ghost">View all</a>
    </div>
    <?php foreach ($topContributors as $i => $r): ?>
        <div class="rank-row <?= $r['rank'] <= 3 ? 'top-' . $r['rank'] : '' ?>">
            <div class="rank-number"><?= $r['rank'] ?></div>
            <div class="avatar">
                <?php if ($u = photo_url($r['member']['profile_photo'])): ?>
                    <img src="<?= e($u) ?>" alt="">
                <?php else: ?>
                    <?= e(avatar_initials($r['member']['full_name'])) ?>
                <?php endif; ?>
            </div>
            <div class="rank-info">
                <strong><a href="member.php?id=<?= (int) $r['member']['id'] ?>"><?= e($r['member']['full_name']) ?></a></strong>
                <?php if ($r['rank'] === 1): ?><span class="badge badge-gold">Gold</span><?php endif; ?>
                <?php if ($r['rank'] === 2): ?><span class="badge badge-silver">Silver</span><?php endif; ?>
                <?php if ($r['rank'] === 3): ?><span class="badge badge-bronze">Bronze</span><?php endif; ?>
            </div>
            <div class="rank-amount"><?= e(format_money_short($r['total_cents'])) ?></div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!empty($topConsistent)): ?>
<div class="card mt-4">
    <div class="flex-between mb-3">
        <h2 style="margin: 0;">⭐ Most Consistent Payers</h2>
        <a href="rankings.php#consistency" class="btn btn-sm btn-ghost">View all</a>
    </div>
    <?php foreach ($topConsistent as $r): ?>
        <div class="rank-row <?= $r['rank'] <= 3 ? 'top-' . $r['rank'] : '' ?>">
            <div class="rank-number"><?= $r['rank'] ?></div>
            <div class="avatar">
                <?php if ($u = photo_url($r['member']['profile_photo'])): ?>
                    <img src="<?= e($u) ?>" alt="">
                <?php else: ?>
                    <?= e(avatar_initials($r['member']['full_name'])) ?>
                <?php endif; ?>
            </div>
            <div class="rank-info">
                <strong><a href="member.php?id=<?= (int) $r['member']['id'] ?>"><?= e($r['member']['full_name']) ?></a></strong>
                <small class="text-muted"><?= e($r['on_time_pct']) ?>% on time · <?= e($r['eventual_fulfilment_pct']) ?>% fulfilled</small>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!empty($recent)): ?>
<div class="card mt-4">
    <h2 style="margin-top: 0;">Recent Activity</h2>
    <div class="table-wrap" style="box-shadow: none;">
        <table class="data mobile-recent-table">
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Amount</th>
                    <th>Payment date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent as $r): ?>
                    <tr>
                        <td><a href="member.php?id=<?= (int) $r['member_id'] ?>"><?= e($r['full_name']) ?></a></td>
                        <td class="mono"><?= e(format_money(money_to_cents($r['amount_received']))) ?></td>
                        <td><?= e(format_date($r['payment_date'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
</div><!-- /.dashboard-home -->

<script src="assets/js/search.js?v=<?= asset_version('assets/js/search.js') ?>"></script>
<script>
    LiveSearch.attach({
        input:      '#home-member-search',
        results:    '#home-member-results',
        endpoint:   'api/search-members.php',
        mode:       'table',
        urlSync:    false,
        scope:      'public',
        memberLink: 'member.php?id='
    });
</script>

<?php if ($paymentReady): ?>
    <?php
        $accountNumber = preg_replace('/\D+/', '', $paymentSettings['account_number']);
        $whatsappMessage = 'Good day. I have made my contribution. Please find my payment receipt or transaction screenshot attached for confirmation.';
        $whatsappUrl = 'https://wa.me/' . $whatsappDigits . '?text=' . rawurlencode($whatsappMessage);
    ?>
    <div class="pay-modal-backdrop" id="pay-now-modal" hidden>
        <section class="pay-modal" role="dialog" aria-modal="true" aria-labelledby="pay-modal-title" aria-describedby="pay-modal-description" tabindex="-1">
            <div class="pay-modal-handle" aria-hidden="true"></div>
            <div class="pay-modal-header">
                <div>
                    <!-- <p class="pay-modal-eyebrow">ZAWIYYATUT TIJANIYYA</p> -->
                    <h2 id="pay-modal-title">Make a Contribution</h2>
                    <p id="pay-modal-description">Use the bank details below to make your contribution.</p>
                </div>
                <button type="button" class="pay-modal-close" data-pay-modal-close aria-label="Close payment details">&times;</button>
            </div>

            <div class="pay-modal-section">
                <h3>Bank Account Details</h3>
                <dl class="pay-account-list">
                    <div class="pay-account-row">
                        <dt>Bank Name</dt>
                        <dd><?= e($paymentSettings['bank_name']) ?></dd>
                    </div>
                    <div class="pay-account-row">
                        <dt>Account Name</dt>
                        <dd><?= e($paymentSettings['account_name']) ?></dd>
                    </div>
                    <div class="pay-account-row pay-account-number-row">
                        <dt>Account Number</dt>
                        <dd>
                            <span class="pay-account-number" id="pay-account-number-value"><?= e($accountNumber) ?></span>
                            <button type="button" class="pay-copy-btn" data-copy-value="<?= e($accountNumber) ?>" data-copy-label="Copy" data-copy-kind="account">Copy</button>
                        </dd>
                    </div>
                </dl>
            </div>

            <div class="pay-instructions">
                <h3>After making your payment</h3>
                <p>Please send your payment receipt or transaction screenshot to the treasurer for confirmation.</p>
            </div>

            <div class="pay-treasurer">
                <h3>Treasurer's WhatsApp</h3>
                <p class="pay-treasurer-number" id="pay-treasurer-number-value"><?= e($paymentSettings['treasurer_whatsapp']) ?></p>
                <div class="pay-treasurer-actions">
                    <button type="button" class="pay-copy-btn pay-copy-phone" data-copy-label="Copy Number" data-copy-kind="phone" data-copy-value="<?= e($paymentSettings['treasurer_whatsapp']) ?>">Copy Number</button>
                    <a class="pay-whatsapp-btn" href="<?= e($whatsappUrl) ?>" target="_blank" rel="noopener noreferrer">
                        <svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M20.52 3.48A11.8 11.8 0 0 0 12.1 0C5.55 0 .22 5.33.22 11.88c0 2.1.55 4.15 1.6 5.96L.12 24l6.3-1.65a11.86 11.86 0 0 0 5.68 1.45h.01c6.55 0 11.88-5.33 11.88-11.88 0-3.17-1.23-6.15-3.47-8.44ZM12.1 21.78a9.9 9.9 0 0 1-5.04-1.38l-.36-.21-3.74.98 1-3.65-.24-.38a9.85 9.85 0 0 1-1.52-5.26c0-5.46 4.45-9.91 9.91-9.91 2.65 0 5.14 1.03 7.01 2.9a9.86 9.86 0 0 1 2.9 7.01c0 5.46-4.45 9.9-9.92 9.9Zm5.44-7.42c-.3-.15-1.77-.87-2.05-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.95 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.47-.89-.79-1.49-1.77-1.66-2.07-.18-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.18.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.49s1.07 2.89 1.22 3.09c.15.2 2.1 3.2 5.08 4.49.71.31 1.27.5 1.7.64.71.23 1.36.2 1.87.12.57-.08 1.77-.72 2.02-1.42.25-.7.25-1.3.18-1.42-.08-.13-.28-.2-.58-.35Z"/></svg>
                        WhatsApp Treasurer
                    </a>
                </div>
            </div>

            <p class="pay-verification-note">Your contribution will reflect in your account after payment verification.</p>
            <p class="pay-modal-status" id="pay-modal-status" role="status" aria-live="polite"></p>
        </section>
    </div>
<?php endif; ?>

<?php public_footer(); ?>