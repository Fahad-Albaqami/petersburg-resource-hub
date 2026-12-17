<h1>Contact us</h1>
<p>Suggest a service, report a mistake or ask a question.</p>
<?= $part('problems') ?>
<form class="form" method="post" action="/contact" novalidate>
  <?= $part('csrf') ?>
  <div class="pair">
    <?= $part('field', ['name' => 'first_name', 'label' => 'First name', 'complete' => 'given-name']) ?>
    <?= $part('field', ['name' => 'last_name', 'label' => 'Last name', 'complete' => 'family-name']) ?>
  </div>
  <?= $part('field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'complete' => 'email']) ?>
  <?= $part('field', ['name' => 'phone', 'label' => 'Phone (optional)', 'type' => 'tel', 'complete' => 'tel', 'optional' => true]) ?>
  <?= $part('field', ['name' => 'body', 'label' => 'Message', 'type' => 'textarea']) ?>
  <button>Send message</button>
</form>
