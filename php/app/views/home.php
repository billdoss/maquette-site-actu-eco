<?php require __DIR__ . '/partials/head.php'; ?>

<?php if (!$featured): ?>
  <div class="empty" style="margin-bottom:32px">
    <h2 style="margin-bottom:8px">Bienvenue sur <?= e(setting('site_name')) ?></h2>
    <p>Aucun article publié pour l'instant. Connectez-vous à l'<a href="<?= url('/admin') ?>">espace rédaction</a> pour publier le premier.</p>
  </div>
<?php endif; ?>

<section class="row">
  <div class="col-main" style="display:flex;flex-direction:column;gap:28px">
    <?php if ($featured): ?>
    <article class="hero">
      <?php partial('pic', ['a' => $featured]); ?>
      <div class="txt">
        <span class="label">À la Une<?= $featured['cat_name'] ? ' · ' . e($featured['cat_name']) : '' ?></span>
        <h1><a href="<?= url('/article/' . $featured['slug']) ?>"><?= e($featured['title']) ?></a></h1>
        <?php if ($featured['summary']): ?><p><?= e($featured['summary']) ?></p><?php endif; ?>
        <div class="meta"><?= $featured['author_name'] ? 'Par ' . e($featured['author_name']) . ' · ' : '' ?><?= e(ago($featured['published_at'])) ?> · <?= reading_time($featured['body']) ?> min de lecture</div>
      </div>
    </article>
    <?php endif; ?>
    <?php if ($secondary): ?>
    <div class="grid g3">
      <?php foreach ($secondary as $a): ?>
      <article class="card">
        <a href="<?= url('/article/' . $a['slug']) ?>" tabindex="-1" aria-hidden="true"><?php partial('pic', ['a' => $a]); ?></a>
        <span class="kicker"><?= e($a['cat_name']) ?></span>
        <h3><a href="<?= url('/article/' . $a['slug']) ?>"><?= e($a['title']) ?></a></h3>
      </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <aside class="col-side">
    <div class="box feed">
      <h2>Dernières actualités</h2>
      <?php foreach ($feed as $a): ?>
        <a href="<?= url('/article/' . $a['slug']) ?>"><span class="t"><?= e(feed_time($a['published_at'])) ?></span><span class="ti"><?= e($a['title']) ?></span></a>
      <?php endforeach; ?>
      <?php if (!$feed): ?><p style="color:var(--muted)">Les dernières publications apparaîtront ici.</p><?php endif; ?>
    </div>
    <?php partial('ad', ['ads' => $ads, 'slot' => 'mpu', 'cls' => 'ad-mpu']); ?>
  </aside>
</section>

<section class="section markets">
  <div class="intro">
    <span class="kicker">Finance & Marchés</span>
    <h2>Les marchés en un coup d'œil</h2>
    <p>BRVM, devises et matières premières.</p>
    <p style="margin-top:20px"><a class="btn orange" href="<?= url('/rubrique/finance') ?>">Actualité financière</a></p>
  </div>
  <div class="cards">
    <?php foreach ($markets as $m): ?>
    <div class="mk">
      <div class="n"><?= e($m['name']) ?></div>
      <div class="v"><?= e($m['value']) ?></div>
      <div class="c <?= e($m['direction']) ?>"><?= $m['direction'] === 'up' ? '▲ ' : ($m['direction'] === 'down' ? '▼ ' : '') ?><?= e($m['change_txt']) ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<?php if ($zone): ?>
<section class="section">
  <div class="sec-head"><h2>Côte d'Ivoire, Afrique & Monde</h2><a href="<?= url('/rubrique/cote-divoire') ?>">Tout voir →</a></div>
  <div class="grid g4">
    <?php foreach ($zone as $a): ?>
    <article class="tile">
      <a href="<?= url('/article/' . $a['slug']) ?>" tabindex="-1" aria-hidden="true"><?php partial('pic', ['a' => $a]); ?></a>
      <div class="body"><span class="kicker"><?= e($a['cat_name']) ?></span><h3><a href="<?= url('/article/' . $a['slug']) ?>"><?= e($a['title']) ?></a></h3></div>
    </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php partial('ad', ['ads' => $ads, 'slot' => 'billboard', 'cls' => 'ad-billboard']); ?>

