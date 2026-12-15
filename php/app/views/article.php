<?php require __DIR__ . '/partials/head.php'; ?>
<?php if ($isPreview): ?><div class="preview-bar">Aperçu : cet article n'est pas encore publié (visible uniquement par l'équipe). <a href="<?= url('/admin/articles/' . $a['id']) ?>">Modifier</a></div><?php endif; ?>
<div class="row">
  <article class="col-main">
    <header class="article-head">
      <?php if ($a['kind'] === 'sponsorise'): ?><span class="sponsored">CONTENU SPONSORISÉ</span> <?php endif; ?>
      <?php if ($a['cat_slug']): ?><a class="kicker" href="<?= url('/rubrique/' . $a['cat_slug']) ?>"><?= e($a['cat_name']) ?></a><?php endif; ?>
      <?php if (in_array($a['kind'], ['interview', 'analyse'], true)): ?><span class="kicker"> · <?= e(KIND_LABELS[$a['kind']]) ?></span><?php endif; ?>
      <h1><?= e($a['title']) ?></h1>
      <?php if ($a['summary']): ?><p class="lead"><?= e($a['summary']) ?></p><?php endif; ?>
      <div class="byline">
        <?php if ($a['author_name']): ?><span>Par <a href="<?= url('/auteur/' . $a['author_id']) ?>"><?= e($a['author_name']) ?></a></span><?php endif; ?>
        <?php if ($a['published_at']): ?><span>Publié le <?= e(short_date($a['published_at'])) ?> à <?= e(time_hm($a['published_at'])) ?></span><?php endif; ?>
        <?php if ($a['published_at'] && ts($a['updated_at']) - ts($a['published_at']) > 3600): ?><span>Mis à jour le <?= e(short_date($a['updated_at'])) ?></span><?php endif; ?>
        <span><?= reading_time($a['body']) ?> min de lecture</span>
      </div>
    </header>
    <?php if ($a['image']): ?>
      <figure style="margin:0"><div class="article-img"><img src="<?= e(media($a['image'])) ?>" alt="<?= e($a['image_caption'] ?: $a['title']) ?>"></div>
      <?php if ($a['image_caption']): ?><figcaption><?= e($a['image_caption']) ?></figcaption><?php endif; ?></figure>
    <?php endif; ?>
    <?php if ($a['kind'] === 'interview' && $a['interviewee']): ?>
      <div class="person" style="margin:24px 0"><div><b><?= e($a['interviewee']) ?></b><span><?= e($a['interviewee_role']) ?></span></div></div>
    <?php endif; ?>
    <div class="prose" style="margin-top:24px"><?= $html ?></div>
    <div class="share">
      <a href="https://www.facebook.com/sharer/sharer.php?u=<?= rawurlencode($shareUrl) ?>" target="_blank" rel="noopener">Facebook</a>
      <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= rawurlencode($shareUrl) ?>" target="_blank" rel="noopener">LinkedIn</a>
      <a href="https://x.com/intent/post?url=<?= rawurlencode($shareUrl) ?>&amp;text=<?= rawurlencode($a['title']) ?>" target="_blank" rel="noopener">X</a>
      <a href="https://wa.me/?text=<?= rawurlencode($a['title'] . ' ' . $shareUrl) ?>" target="_blank" rel="noopener">WhatsApp</a>
    </div>
    <?php if ($related): ?>
    <section class="section" style="margin-top:24px">
      <div class="sec-head"><h2>À lire aussi</h2></div>
      <div class="grid g3">
        <?php foreach ($related as $r): ?>
        <article class="card">
          <a href="<?= url('/article/' . $r['slug']) ?>" tabindex="-1" aria-hidden="true"><?php partial('pic', ['a' => $r]); ?></a>
          <h3 style="font-size:18px"><a href="<?= url('/article/' . $r['slug']) ?>"><?= e($r['title']) ?></a></h3>
        </article>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>
  </article>
  <aside class="col-side">
    <?php partial('ad', ['ads' => $ads, 'slot' => 'article', 'cls' => 'ad-mpu']); ?>
    <?php if ($popular): ?>
    <div class="box popular">
      <h2>Les plus lus</h2>
      <ol><?php foreach ($popular as $p): ?><li><a href="<?= url('/article/' . $p['slug']) ?>"><?= e($p['title']) ?></a></li><?php endforeach; ?></ol>
    </div>
    <?php endif; ?>
  </aside>
</div>
<?php require __DIR__ . '/partials/foot.php'; ?>
