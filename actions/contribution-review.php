<?php
require __DIR__ . '/../includes/init.php';
action(...STAFF);
$in = new Input($_POST);
$s = $in->choice('status', 'a decision', ['Verified', 'Rejected']);
$in->check();
tx(static function () use ($s): void {
    $c = one('SELECT x.*, m.name material FROM recycling_contributions x JOIN recycling_materials m ON m.id=x.material_id WHERE x.id=? FOR UPDATE', [post_id()]) ?? abort(404);
    if ((int) $c['user_id'] === uid()) {
        fail('Someone else needs to review your contribution.', [], 403);
    }
    if ($c['status'] === $s) {
        fail("This contribution is already $s.", [], 409);
    }
    save('recycling_contributions', ['status' => $s, 'reviewed_by' => uid()], (int) $c['id']);
    if ($s === 'Verified') {
        award((int) $c['user_id'], 'recycling_verified', (int) $c['id'], "Recycled $c[weight_kg] kg of " . strtolower($c['material']));
    } else {
        revoke((int) $c['user_id'], 'recycling_verified', (int) $c['id']);
        notify((int) $c['user_id'], 'bi-recycle', 'Contribution not verified', 'We could not confirm your ' . strtolower($c['material']) . ' contribution.', 'user/recycling.php');
    }
});
ok("The contribution is now $s.");
