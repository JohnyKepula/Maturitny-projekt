<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Načítanie databázového pripojenia
include_once 'db.php';

// Inicializácia počítadla položiek v košíku na 0
$CountCartItems = 0;

// Ak je používateľ prihlásený, získame jeho ID a overíme existenciu v databáze
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];

    $userCheckQuery = "SELECT username FROM users WHERE id = $user_id";
    $userCheckResult = $conn->query($userCheckQuery);
    if (!$userCheckResult || $userCheckResult->num_rows == 0) {
        // Ak používateľ neexistuje, vymažeme session a presmerujeme na prihlásenie
        session_unset();
        session_destroy();
        header("Location: login.php");
        exit;
    }

    // Získanie celkového počtu položiek v košíku pre daného používateľa
    $cartQuery = "SELECT SUM(quantity) AS total_quantity FROM cart_items WHERE user_id = $user_id";
    $cartResult = $conn->query($cartQuery);
    if ($cartResult && $cartResult->num_rows > 0) {
        $cartRow = $cartResult->fetch_assoc();
        $CountCartItems = $cartRow['total_quantity'];
    }
}

// Generovanie používateľských možností v navigačnom menu (dropdown)
$userOptions = "";
if (isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
    $roleId = $_SESSION['role_id'] ?? 1;

    // Načítanie používateľského mena z databázy
    $selectQuery = "SELECT username FROM users WHERE id = $userId";
    $result = $conn->query($selectQuery);

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $username = $row['username'] ?? 'Unknown';

        // Generovanie  dropdown menu pomocou output buffering
        ob_start(); ?>
        <div class="dropdown">
            <span class="dropdown-trigger">
                <?php echo htmlspecialchars($username); ?> <i class="fas fa-caret-down"></i>
            </span>
            <div class="dropdown-content">
                <a href="account.php">Účet</a>
                <a href="image_upload.php">Pridať obraz</a>
                <a href="manage_post.php">Spravovať príspevky</a>
                <a href="password_reset.php">Resetovať heslo</a>
                <a href="signup_login/logout.php" class="btn-logout">Odhlásiť sa</a>
                <a href="signup_login/delete_account.php?action=delete" 
                onclick="return confirm('Naozaj chcete zmazať svoj účet? Táto akcia je nezvratná.')">Zmazať účet</a>
                <?php if ($roleId >= 2): // Moderátor ?>
                    <a href="manage_comments.php">Spravovať komentáre</a>
                <?php endif; ?>
                <?php if ($roleId == 3): // Admin ?>
                    <a href="manage_orders.php">Spravovať objednávky</a>
                    <a href="manage_users.php">Spravovať používateľov</a>
                <?php endif; ?>
            </div>
        </div>
        <?php
        $userOptions = ob_get_clean();
    } else {
        $userOptions = '<a href="account.php" class="navlink">ÚČET</a>';
    }
} else {
    $userOptions = '<a href="account.php" class="navlink">ÚČET</a>';
}
?>

<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <base href="/MATURITNY_PROJEKT/">
    <link rel="icon" href="images.inc/favicon.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/img.css">
    <script src="js/menu.js"></script>
    <link rel="stylesheet" href="css/comment_style.css">
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.7.1/css/all.css">
    <title>MOJA GALÉRIA | <?php echo isset($pageName) ? htmlspecialchars($pageName) : 'Default Title'; ?></title>
</head>
<body>
    <!-- Hlavička stránky -->
    <header class="head">
        <div class="container">
            <nav class="navbar">
                <!-- Logo a odkaz na domovskú stránku -->
                <a href="index.php"><img src="images.inc/logoxd.png" alt="Gallery Logo"></a>
                <div class="menucontainer">
                    <!-- Navigačné menu -->
                    <ul id="navbar-list">
                        <li><a href="index.php" class="navlink">DOMOV</a></li>
                        <li><a href="gallery.php" class="navlink">GALÉRIA</a></li>
                        <li><a href="contact.php" class="navlink">KONTAKT</a></li>
                        <li><a href="about.php" class="navlink">O NÁS</a></li>

                        <!-- Ikona pre nákupný košík s počtom položiek -->
                        <li>
                            <a href="cart.php" class="navlink">
                                <i class="fas fa-shopping-cart"></i>
                                <?php if ($CountCartItems > 0): ?>
                                    <span class="cart-count"><?php echo $CountCartItems; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>

                        <!-- Dropdown menu s možnosťami pre účet používateľa -->
                        <li>
                            <?php echo $userOptions; ?>
                        </li>
                    </ul>
                </div>
            </nav>
            <!-- Obsah hlavičky, napríklad nadpis a popis stránky -->
            <div class="headcontent">
                <h1><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) : 'Predvolený nadpis'; ?></h1>
                <p><?php echo isset($pageDescription) ? htmlspecialchars($pageDescription) : 'Predvolený popis'; ?></p>
                
                <!-- Burger ikona pre mobilné zobrazenie menu -->
                <div class="burger-icon" onclick="toggleMenu()">
                    <i class="fas fa-bars"></i>
                </div>
            </div>
        </div>
    </header>                          
</body>
</html>
