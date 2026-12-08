<?php
$pageTitle = 'Nouveau stage | Akademia';
$active = 'stages';
$topbarTitle = 'Stages';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$pdo = db();

$requeteApprenants = $pdo->prepare('SELECT id, nom, prenom, matricule FROM apprenants WHERE centre_id = :centre ORDER BY nom, prenom');
$requeteApprenants->execute(['centre' => $centreId]);
$apprenants = $requeteApprenants->fetchAll();
$idsApprenants = array_map(static fn (array $a): int => (int) $a['id'], $apprenants);

$requeteEntreprises = $pdo->prepare('SELECT id, nom FROM entreprises WHERE centre_id = :centre ORDER BY nom');
$requeteEntreprises->execute(['centre' => $centreId]);
$entreprises = $requeteEntreprises->fetchAll();
$idsEntreprises = array_map(static fn (array $e): int => (int) $e['id'], $entreprises);

$erreurs = [];
$apprenantId = 0;
$entrepriseId = 0;
$dateDebut = date('Y-m-d');
$dateFin = date('Y-m-d', strtotime('+3 months'));
$responsable = '';
$statut = 'en_cours';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $apprenantId = post_entier('apprenant_id');
    $entrepriseId = post_entier('entreprise_id');
    $dateDebut = post_valeur('date_debut');
    $dateFin = post_valeur('date_fin');
    $responsable = post_valeur('responsable');
    $statut = in_array($_POST['statut'] ?? '', ['en_cours', 'termine', 'annule'], true) ? $_POST['statut'] : 'en_cours';

    if (!in_array($apprenantId, $idsApprenants, true)) {
        $erreurs[] = 'Veuillez sélectionner un apprenant valide.';
    }
    if ($entrepriseId !== 0 && !in_array($entrepriseId, $idsEntreprises, true)) {
        $erreurs[] = 'L’entreprise sélectionnée est invalide.';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateDebut) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFin)) {
        $erreurs[] = 'Les dates de début et de fin sont obligatoires.';
    } elseif ($dateFin < $dateDebut) {
        $erreurs[] = 'La date de fin doit être postérieure à la date de début.';
    }

    if ($erreurs === []) {
        $insertion = $pdo->prepare('INSERT INTO stages (centre_id, apprenant_id, entreprise_id, date_debut, date_fin, responsable, statut)
            VALUES (:centre, :apprenant, :entreprise, :debut, :fin, :responsable, :statut)');
        $insertion->execute([
            'centre' => $centreId, 'apprenant' => $apprenantId, 'entreprise' => $entrepriseId ?: null,
            'debut' => $dateDebut, 'fin' => $dateFin, 'responsable' => $responsable !== '' ? $responsable : null, 'statut' => $statut,
        ]);
        flash('success', 'Le stage a été créé.');
        rediriger('pedagogie/stages.php');
    }
}
?>
<div class="page-head"><div><p class="eyebrow">Stages</p><h2>Nouveau stage</h2><p class="muted">Renseignez les informations pour créer un nouvel élément.</p></div><a class="button" href="<?= e(url('pedagogie/stages.php')) ?>">← Retour à la liste</a></div>
<?php if ($erreurs !== []): ?>
<div class="flash-stack"><?php foreach ($erreurs as $erreur): ?><div class="flash flash-error"><?= e($erreur) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<section class="card form-card">
  <div class="card-head"><h3>Informations générales</h3><span class="note">Le stage relie un apprenant à une entreprise d’accueil.</span></div>
  <?php if ($apprenants === []): ?>
  <div class="empty-state">Créez d’abord un apprenant. <a href="<?= e(url('personnes/apprenants-create.php')) ?>">Nouvel apprenant</a>.</div>
  <?php else: ?>
  <form method="post" action="<?= e(url('pedagogie/stages-create.php')) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label for="apprenant_id">Apprenant <span class="required">*</span></label><select id="apprenant_id" name="apprenant_id" required><option value="">Sélectionner…</option><?php foreach ($apprenants as $apprenant): ?><option value="<?= (int) $apprenant['id'] ?>" <?= $apprenantId === (int) $apprenant['id'] ? 'selected' : '' ?>><?= e($apprenant['prenom'] . ' ' . $apprenant['nom'] . ' · ' . $apprenant['matricule']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="entreprise_id">Entreprise partenaire</label><select id="entreprise_id" name="entreprise_id"><option value="0">— Aucune —</option><?php foreach ($entreprises as $entreprise): ?><option value="<?= (int) $entreprise['id'] ?>" <?= $entrepriseId === (int) $entreprise['id'] ? 'selected' : '' ?>><?= e($entreprise['nom']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="responsable">Responsable de stage</label><input id="responsable" name="responsable" type="text" maxlength="150" value="<?= e($responsable) ?>"></div>
      <div class="field"><label for="date_debut">Date de début <span class="required">*</span></label><input id="date_debut" name="date_debut" type="date" value="<?= e($dateDebut) ?>" required></div>
      <div class="field"><label for="date_fin">Date de fin <span class="required">*</span></label><input id="date_fin" name="date_fin" type="date" value="<?= e($dateFin) ?>" required></div>
      <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><?php foreach (['en_cours', 'termine', 'annule'] as $option): ?><option value="<?= e($option) ?>" <?= $statut === $option ? 'selected' : '' ?>><?= e(libelle_statut($option)) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="form-actions"><a class="button" href="<?= e(url('pedagogie/stages.php')) ?>">Annuler</a><button type="submit" class="button primary">Enregistrer</button></div>
  </form>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
