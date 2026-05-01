<?php
if (isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
    
    // Pripravíme SQL dotaz na zistenie, či je používateľ zablokovaný (banned = 1)
    $statusQuery = "SELECT banned FROM users WHERE id = ?";
    $statusStmt = $conn->prepare($statusQuery);
    $statusStmt->bind_param("i", $userId);
    $statusStmt->execute();
    $statusResult = $statusStmt->get_result();
    $user = $statusResult->fetch_assoc();

    // Ak používateľ existuje a je zablokovaný, presmerujeme ho na stránku kontaktu s parametrom banned=true
    if ($user && $user['banned'] == 1) {
        header("Location: /MATURITNY_PROJEKT/contact.php?banned=true");
        exit;
    }
}
?>
