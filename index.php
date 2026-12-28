<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

$categories = [];
$featuredBooks = [];
$errorMessage = '';

try {
    $catStmt = $pdo->query('SELECT id, nom FROM categories ORDER BY nom ASC');
    $categories = $catStmt ? $catStmt->fetchAll(PDO::FETCH_ASSOC) : [];

    $stmt = $pdo->query('
        SELECT
            l.id,
            l.titre,
            l.auteur,
            l.couverture,
            l.nb_exemplaires,
            l.nb_disponibles,
            c.nom AS categorie_nom
        FROM livres l
        LEFT JOIN categories c ON c.id = l.categorie_id
        ORDER BY l.date_ajout DESC, l.id DESC
        LIMIT 4
    ');
    $featuredBooks = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
} catch (Throwable $e) {
    $errorMessage = 'تعذر تحميل معاينة الكتب حالياً.';
}

require_once __DIR__ . '/includes/header.php';
?>

<main class="container">
    <section class="hero">
        <h1>Bienvenue sur BiblioUniv</h1>
        <p>
            منصة المكتبة الجامعية لتصفح الكتب، البحث السريع، ومتابعة توفر النسخ بسهولة.
        </p>
        <div class="hero-actions">
            <a class="btn" href="/BiblioUniv/catalogue.php">Voir tout le catalogue</a>
        </div>
    </section>

    <section class="featured-section">
        <div class="section-header">
            <h2>Aperçu des derniers livres</h2>
            <a href="/BiblioUniv/catalogue.php">Catalogue complet →</a>
        </div>

        <?php if (!empty($categories)): ?>
            <div class="categories-strip">
                <?php foreach ($categories as $cat): ?>
                    <a
                        class="category-pill"
                        href="/BiblioUniv/catalogue.php?categorie=<?= (int) $cat['id'] ?>"
                    >
                        <?= htmlspecialchars((string) $cat['nom'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>
            <p class="error"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
        <?php elseif (empty($featuredBooks)): ?>
            <p>Aucun livre disponible pour le moment.</p>
        <?php else: ?>
            <div class="catalogue-grid">
                <?php foreach ($featuredBooks as $book): ?>
                    <?php
                    $coverUrl = function_exists('getBookCoverUrl')
                        ? getBookCoverUrl($book['couverture'] ?? '')
                        : '/BiblioUniv/assets/img/default-book.png';
                    $dispo = (int) ($book['nb_disponibles'] ?? 0);
                    $total = (int) ($book['nb_exemplaires'] ?? 0);
                    ?>
                    <article class="book-card">
                        <img
                            src="<?= htmlspecialchars($coverUrl, ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars((string) ($book['titre'] ?? 'Livre'), ENT_QUOTES, 'UTF-8') ?>"
                            onerror="this.onerror=null;this.src='/BiblioUniv/assets/img/default-book.png';"
                        >
                        <h3><?= htmlspecialchars((string) ($book['titre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h3>
                        <?php if (!empty($book['auteur'])): ?>
                            <p class="book-author"><?= htmlspecialchars((string) $book['auteur'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                        <?php if (!empty($book['categorie_nom'])): ?>
                            <p class="book-category"><?= htmlspecialchars((string) $book['categorie_nom'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                        <p class="book-status">
                            Statut : <strong><?= $dispo > 0 ? 'Disponible' : 'Indisponible' ?></strong>
                            (<?= $dispo ?> / <?= $total ?>)
                        </p>
                        <a class="btn" href="/BiblioUniv/livre.php?id=<?= (int) $book['id'] ?>">Voir détails</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/includes/Footer.php'; ?>