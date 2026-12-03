<?php
require_once __DIR__ . "/config.php";
require_login();

$userId = (int)$_SESSION["user"]["id"];
$order = null;
$orderId = filter_var(request_string($_GET, "order"), FILTER_VALIDATE_INT);
if ($orderId !== false && $orderId > 0) {
    $stmt = $conn->prepare(
        "SELECT id, customer_name, total, created_at
         FROM orders WHERE id = ? AND user_id = ?"
    );
    $stmt->bind_param("ii", $orderId, $userId);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
}

$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrf_valid($_POST["csrf_token"] ?? null)) {
        $error = "Форма устарела. Обновите страницу и попробуйте ещё раз.";
    } else {
        $name = trim(request_string($_POST, "customer_name"));
        $email = trim(request_string($_POST, "email"));
        $note = trim(request_string($_POST, "note"));
        $items = cart_items($conn);

        if (!$items) {
            set_flash(t("Корзина пуста — добавьте игру перед оформлением заказа."), "error");
            redirect_to("cart.php");
        } elseif ($name === "" || mb_strlen($name) > 120) {
            $error = t("Укажите имя (не более 120 символов).");
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $error = t("Укажите корректный адрес электронной почты.");
        } elseif (mb_strlen($note) > 1000) {
            $error = t("Комментарий не должен быть длиннее 1000 символов.");
        } else {
            $total = 0;
            foreach ($items as $item) {
                $total += $item["line_total"];
            }

            $conn->begin_transaction();
            try {
                $status = "placed";
                $stmt = $conn->prepare(
                    "INSERT INTO orders (user_id, customer_name, email, total, note, status)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param("issdss", $userId, $name, $email, $total, $note, $status);
                $stmt->execute();
                $newOrderId = (int)$conn->insert_id;

                $itemStmt = $conn->prepare(
                    "INSERT INTO order_items (order_id, game_id, game_title, unit_price, quantity)
                     VALUES (?, ?, ?, ?, ?)"
                );
                foreach ($items as $item) {
                    $gameId = (int)$item["id"];
                    $title = $item["title"];
                    $unitPrice = (float)$item["price"];
                    $quantity = (int)$item["quantity"];
                    $itemStmt->bind_param("iisdi", $newOrderId, $gameId, $title, $unitPrice, $quantity);
                    $itemStmt->execute();
                }

                $conn->commit();
                unset($_SESSION["cart"]);
                redirect_to("checkout.php?order=" . $newOrderId);
            } catch (Throwable $exception) {
                $conn->rollback();
                throw $exception;
            }
        }
    }
}

$items = cart_items($conn);
$total = 0;
foreach ($items as $item) {
    $total += $item["line_total"];
}
$userStmt = $conn->prepare("SELECT username, email FROM users WHERE id = ?");
$userStmt->bind_param("i", $userId);
$userStmt->execute();
$account = $userStmt->get_result()->fetch_assoc();

$pageTitle = "Оформление заказа";
require __DIR__ . "/partials/header.php";
?>
<main class="content-page">
    <?php if ($order): ?>
        <section class="confirmation-card">
            <div class="confirmation-icon" aria-hidden="true">✓</div>
            <h1><?= t("Заказ оформлен!") ?> #<?= (int)$order["id"] ?></h1>
            <p><?= t("Спасибо") ?>, <?= e($order["customer_name"]) ?>. <?= t("Сумма заказа") ?>: <strong><?= e(format_price($order["total"])) ?></strong>.</p>
            <p><?= t("Это демонстрационный проект:") ?> <?= t("Реальная оплата и отправка ключей не подключены.") ?></p>
            <a class="button button-primary" href="index.php"><?= t("Вернуться в магазин") ?></a>
        </section>
    <?php else: ?>
        <h1 class="page-title"><?= t("Оформление заказа") ?></h1>
        <?php if (!$items): ?>
            <div class="empty-state">
                <h3><?= t("Корзина пуста") ?></h3>
                <p><?= t("Добавьте игры, чтобы перейти к оформлению.") ?></p>
                <a class="button button-primary" href="index.php"><?= t("Открыть каталог") ?></a>
            </div>
        <?php else: ?>
            <?php if ($error !== ""): ?><div class="form-error" role="alert"><?= e($error) ?></div><?php endif; ?>
            <div class="checkout-grid">
                <form class="checkout-form" method="post" action="checkout.php">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <label><?= t("Имя получателя") ?>
                        <input type="text" name="customer_name" maxlength="120" required value="<?= e(request_string($_POST, "customer_name", $account["username"] ?? "")) ?>">
                    </label>
                    <label><?= t("Электронная почта") ?>
                        <input type="email" name="email" maxlength="190" required value="<?= e(request_string($_POST, "email", $account["email"] ?? "")) ?>">
                    </label>
                    <label><?= t("Комментарий к заказу (необязательно)") ?>
                        <textarea name="note" maxlength="1000"><?= e(request_string($_POST, "note")) ?></textarea>
                    </label>
                    <button class="button button-primary button-full" type="submit"><?= t("Подтвердить заказ") ?></button>
                    <p class="summary-note"><?= t("Платёжные данные не запрашиваются и не обрабатываются.") ?></p>
                </form>
                <aside class="cart-summary">
                    <h2><?= t("Состав заказа") ?></h2>
                    <?php foreach ($items as $item): ?>
                        <div class="summary-line">
                            <span><?= e($item["title"]) ?> × <?= (int)$item["quantity"] ?></span>
                            <span><?= e(format_price($item["line_total"])) ?></span>
                        </div>
                    <?php endforeach; ?>
                    <div class="summary-line summary-total"><span><?= t("Итого") ?></span><span><?= e(format_price($total)) ?></span></div>
                </aside>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>
<?php require __DIR__ . "/partials/footer.php"; ?>
