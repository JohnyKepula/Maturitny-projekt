<?php
// Nastavenie základných údajov stránky
$pageTitle = "Resetovanie Hesla";
$pageDescription = "Zabudli ste heslo?";
$pageName = "RESET HESLA";

include_once 'inc/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" type="text/css" href="css/style.css">
    <link rel="stylesheet" href="css/alerts.css">
    <script src="js/alerts.js"></script>
</head>
<body>
    <!-- Ak je v URL parameter 'message', zobrazí sa príslušné upozornenie -->
    <?php if (isset($_GET['message'])): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                <?php if ($_GET['message'] === 'email_sent'): ?>
                    Alert('Úspech!', 'Email na resetovanie hesla bol odoslaný.');
                <?php elseif ($_GET['message'] === 'reset_success'): ?>
                    Alert('Úspech!', 'Heslo bolo zmenené.');
                <?php elseif ($_GET['message'] === 'email_not_found'): ?>
                    Alert('Chyba!', 'Email nie je zaregistrovaný.');
                <?php endif; ?>
            });
        </script>
    <?php endif; ?>

    <!-- Sekcia pre resetovanie hesla -->
    <section class="signup-section">
        
        <!-- Formulár pre odoslanie žiadosti o reset hesla -->
        <form action="inc/reset_password/password_reset.inc.php" method="POST">
            <input type="hidden" name="action" value="request_reset">
            <label for="email">Váš email:</label>
            <input type="email" name="email" id="email" required>
            <button type="submit">Poslať resetovací kód</button>
        </form>
        
        <form action="inc/reset_password/password_reset.inc.php" method="POST">
            <input type="hidden" name="action" value="verify_reset">
            <label for="email">Váš email:</label>
            <input type="email" name="email" id="email" required>
            <label for="code">Resetovací kód:</label>
            <input type="text" name="reset_code" id="code" required>
            <label for="password">Nové heslo:</label>
            <input type="password" name="new_password" id="password" required>
            <button type="submit">Resetovať heslo</button>
        </form>
    </section>

    <?php include_once 'inc/footer.php'; ?>
</body>
</html>
