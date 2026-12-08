<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/nav.php';

$scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$preserveModelModifier = str_ends_with($scriptName, '/documents/modeles-documents.php');
$requeteSansIdentifiants = $_GET;
foreach (array_keys($requeteSansIdentifiants) as $cleParametre) {
    if (($cleParametre === 'modifier' && !$preserveModelModifier)
        || $cleParametre === 'id'
        || str_ends_with($cleParametre, '_id')) {
        unset($requeteSansIdentifiants[$cleParametre]);
    }
}
if (count($requeteSansIdentifiants) !== count($_GET)) {
    $prefixeSite = rtrim(BASE_URL, '/') . '/';
    $cheminSite = str_starts_with($scriptName, $prefixeSite)
        ? substr($scriptName, strlen($prefixeSite))
        : ltrim($scriptName, '/');
    $queryString = http_build_query($requeteSansIdentifiants);
    rediriger($cheminSite . ($queryString !== '' ? '?' . $queryString : ''));
}

$pageTitle   = $pageTitle   ?? 'Akademia';
$active      = $active      ?? '';
$topbarTitle = $topbarTitle ?? '';
$topbarUser  = $topbarUser  ?? 'Démo centre';
$navVariant  = $navVariant  ?? 'app';

$utilisateurSession = $navVariant === 'app' ? exiger_connexion() : utilisateur_connecte();
$centreNom = '';
if ($utilisateurSession !== null) {
    $topbarUser = trim($utilisateurSession['prenom'] . ' ' . $utilisateurSession['nom']);
}

$themeStyle = '';
if ($utilisateurSession !== null && $utilisateurSession['centre_id'] !== null) {
    if (!isset($utilisateurSession['couleur_principale'], $utilisateurSession['couleur_secondaire'], $utilisateurSession['centre_nom'])) {
        $requeteCouleurs = db()->prepare(
            'SELECT nom, couleur_principale, couleur_secondaire FROM centres WHERE id = :id LIMIT 1'
        );
        $requeteCouleurs->execute(['id' => $utilisateurSession['centre_id']]);
        $couleursCentre = $requeteCouleurs->fetch();
        if ($couleursCentre !== false) {
            $_SESSION['utilisateur']['centre_nom'] = $couleursCentre['nom'];
            $_SESSION['utilisateur']['couleur_principale'] = $couleursCentre['couleur_principale'];
            $_SESSION['utilisateur']['couleur_secondaire'] = $couleursCentre['couleur_secondaire'];
            $utilisateurSession = $_SESSION['utilisateur'];
        }
    }

    $centreNom = (string) ($utilisateurSession['centre_nom'] ?? '');
    $couleurPrincipale = couleur_hex($utilisateurSession['couleur_principale'] ?? null, '#315f45');
    $couleurSecondaire = couleur_hex($utilisateurSession['couleur_secondaire'] ?? null, '#fafafa');
    $themeStyle = '--console-accent: ' . $couleurPrincipale
        . '; --console-accent-2: color-mix(in srgb, ' . $couleurPrincipale . ' 65%, #24282a)'
        . '; --console-accent-foreground: ' . couleur_texte_contrastante($couleurPrincipale)
        . '; --console-accent-soft: color-mix(in srgb, ' . $couleurPrincipale . ' 11%, ' . $couleurSecondaire . ')'
        . '; --console-secondary: ' . $couleurSecondaire
        . '; --console-action: ' . $couleurPrincipale
        . '; --console-action-foreground: ' . couleur_texte_contrastante($couleurPrincipale);
}
if ($centreNom !== '' && ($topbarTitle === '' || $topbarTitle === 'Centre de formation')) {
    $topbarTitle = $centreNom;
}

