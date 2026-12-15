<?php require __DIR__ . '/_top.php'; ?>
<div class="top"><h1>Articles <span class="hint">(<?= $total ?>)</span></h1><a class="btn orange" href="<?= url('/admin/articles/nouveau') ?>">+ Nouvel article</a></div>
<form class="filters" method="get" action="<?= url('/admin/articles') ?>">
  <input type="text" name="q" placeholder="Rechercher un titre" value="<?= e($filters['q']) ?>" aria-label="Rechercher un titre">
  <select name="status" aria-label="Statut">
    <option value="">Tous les statuts</option>
    <option value="published" <?= $filters['status'] === 'published' ? 'selected' : '' ?>>Publiés</option>
    <option value="draft" <?= $filters['status'] === 'draft' ? 'selected' : '' ?>>Brouillons</option>
  </select>
  <select name="cat" aria-label="Rubrique">
    <option value="">Toutes les rubriques</option>
    <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= (string)$filters['cat'] === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
  <label class="check"><input type="checkbox" name="mine" value="1" <?= $filters['mine'] ? 'checked' : '' ?>> Mes articles</label>
  <button class="btn ghost" type="submit">Filtrer</button>
</form>
<div class="panel tbl">
<table>
  <thead><tr><th></th><th>Titre</th><th>Rubrique</th><th>Auteur</th><th>Date</th><th>Statut</th><th>Lectures</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($articles as $a): ?>
  <tr>
    <td><?php if ($a['image']): ?><img class="thumb" src="<?= e(media($a['image'])) ?>" alt=""><?php else: ?><span class="thumb"></span><?php endif; ?></td>
    <td><a href="<?= url('/admin/articles/' . $a['id']) ?>"><b><?= e($a['title']) ?></b></a><?php if ($a['kind'] !== 'article'): ?><br><span class="hint"><?= e(KIND_LABELS[$a['kind']] ?? '') ?></span><?php endif; ?></td>
    <td><?= e($a['cat_name'] ?: '—') ?></td>
    <td><?= e($a['author_name'] ?: '—') ?></td>
    <td style="white-space:nowrap"><?= e(short_date($a['published_at'] ?: $a['created_at'])) ?></td>
    <td><?php require __DIR__ . '/_status.php'; ?></td>
    <td><?= (int)$a['views'] ?></td>
    <td><a class="btn ghost sm" href="<?= url('/article/' . $a['slug']) ?>" target="_blank"><?= $a['status'] === 'published' ? 'Voir' : 'Aperçu' ?></a></td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$articles): ?><tr><td colspan="8">Aucun article.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php if ($pages > 1): $qs = array_filter($filters); ?>
<div class="row-actions">
  <?php if ($page > 1): ?><a class="btn ghost sm" href="?<?= e(http_build_query($qs + ['page' => $page - 1])) ?>">← Préc.</a><?php endif; ?>
  <span class="hint" style="align-self:center">Page <?= $page ?> / <?= $pages ?></span>
  <?php if ($page < $pages): ?><a class="btn ghost sm" href="?<?= e(http_build_query($qs + ['page' => $page + 1])) ?>">Suiv. →</a><?php endif; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/_bottom.php'; ?>
