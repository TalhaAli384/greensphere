<?php
/** Owners can delete a Pending report. Administrators can delete any report. */
require __DIR__ . '/../includes/init.php';
$u = action();
$r = one('SELECT * FROM environmental_reports WHERE id=?', [post_id()]) ?? abort(404);
$own = (int) $r['user_id'] === uid();
if (!$own && $u['role'] !== 'admin') {
    abort(403);
}
if ($u['role'] !== 'admin' && $r['status'] !== 'Pending') {
    fail('This report is already being reviewed, so it can no longer be deleted.', [], 409);
}
$files = array_column(all('SELECT file_path FROM report_images WHERE report_id=?', [$r['id']]), 'file_path');
tx(static function () use ($r): void {
    if ($r['user_id']) {
        revoke((int) $r['user_id'], 'report_verified', (int) $r['id']);
    }
    q('DELETE FROM environmental_reports WHERE id=?', [$r['id']]);
});
array_map('delete_upload', $files);
ok('The report has been deleted.', $u['role'] === 'admin' && !$own ? null : 'user/reports.php');
