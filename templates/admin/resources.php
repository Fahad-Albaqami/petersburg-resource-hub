<?php use App\Data\Category; ?>
<div class="title-row"><h1>Resources</h1><a class="button" href="/admin/resources/new">Add a resource</a></div>
<?php if ($resources === []): ?>
  <div class="empty"><h2>No resources yet</h2><p>Add the first one so visitors have something to find.</p></div>
<?php else: ?>
  <ul class="rows">
    <?php foreach ($resources as $item): ?>
      <li>
        <div>
          <h2><?= e($item['title']) ?></h2>
          <p class="meta"><span><?= e(Category::tryFrom($item['category'])?->label()) ?></span> <span>Updated <?= e(date('M j, Y', (int) strtotime($item['updated_at'] . ' UTC'))) ?></span></p>
        </div>
        <div class="buttons">
          <a class="button quiet" href="/admin/resources/<?= (int) $item['id'] ?>">Edit<span class="sr"> <?= e($item['title']) ?></span></a>
          <form method="post" action="/admin/resources/<?= (int) $item['id'] ?>/delete" data-confirm="Delete “<?= e($item['title']) ?>”? This cannot be undone.">
            <?= $part('csrf') ?>
            <button class="danger">Delete<span class="sr"> <?= e($item['title']) ?></span></button>
          </form>
        </div>
      </li>
    <?php endforeach ?>
  </ul>
<?php endif ?>
