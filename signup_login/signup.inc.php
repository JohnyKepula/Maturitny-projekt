<link rel="stylesheet" href="css/alerts.css">
<script src="js/alerts.js"></script>

<?php
// Konfigurácia pripojenia k databáze
include_once '../inc/db.php';

// Použitie PHPMailer knižnice
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Načítanie potrebných súborov PHPMailer s použitím relatívnej cesty
require '../phpmailer/src/Exception.php';
require '../phpmailer/src/PHPMailer.php';
require '../phpmailer/src/SMTP.php';

// Spracovanie POST požiadavky (registrácia)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Načítanie údajov z formulára
    $username = $_POST["signup-username"];
    $password = $_POST["signup-password"];
    $email = $_POST["signup-email"];

    // Overenie, či sú všetky polia vyplnené
    if (empty($username) || empty($password) || empty($email)) {
        echo "All fields are required!";
        exit;
    }

    // Hashovanie hesla pre bezpečné uloženie
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Zistenie, či je tento používateľ prvým registrovaným používateľom
    $isFirstUser = false;
    $countQuery = "SELECT COUNT(*) AS user_count FROM users";
    $countResult = $conn->query($countQuery);
    if ($countResult) {
        $row = $countResult->fetch_assoc();
        if ($row['user_count'] == 0) {
            $isFirstUser = true;
        }
    }

    // Kontrola, či už používateľ s daným menom alebo emailom existuje
    $checkQuery = $conn->prepare("SELECT * FROM users WHERE username=? OR email=?");
    $checkQuery->bind_param("ss", $username, $email);
    $checkQuery->execute();
    $checkQuery->store_result();
    if ($checkQuery->num_rows > 0) {
        header("Location: ../signup.php?error=username_or_email_exists");
        exit();
    }

    // Nastavenie role: ak je to prvý používateľ, pridelíme rolu 4, inak 2
    $roleId = $isFirstUser ? 3 : 1;

    // Príprava SQL dotazu pre vloženie nového používateľa
    $insertQuery = $conn->prepare("INSERT INTO users (username, email, password, role_id) VALUES (?, ?, ?, ?)");
    $insertQuery->bind_param("sssi", $username, $email, $hashedPassword, $roleId);

    // Načítanie emailovej šablóny a úprava obsahu
    $emailTemplate = file_get_contents('../inc/email/email_registration.html');
    $emailContent = str_replace(
        ['{{username}}'],
        [$username],
        $emailTemplate
    );

    // Vloženie používateľa do databáze a odoslanie registračného emailu
    if ($insertQuery->execute()) {
        $mail = new PHPMailer(true);
        try {
            $mail->CharSet = PHPMailer::CHARSET_UTF8;
            $mail->SMTPDebug = 0;
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'mojagaleria00@gmail.com';
            $mail->Password = 'zppu otep ifsu xhqn';
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;  

            $mail->setFrom('mojagaleria00@gmail.com', 'Moja Galéria');
            $mail->addAddress($email, $username);

            $mail->isHTML(true);
            $mail->Subject = 'Ďakujeme za registráciu!';
            $mail->Body = $emailContent;

            $mail->send();
            header("Location: ../account.php");
        } catch (Exception $e) {
            echo "Email sending error: {$mail->ErrorInfo}";
        }
    } else {
        echo "Error: " . $insertQuery->error;
    }

    $checkQuery->close();
    $insertQuery->close();
    $conn->close();
}
?>
