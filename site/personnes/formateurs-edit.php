<?php
$pageTitle = 'Modifier formateur | Akademia';
$active = 'formateurs';
$topbarTitle = 'Formateurs';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$id = get_entier('id', post_entier('id'));
$requete = db()->prepare("SELECT * FROM utilisateurs WHERE id = :id AND centre_id = :centre AND role = 'formateur' LIMIT 1");
$requete->execute(['id' => $id, 'centre' => $centreId]);
$formateur = $requete->fetch();
if ($formateur === false) {
    flash('error', 'Formateur introuvable.');
    rediriger('personnes/formateurs.php');
}

$erreurs = [];
$nom = $formateur['nom'];
$prenom = $formateur['prenom'];
$telephone = (string) ($formateur['telephone'] ?? '');
$email = $formateur['email'];
$specialite = (string) ($formateur['specialite'] ?? '');
$statut = $formateur['statut'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_valeur('action') !== 'ouvrir') {
    verifier_csrf();
    if (post_valeur('action') === 'supprimer') {
        try {
            $suppression = db()->prepare("DELETE FROM utilisateurs WHERE id = :id AND centre_id = :centre AND role = 'formateur'");
            $suppression->execute(['id' => $id, 'centre' => $centreId]);
            if ($suppression->rowCount() > 0) {
                flash('success', 'Le formateur a été supprimé.');
            } else {
                flash('error', 'Le formateur est introuvable ou a déjà été supprimé.');
            }
        } catch (PDOException $exception) {
            flash('error', 'Suppression impossible : ce formateur est affecté à des sessions.');
        }
        rediriger('personnes/formateurs.php');
    }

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
    $verificationEmail = db()->prepare('SELECT COUNT(*) FROM utilisateurs WHERE email = :email AND id <> :id');
    $verificationEmail->execute(['email' => $email, 'id' => $id]);
    if ((int) $verificationEmail->fetchColumn() > 0) {
        $erreurs[] = 'Cette adresse e-mail est déjà utilisée.';
    }
    if ($motDePasse !== '' && mb_strlen($motDePasse) < 6) {
        $erreurs[] = 'Le nouveau mot de passe doit contenir au moins 6 caractères.';
    }

    if ($erreurs === []) {
        $sql = 'UPDATE utilisateurs SET nom = :nom, prenom = :prenom, email = :email, specialite = :specialite,
            telephone = :telephone, statut = :statut';
        $parametres = [
            'nom' => $nom, 'prenom' => $prenom, 'email' => $email,
            'specialite' => $specialite !== '' ? $specialite : null,
            'telephone' => $telephone !== '' ? $telephone : null,
            'statut' => $statut, 'id' => $id, 'centre' => $centreId,
        ];
        if ($motDePasse !== '') {
            $sql .= ', mot_de_passe = :motdepasse';
            $parametres['motdepasse'] = password_hash($motDePasse, PASSWORD_DEFAULT);
        }
        $sql .= ' WHERE id = :id AND centre_id = :centre';
        $miseAJour = db()->prepare($sql);
        $miseAJour->execute($parametres);
        flash('success', 'Le formateur a été mis à jour.');
        rediriger('personnes/formateurs.php');
    }
}
?>
<div class="page-head"><div><p class="eyebrow">Formateurs</p><h2>Modifier formateur</h2><p class="muted">Mettez à jour les informations de cet élément.</p></div><a class="button" href="<?= e(url('personnes/formateurs.php')) ?>">← Retour à la liste</a></div>
<?php if ($erreurs !== []): ?>
<div class="flash-stack"><?php foreach ($erreurs as $erreur): ?><div class="flash flash-error"><?= e($erreur) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<section class="card form-card">
  <div class="card-head"><h3>Informations du formateur</h3><span class="note">Créé le <?= e(date_fr($formateur['cree_le'])) ?></span></div>
  <form method="post" action="<?= e(url('personnes/formateurs-edit.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="form-grid">
      <div class="field"><label for="nom">Nom <span class="required">*</span></label><input id="nom" name="nom" type="text" maxlength="100" value="<?= e($nom) ?>" required></div>
      <div class="field"><label for="prenom">Prénoms <span class="required">*</span></label><input id="prenom" name="prenom" type="text" maxlength="100" value="<?= e($prenom) ?>" required></div>
      <div class="field"><label for="telephone">Téléphone</label><input id="telephone" name="telephone" type="text" maxlength="30" value="<?= e($telephone) ?>"></div>
      <div class="field"><label for="email">E-mail <span class="required">*</span></label><input id="email" name="email" type="email" maxlength="150" value="<?= e($email) ?>" required></div>
      <div class="field"><label for="specialite">Spécialité</label><input id="specialite" name="specialite" type="text" maxlength="150" value="<?= e($specialite) ?>"></div>
      <div class="field"><label for="mot_de_passe">Nouveau mot de passe</label><input id="mot_de_passe" name="mot_de_passe" type="password" minlength="6" placeholder="Laisser vide pour ne pas changer"></div>
      <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><?php foreach (['actif', 'inactif', 'en_attente'] as $option): ?><option value="<?= e($option) ?>" <?= $statut === $option ? 'selected' : '' ?>><?= e(libelle_statut($option)) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="form-actions">
      <a class="button" href="<?= e(url('personnes/formateurs.php')) ?>">Annuler</a>
      <button type="submit" class="button primary" name="action" value="enregistrer">Enregistrer</button>
      <button type="submit" class="button btn-danger" name="action" value="supprimer" onclick="return confirm('Supprimer ce formateur ?');">Supprimer</button>
    </div>
  </form>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
