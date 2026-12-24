<?php
/** Approve, cancel or complete a campaign, and record progress towards its goal. */
require __DIR__ . '/../includes/init.php';
action('admin', 'moderator', 'organization');
$c = managed_campaign(post_id());
$in = new Input($_POST);
$do = $in->choice('do', 'an action', ['approve', 'cancel', 'complete', 'progress']);
$in->check();
$link = 'campaign-details.php?id=' . $c['id'];
$members = static fn(): array => array_column(all("SELECT user_id FROM campaign_participants WHERE campaign_id=? AND status='Registered'", [$c['id']]), 'user_id');
if ($do === 'approve') {
    if (!is_staff()) {
        abort(403);
    }
    if ($c['status'] !== 'Pending') {
        fail('Only a pending campaign can be approved.', [], 409);
    }
    save('campaigns', ['status' => 'Active'], (int) $c['id']);
    notify((int) $c['created_by'], 'bi-check2-circle', 'Campaign approved', "\"$c[title]\" is now public.", $link, 'notify_campaigns');
    ok('The campaign is now public.');
}
if ($do === 'cancel') {
    if (!in_array($c['status'], ['Pending', 'Active'], true)) {
        fail('This campaign is already finished.', [], 409);
    }
    $people = $members();
    tx(static function () use ($c, $people): void {
        save('campaigns', ['status' => 'Cancelled'], (int) $c['id']);
        foreach ($people as $p) {
            revoke((int) $p, 'campaign_joined', (int) $c['id']);
            notify((int) $p, 'bi-calendar-x', 'Campaign cancelled', "\"$c[title]\" has been cancelled by the organizer.", 'campaigns.php');
        }
        if ((int) $c['created_by'] !== uid()) {
            notify((int) $c['created_by'], 'bi-calendar-x', 'Campaign cancelled', "\"$c[title]\" was cancelled by our team.", 'user/manage-campaigns.php');
        }
    });
    ok('The campaign has been cancelled.');
}
if ($c['status'] !== 'Active') {
    fail('Only an active campaign can be updated.', [], 409);
}
$now = $in->int('goal_current', 'the total', 0, 1000000);
if ($do === 'progress') {
    $in->check();
    save('campaigns', ['goal_current' => $now], (int) $c['id']);
    ok('Progress has been recorded.');
}
$sum = $in->text('completion_summary', 'a short summary', 20, 1000);
if ($c['start_date'] > date('Y-m-d')) {
    fail('This campaign has not started yet.', [], 409);
}
$in->check();
save('campaigns', ['status' => 'Completed', 'goal_current' => $now, 'completion_summary' => $sum, 'completed_at' => date('Y-m-d H:i:s')], (int) $c['id']);
foreach ($members() as $p) {
    notify((int) $p, 'bi-flag', 'Campaign completed', "\"$c[title]\" is complete. Thank you for taking part.", $link, 'notify_campaigns');
}
ok('The campaign is marked as completed.');
