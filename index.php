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
        LIMIT 6
    ');
    $featuredBooks = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
} catch (Throwable $e) {
    $errorMessage = 'Impossible de charger l\'aperçu des livres pour le moment.';
}

require_once __DIR__ . '/includes/header.php';
?>

<main class="container">
    <section class="hero" style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 20px;">
        <div style="flex: 1 1 380px;">
            <h1>Bienvenue sur BiblioUniv</h1>
            <p>
              Consultez, réservez et suivez vos livres universitaires en ligne, sans déplacement
            </p>
            <div class="hero-actions">
                <a class="btn" href="/BiblioUniv/catalogue.php">Voir tout le catalogue</a>
            </div>
        </div>

        <aside class="hero-horaires" style="flex: 0 1 280px; padding: 14px 18px; border-radius: 10px; border: 1px solid #e2e8f0; background: #f8fafc;">
            <h2 style="margin: 0 0 8px; font-size: 1rem;">Horaires d'ouverture</h2>
            <p style="margin: 0 0 4px;"><strong>Dim – Jeu :</strong> 08h00 – 16h30</p>
            <p style="margin: 0;"><strong>Ven – Sam :</strong> Fermé</p>
        </aside>
    </section>

    <section class="featured-section">
        <div class="section-header">
            <h2>Aperçu des derniers livres</h2>
            <a href="/BiblioUniv/catalogue.php">Catalogue complet →</a>
        </div>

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