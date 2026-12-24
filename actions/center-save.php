<?php
/** Anyone signed in can suggest a center. Only staff can edit or verify one. */
require __DIR__ . '/../includes/init.php';
$u = action();
$id = post_id();
if ($id && !is_staff()) {
    abort(403);
}
if ($id && !val('SELECT 1 FROM recycling_centers WHERE id=?', [$id])) {
    abort(404);
}
$in = new Input($_POST);
[$lat, $lng] = $in->coords();
$data = ['name' => $in->text('name', 'the center name', 3, 150), 'description' => $in->optional('description', 'the description', 500), 'address' => $in->text('address', 'the address', 5, 255), ...$in->place(),
    'phone' => $in->optional('phone', 'the phone number', 30), 'email' => $in->email('email', false), 'opening_hours' => $in->text('opening_hours', 'the opening hours', 3, 150), 'latitude' => $lat, 'longitude' => $lng];
$valid = array_map('intval', array_column(all('SELECT id FROM recycling_materials'), 'id'));
$materials = array_values(array_unique(array_intersect(array_map('intval', array_filter((array) ($_POST['materials'] ?? []), 'is_scalar')), $valid)));
if (!$materials) {
    $in->errors['materials'] = 'Choose at least one material.';
}
$in->check();
if (!$id) {
    throttle('center', 10, 60, 'u' . $u['id']);
    $data += ['submitted_by' => $u['id'], 'status' => is_staff() ? 'Verified' : 'Pending'];
}
tx(static function () use ($id, $data, $materials): void {
    $cid = save('recycling_centers', $data, $id ?: null);
    q('DELETE FROM recycling_center_materials WHERE center_id=?', [$cid]);
    foreach ($materials as $m) {
        q('INSERT INTO recycling_center_materials VALUES (?,?)', [$cid, $m]);
    }
});
ok($id ? 'The center has been updated.' : (is_staff() ? 'The center has been added.' : 'Thank you. The center will be listed once our team has verified it.'));
