<h1>Create an account</h1>
<p>You do not need an account to use the listings. Already have one? <a href="/login">Sign in</a>.</p>
<?= $part('problems') ?>
<form class="form" method="post" action="/register" novalidate>
  <?= $part('csrf') ?>
  <div class="pair">
    <?= $part('field', ['name' => 'first_name', 'label' => 'First name', 'complete' => 'given-name']) ?>
    <?= $part('field', ['name' => 'last_name', 'label' => 'Last name', 'complete' => 'family-name']) ?>
  </div>
  <?= $part('field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'complete' => 'email']) ?>
  <?= $part('field', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'hint' => 'At least 10 characters.', 'complete' => 'new-password']) ?>
  <?= $part('field', ['name' => 'password_again', 'label' => 'Password again', 'type' => 'password', 'complete' => 'new-password']) ?>
  <button>Create account</button>
</form>
