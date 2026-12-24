<?php
/** Delete one record from a fixed list of types. */
require __DIR__ . '/../includes/init.php';
$u = action('admin', 'moderator', 'organization');
$types = ['article' => ['articles', STAFF], 'comment' => ['comments', STAFF], 'center' => ['recycling_centers', STAFF], 'campaign' => ['campaigns', ['admin', 'moderator', 'organization']],
    'user' => ['users', ['admin']], 'category' => ['environmental_categories', ['admin']], 'material' => ['recycling_materials', ['admin']], 'message' => ['contact_messages', ['admin']], 'subscriber' => ['newsletter_subscribers', ['admin']]];
$type = is_string($_POST['type'] ?? null) ? $_POST['type'] : '';
[$table, $roles] = $types[$type] ?? abort(404);
if (!in_array($u['role'], $roles, true)) {
    abort(403);
}
$id = post_id();
$row = one("SELECT * FROM `$table` WHERE id=?", [$id]) ?? abort(404);
if ($type === 'campaign') {
    $c = managed_campaign($id);
    if ($c['joined'] > 0) {
        fail('Volunteers have joined this campaign. Cancel it instead, so that they are notified.', [], 409);
    }
} elseif ($type === 'user' && $id === uid()) {
    fail('You cannot delete your own account.', [], 409);
} elseif ($type === 'category' && val('SELECT 1 FROM environmental_reports WHERE category_id=? LIMIT 1', [$id])) {
    fail('Reports use this category. Turn it off instead of deleting it.', [], 409);
} elseif ($type === 'material' && (val('SELECT 1 FROM recycling_center_materials WHERE material_id=? LIMIT 1', [$id]) || val('SELECT 1 FROM recycling_contributions WHERE material_id=? LIMIT 1', [$id]))) {
    fail('Centers or contributions use this material, so it cannot be deleted.', [], 409);
} elseif ($type === 'center' && val('SELECT 1 FROM recycling_contributions WHERE center_id=? LIMIT 1', [$id])) {
    fail('This center has recycling contributions. Reject it to hide it instead.', [], 409);
}
q("DELETE FROM `$table` WHERE id=?", [$id]);
delete_upload($row['image'] ?? $row['avatar'] ?? null);
ok("The $type has been deleted.");
