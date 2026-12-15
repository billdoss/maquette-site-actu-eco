<?php require __DIR__ . '/_top.php'; ?>
<div class="top"><h1>Équipe</h1></div>
<p class="hint" style="margin-top:-10px">Les rédacteurs écrivent et publient leurs propres articles, gèrent l'agenda et les marchés. Les administrateurs ont accès à tout.</p>
<div class="panel tbl">
  <table>
    <thead><tr><th>Nom</th><th>E-mail</th><th>Articles</th><th>Rôle / nouveau mot de passe</th></tr></thead>
    <?php foreach ($users as $u): ?>
    <tr>
      <td><b><?= e($u['name']) ?></b></td><td><?= e($u['email']) ?></td><td><?= (int)$u['n'] ?></td>
      <td>
        <form method="post" action="<?= url('/admin/utilisateurs/' . $u['id']) ?>" class="row-actions" style="align-items:center">
          <?= csrf_field() ?>
          <select name="role" aria-label="Rôle" style="width:auto"><option value="redacteur" <?= $u['role'] === 'redacteur' ? 'selected' : '' ?>>Rédacteur</option><option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Administrateur</option></select>
          <input type="password" name="password" placeholder="(inchangé)" minlength="8" autocomplete="new-password" aria-label="Nouveau mot de passe" style="width:170px">
          <button class="btn ghost sm" type="submit">Enregistrer</button>
          <?php if ((int)$u['id'] !== (int)current_user()['id']): ?><button class="btn danger sm" type="submit" name="remove" value="1" data-confirm="Supprimer le compte de <?= e($u['name']) ?> ?">Supprimer</button><?php endif; ?>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<form method="post" action="<?= url('/admin/utilisateurs') ?>" class="panel fgrid">
  <?= csrf_field() ?>
  <h2 style="margin:0">Ajouter un membre</h2>
  <div class="fgrid f2">
    <label>Nom<input type="text" name="name" required></label>
    <label>E-mail<input type="email" name="email" required></label>
    <label>Mot de passe provisoire (8 caractères min.)<input type="password" name="password" minlength="8" required autocomplete="new-password"></label>
    <label>Rôle<select name="role"><option value="redacteur">Rédacteur</option><option value="admin">Administrateur</option></select></label>
  </div>
  <div><button class="btn" type="submit">Créer le compte</button></div>
</form>
<?php require __DIR__ . '/_bottom.php'; ?>
