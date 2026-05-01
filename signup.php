<?php
session_start();

// Nastavenie základných údajov stránky
$pageTitle = "Registrujte Sa";
$pageDescription = "";
$pageName = "REGISTRÁCIA";

// Zahrnutie hlavičky
include_once 'inc/header.php';

// Ak je používateľ prihlásený, presmerujeme ho na účet
if (isset($_SESSION['user_id'])) {
    header("Location: account.php");
    exit();
}
?>

<link rel="stylesheet" href="css/alerts.css">
<script src="js/alerts.js"></script>

<section class="main-content">
    <!-- Sekcia registrácie -->
    <div class="signup-section">
        <?php if (isset($_GET['error'])): ?>
            <script>
            // Zobrazenie chybovej hlášky pri neúspešnej registrácii
            document.addEventListener('DOMContentLoaded', function() {
                <?php if ($_GET['error'] === 'username_or_email_exists'): ?>
                    Alert('Chyba registrácie', 'Používateľské meno alebo email už existuje.');
                <?php endif; ?>
            });
            </script>
        <?php endif; ?>

        <!-- Formulár pre registráciu používateľa -->
        <form action="signup_login/signup.inc.php" method="post">
            <!-- Zadanie mena používateľa -->
            <label for="signup-username">Meno:</label>
            <input type="text" id="signup-username" name="signup-username" required>

            <!-- Zadanie emailovej adresy -->
            <label for="signup-email">Email:</label>
            <input type="text" id="signup-email" name="signup-email" required>

            <label for="signup-password">Heslo:</label>
            <input type="password" id="signup-password" name="signup-password" required>

            <button type="submit">Registrovať sa</button>
        </form>
        <p>Ak už máte účet, <a href="account.php">prihláste sa</a>.</p>
    </div>
</section>

<?php include_once 'inc/footer.php'; // Zahrnutie pätičky ?>
</body>
