<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> | Petersburg Resource Hub</title>
  <meta name="description" content="Find food, housing, health care, jobs and other help in Petersburg, Virginia.">
  <link rel="icon" href="/assets/img/icon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/assets/css/site.css">
  <script src="/assets/js/site.js" defer></script>
</head>
<body>
  <a class="skip" href="#main">Skip to main content</a>
  <header class="top">
    <a class="brand" href="/">Petersburg Resource Hub</a>
    <nav aria-label="Main">
      <?php
      $links = ['/resources' => ['Resources', 'resources'], '/about' => ['About', 'about'], '/contact' => ['Contact', 'contact']];
      if ($user === null) {
          $links['/login'] = ['Sign in', 'login'];
      } else {
          if ((int) $user['is_admin'] === 1) {
              $links['/admin'] = ['Admin', 'admin/messages'];
          }
          $links['/profile'] = ['Account', 'profile'];
      }
      foreach ($links as $href => [$label, $name]): ?>
        <a href="<?= e($href) ?>"<?= $current === $name ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach ?>
    </nav>
  </header>

  <main id="main"<?= $current === 'home' ? '' : ' class="page"' ?>>
    <?php if ($flash !== null): ?>
      <p class="notice" role="status"><?= e($flash) ?></p>
    <?php endif ?>
    <?php if ($isAdminArea): ?>
      <?= $part('admin-nav') ?>
    <?php endif ?>
    <?= $content ?>
  </main>

  <footer class="foot">
    <p>Petersburg Resource Hub lists services run by other organizations. Check hours and rules with them before you go.</p>
  </footer>
</body>
</html>
