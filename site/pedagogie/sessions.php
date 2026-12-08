<?php
$pageTitle = 'Sessions | Akademia';
$active = 'sessions';
$topbarTitle = 'Sessions';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$recherche = trim((string) ($_GET['q'] ?? ''));
$statutsValides = ['planifiee', 'en_cours', 'terminee', 'annulee'];
$statutFiltre = in_array($_GET['statut'] ?? '', $statutsValides, true) ? $_GET['statut'] : '';

$sql = "SELECT s.*, f.nom AS formation, u.prenom AS formateur_prenom, u.nom AS formateur_nom,
        (SELECT COUNT(*) FROM inscriptions i WHERE i.session_id = s.id AND i.statut <> 'annulee') AS effectif
    FROM sessions s
    JOIN formations f ON f.id = s.formation_id
    LEFT JOIN utilisateurs u ON u.id = s.formateur_id
    WHERE f.centre_id = :centre";
$parametres = ['centre' => $centreId];
if ($recherche !== '') {
    $sql .= ' AND (s.libelle LIKE :r1 OR f.nom LIKE :r2)';
    $motif = '%' . $recherche . '%';
    $parametres += ['r1' => $motif, 'r2' => $motif];
}
if ($statutFiltre !== '') {
    $sql .= ' AND s.statut = :statut';
    $parametres['statut'] = $statutFiltre;
}
$sql .= ' ORDER BY s.date_debut DESC, s.id DESC';
$requete = db()->prepare($sql);
$requete->execute($parametres);
$sessions = $requete->fetchAll();
?>
<div class="page-head"><div><p class="eyebrow">Sessions</p><h2>Sessions</h2><p class="muted">Consultez et gérez les sessions du centre.</p></div><a class="button primary" href="<?= e(url('pedagogie/sessions-create.php')) ?>"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg><span>Nouveau</span></a></div>
<section class="card"><div class="card-head"><h3>Recherche et filtres</h3></div>
  <form method="get" action="<?= e(url('pedagogie/sessions.php')) ?>" class="filter-row">
    <div class="field grow"><label for="q">Recherche</label><div class="input-icon"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input id="q" name="q" type="search" value="<?= e($recherche) ?>" placeholder="Rechercher dans sessions…"></div></div>
    <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><option value="">Tous les statuts</option><?php foreach ($statutsValides as $statut): ?><option value="<?= e($statut) ?>" <?= $statutFiltre === $statut ? 'selected' : '' ?>><?= e(libelle_statut($statut)) ?></option><?php endforeach; ?></select></div>
    <button class="button" type="submit">Filtrer</button>
  </form>
</section>
<section class="card"><div class="card-head"><h3>Liste des sessions</h3> <?= count($sessions) ?> élément<?= count($sessions) > 1 ? 's' : '' ?></div><div class="table-wrap"><table><thead><tr><th>Session</th><th>Formation</th><th>Période</th><th>Effectif</th><th>Formateur</th><th>Statut</th><th></th></tr></thead><tbody>
<?php if ($sessions === []): ?>
  <tr><td colspan="7"><div class="empty-state">Aucune session trouvée. <a href="<?= e(url('pedagogie/sessions-create.php')) ?>">Créer une session</a>.</div></td></tr>
<?php else: ?>
  <?php foreach ($sessions as $session): ?>
  <tr>
    <td><span class="cell-icon"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg></span><span class="cell-main"><?= e($session['libelle']) ?></span></td>
    <td><?= e($session['formation']) ?></td>
    <td><?= e(date_fr($session['date_debut'])) ?> – <?= e(date_fr($session['date_fin'])) ?></td>
    <td><?= (int) $session['effectif'] ?> / <?= (int) $session['capacite'] ?></td>
    <td><?= e(trim(($session['formateur_prenom'] ?? '') . ' ' . ($session['formateur_nom'] ?? '')) ?: '—') ?></td>
    <td><span class="badge statut-<?= e($session['statut']) ?>"><?= e(libelle_statut($session['statut'])) ?></span></td>
    <td><a class="button" href="<?= e(url('pedagogie/sessions-edit.php?nom=' . rawurlencode($session['libelle']))) ?>"<?= modal_data_attributes((int) $session['id'], (string) $session['libelle']) ?>>Modifier</a></td>
  </tr>
  <?php endforeach; ?>
<?php endif; ?>
</tbody></table></div></section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
