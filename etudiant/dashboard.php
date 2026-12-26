<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

if (empty($_SESSION['user_id'])) {
    $baseUrl = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '/BiblioUniv';
    header('Location: ' . $baseUrl . '/auth/login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$baseUrl = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '/BiblioUniv';

$userStmt = $pdo->prepare(
    'SELECT id, nom, prenom, matricule, groupe, email, role
     FROM utilisateurs
     WHERE id = :id
     LIMIT 1'
);
$userStmt->execute([':id' => $userId]);
$user = $userStmt->fetch(PDO::FETCH_ASSOC);

$emprunts = [];
try {
    $empStmt = $pdo->prepare(
        'SELECT e.id, e.date_emprunt, e.date_retour_prevue, e.statut, l.titre, l.auteur
         FROM emprunts e
         INNER JOIN livres l ON l.id = e.livre_id
         WHERE e.utilisateur_id = :uid
         ORDER BY e.date_emprunt DESC'
    );
    $empStmt->execute([':uid' => $userId]);
    $emprunts = $empStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $emprunts = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<main class="container">
    <h1>Espace étudiant</h1>

    <?php if ($user): ?>
        <p>
            Bienvenue, <strong><?= htmlspecialchars((string) $user['prenom'] . ' ' . (string) $user['nom'], ENT_QUOTES, 'UTF-8') ?></strong>
            (Matricule : <?= htmlspecialchars((string) $user['matricule'], ENT_QUOTES, 'UTF-8') ?> —
            Groupe : <?= htmlspecialchars((string) $user['groupe'], ENT_QUOTES, 'UTF-8') ?>)
        </p>
    <?php endif; ?>

    <p>
        <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/index.php" class="btn">Parcourir le catalogue</a>
        <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/auth/logout.php" class="btn">Déconnexion</a>
    </p>

    <h2>Mes emprunts</h2>
    <?php if (empty($emprunts)): ?>
        <p>Aucun emprunt enregistré pour le moment.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Livre</th>
                    <th>Auteur</th>
                    <th>Date d'emprunt</th>
                    <th>Retour prévu</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($emprunts as $emp): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $emp['titre'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $emp['auteur'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $emp['date_emprunt'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($emp['date_retour_prevue'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $emp['statut'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>