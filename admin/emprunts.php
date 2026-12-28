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

$pageTitle = 'Gestion des emprunts - BiblioUniv';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$flashSuccess = '';
$flashError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    $empruntId = (int) ($_POST['emprunt_id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $flashError = 'جلسة الطلب غير صالحة، أعد المحاولة.';
    } elseif ($empruntId <= 0 || !in_array($action, ['valider', 'refuser', 'retourner'], true)) {
        $flashError = 'إجراء غير صالح.';
    } else {
        try {
            /** @var PDO $pdo */
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('SELECT id, livre_id, statut FROM emprunts WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $empruntId]);
            $emprunt = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$emprunt) {
                throw new RuntimeException('الإعارة غير موجودة.');
            }

            $currentStatut = (string) $emprunt['statut'];
            $livreId = (int) $emprunt['livre_id'];

            if ($action === 'valider') {
                if ($currentStatut !== 'en_attente') {
                    throw new RuntimeException('يمكن تأكيد الطلبات قيد الانتظار فقط.');
                }

                $bookStmt = $pdo->prepare('SELECT exemplaires_disponibles FROM livres WHERE id = :id FOR UPDATE');
                $bookStmt->execute(['id' => $livreId]);
                $stock = (int) $bookStmt->fetchColumn();

                if ($stock <= 0) {
                    throw new RuntimeException('لا توجد نسخ متاحة لهذا الكتاب حالياً.');
                }

                $pdo->prepare("UPDATE emprunts SET statut = 'en_cours', date_emprunt = COALESCE(date_emprunt, CURDATE()) WHERE id = :id")
                    ->execute(['id' => $empruntId]);

                $pdo->prepare('UPDATE livres SET exemplaires_disponibles = exemplaires_disponibles - 1 WHERE id = :id')
                    ->execute(['id' => $livreId]);

                $flashSuccess = 'تمت الموافقة على الإعارة وتحديث المخزون.';
            } elseif ($action === 'refuser') {
                if ($currentStatut !== 'en_attente') {
                    throw new RuntimeException('يمكن رفض الطلبات قيد الانتظار فقط.');
                }

                $pdo->prepare("UPDATE emprunts SET statut = 'refuse' WHERE id = :id")
                    ->execute(['id' => $empruntId]);

                $flashSuccess = 'تم رفض طلب الإعارة.';
            } elseif ($action === 'retourner') {
                if (!in_array($currentStatut, ['en_cours', 'valide'], true)) {
                    throw new RuntimeException('هذه الإعارة ليست قيد التنفيذ.');
                }

                $pdo->prepare("UPDATE emprunts SET statut = 'retourne', date_retour_effective = CURDATE() WHERE id = :id")
                    ->execute(['id' => $empruntId]);

                $pdo->prepare('UPDATE livres SET exemplaires_disponibles = exemplaires_disponibles + 1 WHERE id = :id')
                    ->execute(['id' => $livreId]);

                $flashSuccess = 'تم تسجيل إرجاع الكتاب وإعادة نسخته إلى المخزون.';
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $flashError = $e->getMessage() ?: 'تعذر تنفيذ العملية.';
        }
    }
}

$filterStatut = (string) ($_GET['statut'] ?? 'tous');
$allowedFilters = ['tous', 'en_attente', 'en_cours', 'retourne', 'refuse'];
if (!in_array($filterStatut, $allowedFilters, true)) {
    $filterStatut = 'tous';
}
$sql = "
    SELECT
        e.id,
        e.date_emprunt,
        e.date_retour_prevue,
        e.date_retour_effective,
        e.statut,
        l.titre AS livre_titre,
        CONCAT(COALESCE(u.prenom, ''), ' ', COALESCE(u.nom, '')) AS etudiant_nom,
        u.email AS etudiant_email
    FROM emprunts e
    INNER JOIN livres l ON l.id = e.livre_id
    INNER JOIN utilisateurs u ON u.id = e.utilisateur_id
";
$params = [];

if ($filterStatut !== 'tous') {
    $sql .= ' WHERE e.statut = :statut';
    $params['statut'] = $filterStatut;
}

$sql .= ' ORDER BY e.id DESC';

$listStmt = $pdo->prepare($sql);
$listStmt->execute($params);
$emprunts = $listStmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<main class="container admin-emprunts" style="padding: 28px 0;">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; margin-bottom:20px;">
        <div>
            <h1 style="margin:0;">Gestion des emprunts</h1>
            <p style="margin:6px 0 0; opacity:.8;">تأكيد الطلبات، الرفض، أو تسجيل إرجاع الكتب</p>
        </div>
        <a class="btn" href="/BiblioUniv/admin/dashboard.php">← Retour au dashboard</a>
    </div>

    <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:20px;">
        <?php foreach ($allowedFilters as $st): ?>
            <a
                href="/BiblioUniv/admin/emprunts.php?statut=<?= urlencode($st) ?>"
                class="btn"
                style="<?= $filterStatut === $st ? 'font-weight:700; outline:2px solid #0f4c81;' : '' ?>"
            ><?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?></a>
        <?php endforeach; ?>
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

    <section style="border:1px solid #e5e7eb; border-radius:12px; background:#fff; padding:18px; overflow-x:auto;">
        <?php if (empty($emprunts)): ?>
            <p style="margin:0; opacity:.75;">لا توجد إعارات مطابقة لهذا الفلتر.</p>
        <?php else: ?>
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="border-bottom:1px solid #e5e7eb; text-align:left;">
                        <th style="padding:10px;">#</th>
                        <th style="padding:10px;">Livre</th>
                        <th style="padding:10px;">Étudiant</th>
                        <th style="padding:10px;">Emprunt</th>
                        <th style="padding:10px;">Retour prévu</th>
                        <th style="padding:10px;">Statut</th>
                        <th style="padding:10px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($emprunts as $emp): ?>
                        <?php $st = (string) $emp['statut']; ?>
                        <tr style="border-bottom:1px solid #f3f4f6;">
                            <td style="padding:10px;"><?= (int) $emp['id'] ?></td>
                            <td style="padding:10px;"><?= htmlspecialchars((string) $emp['livre_titre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="padding:10px;">
                                <?= htmlspecialchars(trim((string) $emp['etudiant_nom']), ENT_QUOTES, 'UTF-8') ?><br>
                                <small style="opacity:.7;"><?= htmlspecialchars((string) $emp['etudiant_email'], ENT_QUOTES, 'UTF-8') ?></small>
                                </td>
                            <td style="padding:10px;"><?= htmlspecialchars((string) $emp['date_emprunt'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="padding:10px;"><?= htmlspecialchars((string) $emp['date_retour_prevue'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="padding:10px;"><?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="padding:10px; white-space:nowrap;">
                                <?php if ($st === 'en_attente'): ?>
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                        <input type="hidden" name="emprunt_id" value="<?= (int) $emp['id'] ?>">
                                        <input type="hidden" name="action" value="valider">
                                        <button type="submit">Valider</button>
                                    </form>
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                        <input type="hidden" name="emprunt_id" value="<?= (int) $emp['id'] ?>">
                                        <input type="hidden" name="action" value="refuser">
                                        <button type="submit">Refuser</button>
                                    </form>
                                <?php elseif (in_array($st, ['en_cours', 'valide'], true)): ?>
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                        <input type="hidden" name="emprunt_id" value="<?= (int) $emp['id'] ?>">
                                        <input type="hidden" name="action" value="retourner">
                                        <button type="submit">Marquer retourné</button>
                                    </form>
                                <?php else: ?>
                                    <span style="opacity:.6;">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>