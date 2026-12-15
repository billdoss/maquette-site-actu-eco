<div class="pic <?= e($cls ?? '') ?>">
<?php if (!empty($a['image'])): ?><img src="<?= e(media($a['image'])) ?>" alt="" loading="lazy"><?php else: ?><span class="ph" aria-hidden="true"><?= e(mb_substr(setting('site_name', 'C'), 0, 1)) ?></span><?php endif; ?>
</div>
