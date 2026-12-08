<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$erreurs = [];
$emailSaisi = '';

$utilisateurConnecte = utilisateur_connecte();
if ($utilisateurConnecte !== null && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . tableau_de_bord_selon_role($utilisateurConnecte['role']));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailSaisi = trim((string) ($_POST['email'] ?? ''));
    $motDePasse = (string) ($_POST['password'] ?? '');

    if ($emailSaisi === '' || $motDePasse === '') {
        $erreurs[] = 'Veuillez renseigner votre e-mail et votre mot de passe.';
    } else {
        try {
            $requete = db()->prepare(
                'SELECT u.id, u.centre_id, u.nom, u.prenom, u.email, u.mot_de_passe, u.role, u.statut,
                        c.nom AS centre_nom, c.couleur_principale, c.couleur_secondaire
                 FROM utilisateurs u
                 LEFT JOIN centres c ON c.id = u.centre_id
                 WHERE u.email = :email
                 LIMIT 1'
            );
            $requete->execute(['email' => $emailSaisi]);
            $utilisateur = $requete->fetch();

            if ($utilisateur === false || !password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
                $erreurs[] = 'E-mail ou mot de passe incorrect.';
            } elseif ($utilisateur['statut'] !== 'actif') {
                $erreurs[] = 'Ce compte est inactif. Veuillez contacter l’administration.';
            } else {
                db()->prepare('UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id = :id')
                    ->execute(['id' => $utilisateur['id']]);

                connecter_utilisateur($utilisateur);

                header('Location: ' . tableau_de_bord_selon_role($utilisateur['role']));
                exit;
            }
        } catch (Throwable $exception) {
            $erreurs[] = 'Connexion à la base de données impossible. Veuillez réessayer.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion | Akademia</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }

        body.auth-split {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            min-height: 100vh;
            margin: 0;
            background: #f6faf9;
            color: #0f2b29;
            font-family: "Inter", system-ui, -apple-system, "Segoe UI", sans-serif;
        }

        .auth-split-visual {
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

        .auth-split-visual::before,
        .auth-split-visual::after {
            content: "";
            position: absolute;
            border-radius: 50%;
            pointer-events: none;
        }

        .auth-split-visual::before {
            width: 28rem;
            height: 28rem;
            top: -8rem;
            right: -6rem;
            background: radial-gradient(circle at 30% 30%, rgba(255,255,255,.24), rgba(255,255,255,.02) 68%, transparent 72%);
        }

        .auth-split-visual::after {
            width: 18rem;
            height: 18rem;
            left: 10%;
            bottom: -6rem;
            background: radial-gradient(circle at 30% 30%, rgba(233,160,62,.3), rgba(233,160,62,.02) 70%, transparent 74%);
        }

        .auth-split-glow {
            position: absolute;
            border-radius: 50%;
            filter: blur(70px);
            pointer-events: none;
        }

        .auth-split-glow-a {
            top: -140px;
            right: -120px;
            width: 460px;
            height: 460px;
            background: rgba(127, 209, 200, .28);
        }

        .auth-split-glow-b {
            bottom: -160px;
            left: -100px;
            width: 380px;
            height: 380px;
            background: rgba(0, 70, 67, .35);
        }

        .auth-split-brand {
            position: relative;
            z-index: 1;
            display: inline-flex;
            align-items: center;
            align-self: flex-start;
            padding: .75rem 1.35rem;
            border-radius: 16px;
            background: rgba(255,255,255,.96);
            box-shadow: 0 16px 36px rgba(0, 0, 0, .2);
            text-decoration: none;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .auth-split-wordmark {
            display: inline-block;
            padding-left: .2em;
            color: #004643;
            font-size: 1.15rem;
            font-weight: 800;
            letter-spacing: .2em;
            line-height: 1;
            white-space: nowrap;
        }

        .auth-split-body {
            position: relative;
            z-index: 1;
            max-width: 30rem;
            margin: 2.5rem 0;
        }

        .auth-split-title {
            margin: 0 0 1.35rem;
            color: #fff;
            font-size: clamp(2rem, 3.1vw, 2.9rem);
            font-weight: 800;
            line-height: 1.12;
            letter-spacing: -.02em;
        }

        .auth-split-title span {
            background: linear-gradient(90deg, #7fd1c8 0%, #a8e6dd 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .auth-split-lead {
            margin: 0 0 2rem;
            color: rgba(255, 255, 255, .72);
            font-size: 1.02rem;
            line-height: 1.65;
        }

        .auth-split-points {
            display: grid;
            gap: .95rem;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .auth-split-points li {
            display: flex;
            align-items: center;
            gap: .85rem;
            color: rgba(255, 255, 255, .9);
            font-size: .97rem;
        }

        .auth-split-points li::before {
            flex: 0 0 auto;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background-color: #0a5f5a;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23fff' stroke-width='3.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 12.5l4.5 4.5L19 7.5'/%3E%3C/svg%3E");
            background-position: center;
            background-repeat: no-repeat;
            background-size: 13px 13px;
            box-shadow: 0 0 0 4px rgba(127, 209, 200, .18);
            content: "";
        }

        .auth-split-foot {
            position: relative;
            z-index: 1;
            margin: 0;
            color: rgba(255, 255, 255, .45);
            font-size: .82rem;
        }

        .auth-split-form {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 3rem 2.5rem;
            background:
                radial-gradient(circle at top right, rgba(63, 138, 116, .08), transparent 28%),
                linear-gradient(180deg, #f7fbfa 0%, #f2f8f6 100%);
        }

        .auth-split-form-inner {
            width: 100%;
            max-width: 29rem;
            padding: 2rem;
            border: 1px solid rgba(24, 66, 57, 0.1);
            border-radius: 1.5rem;
            background: rgba(255,255,255,0.74);
            box-shadow: 0 24px 60px -30px rgba(18, 52, 45, 0.35);
            backdrop-filter: blur(18px) saturate(130%);
            -webkit-backdrop-filter: blur(18px) saturate(130%);
        }

        .auth-split-heading {
            margin: 0 0 .6rem;
            color: #0f2b29;
            font-size: clamp(1.75rem, 2.4vw, 2.15rem);
            font-weight: 800;
            letter-spacing: -.02em;
        }

        .auth-split-heading span {
            background: linear-gradient(90deg, #004643 0%, #0a5f5a 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .auth-split-sub {
            margin: 0 0 2rem;
            color: #5f7a77;
            font-size: .98rem;
            line-height: 1.6;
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

        .auth-alert {
            margin: 0 0 1.25rem;
            padding: .9rem 1rem;
            border: 1px solid #f0b4b4;
            border-radius: .8rem;
            background: #fdecec;
            color: #a12626;
            font-size: .9rem;
            line-height: 1.5;
        }

        .auth-alert p { margin: 0; }
        .auth-alert p + p { margin-top: .35rem; }

        .auth-field { margin-bottom: 1.15rem; }

        .auth-label {
            display: block;
            margin-bottom: .5rem;
            color: #0f2b29;
            font-size: .88rem;
            font-weight: 600;
        }

        .auth-label-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 1rem;
        }

        .auth-link-sm {
            color: #004643;
            font-size: .82rem;
            font-weight: 500;
            text-decoration: none;
        }

        .auth-link-sm:hover { text-decoration: underline; }

        .auth-input {
            position: relative;
            display: flex;
            align-items: center;
        }

        .auth-input > svg {
            position: absolute;
            left: 1rem;
            width: 18px;
            height: 18px;
            fill: none;
            stroke: #94a3b8;
            stroke-width: 1.7;
            stroke-linecap: round;
            stroke-linejoin: round;
            pointer-events: none;
        }

        .auth-input input {
            width: 100%;
            padding: .95rem 1rem .95rem 2.85rem;
            border: 1px solid rgba(24, 66, 57, 0.12);
            border-radius: 14px;
            outline: none;
            background: rgba(246, 250, 249, 0.9);
            color: #0f2b29;
            font-size: .95rem;
            transition: border-color .2s ease, background .2s ease, box-shadow .2s ease, transform .2s ease;
        }

        .auth-input input::placeholder { color: #8aa09b; }

        .auth-input input:focus {
            border-color: rgba(0, 70, 67, .45);
            outline: none;
            background: rgba(255,255,255,0.96);
            box-shadow: 0 0 0 4px rgba(0, 70, 67, .1), 0 10px 24px -18px rgba(0,70,67,.45);
        }

        .auth-input:has(.auth-eye) input { padding-right: 3rem; }

        .auth-eye {
            position: absolute;
            right: .65rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            padding: 0;
            border: 0;
            border-radius: 8px;
            background: transparent;
            cursor: pointer;
        }

        .auth-eye svg {
            width: 19px;
            height: 19px;
            fill: none;
            stroke: #94a3b8;
            stroke-width: 1.7;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .auth-eye:hover svg, .auth-eye.is-on svg { stroke: #004643; }

        .auth-remember {
            display: flex;
            align-items: center;
            gap: .6rem;
            margin: .35rem 0 1.6rem;
        }

        .auth-remember input {
            width: 1.15rem;
            height: 1.15rem;
            margin: 0;
            border-radius: 6px;
            border-color: #cbd5e1;
            cursor: pointer;
        }

        .auth-remember input:checked {
            border-color: #004643;
            background-color: #004643;
        }

        .auth-remember label {
            color: #334155;
            font-size: .9rem;
            cursor: pointer;
        }

        .auth-submit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .6rem;
            width: 100%;
            padding: .95rem 1.25rem;
            border: 0;
            border-radius: 12px;
            background:  oklch(0.76 0.14 70);
            box-shadow: 0 14px 30px rgba(0, 70, 67, .28);
            color: #fff;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: transform .15s ease, box-shadow .15s ease, filter .15s ease;
        }

        .auth-submit svg {
            width: 19px;
            height: 19px;
            fill: none;
            stroke: #fff;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .auth-submit:hover {
            transform: translateY(-1px);
            filter: brightness(1.06);
            box-shadow: 0 18px 36px rgba(0, 70, 67, .36);
        }

        .auth-submit:active { transform: translateY(0); }

        .auth-split-alt {
            margin: 1.75rem 0 0;
            color: #5f7a77;
            font-size: .92rem;
            line-height: 1.7;
            text-align: center;
        }

        .auth-split-alt a {
            display: inline-block;
            margin-top: .15rem;
            color: #004643;
            font-weight: 700;
            text-decoration: none;
        }

        .auth-split-alt a:hover { text-decoration: underline; }

        .reveal-ready .reveal { opacity: 0; transform: translateY(24px); transition: opacity .7s cubic-bezier(.22,1,.36,1), transform .7s cubic-bezier(.22,1,.36,1); transition-delay: var(--reveal-delay,0ms); }
        .reveal-ready .reveal.is-visible { opacity: 1; transform: none; }

        @media (max-width: 991.98px) {
            body.auth-split { grid-template-columns: minmax(0, 1fr); }
            .auth-split-visual { min-height: auto; position: relative; padding: 2.25rem 1.75rem; }
            .auth-split-body { margin: 1.75rem 0 .5rem; }
            .auth-split-points { display: none; }
            .auth-split-foot { margin-top: 1.5rem; }
            .auth-split-form { padding: 2.25rem 1.5rem 3rem; }
            .auth-split-form-inner { padding: 1.5rem; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition: none !important; scroll-behavior: auto !important; }
            .reveal-ready .reveal { opacity: 1 !important; transform: none !important; }
        }
    </style>
</head>
<body class="auth-split">
    <aside class="auth-split-visual reveal">
        <div class="auth-split-glow auth-split-glow-a"></div>
        <div class="auth-split-glow auth-split-glow-b"></div>

        <a href="accueil.php" class="auth-split-brand"><span class="auth-split-wordmark">Akademia</span></a>

        <div class="auth-split-body">
            <h1 class="auth-split-title">Toute votre gestion.<br><span>Une seule plateforme.</span></h1>
            <p class="auth-split-lead">Rejoignez Akademia et pilotez vos inscriptions, vos apprenants et vos paiements depuis n'importe quel appareil.</p>
            <ul class="auth-split-points">
                <li>Inscriptions et dossiers apprenants centralisés</li>
                <li>Paiements, reçus et suivi des impayés en FCFA</li>
                <li>Documents officiels vérifiables et sécurisés</li>
                <li>Essai gratuit de 30 jours, sans engagement</li>
            </ul>
        </div>

        <p class="auth-split-foot">&copy; 2026 Akademia</p>
    </aside>

    <main class="auth-split-form">
        <div class="auth-split-form-inner reveal">
            <a href="index.php" class="auth-back-link">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                Retour
            </a>
            <h2 class="auth-split-heading">Bon retour <span>parmi nous</span></h2>
            <p class="auth-split-sub">Connectez-vous pour accéder à votre espace centre.</p>

            <?php if ($erreurs !== []): ?>
                <div class="auth-alert" role="alert">
                    <?php foreach ($erreurs as $erreur): ?>
                        <p><?= e($erreur) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="connexion2.php">
                <div class="auth-field">
                    <label for="email" class="auth-label">Adresse email</label>
                    <div class="auth-input">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.5" y="4.5" width="19" height="15" rx="2.5"/><path d="M3 7l9 6 9-6"/></svg>
                        <input type="email" id="email" name="email" value="<?= e($emailSaisi) ?>" placeholder="vous@exemple.com" required autofocus autocomplete="username">
                    </div>
                </div>

                <div class="auth-field">
                    <div class="auth-label-row">
                        <label for="password" class="auth-label">Mot de passe</label>
                        <a href="#" class="auth-link-sm">Mot de passe oublié ?</a>
                    </div>
                    <div class="auth-input">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10.5" width="16" height="10" rx="2.5"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/></svg>
                        <input type="password" id="password" name="password" placeholder="••••••••" required autocomplete="current-password">
                        <button type="button" class="auth-eye" data-target="password" aria-label="Afficher le mot de passe">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12z"/><circle cx="12" cy="12" r="2.8"/></svg>
                        </button>
                    </div>
                </div>

                <div class="auth-remember">
                    <input type="checkbox" name="remember" id="remember" value="1">
                    <label for="remember">Se souvenir de moi</label>
                </div>

                <button type="submit" class="auth-submit">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M14 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/></svg>
                    Se connecter
                </button>
            </form>

            <p class="auth-split-alt">
                Pas encore de compte ?<br>
                <a href="inscription2.php">Inscrire mon centre de formation ou entreprise</a>
            </p>
        </div>
    </main>

    

    <script>
        document.querySelectorAll('.auth-eye').forEach(function (button) {
            button.addEventListener('click', function () {
                var input = document.getElementById(button.dataset.target);
                if (!input) return;
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.classList.toggle('is-on', show);
                button.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
            });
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
