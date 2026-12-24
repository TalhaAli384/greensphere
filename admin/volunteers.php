<?php
require __DIR__ . '/../includes/init.php';
$me = require_login(...STAFF);
[$w, $p] = admin_where(['u.name', 'u.email', 'u.city', 'u.province', 'v.skills'], ['interest' => ['v.interest', VOLUNTEER_INTERESTS], 'availability' => ['v.availability', AVAILABILITY]]);
[$aw, $ap] = area_where('u');
$from = 'volunteers v JOIN users u ON u.id=v.user_id';
$res = paged("SELECT v.*, u.name, u.email, u.city, u.province, u.country, (SELECT COUNT(*) FROM campaign_participants p WHERE p.user_id=u.id AND p.attendance='Attended') attended FROM $from", $from, "$w AND $aw", [...$p, ...$ap], 'v.created_at DESC', 10);
$title = 'Volunteers';
$text = 'People who registered to volunteer. Use their details only for campaigns.';
$button = $me['role'] === 'admin' ? '<a class="btn btn-soft" href="' . url('api/export.php?type=volunteers') . '">' . icon('bi-download') . ' Download CSV</a>' : '';
$statuses = ['interest' => opts(VOLUNTEER_INTERESTS, 'Any interest'), 'availability' => opts(AVAILABILITY, 'Any availability'), 'area' => ['' => 'All countries', 'Pakistan' => 'All Pakistan'] + opts(PROVINCES)];
$heads = ['Volunteer', 'Phone', 'Place', 'Interest', 'Skills', 'Attended'];
$empty = 'No volunteers match these filters.';
$row = static fn(array $v): array => [two($v['name'], $v['email']), e($v['phone']), e(place($v)), two($v['interest'], $v['availability']), e($v['skills'] ?: '—'), e(plural((int) $v['attended'], 'campaign')), '<a class="btn btn-soft btn-sm" href="mailto:' . e($v['email']) . '">Email</a>'];
require ROOT . '/includes/views/admin-list.php';
require __DIR__ . '/../includes/footer.php';
