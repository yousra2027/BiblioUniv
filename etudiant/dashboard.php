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
$flashSuccess = null;
$flashError = null;

// إلغاء حجز ما زال في حالة en_attente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['annuler_reservation'])) {
    $reservationId = (int) ($_POST['reservation_id'] ?? 0);

    if ($reservationId > 0) {
        try {
            $cancelStmt = $pdo->prepare(
                "UPDATE reservations
                 SET statut = 'annulee'
                 WHERE id = :id AND utilisateur_id = :uid AND statut = 'en_attente'"
            );
            $cancelStmt->execute([
                ':id'  => $reservationId,
                ':uid' => $userId,
            ]);

            if ($cancelStmt->rowCount() > 0) {
                $flashSuccess = 'La réservation a été annulée.';
            } else {
                $flashError = 'Impossible d’annuler cette réservation (déjà traitée ou introuvable).';
            }
        } catch (Throwable $e) {
            $flashError = 'Erreur lors de l’annulation de la réservation.';
        }
    }
}

$user = null;
try {
    $userStmt = $pdo->prepare(
        'SELECT id, nom, prenom, matricule, groupe, email, role
         FROM utilisateurs
         WHERE id = :id
         LIMIT 1'
    );
    $userStmt->execute([':id' => $userId]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (Throwable $e) {
    $user = null;
}

$reservations = [];
try {
    $resStmt = $pdo->prepare(
        'SELECT r.id, r.date_reservation, r.statut, l.titre, l.auteur
         FROM reservations r
         INNER JOIN livres l ON l.id = r.livre_id
         WHERE r.utilisateur_id = :uid
         ORDER BY r.date_reservation DESC'
    );
    $resStmt->execute([':uid' => $userId]);
    $reservations = $resStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $reservations = [];
}

$emprunts = [];
try {
    $empStmt = $pdo->prepare(
        'SELECT e.id, e.date_emprunt, e.date_retour_prevue, e.date_retour_effective, e.statut, l.titre, l.auteur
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

$today = date('Y-m-d');
$nbEnAttente = 0;
foreach ($reservations as $r) {
    if (($r['statut'] ?? '') === 'en_attente') {
        $nbEnAttente++;
    }
}

$nbEnCours = 0;
$nbRetards = 0;
foreach ($emprunts as $e) {
    $st = (string) ($e['statut'] ?? '');
    $due = (string) ($e['date_retour_prevue'] ?? '');
    $isLate = ($st === 'en_retard') || ($st === 'en_cours' && $due !== '' && $due < $today);

    if ($st === 'en_cours' || $st === 'en_retard') {
        $nbEnCours++;
    }
    if ($isLate) {
        $nbRetards++;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<main class="container">
    <div class="dashboard-header">
        <div>
            <h1>Espace étudiant</h1>
            <?php if ($user): ?>
                <p>
                    Bienvenue, <strong><?= htmlspecialchars((string) $user['prenom'] . ' ' . (string) $user['nom'], ENT_QUOTES, 'UTF-8') ?></strong>
                    (Matricule : <?= htmlspecialchars((string) $user['matricule'], ENT_QUOTES, 'UTF-8') ?> —
                    Groupe : <?= htmlspecialchars((string) $user['groupe'], ENT_QUOTES, 'UTF-8') ?>)
                </p>
            <?php endif; ?>
        </div>

        <div class="dashboard-actions">
            <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/catalogue.php" class="btn btn-primary">Catalogue</a>
            <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/etudiant/emprunts.php" class="btn">Mes emprunts</a>
            <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/etudiant/profil.php" class="btn">Mon profil</a>
            <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/auth/logout.php" class="btn">Déconnexion</a>
        </div>
    </div>

    <?php if ($nbRetards > 0): ?>
        <div class="alert alert-error">
            Attention : vous avez <strong><?= $nbRetards ?></strong> emprunt(s) en retard. Les nouvelles réservations sont bloquées jusqu'au retour.
        </div>
    <?php endif; ?>

    <?php if ($flashSuccess !== null): ?>
        <div class="alert alert-success"><?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($flashError !== null): ?>
        <div class="alert alert-error"><?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <section class="stats-grid">
        <div class="stat-card">
            <span class="stat-label">Emprunts en cours</span>
            <strong class="stat-value"><?= $nbEnCours ?></strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Réservations en attente</span>
            <strong class="stat-value"><?= $nbEnAttente ?></strong>
        </div>
        <div class="stat-card <?= $nbRetards > 0 ? 'stat-danger' : '' ?>">
            <span class="stat-label">Retards</span>
            <strong class="stat-value"><?= $nbRetards ?></strong>
        </div>
    </section>

    <section class="dashboard-section">
        <h2>Mes réservations</h2>
        <?php if (empty($reservations)): ?>
            <p>Aucune réservation enregistrée pour le moment.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Livre</th>
                            <th>Auteur</th>
                            <th>Date</th>
                            <th>Statut</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservations as $res): ?>
                            <?php $statut = (string) ($res['statut'] ?? ''); ?>
                            <tr>
                                <td><?= htmlspecialchars((string) $res['titre'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) $res['auteur'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) $res['date_reservation'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="status-badge status-<?= htmlspecialchars($statut, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statut, ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td>
                                    <?php if ($statut === 'en_attente'): ?>
                                        <form method="post" class="inline-form">
                                            <input type="hidden" name="reservation_id" value="<?= (int) $res['id'] ?>">
                                            <button type="submit" name="annuler_reservation" class="btn btn-sm">Annuler</button>
                                        </form>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="dashboard-section">
        <h2>Mes emprunts récents</h2>
        <?php if (empty($emprunts)): ?>
            <p>Aucun emprunt enregistré pour le moment.</p>
        <?php else: ?>
            <div class="table-responsive">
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
                            <?php
                            $st = (string) ($emp['statut'] ?? '');
                            $due = (string) ($emp['date_retour_prevue'] ?? '');
                            $isLate = ($st === 'en_retard') || ($st === 'en_cours' && $due !== '' && $due < $today);
                            $displayStatus = $isLate ? 'en_retard' : $st;
                            ?>
                            <tr class="<?= $isLate ? 'row-late' : '' ?>">
                                <td><?= htmlspecialchars((string) $emp['titre'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) $emp['auteur'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) $emp['date_emprunt'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($due !== '' ? $due : '-', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="status-badge status-<?= htmlspecialchars($displayStatus, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($displayStatus, ENT_QUOTES, 'UTF-8') ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/Footer.php'; ?>