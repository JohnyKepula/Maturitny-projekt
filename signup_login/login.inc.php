<?php
session_start();

// Načítanie súboru pre pripojenie k databáze
include_once '../inc/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['login-username']);
    $password = trim($_POST['login-password']);

    // Overenie, či sú obidve polia vyplnené
    if (!empty($username) && !empty($password)) {
        // Príprava SQL dotazu na získanie používateľa podľa používateľského mena
        $stmt = $conn->prepare("SELECT id, password, role_id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        // Ak sa našiel aspoň jeden záznam
        if ($result && $result->num_rows > 0) {
            // Načítanie údajov používateľa
            $row = $result->fetch_assoc();
            $hashedPassword = $row['password'];
            $userId = $row['id'];
            $roleId = $row['role_id'];

            // Overenie, či zadané heslo zodpovedá zahashovanému heslu v databáze
            if (password_verify($password, $hashedPassword)) {
                // Ak je heslo správne, uložíme používateľské ID a rolu do session
                $_SESSION['user_id'] = $userId;
                $_SESSION['role_id'] = $roleId;
                header("Location: ../account.php");
                exit;
            } else {
                header("Location: ../account.php?error=invalid_password");
                exit;
            }
        } else {
            header("Location: ../account.php?error=username_not_found");
            exit;
        }
    } else {
        header("Location: ../account.php?error=missing_fields");
        exit;
    }
} else {
    header("Location: ../account.php");
    exit;
}
?>
