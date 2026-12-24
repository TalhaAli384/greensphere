<?php
require __DIR__ . '/../includes/init.php';
require_login(...STAFF);
$st = ['Pending', 'Verified', 'Rejected'];
[$w, $p] = admin_where(['c.name', 'c.city', 'c.country'], ['status' => ['c.status', $st]]);
$res = paged("SELECT c.*, u.name submitter, (SELECT GROUP_CONCAT(material_id) FROM recycling_center_materials x WHERE x.center_id=c.id) mids FROM recycling_centers c LEFT JOIN users u ON u.id=c.submitted_by", 'recycling_centers c', $w, $p, "c.status='Pending' DESC, c.name", 10);
$title = 'Recycling centers';
$text = 'Check details before you verify a center.';
$button = add_button('center', 'Add center');
$statuses = ['status' => opts($st, 'Any status')];
$heads = ['Center', 'Opening hours', 'Suggested by', 'Status'];
$empty = 'No centers match these filters.';
$libs = ['map'];
$row = static function (array $c): array {
    $id = (int) $c['id'];
    $data = array_intersect_key($c, array_flip(['id', 'name', 'description', 'address', 'country', 'province', 'city', 'phone', 'email', 'opening_hours', 'latitude', 'longitude'])) + ['materials' => explode(',', (string) $c['mids'])];
    $act = ($c['status'] !== 'Verified' ? action_button('actions/center-status.php', ['id' => $id, 'status' => 'Verified'], 'Verify', 'btn-primary btn-sm') : '') . ($c['status'] !== 'Rejected' ? action_button('actions/center-status.php', ['id' => $id, 'status' => 'Rejected'], 'Reject') : '');
    return [two($c['name'], $c['address'] . ', ' . place($c, true)), e($c['opening_hours']), e($c['submitter'] ?? '—'), badge($c['status']), $act . edit_button('center', $data) . delete_button('center', $id, 'This center will be permanently deleted.')];
};
require ROOT . '/includes/views/admin-list.php';
echo modal_open('center', 'Recycling center', 'actions/center-save.php', 'modal-lg');
require ROOT . '/includes/views/center-fields.php';
echo modal_close('Save center');
require __DIR__ . '/../includes/footer.php';
