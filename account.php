<?php
session_start();

// Pripojenie databázového súboru
include_once 'inc/db.php';

// Skontrolujeme, či je používateľ prihlásený (či je nastavené ID používateľa v session)
if (isset($_SESSION['user_id'])) {
    $userId = intval($_SESSION['user_id']);
    
    // Príprava SQL dotazu na načítanie údajov o účte vrátane názvu role
    $selectQuery = "SELECT u.username, u.email, u.created_at, r.role_name 
                    FROM users u
                    LEFT JOIN roles r ON u.role_id = r.id
                    WHERE u.id = $userId";

    $result = $conn->query($selectQuery);

    // Ak sú údaje nájdené, načítame ich; inak nastavíme predvolené hodnoty
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $username   = $row['username'];
        $email      = $row['email'];
        $created_at = date("d.m.Y", strtotime($row['created_at']));
        $roleName   = $row['role_name'];
    } else {
        $username   = "Neznáme meno";
        $email      = "Neznámy email";
        $created_at = "Neznámy dátum";
        $roleName   = "Neznáma rola";
    }

    // Nastavenie údajov stránky
    $pageTitle = "Váš Účet";
    $pageDescription = "";
    $pageName = "VÁŠ ÚČET";

    include_once 'inc/header.php';
?>

    <link rel="stylesheet" href="css/alerts.css">
    <script src="js/alerts.js"></script>

    <body>
        <!-- Sekcia s informáciami o účte -->
        <section class="account-info-section">
            <h2>Informácie o účte</h2>
            <p>Meno: <?php echo htmlspecialchars($username); ?></p>
            <p>Email: <?php echo htmlspecialchars($email); ?></p>
            <p>Dátum registrácie: <?php echo htmlspecialchars($created_at); ?></p>
            <p>Rola: <?php echo htmlspecialchars($roleName); ?></p>
        </section>
        <?php if (isset($_GET['error'])): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                <?php if ($_GET['error'] === 'username_or_email_exists'): ?>
                    Alert('Chyba registrácie', 'Používateľské meno alebo email už existuje. Prosím skúste iný.');
                <?php elseif ($_GET['error'] === 'unauthorized_access'): ?>
                    Alert('Chyba!', 'Nemáte oprávnenie na prístup k tejto stránke.');
                <?php endif; ?>
            });
        </script>
    <?php endif; ?>
        <?php include_once 'inc/footer.php'; ?>
    </body>

<?php
} else {
    // Ak používateľ nie je prihlásený, načítame prihlasovaciu stránku
    include_once 'login.php';
}
?>
