<?php
$pageTitle = 'Apprenants | Akademia';
$active = 'apprenants';
$topbarTitle = 'Apprenants';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$recherche = trim((string) ($_GET['q'] ?? ''));
$statutsValides = ['actif', 'inactif', 'en_attente'];
$statutFiltre = in_array($_GET['statut'] ?? '', $statutsValides, true) ? $_GET['statut'] : '';

$sql = "SELECT a.*,
        (SELECT fi.nom FROM inscriptions i2 JOIN formations fi ON fi.id = i2.formation_id
            WHERE i2.apprenant_id = a.id ORDER BY i2.date_inscription DESC LIMIT 1) AS formation
    FROM apprenants a
    WHERE a.centre_id = :centre";
$parametres = ['centre' => $centreId];
if ($recherche !== '') {
    $sql .= ' AND (a.nom LIKE :r1 OR a.prenom LIKE :r2 OR a.matricule LIKE :r3 OR a.email LIKE :r4)';
    $motif = '%' . $recherche . '%';
    $parametres += ['r1' => $motif, 'r2' => $motif, 'r3' => $motif, 'r4' => $motif];
}
if ($statutFiltre !== '') {
    $sql .= ' AND a.statut = :statut';
    $parametres['statut'] = $statutFiltre;
}
$sql .= ' ORDER BY a.nom, a.prenom';
$requete = db()->prepare($sql);
$requete->execute($parametres);
$apprenants = $requete->fetchAll();
?>
<div class="page-head"><div><p class="eyebrow">Apprenants</p><h2>Apprenants</h2><p class="muted">Consultez et gérez les apprenants du centre.</p></div><a class="button primary" href="<?= e(url('personnes/apprenants-create.php')) ?>"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg><span>Nouveau</span></a></div>
<section class="card"><div class="card-head"><h3>Recherche et filtres</h3></div>
  <form method="get" action="<?= e(url('personnes/apprenants.php')) ?>" class="filter-row">
    <div class="field grow"><label for="q">Recherche</label><div class="input-icon"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input id="q" name="q" type="search" value="<?= e($recherche) ?>" placeholder="Rechercher dans apprenants…"></div></div>
    <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><option value="">Tous les statuts</option><?php foreach ($statutsValides as $statut): ?><option value="<?= e($statut) ?>" <?= $statutFiltre === $statut ? 'selected' : '' ?>><?= e(libelle_statut($statut)) ?></option><?php endforeach; ?></select></div>
    <button class="button" type="submit">Filtrer</button>
  </form>
</section>
<section class="card"><div class="card-head"><h3>Liste des apprenants</h3> <?= count($apprenants) ?> élément<?= count($apprenants) > 1 ? 's' : '' ?></div><div class="table-wrap"><table><thead><tr><th>Matricule</th><th>Apprenant</th><th>Contact</th><th>Formation</th><th>Statut</th><th></th></tr></thead><tbody>
<?php if ($apprenants === []): ?>
  <tr><td colspan="6"><div class="empty-state">Aucun apprenant. <a href="<?= e(url('personnes/apprenants-create.php')) ?>">Créer un apprenant</a>.</div></td></tr>
<?php else: ?>
  <?php foreach ($apprenants as $apprenant): ?>
  <tr>
    <td><span class="cell-icon"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1"/><circle cx="9" cy="7" r="3.5"/><path d="M22 21v-1a4 4 0 0 0-3-3.87M16 3.13a3.5 3.5 0 0 1 0 6.75"/></svg></span><a class="cell-main" href="<?= e(url('personnes/apprenant-fiche.php?nom=' . rawurlencode($apprenant['prenom'] . ' ' . $apprenant['nom']))) ?>"<?= modal_data_attributes((int) $apprenant['id'], (string) ($apprenant['prenom'] . ' ' . $apprenant['nom'])) ?>><?= e($apprenant['matricule']) ?></a></td>
    <td><?= e($apprenant['prenom'] . ' ' . $apprenant['nom']) ?></td>
    <td><?= e($apprenant['telephone'] ?: '—') ?><?= $apprenant['email'] ? '<br><span class="muted">' . e($apprenant['email']) . '</span>' : '' ?></td>
    <td><?= e($apprenant['formation'] ?: '—') ?></td>
    <td><span class="badge statut-<?= e($apprenant['statut']) ?>"><?= e(libelle_statut($apprenant['statut'])) ?></span></td>
    <td><div class="actions-inline"><a class="button" href="<?= e(url('personnes/apprenant-fiche.php?nom=' . rawurlencode($apprenant['prenom'] . ' ' . $apprenant['nom']))) ?>"<?= modal_data_attributes((int) $apprenant['id'], (string) ($apprenant['prenom'] . ' ' . $apprenant['nom'])) ?>>Fiche</a><a class="button" href="<?= e(url('personnes/apprenants-edit.php?nom=' . rawurlencode($apprenant['prenom'] . ' ' . $apprenant['nom']))) ?>"<?= modal_data_attributes((int) $apprenant['id'], (string) ($apprenant['prenom'] . ' ' . $apprenant['nom'])) ?>>Modifier</a></div></td>
  </tr>
  <?php endforeach; ?>
<?php endif; ?>
</tbody></table></div></section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
