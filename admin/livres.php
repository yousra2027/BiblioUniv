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

$pageTitle = 'Gestion des livres - BiblioUniv';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$flashSuccess = '';
$flashError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    $action = (string) ($_POST['action'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $flashError = 'جلسة الطلب غير صالحة، أعد المحاولة.';
    } else {
        try {
            /** @var PDO $pdo */
            if ($action === 'add' || $action === 'edit') {
                $livreId = (int) ($_POST['livre_id'] ?? 0);
                $titre = trim((string) ($_POST['titre'] ?? ''));
                $auteur = trim((string) ($_POST['auteur'] ?? ''));
                $categorie = trim((string) ($_POST['categorie'] ?? ''));
                $isbn = trim((string) ($_POST['isbn'] ?? ''));
                $exemplairesTotal = max(1, (int) ($_POST['exemplaires_total'] ?? 1));
                $exemplairesDispo = max(0, min($exemplairesTotal, (int) ($_POST['exemplaires_disponibles'] ?? $exemplairesTotal)));

                if ($titre === '' || $auteur === '') {
                    throw new RuntimeException('العنوان واسم المؤلف إجباريان.');
                }

                if ($action === 'add') {
                    $stmt = $pdo->prepare('
                        INSERT INTO livres (titre, auteur, categorie, isbn, exemplaires_total, exemplaires_disponibles)
                        VALUES (:titre, :auteur, :categorie, :isbn, :total, :dispo)
                    ');
                    $stmt->execute([
                        'titre' => $titre,
                        'auteur' => $auteur,
                        'categorie' => $categorie,
                        'isbn' => $isbn,
                        'total' => $exemplairesTotal,
                        'dispo' => $exemplairesDispo,
                    ]);
                    $flashSuccess = 'تمت إضافة الكتاب بنجاح.';
                } else {
                    if ($livreId <= 0) {
                        throw new RuntimeException('معرّف الكتاب غير صالح.');
                    }

                    $stmt = $pdo->prepare('
                        UPDATE livres
                        SET titre = :titre,
                            auteur = :auteur,
                            categorie = :categorie,
                            isbn = :isbn,
                            exemplaires_total = :total,
                            exemplaires_disponibles = :dispo
                        WHERE id = :id
                    ');
                    $stmt->execute([
                        'id' => $livreId,
                        'titre' => $titre,
                        'auteur' => $auteur,
                        'categorie' => $categorie,
                        'isbn' => $isbn,
                        'total' => $exemplairesTotal,
                        'dispo' => $exemplairesDispo,
                    ]);
                    $flashSuccess = 'تم تحديث بيانات الكتاب.';
                }
            } elseif ($action === 'delete') {
                $livreId = (int) ($_POST['livre_id'] ?? 0);
                if ($livreId <= 0) {
                    throw new RuntimeException('معرّف الكتاب غير صالح.');
                }

                $check = $pdo->prepare("SELECT COUNT(*) FROM emprunts WHERE livre_id = :id AND statut IN ('en_attente', 'en_cours', 'valide')");
                $check->execute(['id' => $livreId]);
                if ((int) $check->fetchColumn() > 0) {
                    throw new RuntimeException('لا يمكن حذف كتاب عليه طلبات أو إعارات نشطة.');
                }

                $del = $pdo->prepare('DELETE FROM livres WHERE id = :id');
                $del->execute(['id' => $livreId]);
                $flashSuccess = 'تم حذف الكتاب.';
            }
        } catch (Throwable $e) {
            $flashError = $e->getMessage() ?: 'تعذر تنفيذ العملية.';
        }
    }
}

$editId = (int) ($_GET['edit'] ?? 0);
$bookToEdit = null;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM livres WHERE id = :id');
    $stmt->execute(['id' => $editId]);
    $bookToEdit = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

$search = trim((string) ($_GET['q'] ?? ''));
$sql = 'SELECT * FROM livres';
$params = [];
if ($search !== '') {
    $sql .= ' WHERE titre LIKE :q OR auteur LIKE :q OR categorie LIKE :q';
    $params['q'] = '%' . $search . '%';
}
$sql .= ' ORDER BY id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$livres = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<main class="container admin-livres" style="padding: 28px 0;">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; margin-bottom:20px;">
        <div>
            <h1 style="margin:0;">Gestion des livres</h1>
            <p style="margin:6px 0 0; opacity:.8;">إضافة، تعديل، وحذف الكتب مع متابعة النسخ المتاحة</p>
        </div>
        <a class="btn" href="/BiblioUniv/admin/dashboard.php">← Retour au dashboard</a>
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

    <section style="border:1px solid #e5e7eb; border-radius:12px; background:#fff; padding:18px; margin-bottom:24px;">
        <h2 style="margin:0 0 14px; font-size:1.15rem;">
            <?= $bookToEdit ? 'Modifier le livre #' . (int) $bookToEdit['id'] : 'Ajouter un nouveau livre' ?>
        </h2>

        <form method="post" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px;">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="action" value="<?= $bookToEdit ? 'edit' : 'add' ?>">
            <?php if ($bookToEdit): ?>
                <input type="hidden" name="livre_id" value="<?= (int) $bookToEdit['id'] ?>">
            <?php endif; ?>

            <input type="text" name="titre" placeholder="Titre" required value="<?= htmlspecialchars((string) ($bookToEdit['titre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <input type="text" name="auteur" placeholder="Auteur" required value="<?= htmlspecialchars((string) ($bookToEdit['auteur'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <input type="text" name="categorie" placeholder="Catégorie" value="<?= htmlspecialchars((string) ($bookToEdit['categorie'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <input type="text" name="isbn" placeholder="ISBN" value="<?= htmlspecialchars((string) ($bookToEdit['isbn'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <input type="number" name="exemplaires_total" min="1" placeholder="Total" required value="<?= (int) ($bookToEdit['exemplaires_total'] ?? 1) ?>">
            <input type="number" name="exemplaires_disponibles" min="0" placeholder="Disponibles" required value="<?= (int) ($bookToEdit['exemplaires_disponibles'] ?? 1) ?>">

            <div style="display:flex; gap:8px; align-items:center;">
                <button type="submit"><?= $bookToEdit ? 'Enregistrer' : 'Ajouter' ?></button>
                <?php if ($bookToEdit): ?>
                    <a href="/BiblioUniv/admin/livres.php">Annuler</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section style="border:1px solid #e5e7eb; border-radius:12px; background:#fff; padding:18px;">
        <form method="get" style="display:flex; gap:8px; margin-bottom:14px; flex-wrap:wrap;">
            <input type="text" name="q" placeholder="Recherche titre / auteur / catégorie" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit">Rechercher</button>
        </form>

        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="border-bottom:1px solid #e5e7eb; text-align:left;">
                        <th style="padding:10px;">#</th>
                        <th style="padding:10px;">Titre</th>
                        <th style="padding:10px;">Auteur</th>
                        <th style="padding:10px;">Catégorie</th>
                        <th style="padding:10px;">Stock</th>
                        <th style="padding:10px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($livres as $livre): ?>
                        <tr style="border-bottom:1px solid #f3f4f6;">
                            <td style="padding:10px;"><?= (int) $livre['id'] ?></td>
                            <td style="padding:10px;"><?= htmlspecialchars((string) $livre['titre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="padding:10px;"><?= htmlspecialchars((string) $livre['auteur'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="padding:10px;"><?= htmlspecialchars((string) $livre['categorie'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="padding:10px;">
                                <?= (int) $livre['exemplaires_disponibles'] ?> / <?= (int) $livre['exemplaires_total'] ?>
                            </td>
                            <td style="padding:10px; white-space:nowrap;">
                                <a href="/BiblioUniv/admin/livres.php?edit=<?= (int) $livre['id'] ?>">Modifier</a>
                                <form method="post" style="display:inline;" onsubmit="return confirm('Supprimer ce livre ?');">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="livre_id" value="<?= (int) $livre['id'] ?>">
                                    <button type="submit">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>