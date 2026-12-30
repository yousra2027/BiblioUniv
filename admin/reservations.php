<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
if (!isset($pdo) && isset($conn) && $conn instanceof PDO){
    $pdo = $conn;
}

if (empty($_SESSION['user_id']) || (string) ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: /BiblioUniv/auth/login.php');
    exit;
}

$flashSuccess = '';
$flashError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reservationId = (int) ($_POST['reservation_id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');

    if ($reservationId > 0 && in_array($action, ['valider', 'refuser'], true)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('
                SELECT r.id, r.utilisateur_id, r.livre_id, r.statut, l.nb_disponibles
                FROM reservations r
                INNER JOIN livres l ON l.id = r.livre_id
                WHERE r.id = :id
                FOR UPDATE
            ');
            $stmt->execute([':id' => $reservationId]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$res) {
                throw new RuntimeException('Réservation introuvable.');
            }

            if ($res['statut'] !== 'en_attente') {
                throw new RuntimeException('Cette réservation a déjà été traitée.');
            }

            if ($action === 'valider') {
                if ((int) $res['nb_disponibles'] <= 0) {
                    throw new RuntimeException('Aucun exemplaire disponible pour ce livre.');
                }

                $dateEmprunt = date('Y-m-d');
                $retourPrevu = date('Y-m-d', strtotime('+14 days'));

                $ins = $pdo->prepare('
                    INSERT INTO emprunts (utilisateur_id, livre_id, date_emprunt, date_retour_prevue, statut)
                    VALUES (:uid, :lid, :de, :drp, :statut)
                ');
                $ins->execute([
                    ':uid' => (int) $res['utilisateur_id'],
                    ':lid' => (int) $res['livre_id'],
                    ':de' => $dateEmprunt,
                    ':drp' => $retourPrevu,
                    ':statut' => 'en_cours',
                ]);

                $updBook = $pdo->prepare('
                    UPDATE livres
                    SET nb_disponibles = nb_disponibles - 1
                    WHERE id = :lid
                ');
                $updBook->execute([':lid' => (int) $res['livre_id']]);

                $updRes = $pdo->prepare("UPDATE reservations SET statut = 'validee' WHERE id = :id");
                $updRes->execute([':id' => $reservationId]);

                $flashSuccess = 'Réservation validée et ajoutée aux emprunts.';
            } else {
                $updRes = $pdo->prepare("UPDATE reservations SET statut = 'refusee' WHERE id = :id");
                $updRes->execute([':id' => $reservationId]);

                $flashSuccess = 'Réservation refusée.';
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $flashError = $e->getMessage();
        }
    }
}

$rows = $pdo->query("
    SELECT
        r.id,
        r.date_reservation,
        r.statut,
        u.nom,
        u.prenom,
        u.matricule,
        l.titre
    FROM reservations r
    INNER JOIN utilisateurs u ON u.id = r.utilisateur_id
    INNER JOIN livres l ON l.id = r.livre_id
    ORDER BY r.date_reservation DESC
")->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<main class="container">
    <div class="dashboard-header">
        <div>
            <h1>Gestion des réservations</h1>
            <p>Validation ou refus des demandes en attente</p>
        </div>
        <div class="dashboard-actions">
            <a href="dashboard.php" class="btn">Retour au dashboard</a>
            <a href="emprunts.php" class="btn">Emprunts</a>
        </div>
    </div>
    <?php if ($flashSuccess !== ''): ?>
        <div class="alert alert-success"><?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($flashError !== ''): ?>
        <div class="alert alert-error"><?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Étudiant</th>
                    <th>Matricule</th>
                    <th>Livre</th>
                    <th>Date</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= (int) $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['prenom'] . ' ' . $row['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row['matricule'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row['titre'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row['date_reservation'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <span class="status-badge status-<?= htmlspecialchars($row['statut'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($row['statut'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($row['statut'] === 'en_attente'): ?>
                                <form method="POST" class="inline-form">
                                    <input type="hidden" name="reservation_id" value="<?= (int) $row['id'] ?>">
                                    <button type="submit" name="action" value="valider" class="btn">Valider</button>
                                    <button type="submit" name="action" value="refuser" class="btn">Refuser</button>
                                </form>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/Footer.php'; ?>