<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$nomSession = trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? ''));
$emailSession = $_SESSION['email'] ?? '';

require_once __DIR__ . '/includes/header.php';
?>
<main class="container">
    <section class="page-header">
        <h1>Contact</h1>
        <p>Envoyez un message à l'administration de la bibliothèque universitaire.</p>
    </section>

    <section class="contact-section">
        <div id="contact-message" role="alert" aria-live="polite"></div>

        <form id="contact-form" method="post" action="/BiblioUniv/ajax/contact_submit.php" novalidate>
            <div class="form-group">
                <label for="contact-nom">Nom complet</label>
                <input
                    type="text"
                    id="contact-nom"
                    name="nom"
                    value="<?= htmlspecialchars($nomSession, ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="contact-email">Adresse e-mail</label>
                <input
                    type="email"
                    id="contact-email"
                    name="email"
                    value="<?= htmlspecialchars($emailSession, ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="contact-sujet">Sujet</label>
                <input
                    type="text"
                    id="contact-sujet"
                    name="sujet"
                    required
                >
            </div>

            <div class="form-group">
                <label for="contact-message-text">Message</label>
                <textarea
                    id="contact-message-text"
                    name="message"
                    rows="5"
                    required
                ></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Envoyer</button>
        </form>
    </section>
</main>
<?php
require_once __DIR__ . '/includes/Footer.php';
?>