<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Inscriptions, paiements, présences, notes, stages et documents officiels vérifiables par QR Code pour les centres de formation.">
    <title>Akademia — La gestion des centres de formation, simplifiée</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
      :root {
        color-scheme: light;
        --background: oklch(0.982 0.008 85);
        --foreground: oklch(0.22 0.03 160);
        --card: oklch(1 0 0);
        --primary: oklch(0.42 0.09 162);
        --primary-foreground: lch(97.63% 3.7 93.14);
        --muted-foreground: oklch(0.5 0.025 160);
        --accent: #e9a03e;
        --accent-foreground: oklch(0.22 0.04 60);
        --success: oklch(0.62 0.14 152);
        --border: oklch(0.9 0.015 85);
        --gradient-hero: linear-gradient(135deg, oklch(0.25 0.045 162), oklch(0.42 0.09 162) 60%, oklch(0.55 0.11 140));
        --shadow-soft: 0 12px 32px -14px color-mix(in oklab, var(--primary) 35%, transparent);
        --font-display: "Fraunces", Georgia, serif;
        --font-sans: "Manrope", system-ui, sans-serif;
      }

      * { box-sizing: border-box; }
      html { scroll-behavior: smooth; }
      body {
        margin: 0;
        background: var(--background);
        color: var(--foreground);
        font-family: var(--font-sans);
        line-height: 1.5;
      }
      [id] { scroll-margin-top: 6rem; }
      a { color: inherit; text-decoration: none; }
      .container { width: min(100% - 2.5rem, 72rem); margin-inline: auto; }
      .display { font-family: var(--font-display); letter-spacing: -0.01em; }
      .hero {
        position: relative;
        overflow: hidden;
        padding: 9.5rem 1.25rem 6rem;
        background-image: var(--gradient-hero);
        color: var(--primary-foreground);
      }
      .hero::before,
      .hero::after {
        content: "";
        position: absolute;
        border-radius: 50%;
        pointer-events: none;
        filter: blur(2px);
      }
      .hero::before {
        width: 34rem;
        height: 34rem;
        top: -10rem;
        right: -6rem;
        background: radial-gradient(circle at 30% 30%, rgba(255,255,255,0.22), rgba(255,255,255,0.02) 68%, transparent 72%);
      }
      .hero::after {
        width: 22rem;
        height: 22rem;
        left: 8%;
        bottom: -8rem;
        background: radial-gradient(circle at 30% 30%, rgba(233,160,62,0.28), rgba(233,160,62,0.02) 70%, transparent 74%);
      }
      .hero-layout, .hero-content, .hero-visual { position: relative; z-index: 1; }
      .hero-layout {
        display: grid;
        grid-template-columns: minmax(0, .95fr) minmax(0, 1.05fr);
        align-items: center;
        gap: clamp(2rem, 4vw, 4rem);
      }
      .hero-content { min-width: 0; }
      .site-header {
        position: fixed;
        inset: 0 0 auto;
        z-index: 1000;
        color: var(--primary-foreground);
        background: linear-gradient(180deg, rgba(18, 52, 45, 0.52), rgba(18, 52, 45, 0.28));
        backdrop-filter: saturate(160%) blur(22px);
        -webkit-backdrop-filter: saturate(160%) blur(22px);
        border-bottom: 1px solid rgba(255, 255, 255, 0.14);
        box-shadow: 0 8px 32px rgba(8, 24, 21, 0.12);
        transition: background-color .25s ease, box-shadow .25s ease;
      }
      .site-header.scrolled {
        background: rgba(18, 52, 45, 0.72);
        box-shadow: 0 10px 36px rgba(8, 24, 21, 0.2);
      }
      .nav {
        min-height: 4.5rem;
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        justify-content: space-between;
        column-gap: 1rem;
        padding-block: .9rem;
      }
      .brand { font-size: 1.5rem; font-weight: 700; letter-spacing: -.01em; }
      .nav-links {
        display: flex;
        flex: 1 1 auto;
        min-width: 0;
        align-items: center;
        justify-content: center;
        gap: .35rem;
        overflow-x: auto;
        padding: .3rem;
        scrollbar-width: thin;
        white-space: nowrap;
      }
      .nav-link {
        flex: 0 0 auto;
        padding: .55rem .85rem;
        font-size: .72rem;
        font-weight: 600;
        letter-spacing: .01em;
        opacity: .86;
        border-radius: 999px;
        transition: background-color .2s ease, opacity .2s ease, transform .2s ease;
      }
      .nav-link:hover, .nav-link:focus-visible {
        opacity: 1;
        background: rgba(255, 255, 255, 0.12);
        text-decoration: none;
      }
      .nav-actions { display: flex; flex: 0 0 auto; align-items: center; gap: .6rem; }
      .nav-menu-toggle {
        display: none;
        width: 2.6rem;
        height: 2.6rem;
        place-items: center;
        border: 1px solid rgba(255, 255, 255, 0.22);
        border-radius: .8rem;
        background: rgba(255, 255, 255, 0.1);
        color: inherit;
        cursor: pointer;
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
      }
      .nav-menu-toggle:hover, .nav-menu-toggle:focus-visible { background: rgba(255, 255, 255, 0.18); }
      .nav-menu-toggle svg { width: 1.25rem; height: 1.25rem; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; }
      .nav-menu-toggle .close-icon,
      .nav-menu-toggle[aria-expanded="true"] .menu-icon { display: none; }
      .nav-menu-toggle[aria-expanded="true"] .close-icon { display: block; }
      .button {
        display: inline-flex;
        min-height: 2.6rem;
        align-items: center;
        justify-content: center;
        gap: .5rem;
        padding: .625rem 1.1rem;
        border: 1px solid transparent;
        border-radius: 999px;
        font: 600 .85rem var(--font-sans);
        cursor: pointer;
        transition: background-color .2s, color .2s, transform .2s, box-shadow .2s;
      }
      .button:hover { transform: translateY(-1px); }
      .button-ghost { background: transparent; color: inherit; }
      .button-ghost:hover { background: rgba(255, 255, 255, 0.1); }
      .button-accent { background: var(--accent); color: var(--accent-foreground); box-shadow: 0 8px 24px rgba(233, 160, 62, 0.28); }
      .button-accent:hover { background: color-mix(in oklab, var(--accent) 90%, black); }
      .button-outline {
        border-color: rgba(255, 255, 255, 0.28);
        background: rgba(255, 255, 255, 0.06);
        color: var(--primary-foreground);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
      }
      .button-outline:hover { background: rgba(255, 255, 255, 0.14); }
      .button-lg { min-height: 3.1rem; padding: .75rem 1.35rem; }
      .eyebrow {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255,255,255,0.16);
        padding: .4rem .85rem;
        font-size: .74rem;
        font-weight: 600;
        letter-spacing: .01em;
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        box-shadow: inset 0 1px 0 rgba(255,255,255,.18);
      }
      .hero h1 {
        max-width: 48rem;
        margin: 1.5rem 0 0;
        font-size: clamp(2.5rem, 7vw, 3.75rem);
        font-weight: 700;
        line-height: 1.05;
      }
      .hero-copy { max-width: 36rem; margin: 1.5rem 0 0; font-size: 1.1rem; line-height: 1.8; opacity: .88; }
      .hero-actions { display: flex; flex-wrap: wrap; gap: .8rem; margin-top: 2.1rem; }
      .hero-visual { width: 100%; max-width: 45rem; justify-self: end; margin: 0; }
      .hero-visual img { display: block; width: 100%; height: auto; filter: drop-shadow(0 24px 44px rgba(0,0,0,.2)); }
      .hero-visual-caption { margin: .25rem 0 0; color: rgb(255 255 255 / 78%); font-size: .75rem; text-align: center; }
      .section { padding-block: 5rem; }
      .section h2 { margin: 0; font-size: clamp(1.875rem, 4vw, 2.25rem); line-height: 1.2; }
      .feature-grid, .plans-grid {
        display: grid;
        gap: 1.25rem;
        margin-top: 2.5rem;
      }
      .feature-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
      .feature-card, .plan-card {
        border: 1px solid rgba(26, 66, 57, 0.1);
        border-radius: 1.1rem;
        background: rgba(255, 255, 255, 0.72);
        box-shadow: 0 18px 50px -24px rgba(18, 52, 45, 0.28);
        backdrop-filter: blur(14px) saturate(130%);
        -webkit-backdrop-filter: blur(14px) saturate(130%);
      }
      .feature-card {
        padding: 1.6rem;
        position: relative;
        overflow: hidden;
        transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease;
      }
      .feature-card::before {
        content: "";
        position: absolute;
        inset: 0 0 auto;
        height: 1px;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,.9), transparent);
      }
      .feature-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 24px 56px -22px rgba(18, 52, 45, 0.34);
        border-color: rgba(26, 66, 57, 0.18);
      }
      .icon {
        width: 2.85rem;
        height: 2.85rem;
        padding: .7rem;
        border-radius: .9rem;
        color: var(--primary);
        background: linear-gradient(180deg, rgba(26, 66, 57, 0.1), rgba(26, 66, 57, 0.04));
        box-shadow: inset 0 1px 0 rgba(255,255,255,.8);
      }
      .feature-card h3 { margin: 1.1rem 0 0; font-size: 1.02rem; }
      .feature-card p { margin: .45rem 0 0; color: var(--muted-foreground); font-size: .875rem; line-height: 1.7; }
      .why-section { background: color-mix(in oklab, var(--primary) 3%, var(--background)); }
      .section-kicker {
        display: block;
        margin-bottom: .6rem;
        color: var(--accent-foreground);
        font-size: .7rem;
        font-weight: 800;
        letter-spacing: .12em;
        text-transform: uppercase;
      }
      .why-heading {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 2rem;
      }
      .why-heading h2 { max-width: 32rem; }
      .why-heading h2 span { color: #CB8B35; }
      .why-intro {
        max-width: 27rem;
        margin: 0;
        color: var(--muted-foreground);
        font-size: .9rem;
      }
      .why-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: .85rem;
        margin-top: 2rem;
      }
      .why-card {
        min-height: 11rem;
        padding: 1.4rem;
        border: 1px solid rgba(26, 66, 57, 0.1);
        border-radius: 1rem;
        background: rgba(255, 255, 255, 0.68);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        box-shadow: 0 14px 36px -24px rgba(18, 52, 45, 0.25);
        transition: transform .25s ease, box-shadow .25s ease;
      }
      .why-card:hover { transform: translateY(-3px); box-shadow: 0 20px 44px -24px rgba(18, 52, 45, 0.3); }
      .why-number {
        display: block;
        margin-bottom: 1.1rem;
        color: var(--accent-foreground);
        font-family: var(--font-display);
        font-size: 1.35rem;
        font-weight: 700;
      }
      .why-card h3 { margin: 0; font-size: .95rem; }
      .why-card p {
        margin: .4rem 0 0;
        color: var(--muted-foreground);
        font-size: .8rem;
        line-height: 1.65;
      }
      .why-card-dark {
        border-color: var(--foreground);
        background: var(--foreground);
        color: var(--primary-foreground);
      }
      .why-card-dark .why-number { color: var(--accent); }
      .why-card-dark p { color: color-mix(in oklab, var(--primary-foreground) 72%, transparent); }
      .lp-section-tint {
        background: color-mix(in oklab, var(--primary) 7%, var(--background));
      }
      .lp-verification-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        align-items: center;
        gap: 3.5rem;
      }
      .lp-eyebrow {
        display: inline-flex;
        border-radius: 999px;
        padding: .4rem .85rem;
        background: color-mix(in oklab, var(--primary) 10%, var(--card));
        color: var(--primary);
        font-size: .75rem;
        font-weight: 700;
        letter-spacing: .06em;
        text-transform: uppercase;
      }
      .lp-section-title-left {
        max-width: 38rem;
        margin-top: 1.25rem;
      }
      .lp-section-lead-left {
        max-width: 38rem;
        margin: 1rem 0 0;
        color: var(--muted-foreground);
        line-height: 1.75;
      }
      .lp-steps {
        display: grid;
        gap: .75rem;
        margin: 1.75rem 0 0;
        padding: 0;
        list-style: none;
      }
      .lp-steps li {
        display: flex;
        align-items: flex-start;
        gap: .75rem;
        color: var(--foreground);
        font-size: .925rem;
      }
      .lp-step-num {
        flex: 0 0 2rem;
        display: inline-grid;
        width: 2rem;
        height: 2rem;
        place-items: center;
        border-radius: 50%;
        background: var(--card);
        color: var(--primary);
        box-shadow: 0 0 0 1px var(--border);
        font-weight: 700;
        margin-top: .1rem;
      }
      .lp-note {
        margin: 1.25rem 0 0;
        color: var(--primary);
        font-size: .875rem;
        font-weight: 700;
      }
      .lp-verify {
        padding: 2.25rem;
        border: 1px solid rgba(26, 66, 57, 0.1);
        border-radius: 1.4rem;
        background: rgba(255, 255, 255, 0.72);
        box-shadow: 0 24px 60px -28px rgba(18, 52, 45, 0.32);
        backdrop-filter: blur(18px) saturate(130%);
        -webkit-backdrop-filter: blur(18px) saturate(130%);
      }
      .lp-verify-heading {
        display: flex;
        align-items: flex-start;
        gap: 1rem;
      }
      .lp-verify-icon {
        display: grid;
        flex: 0 0 3rem;
        width: 3rem;
        height: 3rem;
        place-items: center;
        border-radius: .9rem;
        background: color-mix(in oklab, var(--primary) 10%, var(--card));
        color: var(--primary);
      }
      .lp-verify-icon svg {
        width: 1.6rem;
        height: 1.6rem;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.8;
        stroke-linecap: round;
        stroke-linejoin: round;
      }
      .lp-verify-heading > div { min-width: 0; }
      .lp-verify-title { margin: 0; font-family: var(--font-display); font-size: clamp(1.15rem, 3vw, 1.35rem); }
      .lp-verify-sub { margin: .3rem 0 0; color: var(--muted-foreground); font-size: .9rem; }
      .lp-verify-form { margin-top: 1.75rem; }
      .lp-verify-label { display: block; margin-bottom: .5rem; font-size: .875rem; font-weight: 700; }
      .lp-verify-input-row { display: flex; gap: .65rem; }
      .lp-verify-input {
        flex: 1;
        min-width: 0;
        min-height: 3rem;
        border: 1px solid var(--border);
        border-radius: .65rem;
        padding: .7rem .9rem;
        background: var(--background);
        color: var(--foreground);
        font: 500 .9rem var(--font-sans);
      }
      .lp-verify-input:focus-visible {
        outline: 3px solid color-mix(in oklab, var(--primary) 25%, transparent);
        border-color: var(--primary);
      }
      .lp-verify-submit { flex: 0 0 auto; }
      .lp-verify-divider {
        display: flex;
        align-items: center;
        gap: .75rem;
        margin: 1.25rem 0;
        color: var(--muted-foreground);
        font-size: .75rem;
        font-weight: 700;
        text-transform: uppercase;
      }
      .lp-verify-divider::before, .lp-verify-divider::after {
        height: 1px;
        flex: 1;
        background: var(--border);
        content: "";
      }
      .lp-scan-button {
        width: 100%;
        border: 1px solid var(--border);
        background: var(--card);
        color: var(--foreground);
      }
      .lp-scan-button:hover {
        border-color: var(--primary);
        background: color-mix(in oklab, var(--primary) 6%, var(--card));
      }
      .lp-scan-button svg {
        width: 1.15rem;
        height: 1.15rem;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.8;
        stroke-linecap: round;
        stroke-linejoin: round;
      }
      .lp-scanner {
        margin-top: 1rem;
        overflow: hidden;
        border: 1px solid var(--border);
        border-radius: .85rem;
        background: #101a17;
      }
      .lp-scanner[hidden] { display: none; }
      .lp-scanner video {
        display: block;
        width: 100%;
        max-height: 20rem;
        object-fit: cover;
      }
      .lp-scanner-actions { padding: .75rem; text-align: right; }
      .lp-scanner-stop {
        min-height: 2.25rem;
        border: 1px solid rgb(255 255 255 / 35%);
        background: transparent;
        color: #fff;
      }
      .lp-verify-status {
        min-height: 1.4rem;
        margin: .8rem 0 0;
        color: var(--muted-foreground);
        font-size: .8rem;
      }
      .lp-verify-status[data-state="error"] { color: #a63232; }
      .lp-verify-status[data-state="success"] { color: var(--primary); font-weight: 700; }
      .lp-verify-footnote {
        margin: 1rem 0 0;
        color: var(--muted-foreground);
        font-size: .75rem;
        line-height: 1.5;
      }
      .lp-verify-footnote a {
        color: var(--primary);
        font-weight: 700;
        text-decoration: underline;
        text-underline-offset: .15em;
      }
      .lp-verify-meta {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: .75rem;
        margin-top: 1.25rem;
        padding-top: 1rem;
        border-top: 1px solid var(--border);
        text-align: left;
      }
      .lp-verify-meta div { display: grid; gap: .2rem; }
      .lp-verify-meta span { color: var(--muted-foreground); font-size: .75rem; }
      .lp-verify-meta strong { font-size: .825rem; }
      .plans-heading { text-align: center; }
      .plans-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        align-items: stretch;
        gap: 1.25rem;
      }
      .plan-card {
        display: flex;
        flex-direction: column;
        padding: 2rem 1.6rem 1.6rem;
        border-radius: 1.25rem;
        text-align: center;
        background: rgba(255,255,255,0.74);
        backdrop-filter: blur(14px) saturate(125%);
        -webkit-backdrop-filter: blur(14px) saturate(125%);
        transition: border-color .25s ease, box-shadow .25s ease, transform .25s ease;
      }
      .plan-card:hover {
        transform: translateY(-.25rem);
        box-shadow: 0 18px 40px -18px color-mix(in oklab, var(--primary) 36%, transparent);
      }
      .plan-card h3 {
        margin: 0;
        font-family: var(--font-sans);
        font-size: .95rem;
        font-weight: 800;
        letter-spacing: .08em;
        text-transform: uppercase;
      }
      .plan-caption {
        margin: .25rem 0 0;
        color: var(--muted-foreground);
        font-size: .78rem;
      }
      .plan-price {
        margin-top: 1rem;
        font-family: var(--font-sans);
        font-size: clamp(1.9rem, 3vw, 2.4rem);
        font-weight: 800;
        letter-spacing: -.05em;
        line-height: 1.15;
      }
      .plan-price span {
        display: block;
        margin-top: .35rem;
        color: var(--muted-foreground);
        font: 500 .75rem var(--font-sans);
        letter-spacing: 0;
      }
      .plan-card ul {
        display: grid;
        gap: .9rem;
        margin: 1.65rem 0 1.75rem;
        padding: 0;
        list-style: none;
        text-align: left;
        font-size: .82rem;
      }
      .plan-card li { display: flex; align-items: flex-start; gap: .6rem; }
      .check {
        flex: 0 0 1rem;
        width: 1rem;
        height: 1rem;
        margin-top: .1rem;
        color: var(--primary);
      }
      .plan-card .button {
        width: 100%;
        min-height: 2.85rem;
        margin-top: auto;
        border-radius: 999px;
      }
      .plan-card .plan-button {
        border-color: var(--border);
        background: color-mix(in oklab, var(--muted-foreground) 16%, var(--card));
        color: var(--foreground);
        transition: background-color .2s ease, border-color .2s ease, color .2s ease;
      }
      .plan-card .plan-button:hover {
        border-color: var(--primary);
        background: var(--primary);
        color: var(--primary-foreground);
      }
      .plan-highlight {
        z-index: 1;
        border: 2px solid var(--accent);
        box-shadow: 0 16px 38px -20px color-mix(in oklab, var(--accent) 80%, transparent);
      }
      .plan-highlight h3 { color: color-mix(in oklab, var(--accent) 75%, var(--foreground)); }
      .plan-highlight .check { color: var(--primary); }
      .plan-highlight .plan-button {
        border-color: var(--accent);
        background: var(--accent);
        color: var(--accent-foreground);
      }
      .plan-highlight .plan-button:hover {
        border-color: color-mix(in oklab, var(--accent) 85%, black);
        background: color-mix(in oklab, var(--accent) 85%, black);
        color: var(--accent-foreground);
      }
      .lp-cta {
        position: relative;
        overflow: hidden;
        padding: clamp(2.75rem, 6vw, 4rem) 2rem;
        border-radius: 1.5rem;
        background: radial-gradient(120% 120% at 50% 0%, oklch(0.5 0.1 162), var(--primary) 58%, oklch(0.25 0.045 162));
        color: var(--primary-foreground);
        text-align: center;
        box-shadow: 0 24px 56px color-mix(in oklab, var(--primary) 24%, transparent);
      }
      .lp-cta-title {
        position: relative;
        margin: 0;
        color: var(--primary-foreground);
        font-family: var(--font-display);
        font-size: clamp(1.7rem, 3.5vw, 2.5rem);
      }
      .lp-cta-text {
        position: relative;
        max-width: 36rem;
        margin: 1rem auto 1.75rem;
        color: color-mix(in oklab, var(--primary-foreground) 82%, transparent);
        line-height: 1.75;
      }
      .lp-cta-button { position: relative; }
      .lp-cta-button svg {
        width: 1rem;
        height: 1rem;
        fill: none;
        stroke: currentColor;
        stroke-width: 2;
        stroke-linecap: round;
        stroke-linejoin: round;
      }
      .lp-cta-note {
        position: relative;
        margin: 1rem 0 0;
        color: color-mix(in oklab, var(--primary-foreground) 68%, transparent);
        font-size: .82rem;
      }
      .faq-section { background: color-mix(in oklab, var(--primary) 3%, var(--background)); }
      .faq-layout {
        display: grid;
        grid-template-columns: minmax(0, .95fr) minmax(0, 1.25fr);
        align-items: center;
        gap: 3rem;
      }
      .faq-intro h2 { margin: 0; color: #CB8B35; }
      .faq-intro p {
        margin: .85rem 0 0;
        color: var(--muted-foreground);
        font-size: .9rem;
      }
      .faq-visual {
        display: flex;
        align-items: center;
        justify-content: center;
        min-width: 0;
      }
      .faq-illustration {
        display: block;
        width: 100%;
        height: auto;
        max-width: 30rem;
      }
      .faq-content { min-width: 0; }
      .faq-intro { margin-bottom: 1.25rem; }
      .faq-list { display: grid; gap: .65rem; }
      .faq-item {
        overflow: hidden;
        border: 1px solid rgba(26, 66, 57, 0.1);
        border-radius: 1rem;
        background: rgba(255, 255, 255, 0.7);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        box-shadow: 0 10px 28px -22px rgba(18,52,45,.28);
      }
      .faq-item summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 1rem 1.1rem;
        cursor: pointer;
        font-size: .87rem;
        font-weight: 700;
        list-style: none;
      }
      .faq-item summary::-webkit-details-marker { display: none; }
      .faq-item summary::after {
        flex: 0 0 1.5rem;
        display: grid;
        width: 1.5rem;
        height: 1.5rem;
        place-items: center;
        border-radius: 50%;
        background: color-mix(in oklab, var(--accent) 18%, var(--card));
        color: var(--accent-foreground);
        content: "+";
        font-size: 1.1rem;
        line-height: 1;
      }
      .faq-item[open] summary::after { content: "−"; }
      .faq-item summary:focus-visible {
        outline: 3px solid color-mix(in oklab, var(--primary) 35%, transparent);
        outline-offset: -3px;
      }
      .faq-answer {
        margin: 0;
        padding: 0 1.1rem 1rem;
        color: var(--muted-foreground);
        font-size: .84rem;
        line-height: 1.7;
      }
      .contact-grid {
        display: grid;
        grid-template-columns: minmax(0, .85fr) minmax(0, 1.3fr);
        gap: 1.25rem;
        margin-top: 2rem;
      }
      .contact-title-accent { color: var(--accent); }
      .contact-intro { margin: .5rem 0 0; color: var(--muted-foreground); font-size: .9rem; }
      .contact-details, .contact-form {
        border: 1px solid rgba(26, 66, 57, 0.1);
        border-radius: 1.1rem;
        background: rgba(255, 255, 255, 0.72);
        box-shadow: 0 18px 46px -26px rgba(18,52,45,.3);
        backdrop-filter: blur(14px);
        -webkit-backdrop-filter: blur(14px);
      }
      .contact-details { display: grid; align-content: start; gap: .75rem; padding: 1.25rem; }
      .contact-lottie { width: min(100%, 18rem); aspect-ratio: 1; justify-self: center; }
      .contact-lottie svg { display: block; width: 100%; height: 100%; }
      .contact-lottie-status { margin: 0; color: var(--muted-foreground); font-size: .75rem; text-align: center; }
      .contact-lottie-status[hidden] { display: none; }
      .contact-detail {
        display: flex;
        align-items: center;
        gap: .8rem;
        min-width: 0;
        padding: .85rem;
        border: 1px solid rgba(26, 66, 57, 0.08);
        border-radius: .85rem;
        background: rgba(255,255,255,0.55);
      }
      .contact-detail-icon {
        display: grid;
        flex: 0 0 2.4rem;
        width: 2.4rem;
        height: 2.4rem;
        place-items: center;
        border-radius: .65rem;
        background: color-mix(in oklab, var(--accent) 16%, var(--card));
        color: var(--accent-foreground);
      }
      .contact-detail-icon svg {
        width: 1.1rem;
        height: 1.1rem;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.8;
        stroke-linecap: round;
        stroke-linejoin: round;
      }
      .contact-detail-copy { display: grid; min-width: 0; }
      .contact-detail-copy span { color: var(--muted-foreground); font-size: .72rem; }
      .contact-detail-copy a { overflow-wrap: anywhere; font-size: .85rem; font-weight: 700; }
      .contact-form { display: grid; gap: .85rem; padding: 1.25rem; }
      .contact-form h3 { margin: 0 0 .1rem; font-size: 1rem; }
      .contact-fields {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: .8rem;
      }
      .contact-field { display: grid; gap: .35rem; }
      .contact-field-full { grid-column: 1 / -1; }
      .contact-field label { font-size: .75rem; font-weight: 700; }
      .contact-field input, .contact-field textarea {
        width: 100%;
        min-height: 2.7rem;
        border: 1px solid var(--border);
        border-radius: .55rem;
        padding: .65rem .75rem;
        background: var(--background);
        color: var(--foreground);
        font: 400 .82rem var(--font-sans);
      }
      .contact-field textarea { min-height: 6rem; resize: vertical; }
      .contact-field input:focus-visible, .contact-field textarea:focus-visible {
        outline: 3px solid color-mix(in oklab, var(--primary) 24%, transparent);
        border-color: var(--primary);
      }
      .contact-submit { width: 100%; }
      .contact-form-note { margin: -.2rem 0 0; color: var(--muted-foreground); font-size: .7rem; }
      .chatbot-widget {
        position: fixed;
        right: 1.25rem;
        bottom: 1.25rem;
        z-index: 1000;
        display: grid;
        justify-items: end;
        gap: .75rem;
      }
      .chatbot-panel {
        display: flex;
        width: min(23rem, calc(100vw - 2rem));
        max-height: min(36rem, calc(100vh - 7rem));
        flex-direction: column;
        overflow: hidden;
        border: 1px solid var(--border);
        border-radius: 1rem;
        background: var(--card);
        box-shadow: 0 20px 60px rgb(15 43 41 / 22%);
      }
      .chatbot-panel[hidden] { display: none; }
      .chatbot-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 1rem 1.1rem;
        background: var(--primary);
        color: var(--primary-foreground);
      }
      .chatbot-heading { display: flex; align-items: center; gap: .7rem; }
      .chatbot-avatar {
        display: grid;
        width: 2.4rem;
        height: 2.4rem;
        place-items: center;
        border: 1px solid rgb(255 255 255 / 28%);
        border-radius: 50%;
        background: rgb(255 255 255 / 12%);
        font-size: 1.15rem;
      }
      .chatbot-title { margin: 0; font-size: .9rem; font-weight: 800; }
      .chatbot-subtitle { margin: .15rem 0 0; color: rgb(255 255 255 / 76%); font-size: .7rem; }
      .chatbot-close {
        display: grid;
        width: 2rem;
        height: 2rem;
        place-items: center;
        border: 0;
        border-radius: 50%;
        background: transparent;
        color: inherit;
        cursor: pointer;
        font: inherit;
        font-size: 1.35rem;
      }
      .chatbot-close:hover, .chatbot-close:focus-visible { background: rgb(255 255 255 / 14%); }
      .chatbot-log {
        display: flex;
        min-height: 7rem;
        flex: 1;
        flex-direction: column;
        gap: .65rem;
        overflow-y: auto;
        padding: 1rem;
      }
      .chatbot-message {
        max-width: 92%;
        margin: 0;
        padding: .7rem .8rem;
        border-radius: .8rem .8rem .8rem .2rem;
        background: color-mix(in oklab, var(--primary) 7%, var(--card));
        color: var(--foreground);
        font-size: .78rem;
        line-height: 1.55;
        overflow-wrap: anywhere;
      }
      .chatbot-user {
        align-self: flex-end;
        border-radius: .8rem .8rem .2rem .8rem;
        background: var(--primary);
        color: var(--primary-foreground);
      }
      .chatbot-message a {
        display: inline-block;
        margin-top: .35rem;
        color: var(--primary);
        font-weight: 800;
        text-decoration: underline;
      }
      .chatbot-user a { color: inherit; }
      .chatbot-prompts {
        display: grid;
        gap: .45rem;
        max-height: 12rem;
        overflow-y: auto;
        padding: .75rem 1rem 1rem;
        border-top: 1px solid var(--border);
      }
      .chatbot-prompts-label {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
        margin: 0;
        color: var(--muted-foreground);
        cursor: pointer;
        font-size: .68rem;
        font-weight: 800;
        letter-spacing: .06em;
        list-style: none;
        text-transform: uppercase;
      }
      .chatbot-prompts-label::-webkit-details-marker { display: none; }
      .chatbot-prompts-label::after {
        content: "+";
        color: var(--primary);
        font-size: 1rem;
        line-height: 1;
      }
      .chatbot-prompts[open] .chatbot-prompts-label::after { content: "−"; }
      .chatbot-prompt {
        width: 100%;
        padding: .55rem .7rem;
        border: 1px solid var(--border);
        border-radius: .6rem;
        background: var(--card);
        color: var(--foreground);
        cursor: pointer;
        font: 600 .73rem var(--font-sans);
        text-align: left;
        transition: border-color .15s ease, background-color .15s ease;
      }
      .chatbot-prompt:hover, .chatbot-prompt:focus-visible {
        border-color: var(--primary);
        background: color-mix(in oklab, var(--primary) 5%, var(--card));
      }
      .chatbot-compose {
        display: grid;
        gap: .5rem;
        padding: .75rem 1rem 1rem;
        border-top: 1px solid var(--border);
      }
      .chatbot-compose label {
        color: var(--muted-foreground);
        font-size: .72rem;
        font-weight: 700;
      }
      .chatbot-compose textarea {
        width: 100%;
        min-height: 3.5rem;
        max-height: 6rem;
        resize: vertical;
        border: 1px solid var(--border);
        border-radius: .55rem;
        padding: .6rem .7rem;
        background: var(--background);
        color: var(--foreground);
        font: 400 .78rem var(--font-sans);
      }
      .chatbot-compose textarea:focus-visible {
        outline: 3px solid color-mix(in oklab, var(--primary) 24%, transparent);
        border-color: var(--primary);
      }
      .chatbot-compose button {
        justify-self: end;
        border: 0;
        border-radius: .55rem;
        padding: .55rem .8rem;
        background: var(--primary);
        color: var(--primary-foreground);
        cursor: pointer;
        font: 700 .75rem var(--font-sans);
      }
      .chatbot-compose button:hover, .chatbot-compose button:focus-visible {
        background: color-mix(in oklab, var(--primary) 88%, black);
      }
      .chatbot-toggle {
        display: grid;
        width: 3.5rem;
        height: 3.5rem;
        place-items: center;
        border: 0;
        border-radius: 50%;
        background: var(--accent);
        box-shadow: 0 10px 28px color-mix(in oklab, var(--foreground) 25%, transparent);
        color: var(--accent-foreground);
        cursor: pointer;
        transition: transform .18s ease, background-color .18s ease;
      }
      .chatbot-toggle:hover { transform: translateY(-2px); background: color-mix(in oklab, var(--accent) 90%, black); }
      .chatbot-toggle svg {
        width: 1.55rem;
        height: 1.55rem;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.8;
        stroke-linecap: round;
        stroke-linejoin: round;
      }
      .footer { border-top: 1px solid var(--border); padding: 2rem 1.25rem; color: var(--muted-foreground); text-align: center; font-size: .875rem; }

      :root {
    --socle-primary: #004643;
    --socle-font-body: "Inter", "Segoe UI", system-ui, sans-serif;
}

