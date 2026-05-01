<?php
session_start();
include_once '../db.php';
include_once '../auth.php';

requireLogin();

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: ../../manage_post.php?error=id_missing');
    exit();
}

$imageId = $_GET['id'];

// Najprv načítame cestu k obrázku z databázy, aby sme vedeli, ktorý súbor odstrániť
$stmt = $conn->prepare("SELECT image_path FROM images WHERE id = ?");
$stmt->bind_param("i", $imageId);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $row = $result->fetch_assoc()) {
    
    // Získame cestu k obrázku uloženú v databáze
    $imagePath = $row['image_path'];

    // Predpokladáme, že $imagePath obsahuje relatívnu cestu, napr. "gallery/uploads/filename.jpg"
    // Sestavíme absolútnu cestu k súboru. Upraviť môžete podľa umiestnenia súboru.
    $filePath = realpath(__DIR__ . '/../../' . $imagePath);
    
    // Ak súbor existuje, odstránime ho
    if ($filePath && file_exists($filePath)) {
        unlink($filePath);
    }
}
$stmt->close();

// Teraz odstránime záznam z databázy
$stmt = $conn->prepare("DELETE FROM images WHERE id = ?");
$stmt->bind_param("i", $imageId);

if ($stmt->execute()) {
    header('Location: ../../manage_post.php?error=post_deleted');
    exit();
} else {
    header('Location: ../../manage_post.php?error=post_deletion_failed');
    exit();
}
$stmt->close();
?>
