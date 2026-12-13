</main>
<footer class="site-footer">
    <div class="container">
        <span>© <?= date('Y') ?> AutoPrestige — Concession automobile</span>
    </div>
</footer>
<div class="chatbot"
     data-reprendre-commande="<?= isset($_SESSION['chatbot_order']) && is_array($_SESSION['chatbot_order']) ? '1' : '0' ?>">
    <section id="chatbot-panel" class="chatbot-panel" aria-label="Assistant AutoPrestige" hidden>
        <div class="chatbot-header">
            <div>
                <strong>Assistant AutoPrestige</strong>
                <small>Questions générales à Gemini · ne saisissez pas de données sensibles</small>
            </div>
            <button type="button" class="chatbot-close" id="chatbot-close" aria-label="Fermer le chat">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <div id="chatbot-messages" class="chatbot-messages" aria-live="polite">
            <p class="chatbot-message chatbot-answer">Bonjour ! Comment puis-je vous aider ? Essayez « commande », « paiement » ou « essai ».</p>
        </div>
        <form id="chatbot-form" class="chatbot-form">
            <input id="chatbot-csrf-token" type="hidden" value="<?= e(csrf_token()) ?>">
            <label for="chatbot-input" class="visually-hidden">Votre question</label>
            <input id="chatbot-input" type="text" class="form-control" maxlength="1000"
                   placeholder="Écrivez votre question…" autocomplete="off" required>
            <button type="submit" class="btn btn-accent" aria-label="Envoyer">
                <i class="bi bi-send"></i>
            </button>
        </form>
    </section>
    <button type="button" id="chatbot-toggle" class="chatbot-toggle"
            aria-expanded="false" aria-controls="chatbot-panel" aria-label="Ouvrir le chatbot">
        <i class="bi bi-chat-dots-fill"></i>
    </button>
</div>
<script src="assets/bootstrap/bootstrap.bundle.min.js"></script>
<script src="assets/js/chatbot.js"></script>
</body>
</html>
