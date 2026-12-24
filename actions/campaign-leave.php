<?php
/** Give up a place before attendance is recorded. */
require __DIR__ . '/../includes/init.php';
$u = action();
$id = post_id();
tx(static function () use ($u, $id): void {
    $p = one("SELECT p.*, c.status cstatus, c.end_date FROM campaign_participants p JOIN campaigns c ON c.id=p.campaign_id WHERE p.campaign_id=? AND p.user_id=? AND p.status='Registered' FOR UPDATE", [$id, $u['id']]) ?? abort(404);
    if ($p['attendance'] !== 'Pending' || $p['cstatus'] !== 'Active' || $p['end_date'] < date('Y-m-d')) {
        fail('You can no longer leave this campaign.', [], 409);
    }
    q("UPDATE campaign_participants SET status='Cancelled' WHERE id=?", [$p['id']]);
    revoke((int) $u['id'], 'campaign_joined', $id);
});
ok('You have left the campaign.', 'campaign-details.php?id=' . $id);
