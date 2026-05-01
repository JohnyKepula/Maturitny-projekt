<?php
// Nastavenie základných údajov stránky
$pageTitle = "Kontaktujte Ma";
$pageDescription = "";
$pageName = "KONTAKT";

include_once 'inc/header.php';
?>

<link rel="stylesheet" href="css/alerts.css">
<script src="js/alerts.js"></script>

<body>
    <!-- Sekcia s kontaktnými údajmi -->
    <section class="contact">
        <div class="container">
            <h2>Kontaktné Údaje</h2>
            <p>Email: <a href="mailto:mojagaleria00@gmail.com">mojagaleria00@gmail.com</a></p>
            <p>Telefón: +421 949 361 227</p>
            <p>Adresa: Banská Bystrica, Slovensko</p>
            
            <!-- Vloženie Google Map iframe s nastaveným umiestnením -->
            <iframe class="map" 
                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d279788.0741472554!2d18.965825850947223!3d48.73919216159099!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x47153de36e8ad42f%3A0xf8223f8a0b8b9032!2sBansk%C3%A1%20Bystrica!5e1!3m2!1ssk!2ssk!4v1739014317529!5m2!1ssk!2ssk" 
                width="200" height="200" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade">
            </iframe>
        </div>
    </section>

    <?php include_once 'inc/footer.php'; ?>
    <script>
        <?php if (isset($_GET['banned']) && $_GET['banned'] == 'true') : ?>
            // Ak je parameter "banned" nastavený na "true", zobrazí sa upozornenie
            Alert('Boli ste zabanovaný', 'Kontaktujte nás.');
        <?php endif; ?>
    </script>
</body>
