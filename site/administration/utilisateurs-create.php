<?php
$pageTitle = 'Nouvel utilisateur | Akademia';
$active = 'utilisateurs';
$topbarTitle = 'Utilisateurs';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$pdo = db();
$roles = ['administrateur', 'formateur'];
$statuts = ['actif', 'inactif', 'en_attente'];

$erreurs = [];
$prenom = '';
$nom = '';
$email = '';
$role = 'formateur';
$specialite = '';
$telephone = '';
$statut = 'actif';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $prenom = post_valeur('prenom');
    $nom = post_valeur('nom');
    $email = mb_strtolower(post_valeur('email'));
    $role = in_array($_POST['role'] ?? '', $roles, true) ? $_POST['role'] : 'formateur';
    $specialite = post_valeur('specialite');
    $telephone = post_valeur('telephone');
    $statut = in_array($_POST['statut'] ?? '', $statuts, true) ? $_POST['statut'] : 'actif';
    $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');
    $confirmation = (string) ($_POST['confirmation'] ?? '');

    if ($prenom === '' || $nom === '') {
        $erreurs[] = 'Le prénom et le nom sont obligatoires.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = 'L’adresse e-mail est invalide.';
    }
    if (mb_strlen($motDePasse) < 6) {
        $erreurs[] = 'Le mot de passe doit contenir au moins 6 caractères.';
    }
    if ($motDePasse !== $confirmation) {
        $erreurs[] = 'Les mots de passe ne correspondent pas.';
    }
    if ($erreurs === []) {
        $verification = $pdo->prepare('SELECT COUNT(*) AS total FROM utilisateurs WHERE email = :email');
        $verification->execute(['email' => $email]);
        if ((int) $verification->fetch()['total'] > 0) {
            $erreurs[] = 'Cette adresse e-mail est déjà utilisée.';
        }
    }

    if ($erreurs === []) {
        $insertion = $pdo->prepare('INSERT INTO utilisateurs (centre_id, nom, prenom, email, mot_de_passe, role, specialite, telephone, statut)
            VALUES (:centre, :nom, :prenom, :email, :motdepasse, :role, :specialite, :telephone, :statut)');
        $insertion->execute([
            'centre' => $centreId, 'nom' => $nom, 'prenom' => $prenom, 'email' => $email,
            'motdepasse' => password_hash($motDePasse, PASSWORD_DEFAULT), 'role' => $role,
            'specialite' => $specialite !== '' ? $specialite : null, 'telephone' => $telephone !== '' ? $telephone : null,
            'statut' => $statut,
        ]);
        flash('success', 'L’utilisateur a été créé.');
        rediriger('administration/utilisateurs.php');
    }
}
?>
<div class="page-head"><div><p class="eyebrow">Utilisateurs</p><h2>Nouvel utilisateur</h2><p class="muted">Renseignez les informations pour créer un compte.</p></div><a class="button" href="<?= e(url('administration/utilisateurs.php')) ?>">← Retour à la liste</a></div>
<?php if ($erreurs !== []): ?>
<div class="flash-stack"><?php foreach ($erreurs as $erreur): ?><div class="flash flash-error"><?= e($erreur) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<section class="card form-card">
  <div class="card-head"><h3>Informations du compte</h3></div>
  <form method="post" action="<?= e(url('administration/utilisateurs-create.php')) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label for="prenom">Prénom <span class="required">*</span></label><input id="prenom" name="prenom" type="text" maxlength="100" value="<?= e($prenom) ?>" required></div>
      <div class="field"><label for="nom">Nom <span class="required">*</span></label><input id="nom" name="nom" type="text" maxlength="100" value="<?= e($nom) ?>" required></div>
      <div class="field"><label for="email">E-mail <span class="required">*</span></label><input id="email" name="email" type="email" maxlength="150" value="<?= e($email) ?>" required></div>
      <div class="field"><label for="role">Rôle</label><select id="role" name="role"><?php foreach ($roles as $option): ?><option value="<?= e($option) ?>" <?= $role === $option ? 'selected' : '' ?>><?= e(ucfirst($option)) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="specialite">Spécialité</label><input id="specialite" name="specialite" type="text" maxlength="150" value="<?= e($specialite) ?>"></div>
      <div class="field"><label for="telephone">Téléphone</label><input id="telephone" name="telephone" type="text" maxlength="30" value="<?= e($telephone) ?>"></div>
      <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><?php foreach ($statuts as $option): ?><option value="<?= e($option) ?>" <?= $statut === $option ? 'selected' : '' ?>><?= e(libelle_statut($option)) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="mot_de_passe">Mot de passe <span class="required">*</span></label><input id="mot_de_passe" name="mot_de_passe" type="password" minlength="6" required></div>
      <div class="field"><label for="confirmation">Confirmer le mot de passe <span class="required">*</span></label><input id="confirmation" name="confirmation" type="password" minlength="6" required></div>
    </div>
    <div class="form-actions"><a class="button" href="<?= e(url('administration/utilisateurs.php')) ?>">Annuler</a><button type="submit" class="button primary">Enregistrer</button></div>
  </form>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
