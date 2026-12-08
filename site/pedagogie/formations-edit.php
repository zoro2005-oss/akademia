<?php
$pageTitle = 'Modifier formation | Akademia';
$active = 'formations';
$topbarTitle = 'Formations';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$id = get_entier('id', post_entier('id'));

$requete = db()->prepare('SELECT * FROM formations WHERE id = :id AND centre_id = :centre LIMIT 1');
$requete->execute(['id' => $id, 'centre' => $centreId]);
$formation = $requete->fetch();
if ($formation === false) {
    flash('error', 'Formation introuvable.');
    rediriger('pedagogie/formations.php');
}

$requeteFilieres = db()->prepare('SELECT id, nom FROM filieres WHERE centre_id = :centre ORDER BY nom');
$requeteFilieres->execute(['centre' => $centreId]);
$filieres = $requeteFilieres->fetchAll();
$idsFilieres = array_map(static fn (array $f): int => (int) $f['id'], $filieres);

$erreurs = [];
$nom = $formation['nom'];
$filiereId = (int) $formation['filiere_id'];
$duree = (int) $formation['duree_mois'];
$frais = (int) $formation['frais'];
$statut = $formation['statut'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_valeur('action') !== 'ouvrir') {
    verifier_csrf();
    if (post_valeur('action') === 'supprimer') {
        try {
            $suppression = db()->prepare('DELETE FROM formations WHERE id = :id AND centre_id = :centre');
            $suppression->execute(['id' => $id, 'centre' => $centreId]);
            if ($suppression->rowCount() > 0) {
                flash('success', 'La formation a été supprimée.');
            } else {
                flash('error', 'La formation est introuvable ou a déjà été supprimée.');
            }
        } catch (PDOException $exception) {
            flash('error', 'Suppression impossible : des sessions ou inscriptions utilisent cette formation.');
        }
        rediriger('pedagogie/formations.php');
    }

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
        $miseAJour = db()->prepare('UPDATE formations SET filiere_id = :filiere, nom = :nom, duree_mois = :duree, frais = :frais, statut = :statut
            WHERE id = :id AND centre_id = :centre');
        $miseAJour->execute([
            'filiere' => $filiereId, 'nom' => $nom, 'duree' => $duree, 'frais' => $frais,
            'statut' => $statut, 'id' => $id, 'centre' => $centreId,
        ]);
        flash('success', 'La formation a été mise à jour.');
        rediriger('pedagogie/formations.php');
    }
}
?>
<div class="page-head"><div><p class="eyebrow">Formations</p><h2>Modifier formation</h2><p class="muted">Mettez à jour les informations de cet élément.</p></div><a class="button" href="<?= e(url('pedagogie/formations.php')) ?>">← Retour à la liste</a></div>
<?php if ($erreurs !== []): ?>
<div class="flash-stack"><?php foreach ($erreurs as $erreur): ?><div class="flash flash-error"><?= e($erreur) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<section class="card form-card">
  <div class="card-head"><h3>Informations de la formation</h3><span class="note">Créée le <?= e(date_fr($formation['cree_le'])) ?></span></div>
  <form method="post" action="<?= e(url('pedagogie/formations-edit.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="form-grid">
      <div class="field"><label for="nom">Intitulé de la formation <span class="required">*</span></label><input id="nom" name="nom" type="text" maxlength="150" value="<?= e($nom) ?>" required></div>
      <div class="field"><label for="filiere_id">Filière <span class="required">*</span></label><select id="filiere_id" name="filiere_id" required><?php foreach ($filieres as $filiere): ?><option value="<?= (int) $filiere['id'] ?>" <?= $filiereId === (int) $filiere['id'] ? 'selected' : '' ?>><?= e($filiere['nom']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="duree_mois">Durée (mois)</label><input id="duree_mois" name="duree_mois" type="number" min="0" max="255" value="<?= $duree ?>"></div>
      <div class="field"><label for="frais">Frais de formation (FCFA)</label><input id="frais" name="frais" type="number" min="0" value="<?= $frais ?>"></div>
      <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><option value="active" <?= $statut === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $statut === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
    </div>
    <div class="form-actions">
      <a class="button" href="<?= e(url('pedagogie/formations.php')) ?>">Annuler</a>
      <button type="submit" class="button primary" name="action" value="enregistrer">Enregistrer</button>
      <button type="submit" class="button btn-danger" name="action" value="supprimer" onclick="return confirm('Supprimer cette formation ?');">Supprimer</button>
    </div>
  </form>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
