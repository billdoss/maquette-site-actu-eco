<?php require __DIR__ . '/_top.php'; ?>
<div class="top"><h1>Réglages du site</h1></div>
<form method="post" action="<?= url('/admin/reglages') ?>">
  <?= csrf_field() ?>
  <div class="panel fgrid">
    <h2 style="margin:0">Identité</h2>
    <div class="fgrid f2">
      <label>Nom du média<input type="text" name="site_name" value="<?= e($s['site_name']) ?>" required></label>
      <label>E-mail de contact<input type="email" name="contact_email" value="<?= e($s['contact_email']) ?>"></label>
    </div>
    <label>Slogan<input type="text" name="tagline" value="<?= e($s['tagline']) ?>"></label>
  </div>
  <div class="panel fgrid">
    <h2 style="margin:0">Réseaux sociaux <span class="hint">(adresses complètes, https://…)</span></h2>
    <div class="fgrid f2">
      <label>Facebook<input type="url" name="facebook" value="<?= e($s['facebook']) ?>"></label>
      <label>LinkedIn<input type="url" name="linkedin" value="<?= e($s['linkedin']) ?>"></label>
      <label>X (Twitter)<input type="url" name="x" value="<?= e($s['x']) ?>"></label>
      <label>YouTube<input type="url" name="youtube" value="<?= e($s['youtube']) ?>"></label>
    </div>
  </div>
  <div class="panel fgrid">
    <h2 style="margin:0">Pages <span class="hint">(même mise en forme que les articles)</span></h2>
    <label>À propos<textarea name="page_a-propos" rows="6"><?= e($s['page_a-propos']) ?></textarea></label>
    <label>Annoncer chez nous (offre publicitaire)<textarea name="page_publicite" rows="6"><?= e($s['page_publicite']) ?></textarea></label>
    <label>Mentions légales<textarea name="page_mentions-legales" rows="6"><?= e($s['page_mentions-legales']) ?></textarea></label>
  </div>
  <button class="btn" type="submit">Enregistrer</button>
</form>
<?php require __DIR__ . '/_bottom.php'; ?>
