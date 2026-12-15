<?php $ad = $ads[$slot] ?? null; if ($ad && $ad['active'] && $ad['image']): ?>
<div class="ad-wrap ad <?= e($cls) ?>" style="background:none;border:0">
  <small>Publicité</small>
  <?php if ($ad['url']): ?><a href="<?= e($ad['url']) ?>" target="_blank" rel="sponsored noopener" style="display:block;width:100%;height:100%"><img src="<?= e(media($ad['image'])) ?>" alt="Publicité"></a>
  <?php else: ?><img src="<?= e(media($ad['image'])) ?>" alt="Publicité"><?php endif; ?>
</div>
<?php else: ?>
<a class="ad <?= e($cls) ?>" href="<?= url('/publicite') ?>">Votre publicité ici · <?= e($ad['label'] ?? '') ?></a>
<?php endif; ?>
