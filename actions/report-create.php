<?php
/** Create a report, or edit your own while it is still Pending. */
require __DIR__ . '/../includes/init.php';
$u = action();
$id = post_id();
$in = new Input($_POST);
[$lat, $lng] = $in->coords();
$data = [
    'title' => $in->text('title', 'a title', 8, 150), 'category_id' => (int) $in->choice('category_id', 'a category', array_keys(category_options())),
    'description' => $in->text('description', 'a description', 30, 5000), ...$in->place(),
    'address' => $in->optional('address', 'the address', 255), 'latitude' => $lat, 'longitude' => $lng, 'priority' => $in->choice('priority', 'a priority', PRIORITIES),
];
$in->check();
if ($id) {
    $old = one("SELECT * FROM environmental_reports WHERE id=? AND user_id=?", [$id, $u['id']]) ?? abort(404);
    if ($old['status'] !== 'Pending') {
        fail('This report is already being reviewed, so it can no longer be edited.', [], 409);
    }
} else {
    throttle('report', 10, 60, 'u' . $u['id']);
}
$image = upload_image('image', 'reports');
$replaced = [];
try {
    $track = tx(static function () use ($id, $data, $u, $image, &$replaced): string {
        if (!$id) {
            $track = new_tracking_id();
            $rid = save('environmental_reports', $data + ['tracking_id' => $track, 'user_id' => $u['id']]);
            log_status($rid, null, 'Pending', 'Report submitted');
            foreach (all("SELECT id FROM users WHERE role IN ('admin','moderator') AND status='active' AND id<>?", [$u['id']]) as $s) {
                notify((int) $s['id'], 'bi-megaphone', 'New report to review', "\"$data[title]\" in $data[city].", 'admin/reports.php?status=Pending');
            }
        } else {
            $r = one('SELECT tracking_id,status FROM environmental_reports WHERE id=? FOR UPDATE', [$id]);
            if ($r['status'] !== 'Pending') {
                fail('This report is already being reviewed, so it can no longer be edited.', [], 409);
            }
            $track = $r['tracking_id'];
            $rid = save('environmental_reports', $data, $id);
            if ($image) {
                $replaced = array_column(all('SELECT file_path FROM report_images WHERE report_id=?', [$rid]), 'file_path');
                q('DELETE FROM report_images WHERE report_id=?', [$rid]);
            }
        }
        if ($image) {
            save('report_images', ['report_id' => $rid, 'file_path' => $image]);
        }
        return $track;
    });
} catch (Throwable $ex) {
    delete_upload($image);
    throw $ex;
}
array_map('delete_upload', $replaced);
ok($id ? 'Your report has been updated.' : "Thank you. Your tracking ID is $track.", 'report-details.php?id=' . $track);