.footer-socle {
    margin-top: 4rem;
    padding: 3.5rem 0 1.5rem;
    background: var(--socle-primary);
    color: rgba(255,255,255,.85);
}

.footer-grid {
    display: grid;
    grid-template-columns: minmax(0, 2fr) repeat(2, minmax(0, 1fr)) minmax(0, 1.25fr);
    gap: 2.5rem;
}

.footer-socle h6 {
    margin: 0 0 1rem;
}

.footer-socle p {
    margin: 0;
}

.footer-socle h6 {
    color: #fff;
}

.footer-socle a {
    color: rgba(255,255,255,.8);
    text-decoration: none;
}

.footer-socle a:hover {
    color: #fff;
    text-decoration: underline;
}

.footer-description {
    max-width: 26rem;
    line-height: 1.7;
}

.footer-links {
    display: grid;
    gap: .65rem;
    margin: 0;
    padding: 0;
    list-style: none;
}

.footer-contact {
    display: grid;
    gap: .35rem;
}

.footer-wordmark {
    display: inline-block;
    margin-bottom: .9rem;
    color: #fff;
    font-family: var(--socle-font-body);
    font-size: 1.35rem;
    font-weight: 800;
    letter-spacing: .16em;
    line-height: 1;
    text-transform: uppercase;
    white-space: nowrap;
}

      .footer-bottom {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        margin-top: 2.5rem;
        padding-top: 1.5rem;
        border-top: 1px solid rgba(255,255,255,.15);
        color: rgba(255,255,255,.65);
        font-size: .85rem;
      }

      .reveal-ready .reveal {
        opacity: 0;
        transform: translateY(28px);
        transition: opacity .75s cubic-bezier(.22, 1, .36, 1), transform .75s cubic-bezier(.22, 1, .36, 1);
        transition-delay: var(--reveal-delay, 0ms);
      }
      .reveal-ready .reveal.reveal-scale {
        transform: translateY(20px) scale(.97);
      }
      .reveal-ready .reveal.is-visible {
        opacity: 1;
        transform: none;
      }

      @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after { animation: none !important; transition: none !important; scroll-behavior: auto !important; }
        .reveal-ready .reveal { opacity: 1 !important; transform: none !important; }
      }

      @media (max-width: 991px) {
        .lp-verification-grid { grid-template-columns: minmax(0, 1fr); gap: 2rem; }
        .lp-verify { width: 100%; max-width: 44rem; justify-self: center; }
      }
      @media (max-width: 900px) {
        .hero-layout { grid-template-columns: minmax(0, 1fr); gap: 1.75rem; }
        .hero-content { max-width: 48rem; }
        .hero-visual { max-width: 40rem; justify-self: center; }
      }
      @media (max-width: 767px) {
        .feature-grid, .plans-grid, .why-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .hero { padding-top: 8rem; }
        .why-heading { align-items: flex-start; flex-direction: column; gap: .75rem; }
        .faq-layout, .contact-grid { grid-template-columns: 1fr; gap: 1.5rem; }
        .faq-illustration { max-width: 24rem; }
        .footer-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .footer-brand { grid-column: 1 / -1; }
        .footer-bottom { align-items: flex-start; flex-direction: column; }
      }
      @media (max-width: 639px) {
        .nav .button-accent { display: none; }
        .hero-visual { width: calc(100% - 1rem); }
        .feature-grid, .plans-grid { grid-template-columns: 1fr; }
        .lp-verify { padding: 1.5rem 1.25rem; }
        .lp-verify-input-row { flex-direction: column; }
        .lp-verify-submit { width: 100%; }
        .lp-verify-meta { grid-template-columns: 1fr; }
        .why-grid { grid-template-columns: 1fr; }
        .why-card { min-height: 0; }
        .contact-fields { grid-template-columns: 1fr; }
        .contact-field-full { grid-column: auto; }
        .chatbot-widget { right: .75rem; bottom: .75rem; }
        .chatbot-panel { max-height: min(34rem, calc(100vh - 6rem)); }
        .footer-socle { margin-top: 3rem; padding: 2.5rem 0 1.25rem; }
        .footer-grid { grid-template-columns: 1fr; gap: 2rem; }
        .footer-brand { grid-column: auto; }
      }
      @media (max-width: 767px) {
        .nav { flex-wrap: nowrap; }
        .nav-actions { order: 1; margin-left: auto; }
        .nav-menu-toggle { order: 2; display: grid; }
        .nav-links { display: none; }
      }
      .mobile-menu { display: none; }
      @media (max-width: 767px) {
        .mobile-menu {
          position: fixed;
          inset: 0;
          z-index: 1200;
          display: block;
          pointer-events: none;
        }
        .mobile-menu-backdrop {
          position: absolute;
          inset: 0;
          background: rgba(6, 20, 18, 0.55);
          opacity: 0;
          transition: opacity .3s ease;
        }
        .mobile-menu-panel {
          position: absolute;
          top: 0;
          left: 0;
          display: flex;
          width: min(20rem, 82vw);
          height: 100%;
          flex-direction: column;
          gap: .35rem;
          padding: 5.25rem 1.25rem 2rem;
          overflow-y: auto;
          border-right: 1px solid rgba(255, 255, 255, 0.16);
          background: rgba(18, 52, 45, 0.98);
          box-shadow: 0 18px 40px rgba(0, 0, 0, 0.32);
          transform: translateX(-100%);
          transition: transform .3s ease;
        }
        .mobile-menu.is-open { pointer-events: auto; }
        .mobile-menu.is-open .mobile-menu-backdrop { opacity: 1; }
        .mobile-menu.is-open .mobile-menu-panel { transform: translateX(0); }
        .mobile-menu-link {
          display: block;
          padding: .85rem .95rem;
          border-radius: .7rem;
          color: var(--primary-foreground);
          font-size: .95rem;
          font-weight: 600;
          text-decoration: none;
        }
        .mobile-menu-link:hover, .mobile-menu-link:focus-visible {
          background: rgba(255, 255, 255, 0.12);
          text-decoration: none;
        }
        .mobile-menu-actions {
          display: grid;
          gap: .6rem;
          margin-top: auto;
          padding-top: 1.25rem;
        }
        .mobile-menu-actions .button { width: 100%; }
        .mobile-menu-actions .button-ghost { color: #fff; }
      }
      @media (max-width: 767px) and (prefers-reduced-motion: reduce) {
        .mobile-menu-backdrop, .mobile-menu-panel { transition: none; }
      }
    </style>
  </head>
  <body>
    <header class="site-header">
      <nav class="container nav" aria-label="Navigation principale">
        <a class="brand display" href="#home">Akademia</a>
        <div class="nav-links" id="nav-links" aria-label="Sections de la page">
          <a class="nav-link" href="#features">Fonctionnalités</a>
          <a class="nav-link" href="#verification">Vérification</a>
          <a class="nav-link" href="#plans">Formules</a>
          <a class="nav-link" href="#contact">Contact</a>
        </div>
        <div class="nav-actions">
          <a class="button button-ghost" href="connexion2.php">Connexion</a>
          <a class="button button-accent" href="inscription2.php">Essai gratuit</a>
        </div>
        <button class="nav-menu-toggle" id="nav-menu-toggle" type="button" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="mobile-menu">
          <svg class="menu-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
          <svg class="close-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
        </button>
      </nav>
    </header>

    <div class="mobile-menu" id="mobile-menu" aria-hidden="true">
      <div class="mobile-menu-backdrop" data-close-menu></div>
      <aside class="mobile-menu-panel" aria-label="Menu mobile">
        <a class="mobile-menu-link" href="#features">Fonctionnalités</a>
        <a class="mobile-menu-link" href="#verification">Vérification</a>
        <a class="mobile-menu-link" href="#plans">Formules</a>
        <a class="mobile-menu-link" href="#contact">Contact</a>
        <div class="mobile-menu-actions">
          <a class="button button-ghost" href="connexion2.php">Connexion</a>
          <a class="button button-accent" href="inscription2.php">Essai gratuit</a>
        </div>
      </aside>
    </div>

    <main>
      <section class="hero" id="home">
        <div class="container hero-layout">
          <div class="hero-content reveal">
            <span class="eyebrow">
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/></svg>
              Documents authentifiés par QR Code
            </span>
            <h1 class="display">Votre centre de formation, géré d'un seul endroit.</h1>
            <p class="hero-copy">Inscriptions, paiements, pédagogie, stages et diplômes infalsifiables. Pensé pour les centres et instituts d'Afrique francophone.</p>
            <div class="hero-actions">
              <a class="button button-lg button-accent" href="inscription2.php">Inscrire mon centre</a>
              <a class="button button-lg button-outline" href="centre/centre-dashboard.php">Voir la démo</a>
            </div>
          </div>
          <figure class="hero-visual reveal reveal-scale">
            <img src="assets/multi-device.svg" width="840" height="520" alt="Interface Akademia affichée sur un ordinateur portable, une tablette et un smartphone." fetchpriority="high">
            <figcaption class="hero-visual-caption">Disponible sur ordinateur, tablette et mobile</figcaption>
          </figure>
        </div>
      </section>

      <section class="section reveal" id="features">
        <div class="container">
          <h2 class="display">Tout le parcours de l'apprenant</h2>
          <div class="feature-grid">
            <article class="feature-card reveal">
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
              <h3>Dossiers apprenants</h3><p>Inscriptions, matricules automatiques et historique complet, sans compte apprenant.</p>
            </article>
            <article class="feature-card reveal">
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
              <h3>Paiements en FCFA</h3><p>Espèces, Mobile Money, virements, reçus et suivi des impayés.</p>
            </article>
            <article class="feature-card reveal">
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="7" width="18" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
              <h3>Stages &amp; résultats</h3><p>Présences, notes, moyennes et suivi des stages en entreprise.</p>
            </article>
            <article class="feature-card reveal">
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/></svg>
              <h3>Documents officiels</h3><p>Attestations, diplômes et certificats générés en PDF.</p>
            </article>
            <article class="feature-card reveal">
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM20 14v2M14 20h2M20 20v1"/></svg>
              <h3>Vérification QR Code</h3><p>Tout recruteur vérifie l'authenticité d'un document en un scan.</p>
            </article>
            <article class="feature-card reveal">
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3a9 9 0 1 0 9 9c0-1-.5-1.5-1.5-1.5h-1.7a2 2 0 0 1-2-2c0-.5.2-1 .5-1.4A2 2 0 0 0 14.8 4h-.6A2.2 2.2 0 0 0 12 3Z"/><circle cx="7.5" cy="10" r=".8"/><circle cx="10" cy="6.5" r=".8"/><circle cx="16" cy="7.5" r=".8"/></svg>
              <h3>À vos couleurs</h3><p>Logo, signature, cachet et couleurs appliqués partout.</p>
            </article>
          </div>
        </div>
      </section>

      <section class="section why-section reveal" id="why-akademia" aria-labelledby="why-title">
        <div class="container">
          <div class="why-heading">
            <div>
              <span class="section-kicker">Pourquoi Akademia</span>
              <h2 class="display" id="why-title">Conçu pour le terrain, <span>pas pour la théorie.</span></h2>
            </div>
            <p class="why-intro">Un outil pensé pour simplifier la gestion quotidienne des centres, sans disperser vos informations entre plusieurs supports.</p>
          </div>
          <div class="why-grid">
            <article class="why-card reveal">
              <span class="why-number">01</span>
              <h3>Le quotidien, au même endroit</h3>
              <p>Inscriptions, paiements, suivi pédagogique et documents réunis dans un seul espace.</p>
            </article>
            <article class="why-card reveal">
              <span class="why-number">02</span>
              <h3>Des opérations plus simples</h3>
              <p>Retrouvez les dossiers et les informations utiles sans multiplier les fichiers et les registres.</p>
            </article>
            <article class="why-card reveal">
              <span class="why-number">03</span>
              <h3>Un suivi financier clair</h3>
              <p>Consultez les paiements et éditez des reçus pour garder une trace des règlements.</p>
            </article>
            <article class="why-card reveal">
              <span class="why-number">04</span>
              <h3>Des documents vérifiables</h3>
              <p>Le QR Code permet de vérifier publiquement l’authenticité d’un document délivré.</p>
            </article>
            <article class="why-card reveal">
              <span class="why-number">05</span>
              <h3>À l’image de votre centre</h3>
              <p>Personnalisez vos documents avec votre identité visuelle, votre signature et votre cachet.</p>
            </article>
            <article class="why-card why-card-dark">
              <span class="why-number">06</span>
              <h3>Une offre qui suit votre croissance</h3>
              <p>Choisissez une formule selon le nombre d’apprenants et les besoins de votre centre.</p>
            </article>
          </div>
        </div>
      </section>

      <section class="section lp-section-tint reveal" id="verification">
        <div class="container lp-verification-grid">
          <div>
            <span class="lp-eyebrow">Vérification par QR Code</span>
            <h2 class="display lp-section-title-left">Un document officiel ne se falsifie pas.</h2>
            <p class="lp-section-lead-left">Chaque document délivré reçoit un numéro et un identifiant unique. Le QR Code renvoie vers une page publique qui interroge la base et affiche le statut réel du document.</p>
            <ol class="lp-steps">
              <li class="reveal"><span class="lp-step-num">1</span><span>Le centre génère le document après validation.</span></li>
              <li class="reveal"><span class="lp-step-num">2</span><span>L’apprenant récupère son document avec son QR Code.</span></li>
              <li class="reveal"><span class="lp-step-num">3</span><span>Un employeur ou une administration scanne le QR Code.</span></li>
              <li class="reveal"><span class="lp-step-num">4</span><span>La page publique confirme le statut du document.</span></li>
            </ol>
            <p class="lp-note">Vérification gratuite, sans connexion et sans compte apprenant.</p>
          </div>
          <div class="lp-verify">
            <div class="lp-verify-heading">
              <span class="lp-verify-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h3v3h-3zM20 14v2M14 20h2M20 20v1"/></svg>
              </span>
              <div>
                <h3 class="lp-verify-title">Vérifier un document</h3>
                <p class="lp-verify-sub">Scannez son QR Code ou saisissez son numéro.</p>
              </div>
            </div>
            <form class="lp-verify-form" id="verification-form">
              <label class="lp-verify-label" for="document-number">Numéro du document</label>
              <div class="lp-verify-input-row">
                <input class="lp-verify-input" id="document-number" name="numero" type="text"
                       placeholder="Ex. SOCLE-2026-000148" autocomplete="off" required maxlength="120">
                <button class="button button-accent lp-verify-submit" type="submit">Vérifier</button>
              </div>
            </form>
            <div class="lp-verify-divider">ou</div>
            <button class="button lp-scan-button" id="start-qr-scan" type="button">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7V4a1 1 0 0 1 1-1h3M17 3h3a1 1 0 0 1 1 1v3M21 17v3a1 1 0 0 1-1 1h-3M7 21H4a1 1 0 0 1-1-1v-3M7 7h3v3H7zM14 7h3v3h-3zM7 14h3v3H7zM14 14h3v3h-3z"/></svg>
              Scanner avec la caméra
            </button>
            <div class="lp-scanner" id="qr-scanner" hidden>
              <video id="qr-video" playsinline muted aria-label="Aperçu de la caméra pour scanner le QR Code"></video>
              <div class="lp-scanner-actions">
                <button class="button lp-scanner-stop" id="stop-qr-scan" type="button">Arrêter le scan</button>
              </div>
            </div>
            <p class="lp-verify-status" id="verification-status" role="status" aria-live="polite"></p>
            <p class="lp-verify-footnote">La caméra nécessite votre autorisation et une connexion sécurisée (HTTPS). Vous pouvez aussi entrer le numéro imprimé sur le document.</p>
            <div class="lp-verify-meta">
              <div><span>Vérification</span><strong>Gratuite et publique</strong></div>
              <div><span>Compte apprenant</span><strong>Non requis</strong></div>
            </div>
          </div>
        </div>
      </section>

      <section class="section reveal" id="plans">
        <div class="container">
          <h2 class="display plans-heading">Des formules simples</h2>
          <div class="plans-grid">
            <article class="plan-card reveal">
              <h3>Essentiel</h3>
              <p class="plan-caption">Jusqu'à 100 apprenants</p>
              <div class="plan-price">15 000 <span>FCFA / mois</span></div>
              <ul>
                <li><svg class="check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>Gestion des apprenants</li>
                <li><svg class="check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>Paiements et reçus</li>
                <li><svg class="check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>Documents avec QR Code</li>
              </ul>
              <a class="button plan-button" href="inscription2.php">Choisir Essentiel</a>
            </article>
            <article class="plan-card plan-highlight" aria-label="Formule Pro recommandée">
              <h3>Pro</h3>
              <p class="plan-caption">Jusqu'à 500 apprenants</p>
              <div class="plan-price">35 000 <span>FCFA / mois</span></div>
              <ul>
                <li><svg class="check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>Tout le plan Essentiel</li>
                <li><svg class="check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>Notes, présences et stages</li>
                <li><svg class="check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>Modèles personnalisés</li>
              </ul>
              <a class="button plan-button" href="inscription2.php">Choisir Pro</a>
            </article>
            <article class="plan-card reveal">
              <h3>Premium</h3>
              <p class="plan-caption">Apprenants illimités</p>
              <div class="plan-price">60 000 <span>FCFA / mois</span></div>
              <ul>
                <li><svg class="check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>Tout le plan Pro</li>
                <li><svg class="check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>Gestion multi-sites</li>
                <li><svg class="check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>Assistance prioritaire</li>
              </ul>
              <a class="button plan-button" href="inscription2.php">Choisir Premium</a>
            </article>
          </div>
        </div>
      </section>

      <section class="section faq-section reveal" id="faq" aria-labelledby="faq-title">
        <div class="container faq-layout">
          <div class="faq-visual">
            <img class="faq-illustration" src="assets/FAQs-amico.svg" alt="Illustration de questions fréquentes" loading="lazy" decoding="async">
          </div>
          <div class="faq-content">
            <div class="faq-intro">
              <span class="section-kicker">FAQ</span>
              <h2 class="display" id="faq-title">Questions fréquentes</h2>
              <p>Vous souhaitez en savoir plus avant de vous lancer ? Voici les réponses aux questions les plus courantes.</p>
            </div>
            <div class="faq-list">
              <details class="faq-item reveal">
                <summary>Comment démarrer avec Akademia&nbsp;?</summary>
                <p class="faq-answer">Créez l’espace de votre centre depuis le bouton d’inscription, puis configurez vos informations et vos activités.</p>
              </details>
              <details class="faq-item reveal">
                <summary>Un apprenant doit-il créer un compte&nbsp;?</summary>
                <p class="faq-answer">Non. La gestion se fait depuis l’espace du centre. La vérification publique des documents est accessible sans compte apprenant.</p>
              </details>
              <details class="faq-item reveal">
                <summary>Comment vérifier l’authenticité d’un document&nbsp;?</summary>
                <p class="faq-answer">Scannez son QR Code ou saisissez son numéro dans la section de vérification. La page de vérification indique ensuite son statut.</p>
              </details>
              <details class="faq-item reveal">
                <summary>Quelles formules sont proposées&nbsp;?</summary>
                <p class="faq-answer">Les formules Essentiel, Pro et Premium sont présentées ci-dessus. Elles se distinguent notamment par le nombre d’apprenants et les fonctionnalités incluses.</p>
              </details>
              <details class="faq-item reveal">
                <summary>Comment obtenir de l’aide ou poser une question&nbsp;?</summary>
                <p class="faq-answer">Écrivez-nous via le formulaire de contact ci-dessous ou contactez-nous par e-mail ou téléphone.</p>
              </details>
            </div>
          </div>
        </div>
      </section>

      <section class="section reveal" id="contact" aria-labelledby="contact-title">
        <div class="container">
          <div>
            <span class="section-kicker">Parlons de votre projet</span>
            <h2 class="display" id="contact-title">Une question&nbsp;? <span class="contact-title-accent">Contactez-nous.</span></h2>
            <p class="contact-intro">Notre équipe est disponible pour répondre à vos questions et vous accompagner dans la découverte d’Akademia.</p>
          </div>
          <div class="contact-grid">
            <div class="contact-details" aria-label="Coordonnées">
              <div class="contact-detail reveal">
                <span class="contact-detail-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M4 5h16v14H4z"/><path d="m4 7 8 6 8-6"/></svg>
                </span>
                <div class="contact-detail-copy">
                  <span>E-mail</span>
                  <a href="mailto:contact@akademia.local">contact@akademia.local</a>
                </div>
              </div>
              <div class="contact-detail reveal">
                <span class="contact-detail-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M7 3h3l2 5-2 1.5a15 15 0 0 0 4.5 4.5L16 12l5 2v3c0 1.1-.9 2-2 2C10.7 19 5 13.3 5 6c0-1.7.7-3 2-3Z"/></svg>
                </span>
                <div class="contact-detail-copy">
                  <span>Téléphone</span>
                  <a href="tel:+221770000000">+221 77 000 00 00</a>
                </div>
              </div>
              <div class="contact-lottie" id="contact-lottie" aria-hidden="true"></div>
              <p class="contact-lottie-status" id="contact-lottie-status" role="status" hidden>Animation indisponible pour le moment.</p>
            </div>
            <form class="contact-form" action="mailto:contact@akademia.local" method="post" enctype="text/plain">
              <h3>Envoyez-nous un message</h3>
              <div class="contact-fields">
                <div class="contact-field">
                  <label for="contact-name">Nom complet</label>
                  <input id="contact-name" name="Nom" type="text" placeholder="Votre nom" autocomplete="name" required>
                </div>
                <div class="contact-field">
                  <label for="contact-email">E-mail</label>
                  <input id="contact-email" name="E-mail" type="email" placeholder="vous@exemple.com" autocomplete="email" required>
                </div>
                <div class="contact-field contact-field-full">
                  <label for="contact-phone">Téléphone <span>(facultatif)</span></label>
                  <input id="contact-phone" name="Téléphone" type="tel" placeholder="+221 ..." autocomplete="tel">
                </div>
                <div class="contact-field contact-field-full">
                  <label for="contact-message">Votre message</label>
                  <textarea id="contact-message" name="Message" placeholder="Comment pouvons-nous vous aider ?" required></textarea>
                </div>
              </div>
              <button class="button button-accent contact-submit" type="submit">Envoyer le message</button>
              <p class="contact-form-note">L’envoi ouvre votre application de messagerie. Aucun message n’est envoyé directement par le site.</p>
            </form>
          </div>
        </div>
      </section>

      <section class="section reveal reveal-scale" aria-labelledby="cta-title">
        <div class="container">
          <div class="lp-cta">
            <h2 class="lp-cta-title" id="cta-title">Prêt à structurer votre centre&nbsp;?</h2>
            <p class="lp-cta-text">Créez votre espace Akademia en quelques minutes et pilotez votre centre de formation avec des données fiables.</p>
            <a href="inscription2.php" class="button button-lg button-accent lp-cta-button">
              Créer mon centre
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
            <p class="lp-cta-note">Essai gratuit de 30 jours — aucune carte bancaire requise.</p>
          </div>
        </div>
      </section>
    </main>

  <footer class="footer-socle reveal">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <span class="footer-wordmark">Akademia</span>
                <p class="footer-description">La plateforme de gestion des centres de formation : inscriptions, finances, pédagogie et documents officiels vérifiables par QR Code.</p>
            </div>
            <div>
                <h6>Plateforme</h6>
                <ul class="footer-links">
                    <li><a href="#features">Fonctionnalités</a></li>
                    <li><a href="#why-akademia">Pourquoi Akademia</a></li>
                    <li><a href="#verification">Vérification</a></li>
                    <li><a href="#plans">Formules</a></li>
                    <li><a href="#faq">FAQ</a></li>
                    <li><a href="#contact">Contact</a></li>
                    <li><a href="inscription2.php">Créer mon centre</a></li>
                </ul>
            </div>
            <div>
                <h6>Compte</h6>
                <ul class="footer-links">
                    <li><a href="connexion2.php">Connexion</a></li>
                    <li><a href="inscription2.php">Inscription</a></li>
                </ul>
            </div>
            <div>
                <h6>Contact</h6>
                <div class="footer-contact">
                    <p>contact@akademia.local</p>
                    <p>+221 77 000 00 00</p>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; 2026 Akademia. Tous droits réservés.</span>
            <span>Aucun compte apprenant — vérification publique gratuite.</span>
        </div>
    </div>
</footer>
<div class="chatbot-widget">
  <section class="chatbot-panel" id="chatbot-panel" role="dialog" aria-labelledby="chatbot-title" aria-modal="false" hidden>
    <header class="chatbot-header">
      <div class="chatbot-heading">
        <span class="chatbot-avatar" aria-hidden="true">A</span>
        <div>
          <h2 class="chatbot-title" id="chatbot-title">Assistant Akademia</h2>
          <p class="chatbot-subtitle">Questions &amp; réponses</p>
        </div>
      </div>
      <button class="chatbot-close" id="chatbot-close" type="button" aria-label="Fermer le chatbot">×</button>
    </header>
    <div class="chatbot-log" id="chatbot-log" role="log" aria-live="polite" aria-relevant="additions">
      <p class="chatbot-message">Bonjour ! Je peux répondre aux questions courantes. Choisissez un sujet ci-dessous.</p>
    </div>
    <details class="chatbot-prompts" id="chatbot-prompts" open>
      <summary class="chatbot-prompts-label">Questions fréquentes</summary>
      <button class="chatbot-prompt" type="button" data-chat-question="start">Comment créer mon espace&nbsp;?</button>
      <button class="chatbot-prompt" type="button" data-chat-question="account">Un apprenant doit-il avoir un compte&nbsp;?</button>
      <button class="chatbot-prompt" type="button" data-chat-question="verification">Comment vérifier un document&nbsp;?</button>
      <button class="chatbot-prompt" type="button" data-chat-question="pricing">Quels sont les tarifs&nbsp;?</button>
      <button class="chatbot-prompt" type="button" data-chat-question="contact">Comment contacter l’équipe&nbsp;?</button>
    </details>
    <form class="chatbot-compose" id="chatbot-compose">
      <label for="chatbot-question">Une autre question ou une recommandation&nbsp;?</label>
      <textarea id="chatbot-question" name="question" rows="2" maxlength="500" placeholder="Écrivez votre message…" required></textarea>
      <button type="submit">Envoyer</button>
    </form>
  </section>
  <button class="chatbot-toggle" id="chatbot-toggle" type="button" aria-label="Ouvrir le chatbot" aria-expanded="false" aria-controls="chatbot-panel">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H6l-3 2v-6a7.5 7.5 0 1 1 17-3.5Z"/><path d="M8 11h8M8 14h5"/></svg>
  </button>
</div>
<script>
  (() => {
    const menuButton = document.getElementById("nav-menu-toggle");
    const menu = document.getElementById("mobile-menu");
    const header = document.querySelector(".site-header");

    const setMenuOpen = (isOpen, restoreFocus = false) => {
      menu.classList.toggle("is-open", isOpen);
      menu.setAttribute("aria-hidden", String(!isOpen));
      menuButton.setAttribute("aria-expanded", String(isOpen));
      menuButton.setAttribute("aria-label", isOpen ? "Fermer le menu" : "Ouvrir le menu");
      if (restoreFocus) menuButton.focus();
    };

    const syncHeader = () => {
      if (!header) return;
      header.classList.toggle("scrolled", window.scrollY > 24);
    };

    menuButton.addEventListener("click", () => {
      setMenuOpen(menuButton.getAttribute("aria-expanded") !== "true");
    });
    menu.addEventListener("click", (event) => {
      if (event.target.closest("a") || event.target.closest("[data-close-menu]")) setMenuOpen(false);
    });
    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && menuButton.getAttribute("aria-expanded") === "true") {
        setMenuOpen(false, true);
      }
    });
    window.addEventListener("resize", () => {
      if (window.innerWidth > 767) setMenuOpen(false);
    });
    window.addEventListener("scroll", syncHeader, { passive: true });
    syncHeader();
  })();
