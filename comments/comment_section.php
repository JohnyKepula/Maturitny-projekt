<?php
// Načítanie databázového pripojenia
include_once '../inc/db.php';
?>

<!-- Sekcia pre zobrazenie komentárov -->
<div class="comments-display">
    <h3>Komentáre:</h3>
    <?php include_once 'comments_display.php'; ?>
</div>

<?php
// Skontrolujeme, či je používateľ prihlásený
if (!empty($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];

    // Pripravíme dotaz na zistenie, či je používateľ zabanovaný
    $statusStmt = $conn->prepare("SELECT banned FROM users WHERE id = ?");
    $statusStmt->bind_param("i", $userId);
    $statusStmt->execute();
    $user = $statusStmt->get_result()->fetch_assoc();

    // Ak je používateľ zabanovaný, zobrazíme informáciu že komentáre nepridá inak zobrazíme formulár pre pridanie komentára
    if ($user['banned'] ?? 0) {
        echo "<p>Ste zabanovaný, nemôžete pridávať komentáre.</p>";
    } else {
        ?>
        <div class="comment-section">
            <h2>Pridajte komentár:</h2>
            <form action="/PROJEKT/comments/add_comment.php" method="post">
                <input type="hidden" name="picture_id" value="<?= htmlspecialchars($img_id) ?>">
                <textarea name="comment" rows="4" placeholder="Pridajte komentár..." required></textarea><br>
                <button type="submit">Pridať komentár</button>
            </form>
        </div>
        <?php
    }
} else {
    // Ak používateľ nie je prihlásený, zobrazíme odkaz na prihlásenie
    echo '<p>Musíte byť <a href="/PROJEKT/login.php">prihlásený</a> pre pridanie komentára.</p>';
}
?>
