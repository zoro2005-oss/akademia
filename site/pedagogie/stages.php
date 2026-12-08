<?php
$pageTitle = 'Stages | Akademia';
$active = 'stages';
$topbarTitle = 'Stages';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$recherche = trim((string) ($_GET['q'] ?? ''));
$statutsValides = ['en_cours', 'termine', 'annule'];
$statutFiltre = in_array($_GET['statut'] ?? '', $statutsValides, true) ? $_GET['statut'] : '';

$sql = 'SELECT st.*, a.nom, a.prenom, a.matricule, e.nom AS entreprise
    FROM stages st
    JOIN apprenants a ON a.id = st.apprenant_id
    LEFT JOIN entreprises e ON e.id = st.entreprise_id
    WHERE st.centre_id = :centre';
$parametres = ['centre' => $centreId];
if ($recherche !== '') {
    $sql .= ' AND (a.nom LIKE :r1 OR a.prenom LIKE :r2 OR e.nom LIKE :r3 OR st.responsable LIKE :r4)';
    $motif = '%' . $recherche . '%';
    $parametres += ['r1' => $motif, 'r2' => $motif, 'r3' => $motif, 'r4' => $motif];
}
if ($statutFiltre !== '') {
    $sql .= ' AND st.statut = :statut';
    $parametres['statut'] = $statutFiltre;
}
$sql .= ' ORDER BY st.date_debut DESC, st.id DESC';
$requete = db()->prepare($sql);
$requete->execute($parametres);
$stages = $requete->fetchAll();
?>
<div class="page-head"><div><p class="eyebrow">Stages</p><h2>Stages</h2><p class="muted">Consultez et gérez les stages du centre.</p></div><a class="button primary" href="<?= e(url('pedagogie/stages-create.php')) ?>"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg><span>Nouveau</span></a></div>
<section class="card"><div class="card-head"><h3>Recherche et filtres</h3></div>
  <form method="get" action="<?= e(url('pedagogie/stages.php')) ?>" class="filter-row">
    <div class="field grow"><label for="q">Recherche</label><div class="input-icon"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input id="q" name="q" type="search" value="<?= e($recherche) ?>" placeholder="Rechercher dans stages…"></div></div>
    <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><option value="">Tous les statuts</option><?php foreach ($statutsValides as $statut): ?><option value="<?= e($statut) ?>" <?= $statutFiltre === $statut ? 'selected' : '' ?>><?= e(libelle_statut($statut)) ?></option><?php endforeach; ?></select></div>
    <button class="button" type="submit">Filtrer</button>
  </form>
</section>
<section class="card"><div class="card-head"><h3>Liste des stages</h3> <?= count($stages) ?> élément<?= count($stages) > 1 ? 's' : '' ?></div><div class="table-wrap"><table><thead><tr><th>Apprenant</th><th>Entreprise</th><th>Période</th><th>Responsable</th><th>Statut</th><th></th></tr></thead><tbody>
<?php if ($stages === []): ?>
  <tr><td colspan="6"><div class="empty-state">Aucun stage trouvé. <a href="<?= e(url('pedagogie/stages-create.php')) ?>">Créer un stage</a>.</div></td></tr>
<?php else: ?>
  <?php foreach ($stages as $stage): ?>
  <tr>
    <td><span class="cell-icon"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="13" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2M2 12h20"/></svg></span><span class="cell-main"><?= e($stage['prenom'] . ' ' . $stage['nom']) ?></span></td>
    <td><?= e($stage['entreprise'] ?: '—') ?></td>
    <td><?= e(date_fr($stage['date_debut'])) ?> – <?= e(date_fr($stage['date_fin'])) ?></td>
    <td><?= e($stage['responsable'] ?: '—') ?></td>
    <td><span class="badge statut-<?= e($stage['statut']) ?>"><?= e(libelle_statut($stage['statut'])) ?></span></td>
    <td><a class="button" href="<?= e(url('pedagogie/stages-edit.php?nom=' . rawurlencode($stage['prenom'] . ' ' . $stage['nom']))) ?>"<?= modal_data_attributes((int) $stage['id'], (string) ($stage['prenom'] . ' ' . $stage['nom'])) ?>>Modifier</a></td>
  </tr>
  <?php endforeach; ?>
<?php endif; ?>
</tbody></table></div></section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
