<?php
$pageTitle = 'Formateurs | Akademia';
$active = 'formateurs';
$topbarTitle = 'Formateurs';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$recherche = trim((string) ($_GET['q'] ?? ''));
$statutsValides = ['actif', 'inactif', 'en_attente'];
$statutFiltre = in_array($_GET['statut'] ?? '', $statutsValides, true) ? $_GET['statut'] : '';

$sql = "SELECT u.*, (SELECT COUNT(*) FROM sessions s JOIN formations f ON f.id = s.formation_id
        WHERE s.formateur_id = u.id AND f.centre_id = :centre2) AS nb_sessions
    FROM utilisateurs u
    WHERE u.centre_id = :centre AND u.role = 'formateur'";
$parametres = ['centre' => $centreId, 'centre2' => $centreId];
if ($recherche !== '') {
    $sql .= ' AND (u.nom LIKE :r1 OR u.prenom LIKE :r2 OR u.email LIKE :r3 OR u.specialite LIKE :r4)';
    $motif = '%' . $recherche . '%';
    $parametres += ['r1' => $motif, 'r2' => $motif, 'r3' => $motif, 'r4' => $motif];
}
if ($statutFiltre !== '') {
    $sql .= ' AND u.statut = :statut';
    $parametres['statut'] = $statutFiltre;
}
$sql .= ' ORDER BY u.nom, u.prenom';
$requete = db()->prepare($sql);
$requete->execute($parametres);
$formateurs = $requete->fetchAll();
?>
<div class="page-head"><div><p class="eyebrow">Formateurs</p><h2>Formateurs</h2><p class="muted">Consultez et gérez les formateurs du centre.</p></div><a class="button primary" href="<?= e(url('personnes/formateurs-create.php')) ?>"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg><span>Nouveau</span></a></div>
<section class="card"><div class="card-head"><h3>Recherche et filtres</h3></div>
  <form method="get" action="<?= e(url('personnes/formateurs.php')) ?>" class="filter-row">
    <div class="field grow"><label for="q">Recherche</label><div class="input-icon"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input id="q" name="q" type="search" value="<?= e($recherche) ?>" placeholder="Rechercher dans formateurs…"></div></div>
    <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><option value="">Tous les statuts</option><?php foreach ($statutsValides as $statut): ?><option value="<?= e($statut) ?>" <?= $statutFiltre === $statut ? 'selected' : '' ?>><?= e(libelle_statut($statut)) ?></option><?php endforeach; ?></select></div>
    <button class="button" type="submit">Filtrer</button>
  </form>
</section>
<section class="card"><div class="card-head"><h3>Liste des formateurs</h3> <?= count($formateurs) ?> élément<?= count($formateurs) > 1 ? 's' : '' ?></div><div class="table-wrap"><table><thead><tr><th>Formateur</th><th>Spécialité</th><th>Contact</th><th>Sessions</th><th>Statut</th><th></th></tr></thead><tbody>
<?php if ($formateurs === []): ?>
  <tr><td colspan="6"><div class="empty-state">Aucun formateur. <a href="<?= e(url('personnes/formateurs-create.php')) ?>">Créer un formateur</a>.</div></td></tr>
<?php else: ?>
  <?php foreach ($formateurs as $formateur): ?>
  <tr>
    <td><span class="cell-icon"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="8" r="4"/></svg></span><span class="cell-main"><?= e($formateur['prenom'] . ' ' . $formateur['nom']) ?></span></td>
    <td><?= e($formateur['specialite'] ?: '—') ?></td>
    <td><?= e($formateur['telephone'] ?: '—') ?><br><span class="muted"><?= e($formateur['email']) ?></span></td>
    <td><?= (int) $formateur['nb_sessions'] ?></td>
    <td><span class="badge statut-<?= e($formateur['statut']) ?>"><?= e(libelle_statut($formateur['statut'])) ?></span></td>
    <td><a class="button" href="<?= e(url('personnes/formateurs-edit.php?nom=' . rawurlencode($formateur['prenom'] . ' ' . $formateur['nom']))) ?>"<?= modal_data_attributes((int) $formateur['id'], (string) ($formateur['prenom'] . ' ' . $formateur['nom'])) ?>>Modifier</a></td>
  </tr>
  <?php endforeach; ?>
<?php endif; ?>
</tbody></table></div></section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
