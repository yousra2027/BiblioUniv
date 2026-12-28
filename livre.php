<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

$baseUrl = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '/BiblioUniv';
$id = isset($_GET['id']) && ctype_digit((string) $_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header('Location: ' . $baseUrl . '/catalogue.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT
        l.id,
        l.titre,
        l.auteur,
        l.editeur,
        l.annee,
        l.isbn,
        l.resume,
        l.couverture,
        l.nb_exemplaires,
        l.nb_disponibles,
        c.nom AS categorie_nom
     FROM livres l
     LEFT JOIN categories c ON c.id = l.categorie_id
     WHERE l.id = :id
     LIMIT 1'
);
$stmt->execute([':id' => $id]);
$livre = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$livre) {
    header('Location: ' . $baseUrl . '/catalogue.php');
    exit;
}

$message = null;
$error = null;
$nbDisponibles = (int) ($livre['nb_disponibles'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reserver'])) {
    if (empty($_SESSION['user_id'])) {
        $error = 'Vous devez vous connecter pour réserver ce livre.';
    } elseif ($nbDisponibles <= 0) {
        $error = 'Ce livre est actuellement indisponible.';
    } else {
        $userId = (int) $_SESSION['user_id'];

        try {
            $check = $pdo->prepare(
                "SELECT id FROM reservations
                 WHERE utilisateur_id = :uid AND livre_id = :lid AND statut IN ('en_attente', 'validee')
                 LIMIT 1"
            );
            $check->execute([':uid' => $userId, ':lid' => $id]);

            if ($check->fetch()) {
                $error = 'Vous avez déjà réservé ce livre.';
            } else {
                $insert = $pdo->prepare(
                    "INSERT INTO reservations (utilisateur_id, livre_id, statut, date_reservation)
                     VALUES (:uid, :lid, 'en_attente', NOW())"
                );
                $insert->execute([':uid' => $userId, ':lid' => $id]);
                $message = 'Votre demande de réservation a été envoyée avec succès.';
            }
        } catch (Throwable $e) {
            $error = 'Erreur lors de la réservation. Vérifiez la structure de la table reservations.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';

$defaultCover = $baseUrl . '/assets/img/default-book.png';
$coverSrc = function_exists('getBookCoverUrl')
    ? getBookCoverUrl($livre['couverture'] ?? '')
    : $defaultCover;
?>

<section class="book-details">
    <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/catalogue.php" class="btn">← Retour au catalogue</a>

    <div class="book-cover-frame">
        <img
            src="<?= htmlspecialchars($coverSrc, ENT_QUOTES, 'UTF-8') ?>"
            alt="<?= htmlspecialchars((string) ($livre['titre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
            onerror="this.onerror=null;this.src='<?= htmlspecialchars($defaultCover, ENT_QUOTES, 'UTF-8') ?>';"
        >
    </div>
    <div class="book-info>
    <span class="badge"><?= htmlspecialchars((string) ($livre['categorie_nom'] ?? 'Général'), ENT_QUOTES, 'UTF-8') ?></span>
    <h1><?= htmlspecialchars((string) ($livre['titre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h1>
    <p class="author">Auteur : <?= htmlspecialchars((string) ($livre['auteur'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
    <p>Éditeur : <?= htmlspecialchars((string) ($livre['editeur'] ?? ''), ENT_QUOTES, 'UTF-8') ?> (<?= (int) ($livre['annee'] ?? 0) ?>)</p>
    <p>ISBN : <?= htmlspecialchars((string) ($livre['isbn'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
    <p class="desc"><?= nl2br(htmlspecialchars((string) ($livre['resume'] ?? 'Aucun résumé disponible.'), ENT_QUOTES, 'UTF-8')) ?></p>
    <p>Exemplaires disponibles : <strong><?= $nbDisponibles ?> / <?= (int) ($livre['nb_exemplaires'] ?? 0) ?></strong></p>

    <?php if ($message !== null): ?>
        <div class="alert alert-success"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($error !== null): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <form method="post">
        <button type="submit" name="reserver" class="btn btn-primary" <?= $nbDisponibles <= 0 ? 'disabled' : '' ?>>
            Réserver ce livre
        </button>
    </form>
    </div>
</section>

<?php require_once __DIR__ . '/includes/Footer.php'; ?>