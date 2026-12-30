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

$pageTitle = 'Gestion des emprunts - BiblioUniv';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$flashSuccess = '';
$flashError = '';

/** @var PDO $pdo */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    $empruntId = (int) ($_POST['emprunt_id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $flashError = 'Jeton CSRF invalide.';
    } elseif ($empruntId <= 0 || !in_array($action, ['valider', 'refuser', 'retourner'], true)) {
        $flashError = 'Action invalide.';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('SELECT id, livre_id, statut FROM emprunts WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $empruntId]);
            $emprunt = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$emprunt) {
                throw new RuntimeException('Emprunt introuvable.');
            }

            $livreId = (int) $emprunt['livre_id'];
            $statutActuel = (string) $emprunt['statut'];

            if ($action === 'valider') {
                if ($statutActuel !== 'en_attente') {
                    throw new RuntimeException('Seules les demandes en attente peuvent etre validees.');
                }

                $stockStmt = $pdo->prepare('SELECT nb_disponibles FROM livres WHERE id = :id FOR UPDATE');
                $stockStmt->execute(['id' => $livreId]);
                $stock = (int) $stockStmt->fetchColumn();

                if ($stock <= 0) {
                    throw new RuntimeException('Aucun exemplaire disponible.');
                }

                $pdo->prepare("UPDATE emprunts SET statut = 'en_cours', date_emprunt = COALESCE(date_emprunt, CURDATE()) WHERE id = :id")
                    ->execute(['id' => $empruntId]);
                $pdo->prepare('UPDATE livres SET nb_disponibles = nb_disponibles - 1 WHERE id = :id')
                    ->execute(['id' => $livreId]);

                $flashSuccess = 'Emprunt valide.';
            } elseif ($action === 'refuser') {
                if ($statutActuel !== 'en_attente') {
                    throw new RuntimeException('Seules les demandes en attente peuvent etre refusees.');
                }

                $pdo->prepare("UPDATE emprunts SET statut = 'refuse' WHERE id = :id")
                    ->execute(['id' => $empruntId]);

                $flashSuccess = 'Demande refusee.';
            } elseif ($action === 'retourner') {
                if (!in_array($statutActuel, ['en_cours', 'valide', 'en_retard'], true)) {
                    throw new RuntimeException('Cet emprunt ne peut pas etre marque comme retourne.');
                }

                $pdo->prepare("UPDATE emprunts SET statut = 'retourne', date_retour_effective = CURDATE() WHERE id = :id")
                    ->execute(['id' => $empruntId]);
                $pdo->prepare('UPDATE livres SET nb_disponibles = LEAST(nb_exemplaires, nb_disponibles + 1) WHERE id = :id')
                    ->execute(['id' => $livreId]);

                $flashSuccess = 'Retour enregistre.';
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $flashError = $e->getMessage() ?: 'Echec de l operation.';
        }
    }
}

$statutFilter = (string) ($_GET['statut'] ?? 'tous');
$allowedStatuts = ['tous', 'en_attente', 'en_cours', 'en_retard', 'retourne', 'refuse'];
if (!in_array($statutFilter, $allowedStatuts, true)) {
    $statutFilter = 'tous';
}

$search = trim((string) ($_GET['q'] ?? ''));

$sql = "
    SELECT e.id, e.statut, e.date_emprunt, e.date_retour_prevue, e.date_retour_effective,
           l.titre, l.nb_disponibles, l.nb_exemplaires,
           u.nom, u.prenom, u.email
    FROM emprunts e
    INNER JOIN livres l ON l.id = e.livre_id
    INNER JOIN utilisateurs u ON u.id = e.utilisateur_id
    WHERE 1=1
";
$params = [];

if ($statutFilter !== 'tous') {
    $sql .= ' AND e.statut = :statut';
    $params['statut'] = $statutFilter;
}

if ($search !== '') {
    $prefix = $search . '%';
    $sql .= ' AND (l.titre LIKE :q1 OR u.nom LIKE :q2 OR u.prenom LIKE :q3 OR u.email LIKE :q4)';
    $params['q1'] = $prefix;
    $params['q2'] = $prefix;
    $params['q3'] = $prefix;
    $params['q4'] = $prefix;
}

