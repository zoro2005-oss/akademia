<?php
$pageTitle = 'Paramètres du centre | Akademia';
$active = 'parametres';
$topbarTitle = 'Paramètres';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$pdo = db();

$requete = $pdo->prepare('SELECT * FROM centres WHERE id = :id LIMIT 1');
$requete->execute(['id' => $centreId]);
$centre = $requete->fetch();
if ($centre === false) {
    flash('error', 'Centre introuvable.');
    rediriger('centre/centre-dashboard.php');
}

$erreurs = [];
$nom = $centre['nom'];
$numeroAgrement = (string) ($centre['numero_agrement'] ?? '');
$email = $centre['email'];
$telephone = (string) ($centre['telephone'] ?? '');
$ville = (string) ($centre['ville'] ?? '');
$pays = (string) ($centre['pays'] ?? '');
$adresse = (string) ($centre['adresse'] ?? '');
$siteWeb = (string) ($centre['site_web'] ?? '');
$couleurPrincipale = $centre['couleur_principale'];
$couleurSecondaire = $centre['couleur_secondaire'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $nom = post_valeur('nom');
    $numeroAgrement = post_valeur('numero_agrement');
    $email = mb_strtolower(post_valeur('email'));
    $telephone = post_valeur('telephone');
    $ville = post_valeur('ville');
    $pays = post_valeur('pays', 'Sénégal');
    $adresse = post_valeur('adresse');
    $siteWeb = post_valeur('site_web');
    $couleurPrincipale = post_valeur('couleur_principale', '#004643');
    $couleurSecondaire = post_valeur('couleur_secondaire', '#fafafa');

    if ($nom === '') {
        $erreurs[] = 'Le nom du centre est obligatoire.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = 'L’adresse e-mail est invalide.';
    }
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $couleurPrincipale)) {
        $couleurPrincipale = $centre['couleur_principale'];
    }
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $couleurSecondaire)) {
        $couleurSecondaire = $centre['couleur_secondaire'];
    }

    if ($erreurs === []) {
        $miseAJour = $pdo->prepare('UPDATE centres SET nom = :nom, numero_agrement = :agrement, email = :email, telephone = :telephone,
            ville = :ville, pays = :pays, adresse = :adresse, site_web = :site, couleur_principale = :principale, couleur_secondaire = :secondaire
            WHERE id = :id');
        $miseAJour->execute([
            'nom' => $nom, 'agrement' => $numeroAgrement !== '' ? $numeroAgrement : null, 'email' => $email,
            'telephone' => $telephone !== '' ? $telephone : null, 'ville' => $ville !== '' ? $ville : null,
            'pays' => $pays !== '' ? $pays : 'Sénégal', 'adresse' => $adresse !== '' ? $adresse : null,
            'site' => $siteWeb !== '' ? $siteWeb : null, 'principale' => $couleurPrincipale,
            'secondaire' => $couleurSecondaire, 'id' => $centreId,
        ]);
        $_SESSION['utilisateur']['centre_nom'] = $nom;
        $_SESSION['utilisateur']['couleur_principale'] = $couleurPrincipale;
        $_SESSION['utilisateur']['couleur_secondaire'] = $couleurSecondaire;
        flash('success', 'Les paramètres du centre ont été enregistrés.');
        rediriger('administration/parametres.php');
    }
}
?>
<div class="page-head"><div><p class="eyebrow">Administration</p><h2>Paramètres du centre</h2><p class="muted">Gérez les coordonnées et préférences du centre.</p></div></div>
<?php if ($erreurs !== []): ?>
<div class="flash-stack"><?php foreach ($erreurs as $erreur): ?><div class="flash flash-error"><?= e($erreur) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<section class="card form-card">
  <div class="card-head"><h3>Informations générales</h3></div>
  <form method="post" action="<?= e(url('administration/parametres.php')) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label for="nom">Nom du centre <span class="required">*</span></label><input id="nom" name="nom" type="text" maxlength="150" value="<?= e($nom) ?>" required></div>
      <div class="field"><label for="numero_agrement">Numéro d’agrément</label><input id="numero_agrement" name="numero_agrement" type="text" maxlength="100" value="<?= e($numeroAgrement) ?>"></div>
      <div class="field"><label for="email">E-mail <span class="required">*</span></label><input id="email" name="email" type="email" maxlength="150" value="<?= e($email) ?>" required></div>
      <div class="field"><label for="telephone">Téléphone</label><input id="telephone" name="telephone" type="text" maxlength="30" value="<?= e($telephone) ?>"></div>
      <div class="field"><label for="ville">Ville</label><input id="ville" name="ville" type="text" maxlength="100" value="<?= e($ville) ?>"></div>
      <div class="field"><label for="pays">Pays</label><input id="pays" name="pays" type="text" maxlength="100" value="<?= e($pays) ?>"></div>
      <div class="field"><label for="adresse">Adresse</label><textarea id="adresse" name="adresse" rows="3"><?= e($adresse) ?></textarea></div>
      <div class="field"><label for="site_web">Site web</label><input id="site_web" name="site_web" type="text" maxlength="150" value="<?= e($siteWeb) ?>"></div>
      <div class="field"><label for="couleur_principale">Couleur principale</label><input id="couleur_principale" name="couleur_principale" type="color" value="<?= e($couleurPrincipale) ?>"></div>
      <div class="field"><label for="couleur_secondaire">Couleur secondaire</label><input id="couleur_secondaire" name="couleur_secondaire" type="color" value="<?= e($couleurSecondaire) ?>"></div>
    </div>
    <div class="form-actions"><button type="submit" class="button primary">Enregistrer les paramètres</button></div>
  </form>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
