<?php
session_start();

// Načítanie databázového pripojenia a autentifikácie
include_once '../inc/db.php';
include_once '../inc/auth.php';

// Spracovanie POST požiadavky len ak je používateľ prihlásený a komentár nie je prázdny
if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($_SESSION['user_id']) && !empty($_POST['comment'])) {
    $user_id = $_SESSION['user_id'];
    $picture_id = $_POST['picture_id'];
    $comment = trim($_POST['comment']);

    // Príprava SQL dotazu pre vloženie komentára do tabuľky 'comments'
    $stmt = $conn->prepare("INSERT INTO comments (user_id, picture_id, comment) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $user_id, $picture_id, $comment);
    $stmt->execute();

    $stmt->close();
    $conn->close();
}

// Presmerovanie používateľa späť na predchádzajúcu stránku, ak je nastavený HTTP_REFERER, inak na index.php
header("Location: " . ($_SERVER["HTTP_REFERER"] ?? '../index.php'));
exit();
?>
