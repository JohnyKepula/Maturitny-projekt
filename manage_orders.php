<?php
session_start();

// Pripojenie databázy a autentifikačného súboru
include_once 'inc/db.php';
include_once 'inc/auth.php';

// Nastavenie údajov stránky
$pageTitle = "Správa objednávok";
$pageDescription = "";
$pageName = "SPRÁVA OBJEDNÁVOK";

include_once 'inc/header.php';
?>
<link rel="stylesheet" href="css/manage_orders.css">
<link rel="stylesheet" href="css/alerts.css">
<script src="js/alerts.js"></script>

<?php
// Načítanie knižnice PHPMailer pre odosielanie emailov
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'phpmailer/src/Exception.php';
require 'phpmailer/src/PHPMailer.php';
require 'phpmailer/src/SMTP.php';

requireLogin();
requireAdmin();

include_once 'inc/banned.php';

// SQL dotaz pre načítanie čakajúcich objednávok (stav 'pending')
$pendingQuery = "
    SELECT orders.id AS order_id, users.username AS customer_name, users.email, 
           orders.user_id, orders.total_price, orders.status, orders.created_at 
    FROM orders
    JOIN users ON orders.user_id = users.id
    WHERE orders.status = 'pending'
    ORDER BY orders.created_at DESC
";
$pendingResult = $conn->query($pendingQuery);

// SQL dotaz pre načítanie dokončených objednávok (stavy 'accepted' alebo 'denied')
$finishedQuery = "
    SELECT orders.id AS order_id, users.username AS customer_name, 
           orders.total_price, orders.status, orders.created_at 
    FROM orders
    JOIN users ON orders.user_id = users.id
    WHERE orders.status IN ('accepted', 'denied')
    ORDER BY orders.created_at DESC
";
$finishedResult = $conn->query($finishedQuery);

// Vymazanie histórie dokončených objednávok, ak bola odoslaná príslušná požiadavka
$clearMessage = '';
if (isset($_POST['clear_completed'])) {
    $clearQuery = "DELETE FROM orders WHERE status IN ('accepted', 'denied')";
    if ($conn->query($clearQuery)) {
        $clearMessage = "História dokončených objednávok bola vymazaná.";
    } else {
        $clearMessage = "Nepodarilo sa vymazať históriu dokončených objednávok.";
    }
}

// Spracovanie požiadavky na zmenu stavu objednávky
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['status'])) {
    $orderId = intval($_POST['order_id']);
    $status = $_POST['status'];

    // Overenie, či je zvolený platný stav objednávky
    if (in_array($status, ['pending', 'accepted', 'denied'])) {
        // Načítanie údajov používateľa pre objednávku
        $fetchUserQuery = $conn->prepare("SELECT user_id, email, username FROM users JOIN orders ON orders.user_id = users.id WHERE orders.id = ?");
        $fetchUserQuery->bind_param("i", $orderId);
        $fetchUserQuery->execute();
        $userResult = $fetchUserQuery->get_result();
        $user = $userResult->fetch_assoc();

        if ($user) {
            $user_id   = $user['user_id'];
            $user_email = $user['email'];
            $username  = $user['username'];

            // Aktualizácia stavu objednávky v databáze
            $updateQuery = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $updateQuery->bind_param("si", $status, $orderId);

            if ($updateQuery->execute()) {
                
                // Preklad stavu do slovenčiny
                $statusTranslation = [
                    'pending' => 'čakajúca',
                    'accepted' => 'prijatá',
                    'denied' => 'odmietnutá'
                ];
                $statusSK = $statusTranslation[$status];

                // Načítanie emailovej šablóny a úprava obsahu
                $emailTemplate = file_get_contents('inc/email/email_status.html');
                $emailContent = str_replace(
                    ['{{username}}', '{{order_id}}', '{{status}}'],
                    [$username, $orderId, $statusSK],
                    $emailTemplate
                );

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
                    $mail->addAddress($user_email, $username);

                    $mail->isHTML(true);
                    $mail->Subject = 'Aktualizácia stavu objednávky';
                    $mail->Body = $emailContent;

                    $mail->send();
                } catch (Exception $e) {
                    $errorMessage = "Objednávka bola aktualizovaná, ale email sa nepodarilo odoslať. Chyba: {$mail->ErrorInfo}";
                }
            } else {
                $errorMessage = "Nepodarilo sa aktualizovať stav objednávky.";
            }
        } else {
            $errorMessage = "Nepodarilo sa načítať údaje používateľa pre objednávku.";
        }
    } else {
        $errorMessage = "Neplatná hodnota stavu.";
    }

    // Presmerovanie na aktuálnu stránku, aby sa predišlo opätovnému odoslaniu formulára
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

