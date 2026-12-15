<?php
$cu = current_user();
$siteName = setting('site_name', 'CommerceInfo');
$nav = function (string $href, string $label, bool $exact = false) use ($path) {
    $on = $exact ? ($path === $href || $path === $href . '/') : str_starts_with($path, $href);
    return '<a class="item ' . ($on ? 'on' : '') . '" href="' . url($href) . '">' . e($label) . '</a>';
};
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e($title) ?> – Rédaction <?= e($siteName) ?></title>
<link rel="icon" href="<?= url('/assets/img/favicon.svg') ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('/assets/css/admin.css') ?>">
<script src="<?= url('/assets/js/site.js') ?>" defer></script>
</head>
<body>
<div class="shell">
  <nav class="side" aria-label="Rédaction">
    <a class="logo" href="<?= url('/admin') ?>"><?= brand_html($siteName) ?></a>
    <div class="me"><?= e($cu['name']) ?> · <?= $cu['role'] === 'admin' ? 'Administrateur' : 'Rédacteur' ?></div>
    <?= $nav('/admin', 'Tableau de bord', true) ?>
    <div class="grp">Contenus</div>
    <?= $nav('/admin/articles', 'Articles') ?>
    <?= $nav('/admin/medias', 'Médiathèque') ?>
    <?= $nav('/admin/agenda', 'Agenda') ?>
    <?= $nav('/admin/marches', 'Marchés & chiffre') ?>
    <?php if ($cu['role'] === 'admin'): ?>
    <div class="grp">Administration</div>
    <?= $nav('/admin/publicites', 'Publicités') ?>
    <?= $nav('/admin/rubriques', 'Rubriques') ?>
    <?= $nav('/admin/utilisateurs', 'Équipe') ?>
    <?= $nav('/admin/newsletter', 'Newsletter') ?>
    <?= $nav('/admin/messages', 'Messages') ?>
    <?= $nav('/admin/reglages', 'Réglages') ?>
    <?php endif; ?>
    <div class="grp">Moi</div>
    <?= $nav('/admin/compte', 'Mon compte') ?>
    <a class="item" href="<?= url('/') ?>" target="_blank">Voir le site ↗</a>
    <form method="post" action="<?= url('/admin/deconnexion') ?>"><?= csrf_field() ?><button class="btn ghost sm" type="submit" style="width:100%">Se déconnecter</button></form>
  </nav>
  <div class="content">
  <?php if (!empty($flash)): ?><div class="notice <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
