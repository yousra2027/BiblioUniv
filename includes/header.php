<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$role = $_SESSION['role'] ?? null;
$nomComplet = htmlspecialchars(trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? '')), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioUniv</title>
    <link rel="stylesheet" href="/BiblioUniv/assets/css/style.css">
    <script>window.BIBLIO_BASE_URL = '/BiblioUniv';</script>
    <script src="/BiblioUniv/assets/js/app.js" defer></script>
</head>
<body>
<header class="site-header">
    <nav class="navbar">
        <a href="/BiblioUniv/index.php" class="brand">BiblioUniv</a>
        <ul class="nav-links">
            <li><a href="/BiblioUniv/index.php">Accueil</a></li>
            <li><a href="/BiblioUniv/catalogue.php">Catalogue</a></li>
            <li><a href="/BiblioUniv/contact.php">Contact</a></li>
            <?php if ($role === 'etudiant'): ?>
                <li><a href="/BiblioUniv/etudiant/dashboard.php">Mon espace</a></li>
                <li><a href="/BiblioUniv/auth/logout.php">Déconnexion (<?= $nomComplet ?>)</a></li>
            <?php elseif ($role === 'admin'): ?>
                <li><a href="/BiblioUniv/admin/dashboard.php">Administration</a></li>
                <li><a href="/BiblioUniv/auth/logout.php">Déconnexion (<?= $nomComplet ?>)</a></li>
            <?php else: ?>
                <li><a href="/BiblioUniv/auth/login.php">Connexion</a></li>
                <li><a href="/BiblioUniv/auth/register.php">Inscription</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</header>