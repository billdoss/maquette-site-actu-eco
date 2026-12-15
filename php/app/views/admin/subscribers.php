<?php require __DIR__ . '/_top.php'; ?>
<div class="top"><h1>Newsletter <span class="hint">(<?= count($subscribers) ?> abonnés)</span></h1><a class="btn" href="<?= url('/admin/newsletter.csv') ?>">Exporter en CSV</a></div>
<p class="hint" style="margin-top:-10px">Importez le fichier CSV dans votre outil d'envoi (Brevo, Mailchimp…) pour envoyer la newsletter.</p>
<div class="panel tbl">
  <table>
    <thead><tr><th>E-mail</th><th>Inscription</th><th></th></tr></thead>
    <?php foreach ($subscribers as $s): ?>
    <tr><td><?= e($s['email']) ?></td><td><?= e(short_date($s['created_at'])) ?></td>
      <td><form method="post" action="<?= url('/admin/newsletter/' . $s['id'] . '/supprimer') ?>"><?= csrf_field() ?><button class="btn danger sm" data-confirm="Désinscrire <?= e($s['email']) ?> ?">Retirer</button></form></td></tr>
    <?php endforeach; ?>
    <?php if (!$subscribers): ?><tr><td colspan="3">Aucun abonné pour l'instant.</td></tr><?php endif; ?>
  </table>
</div>
<?php require __DIR__ . '/_bottom.php'; ?>
