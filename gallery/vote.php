<?php
session_start();

// Načítanie databázového pripojenia
include_once '../inc/db.php';

// Ak používateľ nie je prihlásený, presmerujeme ho na stránku účtu s hlásením, že je potrebné sa prihlásiť
if (!isset($_SESSION['user_id'])) {
    header('Location: ../account.php?error=login_required');
    exit();
}

include_once '../inc/banned.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $image_id = $_POST['image_id'];
    $vote_type = $_POST['vote_type'];

    if (in_array($vote_type, ['like', 'dislike'])) {
        // Skontrolujeme, či používateľ už hlasoval pre daný obrázok
        $stmt = $conn->prepare("SELECT id FROM image_votes WHERE user_id = ? AND image_id = ?");
        $stmt->bind_param("ii", $user_id, $image_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            // Ak používateľ už hlasoval, aktualizujeme jeho hlas
            $stmt = $conn->prepare("UPDATE image_votes SET vote_type = ? WHERE user_id = ? AND image_id = ?");
            $stmt->bind_param("sii", $vote_type, $user_id, $image_id);
        } else {
            // Ak používateľ ešte nehlasoval, vložíme nový záznam do tabuľky hlasov
            $stmt = $conn->prepare("INSERT INTO image_votes (user_id, image_id, vote_type) VALUES (?, ?, ?)");
            $stmt->bind_param("iis", $user_id, $image_id, $vote_type);
        }

        $stmt->execute();
        $stmt->close();
    }
}

header("Location: " . $_SERVER['HTTP_REFERER']);
exit();
?>
