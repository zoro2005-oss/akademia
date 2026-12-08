<?php
$pageTitle = 'Modifier utilisateur | Akademia';
$active = 'utilisateurs';
$topbarTitle = 'Utilisateurs';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$pdo = db();
$id = get_entier('id', post_entier('id'));
$idCourant = (int) ($utilisateurSession['id'] ?? 0);

$requete = $pdo->prepare('SELECT * FROM utilisateurs WHERE id = :id AND centre_id = :centre LIMIT 1');
$requete->execute(['id' => $id, 'centre' => $centreId]);
$utilisateur = $requete->fetch();
if ($utilisateur === false) {
    flash('error', 'Utilisateur introuvable.');
    rediriger('administration/utilisateurs.php');
}

$roles = ['administrateur', 'formateur'];
$statuts = ['actif', 'inactif', 'en_attente'];
$estSoiMeme = $id === $idCourant;

$erreurs = [];
$prenom = $utilisateur['prenom'];
$nom = $utilisateur['nom'];
$email = $utilisateur['email'];
$role = $utilisateur['role'];
$specialite = (string) ($utilisateur['specialite'] ?? '');
$telephone = (string) ($utilisateur['telephone'] ?? '');
$statut = $utilisateur['statut'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_valeur('action') !== 'ouvrir') {
    verifier_csrf();

    if (post_valeur('action') === 'supprimer') {
        if ($estSoiMeme) {
            flash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
            rediriger('administration/utilisateurs.php');
        }
        try {
            $suppression = $pdo->prepare('DELETE FROM utilisateurs WHERE id = :id AND centre_id = :centre');
            $suppression->execute(['id' => $id, 'centre' => $centreId]);
            if ($suppression->rowCount() > 0) {
                flash('success', 'L’utilisateur a été supprimé.');
            } else {
                flash('error', 'L’utilisateur est introuvable ou a déjà été supprimé.');
            }
        } catch (PDOException $exception) {
            flash('error', 'Suppression impossible : cet utilisateur est lié à des sessions ou évaluations.');
        }
        rediriger('administration/utilisateurs.php');
    }

    $prenom = post_valeur('prenom');
    $nom = post_valeur('nom');
    $email = mb_strtolower(post_valeur('email'));
    $role = in_array($_POST['role'] ?? '', $roles, true) ? $_POST['role'] : $utilisateur['role'];
    $specialite = post_valeur('specialite');
    $telephone = post_valeur('telephone');
    $statut = in_array($_POST['statut'] ?? '', $statuts, true) ? $_POST['statut'] : $utilisateur['statut'];
    $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');
    $confirmation = (string) ($_POST['confirmation'] ?? '');

    if ($estSoiMeme) {
        $role = $utilisateur['role'];
        $statut = $utilisateur['statut'];
    }
    if ($prenom === '' || $nom === '') {
        $erreurs[] = 'Le prénom et le nom sont obligatoires.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = 'L’adresse e-mail est invalide.';
    }
    if ($motDePasse !== '' && mb_strlen($motDePasse) < 6) {
        $erreurs[] = 'Le mot de passe doit contenir au moins 6 caractères.';
    }
    if ($motDePasse !== $confirmation) {
        $erreurs[] = 'Les mots de passe ne correspondent pas.';
    }
    if ($erreurs === []) {
        $verification = $pdo->prepare('SELECT COUNT(*) AS total FROM utilisateurs WHERE email = :email AND id <> :id');
        $verification->execute(['email' => $email, 'id' => $id]);
        if ((int) $verification->fetch()['total'] > 0) {
            $erreurs[] = 'Cette adresse e-mail est déjà utilisée.';
        }
    }

    if ($erreurs === []) {
        $parametres = [
            'nom' => $nom, 'prenom' => $prenom, 'email' => $email, 'role' => $role,
            'specialite' => $specialite !== '' ? $specialite : null, 'telephone' => $telephone !== '' ? $telephone : null,
            'statut' => $statut, 'id' => $id, 'centre' => $centreId,
        ];
        $sql = 'UPDATE utilisateurs SET nom = :nom, prenom = :prenom, email = :email, role = :role,
            specialite = :specialite, telephone = :telephone, statut = :statut';
        if ($motDePasse !== '') {
            $sql .= ', mot_de_passe = :motdepasse';
            $parametres['motdepasse'] = password_hash($motDePasse, PASSWORD_DEFAULT);
        }
        $sql .= ' WHERE id = :id AND centre_id = :centre';
        $miseAJour = $pdo->prepare($sql);
        $miseAJour->execute($parametres);
        flash('success', 'L’utilisateur a été mis à jour.');
        rediriger('administration/utilisateurs.php');
    }
}
?>
<div class="page-head"><div><p class="eyebrow">Utilisateurs</p><h2>Modifier utilisateur</h2><p class="muted">Mettez à jour les informations de ce compte.</p></div><a class="button" href="<?= e(url('administration/utilisateurs.php')) ?>">← Retour à la liste</a></div>
<?php if ($erreurs !== []): ?>
<div class="flash-stack"><?php foreach ($erreurs as $erreur): ?><div class="flash flash-error"><?= e($erreur) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<section class="card form-card">
  <div class="card-head"><h3>Informations du compte</h3><span class="note">Créé le <?= e(date_heure_fr($utilisateur['cree_le'])) ?></span></div>
  <form method="post" action="<?= e(url('administration/utilisateurs-edit.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="form-grid">
      <div class="field"><label for="prenom">Prénom <span class="required">*</span></label><input id="prenom" name="prenom" type="text" maxlength="100" value="<?= e($prenom) ?>" required></div>
      <div class="field"><label for="nom">Nom <span class="required">*</span></label><input id="nom" name="nom" type="text" maxlength="100" value="<?= e($nom) ?>" required></div>
      <div class="field"><label for="email">E-mail <span class="required">*</span></label><input id="email" name="email" type="email" maxlength="150" value="<?= e($email) ?>" required></div>
      <div class="field"><label for="role">Rôle</label><select id="role" name="role" <?= $estSoiMeme ? 'disabled' : '' ?>><?php foreach ($roles as $option): ?><option value="<?= e($option) ?>" <?= $role === $option ? 'selected' : '' ?>><?= e(ucfirst($option)) ?></option><?php endforeach; ?></select><?php if ($estSoiMeme): ?><input type="hidden" name="role" value="<?= e($role) ?>"><small class="note">Vous ne pouvez pas modifier votre propre rôle.</small><?php endif; ?></div>
      <div class="field"><label for="specialite">Spécialité</label><input id="specialite" name="specialite" type="text" maxlength="150" value="<?= e($specialite) ?>"></div>
      <div class="field"><label for="telephone">Téléphone</label><input id="telephone" name="telephone" type="text" maxlength="30" value="<?= e($telephone) ?>"></div>
      <div class="field"><label for="statut">Statut</label><select id="statut" name="statut" <?= $estSoiMeme ? 'disabled' : '' ?>><?php foreach ($statuts as $option): ?><option value="<?= e($option) ?>" <?= $statut === $option ? 'selected' : '' ?>><?= e(libelle_statut($option)) ?></option><?php endforeach; ?></select><?php if ($estSoiMeme): ?><input type="hidden" name="statut" value="<?= e($statut) ?>"><?php endif; ?></div>
      <div class="field"><label for="mot_de_passe">Nouveau mot de passe</label><input id="mot_de_passe" name="mot_de_passe" type="password" minlength="6" placeholder="Laisser vide pour ne pas changer"></div>
      <div class="field"><label for="confirmation">Confirmer</label><input id="confirmation" name="confirmation" type="password" minlength="6"></div>
    </div>
    <div class="form-actions">
      <a class="button" href="<?= e(url('administration/utilisateurs.php')) ?>">Annuler</a>
      <button type="submit" class="button primary" name="action" value="enregistrer">Enregistrer</button>
      <?php if (!$estSoiMeme): ?><button type="submit" class="button btn-danger" name="action" value="supprimer" onclick="return confirm('Supprimer cet utilisateur ?');">Supprimer</button><?php endif; ?>
    </div>
  </form>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
