<?php
$pageTitle = 'Modifier stage | Akademia';
$active = 'stages';
$topbarTitle = 'Stages';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$pdo = db();
$id = get_entier('id', post_entier('id'));

$requete = $pdo->prepare('SELECT * FROM stages WHERE id = :id AND centre_id = :centre LIMIT 1');
$requete->execute(['id' => $id, 'centre' => $centreId]);
$stage = $requete->fetch();
if ($stage === false) {
    flash('error', 'Stage introuvable.');
    rediriger('pedagogie/stages.php');
}

$requeteApprenants = $pdo->prepare('SELECT id, nom, prenom, matricule FROM apprenants WHERE centre_id = :centre ORDER BY nom, prenom');
$requeteApprenants->execute(['centre' => $centreId]);
$apprenants = $requeteApprenants->fetchAll();
$idsApprenants = array_map(static fn (array $a): int => (int) $a['id'], $apprenants);

$requeteEntreprises = $pdo->prepare('SELECT id, nom FROM entreprises WHERE centre_id = :centre ORDER BY nom');
$requeteEntreprises->execute(['centre' => $centreId]);
$entreprises = $requeteEntreprises->fetchAll();
$idsEntreprises = array_map(static fn (array $e): int => (int) $e['id'], $entreprises);

$erreurs = [];
$apprenantId = (int) $stage['apprenant_id'];
$entrepriseId = (int) ($stage['entreprise_id'] ?? 0);
$dateDebut = $stage['date_debut'];
$dateFin = $stage['date_fin'];
$responsable = (string) ($stage['responsable'] ?? '');
$statut = $stage['statut'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_valeur('action') !== 'ouvrir') {
    verifier_csrf();
    if (post_valeur('action') === 'supprimer') {
        $suppression = $pdo->prepare('DELETE FROM stages WHERE id = :id AND centre_id = :centre');
        $suppression->execute(['id' => $id, 'centre' => $centreId]);
        if ($suppression->rowCount() > 0) {
            flash('success', 'Le stage a été supprimé.');
        } else {
            flash('error', 'Le stage est introuvable ou a déjà été supprimé.');
        }
        rediriger('pedagogie/stages.php');
    }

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
        $miseAJour = $pdo->prepare('UPDATE stages SET apprenant_id = :apprenant, entreprise_id = :entreprise, date_debut = :debut,
            date_fin = :fin, responsable = :responsable, statut = :statut WHERE id = :id AND centre_id = :centre');
        $miseAJour->execute([
            'apprenant' => $apprenantId, 'entreprise' => $entrepriseId ?: null, 'debut' => $dateDebut, 'fin' => $dateFin,
            'responsable' => $responsable !== '' ? $responsable : null, 'statut' => $statut, 'id' => $id, 'centre' => $centreId,
        ]);
        flash('success', 'Le stage a été mis à jour.');
        rediriger('pedagogie/stages.php');
    }
}
?>
<div class="page-head"><div><p class="eyebrow">Stages</p><h2>Modifier stage</h2><p class="muted">Mettez à jour les informations de cet élément.</p></div><a class="button" href="<?= e(url('pedagogie/stages.php')) ?>">← Retour à la liste</a></div>
<?php if ($erreurs !== []): ?>
<div class="flash-stack"><?php foreach ($erreurs as $erreur): ?><div class="flash flash-error"><?= e($erreur) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<section class="card form-card">
  <div class="card-head"><h3>Informations du stage</h3><span class="note">Créé le <?= e(date_fr($stage['cree_le'])) ?></span></div>
  <form method="post" action="<?= e(url('pedagogie/stages-edit.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="form-grid">
      <div class="field"><label for="apprenant_id">Apprenant <span class="required">*</span></label><select id="apprenant_id" name="apprenant_id" required><?php foreach ($apprenants as $apprenant): ?><option value="<?= (int) $apprenant['id'] ?>" <?= $apprenantId === (int) $apprenant['id'] ? 'selected' : '' ?>><?= e($apprenant['prenom'] . ' ' . $apprenant['nom'] . ' · ' . $apprenant['matricule']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="entreprise_id">Entreprise partenaire</label><select id="entreprise_id" name="entreprise_id"><option value="0">— Aucune —</option><?php foreach ($entreprises as $entreprise): ?><option value="<?= (int) $entreprise['id'] ?>" <?= $entrepriseId === (int) $entreprise['id'] ? 'selected' : '' ?>><?= e($entreprise['nom']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="responsable">Responsable de stage</label><input id="responsable" name="responsable" type="text" maxlength="150" value="<?= e($responsable) ?>"></div>
      <div class="field"><label for="date_debut">Date de début <span class="required">*</span></label><input id="date_debut" name="date_debut" type="date" value="<?= e($dateDebut) ?>" required></div>
      <div class="field"><label for="date_fin">Date de fin <span class="required">*</span></label><input id="date_fin" name="date_fin" type="date" value="<?= e($dateFin) ?>" required></div>
      <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><?php foreach (['en_cours', 'termine', 'annule'] as $option): ?><option value="<?= e($option) ?>" <?= $statut === $option ? 'selected' : '' ?>><?= e(libelle_statut($option)) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="form-actions">
      <a class="button" href="<?= e(url('pedagogie/stages.php')) ?>">Annuler</a>
      <button type="submit" class="button primary" name="action" value="enregistrer">Enregistrer</button>
      <button type="submit" class="button btn-danger" name="action" value="supprimer" onclick="return confirm('Supprimer ce stage ?');">Supprimer</button>
    </div>
  </form>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
