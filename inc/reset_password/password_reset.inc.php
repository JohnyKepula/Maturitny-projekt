<?php
session_start();

// Použitie PHPMailer knižnice pre odosielanie emailov
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Načítanie potrebných súborov PHPMailer s relatívnou cestou
require '../../phpmailer/src/Exception.php';
require '../../phpmailer/src/PHPMailer.php';
require '../../phpmailer/src/SMTP.php';

include_once '../db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === "request_reset") {
        
        // Získame email z POST
        $email = $_POST['email'];

        $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 0) {
            header("Location: ../../password_reset.php?message=email_not_found");
            exit;
        }

        // Získame údaje o používateľovi
        $user = $result->fetch_assoc();
        $username = $user['username'];

        // Vygenerujeme 6-ciferný reset kód
        $reset_code = random_int(100000, 999999);
        $stmt = $conn->prepare("UPDATE users SET reset_code=? WHERE email=?");
        $stmt->bind_param("ss", $reset_code, $email);
        $stmt->execute();

        // Načítame email šablónu pre reset hesla
        $emailTemplate = file_get_contents('../../inc/email/email_password_reset.html');
        $emailContent = str_replace(
            ['{{username}}', '{{reset_code}}'],
            [$username, $reset_code],
            $emailTemplate
        );

        // Odoslanie reset kódu pomocou PHPMailer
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
            $mail->addAddress($email);
            $mail->isHTML(true);
            $mail->Subject = 'Kód pre reset hesla';
            $mail->Body = $emailContent;

            $mail->send();
        } catch (Exception $e) {
            echo "Email error: " . $mail->ErrorInfo;
        }

        header("Location: ../../password_reset.php?message=email_sent");
        exit;
    }

    if ($action === "verify_reset") {
        $email = $_POST['email'];
        $reset_code = $_POST['reset_code'];
        $new_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);

        $stmt = $conn->prepare("SELECT * FROM users WHERE email=? AND reset_code=?");
        $stmt->bind_param("ss", $email, $reset_code);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 0) {
            header("Location: ../../password_reset.php?message=invalid_code");
            exit;
        }

        $stmt = $conn->prepare("UPDATE users SET password=?, reset_code=NULL WHERE email=?");
        $stmt->bind_param("ss", $new_password, $email);
        $stmt->execute();

        header("Location: ../../password_reset.php?message=reset_success");
        exit;
    }
}
?>
