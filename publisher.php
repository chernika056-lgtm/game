<?php
require_once __DIR__ . "/config.php";
require_login();

$pageTitle = "Вероника Черкащенко";
require __DIR__ . "/partials/header.php";
?>
<main class="content-page about-page">
    <div class="breadcrumbs"><a href="index.php"><?= t("Магазин") ?></a> <span>›</span> <?= t("Издатель") ?></div>
    <section class="about-hero publisher-hero">
        <div class="publisher-copy">
            <h1><?= t("Вероника Черкащенко") ?></h1>
            <p class="about-lead"><?= t("Вероника Черкащенко — самая обычная девочка, которая живёт самой обычной жизнью.") ?></p>
            <p class="about-copy publisher-intro"><?= t("Чудо вокруг — когда мне дают поспать.") ?></p>
        </div>
        <img class="publisher-ladybug" src="assets/gifs/ladybug.gif" alt="<?= e(t("Гифка с Леди Баг")) ?>" loading="lazy">
    </section>
</main>
<?php require __DIR__ . "/partials/footer.php"; ?>
