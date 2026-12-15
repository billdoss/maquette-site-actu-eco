<?php require __DIR__ . '/_top.php'; ?>
<div class="top"><h1>Médiathèque</h1></div>
<div class="panel">
  <form method="post" action="<?= url('/admin/medias') ?>" enctype="multipart/form-data" class="row-actions" style="align-items:center">
    <?= csrf_field() ?>
    <input type="file" name="file" accept="image/jpeg,image/png,image/webp,image/gif" required>
    <button class="btn" type="submit">Ajouter l'image</button>
    <span class="hint">5 Mo max. Puis « Copier le code » et collez-le dans le texte d'un article.</span>
  </form>
</div>
<div class="media-grid">
  <?php foreach ($files as $f): ?>
  <figure>
    <a href="<?= e(media($f['url'])) ?>" target="_blank"><img src="<?= e(media($f['url'])) ?>" alt="" loading="lazy"></a>
    <figcaption><button class="btn ghost sm" type="button" data-copy="![Légende](<?= e(media($f['url'])) ?>)">Copier le code</button></figcaption>
  </figure>
  <?php endforeach; ?>
</div>
<?php if (!$files): ?><p class="hint">Aucune image pour l'instant.</p><?php endif; ?>
<?php require __DIR__ . '/_bottom.php'; ?>
