<?php require __DIR__ . '/_top.php'; ?>
<div class="top"><h1>Mon compte</h1></div>
<form method="post" action="<?= url('/admin/compte') ?>" class="panel fgrid" style="max-width:640px">
  <?= csrf_field() ?>
  <label>Nom affiché (signature des articles)<input type="text" name="name" value="<?= e($me['name']) ?>" required></label>
  <label>E-mail<input type="email" value="<?= e($me['email']) ?>" disabled></label>
  <label>Biographie <span class="hint">Affichée sur votre page auteur.</span><textarea name="bio" rows="3"><?= e($me['bio']) ?></textarea></label>
  <h2 style="margin:8px 0 0">Changer de mot de passe</h2>
  <div class="fgrid f2">
    <label>Mot de passe actuel<input type="password" name="current" autocomplete="current-password"></label>
    <label>Nouveau (8 caractères min.)<input type="password" name="password" minlength="8" autocomplete="new-password"></label>
  </div>
  <div><button class="btn" type="submit">Enregistrer</button></div>
</form>
<?php require __DIR__ . '/_bottom.php'; ?>
