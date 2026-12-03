<?php
require_once __DIR__ . "/config.php";
require_login();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrf_valid($_POST["csrf_token"] ?? null)) {
        set_flash(t("Форма устарела. Обновите страницу и попробуйте ещё раз."), "error");
        redirect_to("cart.php");
    }

    $action = request_string($_POST, "action");
    $gameId = filter_var(request_string($_POST, "game_id"), FILTER_VALIDATE_INT);

    if ($action === "add" && $gameId !== false && $gameId > 0) {
        $stmt = $conn->prepare("SELECT id FROM games WHERE id = ?");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()) {
            $_SESSION["cart"] = $_SESSION["cart"] ?? [];
            $_SESSION["cart"][$gameId] = min(99, (int)($_SESSION["cart"][$gameId] ?? 0) + 1);
            set_flash(t("Игра добавлена в корзину."));
        } else {
            set_flash(t("Эта игра больше недоступна."), "error");
        }
        redirect_to(safe_return_url(request_string($_POST, "return_to"), "cart.php"));
    }

    if (($action === "update" || $action === "remove") && $gameId !== false && $gameId > 0) {
        if ($action === "remove") {
            unset($_SESSION["cart"][$gameId]);
            set_flash(t("Игра удалена из корзины."));
        } else {
            $quantity = filter_var(request_string($_POST, "quantity"), FILTER_VALIDATE_INT);
            if ($quantity === false || $quantity < 1 || $quantity > 99) {
                set_flash(t("Количество должно быть от 1 до 99."), "error");
            } else {
                $_SESSION["cart"][$gameId] = $quantity;
                set_flash(t("Корзина обновлена."));
            }
        }
    } else {
        set_flash(t("Не удалось выполнить действие с корзиной."), "error");
    }

    redirect_to("cart.php");
}

$items = cart_items($conn);
$total = 0;
foreach ($items as $item) {
    $total += $item["line_total"];
}
$pageTitle = "Корзина";
require __DIR__ . "/partials/header.php";
?>
<main class="content-page">
    <h1 class="page-title"><?= t("Корзина") ?> <span class="muted-link">(<?= cart_count() ?>)</span></h1>
    <?php if (!$items): ?>
        <div class="empty-state">
            <img class="empty-state-duck" src="assets/gifs/duckk.gif" alt="">
            <h3><?= t("В корзине пока пусто") ?></h3>
            <p><?= t("Найдите игру по душе и добавьте её сюда.") ?></p>
            <a class="button button-primary" href="index.php"><?= t("Перейти в каталог") ?></a>
        </div>
    <?php else: ?>
        <div class="cart-layout">
            <div class="cart-list">
                <?php foreach ($items as $item): ?>
                    <article class="cart-row">
                        <a href="game.php?id=<?= (int)$item["id"] ?>">
                            <img src="<?= e(game_image($item["image"])) ?>" alt="<?= e($item["title"]) ?>">
                        </a>
                        <div>
                            <h2><a href="game.php?id=<?= (int)$item["id"] ?>"><?= e($item["title"]) ?></a></h2>
                            <p><?= e(format_price($item["price"])) ?> <?= t("за копию") ?></p>
                        </div>
                        <div class="cart-row-actions">
                            <form method="post" action="cart.php" class="quantity-form">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="game_id" value="<?= (int)$item["id"] ?>">
                                <input class="quantity-input" type="number" name="quantity" min="1" max="99" value="<?= (int)$item["quantity"] ?>" aria-label="<?= e(t("Количество")) ?> <?= e($item["title"]) ?>" onchange="this.form.submit()">
                            </form>
                            <strong class="price"><?= e(format_price($item["line_total"])) ?></strong>
                            <form method="post" action="cart.php">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="game_id" value="<?= (int)$item["id"] ?>">
                                <button class="remove-button" type="submit"><?= t("Удалить") ?></button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <aside class="cart-summary">
                <h2><?= t("Ваш заказ") ?></h2>
                <div class="summary-line"><span><?= t("Товары") ?> (<?= cart_count() ?>)</span><span><?= e(format_price($total)) ?></span></div>
                <div class="summary-line"><span><?= t("Доставка") ?></span><span><?= t("Бесплатно") ?></span></div>
                <div class="summary-line summary-total"><span><?= t("Итого") ?></span><span><?= e(format_price($total)) ?></span></div>
                <a class="button button-primary button-full" href="checkout.php"><?= t("Перейти к покупке") ?></a>
                <p class="summary-note"><?= t("Оформление заказа в этом проекте демонстрационное — реальная оплата не подключена.") ?></p>
            </aside>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . "/partials/footer.php"; ?>
