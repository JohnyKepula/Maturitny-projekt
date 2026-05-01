<?php
session_start();

// Načítanie databázového pripojenia a hlavičky stránky
include_once '../inc/db.php';
include_once '../inc/header.php';

//kontrola či je používateľ prihlásený
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    
    // Načítanie údajov z formulára
    $image_name = $_POST['image_name'];
    $image_author = $_POST['image_author'];
    $image_description = $_POST['image_description'];
    $image_price = $_POST['image_price'];
    $image_quantity = $_POST['image_quantity'];

    // Kontrola, či je súbor nahraný a či nedošlo k chybe pri nahrávaní
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $image_file = $_FILES['image_file'];
        
        // Nastavenie adresára, kam sa budú nahrávať súbory
        $upload_dir = '../gallery/uploads/';
        $file_name = basename($image_file['name']);
        $target_path = $upload_dir . $file_name;

        // Ak adresár neexistuje, vytvoríme ho s právami 0777
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        // Pokusíme sa presunúť nahratý súbor do cieľového adresára
        if (move_uploaded_file($image_file['tmp_name'], $target_path)) {
            $web_path = 'gallery/uploads/' . $file_name;

            // Príprava SQL dotazu pre vloženie údajov o obraze do databázy
            $stmt = $conn->prepare("
                INSERT INTO images (image_name, author, image_description, image_price, image_quantity, image_path, user_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("sssdisi", $image_name, $image_author, $image_description, $image_price, $image_quantity, $web_path, $user_id);

            if ($stmt->execute()) {
                echo "Obraz bol úspešne pridaný!";
                header("Location: ../gallery.php");
                exit;
            } else {
                echo "Error pri pridávaní do DB: " . $stmt->error;
            }

            $stmt->close();
        } else {
            echo "Error pri pridávaní súboru.";
        }
    } else {
        echo "Obraz sa nepodarilo pridať.";
    }
} else {
    echo "Nepovolený prístup.";
}
?>
