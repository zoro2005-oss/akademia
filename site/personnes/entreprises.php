<?php
$pageTitle = 'Entreprises | Akademia';
$active = 'entreprises';
$topbarTitle = 'Entreprises';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$recherche = trim((string) ($_GET['q'] ?? ''));
$statutFiltre = in_array($_GET['statut'] ?? '', ['actif', 'inactif'], true) ? $_GET['statut'] : '';

$sql = 'SELECT e.*, (SELECT COUNT(*) FROM stages st WHERE st.entreprise_id = e.id) AS nb_stages
    FROM entreprises e WHERE e.centre_id = :centre';
$parametres = ['centre' => $centreId];
if ($recherche !== '') {
    $sql .= ' AND (e.nom LIKE :r1 OR e.secteur LIKE :r2 OR e.ville LIKE :r3 OR e.contact_nom LIKE :r4)';
    $motif = '%' . $recherche . '%';
    $parametres += ['r1' => $motif, 'r2' => $motif, 'r3' => $motif, 'r4' => $motif];
}
if ($statutFiltre !== '') {
    $sql .= ' AND e.statut = :statut';
    $parametres['statut'] = $statutFiltre;
}
$sql .= ' ORDER BY e.nom';
$requete = db()->prepare($sql);
$requete->execute($parametres);
$entreprises = $requete->fetchAll();
?>
<div class="page-head"><div><p class="eyebrow">Entreprises</p><h2>Entreprises</h2><p class="muted">Consultez et gérez les entreprises du centre.</p></div><a class="button primary" href="<?= e(url('personnes/entreprises-create.php')) ?>"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg><span>Nouveau</span></a></div>
<section class="card"><div class="card-head"><h3>Recherche et filtres</h3></div>
  <form method="get" action="<?= e(url('personnes/entreprises.php')) ?>" class="filter-row">
    <div class="field grow"><label for="q">Recherche</label><div class="input-icon"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input id="q" name="q" type="search" value="<?= e($recherche) ?>" placeholder="Rechercher dans entreprises…"></div></div>
    <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><option value="">Tous les statuts</option><option value="actif" <?= $statutFiltre === 'actif' ? 'selected' : '' ?>>Actif</option><option value="inactif" <?= $statutFiltre === 'inactif' ? 'selected' : '' ?>>Inactif</option></select></div>
    <button class="button" type="submit">Filtrer</button>
  </form>
</section>
<section class="card"><div class="card-head"><h3>Liste des entreprises</h3> <?= count($entreprises) ?> élément<?= count($entreprises) > 1 ? 's' : '' ?></div><div class="table-wrap"><table><thead><tr><th>Entreprise</th><th>Secteur</th><th>Ville</th><th>Contact</th><th>Stages</th><th>Statut</th><th></th></tr></thead><tbody>
<?php if ($entreprises === []): ?>
  <tr><td colspan="7"><div class="empty-state">Aucune entreprise. <a href="<?= e(url('personnes/entreprises-create.php')) ?>">Créer une entreprise</a>.</div></td></tr>
<?php else: ?>
  <?php foreach ($entreprises as $entreprise): ?>
  <tr>
    <td><span class="cell-icon"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-3"/><path d="M9 9h.01M9 12h.01M9 15h.01M9 18h.01"/></svg></span><span class="cell-main"><?= e($entreprise['nom']) ?></span></td>
    <td><?= e($entreprise['secteur'] ?: '—') ?></td>
    <td><?= e($entreprise['ville'] ?: '—') ?></td>
    <td><?= e($entreprise['contact_nom'] ?: '—') ?><?= $entreprise['contact_telephone'] ? ' · ' . e($entreprise['contact_telephone']) : '' ?></td>
    <td><?= (int) $entreprise['nb_stages'] ?> stage<?= (int) $entreprise['nb_stages'] > 1 ? 's' : '' ?></td>
    <td><span class="badge statut-<?= e($entreprise['statut']) ?>"><?= e(libelle_statut($entreprise['statut'])) ?></span></td>
    <td><a class="button" href="<?= e(url('personnes/entreprises-edit.php?nom=' . rawurlencode($entreprise['nom']))) ?>"<?= modal_data_attributes((int) $entreprise['id'], (string) $entreprise['nom']) ?>>Modifier</a></td>
  </tr>
  <?php endforeach; ?>
<?php endif; ?>
</tbody></table></div></section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
