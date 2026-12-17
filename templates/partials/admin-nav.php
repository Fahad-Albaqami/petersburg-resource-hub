<?php $tabs = ['/admin' => ['Messages', 'admin/messages', 'messages'], '/admin/resources' => ['Resources', 'admin/resources', 'resources'], '/admin/users' => ['Users', 'admin/users', 'users']]; ?>
<nav class="tabs" aria-label="Admin">
  <?php foreach ($tabs as $href => [$label, $name, $key]): ?>
    <a href="<?= e($href) ?>"<?= $current === $name ? ' aria-current="page"' : '' ?>><?= e($label) ?><?= isset($counts) ? ' (' . (int) $counts[$key] . ')' : '' ?></a>
  <?php endforeach ?>
</nav>
