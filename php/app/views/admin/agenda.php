<?php require __DIR__ . '/_top.php'; $ev0 = $edit ?: []; ?>
<div class="top"><h1>Agenda économique</h1></div>
<div class="panel">
  <h2><?= $edit ? "Modifier l'événement" : 'Ajouter un événement' ?></h2>
  <form method="post" action="<?= url('/admin/agenda') ?>" class="fgrid">
    <?= csrf_field() ?>
    <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$ev0['id'] ?>"><?php endif; ?>
    <div class="fgrid f2">
      <label>Titre<input type="text" name="title" required value="<?= e($ev0['title'] ?? '') ?>"></label>
      <label>Lieu<input type="text" name="place" value="<?= e($ev0['place'] ?? '') ?>"></label>
    </div>
    <div class="fgrid f3">
      <label>Début<input type="date" name="starts_on" required value="<?= e($ev0['starts_on'] ?? '') ?>"></label>
      <label>Fin <span class="hint">(facultatif)</span><input type="date" name="ends_on" value="<?= e($ev0['ends_on'] ?? '') ?>"></label>
      <label>Site web<input type="url" name="url" placeholder="https://" value="<?= e($ev0['url'] ?? '') ?>"></label>
    </div>
    <label>Description<textarea name="description" rows="3"><?= e($ev0['description'] ?? '') ?></textarea></label>
    <div class="row-actions"><button class="btn" type="submit">Enregistrer</button><?php if ($edit): ?><a class="btn ghost" href="<?= url('/admin/agenda') ?>">Annuler</a><?php endif; ?></div>
  </form>
</div>
<div class="panel tbl">
  <table>
    <thead><tr><th>Date</th><th>Événement</th><th>Lieu</th><th></th></tr></thead>
    <?php foreach ($events as $ev): ?>
    <tr>
      <td style="white-space:nowrap"><?= e(short_date($ev['starts_on'])) ?></td>
      <td><b><?= e($ev['title']) ?></b></td>
      <td><?= e($ev['place']) ?></td>
      <td><div class="row-actions">
        <a class="btn ghost sm" href="<?= url('/admin/agenda?edit=' . $ev['id']) ?>">Modifier</a>
        <form method="post" action="<?= url('/admin/agenda/' . $ev['id'] . '/supprimer') ?>"><?= csrf_field() ?><button class="btn danger sm" data-confirm="Supprimer cet événement ?">Supprimer</button></form>
      </div></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$events): ?><tr><td colspan="4">Aucun événement.</td></tr><?php endif; ?>
  </table>
</div>
<?php require __DIR__ . '/_bottom.php'; ?>
