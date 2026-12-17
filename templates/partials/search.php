<form class="search" action="/resources" method="get" role="search">
  <label for="q">Search resources</label>
  <div>
    <input id="q" name="q" type="search" value="<?= e($words) ?>" maxlength="100">
    <?php if (($category ?? null) !== null): ?><input type="hidden" name="category" value="<?= e($category->value) ?>"><?php endif ?>
    <button>Search</button>
  </div>
</form>
