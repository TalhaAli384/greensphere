<?php
/** Staff can apply any allowed step. An assigned organization can only move work forward. */
require __DIR__ . '/../includes/init.php';
$u = action('admin', 'moderator', 'organization');
$r = one('SELECT * FROM environmental_reports WHERE id=?', [post_id()]) ?? abort(404);
$in = new Input($_POST);
$status = $in->choice('status', 'a status', REPORT_STATUSES);
$note = $in->optional('note', 'the note', 500);
if ($u['role'] === 'organization') {
    if ((int) $r['assigned_to'] !== uid()) {
        abort(403);
    }
    if (!in_array([$r['status'], $status], [['Assigned', 'In Progress'], ['In Progress', 'Resolved']], true)) {
        fail('You can start work on an assigned report, or resolve one in progress.');
    }
    if (!$note) {
        $in->errors['note'] = 'Describe what was done.';
    }
}
if ((int) $r['user_id'] === uid()) {
    fail('Someone else needs to review a report that you submitted.', [], 403);
}
$in->check();
change_report_status((int) $r['id'], $status, post_id('assigned_to') ?: null, $note);
ok("The report is now $status.", $u['role'] === 'organization' ? 'report-details.php?id=' . $r['tracking_id'] : null);
