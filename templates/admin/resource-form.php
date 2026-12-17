<?php use App\Data\Category; ?>
<h1><?= e($title) ?></h1>
<?php if (!$existing): ?>
  <form class="from-website" method="post" action="/admin/resources/from-website" novalidate>
    <?= $part('csrf') ?>
    <?= $part('field', ['name' => 'website', 'label' => 'Start from a website (optional)', 'type' => 'url', 'hint' => 'Reads up to five pages and fills in what it finds below.', 'values' => ['website' => $website ?? ''], 'errors' => isset($websiteError) ? ['website' => $websiteError] : []]) ?>
    <button>Get info from website</button>
  </form>
<?php endif ?>
<?php if (isset($pagesRead)): ?>
  <div class="notice" role="status">
    <p>Details filled in from <?= count($pagesRead) === 1 ? '1 page' : count($pagesRead) . ' pages' ?>. Check each one and choose a category before you add it.</p>
    <ul><?php foreach ($pagesRead as $address): ?><li><a href="<?= e($address) ?>" rel="noopener"><?= e($address) ?></a></li><?php endforeach ?></ul>
  </div>
<?php endif ?>
<?= $part('problems') ?>
<form class="form" method="post" enctype="multipart/form-data" novalidate action="/admin/resources<?= $existing ? '/' . (int) $existing['id'] : '' ?>">
  <?= $part('csrf') ?>
  <?= $part('field', ['name' => 'title', 'label' => 'Name']) ?>
  <?= $part('field', ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'hint' => 'Say who it helps and how, in one or two sentences.']) ?>
  <?php $error = $errors['category'] ?? null; ?>
  <div class="field<?= $error ? ' has-error' : '' ?>">
    <label for="category">Category</label>
    <?php if ($error): ?><p class="error" id="category-error"><?= e($error) ?></p><?php endif ?>
    <select id="category" name="category" required<?= $error ? ' aria-invalid="true" aria-describedby="category-error"' : '' ?>>
      <option value="">Choose one</option>
      <?php foreach (Category::cases() as $option): ?>
        <option value="<?= e($option->value) ?>"<?= ($values['category'] ?? '') === $option->value ? ' selected' : '' ?>><?= e($option->label()) ?></option>
      <?php endforeach ?>
    </select>
  </div>
  <?= $part('field', ['name' => 'url', 'label' => 'Website', 'type' => 'url', 'hint' => 'Start with https://']) ?>
  <?= $part('field', ['name' => 'phone', 'label' => 'Phone (optional)', 'type' => 'tel', 'optional' => true]) ?>
  <?= $part('field', ['name' => 'email', 'label' => 'Email (optional)', 'type' => 'email', 'optional' => true]) ?>
  <?= $part('field', ['name' => 'address', 'label' => 'Address (optional)', 'optional' => true]) ?>
  <?php $error = $errors['image'] ?? null; ?>
  <div class="field<?= $error ? ' has-error' : '' ?>">
    <label for="image">Picture (optional)</label>
    <p class="hint" id="image-hint">JPG, PNG or WebP, up to 4 MB. Use only pictures you have the right to publish.</p>
    <?php if ($error): ?><p class="error" id="image-error"><?= e($error) ?></p><?php endif ?>
    <?php if ($existing && $existing['image']): ?><img class="current-photo" src="/uploads/<?= e($existing['image']) ?>" alt="Current picture"><?php endif ?>
    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="image-hint">
  </div>
  <div class="buttons"><button><?= $existing ? 'Save changes' : 'Add resource' ?></button> <a class="button quiet" href="/admin/resources">Cancel</a></div>
</form>
