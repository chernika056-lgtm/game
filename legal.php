<?php
require_once __DIR__ . "/config.php";
require_login();

$pageTitle = "ПРАВОВАЯ ИНФОРМАЦИЯ";
require __DIR__ . "/partials/header.php";
?>
<main class="content-page legal-page">
    <div class="breadcrumbs"><a href="index.php"><?= t("Магазин") ?></a> <span>›</span> <?= t("ПРАВОВАЯ ИНФОРМАЦИЯ") ?></div>
    <h1><?= t("ПРАВОВАЯ ИНФОРМАЦИЯ") ?></h1>
    <div class="legal-sections">
        <section class="legal-section" id="privacy">
            <h2><?= t("Конфиденциальность") ?></h2>
            <p><?= t("GameZone — демонстрационный проект; не вводите реальные персональные данные.") ?></p>
        </section>
        <section class="legal-section" id="accessibility">
            <h2><?= t("Доступность") ?></h2>
            <p><?= t("Ссылки и элементы управления можно пройти клавишей Tab.") ?></p>
        </section>
        <section class="legal-section" id="terms">
            <h2><?= t("Условия использования") ?></h2>
            <p><?= t("Оформление заказа в этом проекте демонстрационное — реальная оплата не подключена.") ?></p>
        </section>
        <section class="legal-section" id="cookies">
            <h2><?= t("Файлы cookie") ?></h2>
            <p><?= t("Демонстрационный проект GameZone. Реальные покупки, платежи и сбор рекламных cookie не выполняются.") ?></p>
        </section>
    </div>
</main>
<?php require __DIR__ . "/partials/footer.php"; ?>