<?php if ($culture): ?>
<section class="section">
  <div class="sec-head"><h2>Culture & Sport</h2><span><a href="<?= url('/rubrique/culture') ?>">Culture →</a> &nbsp; <a href="<?= url('/rubrique/sport') ?>">Sport →</a></span></div>
  <div class="grid g4">
    <?php foreach ($culture as $a): ?>
    <article class="tile">
      <a href="<?= url('/article/' . $a['slug']) ?>" tabindex="-1" aria-hidden="true"><?php partial('pic', ['a' => $a]); ?></a>
      <div class="body"><span class="kicker"><?= e($a['cat_name']) ?></span><h3><a href="<?= url('/article/' . $a['slug']) ?>"><?= e($a['title']) ?></a></h3></div>
    </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($business): ?>
<section class="section">
  <div class="sec-head"><h2>Entreprises & Investissements</h2><a href="<?= url('/rubrique/entreprises') ?>">Tout voir →</a></div>
  <div class="grid g3">
    <?php foreach ($business as $a): ?>
    <article class="card">
      <a href="<?= url('/article/' . $a['slug']) ?>" tabindex="-1" aria-hidden="true"><?php partial('pic', ['a' => $a]); ?></a>
      <span class="kicker"><?= e($a['cat_name']) ?></span>
      <h3><a href="<?= url('/article/' . $a['slug']) ?>"><?= e($a['title']) ?></a></h3>
      <?php if ($a['summary']): ?><p><?= e($a['summary']) ?></p><?php endif; ?>
    </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="section row">
  <div class="col-main">
    <div class="sec-head"><h2>Interviews & Analyses</h2><a href="<?= url('/rubrique/analyses') ?>">Tout voir →</a></div>
    <div class="grid g2">
      <?php if ($interview): ?>
      <article class="quote-card">
        <div class="person">
          <?php partial('pic', ['a' => $interview]); ?>
          <div><b><?= e($interview['interviewee'] ?: $interview['author_name']) ?></b><span><?= e($interview['interviewee_role']) ?></span></div>
        </div>
        <span class="kicker">Interview</span>
        <blockquote><a href="<?= url('/article/' . $interview['slug']) ?>">« <?= e($interview['quote'] ?: $interview['title']) ?> »</a></blockquote>
      </article>
      <?php endif; ?>
      <?php foreach (array_slice($analyses, 0, $interview ? 1 : 2) as $a): ?>
      <article class="analysis-card">
        <span class="kicker">Analyse · La parole aux experts</span>
        <h3><a href="<?= url('/article/' . $a['slug']) ?>"><?= e($a['title']) ?></a></h3>
        <?php if ($a['summary']): ?><p><?= e($a['summary']) ?></p><?php endif; ?>
        <div class="meta"><?= $a['author_name'] ? 'Par ' . e($a['author_name']) . ' · ' : '' ?><?= reading_time($a['body']) ?> min</div>
      </article>
      <?php endforeach; ?>
      <?php if (!$interview && !$analyses): ?><div class="empty">Les interviews et analyses publiées apparaîtront ici.</div><?php endif; ?>
    </div>
  </div>
  <aside class="col-side">
    <?php if ($figure['value'] !== ''): ?>
    <div class="figure">
      <div class="kicker">Le chiffre de la semaine</div>
      <div class="val"><?= e($figure['value']) ?></div>
      <p><?= e($figure['text']) ?></p>
    </div>
    <?php endif; ?>
    <div class="box">
      <h2>Agenda économique</h2>
      <?php foreach ($events as $ev): $dm = day_month($ev['starts_on']); ?>
        <div class="event"><div class="day"><b><?= $dm['d'] ?></b><span><?= $dm['m'] ?></span></div><div><div class="t"><?= e($ev['title']) ?></div><div class="p"><?= e($ev['place']) ?></div></div></div>
      <?php endforeach; ?>
      <?php if (!$events): ?><p style="color:var(--muted)">Aucun événement à venir.</p><?php endif; ?>
      <p style="margin:12px 0 0"><a href="<?= url('/agenda') ?>" style="font-weight:700;color:var(--orange-dark)">Tout l'agenda →</a></p>
    </div>
  </aside>
</section>

<?php require __DIR__ . '/partials/foot.php'; ?>
