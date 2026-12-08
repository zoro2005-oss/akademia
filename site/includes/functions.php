<?php
declare(strict_types=1);

ob_start();

require_once __DIR__ . '/config.php';

/**
 * Racine du site sur le disque (dossier site/).
 */
$siteRoot = dirname(__DIR__);

/**
 * Calcul de BASE_URL : chemin web du dossier site/, quel que soit le
 * document root utilisé (site/ directement ou son dossier parent).
 */
$docRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
$siteReal = str_replace('\\', '/', (string) realpath($siteRoot));
$docReal = $docRoot !== '' ? rtrim(str_replace('\\', '/', (string) realpath($docRoot)), '/') : '';

$baseUrl = '';
if ($docReal !== '' && str_starts_with($siteReal, $docReal)) {
    $baseUrl = substr($siteReal, strlen($docReal));
}

define('BASE_URL', rtrim($baseUrl, '/'));

/**
 * URL absolue vers une page du site.
 */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/**
 * URL absolue vers un asset (assets/...).
 */
function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/**
 * Échappe une chaîne pour affichage HTML.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Retourne une couleur hexadécimale CSS valide, ou une valeur de repli.
 */
function couleur_hex(?string $couleur, string $repli): string
{
    return $couleur !== null && preg_match('/\A#[0-9a-f]{6}\z/i', $couleur) === 1
        ? strtolower($couleur)
        : $repli;
}

/**
 * Choisit une couleur de texte contrastée pour un fond hexadécimal.
 */
function couleur_texte_contrastante(string $couleur): string
{
    $composantes = array_map('hexdec', str_split(substr($couleur, 1), 2));
    $lineariser = static function (int $composante): float {
        $valeur = $composante / 255;
        return $valeur <= 0.04045 ? $valeur / 12.92 : (($valeur + 0.055) / 1.055) ** 2.4;
    };

    $luminance = 0.2126 * $lineariser($composantes[0])
        + 0.7152 * $lineariser($composantes[1])
        + 0.0722 * $lineariser($composantes[2]);
    $contrasteClair = 1.05 / ($luminance + 0.05);
    $contrasteSombre = ($luminance + 0.05) / 0.018;

    return $contrasteClair >= $contrasteSombre ? '#ffffff' : '#102a26';
}

/**
 * Démarre la session si elle ne l'est pas déjà.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Enregistre l'utilisateur authentifié dans la session.
 */
function connecter_utilisateur(array $utilisateur): void
{
    session_regenerate_id(true);

    $_SESSION['utilisateur'] = [
        'id'        => (int) $utilisateur['id'],
        'centre_id' => $utilisateur['centre_id'] !== null ? (int) $utilisateur['centre_id'] : null,
        'nom'       => (string) $utilisateur['nom'],
        'prenom'    => (string) $utilisateur['prenom'],
        'email'     => (string) $utilisateur['email'],
        'role'      => (string) $utilisateur['role'],
        'centre_nom'          => isset($utilisateur['centre_nom']) ? (string) $utilisateur['centre_nom'] : (isset($utilisateur['nom_centre']) ? (string) $utilisateur['nom_centre'] : null),
        'couleur_principale'  => isset($utilisateur['couleur_principale']) ? (string) $utilisateur['couleur_principale'] : null,
        'couleur_secondaire'  => isset($utilisateur['couleur_secondaire']) ? (string) $utilisateur['couleur_secondaire'] : null,
    ];
}

/**
 * Retourne l'utilisateur connecté, ou null.
 */
function utilisateur_connecte(): ?array
{
    return $_SESSION['utilisateur'] ?? null;
}

/**
 * Déconnecte l'utilisateur courant.
 */
function deconnecter_utilisateur(): void
{
    unset($_SESSION['utilisateur']);
    session_regenerate_id(true);
}

/**
 * Page d'accueil à ouvrir selon le rôle de l'utilisateur.
 */
function tableau_de_bord_selon_role(string $role): string
{
    return $role === 'super_admin'
        ? url('administration/admin-dashboard.php')
        : url('centre/centre-dashboard.php');
}

/* ------------------------------------------------------------------ */
/* Helpers partagés par toutes les pages fonctionnelles               */
/* ------------------------------------------------------------------ */

/**
 * Exige un utilisateur connecté, sinon redirige vers la connexion.
 */
function exiger_connexion(): array
{
    $utilisateur = utilisateur_connecte();
    if ($utilisateur === null) {
        header('Location: ' . url('connexion2.php'));
        exit;
    }
    return $utilisateur;
}

