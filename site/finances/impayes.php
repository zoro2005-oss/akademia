<?php
$pageTitle = 'Impayés | Akademia';
$active = 'impayes';
$topbarTitle = 'Rapports';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$recherche = trim((string) ($_GET['q'] ?? ''));

$sql = "SELECT i.id, i.montant_total, i.date_inscription, a.nom, a.prenom, f.nom AS formation,
        COALESCE((SELECT SUM(p.montant) FROM paiements p WHERE p.inscription_id = i.id AND p.statut = 'valide'), 0) AS paye,
        (SELECT MAX(p2.date_paiement) FROM paiements p2 WHERE p2.inscription_id = i.id AND p2.statut = 'valide') AS dernier
    FROM inscriptions i
    JOIN apprenants a ON a.id = i.apprenant_id
    JOIN formations f ON f.id = i.formation_id
    WHERE i.centre_id = :centre AND i.statut <> 'annulee'";
$parametres = ['centre' => $centreId];
if ($recherche !== '') {
    $sql .= ' AND (a.nom LIKE :r1 OR a.prenom LIKE :r2 OR f.nom LIKE :r3)';
    $motif = '%' . $recherche . '%';
    $parametres += ['r1' => $motif, 'r2' => $motif, 'r3' => $motif];
}
$sql .= ' HAVING (i.montant_total - paye) > 0 ORDER BY (i.montant_total - paye) DESC';
$requete = db()->prepare($sql);
$requete->execute($parametres);
$impayes = $requete->fetchAll();

$totalDu = 0;
foreach ($impayes as $ligne) {
    $totalDu += max(0, (int) $ligne['montant_total'] - (int) $ligne['paye']);
}
?>
<div class="page-head"><div><p class="eyebrow">Finances</p><h2>Impayés</h2><p class="muted">Repérez les inscriptions avec un solde restant à régler.</p></div></div>
<div class="stats">
  <div class="stat"><span>Dossiers en attente</span><strong><?= count($impayes) ?></strong></div>
  <div class="stat"><span>Solde total</span><strong><?= e(montant($totalDu)) ?></strong></div>
  <div class="stat"><span>Période</span><strong><?= e(date('m/Y')) ?></strong></div>
</div>
<section class="card">
  <div class="card-head"><h3>Soldes à régler</h3></div>
  <form method="get" action="<?= e(url('finances/impayes.php')) ?>" class="filter-row">
    <div class="field grow"><label for="q">Recherche</label><input id="q" name="q" type="search" value="<?= e($recherche) ?>" placeholder="Apprenant ou formation…"></div>
    <button class="button" type="submit">Filtrer</button>
  </form>
  <div class="table-wrap"><table><thead><tr><th>Apprenant</th><th>Formation</th><th>Montant dû</th><th>Dernier règlement</th><th>État</th><th></th></tr></thead><tbody>
  <?php if ($impayes === []): ?>
    <tr><td colspan="6"><div class="empty-state">Aucun impayé : tous les dossiers sont soldés.</div></td></tr>
  <?php else: ?>
    <?php foreach ($impayes as $ligne): ?>
    <?php $du = max(0, (int) $ligne['montant_total'] - (int) $ligne['paye']); ?>
    <tr>
      <td><a href="<?= e(url('personnes/inscription-fiche.php?nom=' . rawurlencode($ligne['prenom'] . ' ' . $ligne['nom']))) ?>"<?= modal_data_attributes((int) $ligne['id'], (string) ($ligne['prenom'] . ' ' . $ligne['nom'])) ?>><?= e($ligne['prenom'] . ' ' . $ligne['nom']) ?></a></td>
      <td><?= e($ligne['formation']) ?></td>
      <td><?= e(montant($du)) ?></td>
      <td><?= $ligne['dernier'] ? e(date_fr($ligne['dernier'])) : '<span class="muted">Aucun</span>' ?></td>
      <td><span class="badge statut-en_attente"><?= (int) $ligne['paye'] > 0 ? 'Partiel' : 'À régler' ?></span></td>
      <td><a class="button" href="<?= e(url('finances/paiements.php?nom=' . rawurlencode($ligne['prenom'] . ' ' . $ligne['nom']))) ?>"<?= modal_data_attributes((int) $ligne['id'], (string) ($ligne['prenom'] . ' ' . $ligne['nom']), 'inscription_id') ?>>Encaisser</a></td>
    </tr>
    <?php endforeach; ?>
  <?php endif; ?>
  </tbody></table></div>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
