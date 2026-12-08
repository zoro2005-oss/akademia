<?php
$pageTitle = 'Modifier entreprise | Akademia';
$active = 'entreprises';
$topbarTitle = 'Entreprises';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$id = get_entier('id', post_entier('id'));
$requete = db()->prepare('SELECT * FROM entreprises WHERE id = :id AND centre_id = :centre LIMIT 1');
$requete->execute(['id' => $id, 'centre' => $centreId]);
$entreprise = $requete->fetch();
if ($entreprise === false) {
    flash('error', 'Entreprise introuvable.');
    rediriger('personnes/entreprises.php');
}

$erreurs = [];
$nom = $entreprise['nom'];
$secteur = (string) ($entreprise['secteur'] ?? '');
$ville = (string) ($entreprise['ville'] ?? '');
$contactNom = (string) ($entreprise['contact_nom'] ?? '');
$contactTelephone = (string) ($entreprise['contact_telephone'] ?? '');
$statut = $entreprise['statut'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_valeur('action') !== 'ouvrir') {
    verifier_csrf();
    if (post_valeur('action') === 'supprimer') {
        try {
            $suppression = db()->prepare('DELETE FROM entreprises WHERE id = :id AND centre_id = :centre');
            $suppression->execute(['id' => $id, 'centre' => $centreId]);
            if ($suppression->rowCount() > 0) {
                flash('success', 'L’entreprise a été supprimée.');
            } else {
                flash('error', 'L’entreprise est introuvable ou a déjà été supprimée.');
            }
        } catch (PDOException $exception) {
            flash('error', 'Suppression impossible : des stages sont liés à cette entreprise.');
        }
        rediriger('personnes/entreprises.php');
    }

    $nom = post_valeur('nom');
    $secteur = post_valeur('secteur');
    $ville = post_valeur('ville');
    $contactNom = post_valeur('contact_nom');
    $contactTelephone = post_valeur('contact_telephone');
    $statut = post_valeur('statut', 'actif') === 'inactif' ? 'inactif' : 'actif';

    if ($nom === '') {
        $erreurs[] = 'Le nom de l’entreprise est obligatoire.';
    }

    if ($erreurs === []) {
        $miseAJour = db()->prepare('UPDATE entreprises SET nom = :nom, secteur = :secteur, ville = :ville,
            contact_nom = :contact, contact_telephone = :telephone, statut = :statut WHERE id = :id AND centre_id = :centre');
        $miseAJour->execute([
            'nom' => $nom, 'secteur' => $secteur !== '' ? $secteur : null, 'ville' => $ville !== '' ? $ville : null,
            'contact' => $contactNom !== '' ? $contactNom : null,
            'telephone' => $contactTelephone !== '' ? $contactTelephone : null,
            'statut' => $statut, 'id' => $id, 'centre' => $centreId,
        ]);
        flash('success', 'L’entreprise a été mise à jour.');
        rediriger('personnes/entreprises.php');
    }
}
?>
<div class="page-head"><div><p class="eyebrow">Entreprises</p><h2>Modifier entreprise</h2><p class="muted">Mettez à jour les informations de cet élément.</p></div><a class="button" href="<?= e(url('personnes/entreprises.php')) ?>">← Retour à la liste</a></div>
<?php if ($erreurs !== []): ?>
<div class="flash-stack"><?php foreach ($erreurs as $erreur): ?><div class="flash flash-error"><?= e($erreur) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<section class="card form-card">
  <div class="card-head"><h3>Informations de l’entreprise</h3><span class="note">Créée le <?= e(date_fr($entreprise['cree_le'])) ?></span></div>
  <form method="post" action="<?= e(url('personnes/entreprises-edit.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="form-grid">
      <div class="field"><label for="nom">Nom de l’entreprise <span class="required">*</span></label><input id="nom" name="nom" type="text" maxlength="150" value="<?= e($nom) ?>" required></div>
      <div class="field"><label for="secteur">Secteur d’activité</label><input id="secteur" name="secteur" type="text" maxlength="150" value="<?= e($secteur) ?>"></div>
      <div class="field"><label for="ville">Ville</label><input id="ville" name="ville" type="text" maxlength="100" value="<?= e($ville) ?>"></div>
      <div class="field"><label for="contact_nom">Personne de contact</label><input id="contact_nom" name="contact_nom" type="text" maxlength="150" value="<?= e($contactNom) ?>"></div>
      <div class="field"><label for="contact_telephone">Téléphone du contact</label><input id="contact_telephone" name="contact_telephone" type="text" maxlength="30" value="<?= e($contactTelephone) ?>"></div>
      <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><option value="actif" <?= $statut === 'actif' ? 'selected' : '' ?>>Actif</option><option value="inactif" <?= $statut === 'inactif' ? 'selected' : '' ?>>Inactif</option></select></div>
    </div>
    <div class="form-actions">
      <a class="button" href="<?= e(url('personnes/entreprises.php')) ?>">Annuler</a>
      <button type="submit" class="button primary" name="action" value="enregistrer">Enregistrer</button>
      <button type="submit" class="button btn-danger" name="action" value="supprimer" onclick="return confirm('Supprimer cette entreprise ?');">Supprimer</button>
    </div>
  </form>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
