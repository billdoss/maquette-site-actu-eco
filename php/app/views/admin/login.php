<?php $siteName = setting('site_name', 'CommerceInfo'); ?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Connexion – Rédaction <?= e($siteName) ?></title>
<link rel="icon" href="<?= url('/assets/img/favicon.svg') ?>" type="image/svg+xml">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('/assets/css/admin.css') ?>">
</head>
<body>
<div class="login">
  <div class="panel">
    <h1 style="margin-bottom:4px"><?= preg_match('/Info$/', $siteName) ? e(substr($siteName, 0, -4)) . '<span style="color:#E8731A">Info</span>' : e($siteName) ?></h1>
    <p style="color:var(--muted);margin:0 0 20px">Espace rédaction</p>
    <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="<?= url('/admin/connexion') ?>" class="fgrid">
      <?= csrf_field() ?>
      <label>E-mail<input type="email" name="email" required value="<?= e($email) ?>" autocomplete="username" autofocus></label>
      <label>Mot de passe<input type="password" name="password" required autocomplete="current-password"></label>
      <button class="btn" type="submit">Se connecter</button>
    </form>
    <p style="margin:18px 0 0;font-size:13px"><a href="<?= url('/') ?>">← Retour au site</a></p>
  </div>
</div>
</body>
</html>
