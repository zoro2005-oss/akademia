<?php
$pageTitle = 'Présences | Akademia';
$active = 'presences';
$topbarTitle = 'Présences';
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

$selectionPresence = $_SESSION['presence_selection'] ?? [];
unset($_SESSION['presence_selection']);
$sessionId = get_entier('session_id', post_entier('session_id', (int) ($selectionPresence['session_id'] ?? 0)));
$date = trim((string) ($_GET['date'] ?? $_POST['date'] ?? $selectionPresence['date'] ?? date('Y-m-d')));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $date = date('Y-m-d');
}
if (!in_array($sessionId, $idsSessions, true)) {
    $sessionId = $sessions !== [] ? (int) $sessions[0]['id'] : 0;
}

$statutsPresence = ['present', 'absent', 'retard', 'excuse'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_valeur('action') === 'enregistrer') {
    verifier_csrf();
    if (!in_array($sessionId, $idsSessions, true)) {
        flash('error', 'Session invalide.');
        rediriger('pedagogie/presences.php');
    }
    $enrolled = $pdo->prepare('SELECT apprenant_id FROM inscriptions WHERE session_id = :session AND statut <> :annulee');
    $enrolled->execute(['session' => $sessionId, 'annulee' => 'annulee']);
    $apprenantsSession = array_map(static fn (array $r): int => (int) $r['apprenant_id'], $enrolled->fetchAll());

    $existante = $pdo->prepare('SELECT id FROM presences WHERE session_id = :session AND apprenant_id = :apprenant AND date_presence = :date LIMIT 1');
    $insertion = $pdo->prepare('INSERT INTO presences (session_id, apprenant_id, date_presence, heure_arrivee, statut) VALUES (:session, :apprenant, :date, :heure, :statut)');
    $miseAJour = $pdo->prepare('UPDATE presences SET heure_arrivee = :heure, statut = :statut WHERE id = :id');

    $enregistrees = 0;
    foreach ((array) ($_POST['statut'] ?? []) as $apprenantId => $statut) {
        $apprenantId = (int) $apprenantId;
        if (!in_array($apprenantId, $apprenantsSession, true) || !in_array($statut, $statutsPresence, true)) {
            continue;
        }
        $heure = trim((string) ($_POST['heure'][$apprenantId] ?? ''));
        $heure = preg_match('/^\d{2}:\d{2}$/', $heure) ? $heure . ':00' : null;
        $existante->execute(['session' => $sessionId, 'apprenant' => $apprenantId, 'date' => $date]);
        $ligne = $existante->fetch();
        if ($ligne !== false) {
            $miseAJour->execute(['heure' => $heure, 'statut' => $statut, 'id' => (int) $ligne['id']]);
        } else {
            $insertion->execute(['session' => $sessionId, 'apprenant' => $apprenantId, 'date' => $date, 'heure' => $heure, 'statut' => $statut]);
        }
        $enregistrees++;
    }
    flash('success', $enregistrees . ' présence(s) enregistrée(s) pour le ' . date_fr($date) . '.');
    $_SESSION['presence_selection'] = ['session_id' => $sessionId, 'date' => $date];
    rediriger('pedagogie/presences.php');
}

$apprenantsSession = [];
if ($sessionId > 0) {
    $requeteApprenants = $pdo->prepare("SELECT a.id, a.nom, a.prenom, a.matricule,
            p.statut AS presence_statut, p.heure_arrivee
        FROM inscriptions i
        JOIN apprenants a ON a.id = i.apprenant_id
        LEFT JOIN presences p ON p.apprenant_id = a.id AND p.session_id = i.session_id AND p.date_presence = :date
        WHERE i.session_id = :session AND i.statut <> 'annulee'
        ORDER BY a.nom, a.prenom");
    $requeteApprenants->execute(['session' => $sessionId, 'date' => $date]);
    $apprenantsSession = $requeteApprenants->fetchAll();
}
?>
<div class="page-head"><div><p class="eyebrow">Pédagogie</p><h2>Présences</h2><p class="muted">Consultez et saisissez les présences par session.</p></div></div>
<section class="card">
  <div class="card-head"><h3>Choisir une session</h3></div>
  <form method="post" action="<?= e(url('pedagogie/presences.php')) ?>" class="filter-row">
    <?= csrf_field() ?>
    <div class="field grow"><label for="session_id">Session</label><select id="session_id" name="session_id"><?php if ($sessions === []): ?><option value="0">Aucune session</option><?php endif; ?><?php foreach ($sessions as $session): ?><option value="<?= (int) $session['id'] ?>" <?= $sessionId === (int) $session['id'] ? 'selected' : '' ?>><?= e($session['libelle'] . ' · ' . $session['formation']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="date">Date</label><input id="date" name="date" type="date" value="<?= e($date) ?>"></div>
    <button class="button" type="submit">Afficher</button>
  </form>
</section>
<?php if ($sessionId === 0): ?>
<section class="card"><div class="empty-state">Aucune session disponible. <a href="<?= e(url('pedagogie/sessions-create.php')) ?>">Créer une session</a>.</div></section>
<?php else: ?>
<section class="card">
  <div class="card-head"><h3>Feuille de présence · <?= e(date_fr($date)) ?></h3> <?= count($apprenantsSession) ?> ligne<?= count($apprenantsSession) > 1 ? 's' : '' ?></div>
  <?php if ($apprenantsSession === []): ?>
  <div class="empty-state">Aucun apprenant inscrit à cette session. <a href="<?= e(url('personnes/inscriptions-create.php')) ?>">Créer une inscription</a>.</div>
  <?php else: ?>
  <form method="post" action="<?= e(url('pedagogie/presences.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="session_id" value="<?= $sessionId ?>">
    <input type="hidden" name="date" value="<?= e($date) ?>">
    <input type="hidden" name="action" value="enregistrer">
    <div class="table-wrap"><table><thead><tr><th>Apprenant</th><th>Matricule</th><th>Arrivée</th><th>Présence</th></tr></thead><tbody>
    <?php foreach ($apprenantsSession as $apprenant): ?>
      <tr>
        <td><span class="cell-icon"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l2 2 4-5"/><path d="M20 12a8 8 0 1 1-16 0 8 8 0 0 1 16 0Z"/></svg></span><span class="cell-main"><?= e($apprenant['prenom'] . ' ' . $apprenant['nom']) ?></span></td>
        <td><?= e($apprenant['matricule']) ?></td>
        <td><input type="time" name="heure[<?= (int) $apprenant['id'] ?>]" value="<?= e($apprenant['heure_arrivee'] ? substr($apprenant['heure_arrivee'], 0, 5) : '') ?>"></td>
        <td><select name="statut[<?= (int) $apprenant['id'] ?>]"><?php foreach ($statutsPresence as $statut): ?><option value="<?= e($statut) ?>" <?= ($apprenant['presence_statut'] ?? 'present') === $statut ? 'selected' : '' ?>><?= e(libelle_statut($statut)) ?></option><?php endforeach; ?></select></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <div class="form-actions"><button type="submit" class="button primary">Enregistrer les présences</button></div>
  </form>
  <?php endif; ?>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
