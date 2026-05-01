<?php
// Načítanie databázového pripojenia a autentifikačných súborov
include_once '../db.php';
include_once '../auth.php';

session_start();

requireAdmin();

if (isset($_POST['action']) && isset($_POST['user_id'])) {
    // Získame ID používateľa, ktorého chceme upraviť
    $user_id = $_POST['user_id'];
    // Získame ID aktuálne prihláseného používateľa
    $currentUserId = $_SESSION['user_id'];

    switch ($_POST['action']) {
        case 'ban':
            // Nastavenie stavu banned na 1 (zakázaný) pre daného používateľa
            $stmt = $conn->prepare("UPDATE users SET banned = 1 WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            header("Location: ../../manage_users.php?message=user_banned");
            break;

        case 'unban':
            // Nastavenie stavu banned na 0 (odblokovaný) pre daného používateľa
            $stmt = $conn->prepare("UPDATE users SET banned = 0 WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            header("Location: ../../manage_users.php?message=user_unbanned");
            break;

        case 'edit':
            //Administrátor nemôže zmeniť svoju vlastnú rolu
            if ($user_id == $currentUserId) {
                header("Location: ../../manage_users.php?error=role_not_changed");
                break;
            }

            // Ak je zadaná nová rola, vykonáme zmenu role
            if (isset($_POST['role_id']) && $_POST['role_id'] != '') {
                $new_role_id = $_POST['role_id'];
                $stmt = $conn->prepare("UPDATE users SET role_id = ? WHERE id = ?");
                $stmt->bind_param("ii", $new_role_id, $user_id);
                $stmt->execute();
                header("Location: ../../manage_users.php?message=role_updated");
            } else {
                header("Location: ../../manage_users.php?error=missing_role");
            }
            break;

        case 'delete':
            // Získanie role používateľa, ktorého chceme odstrániť
            $stmt = $conn->prepare("SELECT role_id FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->bind_result($role_id);
            $stmt->fetch();
            $stmt->close();

            // Skontrolujeme, či používateľ nemá rolu admin (predpokladáme, že role_id pre admina je 1)
            if ($role_id == 3) {
                header("Location: ../../manage_users.php?error=cannot_delete_admin");
                break;
            }

            // Odstránenie používateľa z databáze
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            header("Location: ../../manage_users.php?message=user_deleted");
            break;

        default:
            header("Location: ../../manage_users.php?error=invalid_action");
    }
} else {
    header("Location: ../../manage_users.php?error=missing_data");
}
?>
