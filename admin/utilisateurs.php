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

$pageTitle = 'Gestion des utilisateurs - BiblioUniv';
$currentAdminId = (int) $_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$flashSuccess = '';
$flashError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    $action = (string) ($_POST['action'] ?? '');
    $targetId = (int) ($_POST['user_id'] ?? 0);

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $flashError = 'Jeton CSRF invalide.';
    } elseif ($targetId <= 0) {
        $flashError = 'Utilisateur invalide.';
    } else {
        try {
            /** @var PDO $pdo */
            if ($action === 'change_role') {
                $newRole = (string) ($_POST['role'] ?? '');
                if (!in_array($newRole, ['etudiant', 'admin'], true)) {
                    throw new RuntimeException('Role invalide.');
                }

                if ($targetId === $currentAdminId && $newRole !== 'admin') {
                    throw new RuntimeException('Impossible de retirer votre propre role admin.');
                }

                $stmt = $pdo->prepare('UPDATE utilisateurs SET role = :role WHERE id = :id');
                $stmt->execute([
                    'role' => $newRole,
                    'id' => $targetId,
                ]);
                $flashSuccess = 'Role mis a jour.';
            } elseif ($action === 'delete') {
                if ($targetId === $currentAdminId) {
                    throw new RuntimeException('Impossible de supprimer votre propre compte.');
                }

                $check = $pdo->prepare("SELECT COUNT(*) FROM emprunts WHERE utilisateur_id = :id AND statut IN ('en_attente', 'en_cours', 'valide')");
                $check->execute(['id' => $targetId]);
                if ((int) $check->fetchColumn() > 0) {
                    throw new RuntimeException('Impossible de supprimer un utilisateur avec des emprunts actifs.');
                }

                $del = $pdo->prepare('DELETE FROM utilisateurs WHERE id = :id');
                $del->execute(['id' => $targetId]);
                $flashSuccess = 'Utilisateur supprime.';
            }
        } catch (Throwable $e) {
            $flashError = $e->getMessage() ?: 'Echec de l operation.';
        }
    }
}

$search = trim((string) ($_GET['q'] ?? ''));
$roleFilter = (string) ($_GET['role'] ?? 'tous');
$allowedRoles = ['tous', 'etudiant', 'admin'];
if (!in_array($roleFilter, $allowedRoles, true)) {
    $roleFilter = 'tous';
}

$sql = 'SELECT id, nom, prenom, email, role FROM utilisateurs WHERE 1=1';
$params = [];

if ($roleFilter !== 'tous') {
    $sql .= ' AND role = :role';
    $params['role'] = $roleFilter;
}

if ($search !== '') {
    $sql .= ' AND (nom LIKE :q1 OR prenom LIKE :q2 OR email LIKE :q3)';
    $like = '%' . $search . '%';
    $params['q1'] = $like;
    $params['q2'] = $like;
    $params['q3'] = $like;
}

$sql .= ' ORDER BY id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<main class="container admin-utilisateurs" style="padding: 28px 0;">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; margin-bottom:20px;">
        <div>
            <h1 style="margin:0;">Gestion des utilisateurs</h1>
            <p style="margin:6px 0 0; opacity:.8;">Consultation, roles et suppression des comptes</p>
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
            <input type="text" name="q" placeholder="Recherche nom / prenom / email" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            <select name="role">
                <option value="tous" <?= $roleFilter === 'tous' ? 'selected' : '' ?>>Tous</option>
                <option value="etudiant" <?= $roleFilter === 'etudiant' ? 'selected' : '' ?>>Etudiants</option>
                <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admins</option>
            </select>
            <button type="submit">Filtrer</button>
        </form>

        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="border-bottom:1px solid #e5e7eb; text-align:left;">
                        <th style="padding:10px;">#</th>
                        <th style="padding:10px;">Nom complet</th>
                        <th style="padding:10px;">Email</th>
                        <th style="padding:10px;">Role</th>
                        <th style="padding:10px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($utilisateurs as $user): ?>
                        <?php $uid = (int) $user['id']; ?>
                        <?php $urole = (string) $user['role']; ?>
                        <tr style="border-bottom:1px solid #f3f4f6;">
                            <td style="padding:10px;"><?= $uid ?></td>
                            <td style="padding:10px;"><?= htmlspecialchars(trim((string) $user['prenom'] . ' ' . (string) $user['nom']), ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="padding:10px;"><?= htmlspecialchars((string) $user['email'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="padding:10px;"><?= htmlspecialchars($urole, ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="padding:10px; white-space:nowrap;">
                                <form method="post" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="action" value="change_role">
                                    <input type="hidden" name="user_id" value="<?= $uid ?>">
                                    <select name="role">
                                        <option value="etudiant" <?= $urole === 'etudiant' ? 'selected' : '' ?>>etudiant</option>
                                        <option value="admin" <?= $urole === 'admin' ? 'selected' : '' ?>>admin</option>
                                    </select>
                                    <button type="submit">Mettre a jour</button>
                                </form>

                                <?php if ($uid !== $currentAdminId): ?>
                                    <form method="post" style="display:inline;" onsubmit="return confirm('Supprimer cet utilisateur ?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="user_id" value="<?= $uid ?>">
                                        <button type="submit">Supprimer</button>
                                    </form>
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