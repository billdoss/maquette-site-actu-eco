<?php require __DIR__ . '/partials/head.php'; ?>
<div class="row">
  <div class="col-main">
    <h1 class="page-title"><?= e($heading) ?></h1>
    <?php if (!empty($intro)): ?><p class="page-intro"><?= e($intro) ?></p><?php endif; ?>
    <?php if (!$articles): ?>
      <div class="empty">Aucun article pour le moment.</div>
    <?php else: ?>
    <div class="box">
    <?php foreach ($articles as $a): ?>
      <article class="hline">
        <a href="<?= url('/article/' . $a['slug']) ?>" tabindex="-1" aria-hidden="true"><?php partial('pic', ['a' => $a]); ?></a>
        <div>
          <span class="kicker"><?= e($a['cat_name']) ?><?= $a['kind'] !== 'article' ? ' · ' . e(KIND_LABELS[$a['kind']] ?? '') : '' ?></span>
          <h3><a href="<?= url('/article/' . $a['slug']) ?>"><?= e($a['title']) ?></a></h3>
          <?php if ($a['summary']): ?><p><?= e($a['summary']) ?></p><?php endif; ?>
          <div class="meta"><?= $a['author_name'] ? 'Par ' . e($a['author_name']) . ' · ' : '' ?><?= e(short_date($a['published_at'])) ?></div>
        </div>
      </article>
    <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if ($pages > 1): $sep = str_contains($baseUrl, '?') ? '&' : '?'; ?>
    <nav class="pager" aria-label="Pagination">
      <?php if ($page > 1): ?><a href="<?= url($baseUrl . $sep . 'page=' . ($page - 1)) ?>">← Préc.</a><?php endif; ?>
      <span class="cur"><?= $page ?> / <?= $pages ?></span>
      <?php if ($page < $pages): ?><a href="<?= url($baseUrl . $sep . 'page=' . ($page + 1)) ?>">Suiv. →</a><?php endif; ?>
    </nav>
    <?php endif; ?>
  </div>
  <aside class="col-side">
    <?php partial('ad', ['ads' => $ads, 'slot' => 'mpu', 'cls' => 'ad-mpu']); ?>
    <div class="box">
      <h2>Toutes les rubriques</h2>
      <?php foreach ($allCats as $c): ?><a href="<?= url('/rubrique/' . $c['slug']) ?>" style="display:block;padding:8px 0;border-top:1px solid var(--line);font-weight:500"><?= e($c['name']) ?></a><?php endforeach; ?>
    </div>
  </aside>
</div>
<?php require __DIR__ . '/partials/foot.php'; ?>