$sql .= ' ORDER BY e.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$emprunts = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<main class="container admin-emprunts" style="padding: 28px 0;">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; margin-bottom:20px;">
        <div>
            <h1 style="margin:0;">Gestion des emprunts</h1>
            <p style="margin:6px 0 0; opacity:.8;">Validation, refus et retour des emprunts</p>
        </div>
        <a class="btn" href="/BiblioUniv/admin/dashboard.php">Retour au dashboard</a>
    </div>

    <?php if ($flashSuccess !== ''): ?>
        <div style="padding:12px 16px; margin-bottom:16px; border:1px solid #16a34a; border-radius:8px; background:#f0fdf4;">
            <?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($flashError !== ''): ?>
        <div style="padding:12px 16px; margin-bottom:16px; border:1px solid #dc2626; border-radius:8px; background:#fef2f2;">
            <?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <section style="border:1px solid #e5e7eb; border-radius:12px; background:#fff; padding:18px;">
        <form method="get" style="display:flex; gap:8px; margin-bottom:14px; flex-wrap:wrap;">
            <input type="text" name="q" placeholder="Recherche livre / etudiant / email" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            <select name="statut">
                <option value="tous" <?= $statutFilter === 'tous' ? 'selected' : '' ?>>Tous</option>
                <option value="en_attente" <?= $statutFilter === 'en_attente' ? 'selected' : '' ?>>En attente</option>
                <option value="en_cours" <?= $statutFilter === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                <option value="en_retard" <?= $statutFilter === 'en_retard' ? 'selected' : '' ?>>En retard</option>
                <option value="retourne" <?= $statutFilter === 'retourne' ? 'selected' : '' ?>>Retourne</option>
                <option value="refuse" <?= $statutFilter === 'refuse' ? 'selected' : '' ?>>Refuse</option>
            </select>
            <button type="submit">Filtrer</button>
        </form>

        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="border-bottom:1px solid #e5e7eb; text-align:left;">
                        <th style="padding:10px;">#</th>
                        <th style="padding:10px;">Etudiant</th>
                        <th style="padding:10px;">Livre</th>
                        <th style="padding:10px;">Emprunt</th>
                        <th style="padding:10px;">Retour prevu</th>
                        <th style="padding:10px;">Statut</th>
                        <th style="padding:10px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($emprunts as $emp): ?>
                        <?php $eid = (int) $emp['id']; ?>
                        <?php $statut = (string) $emp['statut']; ?>
                        <tr style="border-bottom:1px solid #f3f4f6;">
                            <td style="padding:10px;"><?= $eid ?></td>
                            <td style="padding:10px;"><?= htmlspecialchars(trim((string) $emp['prenom'] . ' ' . (string) $emp['nom']), ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="padding:10px;"><?= htmlspecialchars((string) $emp['titre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="padding:10px;"><?= htmlspecialchars((string) $emp['date_emprunt'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="padding:10px;"><?= htmlspecialchars((string) $emp['date_retour_prevue'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="padding:10px;"><?= htmlspecialchars($statut, ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="padding:10px; white-space:nowrap;">
                                <?php if ($statut === 'en_attente'): ?>
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="emprunt_id" value="<?= $eid ?>">
                                        <input type="hidden" name="action" value="valider">
                                        <button type="submit">Valider</button>
                                    </form>
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="emprunt_id" value="<?= $eid ?>">
                                        <input type="hidden" name="action" value="refuser">
                                        <button type="submit">Refuser</button>
                                    </form>
                                <?php elseif (in_array($statut, ['en_cours', 'valide', 'en_retard'], true)): ?>
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="emprunt_id" value="<?= $eid ?>">
                                        <input type="hidden" name="action" value="retourner">
                                        <button type="submit">Marquer retourne</button>
                                    </form>
                                <?php else: ?>
                                    <span>-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/Footer.php'; ?>