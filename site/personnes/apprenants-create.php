<?php
$pageTitle = 'Nouvel apprenant | Akademia';
$active = 'apprenants';
$topbarTitle = 'Apprenants';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$erreurs = [];
$matricule = generer_reference('apprenants', 'matricule', 'APP', $centreId);
$nom = '';
$prenom = '';
$dateNaissance = '';
$telephone = '';
$email = '';
$statut = 'actif';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $matricule = post_valeur('matricule');
    $nom = post_valeur('nom');
    $prenom = post_valeur('prenom');
    $dateNaissance = post_valeur('date_naissance');
    $telephone = post_valeur('telephone');
    $email = post_valeur('email');
    $statut = in_array($_POST['statut'] ?? '', ['actif', 'inactif', 'en_attente'], true) ? $_POST['statut'] : 'actif';

    if ($matricule === '') {
        $matricule = generer_reference('apprenants', 'matricule', 'APP', $centreId);
    }
    if ($nom === '' || $prenom === '') {
        $erreurs[] = 'Le nom et le prénom sont obligatoires.';
    }
    if ($dateNaissance !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateNaissance)) {
        $erreurs[] = 'La date de naissance est invalide.';
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = 'L’adresse e-mail est invalide.';
    }

    if ($erreurs === []) {
        $insertion = db()->prepare('INSERT INTO apprenants (centre_id, matricule, nom, prenom, date_naissance, telephone, email, statut)
            VALUES (:centre, :matricule, :nom, :prenom, :naissance, :telephone, :email, :statut)');
        $insertion->execute([
            'centre' => $centreId, 'matricule' => $matricule, 'nom' => $nom, 'prenom' => $prenom,
            'naissance' => $dateNaissance !== '' ? $dateNaissance : null,
            'telephone' => $telephone !== '' ? $telephone : null,
            'email' => $email !== '' ? $email : null,
            'statut' => $statut,
        ]);
        flash('success', 'L’apprenant « ' . $prenom . ' ' . $nom . ' » a été créé.');
        rediriger('personnes/apprenants.php');
    }
}
?>
<div class="page-head"><div><p class="eyebrow">Apprenants</p><h2>Nouvel apprenant</h2><p class="muted">Renseignez les informations pour créer un nouvel élément.</p></div><a class="button" href="<?= e(url('personnes/apprenants.php')) ?>">← Retour à la liste</a></div>
<?php if ($erreurs !== []): ?>
<div class="flash-stack"><?php foreach ($erreurs as $erreur): ?><div class="flash flash-error"><?= e($erreur) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<section class="card form-card">
  <div class="card-head"><h3>Informations générales</h3><span class="note">Le matricule est généré automatiquement si laissé vide.</span></div>
  <form method="post" action="<?= e(url('personnes/apprenants-create.php')) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label for="matricule">Matricule</label><input id="matricule" name="matricule" type="text" maxlength="30" value="<?= e($matricule) ?>"></div>
      <div class="field"><label for="nom">Nom <span class="required">*</span></label><input id="nom" name="nom" type="text" maxlength="100" value="<?= e($nom) ?>" required></div>
      <div class="field"><label for="prenom">Prénoms <span class="required">*</span></label><input id="prenom" name="prenom" type="text" maxlength="100" value="<?= e($prenom) ?>" required></div>
      <div class="field"><label for="date_naissance">Date de naissance</label><input id="date_naissance" name="date_naissance" type="date" value="<?= e($dateNaissance) ?>"></div>
      <div class="field"><label for="telephone">Téléphone</label><input id="telephone" name="telephone" type="text" maxlength="30" value="<?= e($telephone) ?>"></div>
      <div class="field"><label for="email">E-mail</label><input id="email" name="email" type="email" maxlength="150" value="<?= e($email) ?>"></div>
      <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><?php foreach (['actif', 'inactif', 'en_attente'] as $option): ?><option value="<?= e($option) ?>" <?= $statut === $option ? 'selected' : '' ?>><?= e(libelle_statut($option)) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="form-actions"><a class="button" href="<?= e(url('personnes/apprenants.php')) ?>">Annuler</a><button type="submit" class="button primary">Enregistrer</button></div>
  </form>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
