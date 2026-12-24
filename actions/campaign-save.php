<?php
/** Create or edit a campaign. Campaigns by organizations need staff approval. */
require __DIR__ . '/../includes/init.php';
$u = action('admin', 'moderator', 'organization');
$id = post_id();
$old = $id ? managed_campaign($id) : null;
if ($old && in_array($old['status'], ['Completed', 'Cancelled'], true) && !is_staff()) {
    fail('A finished campaign can no longer be edited.', [], 409);
}
$in = new Input($_POST);
[$lat, $lng] = $in->coords();
$data = [
    'title' => $in->text('title', 'a title', 5, 150), 'type' => $in->choice('type', 'a type', CAMPAIGN_TYPES), 'description' => $in->text('description', 'a description', 30, 5000),
    'start_date' => $in->date('start_date', 'a start date'), 'end_date' => $in->date('end_date', 'an end date'), ...$in->place(), 'venue' => $in->text('venue', 'the meeting point', 3, 255),
    'latitude' => $lat, 'longitude' => $lng, 'participant_limit' => $in->int('participant_limit', 'the participant limit', 1, 10000), 'goal_label' => $in->text('goal_label', 'what you are counting', 3, 80), 'goal_target' => $in->int('goal_target', 'the goal', 1, 1000000),
];
if (!isset($in->errors['start_date'], $in->errors['end_date']) && $data['end_date'] < $data['start_date']) {
    $in->errors['end_date'] = 'The end date cannot be before the start date.';
}
if (!$old && $data['end_date'] < date('Y-m-d')) {
    $in->errors['end_date'] = 'Choose an end date that has not passed.';
}
if ($old && $data['participant_limit'] < $old['joined']) {
    $in->errors['participant_limit'] = "$old[joined] volunteers have already joined, so the limit cannot be lower.";
}
$in->check();
$image = upload_image('image', 'campaigns');
if ($image) {
    $data['image'] = $image;
}
if (!$old) {
    $data += ['created_by' => $u['id'], 'status' => is_staff() ? 'Active' : 'Pending'];
}
$new = save('campaigns', $data, $id ?: null);
if ($image && $old) {
    delete_upload($old['image']);
}
if (!$old && !is_staff()) {
    foreach (all("SELECT id FROM users WHERE role IN ('admin','moderator') AND status='active'") as $s) {
        notify((int) $s['id'], 'bi-calendar-plus', 'Campaign awaiting approval', "\"$data[title]\" by " . ($u['organization_name'] ?: $u['name']), 'admin/campaigns.php?status=Pending');
    }
}
ok($old ? 'The campaign has been updated.' : (is_staff() ? 'The campaign is published.' : 'The campaign was sent for approval.'));
