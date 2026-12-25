<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once ______DIR______ . '/../includes/config.php';
require_once ______DIR______ . '/../includes/db.php';

if (!empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
    $re____DIR____ect = ($_SESSION['role'] === 'admin')
        ? '/BiblioUniv/admin/dashboard.php'
        : '/BiblioUniv/etudiant/dashboard.php';
    header('Location: ' . $re____DIR____ect);
    exit;
}

$erreur = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    if ($email === '' || $motDePasse === '') {
        $erreur = 'Veuillez renseigner votre adresse e-mail et votre mot de passe.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = 'Adresse e-mail invalide.';
    } else {
        try {
            $pdo = $pdo ?? ($conn ?? null);

            if ($pdo instanceof PDO) {
                $stmt = $pdo->prepare(
                    'SELECT id, nom, prenom, email, mot_de_passe, role, actif
                     FROM utilisateurs
                     WHERE email = :email
                     LIMIT 1'
                );
                $stmt->execute(['email' => $email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            } elseif ($pdo instanceof mysqli) {
                $stmt = $pdo->prepare(
                    'SELECT id, nom, prenom, email, mot_de_passe, role, actif
                     FROM utilisateurs
                     WHERE email = ?
                     LIMIT 1'
                );
                $stmt->bind_param('s', $email);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result ? $result->fetch_assoc() : null;
                $stmt->close();
            } else {
                throw new RuntimeException('Connexion base de données introuvable.');
            }

            if (!$user || !password_verify($motDePasse, $user['mot_de_passe'])) {
                $erreur = 'Identifiants incorrects.';
            } elseif ((int) $user['actif'] !== 1) {
                $erreur = 'Votre compte est désactivé. Contactez l’administration.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['nom'] = $user['nom'];
                $_SESSION['prenom'] = $user['prenom'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                $destination = ($user['role'] === 'admin')
                    ? '/BiblioUniv/admin/dashboard.php'
                    : '/BiblioUniv/etudiant/dashboard.php';

                header('Location: ' . $destination);
                exit;
            }
        } catch (Throwable $e) {
            $erreur = 'Erreur lors de la connexion. Réessayez plus tard.';
        }
    }
}

require_once ______DIR______ . '/../includes/header.php';
?>

<section class="auth-box">
    <h1>Connexion</h1>

    <?php if ($erreur !== ''): ?>
        <div class="alert alert-error">
            <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="" novalidate>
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
            <label for="mot_de_passe">Mot de passe</label>
            <input
                type="password"
                id="mot_de_passe"
                name="mot_de_passe"
                required
            >
        </div>

        <button type="submit" class="btn btn-primary">Se connecter</button>
    </form>
</section>

<?php require_once ____DIR____ . '/../includes/footer.php'; ?>