<?php

// Spustenie session a načítanie databázového a konfiguračného súboru
session_start();
include_once '../inc/db.php';

?>

<link rel="stylesheet" href="../css/alerts.css">
<script src="../js/alerts.js"></script>

<?php

// Inicializácia predvolených hodnôt pre stránku a obraz
$pageTitle = "Obraz nenájdený";
$imageName = "Obraz nenájdený";
$pageDescription = "Neznámy autor";
$publisherName = "Neznámy autor";
$imageDescription = "";
$imgId = 0;
$likeCount = 0;
$dislikeCount = 0;

if (isset($_GET['id'])) {
    $imageId = $_GET['id'];

    $stmt = $conn->prepare(
        "SELECT images.*, users.username 
         FROM images 
         INNER JOIN users ON images.user_id = users.id 
         WHERE images.id = ?"
    );

    if ($stmt) {
        $stmt->bind_param("i", $imageId);
        $stmt->execute();
        $result = $stmt->get_result();

        // Ak sa obraz nájde, prepisujeme predvolené hodnoty získanými údajmi
        if ($result && $row = $result->fetch_assoc()) {
            $pageTitle = $row['image_name'];
            $imageName = $row['image_name'];
            $pageDescription = $row['author'];
            $publisherName = $row['username'];
            $imageDescription = $row['image_description'];
            $imagePath = $row['image_path'];
            $imgId = $row['id'];
            $pageName = $imageName;

            // Získavame počet hlasov pre "like" a "dislike" pre daný obraz
            $voteStmt = $conn->prepare("
                SELECT 
                    SUM(vote_type = 'like') AS likes,
                    SUM(vote_type = 'dislike') AS dislikes
                FROM image_votes
                WHERE image_id = ?
            ");
            $voteStmt->bind_param("i", $imgId);
            $voteStmt->execute();
            $voteResult = $voteStmt->get_result();
            $voteCounts = $voteResult->fetch_assoc();
            $likeCount = $voteCounts['likes'] ?? 0;
            $dislikeCount = $voteCounts['dislikes'] ?? 0;
            $voteStmt->close();
        }
        $stmt->close();
    }
}

include_once '../inc/header.php';
?>

<title><?php echo ($imageName); ?></title>
<body>
    <section class="content">
        <!-- Zobrazenie názvu obrazu a základných informácií -->
        <h1><?php echo $imageName; ?></h1>
        <p>Autor: <?php echo $pageDescription; ?></p>
        <p>Pridal: <?php echo $publisherName; ?></p>
        <p>Popis: <?php echo $imageDescription; ?></p>
        
        <?php if ($imagePath): ?>
            <div class="image-wrapper">
                <img src="<?php echo $imagePath; ?>" alt="<?php echo $imageName; ?>" class="gallery-image">
            </div>
        <?php endif; ?>

        <!-- Zobrazenie upozornení pomocou JavaScript, ak je v URL nastavený parameter error -->
        <?php if (isset($_GET['error'])): ?>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    <?php if ($_GET['error'] === 'login_required'): ?>
                        Alert('Prihláste sa', 'Prosím, prihláste sa, aby ste mohli pridať položky do košíka.');
                    <?php elseif ($_GET['error'] === 'out_of_stock'): ?>
                        Alert('Nie je možné pridať', 'Tento obraz nie je momentálne dostupný.');
                    <?php endif; ?>
                });
            </script>
        <?php endif; ?>

        <!-- Formulár pre pridanie obrazu do košíka -->
        <form method="post" action="shopping_cart/add_to_cart.php" style="text-align: center; margin-top: 10px;">
            <input type="hidden" name="image_id" value="<?php echo $imgId; ?>">
            <button type="submit" class="add-to-cart-btn">Pridať do košíka</button>
        </form>

        <!-- Sekcia pre komentáre, načítava sa z externého súboru -->
        <div class="comments-section">
            <?php
            $img_id = $imgId;
            include_once '../comments/comment_section.php';
            ?>
        </div>

        <!-- Zobrazenie hlasovacích tlačidiel pre like a dislike -->
        <div class="vote-buttons">
            <form action="gallery/vote.php" method="post" style="display: inline;">
                <input type="hidden" name="image_id" value="<?php echo $imgId; ?>">
                <input type="hidden" name="vote_type" value="like">
                <button type="submit">👍 Like (<?php echo $likeCount; ?>)</button>
            </form>
            <form action="gallery/vote.php" method="post" style="display: inline;">
                <input type="hidden" name="image_id" value="<?php echo $imgId; ?>">
                <input type="hidden" name="vote_type" value="dislike">
                <button type="submit">👎 Dislike (<?php echo $dislikeCount; ?>)</button>
            </form>
        </div>
    </section>

    <!-- Zahrnutie päty stránky -->
    <?php include_once '../inc/footer.php'?>
</body>
