<?php
$pageTitle = 'Nouvelle formation | Akademia';
$active = 'formations';
$topbarTitle = 'Formations';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$requeteFilieres = db()->prepare('SELECT id, nom FROM filieres WHERE centre_id = :centre ORDER BY nom');
$requeteFilieres->execute(['centre' => $centreId]);
$filieres = $requeteFilieres->fetchAll();
$idsFilieres = array_map(static fn (array $f): int => (int) $f['id'], $filieres);

$erreurs = [];
$nom = '';
$filiereId = 0;
$duree = 0;
$frais = 0;
$statut = 'active';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $nom = post_valeur('nom');
    $filiereId = post_entier('filiere_id');
    $duree = max(0, min(255, post_entier('duree_mois')));
    $frais = max(0, post_entier('frais'));
    $statut = post_valeur('statut', 'active') === 'inactive' ? 'inactive' : 'active';

    if ($nom === '') {
        $erreurs[] = 'L’intitulé de la formation est obligatoire.';
    }
    if (!in_array($filiereId, $idsFilieres, true)) {
        $erreurs[] = 'Veuillez sélectionner une filière valide.';
    }
    if ($erreurs === []) {
        $insertion = db()->prepare('INSERT INTO formations (centre_id, filiere_id, nom, duree_mois, frais, statut)
            VALUES (:centre, :filiere, :nom, :duree, :frais, :statut)');
        $insertion->execute([
            'centre' => $centreId, 'filiere' => $filiereId, 'nom' => $nom,
            'duree' => $duree, 'frais' => $frais, 'statut' => $statut,
        ]);
        flash('success', 'La formation « ' . $nom . ' » a été créée.');
        rediriger('pedagogie/formations.php');
    }
}
?>
<div class="page-head"><div><p class="eyebrow">Formations</p><h2>Nouvelle formation</h2><p class="muted">Renseignez les informations pour créer un nouvel élément.</p></div><a class="button" href="<?= e(url('pedagogie/formations.php')) ?>">← Retour à la liste</a></div>
<?php if ($erreurs !== []): ?>
<div class="flash-stack"><?php foreach ($erreurs as $erreur): ?><div class="flash flash-error"><?= e($erreur) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<section class="card form-card">
  <div class="card-head"><h3>Informations générales</h3><span class="note">La filière rattache la formation au catalogue.</span></div>
  <?php if ($filieres === []): ?>
  <div class="empty-state">Créez d’abord une filière. <a href="<?= e(url('pedagogie/filieres-create.php')) ?>">Nouvelle filière</a>.</div>
  <?php else: ?>
  <form method="post" action="<?= e(url('pedagogie/formations-create.php')) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label for="nom">Intitulé de la formation <span class="required">*</span></label><input id="nom" name="nom" type="text" maxlength="150" value="<?= e($nom) ?>" required></div>
      <div class="field"><label for="filiere_id">Filière <span class="required">*</span></label><select id="filiere_id" name="filiere_id" required><option value="">Sélectionner…</option><?php foreach ($filieres as $filiere): ?><option value="<?= (int) $filiere['id'] ?>" <?= $filiereId === (int) $filiere['id'] ? 'selected' : '' ?>><?= e($filiere['nom']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="duree_mois">Durée (mois)</label><input id="duree_mois" name="duree_mois" type="number" min="0" max="255" value="<?= $duree ?>"></div>
      <div class="field"><label for="frais">Frais de formation (FCFA)</label><input id="frais" name="frais" type="number" min="0" step="1" value="<?= $frais ?>"></div>
      <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><option value="active" <?= $statut === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $statut === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
    </div>
    <div class="form-actions"><a class="button" href="<?= e(url('pedagogie/formations.php')) ?>">Annuler</a><button type="submit" class="button primary">Enregistrer</button></div>
  </form>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
