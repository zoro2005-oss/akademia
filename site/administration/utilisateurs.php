<?php
$pageTitle = 'Utilisateurs | Akademia';
$active = 'utilisateurs';
$topbarTitle = 'Utilisateurs';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$recherche = trim((string) ($_GET['q'] ?? ''));
$statutsValides = ['actif', 'inactif', 'en_attente'];
$statutFiltre = in_array($_GET['statut'] ?? '', $statutsValides, true) ? $_GET['statut'] : '';

$sql = 'SELECT * FROM utilisateurs WHERE centre_id = :centre';
$parametres = ['centre' => $centreId];
if ($recherche !== '') {
    $sql .= ' AND (nom LIKE :r1 OR prenom LIKE :r2 OR email LIKE :r3 OR specialite LIKE :r4)';
    $motif = '%' . $recherche . '%';
    $parametres += ['r1' => $motif, 'r2' => $motif, 'r3' => $motif, 'r4' => $motif];
}
if ($statutFiltre !== '') {
    $sql .= ' AND statut = :statut';
    $parametres['statut'] = $statutFiltre;
}
$sql .= ' ORDER BY nom, prenom';
$requete = db()->prepare($sql);
$requete->execute($parametres);
$utilisateurs = $requete->fetchAll();
?>
<div class="page-head"><div><p class="eyebrow">Utilisateurs</p><h2>Utilisateurs</h2><p class="muted">Consultez et gérez les utilisateurs du centre.</p></div><a class="button primary" href="<?= e(url('administration/utilisateurs-create.php')) ?>"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg><span>Nouveau</span></a></div>
<section class="card"><div class="card-head"><h3>Recherche et filtres</h3></div>
  <form method="get" action="<?= e(url('administration/utilisateurs.php')) ?>" class="filter-row">
    <div class="field grow"><label for="q">Recherche</label><div class="input-icon"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input id="q" name="q" type="search" value="<?= e($recherche) ?>" placeholder="Rechercher dans utilisateurs…"></div></div>
    <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><option value="">Tous les statuts</option><?php foreach ($statutsValides as $statut): ?><option value="<?= e($statut) ?>" <?= $statutFiltre === $statut ? 'selected' : '' ?>><?= e(libelle_statut($statut)) ?></option><?php endforeach; ?></select></div>
    <button class="button" type="submit">Filtrer</button>
  </form>
</section>
<section class="card"><div class="card-head"><h3>Liste des utilisateurs</h3> <?= count($utilisateurs) ?> élément<?= count($utilisateurs) > 1 ? 's' : '' ?></div><div class="table-wrap"><table><thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Téléphone</th><th>Statut</th><th></th></tr></thead><tbody>
<?php if ($utilisateurs === []): ?>
  <tr><td colspan="6"><div class="empty-state">Aucun utilisateur.</div></td></tr>
<?php else: ?>
  <?php foreach ($utilisateurs as $utilisateur): ?>
  <tr>
    <td><span class="cell-icon"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 20 6v5c0 5.5-3.5 8.5-8 10-4.5-1.5-8-4.5-8-10V6l8-3Z"/><path d="m9 12 2 2 4-5"/></svg></span><span class="cell-main"><?= e($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?></span></td>
    <td><?= e($utilisateur['email']) ?></td>
    <td><?= e(ucfirst(str_replace('_', ' ', $utilisateur['role']))) ?><?= $utilisateur['specialite'] ? '<br><span class="muted">' . e($utilisateur['specialite']) . '</span>' : '' ?></td>
    <td><?= e($utilisateur['telephone'] ?: '—') ?></td>
    <td><span class="badge statut-<?= e($utilisateur['statut']) ?>"><?= e(libelle_statut($utilisateur['statut'])) ?></span></td>
    <td><a class="button" href="<?= e(url('administration/utilisateurs-edit.php?nom=' . rawurlencode($utilisateur['prenom'] . ' ' . $utilisateur['nom']))) ?>"<?= modal_data_attributes((int) $utilisateur['id'], (string) ($utilisateur['prenom'] . ' ' . $utilisateur['nom'])) ?>>Modifier</a></td>
  </tr>
  <?php endforeach; ?>
<?php endif; ?>
</tbody></table></div></section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
