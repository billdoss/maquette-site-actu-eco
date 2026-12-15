<?php require __DIR__ . '/_top.php';
$dirSel = function (string $name, string $cur) {
    $o = ['up' => '▲ Hausse', 'down' => '▼ Baisse', 'flat' => '= Stable'];
    $h = '<select name="' . $name . '" aria-label="Tendance">';
    foreach ($o as $k => $v) $h .= '<option value="' . $k . '"' . ($cur === $k ? ' selected' : '') . '>' . $v . '</option>';
    return $h . '</select>';
}; ?>
<div class="top"><h1>Marchés & chiffre de la semaine</h1></div>
<form method="post" action="<?= url('/admin/marches') ?>">
  <?= csrf_field() ?>
  <div class="panel tbl">
    <h2>Indicateurs <span class="hint">(bandeau du haut et bloc « Finance & Marchés »)</span></h2>
    <table>
      <thead><tr><th>Nom</th><th>Valeur</th><th>Variation</th><th>Tendance</th><th>Retirer</th></tr></thead>
      <?php foreach ($markets as $i => $m): ?>
      <tr>
        <td><input type="hidden" name="id[<?= $i ?>]" value="<?= (int)$m['id'] ?>"><input type="text" name="name[<?= $i ?>]" value="<?= e($m['name']) ?>" aria-label="Nom"></td>
        <td><input type="text" name="value[<?= $i ?>]" value="<?= e($m['value']) ?>" aria-label="Valeur"></td>
        <td><input type="text" name="change[<?= $i ?>]" value="<?= e($m['change_txt']) ?>" placeholder="+0,45 %" aria-label="Variation"></td>
        <td><?= $dirSel("direction[$i]", $m['direction']) ?></td>
        <td><input type="checkbox" name="del[]" value="<?= (int)$m['id'] ?>" aria-label="Retirer <?= e($m['name']) ?>"></td>
      </tr>
      <?php endforeach; ?>
      <tr>
        <td><input type="text" name="new_name" placeholder="+ Nouvel indicateur" aria-label="Nouvel indicateur"></td>
        <td><input type="text" name="new_value" aria-label="Valeur"></td>
        <td><input type="text" name="new_change" aria-label="Variation"></td>
        <td><?= $dirSel('new_direction', 'flat') ?></td>
        <td></td>
      </tr>
    </table>
  </div>
  <div class="panel fgrid">
    <h2 style="margin:0">Le chiffre de la semaine <span class="hint">(laisser vide pour masquer le bloc)</span></h2>
    <div class="fgrid f2">
      <label>Chiffre<input type="text" name="figure_value" maxlength="30" value="<?= e($figure['value']) ?>" placeholder="7,2 %"></label>
      <label>Explication<input type="text" name="figure_text" maxlength="300" value="<?= e($figure['text']) ?>"></label>
    </div>
  </div>
  <button class="btn" type="submit">Enregistrer</button>
</form>
<?php require __DIR__ . '/_bottom.php'; ?>
