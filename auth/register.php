<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

$errors = [];
$successMessage = '';

$nom = '';
$prenom = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim((string) ($_POST['nom'] ?? ''));
    $prenom = trim((string) ($_POST['prenom'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

    if ($nom === '') {
        $errors[] = 'Le nom est obligatoire.';
    }

    if ($prenom === '') {
        $errors[] = 'Le prénom est obligatoire.';
    }

    if ($email === '' || strpos($email, '@') === false) {
        $errors[] = 'Adresse e-mail invalide.';
    }

    if (strlen($password) < 6) {
        $errors[] = 'Le mot de passe doit contenir au moins 6 caractères.';
    }

    if ($password !== $passwordConfirm) {
        $errors[] = 'Les mots de passe ne correspondent pas.';
    }

    if (empty($errors)) {
        try {
            // Vérifiez le nom de la table et des colonnes dans database.sql (ex: utilisateurs, mot_de_passe, role)
            $checkStmt = $pdo->prepare('SELECT id FROM utilisateurs WHERE email = :email LIMIT 1');
            $checkStmt->execute([':email' => $email]);

            if ($checkStmt->fetch()) {
                $errors[] = 'Cette adresse e-mail est déjà utilisée.';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                $insertStmt = $pdo->prepare('
                    INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role)
                    VALUES (:nom, :prenom, :email, :mot_de_passe, :role)
                ');
                $insertStmt->execute([
                    ':nom' => $nom,
                    ':prenom' => $prenom,
                    ':email' => $email,
                    ':mot_de_passe' => $hashedPassword,
                    ':role' => 'etudiant',
                ]);

                $successMessage = 'Compte créé avec succès. Vous pouvez maintenant vous connecter.';
                $nom = '';
                $prenom = '';
                $email = '';
            }
        } catch (Throwable $e) {
            $errors[] = 'Une erreur est survenue lors de la création du compte. Vérifiez la structure de la table utilisateurs.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<main class="container">
    <h1>Inscription</h1>

    <?php if ($successMessage !== ''): ?>
        <p class="success"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></p>
        <p><a href="login.php">Aller à la page de connexion</a></p>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <ul class="errors">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="POST" action="register.php" class="auth-form">
        <label for="nom">Nom</label>
        <input
            type="text"
            id="nom"
            name="nom"
            value="<?= htmlspecialchars($nom, ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <label for="prenom">Prénom</label>
        <input
            type="text"
            id="prenom"
            name="prenom"
            value="<?= htmlspecialchars($prenom, ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <label for="email">Adresse e-mail</label>
        <input
            type="email"
            id="email"
            name="email"
            value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <label for="password">Mot de passe</label>
        <input
            type="password"
            id="password"
            name="password"
            required
        >
        <label for="password_confirm">Confirmer le mot de passe</label>
        <input
            type="password"
            id="password_confirm"
            name="password_confirm"
            required
        >

        <button type="submit">S'inscrire</button>
    </form>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>