<?php
$type ??= 'text';
$hint ??= null;
$error = $errors[$name] ?? null;
$described = trim(($hint ? "$name-hint " : '') . ($error ? "$name-error" : ''));
?>
<div class="field<?= $error ? ' has-error' : '' ?>">
  <label for="<?= e($name) ?>"><?= e($label) ?></label>
  <?php if ($hint): ?><p class="hint" id="<?= e($name) ?>-hint"><?= e($hint) ?></p><?php endif ?>
  <?php if ($error): ?><p class="error" id="<?= e($name) ?>-error"><?= e($error) ?></p><?php endif ?>
  <?php $attributes = 'id="' . e($name) . '" name="' . e($name) . '"'
      . ($described !== '' ? ' aria-describedby="' . e($described) . '"' : '')
      . ($error ? ' aria-invalid="true"' : '')
      . (isset($complete) ? ' autocomplete="' . e($complete) . '"' : '')
      . (($optional ?? false) ? '' : ' required'); ?>
  <?php if ($type === 'textarea'): ?>
    <textarea <?= $attributes ?> rows="5"><?= e($values[$name] ?? '') ?></textarea>
  <?php elseif ($type === 'password'): ?>
    <input type="password" <?= $attributes ?>>
  <?php else: ?>
    <input type="<?= e($type) ?>" <?= $attributes ?> value="<?= e($values[$name] ?? '') ?>">
  <?php endif ?>
</div>
