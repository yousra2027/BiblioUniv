<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/header.php';

$search = trim($_GET['q'] ?? '');
$categorieId = isset($_GET['categorie']) && ctype_digit($_GET['categorie']) ? (int) $_GET['categorie'] : 0;

$categories = $pdo->query('SELECT id, nom FROM categories ORDER BY nom ASC')->fetchAll();

$sql = 'SELECT l.id, l.titre, l.auteur, l.description, l.quantite_disponible, c.nom AS categorie_nom
        FROM livres l
        LEFT JOIN categories c ON c.id = l.categorie_id
        WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (l.titre LIKE :q_titre OR l.auteur LIKE :q_auteur)';
    $searchTerm = '%' . $search . '%';
    $params[':q_titre'] = $searchTerm;
    $params[':q_auteur'] = $searchTerm;
}

if ($categorieId > 0) {
    $sql .= ' AND l.categorie_id = :cat';
    $params[':cat'] = $categorieId;
}

$sql .= ' ORDER BY l.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$livres = $stmt->fetchAll();

$baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '/BiblioUniv';
?>

<section class="catalog-header">
    <h1>Catalogue des livres</h1>
    <form method="get" class="search-bar">
        <input type="text" name="q" placeholder="Rechercher un livre ou un auteur..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
        <select name="categorie">
            <option value="0">Toutes les catégories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" <?= $categorieId === (int) $cat['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['nom'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">Filtrer</button>
    </form>
</section>

<?php if (empty($livres)): ?>
    <div class="alert alert-error">Aucun livre trouvé pour le moment.</div>
<?php else: ?>
    <div class="books-grid">
        <?php foreach ($livres as $livre): ?>
            <article class="book-card">
                <span class="badge"><?= htmlspecialchars($livre['categorie_nom'] ?? 'Général', ENT_QUOTES, 'UTF-8') ?></span>
                <h2><?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="author"><?= htmlspecialchars($livre['auteur'], ENT_QUOTES, 'UTF-8') ?></p>
                <p class="desc"><?= htmlspecialchars(mb_strimwidth((string) ($livre['description'] ?? ''), 0, 120, '...', 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></p>
                <div class="card-footer">
                    <span>Disponible : <?= (int) $livre['quantite_disponible'] ?></span>
                    <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/livre.php?id=<?= (int) $livre['id'] ?>" class="btn">Voir détails</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once DIR . '/includes/footer.php'; ?>