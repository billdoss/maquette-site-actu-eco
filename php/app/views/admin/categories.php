<?php require __DIR__ . '/_top.php'; ?>
<div class="top"><h1>Rubriques</h1></div>
<p class="hint" style="margin-top:-10px">Cochez « Menu » pour afficher une rubrique dans le menu principal (8 conseillées). L'ordre suit le numéro de position.</p>
<div class="panel tbl">
  <table>
    <thead><tr><th>Position</th><th>Nom</th><th>Description</th><th>Menu</th><th>Articles</th><th></th></tr></thead>
    <?php foreach ($categories as $c): ?>
    <tr>
      <td colspan="6" style="padding:0">
        <form method="post" action="<?= url('/admin/rubriques') ?>" style="display:grid;grid-template-columns:80px 1.2fr 2fr 60px 70px auto;gap:8px;align-items:center;padding:8px">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
          <input type="number" name="position" value="<?= (int)$c['position'] ?>" aria-label="Position">
          <input type="text" name="name" value="<?= e($c['name']) ?>" aria-label="Nom">
          <input type="text" name="description" value="<?= e($c['description']) ?>" aria-label="Description">
          <input type="checkbox" name="in_menu" value="1" <?= $c['in_menu'] ? 'checked' : '' ?> aria-label="Dans le menu">
          <span><?= (int)$c['n'] ?></span>
          <div class="row-actions">
            <button class="btn ghost sm" type="submit">OK</button>
            <button class="btn danger sm" type="submit" formaction="<?= url('/admin/rubriques/' . $c['id'] . '/supprimer') ?>" data-confirm="Supprimer la rubrique « <?= e($c['name']) ?> » ? Ses articles seront conservés sans rubrique.">Suppr.</button>
          </div>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<form method="post" action="<?= url('/admin/rubriques') ?>" class="panel fgrid">
  <?= csrf_field() ?>
  <h2 style="margin:0">Nouvelle rubrique</h2>
  <div class="fgrid f3">
    <label>Nom<input type="text" name="name" required></label>
    <label>Description<input type="text" name="description"></label>
    <label>Position<input type="number" name="position" value="50"></label>
  </div>
  <label class="check"><input type="checkbox" name="in_menu" value="1"> Afficher dans le menu</label>
  <div><button class="btn" type="submit">Créer</button></div>
</form>
<?php require __DIR__ . '/_bottom.php'; ?>
