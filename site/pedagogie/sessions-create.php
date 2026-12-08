<?php
$pageTitle = 'Nouvelle session | Akademia';
$active = 'sessions';
$topbarTitle = 'Sessions';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$requeteFormations = db()->prepare('SELECT id, nom FROM formations WHERE centre_id = :centre ORDER BY nom');
$requeteFormations->execute(['centre' => $centreId]);
$formations = $requeteFormations->fetchAll();
$idsFormations = array_map(static fn (array $f): int => (int) $f['id'], $formations);

$requeteFormateurs = db()->prepare("SELECT id, nom, prenom FROM utilisateurs WHERE centre_id = :centre AND role = 'formateur' ORDER BY nom, prenom");
$requeteFormateurs->execute(['centre' => $centreId]);
$formateurs = $requeteFormateurs->fetchAll();
$idsFormateurs = array_map(static fn (array $f): int => (int) $f['id'], $formateurs);

$erreurs = [];
$formationId = 0;
$formateurId = 0;
$libelle = '';
$dateDebut = date('Y-m-d');
$dateFin = date('Y-m-d', strtotime('+1 month'));
$capacite = 0;
$statut = 'planifiee';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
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
        $insertion = db()->prepare('INSERT INTO sessions (formation_id, formateur_id, libelle, date_debut, date_fin, capacite, statut)
            VALUES (:formation, :formateur, :libelle, :debut, :fin, :capacite, :statut)');
        $insertion->execute([
            'formation' => $formationId, 'formateur' => $formateurId ?: null, 'libelle' => $libelle,
            'debut' => $dateDebut, 'fin' => $dateFin, 'capacite' => $capacite, 'statut' => $statut,
        ]);
        flash('success', 'La session « ' . $libelle . ' » a été créée.');
        rediriger('pedagogie/sessions.php');
    }
}
?>
<div class="page-head"><div><p class="eyebrow">Sessions</p><h2>Nouvelle session</h2><p class="muted">Renseignez les informations pour créer un nouvel élément.</p></div><a class="button" href="<?= e(url('pedagogie/sessions.php')) ?>">← Retour à la liste</a></div>
<?php if ($erreurs !== []): ?>
<div class="flash-stack"><?php foreach ($erreurs as $erreur): ?><div class="flash flash-error"><?= e($erreur) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<section class="card form-card">
  <div class="card-head"><h3>Informations générales</h3><span class="note">Une session se rattache à une formation existante.</span></div>
  <?php if ($formations === []): ?>
  <div class="empty-state">Créez d’abord une formation. <a href="<?= e(url('pedagogie/formations-create.php')) ?>">Nouvelle formation</a>.</div>
  <?php else: ?>
  <form method="post" action="<?= e(url('pedagogie/sessions-create.php')) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label for="formation_id">Formation <span class="required">*</span></label><select id="formation_id" name="formation_id" required><option value="">Sélectionner…</option><?php foreach ($formations as $formation): ?><option value="<?= (int) $formation['id'] ?>" <?= $formationId === (int) $formation['id'] ? 'selected' : '' ?>><?= e($formation['nom']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="libelle">Nom de la session <span class="required">*</span></label><input id="libelle" name="libelle" type="text" maxlength="150" value="<?= e($libelle) ?>" required></div>
      <div class="field"><label for="formateur_id">Formateur</label><select id="formateur_id" name="formateur_id"><option value="0">— Non affecté —</option><?php foreach ($formateurs as $formateur): ?><option value="<?= (int) $formateur['id'] ?>" <?= $formateurId === (int) $formateur['id'] ? 'selected' : '' ?>><?= e($formateur['prenom'] . ' ' . $formateur['nom']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="date_debut">Date de début <span class="required">*</span></label><input id="date_debut" name="date_debut" type="date" value="<?= e($dateDebut) ?>" required></div>
      <div class="field"><label for="date_fin">Date de fin <span class="required">*</span></label><input id="date_fin" name="date_fin" type="date" value="<?= e($dateFin) ?>" required></div>
      <div class="field"><label for="capacite">Capacité d’accueil</label><input id="capacite" name="capacite" type="number" min="0" value="<?= $capacite ?>"></div>
      <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><?php foreach (['planifiee', 'en_cours', 'terminee', 'annulee'] as $option): ?><option value="<?= e($option) ?>" <?= $statut === $option ? 'selected' : '' ?>><?= e(libelle_statut($option)) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="form-actions"><a class="button" href="<?= e(url('pedagogie/sessions.php')) ?>">Annuler</a><button type="submit" class="button primary">Enregistrer</button></div>
  </form>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
