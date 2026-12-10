<?php
/**
 * Calculation Engine
 * Updated for per-member weekly amounts and pure integer math.
 */

require_once __DIR__ . '/db.php';

function current_date(): string
{
    if (!empty($GLOBALS['__current_date_override'])) return $GLOBALS['__current_date_override'];
    return date('Y-m-d');
}
function set_current_date_override(?string $date): void
{
    if ($date === null) unset($GLOBALS['__current_date_override']);
    else {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new InvalidArgumentException("Invalid date override: {$date}");
        }
        $GLOBALS['__current_date_override'] = $date;
    }
}

// Pure integer math
function money_to_cents(?string $amount): int
{
    return (int) trim((string)$amount);
}
function cents_to_money(int $cents): string
{
    return (string) $cents;
}

function get_active_cycle(): ?array
{
    static $cache = null, $loaded = false;
    if ($loaded) return $cache;
    $cache = db_fetch_one("SELECT * FROM cycles WHERE status='active' ORDER BY id DESC LIMIT 1");
    $loaded = true;
    return $cache;
}
function get_cycle(int $cycle_id): ?array
{
    return db_fetch_one("SELECT * FROM cycles WHERE id=?", 'i', [$cycle_id]);
}
function get_cycle_weeks(int $cycle_id): array
{
    static $cache = [];
    if (isset($cache[$cycle_id])) return $cache[$cycle_id];
    $rows = db_fetch_all(
        "SELECT * FROM contribution_weeks WHERE cycle_id=? AND is_reset=0 ORDER BY week_number ASC",
        'i', [$cycle_id]
    );
    return $cache[$cycle_id] = $rows;
}
function get_current_week(int $cycle_id): ?array
{
    $today = current_date();
    return db_fetch_one(
        "SELECT * FROM contribution_weeks
         WHERE cycle_id=? AND is_reset=0 AND start_date<=? AND end_date>=? LIMIT 1",
        'iss', [$cycle_id, $today, $today]
    );
}

function member_eligible_weeks(int $member_id, int $cycle_id): array
{
    $member = db_fetch_one("SELECT joined_at FROM members WHERE id=?", 'i', [$member_id]);
    if (!$member) return [];
    $joined = $member['joined_at'];
    $eligible = [];
    foreach (get_cycle_weeks($cycle_id) as $w) {
        if ($joined <= $w['end_date']) $eligible[] = $w;
    }
    return $eligible;
}

function member_week_allocations(int $member_id, int $cycle_id): array
{
    $rows = db_fetch_all(
        "SELECT pa.contribution_week_id,
                SUM(pa.allocated_amount) AS total,
                MIN(pt.payment_date)     AS earliest_payment_date
         FROM payment_allocations pa
         JOIN payment_transactions pt ON pt.id = pa.payment_transaction_id
         WHERE pa.member_id=? AND pt.cycle_id=?
           AND pt.status='valid' AND pa.is_reset=0 AND pt.is_reset=0
         GROUP BY pa.contribution_week_id",
        'ii', [$member_id, $cycle_id]
    );
    $out = [];
    foreach ($rows as $r) {
        $out[(int) $r['contribution_week_id']] = [
            'total_cents'          => money_to_cents($r['total']),
            'earliest_payment_date' => $r['earliest_payment_date'],
        ];
    }
    return $out;
}

function member_week_exceptions(int $member_id, int $cycle_id): array
{
    $rows = db_fetch_all(
        "SELECT contribution_week_id FROM week_exceptions
         WHERE member_id=? AND cycle_id=? AND is_reset=0",
        'ii', [$member_id, $cycle_id]
    );
    $out = [];
    foreach ($rows as $r) $out[(int) $r['contribution_week_id']] = true;
    return $out;
}

function determine_week_status(
    array $week,
    int $allocated_cents,
    ?string $earliest_payment_date,
    bool $is_excused,
    string $today,
    int $member_expected_cents
): string {
    if ($is_excused) return 'excused';
    $expected = $member_expected_cents;
    if ($expected > 0 && $allocated_cents >= $expected) {
        if ($earliest_payment_date !== null && $earliest_payment_date < $week['start_date']) {
            return 'prepaid';
        }
        return 'paid';
    }
    if ($allocated_cents > 0) return 'partially_paid';
    if ($week['start_date'] > $today) return 'upcoming';
    return 'unpaid';
}

function week_has_become_due(array $week, string $today): bool
{
    return $today > $week['end_date'];
}

