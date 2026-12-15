<?php require __DIR__ . '/_top.php'; ?>
<div class="top"><h1>Bonjour <?= e(current_user()['name']) ?></h1><a class="btn orange" href="<?= url('/admin/articles/nouveau') ?>">+ Nouvel article</a></div>
<div class="stats">
  <div class="stat"><b><?= $stats['published'] ?></b><span>articles publiés</span></div>
  <div class="stat"><b><?= $stats['drafts'] ?></b><span>brouillons</span></div>
  <div class="stat"><b><?= number_format($stats['views'], 0, ',', ' ') ?></b><span>lectures au total</span></div>
  <div class="stat"><b><?= $stats['subscribers'] ?></b><span>abonnés newsletter</span></div>
  <div class="stat"><b><?= $stats['messages'] ?></b><span>messages reçus</span></div>
</div>
<div class="fgrid f2" style="align-items:start">
  <div class="panel">
    <h2>Derniers articles modifiés</h2>
    <div class="tbl"><table>
      <?php foreach ($recent as $a): ?>
      <tr>
        <td><a href="<?= url('/admin/articles/' . $a['id']) ?>"><b><?= e($a['title']) ?></b></a><br><span class="hint"><?= e($a['cat_name'] ?: 'Sans rubrique') ?> · <?= e($a['author_name'] ?: '—') ?></span></td>
        <td><?php require __DIR__ . '/_status.php'; ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$recent): ?><tr><td>Aucun article. <a href="<?= url('/admin/articles/nouveau') ?>">Écrire le premier</a>.</td></tr><?php endif; ?>
    </table></div>
  </div>
  <div class="panel">
    <h2>Les plus lus</h2>
    <div class="tbl"><table>
      <?php foreach ($top as $a): ?><tr><td><a href="<?= url('/article/' . $a['slug']) ?>" target="_blank"><?= e($a['title']) ?></a></td><td style="text-align:right"><b><?= (int)$a['views'] ?></b></td></tr><?php endforeach; ?>
      <?php if (!$top): ?><tr><td class="hint">Pas encore de lectures.</td></tr><?php endif; ?>
    </table></div>
  </div>
</div>
<?php require __DIR__ . '/_bottom.php'; ?>
