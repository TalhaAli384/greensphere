<?php
/** GET ?sets=a,b&from=&to=&category=: chart data, always read from the database. */
require __DIR__ . '/../includes/init.php';
$me = require_login();
$sets = array_filter(explode(',', get_str('sets')));
$valid = static fn(string $d): bool => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
$from = $valid(get_str('from')) ? get_str('from') : date('Y-m-01', strtotime('first day of -7 months'));
$to = $valid(get_str('to')) ? get_str('to') : date('Y-m-d');
if ($from > $to) {
    json_out(['ok' => false, 'message' => 'The start date must be before the end date.'], 422);
}
$range = [$from, date('Y-m-d', strtotime("$to +1 day"))];
$cat = get_int('category');
$rw = 'r.created_at>=? AND r.created_at<?' . ($cat ? ' AND r.category_id=?' : '');
$rp = $cat ? [...$range, $cat] : $range;
$pairs = static fn(array $rows): array => ['labels' => array_column($rows, 'k'), 'values' => array_map('intval', array_column($rows, 'n'))];
/** Fill months without data with zero so trends are honest. */
$months = static function (array $rows) use ($from, $to): array {
    $by = array_column($rows, 'n', 'k');
    $out = ['labels' => [], 'values' => []];
    for ($m = strtotime(substr($from, 0, 7) . '-01'), $i = 0; $m <= strtotime($to) && $i < 60; $m = strtotime('+1 month', $m), $i++) {
        $out['labels'][] = date('M Y', $m);
        $out['values'][] = (int) ($by[date('Y-m', $m)] ?? 0);
    }
    return $out;
};
$out = [];
foreach ($sets as $set) {
    if ($set === 'my_activity') {
        $out[$set] = $months(all("SELECT DATE_FORMAT(d,'%Y-%m') k, COUNT(*) n FROM (SELECT created_at d FROM environmental_reports WHERE user_id=? UNION ALL SELECT joined_at FROM campaign_participants WHERE user_id=? AND status='Registered' UNION ALL SELECT created_at FROM recycling_contributions WHERE user_id=?) t WHERE d>=? AND d<? GROUP BY k", [$me['id'], $me['id'], $me['id'], ...$range]));
        continue;
    }
    require_login(...STAFF);
    $out[$set] = match ($set) {
        'by_category' => $pairs(all("SELECT c.name k, COUNT(r.id) n FROM environmental_categories c JOIN environmental_reports r ON r.category_id=c.id WHERE $rw GROUP BY c.id,c.name ORDER BY n DESC, k", $rp)),
        'monthly' => $months(all("SELECT DATE_FORMAT(r.created_at,'%Y-%m') k, COUNT(*) n FROM environmental_reports r WHERE $rw GROUP BY k", $rp)),
        'by_status' => (static function () use ($rw, $rp): array {
            $by = array_column(all("SELECT r.status k, COUNT(*) n FROM environmental_reports r WHERE $rw GROUP BY k", $rp), 'n', 'k');
            return ['labels' => REPORT_STATUSES, 'values' => array_map(static fn($s) => (int) ($by[$s] ?? 0), REPORT_STATUSES)];
        })(),
        'by_city' => $pairs(all("SELECT CONCAT(r.city,', ',r.country) k, COUNT(*) n FROM environmental_reports r WHERE $rw GROUP BY k ORDER BY n DESC, k LIMIT 10", $rp)),
        'by_province' => $pairs(all("SELECT COALESCE(r.province,'Not given') k, COUNT(*) n FROM environmental_reports r WHERE r.country='Pakistan' AND $rw GROUP BY k ORDER BY n DESC, k", $rp)),
        'participation' => $pairs(all("SELECT c.title k, COUNT(*) n FROM campaign_participants p JOIN campaigns c ON c.id=p.campaign_id WHERE p.status='Registered' AND p.joined_at>=? AND p.joined_at<? GROUP BY c.id,c.title ORDER BY n DESC, k LIMIT 10", $range)),
        'registrations' => $months(all("SELECT DATE_FORMAT(created_at,'%Y-%m') k, COUNT(*) n FROM users WHERE created_at>=? AND created_at<? GROUP BY k", $range)),
        default => json_out(['ok' => false, 'message' => 'Unknown chart.'], 422),
    };
}
json_out($out);
