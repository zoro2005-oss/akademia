<?php
$pageTitle = 'Notes | Akademia';
$active = 'notes';
$topbarTitle = 'Notes';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$pdo = db();

$requeteSessions = $pdo->prepare('SELECT s.id, s.libelle, f.nom AS formation
    FROM sessions s JOIN formations f ON f.id = s.formation_id
    WHERE f.centre_id = :centre ORDER BY s.date_debut DESC, s.id DESC');
$requeteSessions->execute(['centre' => $centreId]);
$sessions = $requeteSessions->fetchAll();
$idsSessions = array_map(static fn (array $s): int => (int) $s['id'], $sessions);

$sessionSelectionnee = (int) ($_SESSION['notes_session_selectionnee'] ?? 0);
unset($_SESSION['notes_session_selectionnee']);
$sessionId = get_entier('session_id', post_entier('session_id', $sessionSelectionnee));
if (!in_array($sessionId, $idsSessions, true)) {
    $sessionId = 0;
}
$dateFiltre = trim((string) ($_GET['date'] ?? $_POST['date'] ?? ''));

$requeteApprenantsSession = $pdo->prepare("SELECT a.id, a.nom, a.prenom, a.matricule
    FROM inscriptions i JOIN apprenants a ON a.id = i.apprenant_id
    WHERE i.session_id = :session AND i.statut <> 'annulee' ORDER BY a.nom, a.prenom");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $action = post_valeur('action');

    if ($action === 'ajouter' && $sessionId > 0) {
        $requeteApprenantsSession->execute(['session' => $sessionId]);
        $apprenantsSession = $requeteApprenantsSession->fetchAll();
        $idsApprenants = array_map(static fn (array $a): int => (int) $a['id'], $apprenantsSession);

        $apprenantId = post_entier('apprenant_id');
        $module = post_valeur('module');
        $note = round((float) str_replace(',', '.', post_valeur('note')), 2);
        $appreciation = post_valeur('appreciation');
        $dateEvaluation = post_valeur('date_evaluation', date('Y-m-d'));

        if (!in_array($apprenantId, $idsApprenants, true)) {
            flash('error', 'Sélectionnez un apprenant inscrit à la session.');
        } elseif ($module === '') {
            flash('error', 'Le module évalué est obligatoire.');
        } elseif ($note < 0 || $note > 20) {
            flash('error', 'La note doit être comprise entre 0 et 20.');
        } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateEvaluation)) {
            flash('error', 'La date d’évaluation est invalide.');
        } else {
            $insertion = $pdo->prepare('INSERT INTO evaluations (session_id, apprenant_id, module, note, appreciation, date_evaluation)
                VALUES (:session, :apprenant, :module, :note, :appreciation, :date)');
            $insertion->execute([
                'session' => $sessionId, 'apprenant' => $apprenantId, 'module' => $module,
                'note' => $note, 'appreciation' => $appreciation !== '' ? mb_substr($appreciation, 0, 50) : null,
                'date' => $dateEvaluation,
            ]);
            flash('success', 'La note a été enregistrée.');
        }
        $_SESSION['notes_session_selectionnee'] = $sessionId;
        rediriger('pedagogie/notes.php');
    }

    if ($action === 'supprimer') {
        $evaluationId = post_entier('evaluation_id');
        $suppression = $pdo->prepare('DELETE e FROM evaluations e
            JOIN sessions s ON s.id = e.session_id
            JOIN formations f ON f.id = s.formation_id
            WHERE e.id = :id AND f.centre_id = :centre');
        $suppression->execute(['id' => $evaluationId, 'centre' => $centreId]);
        if ($suppression->rowCount() > 0) {
            flash('success', 'La note a été supprimée.');
        } else {
            flash('error', 'La note est introuvable ou a déjà été supprimée.');
        }
        $_SESSION['notes_session_selectionnee'] = $sessionId;
        rediriger('pedagogie/notes.php');
    }
}

$sql = 'SELECT e.*, a.nom, a.prenom, a.matricule, s.libelle AS session_libelle, f.nom AS formation
    FROM evaluations e
    JOIN sessions s ON s.id = e.session_id
    JOIN formations f ON f.id = s.formation_id
    JOIN apprenants a ON a.id = e.apprenant_id
    WHERE f.centre_id = :centre';
$parametres = ['centre' => $centreId];
if ($sessionId > 0) {
    $sql .= ' AND e.session_id = :session';
    $parametres['session'] = $sessionId;
}
if ($dateFiltre !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFiltre)) {
    $sql .= ' AND e.date_evaluation = :date';
    $parametres['date'] = $dateFiltre;
}
$sql .= ' ORDER BY e.date_evaluation DESC, e.id DESC';
$requete = $pdo->prepare($sql);
$requete->execute($parametres);
$evaluations = $requete->fetchAll();

