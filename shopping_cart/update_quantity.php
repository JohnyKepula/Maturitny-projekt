<?php
// Načítanie databázového pripojenia
include_once '../inc/db.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    // Overenie, či je používateľ prihlásený a či sú prítomné potrebné údaje
    if (!isset($_SESSION['user_id']) || !isset($data['cart_item_id']) || !isset($data['quantity'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Neplatná požiadavka']);
        exit;
    }

    $user_id = intval($_SESSION['user_id']);
    $cart_item_id = intval($data['cart_item_id']);
    $quantity = intval($data['quantity']);

    // Overenie, či je požadované množstvo aspoň 1
    if ($quantity < 1) {
        http_response_code(400);
        echo json_encode(['error' => 'Množstvo musí byť aspoň 1']);
        exit;
    }

    // Načítanie ID obrázku a dostupného množstva pre položku v košíku
    $stmt = $conn->prepare("
        SELECT ci.image_id, i.image_quantity 
        FROM cart_items ci 
        JOIN images i ON ci.image_id = i.id 
        WHERE ci.id = ? AND ci.user_id = ?
    ");
    $stmt->bind_param("ii", $cart_item_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    // Ak položka v košíku nebola nájdená, vrátime chybové hlásenie
    if ($result->num_rows === 0) {
        http_response_code(404); 
        echo json_encode(['error' => 'Položka v košíku nebola nájdená']);
        exit;
    }

    $row = $result->fetch_assoc();
    $available_quantity = intval($row['image_quantity']);

    // Overenie, či požadované množstvo nepresahuje dostupné zásoby
    if ($quantity > $available_quantity) {
        http_response_code(400);
        echo json_encode(['error' => 'Požadované množstvo presahuje dostupné zásoby']);
        exit;
    }

    // Aktualizácia množstva položky v košíku pre daného používateľa
    $stmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE id = ? AND user_id = ?");
    $stmt->bind_param("iii", $quantity, $cart_item_id, $user_id);

    if ($stmt->execute()) {
        http_response_code(200);
        echo json_encode(['success' => 'Množstvo bolo aktualizované']);
    } else {
        http_response_code(500); 
        echo json_encode(['error' => 'Nepodarilo sa aktualizovať množstvo']);
    }
}
?>
