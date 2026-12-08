<?php
$pageTitle = 'Modifier inscription | Akademia';
$active = 'inscriptions';
$topbarTitle = 'Inscriptions';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$pdo = db();
$id = get_entier('id', post_entier('id'));

$requete = $pdo->prepare('SELECT * FROM inscriptions WHERE id = :id AND centre_id = :centre LIMIT 1');
$requete->execute(['id' => $id, 'centre' => $centreId]);
$inscription = $requete->fetch();
if ($inscription === false) {
    flash('error', 'Inscription introuvable.');
    rediriger('personnes/inscriptions.php');
}

$requeteApprenants = $pdo->prepare('SELECT id, nom, prenom, matricule FROM apprenants WHERE centre_id = :centre ORDER BY nom, prenom');
$requeteApprenants->execute(['centre' => $centreId]);
$apprenants = $requeteApprenants->fetchAll();
$idsApprenants = array_map(static fn (array $a): int => (int) $a['id'], $apprenants);

$requeteFormations = $pdo->prepare('SELECT id, nom, frais FROM formations WHERE centre_id = :centre ORDER BY nom');
$requeteFormations->execute(['centre' => $centreId]);
$formations = $requeteFormations->fetchAll();
$idsFormations = array_map(static fn (array $f): int => (int) $f['id'], $formations);

