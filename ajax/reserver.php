<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

try {
    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'Veuillez vous connecter pour réserver.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['ok' => false, 'message' => 'Méthode non autorisée.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $userId = (int) $_SESSION['user_id'];
    $livreId = (int) ($_POST['livre_id'] ?? 0);

    if ($livreId <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Livre invalide.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 1. Vérifier s'il y a un retard non réglé
    $retardStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM emprunts
         WHERE utilisateur_id = :uid
           AND (statut = 'en_retard' OR (statut = 'en_cours' AND date_retour_prevue < CURDATE()))"
    );
    $retardStmt->execute([':uid' => $userId]);
    if ((int) $retardStmt->fetchColumn() > 0) {
        echo json_encode(['ok' => false, 'message' => 'Réservation refusée : vous avez un retard non réglé.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 2. Limite max 3 emprunts/réservations actifs
    $empStmt = $pdo->prepare("SELECT COUNT(*) FROM emprunts WHERE utilisateur_id = :uid AND statut IN ('en_cours', 'en_retard')");
    $empStmt->execute([':uid' => $userId]);
    $resStmt = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE utilisateur_id = :uid AND statut IN ('en_attente', 'validee')");
    $resStmt->execute([':uid' => $userId]);
    if (((int) $empStmt->fetchColumn() + (int) $resStmt->fetchColumn()) >= 3) {
        echo json_encode(['ok' => false, 'message' => 'Limite atteinte : 3 emprunts/réservations actifs maximum.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 3. Interdire deux réservations actives OU emprunt actif pour le même livre
    $dupResStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM reservations
         WHERE utilisateur_id = :uid AND livre_id = :lid AND statut IN ('en_attente', 'validee')"
    );
    $dupResStmt->execute([':uid' => $userId, ':lid' => $livreId]);

    $dupEmpStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM emprunts
         WHERE utilisateur_id = :uid AND livre_id = :lid AND statut IN ('en_cours', 'en_retard')"
    );
    $dupEmpStmt->execute([':uid' => $userId, ':lid' => $livreId]);

    if ((int) $dupResStmt->fetchColumn() > 0 || (int) $dupEmpStmt->fetchColumn() > 0) {
        echo json_encode(['ok' => false, 'message' => 'Vous avez déjà une réservation ou un emprunt actif pour ce livre.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 4. Vérifier la disponibilité du livre et enregistrer la réservation
    $pdo->beginTransaction();

    $bookStmt = $pdo->prepare('SELECT nb_disponibles FROM livres WHERE id = :lid FOR UPDATE');
    $bookStmt->execute([':lid' => $livreId]);
    $nbDispo = $bookStmt->fetchColumn();

    if ($nbDispo === false) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['ok' => false, 'message' => 'Livre introuvable.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ((int) $nbDispo <= 0) {
        $pdo->rollBack();
        echo json_encode(['ok' => false, 'message' => 'Ce livre est actuellement indisponible.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $ins = $pdo->prepare(
        "INSERT INTO reservations (utilisateur_id, livre_id, date_reservation, statut)
         VALUES (:uid, :lid, NOW(), 'en_attente')"
    );
    $ins->execute([':uid' => $userId, ':lid' => $livreId]);

    $pdo->commit();

    echo json_encode(['ok' => true, 'message' => 'Réservation enregistrée (en attente de validation).'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Erreur serveur lors de la réservation.'], JSON_UNESCAPED_UNICODE);
}