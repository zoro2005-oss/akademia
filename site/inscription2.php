<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$erreurs = [];

$valeurs = [
    'name'                => '',
    'registration_number' => '',
    'email'               => '',
    'phone'               => '',
    'city'                => '',
    'country'             => 'Sénégal',
    'address'             => '',
    'primary_color'       => '#004643',
    'secondary_color'     => '#fafafa',
    'prenom_directeur'    => '',
    'nom_directeur'       => '',
    'director_email'      => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($valeurs as $champ => $defaut) {
        $valeurs[$champ] = trim((string) ($_POST[$champ] ?? $defaut));
    }

    foreach (['primary_color', 'secondary_color'] as $champCouleur) {
        if (couleur_hex($valeurs[$champCouleur], '') === '') {
            $erreurs[] = 'Veuillez choisir un code hexadécimal valide pour les couleurs.';
            break;
        }
    }

    if ($valeurs['director_email'] === '') {
        $valeurs['director_email'] = $valeurs['email'];
    }

    $motDePasse = (string) ($_POST['password'] ?? '');
    $confirmation = (string) ($_POST['password_confirmation'] ?? '');
    $accepteConditions = isset($_POST['accept_terms']);

    if ($valeurs['name'] === '') {
        $erreurs[] = 'Le nom du centre est obligatoire.';
    }
    if ($valeurs['email'] === '' || !filter_var($valeurs['email'], FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = 'L’e-mail du centre est invalide.';
    }
    if ($valeurs['phone'] === '') {
        $erreurs[] = 'Le téléphone est obligatoire.';
    }
    if ($valeurs['city'] === '') {
        $erreurs[] = 'La ville est obligatoire.';
    }
    if ($valeurs['country'] === '') {
        $erreurs[] = 'Le pays est obligatoire.';
    }
    if ($valeurs['address'] === '') {
        $erreurs[] = 'L’adresse est obligatoire.';
    }
    if ($valeurs['prenom_directeur'] === '') {
        $erreurs[] = 'Le prénom du directeur est obligatoire.';
    }
    if ($valeurs['nom_directeur'] === '') {
        $erreurs[] = 'Le nom du directeur est obligatoire.';
    }
    if ($valeurs['director_email'] === '' || !filter_var($valeurs['director_email'], FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = 'L’e-mail de connexion est invalide.';
    }
    if (strlen($motDePasse) < 8) {
        $erreurs[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    }
    if ($motDePasse !== $confirmation) {
        $erreurs[] = 'Les deux mots de passe ne correspondent pas.';
    }
    if (!$accepteConditions) {
        $erreurs[] = 'Vous devez accepter les conditions générales d’utilisation.';
    }

    if ($erreurs === []) {
        try {
            $pdo = db();

            $requete = $pdo->prepare('SELECT id FROM utilisateurs WHERE email = :email LIMIT 1');
            $requete->execute(['email' => $valeurs['director_email']]);
            if ($requete->fetch() !== false) {
                $erreurs[] = 'Un compte existe déjà avec cet e-mail de connexion.';
            }

            $requete = $pdo->prepare('SELECT id FROM centres WHERE email = :email LIMIT 1');
            $requete->execute(['email' => $valeurs['email']]);
            if ($requete->fetch() !== false) {
                $erreurs[] = 'Un centre existe déjà avec cet e-mail.';
            }
        } catch (Throwable $exception) {
            $erreurs[] = 'Une erreur est survenue lors de la vérification des données.';
        }
    }

    if ($erreurs === []) {
        try {
            $pdo = db();
            $pdo->beginTransaction();

            $insertCentre = $pdo->prepare(
                'INSERT INTO centres
                    (nom, numero_agrement, email, telephone, ville, pays, adresse,
                     couleur_principale, couleur_secondaire, statut)
                 VALUES
                    (:nom, :numero_agrement, :email, :telephone, :ville, :pays, :adresse,
                     :couleur_principale, :couleur_secondaire, :statut)'
            );
            $insertCentre->execute([
                'nom'                 => $valeurs['name'],
                'numero_agrement'     => $valeurs['registration_number'] !== '' ? $valeurs['registration_number'] : null,
                'email'               => $valeurs['email'],
                'telephone'           => $valeurs['phone'],
                'ville'               => $valeurs['city'],
                'pays'                => $valeurs['country'],
                'adresse'             => $valeurs['address'],
                'couleur_principale'  => $valeurs['primary_color'],
                'couleur_secondaire'  => $valeurs['secondary_color'],
                'statut'              => 'essai',
            ]);
            $centreId = (int) $pdo->lastInsertId();

            $requete = $pdo->query("SELECT id, prix_mensuel FROM formules_abonnement WHERE nom = 'Essai gratuit' LIMIT 1");
            $formule = $requete->fetch();
            if ($formule === false) {
                $pdo->prepare(
                    "INSERT INTO formules_abonnement (nom, description, prix_mensuel, prix_annuel, actif)
                     VALUES ('Essai gratuit', 'Découverte des fonctionnalités pendant 30 jours.', 0, 0, 1)"
                )->execute();
                $formuleId = (int) $pdo->lastInsertId();
                $montant = 0;
            } else {
                $formuleId = (int) $formule['id'];
                $montant = (int) $formule['prix_mensuel'];
            }

            $pdo->prepare(
                "INSERT INTO abonnements (centre_id, formule_id, cycle, montant, date_debut, statut)
                 VALUES (:centre_id, :formule_id, 'mensuel', :montant, CURDATE(), 'actif')"
            )->execute([
                'centre_id'  => $centreId,
                'formule_id' => $formuleId,
                'montant'    => $montant,
            ]);

            $insertUtilisateur = $pdo->prepare(
                "INSERT INTO utilisateurs
                    (centre_id, nom, prenom, email, mot_de_passe, role, telephone, statut)
                 VALUES
                    (:centre_id, :nom, :prenom, :email, :mot_de_passe, 'administrateur', :telephone, 'actif')"
            );
            $insertUtilisateur->execute([
                'centre_id'    => $centreId,
                'nom'          => $valeurs['nom_directeur'],
                'prenom'       => $valeurs['prenom_directeur'],
                'email'        => $valeurs['director_email'],
                'mot_de_passe' => password_hash($motDePasse, PASSWORD_DEFAULT),
                'telephone'    => $valeurs['phone'],
            ]);
            $utilisateurId = (int) $pdo->lastInsertId();

            $pdo->commit();

            $requete = $pdo->prepare(
                'SELECT u.id, u.centre_id, u.nom, u.prenom, u.email, u.role,
                        c.couleur_principale, c.couleur_secondaire
                 FROM utilisateurs u
                 LEFT JOIN centres c ON c.id = u.centre_id
                 WHERE u.id = :id'
            );
            $requete->execute(['id' => $utilisateurId]);
            connecter_utilisateur($requete->fetch());

            header('Location: ' . url('centre/centre-dashboard.php'));
            exit;
        } catch (Throwable $exception) {
            if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $erreurs[] = 'Impossible de créer votre centre pour le moment. Veuillez réessayer.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscription | Akademia</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #004643;
            --primary-light: #0a5f5a;
            --mint: #7fd1c8;
            --text: #0f2b29;
            --muted: #5f7a77;
            --border: #dde6e4;
            --field: #f4f7f6;
        }

        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }

        body {
            min-height: 100vh;
            margin: 0;
            background: #f6faf9;
            color: var(--text);
            font-family: "Inter", system-ui, -apple-system, "Segoe UI", sans-serif;
        }

        .register-page {
            display: grid;
            grid-template-columns: minmax(350px, 42%) minmax(0, 58%);
            min-height: 100vh;
        }

        .register-visual {
            position: sticky;
            top: 0;
            min-height: 100vh;
            display: flex;
            overflow: hidden;
            flex-direction: column;
            justify-content: space-between;
            padding: 3.25rem 3.5rem;
            background: linear-gradient(145deg, #163a33 0%, #24594d 48%, #3f8a74 100%);
            color: #fff;
        }
        .register-visual::before, .register-visual::after { content:""; position:absolute; border-radius:50%; pointer-events:none; }
        .register-visual::before { width:28rem; height:28rem; top:-8rem; right:-6rem; background: radial-gradient(circle at 30% 30%, rgba(255,255,255,.24), rgba(255,255,255,.02) 68%, transparent 72%); }
        .register-visual::after { width:18rem; height:18rem; left:10%; bottom:-6rem; background: radial-gradient(circle at 30% 30%, rgba(233,160,62,.3), rgba(233,160,62,.02) 70%, transparent 74%); }

        .glow {
            position: absolute;
            border-radius: 50%;
            filter: blur(70px);
            pointer-events: none;
        }

        .glow-a {
            top: -140px;
            right: -120px;
            width: 460px;
            height: 460px;
            background: rgba(127, 209, 200, .28);
        }

        .glow-b {
            bottom: -160px;
            left: -100px;
            width: 380px;
            height: 380px;
            background: rgba(0, 70, 67, .35);
        }

        .brand {
            position: relative;
            z-index: 1;
            align-self: flex-start;
            padding: .75rem 1.35rem;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 12px 30px rgba(0, 0, 0, .25);
            color: var(--primary);
            font-size: 1.15rem;
            font-weight: 800;
            letter-spacing: .2em;
            text-decoration: none;
        }

        .visual-body {
            position: relative;
            z-index: 1;
            max-width: 31rem;
            margin: 2.5rem 0;
        }

        .visual-title {
            margin: 0 0 1.35rem;
            font-size: clamp(2rem, 3.1vw, 2.9rem);
            line-height: 1.12;
            letter-spacing: -.02em;
        }

        .visual-title span {
            color: var(--mint);
        }

        .visual-lead {
            margin: 0 0 2rem;
            color: rgba(255, 255, 255, .72);
            font-size: 1.02rem;
            line-height: 1.65;
        }

        .benefits {
            display: grid;
            gap: .95rem;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .benefits li {
            display: flex;
            align-items: center;
            gap: .85rem;
            color: rgba(255, 255, 255, .9);
            font-size: .97rem;
        }

        .benefits li::before {
            width: 22px;
            height: 22px;
            flex: 0 0 auto;
            border-radius: 50%;
            background: #0a5f5a url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23fff' stroke-width='3.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 12.5l4.5 4.5L19 7.5'/%3E%3C/svg%3E") center / 13px no-repeat;
            box-shadow: 0 0 0 4px rgba(127, 209, 200, .18);
            content: "";
        }

        .visual-foot {
            position: relative;
            z-index: 1;
            margin: 0;
            color: rgba(255, 255, 255, .45);
            font-size: .82rem;
        }

        .register-main {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2.5rem;
            background:
                radial-gradient(circle at top right, rgba(63, 138, 116, .08), transparent 28%),
                linear-gradient(180deg, #f7fbfa 0%, #f2f8f6 100%);
        }

        .register-card {
            width: 100%;
            max-width: 41rem;
            padding: 2rem;
            border: 1px solid rgba(24, 66, 57, 0.1);
            border-radius: 1.5rem;
            background: rgba(255,255,255,0.74);
            box-shadow: 0 24px 60px -30px rgba(18, 52, 45, 0.35);
            backdrop-filter: blur(18px) saturate(130%);
            -webkit-backdrop-filter: blur(18px) saturate(130%);
        }

        .step-label {
            margin: 0 0 .45rem;
            color: var(--primary);
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .register-heading {
            margin: 0 0 .55rem;
            font-size: clamp(1.75rem, 2.4vw, 2.15rem);
            letter-spacing: -.02em;
        }

        .register-sub {
            margin: 0 0 1.25rem;
            color: var(--muted);
            line-height: 1.55;
        }

        .auth-back-link {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            margin-bottom: 1.25rem;
            padding: .55rem .85rem;
            border: 1px solid rgba(24, 66, 57, 0.12);
            border-radius: 999px;
            background: rgba(255,255,255,0.72);
            color: #004643;
            font-size: .84rem;
            font-weight: 700;
            text-decoration: none;
            transition: transform .2s ease, background .2s ease, box-shadow .2s ease;
        }
        .auth-back-link:hover { transform: translateY(-1px); background: rgba(255,255,255,0.96); box-shadow: 0 10px 24px -18px rgba(0,70,67,.45); }
        .auth-back-link svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }

        .stepper {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: .45rem;
            margin-bottom: 1.15rem;
        }

        .step {
            position: relative;
            height: 5px;
            border-radius: 999px;
            background: #e7efed;
        }

        .step.active,
        .step.done {
            background: linear-gradient(90deg, var(--primary), var(--primary-light));
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
        }

        .field.full { grid-column: 1 / -1; }
        .field { min-width: 0; }

        .label {
            display: block;
            margin-bottom: .45rem;
            color: var(--text);
            font-size: .85rem;
            font-weight: 600;
        }

        .label span { color: #b42318; }

        .input {
            width: 100%;
            height: 48px;
            padding: 0 .95rem;
            border: 1px solid rgba(24, 66, 57, 0.12);
            border-radius: 14px;
            outline: none;
            background: rgba(246, 250, 249, 0.9);
            color: var(--text);
            font: inherit;
            transition: border-color .2s ease, background .2s ease, box-shadow .2s ease;
        }

        .input:focus {
            border-color: rgba(0, 70, 67, .45);
            background: rgba(255,255,255,0.96);
            box-shadow: 0 0 0 4px rgba(0, 70, 67, .1), 0 10px 24px -18px rgba(0,70,67,.45);
        }

        .input::placeholder { color: #94a3a0; }

        .hint {
            margin-top: .35rem;
            color: var(--muted);
            font-size: .75rem;
        }

        .actions {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            margin-top: 1.5rem;
            padding-top: 1.25rem;
            border-top: 1px solid #edf1f0;
        }

        .form-alert {
            margin: 0 0 1.25rem;
            padding: .9rem 1rem;
            border: 1px solid #f0b4b4;
            border-radius: .8rem;
            background: #fdecec;
            color: #a12626;
            font-size: .9rem;
            line-height: 1.5;
        }

        .form-alert p { margin: 0; }
        .form-alert p + p { margin-top: .35rem; }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 48px;
            padding: .75rem 1.25rem;
            border: 1px solid rgba(24, 66, 57, 0.12);
            border-radius: 14px;
            background: rgba(255,255,255,0.75);
            color: var(--primary);
            font: inherit;
            font-size: .92rem;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: transform .2s ease, box-shadow .2s ease, background .2s ease;
        }

        .button:hover { transform: translateY(-1px); box-shadow: 0 10px 24px -18px rgba(0,70,67,.45); }

        .button-primary {
            border-color: transparent;
            background: linear-gradient(135deg, #0a5a55 0%, #004643 100%);
            box-shadow: 0 14px 30px -16px rgba(0, 70, 67, .75);
            color: #fff;
        }

        .button-primary:hover { transform: translateY(-2px); box-shadow: 0 18px 34px -16px rgba(0, 70, 67, .8); }
        [hidden] { display: none !important; }

        .reveal-ready .reveal { opacity: 0; transform: translateY(24px); transition: opacity .7s cubic-bezier(.22,1,.36,1), transform .7s cubic-bezier(.22,1,.36,1); transition-delay: var(--reveal-delay,0ms); }
        .reveal-ready .reveal.is-visible { opacity: 1; transform: none; }
        .form-step { transition: opacity .28s ease, transform .28s ease; }
        .form-step.is-entering { opacity: 0; transform: translateY(10px); }

        @media (max-width: 991.98px) {
            .register-page { grid-template-columns: 1fr; }
            .register-visual {
                min-height: 280px;
                position: relative;
                padding: 2rem 1.5rem;
            }
            .visual-body { margin: 1.5rem 0 .5rem; }
            .benefits { display: none; }
            .register-main { padding: 2rem 1.25rem 3rem; }
            .register-card { padding: 1.5rem; }
        }

        @media (max-width: 575.98px) {
            .register-visual { min-height: 240px; }
            .visual-lead { display: none; }
            .visual-title { font-size: 1.75rem; }
            .visual-foot { display: none; }
            .form-grid { grid-template-columns: 1fr; }
            .field.full { grid-column: auto; }
            .actions { flex-direction: column-reverse; }
            .button { width: 100%; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition: none !important; scroll-behavior: auto !important; }
            .reveal-ready .reveal { opacity: 1 !important; transform: none !important; }
        }
    </style>
</head>
<body>
<div class="register-page">
    <aside class="register-visual reveal">
        <div class="glow glow-a"></div>
        <div class="glow glow-b"></div>
        <a href="accueil.php" class="brand">Akademia</a>
        <div class="visual-body">
            <h1 class="visual-title">Créez votre espace.<br><span>Gérez sans limites.</span></h1>
            <p class="visual-lead">Centralisez les inscriptions, les apprenants, les paiements et les documents de votre centre.</p>
            <ul class="benefits">
                <li>Mise en place en quelques minutes</li>
                <li>Suivi complet des apprenants</li>
                <li>Paiements et reçus en FCFA</li>
                <li>Essai gratuit de 30 jours</li>
            </ul>
        </div>
        <p class="visual-foot">&copy; 2026 Akademia</p>
    </aside>

    <main class="register-main">
        <div class="register-card reveal">
            <a href="index.php" class="auth-back-link">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                Retour
            </a>
            <p class="step-label" id="stepLabel">Étape 1 sur 4</p>
            <h2 class="register-heading" id="stepTitle">Informations du centre</h2>
            <p class="register-sub" id="stepSub">Identifiez votre structure. Ces informations apparaîtront sur vos documents officiels.</p>

            <div class="stepper" aria-label="Progression de l'inscription">
                <span class="step active"></span>
                <span class="step"></span>
                <span class="step"></span>
                <span class="step"></span>
            </div>

            <?php if ($erreurs !== []): ?>
                <div class="form-alert" role="alert">
                    <?php foreach ($erreurs as $erreur): ?>
                        <p><?= e($erreur) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="inscription2.php" enctype="multipart/form-data" id="registerForm">
                <div class="form-step" data-step="1">
                    <div class="form-grid">
                        <div class="field">
                            <label class="label" for="name">Nom du centre <span>*</span></label>
                            <input class="input" id="name" name="name" value="<?= e($valeurs['name']) ?>" required placeholder="Ex. Centre Excellence">
                        </div>
                        <div class="field">
                            <label class="label" for="registration_number">Numéro d'agrément</label>
                            <input class="input" id="registration_number" name="registration_number" value="<?= e($valeurs['registration_number']) ?>" placeholder="Numéro officiel">
                        </div>
                        <div class="field">
                            <label class="label" for="email">E-mail <span>*</span></label>
                            <input class="input" type="email" id="email" name="email" value="<?= e($valeurs['email']) ?>" required placeholder="contact@centre.com">
                        </div>
                        <div class="field">
                            <label class="label" for="phone">Téléphone <span>*</span></label>
                            <input class="input" type="tel" id="phone" name="phone" value="<?= e($valeurs['phone']) ?>" required placeholder="+221 77 000 00 00">
                        </div>
                        <div class="field">
                            <label class="label" for="city">Ville <span>*</span></label>
                            <input class="input" id="city" name="city" value="<?= e($valeurs['city']) ?>" required>
                        </div>
                        <div class="field">
                            <label class="label" for="country">Pays <span>*</span></label>
                            <input class="input" id="country" name="country" value="<?= e($valeurs['country']) ?>" required>
                        </div>
                        <div class="field full">
                            <label class="label" for="address">Adresse complète <span>*</span></label>
                            <input class="input" id="address" name="address" value="<?= e($valeurs['address']) ?>" required>
                        </div>
                    </div>
                </div>

                <div class="form-step" data-step="2" hidden>
                    <div class="form-grid">
                        <div class="field full">
                            <label class="label" for="logo">Logo du centre</label>
                            <input class="input" type="file" id="logo" name="logo" accept="image/png,image/jpeg,image/svg+xml">
                            <div class="hint">PNG, JPG ou SVG — 2 Mo maximum.</div>
                        </div>
                        <div class="field">
                            <label class="label" for="primary_color">Couleur principale</label>
                            <input class="input" type="color" id="primary_color" name="primary_color" value="<?= e($valeurs['primary_color']) ?>">
                        </div>
                        <div class="field">
                            <label class="label" for="secondary_color">Couleur secondaire</label>
                            <input class="input" type="color" id="secondary_color" name="secondary_color" value="<?= e($valeurs['secondary_color']) ?>">
                        </div>
                    </div>
                </div>

                <div class="form-step" data-step="3" hidden>
                    <div class="form-grid">
                        <div class="field">
                            <label class="label" for="prenom_directeur">Prénom du directeur <span>*</span></label>
                            <input class="input" id="prenom_directeur" name="prenom_directeur" value="<?= e($valeurs['prenom_directeur']) ?>" required>
                        </div>
                        <div class="field">
                            <label class="label" for="nom_directeur">Nom du directeur <span>*</span></label>
                            <input class="input" id="nom_directeur" name="nom_directeur" value="<?= e($valeurs['nom_directeur']) ?>" required>
                        </div>
                        <div class="field full">
                            <label class="label" for="director_email">E-mail de connexion <span>*</span></label>
                            <input class="input" type="email" id="director_email" name="director_email" value="<?= e($valeurs['director_email']) ?>" required autocomplete="username" readonly>
                            <div class="hint">L’e-mail saisi à l’étape 1 sera utilisé pour la connexion.</div>
                        </div>
                        <div class="field">
                            <label class="label" for="password">Mot de passe <span>*</span></label>
                            <input class="input" type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
                            <div class="hint">8 caractères minimum.</div>
                        </div>
                        <div class="field">
                            <label class="label" for="password_confirmation">Confirmer <span>*</span></label>
                            <input class="input" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
                        </div>
                    </div>
                </div>

                <div class="form-step" data-step="4" hidden>
                    <p>Votre inscription est presque terminée. Vérifiez les informations saisies, puis acceptez les conditions pour créer votre centre.</p>
                    <label class="label">
                        <input type="checkbox" name="accept_terms" required>
                        J'accepte les conditions générales d'utilisation et la politique de confidentialité.
                    </label>
                </div>

                <div class="actions">
                    <button type="button" class="button" id="previousButton">Retour</button>
                    <button type="button" class="button button-primary" id="nextButton">Continuer</button>
                </div>
            </form>
        </div>
    </main>
</div>

<script>
    var currentStep = 1;
    var totalSteps = 4;
    var titles = [
        'Informations du centre',
        'Identité visuelle',
        'Compte directeur',
        'Récapitulatif'
    ];
    var subtitles = [
        'Identifiez votre structure. Ces informations apparaîtront sur vos documents officiels.',
        'Personnalisez l’apparence de votre espace et de vos documents.',
        'L’e-mail du centre servira également d’identifiant de connexion.',
        'Vérifiez les informations avant de créer votre espace.'
    ];

    var centerEmail = document.getElementById('email');
    var directorEmail = document.getElementById('director_email');
    function syncDirectorEmail() {
        directorEmail.value = centerEmail.value;
    }
    centerEmail.addEventListener('input', syncDirectorEmail);
    syncDirectorEmail();

    function showStep(step) {
        currentStep = step;
        document.querySelectorAll('.form-step').forEach(function (panel) {
            var active = Number(panel.dataset.step) === step;
            panel.hidden = !active;
            if (active) {
                panel.classList.add('is-entering');
                requestAnimationFrame(function () { panel.classList.remove('is-entering'); });
            }
        });
        document.querySelectorAll('.step').forEach(function (bar, index) {
            bar.classList.toggle('done', index + 1 < step);
            bar.classList.toggle('active', index + 1 === step);
        });
        document.getElementById('stepLabel').textContent = 'Étape ' + step + ' sur ' + totalSteps;
        document.getElementById('stepTitle').textContent = titles[step - 1];
        document.getElementById('stepSub').textContent = subtitles[step - 1];
        document.getElementById('previousButton').textContent = step === 1 ? 'Retour' : 'Précédent';
        document.getElementById('nextButton').textContent = step === totalSteps ? 'Créer mon centre' : 'Continuer';
    }

    document.getElementById('previousButton').addEventListener('click', function () {
        if (currentStep === 1) {
            window.location.href = 'index.php';
            return;
        }
        showStep(currentStep - 1);
    });

    document.getElementById('nextButton').addEventListener('click', function () {
        var panel = document.querySelector('.form-step[data-step="' + currentStep + '"]');
        var fields = panel.querySelectorAll('input');
        for (var i = 0; i < fields.length; i++) {
            if (!fields[i].reportValidity()) return;
        }

        if (currentStep === totalSteps) {
            document.getElementById('registerForm').submit();
            return;
        }
        showStep(currentStep + 1);
    });

    (function () {
        var items = Array.prototype.slice.call(document.querySelectorAll('.reveal'));
        if (!items.length) return;
        document.documentElement.classList.add('reveal-ready');
        items.forEach(function (el, i) { el.style.setProperty('--reveal-delay', Math.min(i * 120, 240) + 'ms'); });
        if (!('IntersectionObserver' in window)) { items.forEach(function (el) { el.classList.add('is-visible'); }); return; }
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) { if (entry.isIntersecting) { entry.target.classList.add('is-visible'); io.unobserve(entry.target); } });
        }, { threshold: 0.12 });
        items.forEach(function (el) { io.observe(el); });
    })();
</script>
</body>
</html>
