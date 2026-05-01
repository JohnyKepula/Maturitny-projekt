<?php
// Načítanie databázy a súboru s autentifikáciou
include_once '../inc/db.php';
include_once '../inc/auth.php';

// Použitie PHPMailer knižnice
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Načítanie potrebných súborov PHPMailer
require '../phpmailer/src/Exception.php';
require '../phpmailer/src/PHPMailer.php';
require '../phpmailer/src/SMTP.php';

// Spustenie session a overenie, či je používateľ prihlásený
session_start();
requireLogin();

// Získanie ID aktuálne prihláseného používateľa
$user_id = $_SESSION['user_id'];
$query = "
    SELECT ci.image_id, ci.quantity AS cart_quantity, i.image_price, i.image_quantity AS available_quantity 
    FROM cart_items ci
    JOIN images i ON ci.image_id = i.id
    WHERE ci.user_id = $user_id
";
$result = $conn->query($query);

if ($result->num_rows === 0) {
    header('Location: ../cart.php?message=cart_empty');
    exit();
}

$total_price = 0;
$cart_items = [];
$unavailable_items = [];
$updated_items = [];

// Prechádzame všetky položky v košíku
while ($row = $result->fetch_assoc()) {
    $cartQuantity = $row['cart_quantity'];
    $imagePrice = $row['image_price'];
    $availableQuantity = $row['available_quantity'];

    // Overíme, či je požadované množstvo dostupné
    if ($availableQuantity === 0) {
        $unavailable_items[] = $row['image_id'];
        continue;
    }

    if ($cartQuantity > $availableQuantity) {
        $updated_items[] = [
            'image_id' => $row['image_id'],
            'new_quantity' => $availableQuantity
        ];
        $cartQuantity = $availableQuantity;
    }

    // Vypočítame medzisúčet a pripočítame k celkovej cene
    $total_price += $cartQuantity * $imagePrice;

    // Uložíme údaje o položke pre ďalšie spracovanie
    $cart_items[] = [
        'image_id' => $row['image_id'],
        'quantity' => $cartQuantity,
        'price' => $imagePrice,
        'available_quantity' => $availableQuantity
    ];
}

// Ak sú nejaké nedostupné položky, odstránime ich z košíka a presmerujeme späť s chybovým hlásením
if (!empty($unavailable_items)) {
    $stmt = $conn->prepare("DELETE FROM cart_items WHERE user_id = ? AND image_id = ?");
    foreach ($unavailable_items as $image_id) {
        $stmt->bind_param("ii", $user_id, $image_id);
        $stmt->execute();
    }
    $stmt->close();
    header('Location: ../cart.php?message=invalid_quantity');
    exit();
}

// Ak sú nejaké položky s upraveným množstvom, aktualizujeme ich v košíku a presmerujeme späť s chybovým hlásením
if (!empty($updated_items)) {
    $stmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE user_id = ? AND image_id = ?");
    foreach ($updated_items as $item) {
        $stmt->bind_param("iii", $item['new_quantity'], $user_id, $item['image_id']);
        $stmt->execute();
    }
    $stmt->close();
    header('Location: ../cart.php?message=quantity_updated');
    exit();
}

// Vloženie novej objednávky do tabuľky orders s celkovou cenou a stavom "pending"
$stmt = $conn->prepare("INSERT INTO orders (user_id, total_price, status) VALUES (?, ?, 'pending')");
$stmt->bind_param("id", $user_id, $total_price);
$stmt->execute();
$order_id = $stmt->insert_id;
$stmt->close();

// Vloženie jednotlivých položiek objednávky do tabuľky order_items a aktualizácia zásob
$stmt = $conn->prepare("INSERT INTO order_items (order_id, image_id, quantity, price) VALUES (?, ?, ?, ?)");
foreach ($cart_items as $item) {
    // Vloženie položky objednávky
    $stmt->bind_param("iiid", $order_id, $item['image_id'], $item['quantity'], $item['price']);
    $stmt->execute();

    // Výpočet nového množstva na sklade: dostupné množstvo mínus objednané množstvo
    $newQuantity = $item['available_quantity'] - $item['quantity'];

    // Aktualizácia zásob v tabuľke images pre daný obrázok
    $updateStockStmt = $conn->prepare("UPDATE images SET image_quantity = ? WHERE id = ?");
    $updateStockStmt->bind_param("ii", $newQuantity, $item['image_id']);
    $updateStockStmt->execute();
    $updateStockStmt->close();
}
$stmt->close();

// Vymazanie všetkých položiek z košíka pre daného používateľa
$stmt = $conn->prepare("DELETE FROM cart_items WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->close();

// Načítanie údajov používateľa pre notifikačný email
$query = "SELECT username, email FROM users WHERE id = $user_id";
$result = $conn->query($query);
$user = $result->fetch_assoc();
$username = $user['username'];
$user_email = $user['email'];

// Načítanie emailovej šablóny a nahradenie placeholderov reálnymi údajmi
$emailTemplate = file_get_contents('../inc/email/email_checkout.html');
$emailContent = str_replace(
    ['{{username}}', '{{order_id}}', '{{total_price}}'],
    [$username, $order_id, number_format($total_price, 2)],
    $emailTemplate
);

// Odoslanie notifikačného emailu pomocou PHPMailer
$mail = new PHPMailer(true);
try {
    $mail->CharSet = PHPMailer::CHARSET_UTF8;
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'mojagaleria00@gmail.com';
    $mail->Password = 'zppu otep ifsu xhqn';
    $mail->SMTPSecure = 'tls';
    $mail->Port = 587;

    $mail->setFrom('mojagaleria00@gmail.com', 'Moja Galéria');
    $mail->addAddress($user_email);

    $mail->isHTML(true);
    $mail->Subject = 'Potvrdenie objednávky';
    $mail->Body = $emailContent;

    $mail->send();
} catch (Exception $e) {
    error_log("Email sa nepodarilo odoslať. Chyba: {$mail->ErrorInfo}");
}

// Informácia pre používateľa a presmerovanie na stránku galérie

header('Location: ../gallery.php?message=order_success');
exit;
?>