function member_totals(int $member_id, int $cycle_id): ?array
{
    $member = db_fetch_one("SELECT id, full_name, joined_at, status, weekly_amount FROM members WHERE id=?", 'i', [$member_id]);
    if (!$member) return null;

    $memberWeeklyCents = money_to_cents($member['weekly_amount']);
    $weeks      = member_eligible_weeks($member_id, $cycle_id);
    $allocations = member_week_allocations($member_id, $cycle_id);
    $exceptions  = member_week_exceptions($member_id, $cycle_id);
    $today       = current_date();

    $expectedCents = $paidCents = 0;
    $weeksPaid = $weeksPrepaid = $weeksPartial = $weeksUnpaid = 0;
    $weeksUpcoming = $weeksExcused = $weeksDue = $weeksFullyPaidDue = 0;

    foreach ($weeks as $w) {
        $wid = (int) $w['id'];
        $row = $allocations[$wid] ?? ['total_cents' => 0, 'earliest_payment_date' => null];
        $alloc = $row['total_cents'];
        $payDate = $row['earliest_payment_date'];
        $isExcused = isset($exceptions[$wid]);
        
        $status = determine_week_status($w, $alloc, $payDate, $isExcused, $today, $memberWeeklyCents);

        $paidCents += $alloc;

        if ($isExcused) { $weeksExcused++; continue; }

        $expectedCents += $memberWeeklyCents;
        switch ($status) {
            case 'paid':           $weeksPaid++;    break;
            case 'prepaid':        $weeksPrepaid++; break;
            case 'partially_paid': $weeksPartial++; break;
            case 'unpaid':         $weeksUnpaid++;  break;
            case 'upcoming':       $weeksUpcoming++;break;
        }

        if (week_has_become_due($w, $today)) {
            $weeksDue++;
            if ($status === 'paid' || $status === 'prepaid') {
                $weeksFullyPaidDue++;
            }
        }
    }

    $outstandingCents = max(0, $expectedCents - $paidCents);
    $consistencyPct = $weeksDue > 0 ? round($weeksFullyPaidDue / $weeksDue * 100, 2) : null;

    return [
        'member_id'         => $member_id,
        'cycle_id'          => $cycle_id,
        'expected_cents'    => $expectedCents,
        'paid_cents'        => $paidCents,
        'outstanding_cents' => $outstandingCents,
        'expected'          => cents_to_money($expectedCents),
        'paid'              => cents_to_money($paidCents),
        'outstanding'       => cents_to_money($outstandingCents),
        'weeks_paid'        => $weeksPaid,
        'weeks_prepaid'     => $weeksPrepaid,
        'weeks_partial'     => $weeksPartial,
        'weeks_unpaid'      => $weeksUnpaid,
        'weeks_upcoming'    => $weeksUpcoming,
        'weeks_excused'     => $weeksExcused,
        'weeks_due'         => $weeksDue,
        'consistency_pct'   => $consistencyPct,
        'is_up_to_date'     => $weeksDue === 0 ? null : ($outstandingCents === 0),
    ];
}

function member_streaks(int $member_id, int $cycle_id): array
{
    $member = db_fetch_one("SELECT joined_at, weekly_amount FROM members WHERE id=?", 'i', [$member_id]);
    $memberWeeklyCents = $member ? money_to_cents($member['weekly_amount']) : 0;

    $weeks      = member_eligible_weeks($member_id, $cycle_id);
    $allocations = member_week_allocations($member_id, $cycle_id);
    $exceptions  = member_week_exceptions($member_id, $cycle_id);
    $today       = current_date();

    $statuses = [];
    foreach ($weeks as $w) {
        $wid = (int) $w['id'];
        $row = $allocations[$wid] ?? ['total_cents' => 0, 'earliest_payment_date' => null];
        $isExcused = isset($exceptions[$wid]);
        $statuses[] = [
            'week'   => $w,
            'status' => determine_week_status($w, $row['total_cents'], $row['earliest_payment_date'], $isExcused, $today, $memberWeeklyCents),
        ];
    }

    $currentRun = $longest = 0;
    $longestStart = $longestEnd = $runningStart = null;

    foreach ($statuses as $s) {
        $w = $s['week'];
        if ($w['start_date'] > $today) break;
        if ($s['status'] === 'excused') continue;
        if ($s['status'] === 'paid' || $s['status'] === 'prepaid') {
            $currentRun++;
            if ($runningStart === null) $runningStart = (int) $w['id'];
            if ($currentRun > $longest) {
                $longest = $currentRun;
                $longestStart = $runningStart;
                $longestEnd = (int) $w['id'];
            }
        } elseif (week_has_become_due($w, $today)) {
            $currentRun = 0;
            $runningStart = null;
        }
    }

    $currentStreak = 0;
    $currentStreakStart = null;
    for ($i = count($statuses) - 1; $i >= 0; $i--) {
        $s = $statuses[$i];
        $w = $s['week'];
        if ($w['start_date'] > $today) continue;
        if ($s['status'] === 'excused') continue;
        if ($s['status'] === 'paid' || $s['status'] === 'prepaid') {
            $currentStreak++;
            $currentStreakStart = (int) $w['id'];
        } elseif (week_has_become_due($w, $today)) {
            break;
        }
    }

    return [
        'longest_streak'               => $longest,
        'longest_streak_start_week_id' => $longestStart,
        'longest_streak_end_week_id'   => $longestEnd,
        'current_streak'               => $currentStreak,
        'current_streak_start_week_id' => $currentStreakStart,
    ];
}

