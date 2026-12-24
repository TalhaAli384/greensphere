<?php
/** Log material taken to a verified center. Points follow only after staff review. */
require __DIR__ . '/../includes/init.php';
$u = action();
$in = new Input($_POST);
$cid = (int) $in->choice('center_id', 'a center', array_column(all("SELECT id FROM recycling_centers WHERE status='Verified'"), 'id'));
$mid = (int) $in->choice('material_id', 'a material', array_column(all('SELECT id FROM recycling_materials'), 'id'));
$kg = filter_var($_POST['weight_kg'] ?? '', FILTER_VALIDATE_FLOAT);
if ($kg === false || $kg < 0.1 || $kg > 1000) {
    $in->errors['weight_kg'] = 'Enter a weight from 0.1 to 1000 kg.';
}
$date = $in->date('contributed_on', 'the date');
if (!isset($in->errors['contributed_on']) && ($date > date('Y-m-d') || $date < date('Y-m-d', strtotime('-60 days')))) {
    $in->errors['contributed_on'] = 'Choose a date within the last 60 days.';
}
if (!isset($in->errors['center_id'], $in->errors['material_id']) && !$in->errors && !val('SELECT 1 FROM recycling_center_materials WHERE center_id=? AND material_id=?', [$cid, $mid])) {
    $in->errors['material_id'] = 'This center does not accept that material.';
}
$in->check();
if (val('SELECT 1 FROM recycling_contributions WHERE user_id=? AND center_id=? AND material_id=? AND contributed_on=?', [$u['id'], $cid, $mid, $date])) {
    fail('You have already logged this material at this center for that day.', [], 409);
}
save('recycling_contributions', ['user_id' => $u['id'], 'center_id' => $cid, 'material_id' => $mid, 'weight_kg' => round($kg, 2), 'contributed_on' => $date]);
ok('Your contribution is waiting for review.');
