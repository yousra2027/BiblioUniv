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

$pageTitle = 'Gestion des livres - BiblioUniv';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$flashSuccess = '';
$flashError = '';

/** @var PDO $pdo */
$categories = [];
$categoryNameCol = 'nom';
try {
    $colsStmt = $pdo->query('SHOW COLUMNS FROM categories');
    $catCols = $colsStmt ? $colsStmt->fetchAll(PDO::FETCH_COLUMN) : [];
    foreach (['nom', 'libelle', 'titre', 'categorie'] as $candidate) {
        if (in_array($candidate, $catCols, true)) {
            $categoryNameCol = $candidate;
            break;
        }
    }
    $catStmt = $pdo->query("SELECT id, {$categoryNameCol} AS cat_name FROM categories ORDER BY {$categoryNameCol} ASC");
    $categories = $catStmt ? $catStmt->fetchAll(PDO::FETCH_ASSOC) : [];
} catch (Throwable $e) {
    $categories = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    $action = (string) ($_POST['action'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $flashError = 'Jeton CSRF invalide.';
    } else {
        try {
            if ($action === 'add' || $action === 'edit') {
                $livreId = (int) ($_POST['livre_id'] ?? 0);
                $titre = trim((string) ($_POST['titre'] ?? ''));
                $auteur = trim((string) ($_POST['auteur'] ?? ''));
                $editeur = trim((string) ($_POST['editeur'] ?? ''));
                $anneeRaw = trim((string) ($_POST['annee'] ?? ''));
                $annee = $anneeRaw !== '' ? (int) $anneeRaw : null;
                $isbn = trim((string) ($_POST['isbn'] ?? ''));
                $resume = trim((string) ($_POST['resume'] ?? ''));
                $categorieIdRaw = (int) ($_POST['categorie_id'] ?? 0);
                $categorieId = $categorieIdRaw > 0 ? $categorieIdRaw : null;
                $nbExemplaires = max(1, (int) ($_POST['nb_exemplaires'] ?? 1));
                $nbDisponibles = max(0, min($nbExemplaires, (int) ($_POST['nb_disponibles'] ?? $nbExemplaires)));

                if ($titre === '' || $auteur === '') {
                    throw new RuntimeException('Le titre et l auteur sont obligatoires.');
                }

                if ($action === 'add') {
                    $stmt = $pdo->prepare('
                        INSERT INTO livres (titre, auteur, editeur, annee, isbn, resume, categorie_id, nb_exemplaires, nb_disponibles)
                        VALUES (:titre, :auteur, :editeur, :annee, :isbn, :resume, :categorie_id, :nb_exemplaires, :nb_disponibles)
                    ');
                    $stmt->execute([
                        'titre' => $titre,
                        'auteur' => $auteur,
                        'editeur' => $editeur !== '' ? $editeur : null,
                        'annee' => $annee,
                        'isbn' => $isbn !== '' ? $isbn : null,
                        'resume' => $resume !== '' ? $resume : null,
                        'categorie_id' => $categorieId,
                        'nb_exemplaires' => $nbExemplaires,
                        'nb_disponibles' => $nbDisponibles,
                    ]);
                    $flashSuccess = 'Livre ajoute.';
                } else {
                    if ($livreId <= 0) {
                        throw new RuntimeException('Identifiant de livre invalide.');
                    }

                    $stmt = $pdo->prepare('
                        UPDATE livres
                        SET titre = :titre,
                            auteur = :auteur,
                            editeur = :editeur,
                            annee = :annee,
                            isbn = :isbn,
                            resume = :resume,
                            categorie_id = :categorie_id,
                            nb_exemplaires = :nb_exemplaires,
                            nb_disponibles = :nb_disponibles
                        WHERE id = :id
                    ');
                    $stmt->execute([
                        'id' => $livreId,
                        'titre' => $titre,
                        'auteur' => $auteur,
                        'editeur' => $editeur !== '' ? $editeur : null,
                        'annee' => $annee,
                        'isbn' => $isbn !== '' ? $isbn : null,
                        'resume' => $resume !== '' ? $resume : null,
                        'categorie_id' => $categorieId,
                        'nb_exemplaires' => $nbExemplaires,
                        'nb_disponibles' => $nbDisponibles,
                    ]);
                    $flashSuccess = 'Livre mis a jour.';
                }
            } elseif ($action === 'delete') {
                $livreId = (int) ($_POST['livre_id'] ?? 0);
                if ($livreId <= 0) {
                    throw new RuntimeException('Identifiant de livre invalide.');
                }

                $check = $pdo->prepare("SELECT COUNT(*) FROM emprunts WHERE livre_id = :id AND statut IN ('en_attente', 'en_cours', 'valide', 'en_retard')");
                $check->execute(['id' => $livreId]);
                if ((int) $check->fetchColumn() > 0) {
                    throw new RuntimeException('Impossible de supprimer un livre avec des emprunts actifs.');
                }

                $del = $pdo->prepare('DELETE FROM livres WHERE id = :id');
                $del->execute(['id' => $livreId]);
                $flashSuccess = 'Livre supprime.';
            }
        } catch (Throwable $e) {
            $flashError = $e->getMessage() ?: 'Echec de l operation.';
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
$sql = "
    SELECT l.id, l.titre, l.auteur, l.editeur, l.annee, l.isbn, l.categorie_id,
           l.nb_exemplaires, l.nb_disponibles,
           c.{$categoryNameCol} AS categorie_nom
    FROM livres l
    LEFT JOIN categories c ON c.id = l.categorie_id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $prefix = $search . '%';
    $sql .= " AND (l.titre LIKE :q1 OR l.auteur LIKE :q2 OR l.isbn LIKE :q3 OR c.{$categoryNameCol} LIKE :q4)";
    $params['q1'] = $prefix;
    $params['q2'] = $prefix;
    $params['q3'] = $prefix;
    $params['q4'] = $prefix;
}

$sql .= ' ORDER BY l.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$livres = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<main class="container admin-livres" style="padding: 28px 0;">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; margin-bottom:20px;">
        <div>
            <h1 style="margin:0;">Gestion des livres</h1>
            <p style="margin:6px 0 0; opacity:.8;">Ajout, modification et suppression des livres</p>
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

    <section style="border:1px solid #e5e7eb; border-radius:12px; background:#fff; padding:18px; margin-bottom:24px;">
        <h2 style="margin:0 0 14px; font-size:1.15rem;">
            <?= $bookToEdit ? 'Modifier le livre #' . (int) $bookToEdit['id'] : 'Ajouter un nouveau livre' ?>
        </h2>

        <form method="post" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="<?= $bookToEdit ? 'edit' : 'add' ?>">
            <?php if ($bookToEdit): ?>
                <input type="hidden" name="livre_id" value="<?= (int) $bookToEdit['id'] ?>">
            <?php endif; ?>

            <input type="text" name="titre" placeholder="Titre" required value="<?= htmlspecialchars((string) ($bookToEdit['titre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <input type="text" name="auteur" placeholder="Auteur" required value="<?= htmlspecialchars((string) ($bookToEdit['auteur'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <input type="text" name="editeur" placeholder="Editeur" value="<?= htmlspecialchars((string) ($bookToEdit['editeur'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <input type="number" name="annee" placeholder="Annee" value="<?= htmlspecialchars((string) ($bookToEdit['annee'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <input type="text" name="isbn" placeholder="ISBN" value="<?= htmlspecialchars((string) ($bookToEdit['isbn'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">

            <select name="categorie_id">
                <option value="">Categorie</option>
                <?php $selectedCat = (int) ($bookToEdit['categorie_id'] ?? 0); ?>
                <?php foreach ($categories as $cat): ?>
                    <?php $cid = (int) $cat['id']; ?>
                    <option value="<?= $cid ?>" <?= $selectedCat === $cid ? 'selected' : '' ?>>
                        <?= htmlspecialchars((string) $cat['cat_name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <input type="number" name="nb_exemplaires" min="1" placeholder="Total" required value="<?= (int) ($bookToEdit['nb_exemplaires'] ?? 1) ?>">
            <input type="number" name="nb_disponibles" min="0" placeholder="Disponibles" required value="<?= (int) ($bookToEdit['nb_disponibles'] ?? 1) ?>">
            <input type="text" name="resume" placeholder="Resume" value="<?= htmlspecialchars((string) ($bookToEdit['resume'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">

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
            <input type="text" name="q" placeholder="Recherche titre / auteur / isbn / categorie" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit">Rechercher</button>
        </form>

        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="border-bottom:1px solid #e5e7eb; text-align:left;">
                        <th style="padding:10px;">#</th>
                        <th style="padding:10px;">Titre</th>
                        <th style="padding:10px;">Auteur</th>
                        <th style="padding:10px;">Categorie</th>
                        <th style="padding:10px;">Stock</th>
                        <th style="padding:10px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($livres as $livre): ?>
                        <?php
                        $catLabel = (string) ($livre['categorie_nom'] ?? '-');
                        $dispo = (int) ($livre['nb_disponibles'] ?? 0);
                        $total = (int) ($livre['nb_exemplaires'] ?? 0);
                        ?>
                        <tr style="border-bottom:1px solid #f3f4f6;">
                            <td style="padding:10px;"><?= (int) $livre['id'] ?></td>
                            <td style="padding:10px;"><?= htmlspecialchars((string) $livre['titre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="padding:10px;"><?= htmlspecialchars((string) $livre['auteur'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="padding:10px;"><?= htmlspecialchars($catLabel !== '' ? $catLabel : '-', ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="padding:10px;"><?= $dispo ?> / <?= $total ?></td>
                            <td style="padding:10px; white-space:nowrap;">
                                <a href="/BiblioUniv/admin/livres.php?edit=<?= (int) $livre['id'] ?>">Modifier</a>
                                <form method="post" style="display:inline;" onsubmit="return confirm('Supprimer ce livre ?');">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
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

<?php require_once __DIR__ . '/../includes/Footer.php'; ?>
