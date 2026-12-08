<?php
$pageTitle = 'Modifier session | Akademia';
$active = 'sessions';
$topbarTitle = 'Sessions';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$id = get_entier('id', post_entier('id'));

$requete = db()->prepare('SELECT s.* FROM sessions s JOIN formations f ON f.id = s.formation_id
    WHERE s.id = :id AND f.centre_id = :centre LIMIT 1');
$requete->execute(['id' => $id, 'centre' => $centreId]);
$session = $requete->fetch();
if ($session === false) {
    flash('error', 'Session introuvable.');
    rediriger('pedagogie/sessions.php');
}

$requeteFormations = db()->prepare('SELECT id, nom FROM formations WHERE centre_id = :centre ORDER BY nom');
$requeteFormations->execute(['centre' => $centreId]);
$formations = $requeteFormations->fetchAll();
$idsFormations = array_map(static fn (array $f): int => (int) $f['id'], $formations);

$requeteFormateurs = db()->prepare("SELECT id, nom, prenom FROM utilisateurs WHERE centre_id = :centre AND role = 'formateur' ORDER BY nom, prenom");
$requeteFormateurs->execute(['centre' => $centreId]);
$formateurs = $requeteFormateurs->fetchAll();
$idsFormateurs = array_map(static fn (array $f): int => (int) $f['id'], $formateurs);

$erreurs = [];
$formationId = (int) $session['formation_id'];
$formateurId = (int) ($session['formateur_id'] ?? 0);
$libelle = $session['libelle'];
$dateDebut = $session['date_debut'];
$dateFin = $session['date_fin'];
$capacite = (int) $session['capacite'];
$statut = $session['statut'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_valeur('action') !== 'ouvrir') {
    verifier_csrf();
    if (post_valeur('action') === 'supprimer') {
        try {
            $suppression = db()->prepare('DELETE s FROM sessions s
                JOIN formations f ON f.id = s.formation_id
                WHERE s.id = :id AND f.centre_id = :centre');
            $suppression->execute(['id' => $id, 'centre' => $centreId]);
            if ($suppression->rowCount() > 0) {
                flash('success', 'La session a été supprimée.');
            } else {
                flash('error', 'La session est introuvable ou a déjà été supprimée.');
            }
        } catch (PDOException $exception) {
            flash('error', 'Suppression impossible : des présences, notes ou inscriptions utilisent cette session.');
        }
        rediriger('pedagogie/sessions.php');
    }

    $formationId = post_entier('formation_id');
    $formateurId = post_entier('formateur_id');
    $libelle = post_valeur('libelle');
    $dateDebut = post_valeur('date_debut');
    $dateFin = post_valeur('date_fin');
    $capacite = max(0, min(65535, post_entier('capacite')));
    $statut = in_array($_POST['statut'] ?? '', ['planifiee', 'en_cours', 'terminee', 'annulee'], true) ? $_POST['statut'] : 'planifiee';

    if ($libelle === '') {
        $erreurs[] = 'Le nom de la session est obligatoire.';
    }
    if (!in_array($formationId, $idsFormations, true)) {
        $erreurs[] = 'Veuillez sélectionner une formation valide.';
    }
    if ($formateurId !== 0 && !in_array($formateurId, $idsFormateurs, true)) {
        $erreurs[] = 'Le formateur sélectionné est invalide.';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateDebut) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFin)) {
        $erreurs[] = 'Les dates de début et de fin sont obligatoires.';
    } elseif ($dateFin < $dateDebut) {
        $erreurs[] = 'La date de fin doit être postérieure à la date de début.';
    }

    if ($erreurs === []) {
        $miseAJour = db()->prepare('UPDATE sessions SET formation_id = :formation, formateur_id = :formateur, libelle = :libelle,
            date_debut = :debut, date_fin = :fin, capacite = :capacite, statut = :statut WHERE id = :id');
        $miseAJour->execute([
            'formation' => $formationId, 'formateur' => $formateurId ?: null, 'libelle' => $libelle,
            'debut' => $dateDebut, 'fin' => $dateFin, 'capacite' => $capacite, 'statut' => $statut, 'id' => $id,
        ]);
        flash('success', 'La session a été mise à jour.');
        rediriger('pedagogie/sessions.php');
    }
}
?>
<div class="page-head"><div><p class="eyebrow">Sessions</p><h2>Modifier session</h2><p class="muted">Mettez à jour les informations de cet élément.</p></div><a class="button" href="<?= e(url('pedagogie/sessions.php')) ?>">← Retour à la liste</a></div>
<?php if ($erreurs !== []): ?>
<div class="flash-stack"><?php foreach ($erreurs as $erreur): ?><div class="flash flash-error"><?= e($erreur) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<section class="card form-card">
  <div class="card-head"><h3>Informations de la session</h3><span class="note">Créée le <?= e(date_fr($session['cree_le'])) ?></span></div>
  <form method="post" action="<?= e(url('pedagogie/sessions-edit.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="form-grid">
      <div class="field"><label for="formation_id">Formation <span class="required">*</span></label><select id="formation_id" name="formation_id" required><?php foreach ($formations as $formation): ?><option value="<?= (int) $formation['id'] ?>" <?= $formationId === (int) $formation['id'] ? 'selected' : '' ?>><?= e($formation['nom']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="libelle">Nom de la session <span class="required">*</span></label><input id="libelle" name="libelle" type="text" maxlength="150" value="<?= e($libelle) ?>" required></div>
      <div class="field"><label for="formateur_id">Formateur</label><select id="formateur_id" name="formateur_id"><option value="0">— Non affecté —</option><?php foreach ($formateurs as $formateur): ?><option value="<?= (int) $formateur['id'] ?>" <?= $formateurId === (int) $formateur['id'] ? 'selected' : '' ?>><?= e($formateur['prenom'] . ' ' . $formateur['nom']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="date_debut">Date de début <span class="required">*</span></label><input id="date_debut" name="date_debut" type="date" value="<?= e($dateDebut) ?>" required></div>
      <div class="field"><label for="date_fin">Date de fin <span class="required">*</span></label><input id="date_fin" name="date_fin" type="date" value="<?= e($dateFin) ?>" required></div>
      <div class="field"><label for="capacite">Capacité d’accueil</label><input id="capacite" name="capacite" type="number" min="0" value="<?= $capacite ?>"></div>
      <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><?php foreach (['planifiee', 'en_cours', 'terminee', 'annulee'] as $option): ?><option value="<?= e($option) ?>" <?= $statut === $option ? 'selected' : '' ?>><?= e(libelle_statut($option)) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="form-actions">
      <a class="button" href="<?= e(url('pedagogie/sessions.php')) ?>">Annuler</a>
      <button type="submit" class="button primary" name="action" value="enregistrer">Enregistrer</button>
      <button type="submit" class="button btn-danger" name="action" value="supprimer" onclick="return confirm('Supprimer cette session ?');">Supprimer</button>
    </div>
  </form>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
