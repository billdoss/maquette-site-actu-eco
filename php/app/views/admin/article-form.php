<?php require __DIR__ . '/_top.php'; $isNew = empty($a['id']); $pubInput = !empty($a['published_at']) && ts($a['published_at']) ? date('Y-m-d\TH:i', ts($a['published_at'])) : ''; ?>
<div class="top">
  <h1><?= e($title) ?></h1>
  <div class="row-actions">
    <?php if (!$isNew): ?><a class="btn ghost" href="<?= url('/article/' . $a['slug']) ?>" target="_blank"><?= $a['status'] === 'published' ? 'Voir en ligne' : 'Aperçu' ?> ↗</a><?php endif; ?>
    <a class="btn ghost" href="<?= url('/admin/articles') ?>">← Tous les articles</a>
  </div>
</div>
<?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>

<form method="post" action="<?= url('/admin/articles' . ($isNew ? '' : '/' . $a['id'])) ?>" enctype="multipart/form-data" class="editor">
  <?= csrf_field() ?>
  <div class="main">
    <div class="panel fgrid">
      <label>Titre<input type="text" name="title" required maxlength="250" value="<?= e($a['title'] ?? '') ?>" style="font:700 20px 'Fraunces',Georgia,serif"></label>
      <label>Chapô <span class="hint">Résumé affiché sous le titre et sur la page d'accueil (2 phrases).</span>
        <textarea name="summary" rows="3" maxlength="600"><?= e($a['summary'] ?? '') ?></textarea></label>
      <label>Texte de l'article
        <span class="hint">Mise en forme : **gras**, *italique*, ## Intertitre, &gt; Citation, - liste, [lien](https://…). Pour une image dans le texte, copiez son code depuis la Médiathèque.</span>
        <div class="row-actions" style="margin:4px 0">
          <button type="button" class="btn ghost sm" data-md="**|**" title="Gras"><b>G</b></button>
          <button type="button" class="btn ghost sm" data-md="*|*" title="Italique"><i>I</i></button>
          <button type="button" class="btn ghost sm" data-md="\n## |\n" title="Intertitre">Intertitre</button>
          <button type="button" class="btn ghost sm" data-md="\n> |\n" title="Citation">Citation</button>
          <button type="button" class="btn ghost sm" data-md="\n- |\n" title="Liste">Liste</button>
          <button type="button" class="btn ghost sm" data-md="[|](https://)" title="Lien">Lien</button>
        </div>
        <textarea name="body" class="body-editor" id="body"><?= e($a['body'] ?? '') ?></textarea></label>
    </div>
    <div class="panel fgrid">
      <h2 style="margin:0">Interview <span class="hint">(si le type est « Interview »)</span></h2>
      <div class="fgrid f2">
        <label>Personne interviewée<input type="text" name="interviewee" value="<?= e($a['interviewee'] ?? '') ?>"></label>
        <label>Fonction, entreprise<input type="text" name="interviewee_role" value="<?= e($a['interviewee_role'] ?? '') ?>"></label>
      </div>
      <label>Citation mise en avant sur l'accueil<input type="text" name="quote" maxlength="400" value="<?= e($a['quote'] ?? '') ?>"></label>
    </div>
  </div>

  <div class="aside">
    <div class="panel fgrid">
      <div><?php if ($isNew): ?><span class="badge draft">Nouveau</span><?php else: require __DIR__ . '/_status.php'; endif; ?></div>
      <div class="row-actions">
        <button class="btn ghost" type="submit" name="action" value="draft">Enregistrer le brouillon</button>
        <?php if (($a['status'] ?? '') === 'published'): ?>
          <button class="btn" type="submit" name="action" value="save">Mettre à jour</button>
        <?php else: ?>
          <button class="btn orange" type="submit" name="action" value="publish">Publier</button>
        <?php endif; ?>
      </div>
      <label>Date de publication <span class="hint">Vide = maintenant. Une date future programme l'article (heure d'Abidjan).</span>
        <input type="datetime-local" name="published_at" value="<?= e($pubInput) ?>"></label>
      <label class="check"><input type="checkbox" name="featured" value="1" <?= !empty($a['featured']) ? 'checked' : '' ?>> Mettre À la Une</label>
      <label class="check"><input type="checkbox" name="breaking" value="1" <?= !empty($a['breaking']) ? 'checked' : '' ?>> Bandeau « En continu »</label>
    </div>
    <div class="panel fgrid">
      <label>Rubrique
        <select name="category_id">
          <option value="">— Choisir —</option>
          <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= (int)($a['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select></label>
      <label>Type
        <select name="kind">
          <?php foreach (KIND_LABELS as $k => $v): ?><option value="<?= $k ?>" <?= ($a['kind'] ?? 'article') === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
        </select></label>
      <?php if (is_admin()): ?>
      <label>Auteur
        <select name="author_id"><?php foreach ($authors as $u): ?><option value="<?= $u['id'] ?>" <?= (int)($a['author_id'] ?? 0) === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></label>
      <?php endif; ?>
    </div>
    <div class="panel fgrid">
      <label>Image principale <span class="hint">JPG, PNG ou WebP, 5 Mo max. Format paysage conseillé (1600 × 1000).</span></label>
      <?php if (!empty($a['image'])): ?><img class="preview-img" src="<?= e(media($a['image'])) ?>" alt="">
        <label class="check"><input type="checkbox" name="remove_image" value="1"> Retirer l'image</label><?php endif; ?>
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
      <label>Légende / crédit photo<input type="text" name="image_caption" maxlength="250" value="<?= e($a['image_caption'] ?? '') ?>"></label>
    </div>
    <?php if (!$isNew): ?>
    <div class="panel fgrid">
      <label>Adresse de l'article<input type="text" value="/article/<?= e($a['slug']) ?>" readonly></label>
      <label class="check"><input type="checkbox" name="regen_slug" value="1"> Recalculer l'adresse depuis le titre</label>
    </div>
    <?php endif; ?>
  </div>
</form>
<?php if (!$isNew): ?>
<form method="post" action="<?= url('/admin/articles/' . $a['id'] . '/supprimer') ?>" style="margin-top:8px">
  <?= csrf_field() ?>
  <button class="btn danger" type="submit" data-confirm="Supprimer définitivement cet article ?">Supprimer l'article</button>
</form>
<?php if ($a['status'] === 'published'): ?><p class="hint">Pour retirer l'article du site sans le supprimer, cliquez sur « Enregistrer le brouillon ».</p><?php endif; ?>
<?php endif; ?>
<script src="<?= url('/assets/js/admin.js') ?>" defer></script>
<?php require __DIR__ . '/_bottom.php'; ?>
