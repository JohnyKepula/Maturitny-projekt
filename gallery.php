<?php
// Nastavenie údajov stránky
$pageTitle = "Naše obrazy";
$pageDescription = "";
$pageName = "GALÉRIA";

// Vloženie hlavičky stránky, databázy a konfiguračného súboru
include_once 'inc/header.php';

$searchTerm = $_GET['search'] ?? '';
$filterAuthor = $_GET['filter_author'] ?? '';
$filterName = $_GET['filter_name'] ?? '';

// Príprava SQL dotazu pre získanie obrazov s možnosťou filtrovania a sčítania hlasov
$selectQuery = "
    SELECT 
        images.*, 
        images.author,  -- Používa sa stĺpec 'author' z tabuľky images
        COALESCE(SUM(vote_type = 'like'), 0) AS likes,
        COALESCE(SUM(vote_type = 'dislike'), 0) AS dislikes
    FROM images
    LEFT JOIN image_votes ON images.id = image_votes.image_id
    WHERE (images.image_name LIKE ? OR images.author LIKE ?)
";

// Pole parametrov pre vkladanie do dotazu (LIKE výraz pre vyhľadávanie)
$queryParams = ["%$searchTerm%", "%$searchTerm%"];

// Ak je zvolený filter podľa autora, pridá sa dodatočná podmienka
if (!empty($filterAuthor)) {
    $selectQuery .= " AND images.author = ?";
    $queryParams[] = $filterAuthor;
}

// Ak je zvolený filter podľa názvu, pridá sa dodatočná podmienka
if (!empty($filterName)) {
    $selectQuery .= " AND images.image_name LIKE ?";
    $queryParams[] = "%$filterName%";
}

$selectQuery .= " GROUP BY images.id";

$stmt = $conn->prepare($selectQuery);
$stmt->execute($queryParams);
$result = $stmt->get_result();
?>

<link rel="stylesheet" href="css/gallery.css">
<link rel="stylesheet" href="css/alerts.css">
<script src="js/alerts.js"></script>

<section class="main-content">
    <?php if (isset($_GET['message'])): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                <?php if ($_GET['message'] === 'order_success'): ?>
                Alert('Ďakujeme za nákup!', 'Platba prebehla úspešne, bol Vám zaslaný email o potvrdení objednávky.');
                <?php endif; ?>
            });
        </script>
    <?php endif; ?>
    <section class="gallery">
        <div class="container">
            <div class="search-bar">
                <form method="GET" action="gallery.php">
                    <input 
                        type="search" 
                        name="filter_name" 
                        placeholder="Filterovať podľa názvu"
                        value="<?php echo htmlspecialchars($filterName); ?>"
                    />
                    <select name="filter_author">
                        <option value="">Všetci Autori</option>
                        <?php
                        $authorQuery = "SELECT DISTINCT author FROM images WHERE author IS NOT NULL";
                        $authors = $conn->query($authorQuery);
                        while ($author = $authors->fetch_assoc()) {
                            $selected = ($filterAuthor === $author['author']) ? 'selected' : '';
                            echo "<option value='" . htmlspecialchars($author['author']) . "' $selected>" . htmlspecialchars($author['author']) . "</option>";
                        }
                        ?>
                    </select>

                    <!-- Tlačidlá na spustenie vyhľadávania alebo vymazanie filtra -->
                    <button type="submit">Hľadať</button>
                    <a href="gallery.php" class="clear-button">Odstrániť filter</a>
                </form>
            </div>

            <!-- Zobrazenie galérie obrazov -->
            <div class="imagegallery">
                <?php
                if ($result->num_rows > 0) {
                    // Pre každý obraz načítaný z databázy vytvoríme "kartu"
                    while ($row = $result->fetch_assoc()) {
                        $likeCount = $row['likes'];
                        $dislikeCount = $row['dislikes'];
                        $imagePath = $row['image_path'];
                        $imgDetailsPath = "gallery/img.php?id=" . $row['id'];
                        $availableQuantity = $row['image_quantity'];
                
                        echo "<a href='" . htmlspecialchars($imgDetailsPath) . "' class='card'>";
                        echo "    <div class='galleryimgholder'>";
                        echo "        <img class='galleryimg' src='" . htmlspecialchars($imagePath) . "' alt='" . htmlspecialchars($row['image_name']) . "'>";
                        echo "    </div>";
                        echo "    <div class='vote-summary'>";
                        echo "        Páči sa mi: $likeCount, Nepáči sa mi: $dislikeCount";
                        echo "    </div>";
                        echo "    <div class='card-content'>";
                        echo "        <p class='description'>" . htmlspecialchars($row['image_name']) . "</p>";
                        echo "        <p class='author'>Autor: " . htmlspecialchars($row['author'] ?? 'Neznámy autor') . "</p>";
                        echo "        <p class='price'>Cena: €" . number_format($row['image_price'], 2) . "</p>";
                        echo "        <p class='quantity'>Dostupné: $availableQuantity</p>";
                        echo "    </div>";
                        echo "</a>";
                    }
                } else {
                    echo "<p>Neboli nájdené žiadne obrazy.</p>";
                }
                ?>
            </div>
        </div>
    </section>
</section>
<?php include_once 'inc/footer.php'; ?>
</body>
