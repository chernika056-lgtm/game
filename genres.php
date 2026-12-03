<?php
require_once __DIR__ . "/config.php";
require_login();

$genres = $conn->query("SELECT id, name FROM genres ORDER BY name");
$pageTitle = "Жанры игр";
require __DIR__ . "/partials/header.php";
?>
<main class="content-page about-page">
    <div class="breadcrumbs"><a href="index.php"><?= t("Магазин") ?></a> <span>›</span> <?= t("Жанры игр") ?></div>
    <section class="about-hero">
        <h1><?= t("Жанры игр") ?></h1>
        <ul class="genre-list">
            <?php while ($genre = $genres->fetch_assoc()): ?>
                <li><a href="index.php?genre=<?= (int)$genre["id"] ?>"><?= e(t($genre["name"])) ?></a></li>
            <?php endwhile; ?>
        </ul>
    </section>
</main>
<?php require __DIR__ . "/partials/footer.php"; ?>
