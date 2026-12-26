<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

try {
    $email = trim((string) ($_GET['email'] ?? $_POST['email'] ?? ''));
    $matricule = trim((string) ($_GET['matricule'] ?? $_POST['matricule'] ?? ''));

    $emailExists = false;
    $matriculeExists = false;

    if ($email !== '') {
        $stmt = $pdo->prepare('SELECT id FROM utilisateurs WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $emailExists = (bool) $stmt->fetchColumn();
    }

    if ($matricule !== '') {
        $stmt = $pdo->prepare('SELECT id FROM utilisateurs WHERE matricule = :matricule LIMIT 1');
        $stmt->execute([':matricule' => $matricule]);
        $matriculeExists = (bool) $stmt->fetchColumn();
    }

    echo json_encode([
        'ok' => true,
        'email_exists' => $emailExists,
        'matricule_exists' => $matriculeExists,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'message' => 'Erreur serveur lors de la vérification.',
    ], JSON_UNESCAPED_UNICODE);
}