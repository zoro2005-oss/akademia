<?php
$pageTitle = 'Centres de formation | Akademia';
$active = '';
$topbarTitle = 'Administration générale';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Administration générale';
require __DIR__ . '/../includes/layout-top.php';

exiger_super_admin();
$pdo = db();
$statuts = ['actif', 'suspendu', 'essai'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $idCentre = post_entier('centre_id');
    $nouveauStatut = in_array($_POST['statut'] ?? '', $statuts, true) ? $_POST['statut'] : '';
    if ($nouveauStatut !== '') {
        $miseAJour = $pdo->prepare('UPDATE centres SET statut = :statut WHERE id = :id');
        $miseAJour->execute(['statut' => $nouveauStatut, 'id' => $idCentre]);
        flash('success', 'Le statut du centre a été mis à jour.');
    }
    rediriger('administration/admin-centres.php');
}

$recherche = trim((string) ($_GET['q'] ?? ''));
$statutFiltre = in_array($_GET['statut'] ?? '', $statuts, true) ? $_GET['statut'] : '';

$sql = "SELECT c.*,
        (SELECT COUNT(*) FROM apprenants a WHERE a.centre_id = c.id) AS nb_apprenants,
        (SELECT f.nom FROM abonnements ab JOIN formules_abonnement f ON f.id = ab.formule_id
            WHERE ab.centre_id = c.id ORDER BY ab.id DESC LIMIT 1) AS formule
    FROM centres c WHERE 1 = 1";
$parametres = [];
if ($recherche !== '') {
    $sql .= ' AND (c.nom LIKE :r1 OR c.email LIKE :r2 OR c.ville LIKE :r3)';
    $motif = '%' . $recherche . '%';
    $parametres += ['r1' => $motif, 'r2' => $motif, 'r3' => $motif];
}
if ($statutFiltre !== '') {
    $sql .= ' AND c.statut = :statut';
    $parametres['statut'] = $statutFiltre;
}
$sql .= ' ORDER BY c.nom';
$requete = $pdo->prepare($sql);
$requete->execute($parametres);
$centres = $requete->fetchAll();
?>
<div class="page-head"><div><p class="eyebrow">Administration générale</p><h2>Centres de formation</h2><p class="muted">Consultez et gérez les centres inscrits sur la plateforme.</p></div></div>
<section class="card"><div class="card-head"><h3>Recherche et filtres</h3></div>
  <form method="get" action="<?= e(url('administration/admin-centres.php')) ?>" class="filter-row">
    <div class="field grow"><label for="q">Recherche</label><div class="input-icon"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input id="q" name="q" type="search" value="<?= e($recherche) ?>" placeholder="Nom, e-mail, ville…"></div></div>
    <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><option value="">Tous</option><?php foreach ($statuts as $option): ?><option value="<?= e($option) ?>" <?= $statutFiltre === $option ? 'selected' : '' ?>><?= e(libelle_statut($option)) ?></option><?php endforeach; ?></select></div>
    <button class="button" type="submit">Filtrer</button>
  </form>
</section>
<section class="card"><div class="card-head"><h3>Liste des centres</h3> <?= count($centres) ?> centre<?= count($centres) > 1 ? 's' : '' ?></div><div class="table-wrap"><table><thead><tr><th>Centre</th><th>Contact</th><th>Ville</th><th>Apprenants</th><th>Formule</th><th>Statut</th><th></th></tr></thead><tbody>
<?php if ($centres === []): ?>
  <tr><td colspan="7"><div class="empty-state">Aucun centre trouvé.</div></td></tr>
<?php else: ?>
  <?php foreach ($centres as $centreLigne): ?>
  <tr>
    <td><span class="cell-icon"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-3"/><path d="M9 9h.01M9 12h.01M9 15h.01M9 18h.01"/></svg></span><span class="cell-main"><?= e($centreLigne['nom']) ?></span></td>
    <td><?= e($centreLigne['email']) ?><br><span class="muted"><?= e($centreLigne['telephone'] ?: '—') ?></span></td>
    <td><?= e($centreLigne['ville'] ?: '—') ?></td>
    <td><?= (int) $centreLigne['nb_apprenants'] ?></td>
    <td><?= e($centreLigne['formule'] ?: 'Essai') ?></td>
    <td><span class="badge statut-<?= e($centreLigne['statut']) ?>"><?= e(libelle_statut($centreLigne['statut'])) ?></span></td>
    <td><form method="post" action="<?= e(url('administration/admin-centres.php')) ?>" class="actions-inline"><?= csrf_field() ?><input type="hidden" name="centre_id" value="<?= (int) $centreLigne['id'] ?>"><select name="statut"><?php foreach ($statuts as $option): ?><option value="<?= e($option) ?>" <?= $centreLigne['statut'] === $option ? 'selected' : '' ?>><?= e(libelle_statut($option)) ?></option><?php endforeach; ?></select><button class="button" type="submit">Appliquer</button></form></td>
  </tr>
  <?php endforeach; ?>
<?php endif; ?>
</tbody></table></div></section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
