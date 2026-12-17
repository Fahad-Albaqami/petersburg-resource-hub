<h1>Sign in</h1>
<p>New here? <a href="/register">Create an account</a>.</p>
<?php if ($error !== null): ?><div class="problems" role="alert"><p><?= e($error) ?></p></div><?php endif ?>
<form class="form" method="post" action="/login" novalidate>
  <?= $part('csrf') ?>
  <?= $part('field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'complete' => 'email', 'errors' => [], 'values' => ['email' => $email]]) ?>
  <?= $part('field', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'complete' => 'current-password', 'errors' => []]) ?>
  <button>Sign in</button>
</form>
