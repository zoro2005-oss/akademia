<?php
$pageTitle = 'Nouvelle filière | Akademia';
$active = 'filieres';
$topbarTitle = 'Filières';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$erreurs = [];
$nom = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $nom = post_valeur('nom');
    $statut = post_valeur('statut', 'active') === 'inactive' ? 'inactive' : 'active';

    if ($nom === '') {
        $erreurs[] = 'Le nom de la filière est obligatoire.';
    }
    if (mb_strlen($nom) > 150) {
        $erreurs[] = 'Le nom ne peut pas dépasser 150 caractères.';
    }

    if ($erreurs === []) {
        $insertion = db()->prepare('INSERT INTO filieres (centre_id, nom, statut) VALUES (:centre, :nom, :statut)');
        $insertion->execute(['centre' => $centreId, 'nom' => $nom, 'statut' => $statut]);
        flash('success', 'La filière « ' . $nom . ' » a été créée.');
        rediriger('pedagogie/filieres.php');
    }
}
?>
<div class="page-head"><div><p class="eyebrow">Filières</p><h2>Nouvelle filière</h2><p class="muted">Renseignez les informations pour créer un nouvel élément.</p></div><a class="button" href="<?= e(url('pedagogie/filieres.php')) ?>">← Retour à la liste</a></div>
<?php if ($erreurs !== []): ?>
<div class="flash-stack"><?php foreach ($erreurs as $erreur): ?><div class="flash flash-error"><?= e($erreur) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<section class="card form-card">
  <div class="card-head"><h3>Informations générales</h3><span class="note">Seul le nom est obligatoire.</span></div>
  <form method="post" action="<?= e(url('pedagogie/filieres-create.php')) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label for="nom">Nom de la filière <span class="required">*</span></label><input id="nom" name="nom" type="text" maxlength="150" value="<?= e($nom) ?>" required></div>
      <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
    </div>
    <div class="form-actions"><a class="button" href="<?= e(url('pedagogie/filieres.php')) ?>">Annuler</a><button type="submit" class="button primary">Enregistrer</button></div>
  </form>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
