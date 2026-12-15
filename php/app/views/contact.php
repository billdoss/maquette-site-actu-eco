<?php require __DIR__ . '/partials/head.php'; $f = $form ?? []; $mail = setting('contact_email'); ?>
<h1 class="page-title">Contact</h1>
<p class="page-intro">Une information, un communiqué, une demande publicitaire ? Écrivez à la rédaction<?php if ($mail): ?> ou à <a href="mailto:<?= e($mail) ?>"><?= e($mail) ?></a><?php endif; ?>.</p>
<div class="box" style="max-width:720px">
<?php if ($sent): ?>
  <h2>Merci !</h2><p>Votre message a bien été envoyé. La rédaction vous répondra rapidement.</p>
<?php else: ?>
  <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
  <form class="form" method="post" action="<?= url('/contact') ?>">
    <?= csrf_field() ?>
    <input type="text" name="website" tabindex="-1" autocomplete="off" class="sr" aria-hidden="true">
    <label>Nom<input name="name" required maxlength="120" value="<?= e($f['name'] ?? '') ?>" autocomplete="name"></label>
    <label>E-mail<input type="email" name="email" required value="<?= e($f['email'] ?? '') ?>" autocomplete="email"></label>
    <label>Objet<input name="subject" maxlength="200" value="<?= e($f['subject'] ?? '') ?>"></label>
    <label>Message<textarea name="body" required><?= e($f['body'] ?? '') ?></textarea></label>
    <div><button class="btn" type="submit">Envoyer</button></div>
  </form>
<?php endif; ?>
</div>
<?php require __DIR__ . '/partials/foot.php'; ?>
