<?php
require __DIR__ . '/../includes/init.php';
action(...STAFF);
$c = one('SELECT * FROM recycling_centers WHERE id=?', [post_id()]) ?? abort(404);
$in = new Input($_POST);
$s = $in->choice('status', 'a decision', ['Verified', 'Rejected']);
$in->check();
if ($s === $c['status']) {
    fail("This center is already $s.", [], 409);
}
save('recycling_centers', ['status' => $s], (int) $c['id']);
notify((int) $c['submitted_by'], 'bi-recycle', $s === 'Verified' ? 'Center verified' : 'Center not accepted', $s === 'Verified' ? "\"$c[name]\" is now in the directory. Thank you." : "We could not verify \"$c[name]\".", 'recycling-centers.php');
ok("The center is now $s.");
