<?php
session_start();
include_once 'inc/db.php';
include_once 'inc/auth.php';

requireLogin();

include_once 'inc/banned.php';

// Nastavenie údajov stránky
$pageTitle = "Pridať obraz";
$pageDescription = "";
$pageName = "PRIDAŤ OBRAZ";

include_once 'inc/header.php';
?>
<section class="main-content">
    <div class="image-upload-section">
        <!-- Formular pre pridanie nového obrazu -->
        <form action="gallery/image_upload.inc.php" method="POST" enctype="multipart/form-data">

            <label for="image_name">Názov obrazu:</label>
            <input type="text" id="image_name" name="image_name" required>

            <label for="image_author">Autor obrazu:</label>
            <input type="text" id="image_author" name="image_author" required>

            <label for="image_description">Popis obrazu:</label>
            <textarea id="image_description" name="image_description" rows="4" required></textarea>

            <label for="image_price">Cena (v €):</label>
            <input type="number" id="image_price" name="image_price" step="0.01" min="0" required>

            <label for="image_quantity">Počet obrazov:</label>
            <input type="number" id="image_quantity" name="image_quantity" min="1" required>

            <label for="image_file">Vybrať obraz:</label>
            <input type="file" id="image_file" name="image_file" accept="image/*" required>

            <button type="submit">Pridať</button>
        </form>
    </div>
</section>
<?php include_once 'inc/footer.php'; ?>
</body>