$apprenantsSession = [];
if ($sessionId > 0) {
    $requeteApprenantsSession->execute(['session' => $sessionId]);
    $apprenantsSession = $requeteApprenantsSession->fetchAll();
}
?>
<div class="page-head"><div><p class="eyebrow">Pédagogie</p><h2>Notes</h2><p class="muted">Suivez les évaluations des apprenants par formation.</p></div></div>
<section class="card">
  <div class="card-head"><h3>Filtrer les résultats</h3></div>
  <form method="post" action="<?= e(url('pedagogie/notes.php')) ?>" class="filter-row">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="filtrer">
    <div class="field grow"><label for="session_id">Session</label><select id="session_id" name="session_id"><option value="0">Toutes les sessions</option><?php foreach ($sessions as $session): ?><option value="<?= (int) $session['id'] ?>" <?= $sessionId === (int) $session['id'] ? 'selected' : '' ?>><?= e($session['libelle'] . ' · ' . $session['formation']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="date">Date</label><input id="date" name="date" type="date" value="<?= e($dateFiltre) ?>"></div>
    <button class="button" type="submit">Afficher</button>
  </form>
</section>

<?php if ($sessionId > 0): ?>
<section class="card">
  <div class="card-head"><h3>Saisir une note</h3></div>
  <?php if ($apprenantsSession === []): ?>
  <div class="empty-state">Aucun apprenant inscrit à cette session.</div>
  <?php else: ?>
  <form method="post" action="<?= e(url('pedagogie/notes.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="ajouter">
    <input type="hidden" name="session_id" value="<?= $sessionId ?>">
    <div class="form-grid">
      <div class="field"><label for="apprenant_id">Apprenant <span class="required">*</span></label><select id="apprenant_id" name="apprenant_id" required><?php foreach ($apprenantsSession as $apprenant): ?><option value="<?= (int) $apprenant['id'] ?>"><?= e($apprenant['prenom'] . ' ' . $apprenant['nom'] . ' · ' . $apprenant['matricule']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="module">Module / évaluation <span class="required">*</span></label><input id="module" name="module" type="text" maxlength="150" required></div>
      <div class="field"><label for="note">Note /20 <span class="required">*</span></label><input id="note" name="note" type="number" min="0" max="20" step="0.01" required></div>
      <div class="field"><label for="appreciation">Appréciation</label><input id="appreciation" name="appreciation" type="text" maxlength="50"></div>
      <div class="field"><label for="date_evaluation">Date</label><input id="date_evaluation" name="date_evaluation" type="date" value="<?= e(date('Y-m-d')) ?>"></div>
    </div>
    <div class="form-actions"><button type="submit" class="button primary">Enregistrer la note</button></div>
  </form>
  <?php endif; ?>
</section>
<?php endif; ?>

<section class="card"><div class="card-head"><h3>Résultats des évaluations</h3> <?= count($evaluations) ?> ligne<?= count($evaluations) > 1 ? 's' : '' ?></div><div class="table-wrap"><table><thead><tr><th>Apprenant</th><th>Formation</th><th>Évaluation</th><th>Note /20</th><th>Date</th><th></th></tr></thead><tbody>
<?php if ($evaluations === []): ?>
  <tr><td colspan="6"><div class="empty-state">Aucune évaluation enregistrée.</div></td></tr>
<?php else: ?>
  <?php foreach ($evaluations as $evaluation): ?>
  <tr>
    <td><span class="cell-icon"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H7a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7z"/><path d="M14 2v5h5M9 13h6M9 17h4"/></svg></span><span class="cell-main"><?= e($evaluation['prenom'] . ' ' . $evaluation['nom']) ?></span></td>
    <td><?= e($evaluation['formation']) ?></td>
    <td><?= e($evaluation['module']) ?><?= $evaluation['appreciation'] ? ' <span class="muted">(' . e($evaluation['appreciation']) . ')</span>' : '' ?></td>
    <td><?= e(rtrim(rtrim(number_format((float) $evaluation['note'], 2, ',', ''), '0'), ',')) ?> / 20</td>
    <td><?= e(date_fr($evaluation['date_evaluation'])) ?></td>
    <td><form method="post" action="<?= e(url('pedagogie/notes.php')) ?>" onsubmit="return confirm('Supprimer cette note ?');"><?= csrf_field() ?><input type="hidden" name="action" value="supprimer"><input type="hidden" name="session_id" value="<?= $sessionId ?>"><input type="hidden" name="evaluation_id" value="<?= (int) $evaluation['id'] ?>"><button class="button btn-danger" type="submit">Supprimer</button></form></td>
  </tr>
  <?php endforeach; ?>
<?php endif; ?>
</tbody></table></div></section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
