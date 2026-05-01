<?php
// Spustenie session, potrebné pre ukladanie používateľských údajov.
session_start();

// Pripojenie databázy a autentifikačných skriptov.
include_once 'inc/db.php';
include_once 'inc/auth.php';

// Nastavenie premenných pre stránku.
$pageTitle = "Správa príspevkov";
$pageDescription = "";
$pageName = "SPRÁVA PRÍSPEVKOV";

// Vloženie hlavičky a overenie prípadného zákazu prístupu.
include_once 'inc/header.php';
include_once 'inc/banned.php';

// Overenie, či je používateľ prihlásený.
requireLogin();

// Získanie role a ID používateľa a príprava SQL dotazu.
$role_id = $_SESSION['role_id'];
$user_id = $_SESSION['user_id'];

$query = ($role_id >= 2) ? "SELECT * FROM images ORDER BY uploaded_at DESC" : "SELECT * FROM images WHERE user_id = $user_id ORDER BY uploaded_at DESC";
$result = $conn->query($query);

if (!$result) die("Chyba: " . $conn->error);
?>

<!-- Načítanie CSS a JavaScript súborov pre správu príspevkov a upozornenia -->
<link rel="stylesheet" href="css/manage_post.css">
<link rel="stylesheet" href="css/alerts.css">
<script src="js/alerts.js"></script>

<section class="main-content">
    <div class="manage-posts-section">
        <div class="posts-table">
            <?php if ($result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Názov</th>
                            <th>Popis</th>
                            <th>Cena</th>
                            <th>Cesta</th>
                            <th>Nahrané</th>
                            <th>Množstvo</th>
                            <th>Akcie</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- výpis dát z databázy do tabuľky -->
                        <?php while ($image = $result->fetch_assoc()): ?>
                            <tr id="row-<?= $image['id'] ?>">
                                <td>
                                    <input type="text" value="<?= htmlspecialchars($image['image_name']) ?>" id="name-<?= $image['id'] ?>">
                                </td>
                                <td>
                                    <textarea id="desc-<?= $image['id'] ?>"><?= htmlspecialchars($image['image_description']) ?></textarea>
                                </td>
                                <td>
                                    <input type="number" value="<?= $image['image_price'] ?>" id="price-<?= $image['id'] ?>" step="0.01">
                                </td>
                                <td>
                                    <a href="gallery/img.php?id=<?= $image['id'] ?>" target="_blank">Zobraziť</a>
                                </td>
                                <td>
                                    <?= $image['uploaded_at'] ?>
                                </td>
                                <td>
                                    <input type="number" value="<?= $image['image_quantity'] ?>" id="quantity-<?= $image['id'] ?>">
                                </td>
                                <td>
                                    <!-- Tlačidlá pre uloženie alebo vymazanie príspevku -->
                                    <button class="btn" onclick="updatePost(<?= $image['id'] ?>)">Uložiť</button>
                                    <a href="inc/posts/delete_post.php?id=<?= $image['id'] ?>" class="btn btn-danger" onclick="return confirm('Naozaj chcete odstrániť tento obrázok?');">Odstrániť</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php if (isset($_GET['message'])): ?>
                    <script>
                        // Zobrazenie upozornení na základe správy v URL.
                        document.addEventListener('DOMContentLoaded', function() {
                            <?php if ($_GET['message'] === 'post_deleted'): ?>
                            Alert('Úspech!', 'Obraz bol úspešne odstránený.');
                            <?php elseif ($_GET['message'] === 'post_deletion_failed'): ?>
                            Alert('Chyba!', 'Obraz sa nepodarilo odstrániť.');
                            <?php elseif ($_GET['message'] === 'access_denied'): ?>
                            Alert('Chyba!', 'Prístup bol zamietnutý.');
                            <?php elseif ($_GET['message'] === 'update_success'): ?>
                            Alert('Úspech!', 'Obraz bol aktualizovaný.');
                            <?php elseif ($_GET['message'] === 'update_failed'): ?>
                            Alert('Chyba!', 'Obraz sa nepodarilo aktualizovať.');
                            <?php endif; ?>
                        });
                    </script>
                <?php endif; ?>
                <?php if (isset($_GET['error'])): ?>
                    <script>
                        // Zobrazenie upozornení na základe chyby v URL.
                        document.addEventListener('DOMContentLoaded', function() {
                            <?php if ($_GET['error'] === 'id_missing'): ?>
                            Alert('Chyba!', 'Vyskytol sa problem pri získavaní ID.');
                            <?php elseif ($_GET['error'] === 'image_not_found'): ?>
                            Alert('Chyba!', 'Obraz neexistuje.');
                            <?php endif; ?>
                        });
                    </script>
                <?php endif; ?>
            <?php else: ?>
                <p>Žiadne obrazy na správu.</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
// Funkcia na aktualizáciu príspevku pomocou AJAX - odoslanie formulára bez obnovy stránky.
function updatePost(id) {
    let name = document.getElementById('name-' + id).value;
    let desc = document.getElementById('desc-' + id).value;
    let price = document.getElementById('price-' + id).value;
    let quantity = document.getElementById('quantity-' + id).value;

    let formData = new FormData();
    formData.append('id', id);
    formData.append('image_name', name);
    formData.append('image_description', desc);
    formData.append('image_price', price);
    formData.append('image_quantity', quantity);

    fetch('inc/posts/update_post.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        // Zobrazenie odpovede zo servera na aktualizáciu.
        alert(data);
    })
    .catch(error => console.error('Chyba:', error));
}
</script>

<?php include_once 'inc/footer.php'; ?>
