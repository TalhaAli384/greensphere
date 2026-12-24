<?php
/** Reserve a place. The campaign row is locked so the limit cannot be exceeded. */
require __DIR__ . '/../includes/init.php';
$u = action();
$title = tx(static function () use ($u): string {
    $id = post_id();
    one('SELECT id FROM campaigns WHERE id=? FOR UPDATE', [$id]) ?? abort(404);
    $c = one(CAMPAIGN_SELECT . ' WHERE c.id=?', [$id]);
    if ((int) $c['created_by'] === uid()) {
        fail('You organize this campaign, so you do not need to join it.', [], 409);
    }
    $mine = one('SELECT * FROM campaign_participants WHERE campaign_id=? AND user_id=?', [$id, $u['id']]);
    if ($mine && $mine['status'] === 'Registered') {
        fail('You have already joined this campaign.', [], 409);
    }
    if (!campaign_open($c)) {
        fail($c['status'] === 'Active' && $c['joined'] >= $c['participant_limit'] ? 'This campaign is full.' : 'Registration for this campaign is closed.', [], 409);
    }
    if ($mine) {
        q("UPDATE campaign_participants SET status='Registered', attendance='Pending', joined_at=NOW() WHERE id=?", [$mine['id']]);
    } else {
        save('campaign_participants', ['campaign_id' => $id, 'user_id' => $u['id']]);
    }
    award((int) $u['id'], 'campaign_joined', $id, "Joined $c[title]");
    notify((int) $c['created_by'], 'bi-person-plus', 'New volunteer', "$u[name] joined \"$c[title]\".", (is_int(strpos((string) val('SELECT role FROM users WHERE id=?', [$c['created_by']]), 'organization')) ? 'user' : 'admin') . '/participants.php?campaign=' . $id, 'notify_campaigns');
    return $c['title'];
});
ok("You have joined \"$title\".", 'campaign-details.php?id=' . post_id());
