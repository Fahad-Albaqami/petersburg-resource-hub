<h1><?= e($user['first_name'] . ' ' . $user['last_name']) ?></h1>
<dl class="facts">
  <div><dt>Email</dt><dd><?= e($user['email']) ?></dd></div>
  <div><dt>Member since</dt><dd><?= e(date('F j, Y', (int) strtotime($user['created_at'] . ' UTC'))) ?></dd></div>
</dl>
<form method="post" action="/logout">
  <?= $part('csrf') ?>
  <button class="quiet">Sign out</button>
</form>
