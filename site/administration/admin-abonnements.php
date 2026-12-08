<?php
$pageTitle = 'Abonnements | Akademia';
$active = '';
$topbarTitle = 'Administration générale';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Administration générale';
require __DIR__ . '/../includes/layout-top.php';

exiger_super_admin();
$pdo = db();
$statuts = ['actif', 'expire', 'suspendu'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $idAbonnement = post_entier('abonnement_id');
    $nouveauStatut = in_array($_POST['statut'] ?? '', $statuts, true) ? $_POST['statut'] : '';
    if ($nouveauStatut !== '') {
        $miseAJour = $pdo->prepare('UPDATE abonnements SET statut = :statut WHERE id = :id');
        $miseAJour->execute(['statut' => $nouveauStatut, 'id' => $idAbonnement]);
        flash('success', 'Le statut de l’abonnement a été mis à jour.');
    }
    rediriger('administration/admin-abonnements.php');
}

$recherche = trim((string) ($_GET['q'] ?? ''));
$statutFiltre = in_array($_GET['statut'] ?? '', $statuts, true) ? $_GET['statut'] : '';

$sql = "SELECT a.*, c.nom AS centre, f.nom AS formule
    FROM abonnements a
    JOIN centres c ON c.id = a.centre_id
    JOIN formules_abonnement f ON f.id = a.formule_id
    WHERE 1 = 1";
$parametres = [];
if ($recherche !== '') {
    $sql .= ' AND (c.nom LIKE :r1 OR f.nom LIKE :r2)';
    $motif = '%' . $recherche . '%';
    $parametres += ['r1' => $motif, 'r2' => $motif];
}
if ($statutFiltre !== '') {
    $sql .= ' AND a.statut = :statut';
    $parametres['statut'] = $statutFiltre;
}
$sql .= ' ORDER BY a.date_debut DESC, a.id DESC';
$requete = $pdo->prepare($sql);
$requete->execute($parametres);
$abonnements = $requete->fetchAll();
?>
<div class="page-head"><div><p class="eyebrow">Administration générale</p><h2>Abonnements</h2><p class="muted">Suivez les abonnements des centres de formation.</p></div></div>
<section class="card">
  <div class="card-head"><h3>Recherche et filtres</h3></div>
  <form method="get" action="<?= e(url('administration/admin-abonnements.php')) ?>" class="filter-row">
    <div class="field grow"><label for="q">Recherche</label><div class="input-icon"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input id="q" name="q" type="search" value="<?= e($recherche) ?>" placeholder="Centre ou formule…"></div></div>
    <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><option value="">Tous</option><?php foreach ($statuts as $option): ?><option value="<?= e($option) ?>" <?= $statutFiltre === $option ? 'selected' : '' ?>><?= e(libelle_statut($option)) ?></option><?php endforeach; ?></select></div>
    <button class="button" type="submit">Filtrer</button>
  </form>
</section>
<section class="card"><div class="card-head"><h3>Liste des abonnements</h3> <?= count($abonnements) ?> abonnement<?= count($abonnements) > 1 ? 's' : '' ?></div><div class="table-wrap"><table><thead><tr><th>Centre</th><th>Formule</th><th>Cycle</th><th>Montant</th><th>Période</th><th>Statut</th><th></th></tr></thead><tbody>
<?php if ($abonnements === []): ?>
  <tr><td colspan="7"><div class="empty-state">Aucun abonnement trouvé.</div></td></tr>
<?php else: ?>
  <?php foreach ($abonnements as $abonnement): ?>
  <tr>
    <td><span class="cell-icon"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2.5"/><path d="M2 10h20"/></svg></span><span class="cell-main"><?= e($abonnement['centre']) ?></span></td>
    <td><?= e($abonnement['formule']) ?></td>
    <td><?= e(ucfirst($abonnement['cycle'])) ?></td>
    <td><?= e(montant((int) $abonnement['montant'])) ?></td>
    <td><?= e(date_fr($abonnement['date_debut'])) ?><?= $abonnement['date_fin'] ? ' → ' . e(date_fr($abonnement['date_fin'])) : '' ?></td>
    <td><span class="badge statut-<?= e($abonnement['statut']) ?>"><?= e(libelle_statut($abonnement['statut'])) ?></span></td>
    <td><form method="post" action="<?= e(url('administration/admin-abonnements.php')) ?>" class="actions-inline"><?= csrf_field() ?><input type="hidden" name="abonnement_id" value="<?= (int) $abonnement['id'] ?>"><select name="statut"><?php foreach ($statuts as $option): ?><option value="<?= e($option) ?>" <?= $abonnement['statut'] === $option ? 'selected' : '' ?>><?= e(libelle_statut($option)) ?></option><?php endforeach; ?></select><button class="button" type="submit">Appliquer</button></form></td>
  </tr>
  <?php endforeach; ?>
<?php endif; ?>
</tbody></table></div></section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
