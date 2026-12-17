<h1>Users</h1>
<ul class="rows">
  <?php foreach ($people as $person): $name = $person['first_name'] . ' ' . $person['last_name']; $admin = (int) $person['is_admin'] === 1; ?>
    <li>
      <div>
        <h2><?= e($name) ?></h2>
        <p class="meta"><span><?= e($person['email']) ?></span> <span><?= $admin ? 'Admin' : 'Member' ?></span> <span>Joined <?= e(date('M j, Y', (int) strtotime($person['created_at'] . ' UTC'))) ?></span></p>
      </div>
      <?php if ((int) $person['id'] === (int) $user['id']): ?>
        <p class="meta">This is you</p>
      <?php else: ?>
        <form method="post" action="/admin/users/<?= (int) $person['id'] ?>/role" data-confirm="<?= $admin ? 'Remove admin access from ' : 'Give full admin access to ' ?><?= e($name) ?>?">
          <?= $part('csrf') ?>
          <input type="hidden" name="admin" value="<?= $admin ? '0' : '1' ?>">
          <button class="quiet"><?= $admin ? 'Remove admin' : 'Make admin' ?><span class="sr"> <?= e($name) ?></span></button>
        </form>
      <?php endif ?>
    </li>
  <?php endforeach ?>
</ul>
