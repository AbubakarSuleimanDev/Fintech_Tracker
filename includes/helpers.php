<?php
/**
 * Utility helpers + the core payment auto-allocation logic.
 */

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function format_money(int $cents): string { return '₦' . number_format($cents, 0); }
function format_money_short(int $cents): string
{
    return '₦' . number_format($cents, 0);
}
function format_date(?string $d, string $fmt = 'M j, Y'): string
{
    if (!$d) return '—';
    $ts = strtotime($d);
    return $ts ? date($fmt, $ts) : '—';
}
function format_week_range(string $s, string $e): string
{
    return date('M j', strtotime($s)) . ' – ' . date('M j', strtotime($e));
}
function photo_url(?string $filename): ?string
{
    if (!$filename) return null;
    return PROFILES_URL . '/' . rawurlencode($filename);
}
function avatar_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) if ($p !== '') $out .= mb_strtoupper(mb_substr($p, 0, 1));
    return $out ?: '?';
}
function redirect(string $url): void { header('Location: ' . $url); exit; }
function flash(string $type, string $msg): void { $_SESSION['flash'] = ['type' => $type, 'message' => $msg]; }
function pop_flash(): ?array
{
    if (empty($_SESSION['flash'])) return null;
    $f = $_SESSION['flash']; unset($_SESSION['flash']); return $f;
}
function wants_json(): bool
{
    return (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
        || (strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false)
        || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);
}
function json_response($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data); exit;
}


/**
 * Load the single authoritative payment configuration from system_settings.
 * Missing values stay empty; payment details are never fabricated.
 */
function get_payment_settings(): array
{
    $defaults = [
        'bank_name' => '',
        'account_name' => '',
        'account_number' => '',
        'treasurer_whatsapp' => '',
        'payment_details_enabled' => '0',
    ];

    $rows = db_fetch_all(
        "SELECT setting_key, setting_value FROM system_settings
         WHERE setting_key IN (?, ?, ?, ?, ?)",
        'sssss',
        [
            'payment.bank_name',
            'payment.account_name',
            'payment.account_number',
            'payment.treasurer_whatsapp',
            'payment.details_enabled',
        ]
    );

    $map = [
        'payment.bank_name' => 'bank_name',
        'payment.account_name' => 'account_name',
        'payment.account_number' => 'account_number',
        'payment.treasurer_whatsapp' => 'treasurer_whatsapp',
        'payment.details_enabled' => 'payment_details_enabled',
    ];

    foreach ($rows as $row) {
        $key = $map[$row['setting_key']] ?? null;
        if ($key !== null) $defaults[$key] = (string) $row['setting_value'];
    }

    return $defaults;
}

function member_credit_cents(int $member_id, int $cycle_id): int
{
    $received = money_to_cents((string) db_fetch_value(
        "SELECT COALESCE(SUM(amount_received), 0)
         FROM payment_transactions
         WHERE member_id=? AND cycle_id=? AND status='valid' AND is_reset=0",
        'ii', [$member_id, $cycle_id]
    ));
    $allocated = money_to_cents((string) db_fetch_value(
        "SELECT COALESCE(SUM(pa.allocated_amount), 0)
         FROM payment_allocations pa
         JOIN payment_transactions pt ON pt.id=pa.payment_transaction_id
         WHERE pa.member_id=? AND pt.cycle_id=? AND pt.status='valid'
           AND pa.is_reset=0 AND pt.is_reset=0",
        'ii', [$member_id, $cycle_id]
    ));
    return max(0, $received - $allocated);
}

function auto_allocate_payment(int $transaction_id, int $member_id, int $cycle_id, int $amount_cents, string $payment_date): int
{
    $member = db_fetch_one("SELECT joined_at, weekly_amount FROM members WHERE id=?", 'i', [$member_id]);
    if (!$member) return 0;
    $joined = $member['joined_at'];
    
    $memberWeeklyCents = (int) $member['weekly_amount'];

    $weeks       = get_cycle_weeks($cycle_id);
    $allocations = member_week_allocations($member_id, $cycle_id);
    $exceptions  = member_week_exceptions($member_id, $cycle_id);

    $remaining = $amount_cents;
    $allocated_total = 0;

    foreach ($weeks as $w) {
        if ($remaining <= 0) break;
        if ($w['end_date'] < $joined) continue;
        $wid = (int) $w['id'];
        if (isset($exceptions[$wid])) continue;

        $expected = $memberWeeklyCents;
        $already  = $allocations[$wid]['total_cents'] ?? 0;
        $needed   = $expected - $already;
        if ($needed <= 0) continue;

        $take = min($needed, $remaining);
        
        db_exec(
            "INSERT INTO payment_allocations
             (payment_transaction_id, member_id, contribution_week_id, allocated_amount)
             VALUES (?, ?, ?, ?)",
            'iiii',
            [$transaction_id, $member_id, $wid, $take]
        );
        $remaining -= $take;
        $allocated_total += $take;
    }

    return $allocated_total;
}

function apply_credit_to_dues(int $member_id, int $cycle_id): int
{
    $credit = member_credit_cents($member_id, $cycle_id);
    if ($credit <= 0) return 0;

    $admin = current_admin();
    db_exec(
        "INSERT INTO payment_transactions
         (cycle_id, member_id, amount_received, payment_date, recorded_by, status, reference)
         VALUES (?, ?, 0, ?, ?, 'valid', 'Credit application')",
        'iisi',
        [$cycle_id, $member_id, current_date(), (int) $admin['id']]
    );
    $txId = db_last_id();
    return auto_allocate_payment($txId, $member_id, $cycle_id, $credit, current_date());
}

function preview_allocation(int $member_id, int $cycle_id, int $amount_cents, string $payment_date): array
{
    $member = db_fetch_one("SELECT joined_at, weekly_amount FROM members WHERE id=?", 'i', [$member_id]);
    if (!$member) return [];
    $joined = $member['joined_at'];
    $memberWeeklyCents = (int) $member['weekly_amount'];

    $weeks       = get_cycle_weeks($cycle_id);
    $allocations = member_week_allocations($member_id, $cycle_id);
    $exceptions  = member_week_exceptions($member_id, $cycle_id);

    $remaining = $amount_cents;
    $plan = [];

    foreach ($weeks as $w) {
        if ($w['end_date'] < $joined) continue;
        $wid = (int) $w['id'];
        if (isset($exceptions[$wid])) continue;
        
        $expected = $memberWeeklyCents;
        $already  = $allocations[$wid]['total_cents'] ?? 0;
        $needed   = $expected - $already;

        if ($needed > 0 && $remaining > 0) {
            $take = min($needed, $remaining);
            $will_be = $take >= $needed ? ($payment_date < $w['start_date'] ? 'prepaid' : 'paid') : 'partial';
            $plan[] = [
                'week' => $w,
                'allocate_cents' => $take,
                'will_be' => $will_be,
            ];
            $remaining -= $take;
        }
    }

    return [
        'plan' => $plan,
        'allocated_cents' => $amount_cents - $remaining,
        'credit_cents' => $remaining,
    ];
}