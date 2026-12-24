<?php
require __DIR__ . '/../includes/init.php';
require_login(...STAFF);
$st = ['Pending', 'Verified', 'Rejected'];
[$w, $p] = admin_where(['u.name', 'c.name', 'm.name'], ['status' => ['x.status', $st]]);
$from = 'recycling_contributions x JOIN users u ON u.id=x.user_id JOIN recycling_centers c ON c.id=x.center_id JOIN recycling_materials m ON m.id=x.material_id';
$res = paged("SELECT x.*, u.name person, c.name center, m.name material FROM $from", $from, $w, $p, "x.status='Pending' DESC, x.created_at DESC", 10);
$title = 'Recycling claims';
$text = 'Confirm with the center before you verify. Each verified claim earns ' . POINTS['recycling_verified'] . ' points.';
$statuses = ['status' => opts($st, 'Any status')];
$heads = ['Member', 'Center', 'Material', 'Date', 'Status'];
$empty = 'No claims match these filters.';
$row = static function (array $r): array {
    $act = '';
    foreach (['Verified' => ['Verify', 'btn-primary btn-sm'], 'Rejected' => ['Reject', 'btn-soft btn-sm']] as $s => [$t, $c]) {
        $act .= $r['status'] !== $s && (int) $r['user_id'] !== uid() ? action_button('actions/contribution-review.php', ['id' => $r['id'], 'status' => $s], $t, $c) : '';
    }
    return [e($r['person']), e($r['center']), two($r['material'], (float) $r['weight_kg'] . ' kg'), e(day($r['contributed_on'])), badge($r['status']), $act];
};
require ROOT . '/includes/views/admin-list.php';
require __DIR__ . '/../includes/footer.php';
