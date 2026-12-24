<?php
/** GET ?kind=&category=&material=&q=: map markers. Report positions are rounded. */
require __DIR__ . '/../includes/init.php';
$kind = get_str('kind');
$like = like(get_str('q'));
$points = [];
[$aw, $ap] = area_where('r');
$bw = str_replace('r.', 'c.', $aw);
if ($kind === '' || $kind === 'report') {
    $cat = get_int('category');
    foreach (all("SELECT r.tracking_id,r.title,r.city,r.province,r.country,r.latitude,r.longitude,r.status,r.is_verified,c.name category FROM environmental_reports r JOIN environmental_categories c ON c.id=r.category_id WHERE r.latitude IS NOT NULL AND r.status<>'Rejected' AND $aw" . ($cat ? ' AND r.category_id=?' : '') . ' ORDER BY r.created_at DESC LIMIT 500', [...$ap, ...($cat ? [$cat] : [])]) as $r) {
        $points[] = ['kind' => 'report', 'title' => $r['title'], 'label' => "$r[category], $r[status]", 'place' => place($r), 'lat' => blur($r['latitude']), 'lng' => blur($r['longitude']), 'note' => $r['is_verified'] ? 'Approximate location' : 'Unverified community report. Approximate location', 'link' => 'report-details.php?id=' . $r['tracking_id']];
    }
}
if ($kind === '' || $kind === 'campaign') {
    foreach (all("SELECT * FROM campaigns c WHERE latitude IS NOT NULL AND status='Active' AND end_date>=CURDATE() AND $bw LIMIT 300", $ap) as $c) {
        $points[] = ['kind' => 'campaign', 'title' => $c['title'], 'label' => $c['type'] . ', ' . campaign_phase($c), 'place' => place($c), 'lat' => (float) $c['latitude'], 'lng' => (float) $c['longitude'], 'note' => day($c['start_date']) . ' to ' . day($c['end_date']), 'link' => 'campaign-details.php?id=' . $c['id']];
    }
}
if ($kind === '' || $kind === 'center') {
    $m = get_int('material');
    foreach (all(CENTER_SELECT . " WHERE c.latitude IS NOT NULL AND c.status='Verified' AND $bw AND (c.name LIKE ? OR c.city LIKE ? OR c.country LIKE ? OR c.address LIKE ?)" . ($m ? ' AND EXISTS (SELECT 1 FROM recycling_center_materials x WHERE x.center_id=c.id AND x.material_id=?)' : '') . ' LIMIT 500', [...$ap, $like, $like, $like, $like, ...($m ? [$m] : [])]) as $c) {
        $points[] = ['kind' => 'center', 'title' => $c['name'], 'label' => str_replace('|', ', ', (string) $c['materials']), 'place' => $c['address'] . ', ' . place($c), 'lat' => (float) $c['latitude'], 'lng' => (float) $c['longitude'], 'note' => $c['opening_hours'], 'link' => null];
    }
}
json_out(['points' => $points]);
