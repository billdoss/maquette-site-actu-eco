<?php
$siteName = setting('site_name', 'CommerceInfo');
$social = array_filter(['Facebook' => setting('facebook'), 'LinkedIn' => setting('linkedin'), 'X' => setting('x'), 'YouTube' => setting('youtube')]);
?>
<section class="newsletter" id="newsletter">
  <div>
    <h2>La newsletter éco, chaque matin</h2>
    <p>L'essentiel de l'économie ivoirienne et africaine dans votre boîte mail.</p>
  </div>
  <form action="<?= url('/newsletter') ?>" method="post">
    <?= csrf_field() ?>
    <input type="text" name="website" tabindex="-1" autocomplete="off" class="sr" aria-hidden="true">
    <label class="sr" for="nl-email">Adresse e-mail</label>
    <input id="nl-email" type="email" name="email" required placeholder="Votre adresse e-mail" autocomplete="email">
    <button class="btn" type="submit">Je m'abonne</button>
  </form>
</section>
</div>
</main>

<footer class="footer">
  <div class="wrap cols">
    <div>
      <div class="fname"><?= brand_html($siteName) ?></div>
      <p style="line-height:1.6">Média numérique d'information économique, financière et entrepreneuriale en Côte d'Ivoire et en Afrique.</p>
      <?php if ($social): ?><p><?php foreach ($social as $label => $href): ?><a href="<?= e($href) ?>" rel="noopener" target="_blank" style="display:inline;margin-right:12px"><?= $label ?></a><?php endforeach; ?></p><?php endif; ?>
    </div>
    <div>
      <b>Rubriques</b>
      <?php foreach (array_slice($menu, 0, 6) as $c): ?><a href="<?= url('/rubrique/' . $c['slug']) ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
    </div>
    <div>
      <b>Thématiques</b>
      <?php foreach (array_slice(array_values(array_filter($allCats, fn($c) => !$c['in_menu'])), 0, 7) as $c): ?><a href="<?= url('/rubrique/' . $c['slug']) ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
    </div>
    <div>
      <b>Le média</b>
      <a href="<?= url('/a-propos') ?>">À propos</a>
      <a href="<?= url('/agenda') ?>">Agenda économique</a>
      <a href="<?= url('/publicite') ?>">Annoncer chez nous</a>
      <a href="<?= url('/contact') ?>">Contact</a>
      <a href="<?= url('/mentions-legales') ?>">Mentions légales</a>
      <a href="<?= url('/rss.xml') ?>">Flux RSS</a>
    </div>
  </div>
  <div class="wrap bottom">
    <span>© <?= date('Y') ?> <?= e($siteName) ?> · Abidjan, Côte d'Ivoire</span>
    <a href="<?= url('/admin') ?>" style="display:inline">Espace rédaction</a>
  </div>
</footer>
</body>
</html>
