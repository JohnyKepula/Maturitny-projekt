<?php
// Načítanie databázového pripojenia
include_once '../inc/db.php';

session_start();

// Ak používateľ nie je prihlásený, presmerujeme ho na stránku s obrazom s chybovým hlásením
if (!isset($_SESSION['user_id'])) {
    $image_id = isset($_POST['image_id']) ? $_POST['image_id'] : 0;
    header("Location: ../gallery/img.php?id=$image_id&error=login_required");
    exit();
}

$user_id = $_SESSION['user_id'];
$image_id = $_POST['image_id'];
$quantity = $_POST['quantity'] ?? 1;

// Overenie dostupnosti obrazu v databáze
$query = "SELECT image_quantity FROM images WHERE id = $image_id";
$result = $conn->query($query);

// Ak obraz neexistuje, presmerujeme s chybovým hlásením "out_of_stock"
if ($result->num_rows === 0) {
    header("Location: ../gallery/img.php?id=$image_id&error=out_of_stock");
    exit();
}

// Načítame dostupné množstvo obrazu
$row = $result->fetch_assoc();
$availableQuantity = $row['image_quantity'];

// Ak požadované množstvo presahuje dostupné zásoby, presmerujeme s chybou
if ($quantity > $availableQuantity) {
    header("Location: ../gallery/img.php?id=$image_id&error=out_of_stock");
    exit();
}

// Skontrolujeme, či už v košíku existuje položka s týmto obrazom pre daného používateľa
$query = "SELECT id, quantity FROM cart_items WHERE user_id = $user_id AND image_id = $image_id";
$result = $conn->query($query);

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $currentCartQuantity = $row['quantity'];
    $newQuantity = $currentCartQuantity + $quantity;

    // Ak nové množstvo presahuje dostupné zásoby, presmerujeme s chybou
    if ($newQuantity > $availableQuantity) {
        header("Location: ../gallery/img.php?id=$image_id&error=out_of_stock");
        exit();
    }

    // Aktualizujeme množstvo položky v košíku
    $conn->query("UPDATE cart_items SET quantity = $newQuantity WHERE user_id = $user_id AND image_id = $image_id");
} else {
    // Ak položka v košíku ešte neexistuje, vložíme ju
    $conn->query("INSERT INTO cart_items (user_id, image_id, quantity) VALUES ($user_id, $image_id, $quantity)");
}

// Po úspešnom pridaní položky presmerujeme na stránku košíka
header("Location: ../cart.php");
exit();
?>
