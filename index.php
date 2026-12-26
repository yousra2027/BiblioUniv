<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

$search = trim((string) ($_GET['q'] ?? ''));
$categoryId = (int) ($_GET['categorie'] ?? 0);

$categories = [];
$books = [];
$errorMessage = '';

try {
    $catStmt = $pdo->query('SELECT id, nom, description FROM categories ORDER BY nom ASC');
    $categories = $catStmt ? $catStmt->fetchAll(PDO::FETCH_ASSOC) : [];

    $sql = '
        SELECT
            l.id,
            l.titre,
            l.auteur,
            l.editeur,
            l.annee,
            l.isbn,
            l.resume,
            l.couverture,
            l.nb_exemplaires,
            l.nb_disponibles,
            l.categorie_id,
            l.date_ajout,
            c.nom AS categorie_nom
        FROM livres l
        LEFT JOIN categories c ON c.id = l.categorie_id
        WHERE 1=1
    ';
    $params = [];

    if ($search !== '') {
        $sql .= ' AND (
            l.titre LIKE :q_titre
            OR l.auteur LIKE :q_auteur
            OR l.isbn LIKE :q_isbn
        )';
        $like = '%' . $search . '%';
        $params[':q_titre'] = $like;
        $params[':q_auteur'] = $like;
        $params[':q_isbn'] = $like;
    }

    if ($categoryId > 0) {
        $sql .= ' AND l.categorie_id = :categorie_id';
        $params[':categorie_id'] = $categoryId;
    }

    $sql .= ' ORDER BY l.date_ajout DESC, l.id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $errorMessage = 'تعذر تحميل قائمة الكتب حالياً.';
}

require_once __DIR__ . '/includes/header.php';
?>

<main class="container">
    <h1>Catalogue des livres</h1>

    <form method="GET" action="index.php" class="search-form">
        <input
            type="text"
            name="q"
            placeholder="Rechercher par titre, auteur ou ISBN..."
            value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
        >

        <select name="categorie">
            <option value="0">Toutes les catégories</option>
            <?php foreach ($categories as $cat): ?>
                <option
                    value="<?= (int) $cat['id'] ?>"
                    <?= $categoryId === (int) $cat['id'] ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars((string) $cat['nom'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Rechercher</button>
    </form>

    <?php if ($errorMessage !== ''): ?>
        <p class="error"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
    <?php elseif (empty($books)): ?>
        <p>Aucun livre trouvé.</p>
    <?php else: ?>
        <div class="books-grid">
            <?php foreach ($books as $book): ?>
                <?php
                $coverFile = trim((string) ($book['couverture'] ?? ''));
                if ($coverFile === '') {
                    $coverFile = 'default-book.png';
                }
                $coverSrc = 'assets/images/' . rawurlencode($coverFile);
                ?>
                <article class="book-card">
                    <img
                        src="<?= htmlspecialchars($coverSrc, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars((string) ($book['titre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <h2><?= htmlspecialchars((string) ($book['titre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h2>
                    <p><strong>Auteur :</strong> <?= htmlspecialchars((string) ($book['auteur'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                    <p><strong>Éditeur :</strong> <?= htmlspecialchars((string) ($book['editeur'] ?? ''), ENT_QUOTES, 'UTF-8') ?> (<?= (int) ($book['annee'] ?? 0) ?>)</p>
                    <p><strong>Catégorie :</strong> <?= htmlspecialchars((string) ($book['categorie_nom'] ?? 'Non classé'), ENT_QUOTES, 'UTF-8') ?></p>
                    <p><strong>ISBN :</strong> <?= htmlspecialchars((string) ($book['isbn'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                    <?php if (!empty($book['resume'])): ?>
                        <p class="resume"><?= htmlspecialchars((string) $book['resume'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <p>
                        <strong>Disponibles :</strong>
                        <?= (int) ($book['nb_disponibles'] ?? 0) ?> / <?= (int) ($book['nb_exemplaires'] ?? 0) ?>
                    </p>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>