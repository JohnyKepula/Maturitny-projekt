<?php
session_start();
// Pripojenie databázy
include_once 'inc/db.php';
// Nastavenie údajov stránky
$pageTitle = "Moja Galéria";
$pageDescription = "stránka s obrazmi";
$pageName = "DOMOV";

// Načítanie hlavičky stránky
include_once 'inc/header.php';

/* Funkcia pre spracovanie nahrávania obrázka.
   Vytvorí priečinok, ak neexistuje, a uloží obrázok do zadaného priečinka.
*/
function handleImageUpload($file) {
    $dirUploads = "gallery/uploads/";
    $imgName = basename($file['name']);
    $targetFile = $dirUploads . $imgName;
    if (!is_dir($dirUploads)) { 
        mkdir($dirUploads, 0777, true);
    }
    // Presunutie nahratého súboru a vrátenie cesty, ak operácia uspela, inak prázdny reťazec
    return move_uploaded_file($file['tmp_name'], $targetFile) ? $targetFile : "";
}

/* Funkcia pre spracovanie segmentov textu.
   Ošetruje text, kontroluje nastavenie tučného písma, kurzívy a veľkosti písma, 
   a potom segmenty kóduje do JSON formátu.
*/
function handleSegments($segments, $conn) {
    $result = [];
    foreach ($segments as $idx => $txt) {
        $txt = $conn->real_escape_string($txt); // Ošetrenie vstupu proti SQL injekciám
        $bold = isset($_POST['segment_bold'][$idx]); // Kontrola, či má byť text tučný
        $italic = isset($_POST['segment_italic'][$idx]); // Kontrola, či má byť text kurzívou
        $fontSize = $_POST['segment_font_size'][$idx] ?? '16px'; // Nastavenie veľkosti písma, predvolene 16px
        if (trim($txt) !== "") { // Ak text nie je prázdny, pridá sa do výsledného poľa
            $result[] = [
                "text" => $txt,
                "bold" => $bold,
                "italic" => $italic,
                "font_size" => $fontSize
            ];
        }
    }
    // Vrátenie JSON kódovanej reprezentácie segmentov
    return json_encode($result, JSON_UNESCAPED_UNICODE);
}

/* Funkcia pre vykonanie SQL dotazu.
   užívateľ je presmerovaný, inak sa vypíše chybová hláška.
*/
function executeQuery($conn, $query, $successRedirect) {
    if ($conn->query($query) === TRUE) {
        header("Location: $successRedirect");
        exit();
    }
    echo "<p class='msg-error'>Chyba: " . $conn->error . "</p>";
}

// Kontrola oprávnenia - iba užívatelia s roly s hodnotením >= 2 môžu vykonávať akcie
if (isset($_SESSION['role_id']) && $_SESSION['role_id'] >= 2) {
    // Ak je zadaná požiadavka na vymazanie novinky
    if (isset($_POST['delete_news']) && !empty($_POST['news_id'])) {
        $newsId = $_POST['news_id'];
        $resultImage = $conn->query("SELECT news_image FROM news WHERE id = $newsId"); // Výber obrázka pre novinku
        if ($resultImage && $resultImage->num_rows > 0) {
            $imagePath = $resultImage->fetch_assoc()['news_image'];
            if (!empty($imagePath) && file_exists($imagePath)) { // Ak obrázok existuje, vymaže sa zo servera
                unlink($imagePath);
            }
        }
        // Vymazanie novinky z databázy
        executeQuery($conn, "DELETE FROM news WHERE id = $newsId", "index.php");
    }

    // Spracovanie formulára pre pridanie novej alebo úpravu existujúcej novinky
    if (isset($_POST['submit_new']) || isset($_POST['submit_edit'])) {
        $newsText = handleSegments($_POST['segment_text'], $conn); // Spracovanie textových segmentov
        $layoutVal = $_POST['layout']; // Získanie vybraného rozloženia obsahu
        $imagePath = "";
        // Ak bol nahraný obrázok a nedošlo k chybe, spracovanie nahratia obrázka
        if (!empty($_FILES['news_image']['name']) && $_FILES['news_image']['error'] == 0) {
            $imagePath = handleImageUpload($_FILES['news_image']);
        }
        // Ak ide o pridanie novej novinky
        if (isset($_POST['submit_new'])) {
            $sqlInsert = "INSERT INTO news (news_text, news_image, layout, created_at, type)
                          VALUES ('$newsText', '$imagePath', '$layoutVal', NOW(), 'normal')";
            executeQuery($conn, $sqlInsert, "index.php");
        } else { // Ak ide o úpravu existujúcej novinky
            $newsId = intval($_POST['news_id']);
            $imagePart = $imagePath ? ", news_image = '$imagePath'" : ""; // Pridanie časti pre obrázok, ak bol nahraný nový
            $sqlUpdate = "UPDATE news SET news_text = '$newsText', layout = '$layoutVal' $imagePart WHERE id = $newsId";
            executeQuery($conn, $sqlUpdate, "index.php");
        }
    }
}

