<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['ok' => false, 'message' => 'Méthode non autorisée.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $nom = trim((string) ($_POST['nom'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $sujet = trim((string) ($_POST['sujet'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));

    var_dump($_POST);
    exit;

    if ($nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) ||  $sujet === '' || $message === '') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'message' => 'Veuillez remplir tous les champs avec un e-mail valide.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO messages (nom, email, sujet, message, date_envoi, lu)
         VALUES (:nom, :email, :sujet, :message, NOW(), 0)'
    );
    $stmt->execute([
        ':nom' => $nom,
        ':email' => $email,
        ':sujet' => $sujet,
        ':message' => $message,
    ]);

    echo json_encode(['ok' => true, 'message' => 'Message envoyé avec succès.'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Erreur serveur lors de l\’envoi.'], JSON_UNESCAPED_UNICODE);
}