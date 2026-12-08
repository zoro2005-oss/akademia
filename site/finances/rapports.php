<?php
$pageTitle = 'Rapports financiers | Akademia';
$active = 'rapports';
$topbarTitle = 'Rapports';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$pdo = db();

$requeteFacture = $pdo->prepare("SELECT DATE_FORMAT(date_inscription, '%Y-%m') AS periode, COUNT(*) AS nb, SUM(montant_total) AS facture
    FROM inscriptions WHERE centre_id = :centre AND statut <> 'annulee' GROUP BY periode");
$requeteFacture->execute(['centre' => $centreId]);
$factures = [];
foreach ($requeteFacture->fetchAll() as $ligne) {
    $factures[$ligne['periode']] = ['nb' => (int) $ligne['nb'], 'facture' => (int) $ligne['facture']];
}

$requeteEncaisse = $pdo->prepare("SELECT DATE_FORMAT(date_paiement, '%Y-%m') AS periode, SUM(montant) AS encaisse
    FROM paiements WHERE centre_id = :centre AND statut = 'valide' GROUP BY periode");
$requeteEncaisse->execute(['centre' => $centreId]);
$encaissements = [];
foreach ($requeteEncaisse->fetchAll() as $ligne) {
    $encaissements[$ligne['periode']] = (int) $ligne['encaisse'];
}

$periodes = array_unique(array_merge(array_keys($factures), array_keys($encaissements)));
rsort($periodes);

$totalFacture = array_sum(array_column($factures, 'facture'));
$totalEncaisse = array_sum($encaissements);
$totalReste = max(0, $totalFacture - $totalEncaisse);

$nomsMois = [1 => 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
?>
<div class="page-head"><div><p class="eyebrow">Finances</p><h2>Rapports financiers</h2><p class="muted">Suivez les recettes, frais facturés et montants encore dus.</p></div></div>
<div class="stats">
  <div class="stat"><span>Montant encaissé</span><strong><?= e(montant($totalEncaisse)) ?></strong></div>
  <div class="stat"><span>Montant facturé</span><strong><?= e(montant($totalFacture)) ?></strong></div>
  <div class="stat"><span>Reste à recouvrer</span><strong><?= e(montant($totalReste)) ?></strong></div>
</div>
<section class="card">
  <div class="card-head"><h3>Synthèse des recettes</h3> <?= count($periodes) ?> période<?= count($periodes) > 1 ? 's' : '' ?></div>
  <div class="table-wrap"><table><thead><tr><th>Période</th><th>Inscriptions</th><th>Facturé</th><th>Encaissé</th><th>Reste dû</th></tr></thead><tbody>
  <?php if ($periodes === []): ?>
    <tr><td colspan="5"><div class="empty-state">Aucune donnée financière pour le moment.</div></td></tr>
  <?php else: ?>
    <?php foreach ($periodes as $periode): ?>
    <?php
        [$annee, $mois] = array_map('intval', explode('-', $periode));
        $facture = $factures[$periode]['facture'] ?? 0;
        $nb = $factures[$periode]['nb'] ?? 0;
        $encaisse = $encaissements[$periode] ?? 0;
    ?>
    <tr>
      <td><span class="cell-icon"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m7 16 4-6 4 3 5-8"/></svg></span><span class="cell-main"><?= e(($nomsMois[$mois] ?? $mois) . ' ' . $annee) ?></span></td>
      <td><?= $nb ?></td>
      <td><?= e(montant($facture)) ?></td>
      <td><?= e(montant($encaisse)) ?></td>
      <td><?= e(montant(max(0, $facture - $encaisse))) ?></td>
    </tr>
    <?php endforeach; ?>
  <?php endif; ?>
  </tbody></table></div>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
