<?php
$pageTitle = 'Modifier filière | Akademia';
$active = 'filieres';
$topbarTitle = 'Filières';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$id = get_entier('id', post_entier('id'));

$requete = db()->prepare('SELECT * FROM filieres WHERE id = :id AND centre_id = :centre LIMIT 1');
$requete->execute(['id' => $id, 'centre' => $centreId]);
$filiere = $requete->fetch();

if ($filiere === false) {
    flash('error', 'Filière introuvable.');
    rediriger('pedagogie/filieres.php');
}

$erreurs = [];
$nom = $filiere['nom'];
$statut = $filiere['statut'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_valeur('action') !== 'ouvrir') {
    verifier_csrf();
    $action = post_valeur('action', 'enregistrer');

    if ($action === 'supprimer') {
        try {
            $suppression = db()->prepare('DELETE FROM filieres WHERE id = :id AND centre_id = :centre');
            $suppression->execute(['id' => $id, 'centre' => $centreId]);
            if ($suppression->rowCount() > 0) {
                flash('success', 'La filière a été supprimée.');
            } else {
                flash('error', 'La filière est introuvable ou a déjà été supprimée.');
            }
        } catch (PDOException $exception) {
            flash('error', 'Suppression impossible : des formations utilisent encore cette filière.');
        }
        rediriger('pedagogie/filieres.php');
    }

    $nom = post_valeur('nom');
    $statut = post_valeur('statut', 'active') === 'inactive' ? 'inactive' : 'active';

    if ($nom === '') {
        $erreurs[] = 'Le nom de la filière est obligatoire.';
    }
    if (mb_strlen($nom) > 150) {
        $erreurs[] = 'Le nom ne peut pas dépasser 150 caractères.';
    }

    if ($erreurs === []) {
        $miseAJour = db()->prepare('UPDATE filieres SET nom = :nom, statut = :statut WHERE id = :id AND centre_id = :centre');
        $miseAJour->execute(['nom' => $nom, 'statut' => $statut, 'id' => $id, 'centre' => $centreId]);
        flash('success', 'La filière a été mise à jour.');
        rediriger('pedagogie/filieres.php');
    }
}
?>
<div class="page-head"><div><p class="eyebrow">Filières</p><h2>Modifier filière</h2><p class="muted">Mettez à jour les informations de cet élément.</p></div><a class="button" href="<?= e(url('pedagogie/filieres.php')) ?>">← Retour à la liste</a></div>
<?php if ($erreurs !== []): ?>
<div class="flash-stack"><?php foreach ($erreurs as $erreur): ?><div class="flash flash-error"><?= e($erreur) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<section class="card form-card">
  <div class="card-head"><h3>Informations de la filière</h3><span class="note">Créée le <?= e(date_fr($filiere['cree_le'])) ?></span></div>
  <form method="post" action="<?= e(url('pedagogie/filieres-edit.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="form-grid">
      <div class="field"><label for="nom">Nom de la filière <span class="required">*</span></label><input id="nom" name="nom" type="text" maxlength="150" value="<?= e($nom) ?>" required></div>
      <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><option value="active" <?= $statut === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $statut === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
    </div>
    <div class="form-actions">
      <a class="button" href="<?= e(url('pedagogie/filieres.php')) ?>">Annuler</a>
      <button type="submit" class="button primary" name="action" value="enregistrer">Enregistrer</button>
      <button type="submit" class="button btn-danger" name="action" value="supprimer" onclick="return confirm('Supprimer cette filière ?');">Supprimer</button>
    </div>
  </form>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