// Výber hlavičkovej novinky (typ 'header') z databázy, limit na 1 záznam
$resultHeader = $conn->query("SELECT * FROM news WHERE type = 'header' LIMIT 1");
// Výber všetkých bežných noviniek (typ 'normal'), zoradených podľa dátumu zostupne
$resultAll = $conn->query("SELECT * FROM news WHERE type = 'normal' ORDER BY created_at DESC");
?>

<!-- Pripojenie CSS štýlov pre novinky -->
<link rel="stylesheet" href="css/news.css">

<body>

<?php if (isset($_SESSION['role_id']) && $_SESSION['role_id'] >= 2): ?>
    <!-- Tlačidlo pre zobrazenie formulára na pridanie novinky-->
    <div class="center">
        <button id="showAddFormBtn" onclick="toggleAddForm()">Pridať novinku</button>
    </div>
    <!-- Skrytý formulár pre pridanie novej novinky -->
    <div id="addNewsForm" style="display:none;">
        <form method="post" enctype="multipart/form-data" id="addForm">
            <div id="segmentContainer"></div> <!-- Kontajner pre dynamické pridávanie segmentov textu -->
            <button type="button" onclick="addSegment()">Pridať segment</button>
            <br><br>
            <label for="news_image">Obrázok:</label>
            <input type="file" name="news_image" id="news_image" accept="image/*" required>
            <br>
            <label for="layout">Vyberte rozloženie:</label>
            <select name="layout" id="layout">
                <option value="text_left">Text v ľavom stĺpci, obrázok v pravom</option>
                <option value="text_right">Obrázok v ľavom stĺpci, text v pravom</option>
            </select>
            <br>
            <button type="submit" name="submit_new">Pridať novinku</button>
            <button type="button" onclick="toggleAddForm()">Zavrieť</button>
        </form>
    </div>
<?php endif; ?>

