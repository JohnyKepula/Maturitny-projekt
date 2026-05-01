<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Skontrolujeme, či je v URL parameter "action" nastavený na hodnotu "delete"
if (isset($_GET['action']) && $_GET['action'] === 'delete') {

    // Nastavenie pripojenia s databázou
    include_once '../inc/db.php';

    // Skontrolujeme, či je používateľ prihlásený (nastavené 'user_id' v session)
    if (isset($_SESSION['user_id'])) {
        $userId = $_SESSION['user_id'];

        // Príprava SQL dotazu pre vymazanie účtu používateľa s daným ID
        $deleteQuery = $conn->prepare("DELETE FROM users WHERE id = ?");
        $deleteQuery->bind_param("i", $userId);

        // Ak sa dotaz vykoná úspešne, vymažeme session a presmerujeme používateľa
        if ($deleteQuery->execute()) {
            session_unset();
            session_destroy();

            header("Location: ../account.php");
            exit;
        } else {
            echo "Error deleting account: " . $deleteQuery->error;
        }

        $deleteQuery->close();
    } else {
        echo "Nieste prihlásený!";
    }

    $conn->close();
} else {
    header("Location: ../account.php");
    exit;
}
?>
