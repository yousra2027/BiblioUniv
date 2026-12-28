<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/config.php';

if (empty($_SESSION['user_id']) || (string) ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: /BiblioUniv/connexion.php');
    exit;
}

$pageTitle = 'Tableau de bord Admin - BiblioUniv';

$stats = [
    'livres' => 0,
    'utilisateurs' => 0,
    'emprunts_actifs' => 0,
    'en_attente' => 0,
];
$recentEmprunts = [];
$dbError = '';

try {
    /** @var PDO $pdo */
    $stats['livres'] = (int) $pdo->query('SELECT COUNT(*) FROM livres')->fetchColumn();
    $stats['utilisateurs'] = (int) $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role <> 'admin'")->fetchColumn();
    $stats['emprunts_actifs'] = (int) $pdo->query("SELECT COUNT(*) FROM emprunts WHERE statut IN ('en_cours', 'valide')")->fetchColumn();
    $stats['en_attente'] = (int) $pdo->query("SELECT COUNT(*) FROM emprunts WHERE statut = 'en_attente'")->fetchColumn();

    $sql = "
        SELECT
            e.id,
            e.date_emprunt,
            e.date_retour_prevue,
            e.statut,
            l.titre AS livre_titre,
            CONCAT(COALESCE(u.prenom, ''), ' ', COALESCE(u.nom, '')) AS etudiant_nom
        FROM emprunts e
        INNER JOIN livres l ON l.id = e.livre_id
        INNER JOIN utilisateurs u ON u.id = e.utilisateur_id
        ORDER BY e.id DESC
        LIMIT 8
    ";
    $recentEmprunts = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $dbError = 'تعذر تحميل بعض الإحصائيات من قاعدة البيانات.';
}

require_once __DIR__ . '/../includes/header.php';
?>

<main class="container admin-dashboard" style="padding: 28px 0;">
    <div class="admin-topbar" style="display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; margin-bottom:24px;">
        <div>
            <h1 style="margin:0;">Tableau de bord administrateur</h1>
            <p style="margin:6px 0 0; opacity:.8;">إدارة كتب المكتبة، الطلبة، والإعارات في BiblioUniv</p>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a class="btn" href="/BiblioUniv/admin/livres.php">Gérer les livres</a>
            <a class="btn" href="/BiblioUniv/admin/emprunts.php">Gérer les emprunts</a>
            <a class="btn" href="/BiblioUniv/admin/utilisateurs.php">Utilisateurs</a>
        </div>
    </div>

    <?php if ($dbError !== ''): ?>
        <div class="alert alert-error" style="padding:12px 16px; margin-bottom:20px; border:1px solid #dc2626; border-radius:8px;">
            <?= htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <section class="stats-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:16px; margin-bottom:28px;">
        <div class="stat-card" style="padding:18px; border:1px solid #e5e7eb; border-radius:12px; background:#fff;">
            <div style="font-size:.9rem; opacity:.75;">Total des livres</div>
            <div style="font-size:2rem; font-weight:700; margin-top:6px;"><?= $stats['livres'] ?></div>
        </div>
        <div class="stat-card" style="padding:18px; border:1px solid #e5e7eb; border-radius:12px; background:#fff;">
            <div style="font-size:.9rem; opacity:.75;">Étudiants inscrits</div>
            <div style="font-size:2rem; font-weight:700; margin-top:6px;"><?= $stats['utilisateurs'] ?></div>
        </div>
        <div class="stat-card" style="padding:18px; border:1px solid #e5e7eb; border-radius:12px; background:#fff;">
            <div style="font-size:.9rem; opacity:.75;">Emprunts actifs</div>
            <div style="font-size:2rem; font-weight:700; margin-top:6px;"><?= $stats['emprunts_actifs'] ?></div>
        </div>
        <div class="stat-card" style="padding:18px; border:1px solid #e5e7eb; border-radius:12px; background:#fff;">
            <div style="font-size:.9rem; opacity:.75;">En attente</div>
            <div style="font-size:2rem; font-weight:700; margin-top:6px;"><?= $stats['en_attente'] ?></div>
        </div>
    </section>

    <section class="admin-table-box" style="border:1px solid #e5e7eb; border-radius:12px; background:#fff; padding:18px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
            <h2 style="margin:0; font-size:1.2rem;">Derniers emprunts</h2>
            <a href="/BiblioUniv/admin/emprunts.php">Voir tout →</a>
        </div>

        <?php if (empty($recentEmprunts)): ?>
            <p style="margin:0; opacity:.75;">لا توجد إعارات مسجلة حالياً.</p>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse:collapse;">
                    <thead>
                        <tr style="border-bottom:1px solid #e5e7eb; text-align:left;">
                            <th style="padding:10px;">#</th>
                            <th style="padding:10px;">Livre</th>
                            <th style="padding:10px;">Étudiant</th>
                            <th style="padding:10px;">Date emprunt</th>
                            <th style="padding:10px;">Retour prévu</th>
                            <th style="padding:10px;">Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentEmprunts as $emp): ?>
                            <tr style="border-bottom:1px solid #f3f4f6;">
                                <td style="padding:10px;"><?= (int) $emp['id'] ?></td>
                                <td style="padding:10px;"><?= htmlspecialchars((string) $emp['livre_titre'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td style="padding:10px;"><?= htmlspecialchars(trim((string) $emp['etudiant_nom']), ENT_QUOTES, 'UTF-8') ?></td>
                                <td style="padding:10px;"><?= htmlspecialchars((string) $emp['date_emprunt'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td style="padding:10px;"><?= htmlspecialchars((string) $emp['date_retour_prevue'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td style="padding:10px;"><?= htmlspecialchars((string) $emp['statut'], ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>