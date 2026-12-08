<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

deconnecter_utilisateur();

header('Location: ' . url('connexion2.php'));
exit;