</script>
<script>
  (() => {
    const items = Array.from(document.querySelectorAll(".reveal"));
    if (!items.length) return;
    document.documentElement.classList.add("reveal-ready");

    const groups = [".feature-grid", ".why-grid", ".plans-grid", ".faq-list", ".contact-details", ".lp-steps", ".lp-verify-meta"];
    groups.forEach((selector) => {
      document.querySelectorAll(selector).forEach((group) => {
        Array.from(group.querySelectorAll(":scope > .reveal")).forEach((el, i) => {
          el.style.setProperty("--reveal-delay", Math.min(i * 90, 360) + "ms");
        });
      });
    });

    const show = (el) => el.classList.add("is-visible");
    if (!("IntersectionObserver" in window)) {
      items.forEach(show);
      return;
    }

    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        show(entry.target);
        observer.unobserve(entry.target);
      });
    }, { threshold: 0.14, rootMargin: "0px 0px -6% 0px" });

    items.forEach((el) => observer.observe(el));
  })();
</script>
<script src="assets/contact-animation-data.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lottie-web@5.12.2/build/player/lottie.min.js"></script>
<script>
  (() => {
    const container = document.getElementById("contact-lottie");
    const status = document.getElementById("contact-lottie-status");
    const showUnavailable = () => {
      container.hidden = true;
      status.hidden = false;
    };

    if (!window.lottie || !window.contactAnimationData) {
      console.error("Le moteur ou les données de l’animation Lottie sont indisponibles.");
      showUnavailable();
      return;
    }

    const animation = window.lottie.loadAnimation({
      container,
      renderer: "svg",
      loop: true,
      autoplay: true,
      animationData: window.contactAnimationData
    });
    animation.addEventListener("data_failed", () => {
      console.error("L’animation Lottie de la section Contact n’a pas pu être chargée.");
      showUnavailable();
    });
  })();