$requeteSessions = $pdo->prepare('SELECT s.id, s.libelle, f.nom AS formation
    FROM sessions s JOIN formations f ON f.id = s.formation_id WHERE f.centre_id = :centre ORDER BY s.date_debut DESC');
$requeteSessions->execute(['centre' => $centreId]);
$sessions = $requeteSessions->fetchAll();
$idsSessions = array_map(static fn (array $s): int => (int) $s['id'], $sessions);

$erreurs = [];
$apprenantId = (int) $inscription['apprenant_id'];
$formationId = (int) $inscription['formation_id'];
$sessionId = (int) ($inscription['session_id'] ?? 0);
$dateInscription = $inscription['date_inscription'];
$fraisFormation = (int) $inscription['frais_formation'];
$libelleFrais = (string) ($inscription['libelle_frais_inscription'] ?? '');
$montantFrais = (int) $inscription['montant_frais_inscription'];
$remise = (int) $inscription['remise'];
$majoration = (int) $inscription['majoration'];
$statut = $inscription['statut'];
$notes = (string) ($inscription['notes'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_valeur('action') !== 'ouvrir') {
    verifier_csrf();
    if (post_valeur('action') === 'supprimer') {
        try {
            $suppression = $pdo->prepare('DELETE FROM inscriptions WHERE id = :id AND centre_id = :centre');
            $suppression->execute(['id' => $id, 'centre' => $centreId]);
            if ($suppression->rowCount() > 0) {
                flash('success', 'L’inscription a été supprimée.');
            } else {
                flash('error', 'L’inscription est introuvable ou a déjà été supprimée.');
            }
        } catch (PDOException $exception) {
            flash('error', 'Suppression impossible : des paiements sont liés à cette inscription.');
        }
        rediriger('personnes/inscriptions.php');
    }

    $apprenantId = post_entier('apprenant_id');
    $formationId = post_entier('formation_id');
    $sessionId = post_entier('session_id');
    $dateInscription = post_valeur('date_inscription', date('Y-m-d'));
    $fraisFormation = max(0, post_entier('frais_formation'));
    $libelleFrais = post_valeur('libelle_frais_inscription');
    $montantFrais = max(0, post_entier('montant_frais_inscription'));
    $remise = max(0, post_entier('remise'));
    $majoration = max(0, post_entier('majoration'));
    $statut = in_array($_POST['statut'] ?? '', ['en_attente', 'confirmee', 'annulee', 'terminee'], true) ? $_POST['statut'] : 'en_attente';
    $notes = post_valeur('notes');

    $montantTotal = $fraisFormation + $montantFrais - $remise + $majoration;

    if (!in_array($apprenantId, $idsApprenants, true)) {
        $erreurs[] = 'Veuillez sélectionner un apprenant valide.';
    }
    if (!in_array($formationId, $idsFormations, true)) {
        $erreurs[] = 'Veuillez sélectionner une formation valide.';
    }
    if ($sessionId !== 0 && !in_array($sessionId, $idsSessions, true)) {
        $erreurs[] = 'La session sélectionnée est invalide.';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateInscription)) {
        $erreurs[] = 'La date d’inscription est invalide.';
    }
    if ($montantTotal < 0) {
        $erreurs[] = 'La remise ne peut pas dépasser le montant total.';
    }

    if ($erreurs === []) {
        $miseAJour = $pdo->prepare('UPDATE inscriptions SET apprenant_id = :apprenant, formation_id = :formation, session_id = :session,
            date_inscription = :date, frais_formation = :frais, libelle_frais_inscription = :libelle, montant_frais_inscription = :montantfrais,
            remise = :remise, majoration = :majoration, montant_total = :total, statut = :statut, notes = :notes
            WHERE id = :id AND centre_id = :centre');
        $miseAJour->execute([
            'apprenant' => $apprenantId, 'formation' => $formationId, 'session' => $sessionId ?: null,
            'date' => $dateInscription, 'frais' => $fraisFormation, 'libelle' => $libelleFrais !== '' ? $libelleFrais : null,
            'montantfrais' => $montantFrais, 'remise' => $remise, 'majoration' => $majoration, 'total' => $montantTotal,
            'statut' => $statut, 'notes' => $notes !== '' ? $notes : null, 'id' => $id, 'centre' => $centreId,
        ]);
        flash('success', 'L’inscription a été mise à jour.');
        rediriger('personnes/inscriptions.php');
    }
}
?>
<div class="page-head"><div><p class="eyebrow">Inscriptions</p><h2>Modifier inscription</h2><p class="muted">Mettez à jour les informations de cet élément.</p></div><a class="button" href="<?= e(url('personnes/inscriptions.php')) ?>">← Retour à la liste</a></div>
<?php if ($erreurs !== []): ?>
<div class="flash-stack"><?php foreach ($erreurs as $erreur): ?><div class="flash flash-error"><?= e($erreur) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<section class="card form-card">
  <div class="card-head"><h3>Informations de l’inscription</h3><span class="note">Créée le <?= e(date_heure_fr($inscription['cree_le'])) ?></span></div>
  <form method="post" action="<?= e(url('personnes/inscriptions-edit.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="form-grid">
      <div class="field"><label for="apprenant_id">Apprenant <span class="required">*</span></label><select id="apprenant_id" name="apprenant_id" required><?php foreach ($apprenants as $apprenant): ?><option value="<?= (int) $apprenant['id'] ?>" <?= $apprenantId === (int) $apprenant['id'] ? 'selected' : '' ?>><?= e($apprenant['prenom'] . ' ' . $apprenant['nom'] . ' · ' . $apprenant['matricule']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="formation_id">Formation <span class="required">*</span></label><select id="formation_id" name="formation_id" required><?php foreach ($formations as $formation): ?><option value="<?= (int) $formation['id'] ?>" data-frais="<?= (int) $formation['frais'] ?>" <?= $formationId === (int) $formation['id'] ? 'selected' : '' ?>><?= e($formation['nom']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="session_id">Session</label><select id="session_id" name="session_id"><option value="0">— Aucune —</option><?php foreach ($sessions as $session): ?><option value="<?= (int) $session['id'] ?>" <?= $sessionId === (int) $session['id'] ? 'selected' : '' ?>><?= e($session['libelle'] . ' · ' . $session['formation']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="date_inscription">Date d’inscription <span class="required">*</span></label><input id="date_inscription" name="date_inscription" type="date" value="<?= e($dateInscription) ?>" required></div>
      <div class="field"><label for="frais_formation">Frais de formation (FCFA)</label><input id="frais_formation" name="frais_formation" type="number" min="0" value="<?= $fraisFormation ?>"></div>
      <div class="field"><label for="libelle_frais_inscription">Libellé frais d’inscription</label><input id="libelle_frais_inscription" name="libelle_frais_inscription" type="text" maxlength="150" value="<?= e($libelleFrais) ?>"></div>
      <div class="field"><label for="montant_frais_inscription">Montant frais d’inscription (FCFA)</label><input id="montant_frais_inscription" name="montant_frais_inscription" type="number" min="0" value="<?= $montantFrais ?>"></div>
      <div class="field"><label for="remise">Remise (FCFA)</label><input id="remise" name="remise" type="number" min="0" value="<?= $remise ?>"></div>
      <div class="field"><label for="majoration">Majoration (FCFA)</label><input id="majoration" name="majoration" type="number" min="0" value="<?= $majoration ?>"></div>
      <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><?php foreach (['en_attente', 'confirmee', 'annulee', 'terminee'] as $option): ?><option value="<?= e($option) ?>" <?= $statut === $option ? 'selected' : '' ?>><?= e(libelle_statut($option)) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="notes">Notes</label><textarea id="notes" name="notes" rows="3"><?= e($notes) ?></textarea></div>
    </div>
    <div class="form-actions">
      <a class="button" href="<?= e(url('personnes/inscriptions.php')) ?>">Annuler</a>
      <button type="submit" class="button primary" name="action" value="enregistrer">Enregistrer</button>
      <button type="submit" class="button btn-danger" name="action" value="supprimer" onclick="return confirm('Supprimer cette inscription ?');">Supprimer</button>
    </div>
  </form>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
