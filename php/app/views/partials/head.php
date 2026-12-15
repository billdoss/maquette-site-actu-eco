<?php
$siteName = setting('site_name', 'CommerceInfo');
$tagline = setting('tagline');
$active = $activeSlug ?? '';
$shortName = ['finance' => 'Finance', 'investir' => 'Investir', 'analyses' => 'Analyses'];
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ? "$title – $siteName" : "$siteName – $tagline") ?></title>
<meta name="description" content="<?= e(!empty($metaDescription) ? $metaDescription : $tagline) ?>">
<?php if (!empty($ogImage)): ?><meta property="og:image" content="<?= e($ogImage) ?>"><?php endif; ?>
<meta property="og:title" content="<?= e($title ?: $siteName) ?>">
<meta property="og:site_name" content="<?= e($siteName) ?>">
<link rel="alternate" type="application/rss+xml" title="<?= e($siteName) ?>" href="<?= url('/rss.xml') ?>">
<link rel="icon" href="<?= url('/assets/img/favicon.svg') ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700;9..144,800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('/assets/css/style.css') ?>">
<script src="<?= url('/assets/js/site.js') ?>" defer></script>
</head>
<body>
<div class="topbar">
  <div class="wrap">
    <span class="date"><?= e(long_date()) ?></span>
    <span class="ticker" aria-label="Indicateurs de marché">
      <?php foreach ($markets as $m): $arrow = $m['direction'] === 'up' ? '▲ ' : ($m['direction'] === 'down' ? '▼ ' : ''); ?>
        <span><?= e($m['name']) ?> <b class="<?= e($m['direction']) ?>"><?= $arrow ?><?= e($m['direction'] === 'flat' ? $m['value'] : ($m['change_txt'] ?: $m['value'])) ?></b></span>
      <?php endforeach; ?>
    </span>
    <span class="toplinks"><a href="#newsletter">Newsletter</a><a href="<?= url('/contact') ?>">Contact</a></span>
  </div>
</div>

<header class="header">
  <div class="wrap brandrow">
    <a class="brand" href="<?= url('/') ?>" aria-label="<?= e($siteName) ?> – accueil">
      <span class="mark" aria-hidden="true"><?= e(mb_substr($siteName, 0, 1)) ?></span>
      <span><span class="name"><?= brand_html($siteName) ?></span><span class="tag" style="display:block"><?= e($tagline) ?></span></span>
    </a>
    <?php partial('ad', ['ads' => $ads, 'slot' => 'leaderboard', 'cls' => 'ad-leaderboard']); ?>
  </div>
  <nav class="nav" aria-label="Rubriques">
    <div class="wrap">
      <button class="menu-toggle" type="button" data-menu-toggle aria-expanded="false" aria-label="Ouvrir le menu">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
      </button>
      <ul>
        <li><a href="<?= url('/') ?>" class="<?= $active === 'home' ? 'active' : '' ?>">Accueil</a></li>
        <?php foreach ($menu as $c): ?>
          <li><a href="<?= url('/rubrique/' . $c['slug']) ?>" class="<?= $active === $c['slug'] ? 'active' : '' ?>"><?= e($shortName[$c['slug']] ?? $c['name']) ?></a></li>
        <?php endforeach; ?>
        <li><a href="<?= url('/agenda') ?>" class="<?= $active === 'agenda' ? 'active' : '' ?>">Agenda</a></li>
      </ul>
      <form class="search" action="<?= url('/recherche') ?>" method="get" role="search">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#5C574C" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        <label class="sr" for="q">Rechercher</label>
        <input id="q" name="q" placeholder="Rechercher" value="<?= e($term ?? '') ?>">
      </form>
    </div>
  </nav>
</header>

<?php if ($breaking): ?>
<div class="breaking">
  <div class="wrap">
    <span class="tag">EN CONTINU</span>
    <a href="<?= url('/article/' . $breaking['slug']) ?>"><?= e($breaking['title']) ?></a>
  </div>
</div>
<?php endif; ?>
<main>
<div class="wrap">
<?php if ($flash): ?><div class="notice <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