?>

<body>
    <section class="main-content">
        <div class="manage-orders-section">
            <!-- Zobrazenie hlásenia o vymazaní histórie objednávok -->
            <?php if ($clearMessage): ?>
                <script>
                    Alert('Úspech', '<?php echo $clearMessage; ?>');
                </script>
            <?php endif; ?>

            <?php if (isset($_GET['message'])): ?>
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        <?php if ($_GET['message'] === 'order_success'): ?>
                        Alert('Úspech!', 'Platba prebehla úspešne.');
                        <?php endif; ?>
                    });
                </script>
            <?php endif; ?>

            <!-- Tabuľka čakajúcich objednávok -->
            <h2>Čakajúce objednávky</h2>
            <table class="orders-table">
                <thead>
                    <tr>
                        <th>ID objednávky</th>
                        <th>Zákazník</th>
                        <th>Celková cena</th>
                        <th>Stav</th>
                        <th>Vytvorené</th>
                        <th>Akcie</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($pendingResult && $pendingResult->num_rows > 0): ?>
                        <?php while ($row = $pendingResult->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row['order_id']; ?></td>
                                <td><?php echo $row['customer_name']; ?></td>
                                <td><?php echo $row['total_price']; ?> €</td>
                                <td><?php echo $row['status']; ?></td>
                                <td><?php echo $row['created_at']; ?></td>
                                <td>
                                    <!-- Formulár pre zmenu stavu objednávky -->
                                    <form method="POST">
                                        <input type="hidden" name="order_id" value="<?php echo $row['order_id']; ?>">
                                        <select name="status" required>
                                            <option value="pending" <?php echo $row['status'] === 'pending' ? 'selected' : ''; ?>>Čakajúce</option>
                                            <option value="accepted" <?php echo $row['status'] === 'accepted' ? 'selected' : ''; ?>>Prijaté</option>
                                            <option value="denied" <?php echo $row['status'] === 'denied' ? 'selected' : ''; ?>>Odmietnuté</option>
                                        </select>
                                        <button type="submit">Aktualizovať</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">Neboli nájdené žiadne objednávky.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Tabuľka histórie dokončených objednávok -->
            <h2>História dokončených objednávok</h2>
            <table class="orders-table">
                <thead>
                    <tr>
                        <th>ID objednávky</th>
                        <th>Zákazník</th>
                        <th>Celková cena</th>
                        <th>Stav</th>
                        <th>Vytvorené</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($finishedResult && $finishedResult->num_rows > 0): ?>
                        <?php while ($row = $finishedResult->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row['order_id']; ?></td>
                                <td><?php echo $row['customer_name']; ?></td>
                                <td><?php echo $row['total_price']; ?> €</td>
                                <td><?php echo $row['status']; ?></td>
                                <td><?php echo $row['created_at']; ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5">Neboli nájdené žiadne dokončené objednávky.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Formulár na vymazanie histórie dokončených objednávok -->
            <form method="POST" class="clear-orders-form">
                <button type="submit" name="clear_completed" class="btn btn-danger">Vymazať históriu dokončených objednávok</button>
            </form>
        </div>
    </section>

    <?php include_once 'inc/footer.php'; ?>
</body>

<?php
$conn->close();
?>
