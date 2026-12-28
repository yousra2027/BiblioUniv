<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

try {
    if (empty($_SESSION['user_id']) || (($_SESSION['role'] ?? '') !== 'admin')) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => "Accès réservé à l'administrateur."], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['ok' => false, 'message' => 'Méthode non autorisée.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $livreId = (int) ($_POST['id'] ?? 0);
    if ($livreId <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'ID livre invalide.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $activeStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM emprunts
         WHERE livre_id = :id AND statut IN ('en_cours', 'en_retard')"
    );
    $activeStmt->execute([':id' => $livreId]);
    if ((int) $activeStmt->fetchColumn() > 0) {
        echo json_encode(['ok' => false, 'message' => 'Suppression impossible : des emprunts actifs sont liés à ce livre.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $resStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM reservations
         WHERE livre_id = :id AND statut IN ('en_attente', 'validee')"
    );
    $resStmt->execute([':id' => $livreId]);
    if ((int) $resStmt->fetchColumn() > 0) {
        echo json_encode(['ok' => false, 'message' => 'Suppression impossible : des réservations actives sont liées à ce livre.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $coverStmt = $pdo->prepare('SELECT couverture FROM livres WHERE id = :id LIMIT 1');
    $coverStmt->execute([':id' => $livreId]);
    $cover = $coverStmt->fetchColumn();

    if ($cover === false) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'message' => 'Livre introuvable.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $pdo->beginTransaction();

    $delRes = $pdo->prepare("DELETE FROM reservations WHERE livre_id = :id AND statut IN ('annulee', 'refusee')");
    $delRes->execute([':id' => $livreId]);

    $stmt = $pdo->prepare('DELETE FROM livres WHERE id = :id');
    $stmt->execute([':id' => $livreId]);

    if ($stmt->rowCount() === 0) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['ok' => false, 'message' => 'Livre introuvable.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $pdo->commit();

    if (is_string($cover) && $cover !== '') {
        $uploadsDir = realpath(__DIR__ . '/../uploads');
        $fileName = basename($cover);
        if ($uploadsDir !== false) {
            $fullPath = realpath($uploadsDir . DIRECTORY_SEPARATOR . $fileName);
            if ($fullPath !== false && str_starts_with($fullPath, $uploadsDir . DIRECTORY_SEPARATOR) && is_file($fullPath)) {
                @unlink($fullPath);
            }
        }
    }

    echo json_encode(['ok' => true, 'message' => 'Livre supprimé avec succès.'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Erreur serveur lors de la suppression.'], JSON_UNESCAPED_UNICODE);
}