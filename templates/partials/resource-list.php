<?php use App\Data\Category; ?>
<ul class="listing">
  <?php foreach ($resources as $item): $kind = Category::tryFrom($item['category']); ?>
    <li class="is-<?= e($item['category']) ?><?= $item['image'] ? ' has-photo' : '' ?>">
      <div>
        <h3><?= e($item['title']) ?></h3>
        <p class="kind"><?= e($kind?->label()) ?></p>
        <p><?= nl2br(e($item['description'])) ?></p>
        <?php if ($item['address']): ?><p><?= e($item['address']) ?></p><?php endif ?>
        <?php if ($item['email']): ?><p><a href="mailto:<?= e($item['email']) ?>"><?= e($item['email']) ?></a></p><?php endif ?>
        <p class="actions">
          <a class="button" href="<?= e($item['url']) ?>" rel="noopener">Visit website<span class="sr"> of <?= e($item['title']) ?></span></a>
          <?php if ($item['phone']): ?>
            <a class="button quiet" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $item['phone'])) ?>">Call <?= e($item['phone']) ?></a>
          <?php endif ?>
        </p>
      </div>
      <?php if ($item['image']): ?><img src="/uploads/<?= e($item['image']) ?>" alt="" loading="lazy"><?php endif ?>
    </li>
  <?php endforeach ?>
</ul>
