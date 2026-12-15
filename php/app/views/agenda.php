<?php require __DIR__ . '/partials/head.php'; ?>
<h1 class="page-title">Agenda économique</h1>
<p class="page-intro">Forums, salons, conférences, rencontres B2B et événements professionnels.</p>
<div class="row">
  <div class="col-main">
    <div class="box">
      <h2>À venir</h2>
      <?php foreach ($upcoming as $ev): $dm = day_month($ev['starts_on']); ?>
        <div class="event" style="align-items:flex-start;padding:18px 0">
          <div class="day"><b><?= $dm['d'] ?></b><span><?= $dm['m'] ?></span></div>
          <div>
            <div class="t" style="font-size:18px"><?= e($ev['title']) ?></div>
            <div class="p"><?= e(short_date($ev['starts_on'])) ?><?= $ev['ends_on'] && $ev['ends_on'] !== $ev['starts_on'] ? ' → ' . e(short_date($ev['ends_on'])) : '' ?><?= $ev['place'] ? ' · ' . e($ev['place']) : '' ?></div>
            <?php if ($ev['description']): ?><p style="margin:8px 0 0"><?= e($ev['description']) ?></p><?php endif; ?>
            <?php if ($ev['url']): ?><p style="margin:8px 0 0"><a href="<?= e($ev['url']) ?>" target="_blank" rel="noopener" style="font-weight:700;color:var(--orange-dark)">Site de l'événement →</a></p><?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (!$upcoming): ?><p style="color:var(--muted)">Aucun événement à venir pour le moment.</p><?php endif; ?>
    </div>
    <?php if ($past): ?>
    <div class="box" style="margin-top:24px">
      <h2>Passés</h2>
      <?php foreach ($past as $ev): ?><div class="event"><div><div class="t"><?= e($ev['title']) ?></div><div class="p"><?= e(short_date($ev['starts_on'])) ?><?= $ev['place'] ? ' · ' . e($ev['place']) : '' ?></div></div></div><?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <aside class="col-side">
    <?php partial('ad', ['ads' => $ads, 'slot' => 'mpu', 'cls' => 'ad-mpu']); ?>
    <div class="box"><h2>Signaler un événement</h2><p style="color:var(--muted)">Vous organisez un événement économique ? <a href="<?= url('/contact') ?>">Écrivez-nous</a>.</p></div>
  </aside>
</div>
<?php require __DIR__ . '/partials/foot.php'; ?>
