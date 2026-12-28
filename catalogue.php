<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/header.php';

$categories = [];
$initialLivres = [];
$totalLivres = 0;
$perPage = 9;
$totalPages = 1;

try {
    $catStmt = $pdo->query("SELECT id, nom FROM categories ORDER BY nom ASC");
    $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

    $countStmt = $pdo->query("SELECT COUNT(*) FROM livres");
    $totalLivres = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($totalLivres / $perPage));

    $stmt = $pdo->prepare("
        SELECT l.id, l.titre, l.auteur, l.couverture, l.nb_exemplaires, l.nb_disponibles, c.nom AS categorie_nom
        FROM livres l
        LEFT JOIN categories c ON c.id = l.categorie_id
        ORDER BY l.id DESC
        LIMIT :limit OFFSET 0
    ");
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->execute();
    $initialLivres = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $categories = [];
    $initialLivres = [];
}
?>
<main class="container">
    <section class="page-header">
        <h1>Catalogue des livres</h1>
        <p>Recherchez, filtrez par catégorie ou disponibilité, et consultez les détails des ouvrages.</p>
    </section>

    <section class="catalogue-filters" aria-label="Filtres du catalogue">
        <div class="filter-group">
            <label for="live-search">Recherche</label>
            <input
                type="search"
                id="live-search"
                name="q"
                placeholder="Titre, auteur ou mot-clé..."
                autocomplete="off"
            >
        </div>

        <div class="filter-group">
            <label for="filter-categorie">Catégorie</label>
            <select id="filter-categorie" name="categorie">
                <option value="">Toutes les catégories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>">
                        <?= htmlspecialchars($cat['nom'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label for="filter-disponible">Disponibilité</label>
            <select id="filter-disponible" name="disponible">
                <option value="">Tous</option>
                <option value="1">Disponible</option>
                <option value="0">Indisponible</option>
            </select>
        </div>
    </section>

    <section id="catalogue-results" class="catalogue-grid" aria-live="polite">
        <?php if (empty($initialLivres)): ?>
            <p class="empty-state">Aucun livre trouvé pour le moment.</p>
        <?php else: ?>
            <?php foreach ($initialLivres as $livre): ?>
                <?php
                $dispo = (int) ($livre['nb_disponibles'] ?? 0);
                $total = (int) ($livre['nb_exemplaires'] ?? 0);
                $couverture = trim((string) ($livre['couverture'] ?? ''));
                $imgSrc = $couverture !== ''
                    ? '/BiblioUniv/assets/uploads/' . rawurlencode(basename($couverture))
                    : '/BiblioUniv/assets/img/default-book.png';
                ?>
                <article class="book-card">
                    <img
                        src="<?= htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars($livre['titre'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        onerror="this.onerror=null;this.src='/BiblioUniv/assets/img/default-book.png';"
                    >
                    <h3><?= htmlspecialchars($livre['titre'] ?? '', ENT_QUOTES, 'UTF-8') ?></h3>
                    <?php if (!empty($livre['auteur'])): ?>
                        <p class="book-author"><?= htmlspecialchars($livre['auteur'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <?php if (!empty($livre['categorie_nom'])): ?>
                        <p class="book-category"><?= htmlspecialchars($livre['categorie_nom'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <p class="book-status">
                        Statut : <strong><?= $dispo > 0 ? 'Disponible' : 'Indisponible' ?></strong>
                        (<?= $dispo ?> / <?= $total ?>)
                    </p>
                    <a
                        class="btn"
                        href="/BiblioUniv/livre.php?id=<?= (int) $livre['id'] ?>"
                    >Voir détails</a>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <nav id="catalogue-pagination" class="pagination" aria-label="Pagination du catalogue" data-total-pages="<?= $totalPages ?>">
        <?php if ($totalPages > 1): ?>
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <button
                    type="button"
                    class="page-btn<?= $p === 1 ? ' active' : '' ?>"
                    data-page="<?= $p ?>"
                ><?= $p ?></button>
            <?php endfor; ?>
        <?php endif; ?>
    </nav>
</main>
<?php
require_once __DIR__ . '/includes/Footer.php';
?>