</script>
<script>
  (() => {
    const form = document.getElementById("verification-form");
    const numberInput = document.getElementById("document-number");
    const status = document.getElementById("verification-status");
    const startButton = document.getElementById("start-qr-scan");
    const stopButton = document.getElementById("stop-qr-scan");
    const scanner = document.getElementById("qr-scanner");
    const video = document.getElementById("qr-video");
    let mediaStream = null;
    let scanFrame = null;
    let scanning = false;

    const setStatus = (message, state = "") => {
      status.textContent = message;
      status.dataset.state = state;
    };

    const stopScanner = () => {
      scanning = false;
      if (scanFrame !== null) {
        cancelAnimationFrame(scanFrame);
        scanFrame = null;
      }
      if (mediaStream) {
        mediaStream.getTracks().forEach((track) => track.stop());
        mediaStream = null;
      }
      video.srcObject = null;
      scanner.hidden = true;
      startButton.disabled = false;
    };

    const getDocumentNumber = (value) => {
      const scannedValue = value.trim();
      if (!scannedValue) return "";
      try {
        const url = new URL(scannedValue);
        const queryNumber = url.searchParams.get("numero") || url.searchParams.get("id");
        if (queryNumber) return queryNumber.trim();
        const segments = url.pathname.split("/").filter(Boolean);
        return decodeURIComponent(segments[segments.length - 1] || "").trim();
      } catch {
        return scannedValue;
      }
    };

    const verifyDocument = (value) => {
      const documentNumber = getDocumentNumber(value);
      if (!documentNumber) {
        numberInput.setCustomValidity("Saisissez un numéro de document valide.");
        numberInput.reportValidity();
        numberInput.setCustomValidity("");
        return;
      }
      if (documentNumber.length > 120) {
        setStatus("Le numéro scanné est trop long. Saisissez-le manuellement.", "error");
        return;
      }
      stopScanner();
      setStatus("Redirection vers la vérification du document…", "success");
      window.location.assign(`/verification/${encodeURIComponent(documentNumber)}`);
    };

    form.addEventListener("submit", (event) => {
      event.preventDefault();
      verifyDocument(numberInput.value);
    });

    stopButton.addEventListener("click", () => {
      stopScanner();
      setStatus("Scan arrêté.");
    });

    startButton.addEventListener("click", async () => {
      if (!("BarcodeDetector" in window)) {
        setStatus("Le scan QR n’est pas pris en charge par ce navigateur. Saisissez le numéro du document.", "error");
        return;
      }
      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        setStatus("L’accès à la caméra n’est pas disponible. Saisissez le numéro du document.", "error");
        return;
      }

      startButton.disabled = true;
      setStatus("Autorisez l’accès à la caméra, puis placez le QR Code dans le cadre.");
      try {
        const detector = new BarcodeDetector({ formats: ["qr_code"] });
        mediaStream = await navigator.mediaDevices.getUserMedia({
          audio: false,
          video: { facingMode: { ideal: "environment" } }
        });
        video.srcObject = mediaStream;
        scanner.hidden = false;
        await video.play();
        scanning = true;

        const scan = async () => {
          if (!scanning) return;
          try {
            const codes = await detector.detect(video);
            if (codes.length && codes[0].rawValue) {
              verifyDocument(codes[0].rawValue);
              return;
            }
          } catch {
            stopScanner();
            setStatus("Impossible de lire ce QR Code. Réessayez ou saisissez le numéro manuellement.", "error");
            return;
          }
          if (scanning) scanFrame = requestAnimationFrame(scan);
        };
        scanFrame = requestAnimationFrame(scan);
      } catch (error) {
        stopScanner();
        if (error.name === "NotAllowedError") {
          setStatus("L’accès à la caméra a été refusé. Autorisez-le dans votre navigateur ou saisissez le numéro.", "error");
        } else {
          setStatus("Impossible d’ouvrir la caméra. Vérifiez ses autorisations ou saisissez le numéro.", "error");
        }
      }
    });
  })();