function week_earliest_payment_date(int $member_id, int $week_id): ?string
{
    $row = db_fetch_one(
        "SELECT MIN(pt.payment_date) AS d
         FROM payment_allocations pa
         JOIN payment_transactions pt ON pt.id=pa.payment_transaction_id
         WHERE pa.member_id=? AND pa.contribution_week_id=?
           AND pt.status='valid' AND pa.is_reset=0 AND pt.is_reset=0",
        'ii', [$member_id, $week_id]
    );
    return $row['d'] ?? null;
}

function rank_contributors(int $cycle_id, string $period = 'cycle'): array
{
    if ($period === 'all_time') {
        $rows = db_fetch_all(
            "SELECT m.id, m.full_name, m.profile_photo, m.status AS member_status,
                    COALESCE((SELECT SUM(pa.allocated_amount)
                              FROM payment_allocations pa
                              JOIN payment_transactions pt ON pt.id=pa.payment_transaction_id
                              WHERE pa.member_id=m.id AND pt.status='valid'
                                AND pa.is_reset=0 AND pt.is_reset=0), 0) AS total
             FROM members m WHERE m.status='active' ORDER BY total DESC, m.full_name ASC"
        );
    } else {
        $rows = db_fetch_all(
            "SELECT m.id, m.full_name, m.profile_photo, m.status AS member_status,
                    COALESCE((SELECT SUM(pa.allocated_amount)
                              FROM payment_allocations pa
                              JOIN payment_transactions pt ON pt.id=pa.payment_transaction_id
                              WHERE pa.member_id=m.id AND pt.cycle_id=?
                                AND pt.status='valid' AND pa.is_reset=0 AND pt.is_reset=0), 0) AS total
             FROM members m
             JOIN cycles c ON c.id=?
             WHERE m.joined_at <= c.end_date AND m.status='active'
             ORDER BY total DESC, m.full_name ASC",
            'ii', [$cycle_id, $cycle_id]
        );
    }
    $out = []; $rank = 0; $prev = null;
    foreach ($rows as $i => $r) {
        if ($prev === null || $r['total'] !== $prev) $rank = $i + 1;
        $out[] = [
            'rank' => $rank,
            'member' => $r,
            'total_cents' => money_to_cents($r['total']),
            'total' => cents_to_money(money_to_cents($r['total'])),
        ];
        $prev = $r['total'];
    }
    return $out;
}

/**
 * Consistency-only metrics.
 *
 * This deliberately does not call member_totals(), member_streaks(),
 * determine_week_status(), or change any financial calculation. It reads
 * valid payment allocations and evaluates each completed weekly obligation
 * against that week's stored due_date.
 */
