<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config.php';

$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$isLoggedIn = !empty($_SESSION['user_id']);
$userRole = (string) ($_SESSION['role'] ?? '');
$userNom = (string) ($_SESSION['user_nom'] ?? '');
$userPrenom = (string) ($_SESSION['user_prenom'] ?? '');
$userFullName = trim($userPrenom . ' ' . $userNom);
$pageTitle = $pageTitle ?? 'BiblioUniv';

$logoPath = file_exists(__DIR__ . '/../assets/img/logo.svg')
    ? '/BiblioUniv/assets/img/logo.svg'
    : '/BiblioUniv/assets/img/logo.jpg';

$faviconPath = file_exists(__DIR__ . '/../assets/img/favicon.png')
    ? '/BiblioUniv/assets/img/favicon.jpg'
    : $logoPath;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars($faviconPath, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="/BiblioUniv/assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand-logo" href="/BiblioUniv/index.php" aria-label="BiblioUniv">
            <img
                src="<?= htmlspecialchars($logoPath, ENT_QUOTES, 'UTF-8') ?>"
                alt="BiblioUniv"
                class="brand-logo-img"
                onerror="this.style.display='none';"
            >
            <span class="brand-logo-text">BiblioUniv</span>
        </a>

        <nav class="main-nav" aria-label="Navigation principale">
            <a
                href="/BiblioUniv/index.php"
                class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>"
            >Accueil</a>

            <a
                href="/BiblioUniv/catalogue.php"
                class="nav-link <?= $currentPage === 'catalogue.php' ? 'active' : '' ?>"
            >Catalogue</a>

            <a
                href="/BiblioUniv/contact.php"
                class="nav-link <?= $currentPage === 'contact.php' ? 'active' : '' ?>"
            >Contact</a>

            <?php if (!$isLoggedIn): ?>
                <a
                    href="/BiblioUniv/connexion.php"
                    class="nav-link <?= $currentPage === 'connexion.php' ? 'active' : '' ?>"
                >Connexion</a>

                <a
                    href="/BiblioUniv/inscription.php"
                    class="nav-link nav-btn <?= $currentPage === 'inscription.php' ? 'active' : '' ?>"
                >Inscription</a>
            <?php elseif ($userRole === 'admin'): ?>
                <a
                    href="/BiblioUniv/admin/dashboard.php"
                    class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>"
                >Admin</a>

                <?php if ($userFullName !== ''): ?>
                    <span class="nav-user"><?= htmlspecialchars($userFullName, ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>

                <a href="/BiblioUniv/deconnexion.php" class="nav-link nav-logout">Déconnexion</a>
            <?php else: ?>
                <a
                    href="/BiblioUniv/etudiant/dashboard.php"
                    class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>"
                >Mon espace</a>

                <a
                    href="/BiblioUniv/etudiant/emprunts.php"
                    class="nav-link <?= $currentPage === 'emprunts.php' ? 'active' : '' ?>"
                >Emprunts</a>

                <a
                    href="/BiblioUniv/etudiant/profil.php"
                    class="nav-link <?= $currentPage === 'profil.php' ? 'active' : '' ?>"
                >Profil</a>

                <a href="/BiblioUniv/deconnexion.php" class="nav-link nav-logout">Déconnexion</a>
            <?php endif; ?>
        </nav>
    </div>
</header>