</script>
<script>
  (() => {
    const panel = document.getElementById("chatbot-panel");
    const toggle = document.getElementById("chatbot-toggle");
    const closeButton = document.getElementById("chatbot-close");
    const log = document.getElementById("chatbot-log");
    const prompts = document.getElementById("chatbot-prompts");
    const composeForm = document.getElementById("chatbot-compose");
    const questionInput = document.getElementById("chatbot-question");
    const answers = {
      start: {
        question: "Comment créer mon espace ?",
        answer: "L’inscription se déroule en quatre étapes : informations du centre, identité visuelle, compte directeur, puis récapitulatif.",
        href: "../maquette/inscription2.html",
        linkLabel: "Créer mon centre"
      },
      account: {
        question: "Un apprenant doit-il avoir un compte ?",
        answer: "Non. L’espace est géré par le centre et la vérification publique des documents est accessible sans compte apprenant."
      },
      verification: {
        question: "Comment vérifier un document ?",
        answer: "Vous pouvez scanner le QR Code du document ou saisir son numéro dans la section de vérification.",
        href: "#verification",
        linkLabel: "Accéder à la vérification"
      },
      pricing: {
        question: "Quels sont les tarifs ?",
        answer: "Les formules sont proposées à partir de 15 000 FCFA par mois. La page présente les offres Essentiel, Pro et Premium.",
        href: "#plans",
        linkLabel: "Voir les formules"
      },
      contact: {
        question: "Comment contacter l’équipe ?",
        answer: "Retrouvez les coordonnées et le formulaire dans la section contact.",
        href: "#contact",
        linkLabel: "Contacter l’équipe"
      }
    };
    const getAnswer = (message) => {
      const question = message.toLocaleLowerCase("fr")
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "");
      const matches = [
        { pattern: /\b(apprenant|eleve|compte)\b/, answer: answers.account },
        { pattern: /\b(inscri\w*|creer|creation|centre|espace|demarr\w*)\b/, answer: answers.start },
        { pattern: /\b(qr|verif\w*|document|diplome|attestation|certificat)\b/, answer: answers.verification },
        { pattern: /\b(tarif\w*|prix|formule\w*|cout|fcfa|abonnement)\b/, answer: answers.pricing },
        {
          pattern: /\b(stage\w*|pedagog\w*|note\w*|presence\w*|resultat\w*)\b/,
          answer: {
            answer: "Akademia permet le suivi pédagogique des apprenants : présences, notes, résultats et stages en entreprise.",
            href: "#features",
            linkLabel: "Voir les fonctionnalités"
          }
        },
        {
          pattern: /\b(paiement\w*|finance\w*|impaye\w*|recu\w*|mobile money)\b/,
          answer: {
            answer: "La plateforme suit les paiements en espèces, Mobile Money et virements, édite des reçus et aide à suivre les impayés.",
            href: "#features",
            linkLabel: "Voir les fonctionnalités"
          }
        },
        { pattern: /\b(contact\w*|telephone|email|equipe|aide|joindre)\b/, answer: answers.contact }
      ];
      return matches.find((item) => item.pattern.test(question))?.answer;
    };

    const setOpen = (isOpen) => {
      panel.hidden = !isOpen;
      toggle.setAttribute("aria-expanded", String(isOpen));
      toggle.setAttribute("aria-label", isOpen ? "Fermer le chatbot" : "Ouvrir le chatbot");
      if (isOpen) {
        const firstPrompt = prompts.querySelector("button");
        (prompts.open && firstPrompt ? firstPrompt : questionInput).focus();
      } else {
        toggle.focus();
      }
    };

    const appendMessage = (message, className, linkHref, linkLabel) => {
      const bubble = document.createElement("div");
      bubble.className = "chatbot-message " + className;
      const text = document.createElement("p");
      text.textContent = message;
      bubble.appendChild(text);
      if (linkHref && linkLabel) {
        const link = document.createElement("a");
        link.href = linkHref;
        link.textContent = linkLabel;
        bubble.appendChild(link);
      }
      log.appendChild(bubble);
      log.scrollTop = log.scrollHeight;
    };

    toggle.addEventListener("click", () => setOpen(panel.hidden));
    closeButton.addEventListener("click", () => setOpen(false));
    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && !panel.hidden) setOpen(false);
    });

    prompts.addEventListener("click", (event) => {
      const button = event.target.closest("button[data-chat-question]");
      if (!button) return;
      const answer = answers[button.dataset.chatQuestion];
      if (!answer) return;
      appendMessage(answer.question, "chatbot-user");
      appendMessage(answer.answer, "chatbot-assistant", answer.href, answer.linkLabel);
    });

    questionInput.addEventListener("input", () => {
      if (questionInput.value.trim()) prompts.open = false;
    });

    composeForm.addEventListener("submit", (event) => {
      event.preventDefault();
      const message = questionInput.value.trim();
      if (!message) {
        questionInput.setCustomValidity("Saisissez votre question ou recommandation.");
        questionInput.reportValidity();
        questionInput.setCustomValidity("");
        return;
      }

      appendMessage(message, "chatbot-user");
      const answer = getAnswer(message);
      if (answer) {
        appendMessage(answer.answer, "chatbot-assistant", answer.href, answer.linkLabel);
      } else if (/\b(suggestion\w*|recommand\w*|amelior\w*|avis|idee\w*)\b/.test(
        message.toLocaleLowerCase("fr").normalize("NFD").replace(/[\u0300-\u036f]/g, "")
      )) {
        appendMessage(
          "Merci pour votre recommandation ! Vous pouvez continuer à en parler ici. Pour l’instant, je ne peux pas l’enregistrer ni la transmettre automatiquement ; dites-m’en plus sur l’amélioration souhaitée.",
          "chatbot-assistant"
        );
      } else {
        appendMessage(
          "Je n’ai pas encore de réponse précise à cette question. Vous pouvez la reformuler ou me dire si elle concerne l’inscription, les apprenants, les documents et QR Codes, les tarifs ou le contact. La discussion continue ici.",
          "chatbot-assistant"
        );
      }
      questionInput.value = "";
      questionInput.focus();
    });
  })();
</script>
  </body>
</html>
