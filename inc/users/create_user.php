<?php
// Použitie PHPMailer knižnice pre odosielanie emailov
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Načítanie potrebných súborov PHPMailer (cesty upravte podľa svojej inštalácie)
require '../../phpmailer/src/Exception.php';
require '../../phpmailer/src/PHPMailer.php';
require '../../phpmailer/src/SMTP.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $roleId = $_POST["role_id"];

    // Overenie, či sú všetky polia vyplnené
    if (empty($username) || empty($email) || empty($password) || empty($roleId)) {
        header('Location: ../../manage_users.php?error=all_fields_required');
        exit();
    }

    // Zahashovanie hesla pomocou funkcie password_hash pre bezpečné uloženie
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    include_once '../db.php';

    // Príprava dotazu pre kontrolu, či už existuje používateľ so zadaným menom alebo emailom
    $checkQuery = $conn->prepare("SELECT id FROM users WHERE username=? OR email=?");
    $checkQuery->bind_param("ss", $username, $email);
    $checkQuery->execute();
    $checkQuery->store_result();

    // Ak sa nájde aspoň jeden záznam, zobrazíme upozornenie a vrátime používateľa späť
    if ($checkQuery->num_rows > 0) {
        echo "<script>alert('Používateľské meno alebo e-mail už existuje.'); window.history.back();</script>";
        exit;
    }

    // Príprava SQL dotazu pre vloženie nového používateľa do databázy
    $insertQuery = $conn->prepare("INSERT INTO users (username, email, password, role_id) VALUES (?, ?, ?, ?)");
    $insertQuery->bind_param("sssi", $username, $email, $hashedPassword, $roleId);

    if ($insertQuery->execute()) {
        $emailTemplate = file_get_contents('../../inc/email/email_registration.html');
        $emailContent = str_replace('{{username}}', $username, $emailTemplate);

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

            // Nastavenie odosielateľa a príjemcu
            $mail->setFrom('mojagaleria00@gmail.com', 'Moja Galéria');
            $mail->addAddress($email, $username);

            $mail->isHTML(true);
            $mail->Subject = 'Úspešne ste boli zaregistrovaný!';
            $mail->Body = $emailContent;

            $mail->send();
            header("Location: ../../manage_users.php?success=Používateľ bol úspešne vytvorený a e-mail odoslaný.");
        } catch (Exception $e) {
            echo "Chyba pri odosielaní e-mailu: {$mail->ErrorInfo}";
        }
    } else {
        echo "Chyba pri vytváraní používateľa: " . $insertQuery->error;
    }

    $checkQuery->close();
    $insertQuery->close();
    $conn->close();
}
?>