function est_super_admin(): bool
{
    $utilisateur = utilisateur_connecte();
    return $utilisateur !== null && ($utilisateur['role'] ?? '') === 'super_admin';
}

function centre_id_courant(): ?int
{
    $utilisateur = utilisateur_connecte();
    return $utilisateur !== null && $utilisateur['centre_id'] !== null
        ? (int) $utilisateur['centre_id']
        : null;
}

/**
 * Exige un centre courant (les comptes plateforme n'en ont pas).
 */
function exiger_centre(): int
{
    $centreId = centre_id_courant();
    if ($centreId === null) {
        http_response_code(403);
        exit('Accès réservé aux comptes rattachés à un centre.');
    }
    return $centreId;
}

/**
 * Exige le rôle super administrateur.
 */
function exiger_super_admin(): array
{
    $utilisateur = exiger_connexion();
    if (($utilisateur['role'] ?? '') !== 'super_admin') {
        header('Location: ' . tableau_de_bord_selon_role($utilisateur['role'] ?? ''));
        exit;
    }
    return $utilisateur;
}

function rediriger(string $path): never
{
    $cible = url($path);
    if (!empty($_GET['embed'])) {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><meta charset="utf-8"><script>window.top.location.href='
            . json_encode($cible, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
            . ';</script>';
        exit;
    }
    header('Location: ' . $cible);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_get(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function modal_data_attributes(int $id, string $nom, string $cleId = 'id'): string
{
    return ' data-modal-id="' . $id . '" data-modal-id-key="' . e($cleId)
        . '" data-modal-name="' . e($nom) . '" data-modal-csrf="' . e(csrf_token()) . '"';
}

function verifier_csrf(): void
{
    if (!hash_equals($_SESSION['csrf_token'] ?? '', (string) ($_POST['_csrf'] ?? ''))) {
        http_response_code(419);
        exit('Session expirée. Merci de recharger la page et de réessayer.');
    }
}

function post_valeur(string $cle, string $defaut = ''): string
{
    return trim((string) ($_POST[$cle] ?? $defaut));
}

function post_entier(string $cle, int $defaut = 0): int
{
    return (int) ($_POST[$cle] ?? $defaut);
}

function get_entier(string $cle, int $defaut = 0): int
{
    return isset($_GET[$cle]) ? (int) $_GET[$cle] : $defaut;
}

function montant(int|float $valeur): string
{
    return number_format((float) $valeur, 0, ',', ' ') . ' FCFA';
}

function date_fr(?string $date): string
{
    if ($date === null || $date === '') {
        return '—';
    }
    $timestamp = strtotime($date);
    return $timestamp === false ? '—' : date('d/m/Y', $timestamp);
}

function date_heure_fr(?string $date): string
{
    if ($date === null || $date === '') {
        return '—';
    }
    $timestamp = strtotime($date);
    return $timestamp === false ? '—' : date('d/m/Y H:i', $timestamp);
}

/**
 * Libellé lisible pour les différents statuts de la base.
 */
function libelle_statut(string $statut): string
{
    return [
        'active' => 'Active', 'inactive' => 'Inactive',
        'actif' => 'Actif', 'inactif' => 'Inactif', 'en_attente' => 'En attente',
        'suspendu' => 'Suspendu', 'essai' => 'Essai', 'expire' => 'Expiré',
        'planifiee' => 'Planifiée', 'en_cours' => 'En cours', 'terminee' => 'Terminée', 'annulee' => 'Annulée',
        'present' => 'Présent', 'absent' => 'Absent', 'retard' => 'Retard', 'excuse' => 'Excusé',
        'termine' => 'Terminé',
        'confirmee' => 'Confirmée', 'valide' => 'Validé', 'a_rapprocher' => 'À rapprocher', 'annule' => 'Annulé',
    ][$statut] ?? ucfirst(str_replace('_', ' ', $statut));
}

/**
 * Génère une référence unique de type PREFIX-ANNEE-0001 pour une table/colonne donnée.
 */
function generer_reference(string $table, string $colonne, string $prefixe, ?int $centreId = null): string
{
    $annee = date('Y');
    $sql = "SELECT COUNT(*) AS total FROM {$table} WHERE {$colonne} LIKE :motif";
    $params = ['motif' => $prefixe . '-' . $annee . '-%'];
    if ($centreId !== null) {
        $sql .= ' AND centre_id = :centre';
        $params['centre'] = $centreId;
    }
    $requete = db()->prepare($sql);
    $requete->execute($params);
    $numero = ((int) ($requete->fetch()['total'] ?? 0)) + 1;
    return sprintf('%s-%s-%03d', $prefixe, $annee, $numero);
}

