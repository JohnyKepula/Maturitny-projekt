<?php
session_start();

// Načítanie súborov pre pripojenie k databáze a autentifikáciu
include_once 'inc/db.php';
include_once 'inc/auth.php';

// Nastavenie údajov stránky
$pageTitle = "Váš košík";
$pageDescription = "";
$pageName = "KOŠÍK";

include_once 'inc/header.php';

requireLogin();

include_once 'inc/banned.php';

// Získanie ID aktuálne prihláseného používateľa
$user_id = intval($_SESSION['user_id']);

// Príprava SQL dotazu pre načítanie položiek v košíku daného používateľa
$query = "
    SELECT 
        ci.id AS cart_item_id, 
        i.image_path, 
        i.image_name, 
        i.image_price, 
        ci.quantity, 
        i.image_quantity 
    FROM cart_items ci
    JOIN images i ON ci.image_id = i.id
    WHERE ci.user_id = $user_id
";

$result = $conn->query($query);
?>
    
    <link rel="stylesheet" href="css/alerts.css">
    <link rel="stylesheet" href="css/cart.css">
    <script src="js/alerts.js"></script>

    <script>
        async function updateQuantity(cartItemId, quantity) {
            // Ak je zadané množstvo menej ako 1, zobrazíme upozornenie a funkcia sa ukončí
            if (quantity < 1) {
                Alert("Chyba", "Množstvo musí byť aspoň 1.");
                return;
            }
            // Odoslanie požiadavky na aktualizáciu množstva pomocou fetch API
            const response = await fetch('shopping_cart/update_quantity.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ cart_item_id: cartItemId, quantity: quantity })
            });
            // Ak bola požiadavka úspešná, stránka sa obnoví, inak zobrazíme chybu
            if (response.ok) {
                location.reload();
            } else {
                const error = await response.json();
                Alert("Chyba", error.error || "Nepodarilo sa aktualizovať množstvo.");
            }
        }
    </script>
<body>

    <?php if (isset($_GET['message'])): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                <?php if ($_GET['message'] === 'cart_empty'): ?>
                    Alert('Pozor!', 'Váš košík je prázdny.');
                <?php elseif ($_GET['message'] === 'invalid_quantity'): ?>
                    Alert('Chyba!', 'Jedna alebo viac položiek v košíku sú nedostupné.');
                <?php elseif ($_GET['message'] === 'quantity_updated'): ?>
                    Alert('Pozor!', 'Niektoré položky boli aktualizované na maximálne dostupné množstvo.');
                <?php elseif ($_GET['message'] === 'invalid_request'): ?>
                    Alert('Chyba!', 'Neplatná požiadavka.');
                <?php elseif ($_GET['message'] === 'item_not_found'): ?>
                    Alert('Chyba!', 'Položka v košíku nebola nájdená.');
                <?php elseif ($_GET['message'] === 'exceeds_stock'): ?>
                    Alert('Chyba!', 'Požadované množstvo presahuje dostupné zásoby.');
                <?php elseif ($_GET['message'] === 'update_failed'): ?>
                    Alert('Chyba!', 'Nepodarilo sa aktualizovať množstvo.');
                <?php endif; ?>
            });
        </script>
    <?php endif; ?>

    <!-- Sekcia pre zobrazenie košíka -->
    <section class="cart-section">
        <?php if ($result && $result->num_rows > 0): ?>
            
            <!-- Ak košík obsahuje položky, zobrazíme ich v kontajneri -->
            <div class="cart-container">

                <?php
                $total = 0;

                // Prechádzame všetky položky v košíku
                while ($row = $result->fetch_assoc()):

                    // Získanie cesty k obrázku, výpočet medzisúčtu pre položku a pripočítanie k celku
                    $imagePath = $row['image_path'];
                    $subtotal = $row['image_price'] * $row['quantity'];
                    $total += $subtotal;
                ?>
                    <div class="cart-item">

                        <!-- Zobrazenie obrázku položky -->
                        <img src="<?php echo $imagePath; ?>" alt="<?php echo htmlspecialchars($row['image_name']); ?>" class="cart-img">
                        <div class="cart-info">

                            <!-- Zobrazenie názvu a ceny položky -->
                            <h3><?php echo htmlspecialchars($row['image_name']); ?></h3>
                            <p>Cena: €<?php echo $row['image_price']; ?></p>

                            <!-- Vstup pre zmenu množstva položky s udalosťou onchange -->
                            <label for="quantity-<?php echo $row['cart_item_id']; ?>">Množstvo:</label>
                            <input type="number" 
                                   id="quantity-<?php echo $row['cart_item_id']; ?>"
                                   min="1" 
                                   max="<?php echo $row['image_quantity']; ?>" 
                                   value="<?php echo $row['quantity']; ?>" 
                                   onchange="updateQuantity(<?php echo $row['cart_item_id']; ?>, this.value)">

                            <!-- Zobrazenie medzisúčtu pre položku -->
                            <p>Medzisúčet: €<?php echo $subtotal; ?></p>

                            <!-- Formulár pre odstránenie položky z košíka -->
                            <form method="post" action="shopping_cart/remove_from_cart.php">
                                <input type="hidden" name="cart_item_id" value="<?php echo $row['cart_item_id']; ?>">
                                <div class="remove-btn-container">
                                    <button type="submit" class="remove-btn">Odstrániť</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
            <!-- Zobrazenie celkovej sumy a tlačidla na prechod k pokladni -->
            <div class="cart-total">
                <h3>Celkom: €<?php echo $total; ?></h3>
                <form method="post" action="shopping_cart/checkout.php">
                    <button type="submit" class="checkout-btn">Pokladňa</button>
                </form>
            </div>
        <?php else: ?>
            <!-- Správa, ak je košík prázdny -->
            <p class="empty-cart">Váš košík je prázdny!</p>
        <?php endif; ?>
    </section>

    <?php include_once 'inc/footer.php'; ?>
</body>