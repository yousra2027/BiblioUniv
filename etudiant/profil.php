<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

$baseUrl = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '/BiblioUniv';

if (empty($_SESSION['user_id'])) {
    header('Location: ' . $baseUrl . '/auth/login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$successInfo = null;
$errorInfo = null;
$successPwd = null;
$errorPwd = null;

$user = null;
try {
    $stmt = $pdo->prepare(
        'SELECT id, nom, prenom, matricule, groupe, email, mot_de_passe, role
         FROM utilisateurs
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (Throwable $e) {
    $user = null;
}

if (!$user) {
    header('Location: ' . $baseUrl . '/auth/logout.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (isset($_POST['update_profile'])) {
        $nom = trim((string) ($_POST['nom'] ?? ''));
        $prenom = trim((string) ($_POST['prenom'] ?? ''));
        $groupe = trim((string) ($_POST['groupe'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));

        if ($nom === '' || $prenom === '' || $groupe === '' || $email === '') {
            $errorInfo = 'Veuillez remplir tous les champs du profil.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorInfo = 'Adresse e-mail invalide.';
        } else {
            try {
                
                $checkStmt = $pdo->prepare(
                    'SELECT id FROM utilisateurs WHERE email = :email AND id <> :id LIMIT 1'
                );
                $checkStmt->execute([
                    ':email' => $email,
                    ':id'    => $userId,
                ]);

                if ($checkStmt->fetch()) {
                    $errorInfo = 'Cette adresse e-mail est déjà utilisée par un autre compte.';
                } else {
                    $updStmt = $pdo->prepare(
                        'UPDATE utilisateurs
                         SET nom = :nom, prenom = :prenom, groupe = :groupe, email = :email
                         WHERE id = :id'
                    );
                    $updStmt->execute([
                        ':nom'    => $nom,
                        ':prenom' => $prenom,
                        ':groupe' => $groupe,
                        ':email'  => $email,
                        ':id'     => $userId,
                    ]);

                    $user['nom'] = $nom;
                    $user['prenom'] = $prenom;
                    $user['groupe'] = $groupe;
                    $user['email'] = $email;

                    $_SESSION['user_nom'] = $nom;
                    $_SESSION['user_prenom'] = $prenom;
                    $_SESSION['user_email'] = $email;

                    $successInfo = 'Vos informations personnelles ont été mises à jour.';
                }
            } catch (Throwable $e) {
                $errorInfo = 'Erreur lors de la mise à jour du profil.';
            }
        }
    }

    if (isset($_POST['update_password'])) {
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if ($currentPassword === '' || $newPassword === ''  || $confirmPassword === '') {
            $errorPwd = 'Veuillez remplir tous les champs de mot de passe.';
        } elseif (!password_verify($currentPassword, (string) $user['mot_de_passe'])) {
            $errorPwd = 'L’ancien mot de passe est incorrect.';
        } elseif (strlen($newPassword) < 6) {
            $errorPwd = 'Le nouveau mot de passe doit contenir au moins 6 caractères.';
        } elseif ($newPassword !== $confirmPassword) {
            $errorPwd = 'La confirmation du mot de passe ne correspond pas.';
        } elseif (password_verify($newPassword, (string) $user['mot_de_passe'])) {
            $errorPwd = 'Le nouveau mot de passe doit être différent de l’ancien.';
        } else {
            try {
                $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                $pwdStmt = $pdo->prepare(
                    'UPDATE utilisateurs SET mot_de_passe = :pwd WHERE id = :id'
                );
                $pwdStmt->execute([
                    ':pwd' => $hash,
                    ':id'  => $userId,
                ]);

                $user['mot_de_passe'] = $hash;
                $successPwd = 'Votre mot de passe a été modifié avec succès.';
            } catch (Throwable $e) {
                $errorPwd = 'Erreur lors du changement de mot de passe.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<main class="container">
    <div class="dashboard-header">
        <div>
            <h1>Mon profil</h1>
            <p>
                Matricule : <strong><?= htmlspecialchars((string) $user['matricule'], ENT_QUOTES, 'UTF-8') ?></strong>
                (non modifiable)
            </p>
        </div>

        <div class="dashboard-actions">
            <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/etudiant/dashboard.php" class="btn">Tableau de bord</a>
            <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/etudiant/emprunts.php" class="btn">Mes emprunts</a>
            <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/auth/logout.php" class="btn">Déconnexion</a>
        </div>
    </div>

    <section class="dashboard-section">
        <h2>Informations personnelles</h2>

        <?php if ($successInfo !== null): ?>
            <div class="alert alert-success"><?= htmlspecialchars($successInfo, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($errorInfo !== null): ?>
            <div class="alert alert-error"><?= htmlspecialchars($errorInfo, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="post" class="profile-form">
            <div class="form-group">
                <label for="nom">Nom</label>
                <input
                    type="text"
                    id="nom"
                    name="nom"
                    required
                    value="<?= htmlspecialchars((string) $user['nom'], ENT_QUOTES, 'UTF-8') ?>"
                >
            </div>

            <div class="form-group">
                <label for="prenom">Prénom</label>
                <input
                    type="text"
                    id="prenom"
                    name="prenom"
                    required
                    value="<?= htmlspecialchars((string) $user['prenom'], ENT_QUOTES, 'UTF-8') ?>"
                >
            </div>

            <div class="form-group">
                <label for="groupe">Groupe</label>
                <input
                    type="text"
                    id="groupe"
                    name="groupe"
                    required
                    value="<?= htmlspecialchars((string) $user['groupe'], ENT_QUOTES, 'UTF-8') ?>"
                >
            </div>

            <div class="form-group">
                <label for="email">Adresse e-mail</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    required
                    value="<?= htmlspecialchars((string) $user['email'], ENT_QUOTES, 'UTF-8') ?>"
                >
            </div>

            <button type="submit" name="update_profile" class="btn btn-primary">Enregistrer les modifications</button>
        </form>
    </section>
    <section class="dashboard-section">
        <h2>Changer le mot de passe</h2>

        <?php if ($successPwd !== null): ?>
            <div class="alert alert-success"><?= htmlspecialchars($successPwd, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($errorPwd !== null): ?>
            <div class="alert alert-error"><?= htmlspecialchars($errorPwd, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="post" class="profile-form">
            <div class="form-group">
                <label for="current_password">Ancien mot de passe</label>
                <input type="password" id="current_password" name="current_password" required>
            </div>

            <div class="form-group">
                <label for="new_password">Nouveau mot de passe</label>
                <input type="password" id="new_password" name="new_password" minlength="6" required>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirmer le nouveau mot de passe</label>
                <input type="password" id="confirm_password" name="confirm_password" minlength="6" required>
            </div>

            <button type="submit" name="update_password" class="btn btn-primary">Modifier le mot de passe</button>
        </form>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>