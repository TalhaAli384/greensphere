<?php
require __DIR__ . '/../includes/init.php';
$u = require_login();
$r = null;
if ($edit = get_int('edit')) {
    $r = one("SELECT * FROM environmental_reports WHERE id=? AND user_id=? AND status='Pending'", [$edit, $u['id']]) ?? abort(404);
}
$pic = $r ? val('SELECT file_path FROM report_images WHERE report_id=? LIMIT 1', [$r['id']]) : null;
$layout = 'app';
$libs = ['map'];
$title = $r ? 'Edit report' : 'Submit a report';
require __DIR__ . '/../includes/header.php';
echo app_head($title, $r ? 'You can edit until our team starts the review.' : 'Describe what you saw and where. A moderator will review it.');
echo form_open('actions/report-create.php') ?><input type="hidden" name="id" value="<?= $r['id'] ?? '' ?>">
<div class="row g-4"><div class="col-xl-7"><div class="panel"><h2>What is the problem?</h2>
<?= field('title', 'Issue title', ['value' => $r['title'] ?? '', 'attrs' => 'minlength="8" maxlength="150"', 'placeholder' => 'Plastic bags blocking the storm drain']) ?>
<div class="row g-3"><div class="col-md-6"><?= field('category_id', 'Category', ['type' => 'select', 'options' => category_options('Choose one'), 'value' => $r['category_id'] ?? '']) ?></div><div class="col-md-6"><?= field('priority', 'Priority', ['type' => 'select', 'options' => opts(PRIORITIES), 'value' => $r['priority'] ?? 'Medium']) ?></div></div>
<?= field('description', 'Description', ['type' => 'textarea', 'rows' => 7, 'value' => $r['description'] ?? '', 'attrs' => 'minlength="30" maxlength="5000"', 'hint' => 'What do you see, how large is it, and how long has it been there? At least 30 characters.']) ?>
<?php if ($pic): ?><img src="<?= img($pic) ?>" class="preview mb-3" alt="Current photo"><?php endif ?><?= image_field('image', $pic ? 'Replace photo' : 'Photo', 'JPG or PNG, up to 5 MB. Location data inside the photo is removed. Avoid faces and number plates.') ?></div></div>
<div class="col-xl-5"><div class="panel"><h2>Where is it?</h2><?= place_fields($r ?? $u) ?>
<?= field('address', 'Address or landmark', ['required' => false, 'value' => $r['address'] ?? '', 'attrs' => 'maxlength="255"', 'hint' => 'Private. Only the people handling your report can see it.']) . location_picker(isset($r['latitude']) ? (float) $r['latitude'] : null, isset($r['longitude']) ? (float) $r['longitude'] : null) ?></div>
<div class="d-grid mt-4"><?= submit($r ? 'Save changes' : 'Submit report', 'btn-primary btn-lg') ?></div></div></div></form>
<?php require __DIR__ . '/../includes/footer.php';
