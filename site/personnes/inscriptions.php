<?php
$pageTitle = 'Inscriptions | Akademia';
$active = 'inscriptions';
$topbarTitle = 'Inscriptions';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$recherche = trim((string) ($_GET['q'] ?? ''));
$statutsValides = ['en_attente', 'confirmee', 'annulee', 'terminee'];
$statutFiltre = in_array($_GET['statut'] ?? '', $statutsValides, true) ? $_GET['statut'] : '';

$sql = "SELECT i.*, a.nom, a.prenom, a.matricule, f.nom AS formation, s.libelle AS session_libelle,
        COALESCE((SELECT SUM(p.montant) FROM paiements p WHERE p.inscription_id = i.id AND p.statut = 'valide'), 0) AS paye
    FROM inscriptions i
    JOIN apprenants a ON a.id = i.apprenant_id
    JOIN formations f ON f.id = i.formation_id
    LEFT JOIN sessions s ON s.id = i.session_id
    WHERE i.centre_id = :centre";
$parametres = ['centre' => $centreId];
if ($recherche !== '') {
    $sql .= ' AND (a.nom LIKE :r1 OR a.prenom LIKE :r2 OR a.matricule LIKE :r3 OR f.nom LIKE :r4)';
    $motif = '%' . $recherche . '%';
    $parametres += ['r1' => $motif, 'r2' => $motif, 'r3' => $motif, 'r4' => $motif];
}
if ($statutFiltre !== '') {
    $sql .= ' AND i.statut = :statut';
    $parametres['statut'] = $statutFiltre;
}
$sql .= ' ORDER BY i.date_inscription DESC, i.id DESC';
$requete = db()->prepare($sql);
$requete->execute($parametres);
$inscriptions = $requete->fetchAll();
?>
<div class="page-head"><div><p class="eyebrow">Inscriptions</p><h2>Inscriptions</h2><p class="muted">Consultez et gérez les inscriptions du centre.</p></div><a class="button primary" href="<?= e(url('personnes/inscriptions-create.php')) ?>"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg><span>Nouveau</span></a></div>
<section class="card"><div class="card-head"><h3>Recherche et filtres</h3></div>
  <form method="get" action="<?= e(url('personnes/inscriptions.php')) ?>" class="filter-row">
    <div class="field grow"><label for="q">Recherche</label><div class="input-icon"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input id="q" name="q" type="search" value="<?= e($recherche) ?>" placeholder="Rechercher dans inscriptions…"></div></div>
    <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><option value="">Tous les statuts</option><?php foreach ($statutsValides as $statut): ?><option value="<?= e($statut) ?>" <?= $statutFiltre === $statut ? 'selected' : '' ?>><?= e(libelle_statut($statut)) ?></option><?php endforeach; ?></select></div>
    <button class="button" type="submit">Filtrer</button>
  </form>
</section>
<section class="card"><div class="card-head"><h3>Liste des inscriptions</h3> <?= count($inscriptions) ?> élément<?= count($inscriptions) > 1 ? 's' : '' ?></div><div class="table-wrap"><table><thead><tr><th>Date</th><th>Apprenant</th><th>Formation</th><th>Montant</th><th>Payé</th><th>Solde</th><th>Statut</th><th></th></tr></thead><tbody>
<?php if ($inscriptions === []): ?>
  <tr><td colspan="8"><div class="empty-state">Aucune inscription. <a href="<?= e(url('personnes/inscriptions-create.php')) ?>">Créer une inscription</a>.</div></td></tr>
<?php else: ?>
  <?php foreach ($inscriptions as $inscription): ?>
  <?php $solde = max(0, (int) $inscription['montant_total'] - (int) $inscription['paye']); ?>
  <tr>
    <td><span class="cell-icon"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H7a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7z"/><path d="M14 2v5h5M10 15l5.5-5.5a1 1 0 0 1 1.4 1.4L11.5 16.5 9 17l1-2Z"/></svg></span><span class="cell-main"><?= e(date_fr($inscription['date_inscription'])) ?></span></td>
    <td><a href="<?= e(url('personnes/apprenant-fiche.php?nom=' . rawurlencode($inscription['prenom'] . ' ' . $inscription['nom']))) ?>"<?= modal_data_attributes((int) $inscription['apprenant_id'], (string) ($inscription['prenom'] . ' ' . $inscription['nom'])) ?>><?= e($inscription['prenom'] . ' ' . $inscription['nom']) ?></a><br><span class="muted"><?= e($inscription['matricule']) ?></span></td>
    <td><?= e($inscription['formation']) ?><?= $inscription['session_libelle'] ? '<br><span class="muted">' . e($inscription['session_libelle']) . '</span>' : '' ?></td>
    <td><?= e(montant((int) $inscription['montant_total'])) ?></td>
    <td><?= e(montant((int) $inscription['paye'])) ?></td>
    <td><?= e(montant($solde)) ?></td>
    <td><span class="badge statut-<?= e($inscription['statut']) ?>"><?= e(libelle_statut($inscription['statut'])) ?></span></td>
    <td><div class="actions-inline"><a class="button" href="<?= e(url('personnes/inscription-fiche.php?nom=' . rawurlencode($inscription['prenom'] . ' ' . $inscription['nom']))) ?>"<?= modal_data_attributes((int) $inscription['id'], (string) ($inscription['prenom'] . ' ' . $inscription['nom'])) ?>>Fiche</a><a class="button" href="<?= e(url('personnes/inscriptions-edit.php?nom=' . rawurlencode($inscription['prenom'] . ' ' . $inscription['nom']))) ?>"<?= modal_data_attributes((int) $inscription['id'], (string) ($inscription['prenom'] . ' ' . $inscription['nom'])) ?>>Modifier</a></div></td>
  </tr>
  <?php endforeach; ?>
<?php endif; ?>
</tbody></table></div></section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
