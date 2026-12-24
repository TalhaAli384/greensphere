<?php
/** Organizer records who attended. Attendance is what earns completion points. */
require __DIR__ . '/../includes/init.php';
action('admin', 'moderator', 'organization');
$in = new Input($_POST);
$mark = $in->choice('attendance', 'attended or absent', ['Attended', 'Absent']);
$in->check();
$name = tx(static function () use ($mark): string {
    $p = one("SELECT p.*, u.name FROM campaign_participants p JOIN users u ON u.id=p.user_id WHERE p.id=? AND p.status='Registered' FOR UPDATE", [post_id()]) ?? abort(404);
    $c = managed_campaign((int) $p['campaign_id']);
    if ((int) $p['user_id'] === uid()) {
        fail('Someone else needs to confirm your attendance.', [], 403);
    }
    if ($c['start_date'] > date('Y-m-d') || !in_array($c['status'], ['Active', 'Completed'], true)) {
        fail('Attendance can be recorded once the campaign has started.', [], 409);
    }
    q('UPDATE campaign_participants SET attendance=?, marked_by=? WHERE id=?', [$mark, uid(), $p['id']]);
    $mark === 'Attended' ? award((int) $p['user_id'], 'cleanup_completed', (int) $c['id'], "Completed $c[title]") : revoke((int) $p['user_id'], 'cleanup_completed', (int) $c['id']);
    return $p['name'];
});
ok("$name is marked as " . strtolower($mark) . '.');
