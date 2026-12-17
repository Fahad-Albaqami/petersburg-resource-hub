<h1>Messages</h1>
<?php if ($messages === []): ?>
  <div class="empty"><h2>No messages</h2><p>Messages sent from the contact page appear here.</p></div>
<?php else: ?>
  <ul class="rows">
    <?php foreach ($messages as $message): $name = $message['first_name'] . ' ' . $message['last_name']; ?>
      <li>
        <div>
          <h2><?= e($name) ?></h2>
          <p class="meta">
            <span><?= e(date('M j, Y', (int) strtotime($message['created_at'] . ' UTC'))) ?></span>
            <a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a>
            <?php if ($message['phone']): ?><span><?= e($message['phone']) ?></span><?php endif ?>
          </p>
          <p><?= nl2br(e($message['body'])) ?></p>
        </div>
        <form method="post" action="/admin/messages/<?= (int) $message['id'] ?>/delete" data-confirm="Delete this message from <?= e($name) ?>?">
          <?= $part('csrf') ?>
          <button class="danger">Delete<span class="sr"> message from <?= e($name) ?></span></button>
        </form>
      </li>
    <?php endforeach ?>
  </ul>
<?php endif ?>
