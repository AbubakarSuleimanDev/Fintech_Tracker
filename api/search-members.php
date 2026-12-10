<?php
/**
 * Live member search endpoint.
 *
 * GET /api/search-members.php?q=mus&limit=20&include_archived=1
 *
 * Word-prefix matching: each space-separated token must match the
 * beginning of at least one word in the member's name. Hyphens are
 * treated as word boundaries too.
 *
 * Public callers get active members only.
 * Admin-authenticated callers may pass include_archived=1.
 */

require_once __DIR__ . '/../includes/layout.php';

header('Content-Type: application/json; charset=utf-8');

$q              = trim((string) ($_GET['q'] ?? ''));
$limit          = max(1, min(50, (int) ($_GET['limit'] ?? 20)));
$includeArchived = !empty($_GET['include_archived']) && current_admin() !== null;

$where = [];
$params = [];
$types  = '';

if (!$includeArchived) {
    $where[] = "status = 'active'";
}

// Word-prefix matching per token
if ($q !== '') {
    // Normalise whitespace
    $q = preg_replace('/\s+/', ' ', $q);
    $tokens = explode(' ', mb_strtolower($q));
    foreach ($tokens as $tok) {
        if ($tok === '') continue;
        $where[] = "(LOWER(full_name) LIKE ? OR LOWER(full_name) LIKE ? OR LOWER(REPLACE(full_name, '-', ' ')) LIKE ?)";
        $params[] = $tok . '%';              // starts the name
        $params[] = '% ' . $tok . '%';       // starts a word after a space
        $params[] = '% ' . $tok . '%';       // starts a word after a hyphen
        $types .= 'sss';
    }
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Total count (for "showing X of Y")
$totalSql = "SELECT COUNT(*) FROM members $whereSql";
$total = (int) db_fetch_value($totalSql, $types, $params);

// Fetch results
$fetchParams = $params;
$fetchTypes  = $types . 'i';
$fetchParams[] = $limit;

$rows = db_fetch_all(
    "SELECT id, full_name, joined_at, status
     FROM members
     $whereSql
     ORDER BY full_name ASC
     LIMIT ?",
    $fetchTypes, $fetchParams
);

// Highlight query tokens inside full_name (case-insensitive word-prefix)
$highlight = function (string $text, string $query): string {
    if ($query === '') return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    $safe = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    $tokens = array_filter(explode(' ', preg_replace('/\s+/', ' ', mb_strtolower(trim($query)))));
    foreach ($tokens as $tok) {
        if ($tok === '') continue;
        // Match token at start of a word (after space or hyphen) case-insensitively
        $pattern = '/(?<=^|[\s\-])' . preg_quote($tok, '/') . '/iu';
        $safe = preg_replace($pattern, '<mark>$0</mark>', $safe);
        if ($safe === null) return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
    return $safe;
};

$out = [];
foreach ($rows as $r) {
    $out[] = [
        'id'             => (int) $r['id'],
        'full_name'      => $r['full_name'],
        'full_name_html' => $highlight($r['full_name'], $q),
        'joined_at'      => $r['joined_at'],
        'status'         => $r['status'],
    ];
}

json_response([
    'ok'      => true,
    'query'   => $q,
    'count'   => count($out),
    'total'   => $total,
    'results' => $out,
]);