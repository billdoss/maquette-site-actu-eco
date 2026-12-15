<?php require __DIR__ . '/_top.php'; ?>
<div class="top"><h1>Publicités</h1></div>
<p class="hint" style="margin-top:-10px">Un emplacement inactif affiche « Votre publicité ici », qui renvoie vers la page « Annoncer chez nous ».</p>
<div class="fgrid f2" style="align-items:start">
<?php foreach ($ads as $ad): ?>
  <form class="panel fgrid" method="post" action="<?= url('/admin/publicites/' . $ad['slot']) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <h2 style="margin:0"><?= e($ad['label']) ?> <?= $ad['active'] ? '<span class="badge pub">Active</span>' : '<span class="badge">Inactive</span>' ?></h2>
    <?php if ($ad['image']): ?><img class="preview-img" src="<?= e(media($ad['image'])) ?>" alt="">
      <label class="check"><input type="checkbox" name="remove_image" value="1"> Retirer le visuel</label><?php endif; ?>
    <label>Visuel <span class="hint">JPG, PNG, WebP ou GIF animé, 5 Mo max.</span><input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif"></label>
    <label>Lien de l'annonceur<input type="url" name="url" placeholder="https://" value="<?= e($ad['url']) ?>"></label>
    <label class="check"><input type="checkbox" name="active" value="1" <?= $ad['active'] ? 'checked' : '' ?>> Afficher sur le site</label>
    <div><button class="btn" type="submit">Enregistrer</button></div>
  </form>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/_bottom.php'; ?>
