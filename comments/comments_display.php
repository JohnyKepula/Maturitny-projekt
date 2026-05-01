<?php
// Načítanie databázového pripojenia
include_once '../inc/db.php';

// Kontrola, či je premenná $img_id nastavená
// Ak $img_id nie je nastavená, nastavíme $picture_id na 0.
$picture_id = isset($img_id) ? $img_id : 0;

// Pripravíme SQL dotaz, ktorý načíta komentáre pre daný obrázok a zároveň získa používateľské meno autora komentára.
// Dotaz využíva INNER JOIN na spojenie tabuliek "comments" a "users" podľa user_id.
$stmt = $conn->prepare("
    SELECT comments.comment, users.username 
    FROM comments 
    INNER JOIN users ON comments.user_id = users.id 
    WHERE comments.picture_id = ? 
    ORDER BY comments.created_at DESC
");

$stmt->bind_param("i", $picture_id);
$stmt->execute();
$result = $stmt->get_result();

// Ak sú vrátené nejaké komentáre, prejdeme každý záznam a zobrazíme ho
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "<div class='comment'><strong>" . htmlspecialchars($row['username']) . "</strong>: " . htmlspecialchars($row['comment']) . "</div>";
    }
} else {
    echo "<p>Zatial neboli pridané žiadne komentáre.</p>";
}

$stmt->close();
?>
