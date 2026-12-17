<?php use App\Data\Category; ?>
<section class="hero">
  <div class="hero-text">
    <h1>Find help in Petersburg, Virginia</h1>
    <p>Pick a door for the kind of help you need, or search.</p>
    <?= $part('search', ['words' => '']) ?>
  </div>
  <ul class="street">
    <?php foreach (Category::cases() as $i => $door): ?>
      <li>
        <a class="house is-<?= e($door->value) ?>" href="/resources?category=<?= e($door->value) ?>">
          <?= $part('house', ['roof' => $i % 3]) ?>
          <span><?= e($door->label()) ?></span>
        </a>
      </li>
    <?php endforeach ?>
  </ul>
</section>

<p class="urgent"><strong>Need help right now?</strong> <span>Call <a href="tel:211">2-1-1</a>. It is free and open day and night. In an emergency, call <a href="tel:911">911</a>.</span></p>

<section class="page">
  <h2>Places that can help</h2>
  <?php $first = array_slice($resources, 0, 6) ?>
  <?= $part('resource-list', ['resources' => $first]) ?>
  <?php if (count($resources) > count($first)): ?>
    <p><a class="button" href="/resources">See all <?= count($resources) ?> resources</a></p>
  <?php endif ?>
</section>
