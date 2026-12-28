<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

try {
    $q = trim((string) ($_GET['q'] ?? ''));
    $categorieId = (int) ($_GET['categorie_id'] ?? 0);
    $disponible = (string) ($_GET['disponible'] ?? '');
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = 9;
    $offset = ($page - 1) * $perPage;

    $where = [];
    $params = [];

    if ($q !== '') {
        $where[] = '(LOWER(l.titre) LIKE :q1 OR LOWER(l.auteur) LIKE :q2 OR LOWER(l.isbn) LIKE :q3)';
        $prefix = mb_strtolower($q, 'UTF-8') . '%';
        $params[':q1'] = $prefix;
        $params[':q2'] = $prefix;
        $params[':q3'] = $prefix;
    }
    if ($categorieId > 0) {
        $where[] = 'l.categorie_id = :cat';
        $params[':cat'] = $categorieId;
    }
    if ($disponible === '1') {
        $where[] = 'l.nb_disponibles > 0';
    } elseif ($disponible === '0') {
        $where[] = 'l.nb_disponibles <= 0';
    }

    $sqlWhere = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM livres l $sqlWhere");
    foreach ($params as $k => $v) {
        $countStmt->bindValue($k, $v, $k === ':cat' ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $countStmt->execute();
    $total = (int) $countStmt->fetchColumn();

    $sql = "SELECT l.id, l.titre, l.auteur, l.isbn, l.couverture, l.nb_exemplaires, l.nb_disponibles, c.nom AS categorie
            FROM livres l
            LEFT JOIN categories c ON c.id = l.categorie_id
            $sqlWhere
            ORDER BY l.date_ajout DESC, l.id DESC
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v, $k === ':cat' ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    echo json_encode([
        'ok' => true,
        'livres' => $stmt->fetchAll(PDO::FETCH_ASSOC),
        'total' => $total,
        'page' => $page,
        'total_pages' => max(1, (int) ceil($total / $perPage)),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'message' => 'Erreur serveur lors de la recherche.',
    ], JSON_UNESCAPED_UNICODE);
}