function member_consistency_metrics(int $member_id, int $cycle_id): array
{
    $member = db_fetch_one(
        "SELECT id, joined_at, weekly_amount FROM members WHERE id=?",
        'i', [$member_id]
    );
    if (!$member) {
        return [
            'due_weeks' => 0,
            'on_time_weeks' => 0,
            'eventually_fulfilled_weeks' => 0,
            'on_time_pct' => 0.0,
            'eventual_fulfilment_pct' => 0.0,
            'longest_on_time_streak' => 0,
            'streak_tiebreak_date' => '9999-12-31',
        ];
    }

    $expectedCents = money_to_cents($member['weekly_amount']);
    $weeks = member_eligible_weeks($member_id, $cycle_id);
    $exceptions = member_week_exceptions($member_id, $cycle_id);
    $today = current_date();

    // Keep transaction dates attached to their actual week allocations.
    $allocationRows = db_fetch_all(
        "SELECT pa.contribution_week_id, pa.allocated_amount, pt.payment_date,
                pt.id AS transaction_id, pa.id AS allocation_id
         FROM payment_allocations pa
         JOIN payment_transactions pt ON pt.id=pa.payment_transaction_id
         WHERE pa.member_id=? AND pt.cycle_id=?
           AND pt.status='valid' AND pa.is_reset=0 AND pt.is_reset=0
         ORDER BY pt.payment_date ASC, pt.id ASC, pa.id ASC",
        'ii', [$member_id, $cycle_id]
    );

    $byWeek = [];
    foreach ($allocationRows as $row) {
        $weekId = (int) $row['contribution_week_id'];
        $byWeek[$weekId][] = [
            'amount_cents' => money_to_cents($row['allocated_amount']),
            'payment_date' => $row['payment_date'],
        ];
    }

    $dueWeeks = 0;
    $onTimeWeeks = 0;
    $eventuallyFulfilledWeeks = 0;
    $currentRun = 0;
    $longestRun = 0;
    $longestRunStartCompletionDate = '9999-12-31';
    $runningStartCompletionDate = null;

    foreach ($weeks as $week) {
        $weekId = (int) $week['id'];
        if (isset($exceptions[$weekId])) {
            // Excused weeks do not enter the denominator and do not break a streak.
            continue;
        }

        $deadline = $week['due_date'] ?? $week['end_date'];
        // The deadline day itself is still open; evaluate only after it passes.
        if ($deadline >= $today) {
            continue;
        }

        $dueWeeks++;
        $allPaidCents = 0;
        $paidByDeadlineCents = 0;
        $completionDate = null;
        $cumulativeByDeadline = 0;

        foreach ($byWeek[$weekId] ?? [] as $allocation) {
            $allPaidCents += $allocation['amount_cents'];
            if ($allocation['payment_date'] <= $deadline) {
                $paidByDeadlineCents += $allocation['amount_cents'];
                if ($completionDate === null && $expectedCents > 0) {
                    $cumulativeByDeadline += $allocation['amount_cents'];
                    if ($cumulativeByDeadline >= $expectedCents) {
                        $completionDate = $allocation['payment_date'];
                    }
                }
            }
        }

        $eventuallyFulfilled = $expectedCents > 0 && $allPaidCents >= $expectedCents;
        $paidOnTime = $expectedCents > 0 && $paidByDeadlineCents >= $expectedCents;

        if ($eventuallyFulfilled) {
            $eventuallyFulfilledWeeks++;
        }

        if ($paidOnTime) {
            $onTimeWeeks++;
            $currentRun++;
            if ($runningStartCompletionDate === null) {
                $runningStartCompletionDate = $completionDate ?? '9999-12-31';
            }
            if ($currentRun > $longestRun) {
                $longestRun = $currentRun;
                $longestRunStartCompletionDate = $runningStartCompletionDate;
            }
        } else {
            $currentRun = 0;
            $runningStartCompletionDate = null;
        }
    }

    return [
        'due_weeks' => $dueWeeks,
        'on_time_weeks' => $onTimeWeeks,
        'eventually_fulfilled_weeks' => $eventuallyFulfilledWeeks,
        'on_time_pct' => $dueWeeks > 0 ? round($onTimeWeeks / $dueWeeks * 100, 2) : 0.0,
        'eventual_fulfilment_pct' => $dueWeeks > 0 ? round($eventuallyFulfilledWeeks / $dueWeeks * 100, 2) : 0.0,
        'longest_on_time_streak' => $longestRun,
        'streak_tiebreak_date' => $longestRunStartCompletionDate,
    ];
}

