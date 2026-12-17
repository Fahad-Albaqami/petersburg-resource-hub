<?php if ($errors !== []): ?>
  <div class="problems" role="alert">
    <h2>Check these before you continue</h2>
    <ul>
      <?php foreach ($errors as $name => $message): ?>
        <li><?php if ($name === 'form'): ?><?= e($message) ?><?php else: ?><a href="#<?= e($name) ?>"><?= e($message) ?></a><?php endif ?></li>
      <?php endforeach ?>
    </ul>
  </div>
<?php endif ?>
