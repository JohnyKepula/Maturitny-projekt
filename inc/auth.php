<?php
// Funkcia requireLogin zabezpečí, že používateľ je prihlásený.
// Ak nie je prihlásený, presmeruje ho na stránku login.php s príslušným hlásením.
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php?message=login_required');
        exit();
    }
}

// Funkcia requireModerator zabezpečí, že používateľ má oprávnenie moderátora alebo vyššie.
// V tomto kóde sa kontroluje, či je hodnota role_id nastavená a či je aspoň 2.
function requireModerator() {
    if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] < 2) {
        header("Location: account.php?error=unauthorized_access");
        exit;
    }
}

// Funkcia requireAdmin zabezpečí, že používateľ má administrátorské oprávnenia alebo vyššie.
// V tomto kóde sa kontroluje, či je hodnota role_id nastavená a či je aspoň 3.
function requireAdmin() {
    if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] < 3) {
        header("Location: account.php?error=unauthorized_access");
        exit;
    }
}
?>
