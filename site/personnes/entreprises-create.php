<?php
$pageTitle = 'Nouvelle entreprise | Akademia';
$active = 'entreprises';
$topbarTitle = 'Entreprises';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$erreurs = [];
$nom = '';
$secteur = '';
$ville = '';
$contactNom = '';
$contactTelephone = '';
$statut = 'actif';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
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
        $insertion = db()->prepare('INSERT INTO entreprises (centre_id, nom, secteur, ville, contact_nom, contact_telephone, statut)
            VALUES (:centre, :nom, :secteur, :ville, :contact, :telephone, :statut)');
        $insertion->execute([
            'centre' => $centreId, 'nom' => $nom,
            'secteur' => $secteur !== '' ? $secteur : null,
            'ville' => $ville !== '' ? $ville : null,
            'contact' => $contactNom !== '' ? $contactNom : null,
            'telephone' => $contactTelephone !== '' ? $contactTelephone : null,
            'statut' => $statut,
        ]);
        flash('success', 'L’entreprise « ' . $nom . ' » a été créée.');
        rediriger('personnes/entreprises.php');
    }
}
?>
<div class="page-head"><div><p class="eyebrow">Entreprises</p><h2>Nouvelle entreprise</h2><p class="muted">Renseignez les informations pour créer un nouvel élément.</p></div><a class="button" href="<?= e(url('personnes/entreprises.php')) ?>">← Retour à la liste</a></div>
<?php if ($erreurs !== []): ?>
<div class="flash-stack"><?php foreach ($erreurs as $erreur): ?><div class="flash flash-error"><?= e($erreur) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<section class="card form-card">
  <div class="card-head"><h3>Informations générales</h3><span class="note">Utilisée pour les stages des apprenants.</span></div>
  <form method="post" action="<?= e(url('personnes/entreprises-create.php')) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label for="nom">Nom de l’entreprise <span class="required">*</span></label><input id="nom" name="nom" type="text" maxlength="150" value="<?= e($nom) ?>" required></div>
      <div class="field"><label for="secteur">Secteur d’activité</label><input id="secteur" name="secteur" type="text" maxlength="150" value="<?= e($secteur) ?>"></div>
      <div class="field"><label for="ville">Ville</label><input id="ville" name="ville" type="text" maxlength="100" value="<?= e($ville) ?>"></div>
      <div class="field"><label for="contact_nom">Personne de contact</label><input id="contact_nom" name="contact_nom" type="text" maxlength="150" value="<?= e($contactNom) ?>"></div>
      <div class="field"><label for="contact_telephone">Téléphone du contact</label><input id="contact_telephone" name="contact_telephone" type="text" maxlength="30" value="<?= e($contactTelephone) ?>"></div>
      <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><option value="actif" <?= $statut === 'actif' ? 'selected' : '' ?>>Actif</option><option value="inactif" <?= $statut === 'inactif' ? 'selected' : '' ?>>Inactif</option></select></div>
    </div>
    <div class="form-actions"><a class="button" href="<?= e(url('personnes/entreprises.php')) ?>">Annuler</a><button type="submit" class="button primary">Enregistrer</button></div>
  </form>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
