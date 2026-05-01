<?php
session_start();

// Pripojenie databázy a autentifikačného súboru
include_once 'inc/db.php';
include_once 'inc/auth.php';

// Nastavenie údajov stránky
$pageTitle = "Správa komentárov";
$pageDescription = "";
$pageName = "SPRÁVA KOMENTÁROV";

include_once 'inc/header.php';

requireLogin();
requireModerator();

include_once 'inc/banned.php';

// SQL dotaz pre získanie komentárov s informáciami o komentujúcom používateľovi a prislúchajúcom obrázku
$query = "SELECT 
            comments.id AS comment_id, 
            comments.comment AS comment_text, 
            comments.created_at, 
            users.username AS commenter, 
            images.image_name 
          FROM comments
          JOIN users ON comments.user_id = users.id
          JOIN images ON comments.picture_id = images.id
          ORDER BY comments.created_at DESC";

$result = $conn->query($query);
if (!$result) {
    die("Chyba: " . $conn->error);
}
?>

<link rel="stylesheet" href="css/manage_comments.css">
<link rel="stylesheet" href="css/alerts.css">
<script src="js/alerts.js"></script>

<section class="main-content">
    <div class="manage-comments-section">
        <div class="comments-table">
            <?php if ($result->num_rows > 0): ?>
                <!-- Zobrazenie tabuľky s komentármi -->
                <table>
                    <thead>
                        <tr>
                            <th>Používateľ</th>
                            <th>Komentár</th>
                            <th>Obraz</th>
                            <th>Vytvorené</th>
                            <th>Akcie</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Pre každý komentár získaný z databázy vytvoríme riadok tabuľky
                        while ($comment = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= $comment['commenter'] ?></td>
                                <td><?= $comment['comment_text'] ?></td>
                                <td><?= $comment['image_name'] ?></td>
                                <td><?= $comment['created_at'] ?></td>
                                <td>
                                    <a href="inc/comments/delete_comment.php?id=<?= $comment['comment_id'] ?>" 
                                       class="btn btn-danger" 
                                       onclick="return confirm('Naozaj chcete tento komentár odstrániť?');">
                                       Odstrániť
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <!-- Správa, ak nie sú k dispozícii žiadne komentáre -->
                <p>Žiadne komentáre.</p>
            <?php endif; ?>
        </div>
    </div>
</section>

    <?php if (isset($_GET['error'])): ?>
        <script>
            // Po načítaní celej stránky sa vykoná nasledujúci kód
            document.addEventListener('DOMContentLoaded', function() {
                <?php if ($_GET['error'] === 'id_required'): ?>
                    Alert('Chyba!', 'Je potrebné ID komentára.');
                <?php elseif ($_GET['error'] === 'comment_delete_failed'): ?>
                    Alert('Chyba!', 'Komentár sa neporadilo odstrániť.');
                <?php endif; ?>
            });
        </script>
    <?php endif; ?>
    
    <?php if (isset($_GET['message'])): ?>
        <script>
            // Po načítaní celej stránky sa vykoná nasledujúci kód
            document.addEventListener('DOMContentLoaded', function() {
                <?php if ($_GET['message'] === 'comment_deletion_success'): ?>
                    Alert('Úspech!', 'Komentár bol úspešne odstránený.');
                <?php endif; ?>
            });
        </script>
    <?php endif; ?>

    <?php include_once 'inc/footer.php'; ?>
</body>

<?php 
$conn->close(); 
?>