<!-- Sekcia pre zobrazenie hlavičkovej novinky -->
<section class="btmcontent">
    <?php if ($resultHeader && $resultHeader->num_rows > 0): ?>
        <?php $row = $resultHeader->fetch_assoc(); ?>
        <?php $decodedSegments = json_decode($row['news_text'], true) ?: []; ?>
        <div class="news-item clearfix">
            <?php if ($row['layout'] === 'text_left'): ?>
                <!-- Rozloženie: text v ľavom stĺpci -->
                <div class="left-btm">
                    <?php foreach ($decodedSegments as $seg): ?>
                        <p style="font-weight:<?php echo !empty($seg['bold']) ? 'bold' : 'normal'; ?>; font-style:<?php echo !empty($seg['italic']) ? 'italic' : 'normal'; ?>; font-size:<?php echo $seg['font_size'] ?? '16px'; ?>; margin-bottom:5px;">
                            <?php echo htmlspecialchars($seg['text'], ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                    <?php endforeach; ?>
                </div>
                <!-- Rozloženie: obrázok v pravom stĺpci -->
                <div class="right-btm">
                    <img src="<?php echo htmlspecialchars($row['news_image'], ENT_QUOTES, 'UTF-8'); ?>" alt="Novinka">
                </div>
            <?php else: ?>
                <!-- Alternatívne rozloženie: obrázok v ľavom stĺpci -->
                <div class="left-btm">
                    <img src="<?php echo htmlspecialchars($row['news_image'], ENT_QUOTES, 'UTF-8'); ?>" alt="Novinka">
                </div>
                <!-- Text v pravom stĺpci -->
                <div class="right-btm">
                    <?php foreach ($decodedSegments as $seg): ?>
                        <p style="font-weight:<?php echo !empty($seg['bold']) ? 'bold' : 'normal'; ?>; font-style:<?php echo !empty($seg['italic']) ? 'italic' : 'normal'; ?>; font-size:<?php echo $seg['font_size'] ?? '16px'; ?>; margin-bottom:5px;">
                            <?php echo htmlspecialchars($seg['text'], ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if (isset($_SESSION['role_id']) && $_SESSION['role_id'] >= 2): ?>
                <!-- Administrátorské ovládacie prvky pre úpravu novinky -->
                <div class="admin-controls">
                    <button onclick="toggleEditForm(<?php echo $row['id']; ?>)">Upraviť</button>
                </div>
                <!-- Skrytý formulár pre úpravu existujúcej novinky -->
                <div class="editFormContainer" id="editForm<?php echo $row['id']; ?>" style="display:none;">
                    <h3>Upravovanie</h3>
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="news_id" value="<?php echo $row['id']; ?>">
                        <div class="editSegmentContainer">
                            <?php foreach ($decodedSegments as $i => $seg): ?>
                                <div class="segment">
                                    <h4>Segment <?php echo ($i + 1); ?></h4>
                                    <label>Text:</label>
                                    <textarea name="segment_text[]" required style="height:80px;"><?php echo htmlspecialchars($seg['text']); ?></textarea>
                                    <label>Tučné písmo:</label>
                                    <input type="checkbox" name="segment_bold[<?php echo $i; ?>]" <?php if (!empty($seg['bold'])) echo "checked"; ?>>
                                    <label>Kurzíva:</label>
                                    <input type="checkbox" name="segment_italic[<?php echo $i; ?>]" <?php if (!empty($seg['italic'])) echo "checked"; ?>>
                                    <label>Veľkosť písma:</label>
                                    <select name="segment_font_size[]">
                                        <option value="12px" <?php if (($seg['font_size'] ?? '') === '12px') echo "selected"; ?>>12px</option>
                                        <option value="14px" <?php if (($seg['font_size'] ?? '') === '14px') echo "selected"; ?>>14px</option>
                                        <option value="16px" <?php if (($seg['font_size'] ?? '') === '16px') echo "selected"; ?>>16px</option>
                                        <option value="18px" <?php if (($seg['font_size'] ?? '') === '18px') echo "selected"; ?>>18px</option>
                                        <option value="20px" <?php if (($seg['font_size'] ?? '') === '20px') echo "selected"; ?>>20px</option>
                                        <option value="24px" <?php if (($seg['font_size'] ?? '') === '24px') echo "selected"; ?>>24px</option>
                                    </select>
                                    <button type="button" class="remove-seg" onclick="this.parentNode.remove()">Odstrániť segment</button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" onclick="addEditSegment(this)">Pridať segment</button>
                        <br><br>
                        <label>Obrázok (nový, ak ho chcete zmeniť):</label>
                        <input type="file" name="news_image" accept="image/*">
                        <br>
                        <label>Rozloženie obsahu:</label>
                        <select name="layout">
                            <option value="text_left" <?php if ($row['layout'] === 'text_left') echo "selected"; ?>>Text v ľavom stĺpci, obrázok v pravom</option>
                            <option value="text_right" <?php if ($row['layout'] === 'text_right') echo "selected"; ?>>Obrázok v ľavom stĺpci, text v pravom</option>
                        </select>
                        <br>
                        <button type="submit" name="submit_edit">Uložiť</button>
                        <button type="button" onclick="toggleEditForm(<?php echo $row['id']; ?>)">Zavrieť</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <!-- Ak neexistuje žiadna hlavičková novinka, vypíše sa správa -->
        <p>Neboli pridané žiadne novinky.</p>
    <?php endif; ?>
</section>

<!-- Sekcia pre zobrazenie všetkých bežných noviniek -->
<section class="btmcontent" style="text-align: left;">
    <?php if ($resultAll && $resultAll->num_rows > 0): ?>
        <?php while ($row = $resultAll->fetch_assoc()): ?>
            <?php $decodedSegments = json_decode($row['news_text'], true) ?: []; ?>
            <div class="news-item clearfix">
                <?php if ($row['layout'] === 'text_left'): ?>
                    <!-- Rozloženie: text v ľavom stĺpci -->
                    <div class="left-btm">
                        <?php foreach ($decodedSegments as $seg): ?>
                            <p style="font-weight:<?php echo !empty($seg['bold']) ? 'bold' : 'normal'; ?>; font-style:<?php echo !empty($seg['italic']) ? 'italic' : 'normal'; ?>; font-size:<?php echo $seg['font_size'] ?? '16px'; ?>; margin-bottom:5px;">
                                <?php echo htmlspecialchars($seg['text'], ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                        <?php endforeach; ?>
                    </div>
                    <!-- Rozloženie: obrázok v pravom stĺpci -->
                    <div class="right-btm">
                        <img src="<?php echo htmlspecialchars($row['news_image'], ENT_QUOTES, 'UTF-8'); ?>" alt="Novinka">
                    </div>
                <?php else: ?>
                    <!-- Alternatívne rozloženie: obrázok v ľavom stĺpci -->
                    <div class="left-btm">
                        <img src="<?php echo htmlspecialchars($row['news_image'], ENT_QUOTES, 'UTF-8'); ?>" alt="Novinka">
                    </div>
                    <!-- Text v pravom stĺpci -->
                    <div class="right-btm">
                        <?php foreach ($decodedSegments as $seg): ?>
                            <p style="font-weight:<?php echo !empty($seg['bold']) ? 'bold' : 'normal'; ?>; font-style:<?php echo !empty($seg['italic']) ? 'italic' : 'normal'; ?>; font-size:<?php echo $seg['font_size'] ?? '16px'; ?>; margin-bottom:5px;">
                                <?php echo htmlspecialchars($seg['text'], ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if (isset($_SESSION['role_id']) && $_SESSION['role_id'] >= 2): ?>
                    <!-- ovládacie prvky pre úpravu a vymazanie novinky -->
                    <div class="admin-controls">
                        <button onclick="toggleEditForm(<?php echo $row['id']; ?>)">Upraviť</button>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="news_id" value="<?php echo $row['id']; ?>">
                            <button type="submit" name="delete_news" onclick="return confirm('Naozaj chcete odstrániť túto novinku?')">Odstrániť</button>
                        </form>
                    </div>
                    <!-- Skrytý formulár pre úpravu existujúcej novinky -->
                    <div class="editFormContainer" id="editForm<?php echo $row['id']; ?>" style="display:none;">
                        <h3>Upravovanie</h3>
                        <form method="post" enctype="multipart/form-data">
                            <input type="hidden" name="news_id" value="<?php echo $row['id']; ?>">
                            <div class="editSegmentContainer">
                                <?php foreach ($decodedSegments as $i => $seg): ?>
                                    <div class="segment">
                                        <h4>Segment <?php echo ($i + 1); ?></h4>
                                        <label>Text:</label>
                                        <textarea name="segment_text[]" required style="height:80px;"><?php echo htmlspecialchars($seg['text']); ?></textarea>
                                        <label>Tučné písmo:</label>
                                        <input type="checkbox" name="segment_bold[<?php echo $i; ?>]" <?php if (!empty($seg['bold'])) echo "checked"; ?>>
                                        <label>Kurzíva:</label>
                                        <input type="checkbox" name="segment_italic[<?php echo $i; ?>]" <?php if (!empty($seg['italic'])) echo "checked"; ?>>
                                        <label>Veľkosť písma:</label>
                                        <select name="segment_font_size[]">
                                            <option value="12px" <?php if (($seg['font_size'] ?? '') === '12px') echo "selected"; ?>>12px</option>
                                            <option value="14px" <?php if (($seg['font_size'] ?? '') === '14px') echo "selected"; ?>>14px</option>
                                            <option value="16px" <?php if (($seg['font_size'] ?? '') === '16px') echo "selected"; ?>>16px</option>
                                            <option value="18px" <?php if (($seg['font_size'] ?? '') === '18px') echo "selected"; ?>>18px</option>
                                            <option value="20px" <?php if (($seg['font_size'] ?? '') === '20px') echo "selected"; ?>>20px</option>
                                            <option value="24px" <?php if (($seg['font_size'] ?? '') === '24px') echo "selected"; ?>>24px</option>
                                        </select>
                                        <button type="button" class="remove-seg" onclick="this.parentNode.remove()">Odstrániť segment</button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" onclick="addEditSegment(this)">Pridať segment</button>
                            <br><br>
                            <label>Obrázok (nový, ak ho chcete zmeniť):</label>
                            <input type="file" name="news_image" accept="image/*">
                            <br>
                            <label>Rozloženie obsahu:</label>
                            <select name="layout">
                                <option value="text_left" <?php if ($row['layout'] === 'text_left') echo "selected"; ?>>Text v ľavom stĺpci, obrázok v pravom</option>
                                <option value="text_right" <?php if ($row['layout'] === 'text_right') echo "selected"; ?>>Obrázok v ľavom stĺpci, text v pravom</option>
                            </select>
                            <br>
                            <button type="submit" name="submit_edit">Uložiť</button>
                            <button type="button" onclick="toggleEditForm(<?php echo $row['id']; ?>)">Zavrieť</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <!-- Ak nie sú žiadne novinky, zobrazí sa správa -->
        <p>Neboli pridané žiadne novinky.</p>
    <?php endif; ?>
</section>

<?php include_once 'inc/footer.php'; ?>
<?php $conn->close(); ?>

<!-- Načítanie JavaScript súboru pre funkčnosť stránky -->
<script src="js/news.js"></script>
</body>
