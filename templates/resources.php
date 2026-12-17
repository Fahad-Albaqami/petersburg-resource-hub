<?php use App\Data\Category; ?>
<div class="intro">
  <div>
    <h1><?= e($title) ?></h1>
    <?= $part('search') ?>
  </div>
  <?php if ($category !== null): ?><img src="/assets/img/scenes/<?= e($category->value) ?>.svg" alt="" width="480" height="300"><?php endif ?>
</div>
<nav class="filters" aria-label="Kinds of help">
  <?php $query = $words === '' ? [] : ['q' => $words]; ?>
  <a href="/resources<?= $query ? '?' . e(http_build_query($query)) : '' ?>"<?= $category === null ? ' aria-current="true"' : '' ?>>All</a>
  <?php foreach (Category::cases() as $option): ?>
    <a class="is-<?= e($option->value) ?>" href="/resources?<?= e(http_build_query(['category' => $option->value] + $query)) ?>"<?= $category === $option ? ' aria-current="true"' : '' ?>><?= e($option->label()) ?></a>
  <?php endforeach ?>
</nav>
<?php if ($resources === []): ?>
  <div class="empty">
    <h2>Nothing matches<?= $words === '' ? ' yet' : ' “' . e($words) . '”' ?></h2>
    <p>Try a shorter word or <a href="/resources">see all resources</a>. You can also call <a href="tel:211">2-1-1</a> at any hour.</p>
  </div>
<?php else: ?>
  <p class="count"><?= count($resources) === 1 ? '1 result' : count($resources) . ' results' ?><?= $words === '' ? '' : ' for “' . e($words) . '”' ?></p>
  <?= $part('resource-list') ?>
<?php endif ?>
