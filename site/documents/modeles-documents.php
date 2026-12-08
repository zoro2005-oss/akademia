<?php
$pageTitle = 'Modèles de documents | Akademia';
$active = 'modeles-documents';
$topbarTitle = 'Documents';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$pdo = db();

$verification = $pdo->prepare('SELECT COUNT(*) AS total FROM modeles_documents WHERE centre_id = :centre');
$verification->execute(['centre' => $centreId]);
if ((int) $verification->fetch()['total'] === 0) {
    $seed = $pdo->prepare('INSERT INTO modeles_documents (centre_id, nom, description, texte_pied_page) VALUES
        (:centre, :nom1, :desc1, :pied1), (:centre2, :nom2, :desc2, :pied2)');
    $seed->execute([
        'centre' => $centreId, 'nom1' => 'Attestation de formation', 'desc1' => 'Modèle utilisé à la fin d’une formation.',
        'pied1' => 'Document officiel vérifiable par QR Code.',
        'centre2' => $centreId, 'nom2' => 'Certificat de réussite', 'desc2' => 'Modèle utilisé pour les apprenants certifiés.',
        'pied2' => 'Document officiel vérifiable par QR Code.',
    ]);
}

$erreurs = [];
$edition = get_entier('modifier', post_entier('modifier'));
$nom = '';
$description = '';
$pied = '';
$actif = 1;

if ($edition > 0) {
    $requeteEdition = $pdo->prepare('SELECT * FROM modeles_documents WHERE id = :id AND centre_id = :centre LIMIT 1');
    $requeteEdition->execute(['id' => $edition, 'centre' => $centreId]);
    $modeleEdition = $requeteEdition->fetch();
    if ($modeleEdition === false) {
        flash('error', 'Modèle introuvable.');
        rediriger('documents/modeles-documents.php');
    }
    $nom = $modeleEdition['nom'];
    $description = (string) ($modeleEdition['description'] ?? '');
    $pied = (string) ($modeleEdition['texte_pied_page'] ?? '');
    $actif = (int) $modeleEdition['actif'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_valeur('action') !== 'ouvrir') {
    verifier_csrf();

    if (post_valeur('action') === 'supprimer') {
        $idModele = post_entier('modele_id');
        try {
            $suppression = $pdo->prepare('DELETE FROM modeles_documents WHERE id = :id AND centre_id = :centre');
            $suppression->execute(['id' => $idModele, 'centre' => $centreId]);
            if ($suppression->rowCount() > 0) {
                flash('success', 'Le modèle a été supprimé.');
            } else {
                flash('error', 'Le modèle est introuvable ou a déjà été supprimé.');
            }
        } catch (PDOException $exception) {
            flash('error', 'Suppression impossible : des documents utilisent ce modèle.');
        }
        rediriger('documents/modeles-documents.php');
    }

    $idModele = post_entier('modele_id');
    $nom = post_valeur('nom');
    $description = post_valeur('description');
    $pied = post_valeur('texte_pied_page');
    $actif = isset($_POST['actif']) ? 1 : 0;

    if ($nom === '') {
        $erreurs[] = 'Le nom du modèle est obligatoire.';
    }

    if ($erreurs === []) {
        if ($idModele > 0) {
            $miseAJour = $pdo->prepare('UPDATE modeles_documents SET nom = :nom, description = :description, texte_pied_page = :pied, actif = :actif
                WHERE id = :id AND centre_id = :centre');
            $miseAJour->execute(['nom' => $nom, 'description' => $description !== '' ? $description : null,
                'pied' => $pied !== '' ? $pied : null, 'actif' => $actif, 'id' => $idModele, 'centre' => $centreId]);
            flash('success', 'Le modèle a été mis à jour.');
        } else {
            $insertion = $pdo->prepare('INSERT INTO modeles_documents (centre_id, nom, description, texte_pied_page, actif)
                VALUES (:centre, :nom, :description, :pied, :actif)');
            $insertion->execute(['centre' => $centreId, 'nom' => $nom, 'description' => $description !== '' ? $description : null,
                'pied' => $pied !== '' ? $pied : null, 'actif' => $actif]);
            flash('success', 'Le modèle a été créé.');
        }
        rediriger('documents/modeles-documents.php');
    }
}

$requete = $pdo->prepare('SELECT * FROM modeles_documents WHERE centre_id = :centre ORDER BY nom');
$requete->execute(['centre' => $centreId]);
$modeles = $requete->fetchAll();
?>
<div class="page-head"><div><p class="eyebrow">Documents</p><h2>Modèles de documents</h2><p class="muted">Personnalisez les modèles utilisés pour les documents officiels.</p></div><a class="button" href="<?= e(url('documents/documents.php')) ?>">← Documents générés</a></div>
<?php if ($erreurs !== []): ?>
<div class="flash-stack"><?php foreach ($erreurs as $erreur): ?><div class="flash flash-error"><?= e($erreur) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<section class="card form-card">
  <div class="card-head"><h3><?= $edition > 0 ? 'Modifier le modèle' : 'Nouveau modèle' ?></h3><?php if ($edition > 0): ?><a class="note" href="<?= e(url('documents/modeles-documents.php')) ?>">Annuler l’édition</a><?php endif; ?></div>
  <form method="post" action="<?= e(url('documents/modeles-documents.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="modele_id" value="<?= $edition ?>">
    <div class="form-grid">
      <div class="field"><label for="nom">Nom <span class="required">*</span></label><input id="nom" name="nom" type="text" maxlength="150" value="<?= e($nom) ?>" required></div>
      <div class="field"><label for="description">Description</label><input id="description" name="description" type="text" value="<?= e($description) ?>"></div>
      <div class="field"><label for="texte_pied_page">Texte de bas de page</label><textarea id="texte_pied_page" name="texte_pied_page" rows="3"><?= e($pied) ?></textarea></div>
      <div class="field"><label><input type="checkbox" name="actif" value="1" <?= $actif ? 'checked' : '' ?>> Modèle actif</label></div>
    </div>
    <div class="form-actions"><button type="submit" class="button primary"><?= $edition > 0 ? 'Enregistrer' : 'Créer le modèle' ?></button></div>
  </form>
</section>
<section class="card">
  <div class="card-head"><h3>Modèles disponibles</h3> <?= count($modeles) ?> modèle<?= count($modeles) > 1 ? 's' : '' ?></div>
  <div class="table-wrap"><table><thead><tr><th>Nom</th><th>Description</th><th>Bas de page</th><th>Statut</th><th></th></tr></thead><tbody>
  <?php foreach ($modeles as $modele): ?>
    <tr>
      <td><?= e($modele['nom']) ?></td>
      <td><?= e($modele['description'] ?: '—') ?></td>
      <td><?= e($modele['texte_pied_page'] ?: '—') ?></td>
      <td><span class="badge statut-<?= $modele['actif'] ? 'actif' : 'inactif' ?>"><?= $modele['actif'] ? 'Actif' : 'Inactif' ?></span></td>
      <td><div class="actions-inline"><a class="button" href="<?= e(url('documents/modeles-documents.php?nom=' . rawurlencode($modele['nom']))) ?>"<?= modal_data_attributes((int) $modele['id'], (string) $modele['nom'], 'modifier') ?>>Modifier</a><form method="post" action="<?= e(url('documents/modeles-documents.php')) ?>" onsubmit="return confirm('Supprimer ce modèle ?');"><?= csrf_field() ?><input type="hidden" name="action" value="supprimer"><input type="hidden" name="modele_id" value="<?= (int) $modele['id'] ?>"><button class="button btn-danger" type="submit">Supprimer</button></form></div></td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>
</section>
  <?php if ($edition > 0 && !isset($_GET['embed'])): ?>
  <script>
  const modeleUrl = new URL(window.location.href);
  modeleUrl.search = '';
  modeleUrl.searchParams.set('nom', <?= json_encode($nom, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
  window.history.replaceState(window.history.state, '', modeleUrl.toString());
  </script>
  <?php endif; ?>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
