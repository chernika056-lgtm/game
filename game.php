<?php
require_once __DIR__ . "/config.php";
require_login();

$id = filter_var(request_string($_GET, "id"), FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    http_response_code(404);
    $game = null;
} else {
    $stmt = $conn->prepare(
        "SELECT g.*, ge.name AS genre_name, p.name AS publisher_name
         FROM games g
         JOIN genres ge ON ge.id = g.genre_id
         JOIN publishers p ON p.id = g.publisher_id
         WHERE g.id = ?"
    );
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $game = $stmt->get_result()->fetch_assoc();
    if (!$game) {
        http_response_code(404);
    }
}

$pageTitle = $game ? $game["title"] : "Игра не найдена";
require __DIR__ . "/partials/header.php";
?>
<main class="content-page">
    <div class="breadcrumbs"><a href="index.php"><?= t("Магазин") ?></a> <span>›</span> <?= $game ? e($game["title"]) : t("Игра не найдена") ?></div>
    <?php if ($game): ?>
        <section class="detail-panel">
            <img class="detail-cover" src="<?= e(game_image($game["image"])) ?>" alt="<?= e($game["title"]) ?>">
            <div class="detail-info">
                <span class="eyebrow"><?= e(t($game["genre_name"])) ?></span>
                <h1><?= e($game["title"]) ?></h1>
                <p class="detail-description"><?= e(localized_game_text($game["id"], "description", $game["description"])) ?></p>
                <div class="detail-facts">
                    <div class="detail-fact"><span><?= t("Жанр") ?></span><strong><?= e(t($game["genre_name"])) ?></strong></div>
                    <div class="detail-fact"><span><?= t("Издатель") ?></span><strong><?= e($game["publisher_name"]) ?></strong></div>
                    <div class="detail-fact"><span><?= t("Дата выхода") ?></span><strong><?= e(date("d.m.Y", strtotime($game["release_date"]))) ?></strong></div>
                    <div class="detail-fact"><span><?= t("Платформа") ?></span><strong>PC</strong></div>
                </div>
                <div class="detail-actions">
                    <strong class="detail-price"><?= e(format_price($game["price"])) ?></strong>
                    <form method="post" action="cart.php">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="game_id" value="<?= (int)$game["id"] ?>">
                        <input type="hidden" name="return_to" value="game.php?id=<?= (int)$game["id"] ?>">
                        <button class="button button-primary" type="submit"><?= t("Добавить в корзину") ?></button>
                    </form>
                </div>
            </div>
        </section>
    <?php else: ?>
        <div class="empty-state">
            <h1><?= t("Игра не найдена") ?></h1>
            <p><?= t("Возможно, она была удалена из каталога.") ?></p>
            <a class="button button-primary" href="index.php"><?= t("Вернуться в магазин") ?></a>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . "/partials/footer.php"; ?>
