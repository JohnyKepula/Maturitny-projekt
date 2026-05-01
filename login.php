<?php
$pageTitle = "Prihláste Sa";
$pageDescription = "";
$pageName = "PRIHLÁSENIE";

include_once 'inc/header.php';

?>
<!-- Pridanie stylesheet a skriptov pre upozornenia -->
<link rel="stylesheet" href="css/alerts.css">
<script src="js/alerts.js"></script>

<section class="main-content">
    <div class="login-section">
        <?php if (isset($_GET['error'])): ?>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    // Zobraz chybové hlásenie pre nesprávne heslo alebo neexistujúce meno
                    <?php if ($_GET['error'] === 'invalid_password'): ?>
                        Alert('Neplatné heslo', 'Prosím skúste to znova.');
                    <?php elseif ($_GET['error'] === 'username_not_found'): ?>
                        Alert('Meno nie je registrované', 'Skontrolujte svoje meno a skúste znova.');
                    <?php endif; ?>
                });
            </script>
        <?php endif; ?>

        <?php if (isset($_GET['message'])): ?>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    // Zobraz upozornenie, že je potrebné sa prihlásiť
                    <?php if ($_GET['message'] === 'login_required'): ?>
                        Alert('Prihláste sa!', 'Prosím, prihláste sa, aby ste mohli vykonať túto akciu.');
                    <?php endif; ?>
                });
            </script>
        <?php endif; ?>

        <!-- Formular pre prihlasenie -->
        <form action="signup_login/login.inc.php" method="post">
            <label for="login-username">Meno:</label>
            <input type="text" id="login-username" name="login-username" required>

            <label for="login-password">Heslo:</label>
            <input type="password" id="login-password" name="login-password" required>

            <button type="submit">Prihlásiť sa</button>
        </form>
        <!-- Link na registráciu a reset hesla -->
        <p>Ak nemáte účet, <a href="signup.php">registrujte sa</a>.</p>
        <p><a href="password_reset.php">Zabudli ste heslo?</a></p>
    </div>
</section>

<?php include_once 'inc/footer.php'; ?>
</body>
