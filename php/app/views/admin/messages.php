<?php require __DIR__ . '/_top.php'; ?>
<div class="top"><h1>Messages reçus</h1></div>
<?php foreach ($messages as $m): ?>
<div class="panel">
  <div class="top" style="margin-bottom:8px">
    <div><b><?= e($m['name']) ?></b> · <a href="mailto:<?= e($m['email']) ?>?subject=<?= rawurlencode('Re: ' . ($m['subject'] ?: 'Votre message')) ?>"><?= e($m['email']) ?></a><br><span class="hint"><?= e(short_date($m['created_at'])) ?> à <?= e(time_hm($m['created_at'])) ?></span></div>
    <form method="post" action="<?= url('/admin/messages/' . $m['id'] . '/supprimer') ?>"><?= csrf_field() ?><button class="btn danger sm" data-confirm="Supprimer ce message ?">Supprimer</button></form>
  </div>
  <?php if ($m['subject']): ?><p style="margin:0 0 6px"><b><?= e($m['subject']) ?></b></p><?php endif; ?>
  <p style="margin:0;white-space:pre-wrap"><?= e($m['body']) ?></p>
</div>
<?php endforeach; ?>
<?php if (!$messages): ?><div class="panel">Aucun message.</div><?php endif; ?>
<?php require __DIR__ . '/_bottom.php'; ?>