$catalogueNav = [
    'Catalogue des pages' => ['index.php', 'catalogue'],
    'Accueil du site'     => ['accueil.php', ''],
    'Connexion'           => ['connexion2.php', ''],
    'Inscription'         => ['inscription2.php', ''],
];
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<script>
document.documentElement.dataset.theme = localStorage.getItem('akademia-theme') === 'dark' ? 'dark' : 'light';
</script>
<link rel="stylesheet" href="<?= e(asset('styles.css')) ?>?v=<?= (string) filemtime(__DIR__ . '/../assets/styles.css') ?>">
</head>
<body class="<?= isset($_GET['embed']) ? 'embed' : '' ?>"<?= $themeStyle !== '' ? ' style="' . e($themeStyle) . '"' : '' ?>>
<div class="layout">
<aside id="sidebar">
<a class="brand" href="<?= e(url('index.php')) ?>"><span class="brand-mark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7.5A2.5 2.5 0 0 1 6.5 5H20v12.5a1.5 1.5 0 0 1-1.5 1.5H6.5A2.5 2.5 0 0 0 4 16.5z"/><path d="M4 7.5v9A2.5 2.5 0 0 1 6.5 14H20"/><path d="M8 8h6"/></svg></span>Akademia</a>
<?php if ($navVariant === 'catalogue'): ?>
<div class="nav-group">
<span class="nav-label">Navigation</span>
<?php foreach ($catalogueNav as $label => [$path, $key]): 
  $cicon = match($path) {
    'index.php' => '<svg viewBox="0 0 24 24"><circle cx="6" cy="6" r="1.5"/><circle cx="12" cy="6" r="1.5"/><circle cx="18" cy="6" r="1.5"/><circle cx="6" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="18" cy="12" r="1.5"/><circle cx="6" cy="18" r="1.5"/><circle cx="12" cy="18" r="1.5"/><circle cx="18" cy="18" r="1.5"/></svg>',
    'accueil.php' => '<svg viewBox="0 0 24 24"><path d="m3 10 9-7 9 7"/><path d="M5 10v10h14V10"/></svg>',
    'connexion2.php' => '<svg viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/></svg>',
    'inscription2.php' => '<svg viewBox="0 0 24 24"><path d="M16 21v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1"/><circle cx="9" cy="7" r="3.5"/><path d="M19 8v6M16 11h6"/></svg>',
    default => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/></svg>',
  };
?>
<a class="nav-link<?= $key !== '' && $key === $active ? ' active' : '' ?>" href="<?= e(url($path)) ?>"><span class="nav-icon"><?= $cicon ?></span><?= e($label) ?></a>
<?php endforeach; ?>
</div>
<?php else: ?>
<?php renderNav($active); ?>
<?php endif; ?>
<div class="sidebar-foot">
  <div class="sidebar-centre">
    <span class="sidebar-centre-mark" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="m3 10 9-7 9 7"/><path d="M5 10v10h14V10"/><path d="M9 20v-6h6v6"/></svg>
    </span>
    <div class="sidebar-centre-text">
      <span class="sidebar-centre-label">Centre</span>
      <strong><?= e($centreNom !== '' ? $centreNom : ($topbarTitle !== '' ? $topbarTitle : 'Centre de formation')) ?></strong>
    </div>
  </div>
  <?php if ($utilisateurSession !== null): ?>
  <a class="sidebar-logout" href="<?= e(url('deconnexion.php')) ?>" title="Déconnexion" aria-label="Déconnexion">
    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
    <span>Déconnexion</span>
  </a>
  <?php endif; ?>
</div>
</aside>
<div class="sidebar-overlay" data-sidebar-close></div>
<main class="main">
<header class="topbar">
<div class="topbar-left">
<button class="menu-toggle" type="button" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="sidebar">
  <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
</button>
<strong><?= e($topbarTitle) ?></strong>
</div>
<div class="user">
<span class="user-name"><?= e($topbarUser) ?></span>
<button class="theme-toggle" type="button" data-theme-toggle aria-label="Passer au thème sombre" title="Passer au thème sombre" aria-pressed="false">
  <svg class="theme-icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.2 15.4A8.5 8.5 0 0 1 8.6 3.8 8.5 8.5 0 1 0 20.2 15.4Z"/></svg>
  <svg class="theme-icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg>
</button>
<?php if ($utilisateurSession !== null): ?>
<a class="user-logout" href="<?= e(url('deconnexion.php')) ?>" title="Déconnexion" aria-label="Déconnexion">
  <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
  <span>Déconnexion</span>
</a>
<?php endif; ?>
<span class="avatar"><?= e(mb_strtoupper(mb_substr($topbarUser !== '' ? $topbarUser : 'A', 0, 1))) ?></span>
</div>
</header>
<?php $messagesFlash = flash_get(); ?>
<?php if ($messagesFlash !== []): ?>
<div class="flash-stack">
  <?php foreach ($messagesFlash as $message): ?>
  <div class="flash flash-<?= e($message['type']) ?>" role="status"><?= e($message['message']) ?></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
