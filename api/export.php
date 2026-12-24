<?php
/** GET ?type=volunteers|subscribers|reports: CSV download for administrators. */
require __DIR__ . '/../includes/init.php';
require_login('admin');
$type = get_str('type');
$sql = [
    'volunteers' => 'SELECT u.name, u.email, v.phone, u.city, u.province, u.country, v.interest, v.availability, v.skills, v.created_at registered FROM volunteers v JOIN users u ON u.id=v.user_id ORDER BY v.created_at DESC',
    'subscribers' => 'SELECT email, created_at subscribed FROM newsletter_subscribers ORDER BY created_at DESC',
    'reports' => 'SELECT r.tracking_id, r.title, c.name category, r.priority, r.status, r.city, r.province, r.country, r.created_at reported, r.resolved_at resolved FROM environmental_reports r JOIN environmental_categories c ON c.id=r.category_id ORDER BY r.created_at DESC',
][$type] ?? abort(404);
$rows = all($sql);
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="greensphere-' . $type . '-' . date('Y-m-d') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // lets Excel read Urdu and accented letters
if ($rows) {
    fputcsv($out, array_keys($rows[0]), ',', '"', '');
}
foreach ($rows as $r) {
    // A leading = + - @ would run as a formula in Excel
    fputcsv($out, array_map(static fn($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : $v, $r), ',', '"', '');
}
