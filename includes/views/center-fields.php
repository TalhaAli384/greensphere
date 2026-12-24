<?= field('name', 'Center name', ['attrs' => 'minlength="3" maxlength="150"']) . field('description', 'Description', ['type' => 'textarea', 'rows' => 2, 'required' => false, 'attrs' => 'maxlength="500"']) . field('address', 'Address', ['attrs' => 'minlength="5" maxlength="255"']) ?>
<?= place_fields() ?>
<div class="row gx-3"><div class="col-md-6 mt-0"><?= field('phone', 'Phone', ['type' => 'tel', 'required' => false, 'attrs' => 'maxlength="30"']) ?></div><div class="col-md-6 mt-0"><?= field('email', 'Email', ['type' => 'email', 'required' => false]) ?></div></div>
<?= field('opening_hours', 'Opening hours', ['placeholder' => 'Mon–Fri 09:00–17:00', 'attrs' => 'minlength="3" maxlength="150"']) ?>
<fieldset class="mb-3"><legend class="form-label">Accepted materials</legend><div class="checks"><?php foreach (all('SELECT id,name FROM recycling_materials ORDER BY name') as $m): ?><label><input type="checkbox" name="materials[]" value="<?= $m['id'] ?>"><span><?= e($m['name']) ?></span></label><?php endforeach ?></div><div class="invalid-feedback" data-for="materials"></div></fieldset>
<?= location_picker() ?>
