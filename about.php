<?php
require_once __DIR__ . "/config.php";
require_login();

$pageTitle = "О GameZone";
require __DIR__ . "/partials/header.php";
?>
<main class="content-page about-page">
    <div class="breadcrumbs"><a href="index.php"><?= t("Магазин") ?></a> <span>›</span> <?= t("О GameZone") ?></div>
    <section class="about-hero">
        <h1><?= t("О GameZone") ?></h1>
        <p class="about-lead"><?= t("GameZone — игровая витрина, где можно изучать каталог, искать игры и открывать для себя новые миры.") ?></p>
        <p class="about-copy"><?= t("Ищите игры по каталогу и жанрам, узнавайте подробности о каждой игре и добавляйте понравившиеся в корзину.") ?></p>
        <img class="about-pixel-art" src="assets/gifs/duckyy.gif" alt="" aria-hidden="true">
    </section>
</main>
<?php require __DIR__ . "/partials/footer.php"; ?>
