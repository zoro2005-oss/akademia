<?php
$pageTitle = 'Formations | Akademia';
$active = 'formations';
$topbarTitle = 'Formations';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$recherche = trim((string) ($_GET['q'] ?? ''));
$statutFiltre = in_array($_GET['statut'] ?? '', ['active', 'inactive'], true) ? $_GET['statut'] : '';

$sql = "SELECT fo.*, fi.nom AS filiere
    FROM formations fo
    LEFT JOIN filieres fi ON fi.id = fo.filiere_id
    WHERE fo.centre_id = :centre";
$parametres = ['centre' => $centreId];
if ($recherche !== '') {
    $sql .= ' AND fo.nom LIKE :recherche';
    $parametres['recherche'] = '%' . $recherche . '%';
}
if ($statutFiltre !== '') {
    $sql .= ' AND fo.statut = :statut';
    $parametres['statut'] = $statutFiltre;
}
$sql .= ' ORDER BY fo.nom';
$requete = db()->prepare($sql);
$requete->execute($parametres);
$formations = $requete->fetchAll();
?>
<div class="page-head"><div><p class="eyebrow">Formations</p><h2>Formations</h2><p class="muted">Consultez et gérez les formations du centre.</p></div><a class="button primary" href="<?= e(url('pedagogie/formations-create.php')) ?>"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg><span>Nouveau</span></a></div>
<section class="card"><div class="card-head"><h3>Recherche et filtres</h3></div>
  <form method="get" action="<?= e(url('pedagogie/formations.php')) ?>" class="filter-row">
    <div class="field grow"><label for="q">Recherche</label><div class="input-icon"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input id="q" name="q" type="search" value="<?= e($recherche) ?>" placeholder="Rechercher dans formations…"></div></div>
    <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><option value="">Tous les statuts</option><option value="active" <?= $statutFiltre === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $statutFiltre === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
    <button class="button" type="submit">Filtrer</button>
  </form>
</section>
<section class="card"><div class="card-head"><h3>Liste des formations</h3> <?= count($formations) ?> élément<?= count($formations) > 1 ? 's' : '' ?></div><div class="table-wrap"><table><thead><tr><th>Formation</th><th>Filière</th><th>Durée</th><th>Frais</th><th>Statut</th><th></th></tr></thead><tbody>
<?php if ($formations === []): ?>
  <tr><td colspan="6"><div class="empty-state">Aucune formation trouvée. <a href="<?= e(url('pedagogie/formations-create.php')) ?>">Créer une formation</a>.</div></td></tr>
<?php else: ?>
  <?php foreach ($formations as $formation): ?>
  <tr>
    <td><span class="cell-icon"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v4c0 0 2.5 2 6 2s6-2 6-2v-4"/></svg></span><span class="cell-main"><?= e($formation['nom']) ?></span></td>
    <td><?= e($formation['filiere'] ?: '—') ?></td>
    <td><?= (int) $formation['duree_mois'] ?> mois</td>
    <td><?= e(montant((int) $formation['frais'])) ?></td>
    <td><span class="badge statut-<?= e($formation['statut']) ?>"><?= e(libelle_statut($formation['statut'])) ?></span></td>
    <td><a class="button" href="<?= e(url('pedagogie/formations-edit.php?nom=' . rawurlencode($formation['nom']))) ?>"<?= modal_data_attributes((int) $formation['id'], (string) $formation['nom']) ?>>Modifier</a></td>
  </tr>
  <?php endforeach; ?>
<?php endif; ?>
</tbody></table></div></section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
