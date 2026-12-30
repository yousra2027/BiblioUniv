<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

if (!isset($pdo) && isset($conn) && $conn instanceof PDO) {
    $pdo = $conn;
}

if (empty($_SESSION['user_id']) || (string) ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: /BiblioUniv/auth/login.php');
    exit;
}

$pageTitle = 'Tableau de bord administrateur - BiblioUniv';

$stats = [
    'livres' => 0,
    'etudiants' => 0,
    'emprunts_actifs' => 0,
    'en_attente' => 0,
    'reservations_attente' => 0,
];
$derniersEmprunts = [];
$dernieresReservations = [];
$errorMessage = '';

try {
    /** @var PDO $pdo */
    $stats['livres'] = (int) $pdo->query('SELECT COUNT(*) FROM livres')->fetchColumn();
    $stats['etudiants'] = (int) $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'etudiant'")->fetchColumn();
    $stats['emprunts_actifs'] = (int) $pdo->query("SELECT COUNT(*) FROM emprunts WHERE statut IN ('en_cours', 'en_retard')")->fetchColumn();
    $stats['reservations_attente'] = (int) $pdo->query("SELECT COUNT(*) FROM reservations WHERE statut = 'en_attente'")->fetchColumn();
    $stats['en_attente'] = $stats['reservations_attente'];

    $stmt = $pdo->query("
        SELECT e.id, e.statut, e.date_emprunt, e.date_retour_prevue,
               l.titre,
               u.nom, u.prenom
        FROM emprunts e
        INNER JOIN livres l ON l.id = e.livre_id
        INNER JOIN utilisateurs u ON u.id = e.utilisateur_id
        ORDER BY e.id DESC
        LIMIT 8
    ");
    $derniersEmprunts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmtRes = $pdo->query("
        SELECT r.id, r.statut, r.date_reservation,
               l.titre,
               u.nom, u.prenom
        FROM reservations r
        INNER JOIN livres l ON l.id = r.livre_id
        INNER JOIN utilisateurs u ON u.id = r.utilisateur_id
        ORDER BY r.id DESC
        LIMIT 5
    ");
    $dernieresReservations = $stmtRes->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $errorMessage = 'Impossible de charger les statistiques.';
}

require_once __DIR__ . '/../includes/header.php';
?>

<main class="container admin-dashboard" style="padding: 28px 0;">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; margin-bottom:20px;">
        <div>
            <h1 style="margin:0;">Tableau de bord administrateur</h1>
            <p style="margin:6px 0 0; opacity:.8;">Gestion de la bibliotheque BiblioUniv</p>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a class="btn" href="/BiblioUniv/admin/livres.php">Livres</a>
            <a class="btn" href="/BiblioUniv/admin/reservations.php">Réservations</a>
            <a class="btn" href="/BiblioUniv/admin/emprunts.php">Emprunts</a>
            <a class="btn" href="/BiblioUniv/admin/utilisateurs.php">Utilisateurs</a>
        </div>
    </div>

    <?php if ($errorMessage !== ''): ?>
        <div style="padding:12px 16px; margin-bottom:16px; border:1px solid #dc2626; border-radius:8px; background:#fef2f2;">
            <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <section style="display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:14px; margin-bottom:24px;">
        <div style="border:1px solid #e5e7eb; border-radius:12px; background:#fff; padding:16px;">
            <div style="opacity:.75; font-size:.9rem;">Total des livres</div>
            <div style="font-size:1.8rem; font-weight:700; margin-top:6px;"><?= $stats['livres'] ?></div>
        </div>
        <div style="border:1px solid #e5e7eb; border-radius:12px; background:#fff; padding:16px;">
            <div style="opacity:.75; font-size:.9rem;">Etudiants inscrits</div>
            <div style="font-size:1.8rem; font-weight:700; margin-top:6px;"><?= $stats['etudiants'] ?></div>
        </div>
        <div style="border:1px solid #e5e7eb; border-radius:12px; background:#fff; padding:16px;">
            <div style="opacity:.75; font-size:.9rem;">Emprunts actifs</div>
            <div style="font-size:1.8rem; font-weight:700; margin-top:6px;"><?= $stats['emprunts_actifs'] ?></div>
        </div>
        <div style="border:1px solid <?= $stats['en_attente'] > 0 ? '#fca5a5' : '#e5e7eb' ?>; border-radius:12px; background:<?= $stats['en_attente'] > 0 ? '#fef2f2' : '#fff' ?>; padding:16px;">
            <div style="opacity:.75; font-size:.9rem;">En attente</div>
            <div style="font-size:1.8rem; font-weight:700; margin-top:6px; color:<?= $stats['en_attente'] > 0 ? '#b91c1c' : 'inherit' ?>;"><?= $stats['en_attente'] ?></div>
        </div>
    </section>

    <section style="border:1px solid #e5e7eb; border-radius:12px; background:#fff; padding:18px; margin-bottom:24px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <h2 style="margin:0; font-size:1.15rem;">Dernières réservations</h2>
            <a href="/BiblioUniv/admin/reservations.php">Voir tout</a>
        </div>

        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="border-bottom:1px solid #e5e7eb; text-align:left;">
                        <th style="padding:10px;">#</th>
                        <th style="padding:10px;">Etudiant</th>
                        <th style="padding:10px;">Livre</th>
                        <th style="padding:10px;">Date reservation</th>
                        <th style="padding:10px;">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dernieresReservations)): ?>
                        <tr>
                            <td colspan="5" style="padding:14px; text-align:center; opacity:.75;">Aucune reservation enregistree.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($dernieresReservations as $res): ?>
                            <tr style="border-bottom:1px solid #f3f4f6;">
                                <td style="padding:10px;"><?= (int) $res['id'] ?></td>
                                <td style="padding:10px;"><?= htmlspecialchars(trim((string) $res['prenom'] . ' ' . (string) $res['nom']), ENT_QUOTES, 'UTF-8') ?></td>
                                <td style="padding:10px;"><?= htmlspecialchars((string) $res['titre'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td style="padding:10px;"><?= htmlspecialchars((string) $res['date_reservation'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td style="padding:10px;">
                                    <span class="status-badge status-<?= htmlspecialchars((string) $res['statut'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars((string) $res['statut'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section style="border:1px solid #e5e7eb; border-radius:12px; background:#fff; padding:18px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <h2 style="margin:0; font-size:1.15rem;">Derniers emprunts</h2>
            <a href="/BiblioUniv/admin/emprunts.php">Voir tout</a>
        </div>

        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="border-bottom:1px solid #e5e7eb; text-align:left;">
                        <th style="padding:10px;">#</th>
                        <th style="padding:10px;">Etudiant</th>
                        <th style="padding:10px;">Livre</th>
                        <th style="padding:10px;">Date emprunt</th>
                        <th style="padding:10px;">Retour prevu</th>
                        <th style="padding:10px;">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($derniersEmprunts)): ?>
                        <tr>
                            <td colspan="6" style="padding:14px; text-align:center; opacity:.75;">Aucun emprunt enregistre.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($derniersEmprunts as $emp): ?>
                            <tr style="border-bottom:1px solid #f3f4f6;">
                                <td style="padding:10px;"><?= (int) $emp['id'] ?></td>
                                <td style="padding:10px;"><?= htmlspecialchars(trim((string) $emp['prenom'] . ' ' . (string) $emp['nom']), ENT_QUOTES, 'UTF-8') ?></td>
                                <td style="padding:10px;"><?= htmlspecialchars((string) $emp['titre'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td style="padding:10px;"><?= htmlspecialchars((string) $emp['date_emprunt'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td style="padding:10px;"><?= htmlspecialchars((string) $emp['date_retour_prevue'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td style="padding:10px;">
                                    <span class="status-badge status-<?= htmlspecialchars((string) $emp['statut'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars((string) $emp['statut'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/Footer.php'; ?>