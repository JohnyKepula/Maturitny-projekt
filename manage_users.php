<?php
session_start();

// Pripojenie databázy a autentifikačných funkcií
include_once 'inc/db.php';
include_once 'inc/auth.php';

// Nastavenie údajov stránky
$pageTitle = "Správa používateľov";
$pageDescription = "";
$pageName = "SPRÁVA POUŽÍVATEĽOV";

include_once 'inc/header.php';

requireLogin();
requireAdmin();

// Načítanie používateľov zo databázy
$users = $conn->query("SELECT id, username, email, role_id, banned FROM users ORDER BY username ASC")->fetch_all(MYSQLI_ASSOC);
// Načítanie dostupných rolí
$rolesResult = $conn->query("SELECT id, role_name FROM roles ORDER BY id ASC");
$roles = $rolesResult->fetch_all(MYSQLI_ASSOC);

// Vytvorenie lookup poľa pre rýchly výber názvu role
$rolesLookup = [];
foreach ($roles as $role) {
    $rolesLookup[$role['id']] = $role['role_name'];
}
?>

<link rel="stylesheet" href="css/manage_users.css">
<link rel="stylesheet" href="css/alerts.css">
<script src="js/alerts.js"></script>

<section class="main-content">
    <!-- Zobrazenie upozornení podľa chybových hlášok -->
    <?php if (isset($_GET['error'])): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                <?php if ($_GET['error'] === 'missing_role'): ?>
                    Alert('Chyba!', 'Musíte vybrať novú rolu pri zmene role.');
                <?php elseif ($_GET['error'] === 'invalid_action'): ?>
                    Alert('Chyba!');
                <?php elseif ($_GET['error'] === 'missing_data'): ?>
                    Alert('Chyba!', 'Chýbajú údaje.');
                <?php elseif ($_GET['error'] === 'role_not_changed'): ?>
                    Alert('Chyba!', 'Nemôžete zmeniť svoju vlastnú rolu.');
                <?php elseif ($_GET['error'] === 'all_fields_required'): ?>
                    Alert('Chyba!', 'Musíte vyplniť všetky polia.');
                <?php elseif ($_GET['error'] === 'cannot_delete_admin'): ?>
                    Alert('Chyba!', 'Nemôžete odstrániť používateľa s rolou admin.');
                <?php endif; ?>
            });
        </script>
    <?php elseif (isset($_GET['message'])): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                <?php if ($_GET['message'] === 'role_updated'): ?>
                    Alert('Úspech!', 'Rola používateľa bola zmenená.');
                <?php elseif ($_GET['message'] === 'user_banned'): ?>
                    Alert('Úspech!', 'Používateľ bol zabanovaný.');
                <?php elseif ($_GET['message'] === 'user_unbanned'): ?>
                    Alert('Úspech!', 'Používateľ bol odbanovaný.');
                <?php elseif ($_GET['message'] === 'user_deleted'): ?>
                    Alert('Úspech!', 'Používateľ bol odstránený.');
                <?php endif; ?>
            });
        </script>
    <?php endif; ?>

    <!-- Zobrazenie zoznamu používateľov -->
    <div class="container-users">
        <div class="users-list">
            <h2>Zoznam používateľov</h2>
            <table>
                <thead>
                    <tr>
                        <th>Používateľské meno</th>
                        <th>Email</th>
                        <th>Rola</th>
                        <th>Stav</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <!-- Zobrazenie mena, emailu, roly a stavu (aktívny/zakázaný) -->
                            <td><?= htmlspecialchars($user['username']) ?></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td><?= htmlspecialchars($role['role_name']) ?></td>
                            <td><?= $user['banned'] ? "Zakázaný" : "Aktívny" ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Formuláre na vytvorenie nového používateľa a jeho úpravu -->
        <div class="forms-section">
            <h2>Vytvoriť nového používateľa</h2>
            <form action="inc/users/create_user.php" method="post">
                <label for="new_username">Používateľské meno:</label>
                <input type="text" name="username" id="new_username" required>

                <label for="new_email">Email:</label>
                <input type="email" name="email" id="new_email" required>

                <label for="new_password">Heslo:</label>
                <input type="password" name="password" id="new_password" required>

                <label for="new_role_id">Rola:</label>
                <select name="role_id" required>
                    <option value="">Vyberte rolu</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= $role['id'] ?>"><?= $role['role_name'] ?></option>
                    <?php endforeach; ?>
                </select>

                <button type="submit">Vytvoriť používateľa</button>
            </form>

            <h2>Upraviť alebo odstrániť používateľa</h2>
            <form action="inc/users/manage_users.inc.php" method="post" id="manage-user-form">
                <label for="user_id">Vyberte používateľa:</label>
                <select name="user_id" id="user_id" required>
                    <option value="">Vyberte používateľa</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?= $user['id']; ?>"><?= $user['username']; ?></option>
                    <?php endforeach; ?>
                </select>

                <label for="edit_role_id">Nová rola (len pri zmene role):</label>
                <select name="role_id" id="edit_role_id">
                    <option value="">Nová rola (voliteľné)</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= $role['id'] ?>"><?= $role['role_name'] ?></option>
                    <?php endforeach; ?>
                </select>

                <!-- Tlačidlá pre odlišné akcie so používateľom -->
                <button type="submit" name="action" value="edit">Upraviť rolu používateľa</button>
                <button type="submit" name="action" value="delete">Odstrániť používateľa</button>
                <button type="submit" name="action" value="ban">Zabanovať používateľa</button>
                <button type="submit" name="action" value="unban">Odbanovať používateľa</button>
            </form>
        </div>
    </div>
</section>

<?php include_once 'inc/footer.php'; // Zahrnutie pätky ?>
