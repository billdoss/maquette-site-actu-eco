<?php $f = $form ?? []; $ok = !in_array(false, $checks, true); ?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Installation – CommerceInfo</title>
<link rel="icon" href="<?= url('/assets/img/favicon.svg') ?>" type="image/svg+xml">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('/assets/css/admin.css') ?>">
</head>
<body>
<div class="login">
  <div class="panel" style="max-width:520px">
    <h1 style="margin-bottom:4px">Commerce<span style="color:#E8731A">Info</span></h1>
    <p style="color:var(--muted);margin:0 0 18px">Installation : créez le compte administrateur.</p>
    <ul style="list-style:none;padding:0;margin:0 0 18px;font-size:14px">
      <?php foreach ($checks as $label => $pass): ?>
        <li style="padding:4px 0"><?= $pass ? '<span style="color:#0B5A3A;font-weight:700">✓</span>' : '<span style="color:#A33A12;font-weight:700">✗</span>' ?> <?= e($label) ?></li>
      <?php endforeach; ?>
    </ul>
    <?php if (!$ok): ?><div class="notice error">Corrigez les points marqués ✗ (voir le fichier LISEZMOI.md), puis rechargez cette page.</div><?php endif; ?>
    <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="<?= url('/installation') ?>" class="fgrid">
      <?= csrf_field() ?>
      <label>Nom du média<input type="text" name="site_name" value="<?= e($f['site_name'] ?? 'CommerceInfo') ?>"></label>
      <label>Votre nom<input type="text" name="name" required value="<?= e($f['name'] ?? '') ?>"></label>
      <label>Votre e-mail (identifiant)<input type="email" name="email" required value="<?= e($f['email'] ?? '') ?>" autocomplete="username"></label>
      <label>Mot de passe (8 caractères minimum)<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
      <label class="check"><input type="checkbox" name="demo" value="1" <?= !empty($f['demo']) ? 'checked' : '' ?>> Ajouter des articles d'exemple (pour une démonstration)</label>
      <button class="btn orange" type="submit" <?= $ok ? '' : 'disabled' ?>>Installer le site</button>
    </form>
  </div>
</div>
</body>
</html>
