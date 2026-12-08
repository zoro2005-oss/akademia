<?php
$pageTitle = 'Modifier apprenant | Akademia';
$active = 'apprenants';
$topbarTitle = 'Apprenants';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$id = get_entier('id', post_entier('id'));
$requete = db()->prepare('SELECT * FROM apprenants WHERE id = :id AND centre_id = :centre LIMIT 1');
$requete->execute(['id' => $id, 'centre' => $centreId]);
$apprenant = $requete->fetch();
if ($apprenant === false) {
    flash('error', 'Apprenant introuvable.');
    rediriger('personnes/apprenants.php');
}

$erreurs = [];
$matricule = $apprenant['matricule'];
$nom = $apprenant['nom'];
$prenom = $apprenant['prenom'];
$dateNaissance = (string) ($apprenant['date_naissance'] ?? '');
$telephone = (string) ($apprenant['telephone'] ?? '');
$email = (string) ($apprenant['email'] ?? '');
$statut = $apprenant['statut'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_valeur('action') !== 'ouvrir') {
    verifier_csrf();
    if (post_valeur('action') === 'supprimer') {
        try {
            $suppression = db()->prepare('DELETE FROM apprenants WHERE id = :id AND centre_id = :centre');
            $suppression->execute(['id' => $id, 'centre' => $centreId]);
            if ($suppression->rowCount() > 0) {
                flash('success', 'L’apprenant a été supprimé.');
            } else {
                flash('error', 'L’apprenant est introuvable ou a déjà été supprimé.');
            }
        } catch (PDOException $exception) {
            flash('error', 'Suppression impossible : des inscriptions ou évaluations sont liées à cet apprenant.');
        }
        rediriger('personnes/apprenants.php');
    }

    $matricule = post_valeur('matricule');
    $nom = post_valeur('nom');
    $prenom = post_valeur('prenom');
    $dateNaissance = post_valeur('date_naissance');
    $telephone = post_valeur('telephone');
    $email = post_valeur('email');
    $statut = in_array($_POST['statut'] ?? '', ['actif', 'inactif', 'en_attente'], true) ? $_POST['statut'] : 'actif';

    if ($matricule === '') {
        $erreurs[] = 'Le matricule est obligatoire.';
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
        $miseAJour = db()->prepare('UPDATE apprenants SET matricule = :matricule, nom = :nom, prenom = :prenom,
            date_naissance = :naissance, telephone = :telephone, email = :email, statut = :statut
            WHERE id = :id AND centre_id = :centre');
        $miseAJour->execute([
            'matricule' => $matricule, 'nom' => $nom, 'prenom' => $prenom,
            'naissance' => $dateNaissance !== '' ? $dateNaissance : null,
            'telephone' => $telephone !== '' ? $telephone : null,
            'email' => $email !== '' ? $email : null,
            'statut' => $statut, 'id' => $id, 'centre' => $centreId,
        ]);
        flash('success', 'L’apprenant a été mis à jour.');
        rediriger('personnes/apprenants.php');
    }
}
?>
<div class="page-head"><div><p class="eyebrow">Apprenants</p><h2>Modifier apprenant</h2><p class="muted">Mettez à jour les informations de cet élément.</p></div><a class="button" href="<?= e(url('personnes/apprenants.php')) ?>">← Retour à la liste</a></div>
<?php if ($erreurs !== []): ?>
<div class="flash-stack"><?php foreach ($erreurs as $erreur): ?><div class="flash flash-error"><?= e($erreur) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<section class="card form-card">
  <div class="card-head"><h3>Informations de l’apprenant</h3><span class="note">Créé le <?= e(date_fr($apprenant['cree_le'])) ?></span></div>
  <form method="post" action="<?= e(url('personnes/apprenants-edit.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="form-grid">
      <div class="field"><label for="matricule">Matricule <span class="required">*</span></label><input id="matricule" name="matricule" type="text" maxlength="30" value="<?= e($matricule) ?>" required></div>
      <div class="field"><label for="nom">Nom <span class="required">*</span></label><input id="nom" name="nom" type="text" maxlength="100" value="<?= e($nom) ?>" required></div>
      <div class="field"><label for="prenom">Prénoms <span class="required">*</span></label><input id="prenom" name="prenom" type="text" maxlength="100" value="<?= e($prenom) ?>" required></div>
      <div class="field"><label for="date_naissance">Date de naissance</label><input id="date_naissance" name="date_naissance" type="date" value="<?= e($dateNaissance) ?>"></div>
      <div class="field"><label for="telephone">Téléphone</label><input id="telephone" name="telephone" type="text" maxlength="30" value="<?= e($telephone) ?>"></div>
      <div class="field"><label for="email">E-mail</label><input id="email" name="email" type="email" maxlength="150" value="<?= e($email) ?>"></div>
      <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><?php foreach (['actif', 'inactif', 'en_attente'] as $option): ?><option value="<?= e($option) ?>" <?= $statut === $option ? 'selected' : '' ?>><?= e(libelle_statut($option)) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="form-actions">
      <a class="button" href="<?= e(url('personnes/apprenants.php')) ?>">Annuler</a>
      <button type="submit" class="button primary" name="action" value="enregistrer">Enregistrer</button>
      <button type="submit" class="button btn-danger" name="action" value="supprimer" onclick="return confirm('Supprimer cet apprenant ?');">Supprimer</button>
    </div>
  </form>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
