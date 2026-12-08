<?php
require_once __DIR__ . '/includes/database-functions.php';

$categories = getActiveMainCategories();
$pageSeo = getPageSEO('products');
?>

<div class="boxy-shadow">
  <h4>Our Product</h4>
  <hr>
  <ul>
    <?php if (!empty($categories)): ?>
          <?php foreach ($categories as $sidecategory): ?>
            <li> <a href="category.php?slug=<?= urlencode($sidecategory['slug']) ?>"><?= htmlspecialchars($sidecategory['category_name']) ?></a></li>   

          <?php endforeach; ?>
        <?php else: ?>
      <div class="col-md-12">
          <p class="text-center">No category available at the moment.</p>
      </div>
  <?php endif; ?>
  </ul>
</div>