<?php
session_start();

// Načítanie databázového pripojenia
include_once '../inc/db.php';

// Ak nie je poslaný parameter "cart_item_id", presmerujeme používateľa na stránku košíka
if (!isset($_POST['cart_item_id'])) {
    header("Location: cart.php");
    exit;
}

// Získanie ID položky v košíku a pretypovanie na celé číslo
$cart_item_id = intval($_POST['cart_item_id']);

// Overenie, či je používateľ prihlásený
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];

    // Príprava SQL dotazu na vymazanie položky z košíka, ktorá patrí danému používateľovi
    $stmt = $conn->prepare("DELETE FROM cart_items WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $cart_item_id, $user_id);
    $stmt->execute();
    $stmt->close();
}
header("Location: ../cart.php");
exit;
?>
