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
$today = date('Y-m-d');

$enCours = [];
$historique = [];

try {
    $stmt = $pdo->prepare(
        'SELECT e.id, e.date_emprunt, e.date_retour_prevue, e.date_retour_effective, e.statut,
                l.titre, l.auteur, l.isbn
         FROM emprunts e
         INNER JOIN livres l ON l.id = e.livre_id
         WHERE e.utilisateur_id = :uid
         ORDER BY e.date_emprunt DESC, e.id DESC'
    );
    $stmt->execute([':uid' => $userId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {
        $st = (string) ($row['statut'] ?? '');
        $due = (string) ($row['date_retour_prevue'] ?? '');
        $isLate = ($st === 'en_retard') || ($st === 'en_cours' && $due !== '' && $due < $today);

        $row['_is_late'] = $isLate;
        $row['_display_status'] = $isLate ? 'en_retard' : $st;

        if ($st === 'rendu' || ($row['date_retour_effective'] ?? null) !== null) {
            $historique[] = $row;
        } else {
            $enCours[] = $row;
        }
    }
} catch (Throwable $e) {
    $enCours = [];
    $historique = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<main class="container">
    <div class="dashboard-header">
        <div>
            <h1>Mes emprunts</h1>
            <p>Suivi des emprunts en cours, des retards éventuels et de l'historique.</p>
        </div>

        <div class="dashboard-actions">
            <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/etudiant/dashboard.php" class="btn">Tableau de bord</a>
            <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/etudiant/profil.php" class="btn">Mon profil</a>
            <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/catalogue.php" class="btn btn-primary">Catalogue</a>
        </div>
    </div>

    <section class="dashboard-section">
        <h2>Emprunts en cours (<?= count($enCours) ?>)</h2>
        <?php if (empty($enCours)): ?>
            <p>Aucun emprunt en cours.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Livre</th>
                            <th>Auteur</th>
                            <th>ISBN</th>
                            <th>Date d'emprunt</th>
                            <th>Retour prévu</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($enCours as $emp): ?>
                            <?php $isLate = (bool) $emp['_is_late']; ?>
                            <tr class="<?= $isLate ? 'row-late' : '' ?>">
                                <td><?= htmlspecialchars((string) $emp['titre'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) $emp['auteur'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) ($emp['isbn'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) $emp['date_emprunt'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) ($emp['date_retour_prevue'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <span class="status-badge status-<?= htmlspecialchars((string) $emp['_display_status'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars((string) $emp['_display_status'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="dashboard-section">
        <h2>Historique des emprunts terminés (<?= count($historique) ?>)</h2>
        <?php if (empty($historique)): ?>
            <p>Aucun emprunt terminé pour le moment.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Livre</th>
                            <th>Auteur</th>
                            <th>Date d'emprunt</th>
                            <th>Retour prévu</th>
                            <th>Retour effectif</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($historique as $emp): ?>
                            <tr>
                                <td><?= htmlspecialchars((string) $emp['titre'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) $emp['auteur'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) $emp['date_emprunt'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) ($emp['date_retour_prevue'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) ($emp['date_retour_effective'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <span class="status-badge status-rendu">
                                        <?= htmlspecialchars((string) ($emp['statut'] ?? 'rendu'), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>