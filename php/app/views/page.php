<?php require __DIR__ . '/partials/head.php'; ?>
<h1 class="page-title"><?= e($title) ?></h1>
<div class="box prose" style="max-width:820px">
  <?php if (trim($html) !== ''): ?><?= $html ?><?php else: ?><p style="color:var(--muted)">Cette page sera bientôt complétée. (Contenu modifiable dans l'espace rédaction › Réglages.)</p><?php endif; ?>
</div>
<?php require __DIR__ . '/partials/foot.php'; ?>
