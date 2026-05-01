<?php
session_start();

// Zahrnutie súborov pre pripojenie k databáze a autentifikáciu používateľa
include_once '../db.php';
include_once '../auth.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $imageId = $_POST['id'];                    
    $imageName = $_POST['image_name'];           
    $imageDescription = $_POST['image_description'];  
    $imagePrice = floatval($_POST['image_price']); 
    $imageQuantity = $_POST['image_quantity'];

    // Získanie ID vlastníka obrázku z databázy pre overenie oprávnení
    $query = "SELECT user_id FROM images WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $imageId);
    $stmt->execute();
    $result = $stmt->get_result();
    $image = $result->fetch_assoc();
    $stmt->close();

    // Ak obrázok neexistuje, ukončíme skript s chybovým hlásením
    if (!$image) {
        header('Location: ../../manage_post.php?error=image_not_found');
        exit();
    }

    // Overenie, či je aktuálny používateľ vlastníkom obrázku alebo má vyššie oprávnenia
    $userId = $_SESSION['user_id'];
    $userRole = $_SESSION['role_id'];
    if ($image['user_id'] != $userId && $userRole < 2) {
        header('Location: ../../manage_post.php?error=access_denied');
        exit();
    }

    // Príprava SQL dotazu pre aktualizáciu údajov obrázku
    $updateQuery = "UPDATE images SET image_name = ?, image_description = ?, image_price = ?, image_quantity = ? WHERE id = ?";
    $stmt = $conn->prepare($updateQuery);
    $stmt->bind_param("ssdii", $imageName, $imageDescription, $imagePrice, $imageQuantity, $imageId);

    // Vykonanie dotazu a zobrazenie správy o úspechu alebo chybe
    if ($stmt->execute()) {
        echo "Úspešne aktualizované!";
    } else {
        echo "Chyba pri aktualizácii.";
    }

    $stmt->close();
}
?>
