<?php
declare(strict_types=1);

/**
 * Configuration de la navigation latérale.
 * Chaque entrée : clé => [libellé, chemin relatif au site].
 */
function navConfig(): array
{
    return [
        'Pilotage' => [
            'dashboard' => ['Tableau de bord', 'centre/centre-dashboard.php'],
        ],
        'Pédagogie' => [
            'filieres'  => ['Filières', 'pedagogie/filieres.php'],
            'formations' => ['Formations', 'pedagogie/formations.php'],
            'sessions'  => ['Sessions', 'pedagogie/sessions.php'],
            'presences' => ['Présences', 'pedagogie/presences.php'],
            'notes'     => ['Notes', 'pedagogie/notes.php'],
            'stages'    => ['Stages', 'pedagogie/stages.php'],
        ],
        'Personnes' => [
            'apprenants'  => ['Apprenants', 'personnes/apprenants.php'],
            'formateurs'  => ['Formateurs', 'personnes/formateurs.php'],
            'inscriptions' => ['Inscriptions', 'personnes/inscriptions.php'],
            'entreprises' => ['Entreprises', 'personnes/entreprises.php'],
        ],
        'Finances' => [
            'paiements' => ['Paiements', 'finances/paiements.php'],
            'rapports'  => ['Rapports', 'finances/rapports.php'],
            'impayes'   => ['Impayés', 'finances/impayes.php'],
        ],
        'Documents' => [
            'documents'          => ['Documents', 'documents/documents.php'],
            'modeles-documents'  => ['Modèles', 'documents/modeles-documents.php'],
        ],
        'Administration' => [
            'utilisateurs' => ['Utilisateurs', 'administration/utilisateurs.php'],
            'abonnement'   => ['Abonnement', 'finances/abonnement.php'],
            'parametres'   => ['Paramètres', 'administration/parametres.php'],
        ],
    ];
}

/**
 * Affiche la navigation latérale ; la clé $active reçoit la classe "active".
 */
function navIcon(string $key): string
{
    $icons = [
        'dashboard' => '<svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>',
        'filieres' => '<svg viewBox="0 0 24 24"><path d="M4 6.5A2.5 2.5 0 0 1 6.5 4H20v14H6.5A2.5 2.5 0 0 0 4 20.5z"/><path d="M4 6.5v14A2.5 2.5 0 0 1 6.5 18H20"/></svg>',
        'formations' => '<svg viewBox="0 0 24 24"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v4c0 0 2.5 2 6 2s6-2 6-2v-4"/></svg>',
        'sessions' => '<svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>',
        'presences' => '<svg viewBox="0 0 24 24"><path d="M9 11l2 2 4-5"/><path d="M20 12a8 8 0 1 1-16 0 8 8 0 0 1 16 0Z"/></svg>',
        'notes' => '<svg viewBox="0 0 24 24"><path d="M14 2H7a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7z"/><path d="M14 2v5h5M9 13h6M9 17h4"/></svg>',
        'stages' => '<svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="13" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2M2 12h20"/></svg>',
        'apprenants' => '<svg viewBox="0 0 24 24"><path d="M16 21v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1"/><circle cx="9" cy="7" r="3.5"/><path d="M22 21v-1a4 4 0 0 0-3-3.87M16 3.13a3.5 3.5 0 0 1 0 6.75"/></svg>',
        'formateurs' => '<svg viewBox="0 0 24 24"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="8" r="4"/></svg>',
        'inscriptions' => '<svg viewBox="0 0 24 24"><path d="M14 2H7a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7z"/><path d="M14 2v5h5M10 15l5.5-5.5a1 1 0 0 1 1.4 1.4L11.5 16.5 9 17l1-2Z"/></svg>',
        'entreprises' => '<svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-3"/><path d="M9 9h.01M9 12h.01M9 15h.01M9 18h.01"/></svg>',
        'paiements' => '<svg viewBox="0 0 24 24"><path d="M21 12V7.5A1.5 1.5 0 0 0 19.5 6h-15A1.5 1.5 0 0 0 3 7.5v9A1.5 1.5 0 0 0 4.5 18h15a1.5 1.5 0 0 0 1.5-1.5V15"/><path d="M16 12h6v3h-6a1.5 1.5 0 0 1 0-3Z"/></svg>',
        'rapports' => '<svg viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="m7 16 4-6 4 3 5-8"/></svg>',
        'impayes' => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>',
        'documents' => '<svg viewBox="0 0 24 24"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/></svg>',
        'modeles-documents' => '<svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>',
        'utilisateurs' => '<svg viewBox="0 0 24 24"><path d="M12 3 20 6v5c0 5.5-3.5 8.5-8 10-4.5-1.5-8-4.5-8-10V6l8-3Z"/><path d="m9 12 2 2 4-5"/></svg>',
        'abonnement' => '<svg viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2.5"/><path d="M2 10h20"/></svg>',
        'parametres' => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19 12a7 7 0 0 0-.1-1l2.1-1.6-1.5-2.6-2.4 1a7 7 0 0 0-1.7-1l-.4-2.6h-3l-.4 2.6a7 7 0 0 0-1.7 1l-2.4-1-1.5 2.6L5.1 11a7 7 0 0 0 0 2l-2.1 1.6 1.5 2.6 2.4-1c.5.4 1.1.8 1.7 1l.4 2.6h3l.4-2.6c.6-.2 1.2-.6 1.7-1l2.4 1 1.5-2.6L18.9 13a7 7 0 0 0 .1-1Z"/></svg>',
        'catalogue' => '<svg viewBox="0 0 24 24"><circle cx="6" cy="6" r="1.5"/><circle cx="12" cy="6" r="1.5"/><circle cx="18" cy="6" r="1.5"/><circle cx="6" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="18" cy="12" r="1.5"/><circle cx="6" cy="18" r="1.5"/><circle cx="12" cy="18" r="1.5"/><circle cx="18" cy="18" r="1.5"/></svg>',
        'accueil' => '<svg viewBox="0 0 24 24"><path d="m3 10 9-7 9 7"/><path d="M5 10v10h14V10"/></svg>',
    ];
    return $icons[$key] ?? $icons['catalogue'];
}

function renderNav(string $active = ''): void
{
    foreach (navConfig() as $group => $items) {
        echo '<div class="nav-group">';
        echo '<span class="nav-label">' . e($group) . '</span>';
        foreach ($items as $key => [$label, $path]) {
            $class = 'nav-link' . ($key === $active ? ' active' : '');
            echo '<a class="' . $class . '" href="' . e(url($path)) . '"><span class="nav-icon">' . navIcon($key) . '</span>' . e($label) . '</a>';
        }
        echo '</div>';
    }
}