function rank_consistency(int $cycle_id, string $mode = 'longest_streak'): array
{
    // $mode is retained for call compatibility; the approved ranking always
    // prioritises on-time rate, fulfilment rate, then longest on-time streak.
    $members = db_fetch_all(
        "SELECT m.id, m.full_name, m.profile_photo, m.status AS member_status
         FROM members m JOIN cycles c ON c.id=?
         WHERE m.joined_at <= c.end_date ORDER BY m.full_name ASC",
        'i', [$cycle_id]
    );

    $rows = [];
    foreach ($members as $member) {
        $metrics = member_consistency_metrics((int) $member['id'], $cycle_id);
        $rows[] = [
            'member' => $member,
            'streak' => $metrics['longest_on_time_streak'],
            'consistency_pct' => $metrics['on_time_pct'],
            'on_time_pct' => $metrics['on_time_pct'],
            'eventual_fulfilment_pct' => $metrics['eventual_fulfilment_pct'],
            'due_weeks' => $metrics['due_weeks'],
            'on_time_weeks' => $metrics['on_time_weeks'],
            'eventually_fulfilled_weeks' => $metrics['eventually_fulfilled_weeks'],
            'tiebreak_date' => $metrics['streak_tiebreak_date'],
        ];
    }

    usort($rows, function ($a, $b) {
        if ($a['on_time_pct'] !== $b['on_time_pct']) {
            return $b['on_time_pct'] <=> $a['on_time_pct'];
        }
        if ($a['eventual_fulfilment_pct'] !== $b['eventual_fulfilment_pct']) {
            return $b['eventual_fulfilment_pct'] <=> $a['eventual_fulfilment_pct'];
        }
        if ($a['streak'] !== $b['streak']) {
            return $b['streak'] <=> $a['streak'];
        }
        return strcmp($a['tiebreak_date'], $b['tiebreak_date']);
    });

    $out = [];
    $rank = 0;
    $previous = null;
    foreach ($rows as $index => $row) {
        $rankKey = [
            $row['on_time_pct'],
            $row['eventual_fulfilment_pct'],
            $row['streak'],
            $row['tiebreak_date'],
        ];
        if ($previous === null || $rankKey !== $previous) {
            $rank = $index + 1;
        }
        $out[] = ['rank' => $rank] + $row;
        $previous = $rankKey;
    }
    return $out;
}

function reset_gate_open(int $cycle_id): bool
{
    $cycle = get_cycle($cycle_id);
    return $cycle ? current_date() > $cycle['end_date'] : false;
}

function current_week_summary(int $cycle_id): ?array
{
    $week = get_current_week($cycle_id);
    if (!$week) return null;
    $weekId = (int) $week['id'];

    // FIX: Use end_date to include anyone who joined this week
    $members = db_fetch_all(
        "SELECT m.id, m.weekly_amount FROM members m WHERE m.joined_at <= ? AND m.status='active' ORDER BY m.full_name ASC",
        's', [$week['end_date']]
    );
    
    $excRows = db_fetch_all(
        "SELECT member_id FROM week_exceptions WHERE contribution_week_id=? AND is_reset=0",
        'i', [$weekId]
    );
    $excused = [];
    foreach ($excRows as $r) $excused[(int) $r['member_id']] = true;

    $exp = $exc = 0;
    foreach ($members as $m) {
        $mid = (int) $m['id'];
        if (isset($excused[$mid])) { $exc++; continue; }
        $exp += money_to_cents($m['weekly_amount']);
    }

    $allocRows = db_fetch_all(
        "SELECT pa.member_id, SUM(pa.allocated_amount) AS total
         FROM payment_allocations pa
         JOIN payment_transactions pt ON pt.id=pa.payment_transaction_id
         WHERE pa.contribution_week_id=? AND pt.status='valid'
           AND pa.is_reset=0 AND pt.is_reset=0
         GROUP BY pa.member_id",
        'i', [$weekId]
    );
    $weekAllocs = [];
    foreach ($allocRows as $r) $weekAllocs[(int) $r['member_id']] = money_to_cents($r['total']);

    $col = $paid = $notPaid = 0;
    foreach ($members as $m) {
        $mid = (int) $m['id'];
        if (isset($excused[$mid])) continue;
        
        $memberExpected = money_to_cents($m['weekly_amount']);
        $a = $weekAllocs[$mid] ?? 0;
        
        $col += min($a, $memberExpected);
        if ($a >= $memberExpected) {
            $paid++;
        } else {
            $notPaid++;
        }
    }

    $outstanding = max(0, $exp - $col);

    return [
        'week' => $week,
        'expected_cents' => $exp,
        'collected_cents' => $col,
        'outstanding_cents' => $outstanding,
        'expected' => cents_to_money($exp),
        'collected' => cents_to_money($col),
        'outstanding' => cents_to_money($outstanding),
        'paid_count' => $paid,
        'not_paid_count' => $notPaid,
        'excused_count' => $exc,
        'progress_pct' => $exp > 0 ? round($col / $exp * 100, 2) : 0.0,
    ];
}

function all_member_summaries(int $cycle_id): array
{
    $members = db_fetch_all(
        "SELECT m.* FROM members m JOIN cycles c ON c.id=?
         WHERE m.joined_at <= c.end_date AND m.status='active' ORDER BY m.full_name ASC",
        'i', [$cycle_id]
    );
    $out = [];
    foreach ($members as $m) {
        $mid = (int) $m['id'];
        $out[$mid] = [
            'member'  => $m,
            'totals'  => member_totals($mid, $cycle_id),
            'streaks' => member_streaks($mid, $cycle_id),
        ];
    }
    return $out;
}