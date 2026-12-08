<?php
$pageTitle = 'Nouveau formateur | Akademia';
$active = 'formateurs';
$topbarTitle = 'Formateurs';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$erreurs = [];
$nom = '';
$prenom = '';
$telephone = '';
$email = '';
$specialite = '';
$statut = 'actif';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $nom = post_valeur('nom');
    $prenom = post_valeur('prenom');
    $telephone = post_valeur('telephone');
    $email = post_valeur('email');
    $specialite = post_valeur('specialite');
    $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');
    $statut = in_array($_POST['statut'] ?? '', ['actif', 'inactif', 'en_attente'], true) ? $_POST['statut'] : 'actif';

    if ($nom === '' || $prenom === '') {
        $erreurs[] = 'Le nom et le prénom sont obligatoires.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = 'Une adresse e-mail valide est obligatoire.';
    }
    if (mb_strlen($motDePasse) < 6) {
        $erreurs[] = 'Le mot de passe doit contenir au moins 6 caractères.';
    }
    $verificationEmail = db()->prepare('SELECT COUNT(*) FROM utilisateurs WHERE email = :email');
    $verificationEmail->execute(['email' => $email]);
    if ((int) $verificationEmail->fetchColumn() > 0) {
        $erreurs[] = 'Cette adresse e-mail est déjà utilisée.';
    }

    if ($erreurs === []) {
        $insertion = db()->prepare("INSERT INTO utilisateurs (centre_id, nom, prenom, email, mot_de_passe, role, specialite, telephone, statut)
            VALUES (:centre, :nom, :prenom, :email, :motdepasse, 'formateur', :specialite, :telephone, :statut)");
        $insertion->execute([
            'centre' => $centreId, 'nom' => $nom, 'prenom' => $prenom, 'email' => $email,
            'motdepasse' => password_hash($motDePasse, PASSWORD_DEFAULT),
            'specialite' => $specialite !== '' ? $specialite : null,
            'telephone' => $telephone !== '' ? $telephone : null,
            'statut' => $statut,
        ]);
        flash('success', 'Le formateur « ' . $prenom . ' ' . $nom . ' » a été créé.');
        rediriger('personnes/formateurs.php');
    }
}
?>
<div class="page-head"><div><p class="eyebrow">Formateurs</p><h2>Nouveau formateur</h2><p class="muted">Renseignez les informations pour créer un nouvel élément.</p></div><a class="button" href="<?= e(url('personnes/formateurs.php')) ?>">← Retour à la liste</a></div>
<?php if ($erreurs !== []): ?>
<div class="flash-stack"><?php foreach ($erreurs as $erreur): ?><div class="flash flash-error"><?= e($erreur) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<section class="card form-card">
  <div class="card-head"><h3>Informations générales</h3><span class="note">Le formateur pourra se connecter avec cet e-mail.</span></div>
  <form method="post" action="<?= e(url('personnes/formateurs-create.php')) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label for="nom">Nom <span class="required">*</span></label><input id="nom" name="nom" type="text" maxlength="100" value="<?= e($nom) ?>" required></div>
      <div class="field"><label for="prenom">Prénoms <span class="required">*</span></label><input id="prenom" name="prenom" type="text" maxlength="100" value="<?= e($prenom) ?>" required></div>
      <div class="field"><label for="telephone">Téléphone</label><input id="telephone" name="telephone" type="text" maxlength="30" value="<?= e($telephone) ?>"></div>
      <div class="field"><label for="email">E-mail <span class="required">*</span></label><input id="email" name="email" type="email" maxlength="150" value="<?= e($email) ?>" required></div>
      <div class="field"><label for="specialite">Spécialité</label><input id="specialite" name="specialite" type="text" maxlength="150" value="<?= e($specialite) ?>"></div>
      <div class="field"><label for="mot_de_passe">Mot de passe <span class="required">*</span></label><input id="mot_de_passe" name="mot_de_passe" type="password" minlength="6" required></div>
      <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><?php foreach (['actif', 'inactif', 'en_attente'] as $option): ?><option value="<?= e($option) ?>" <?= $statut === $option ? 'selected' : '' ?>><?= e(libelle_statut($option)) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="form-actions"><a class="button" href="<?= e(url('personnes/formateurs.php')) ?>">Annuler</a><button type="submit" class="button primary">Enregistrer</button></div>
  </form>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
