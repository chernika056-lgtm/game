<?php
require_once __DIR__ . "/config.php";
require_login();

$pageTitle = "Игры по издателю";
require __DIR__ . "/partials/header.php";
?>
<main class="content-page about-page">
    <div class="breadcrumbs"><a href="index.php"><?= t("Магазин") ?></a> <span>›</span> <?= t("Игры по издателю") ?></div>
    <section class="about-hero publisher-games-page">
        <h1><?= t("Игры издателя") ?></h1>
        <p class="about-lead"><?= t("Издатель") ?>: <?= t("Вероника Черкащенко") ?></p>
        <ul class="publisher-game-list">
            <li>
                <img src="<?= e(game_image("Frostpunk.jpg")) ?>" alt="Frostpunk" loading="lazy">
                <span>Frostpunk</span>
            </li>
            <li>
                <img src="<?= e(game_image("The Last Of Us1.webp")) ?>" alt="The Last of Us" loading="lazy">
                <span>The Last of Us</span>
            </li>
        </ul>
    </section>
</main>
<?php require __DIR__ . "/partials/footer.php"; ?>
