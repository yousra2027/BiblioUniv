<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

try {
    $email = trim((string) ($_GET['email'] ?? $_POST['email'] ?? ''));
    $matricule = trim((string) ($_GET['matricule'] ?? $_POST['matricule'] ?? ''));

    $emailNormalized = function_exists('mb_strtolower')
        ? mb_strtolower($email, 'UTF-8')
        : strtolower($email);

    $emailExists = false;
    $matriculeExists = false;
    $emailValid = true;

    if ($emailNormalized !== '') {
        if (!filter_var($emailNormalized, FILTER_VALIDATE_EMAIL)) {
            $emailValid = false;
        } else {
            $stmt = $pdo->prepare('SELECT id FROM utilisateurs WHERE LOWER(email) = :email LIMIT 1');
            $stmt->execute([':email' => $emailNormalized]);
            $emailExists = (bool) $stmt->fetchColumn();
        }
    }

    if ($matricule !== '') {
        $stmt = $pdo->prepare('SELECT id FROM utilisateurs WHERE matricule = :matricule LIMIT 1');
        $stmt->execute([':matricule' => $matricule]);
        $matriculeExists = (bool) $stmt->fetchColumn();
    }

    echo json_encode([
        'ok' => true,
        'email_valid' => $emailValid,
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