<?php
session_start();

// Načítanie databázového pripojenia a autentifikačných funkcií
include_once '../db.php';
include_once '../auth.php';

requireModerator();

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: ../../manage_comments.php?error=id_required');
    exit();
}

$comment_id = $_GET['id'];

// Pripravíme SQL dotaz na vymazanie komentára s daným ID
$query = "DELETE FROM comments WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $comment_id);

if ($stmt->execute()) {
    header('Location: ../../manage_comments.php?error=comment_deletion_success');
    exit();
} else {
    header('Location: ../../manage_comments.php?error=comment_delete_failed');
    exit();
}
?>
