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
$matricule = '';
$groupe = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim((string) ($_POST['nom'] ?? ''));
    $prenom = trim((string) ($_POST['prenom'] ?? ''));
    $matricule = trim((string) ($_POST['matricule'] ?? ''));
    $groupe = trim((string) ($_POST['groupe'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

    if ($nom === '') {
        $errors[] = 'Le nom est obligatoire.';
    }

    if ($prenom === '') {
        $errors[] = 'Le prénom est obligatoire.';
    }

    if ($matricule === '') {
        $errors[] = 'Le matricule est obligatoire.';
    }

    if ($groupe === '') {
        $errors[] = 'Le groupe est obligatoire.';
    }

    if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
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
            $checkStmt = $pdo->prepare('
                SELECT id FROM utilisateurs
                WHERE email = :email OR matricule = :matricule
                LIMIT 1
            ');
            $checkStmt->execute([
                ':email' => $email,
                ':matricule' => $matricule,
            ]);

            if ($checkStmt->fetch()) {
                $errors[] = 'Cette adresse e-mail ou ce matricule est déjà utilisé.';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                $insertStmt = $pdo->prepare('
                    INSERT INTO utilisateurs (nom, prenom, matricule, groupe, email, mot_de_passe, role, actif)
                    VALUES (:nom, :prenom, :matricule, :groupe, :email, :mot_de_passe, :role, :actif)
                ');
                $insertStmt->execute([
                    ':nom' => $nom,
                    ':prenom' => $prenom,
                    ':matricule' => $matricule,
                    ':groupe' => $groupe,
                    ':email' => $email,
                    ':mot_de_passe' => $hashedPassword,
                    ':role' => 'etudiant',
                    ':actif' => 1,
                ]);

                $successMessage = 'Compte créé avec succès. Vous pouvez maintenant vous connecter.';
                $nom = '';
                $prenom = '';
                $matricule = '';
                $groupe = '';
                $email = '';
            }
        } catch (Throwable $e) {
            $errors[] = 'Une erreur est survenue lors de la création du compte.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<main class="container">
    <div class="auth-box">
        <h1>Inscription</h1>

        <?php if ($successMessage !== ''): ?>
            <p class="success alert alert-success"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></p>
            <p><a href="login.php">Aller à la page de connexion</a></p>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <ul class="errors alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="POST" action="register.php" class="auth-form">
            <div class="form-group">
                <label for="nom">Nom</label>
                <input
                    type="text"
                    id="nom"
                    name="nom"
                    value="<?= htmlspecialchars($nom, ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="prenom">Prénom</label>
                <input
                    type="text"
                    id="prenom"
                    name="prenom"
                    value="<?= htmlspecialchars($prenom, ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="matricule">Matricule</label>
                <input
                    type="text"
                    id="matricule"
                    name="matricule"
                    value="<?= htmlspecialchars($matricule, ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="groupe">Groupe</label>
                <input
                    type="text"
                    id="groupe"
                    name="groupe"
                    value="<?= htmlspecialchars($groupe, ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="email">Adresse e-mail</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Mot de passe</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password_confirm">Confirmer le mot de passe</label>
                <input
                    type="password"
                    id="password_confirm"
                    name="password_confirm"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary">S'inscrire</button>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/Footer.php'; ?>