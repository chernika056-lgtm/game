<?php
$pageTitle = $pageTitle ?? "GameZone";
$flash = get_flash();
$currentUser = $_SESSION["user"]["display_name"] ?? ($_SESSION["user"]["username"] ?? null);
$currentPage = basename($_SERVER["PHP_SELF"] ?? "index.php");
$isAuthPage = $currentPage === "auth.php";
if (!empty($_GET)) {
    $currentPage .= "?" . http_build_query($_GET);
}
?>
<!DOCTYPE html>
<html lang="<?= e(active_language()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#11131b">
    <title><?= e(t($pageTitle)) ?> — GameZone</title>
    <link rel="icon" type="image/webp" href="assets/images/yummy.webp?v=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Pixelify+Sans:wght@400..700&family=Silkscreen:wght@400;700&family=Tiny5:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=84">
    <?php if ($isAuthPage): ?>
        <script>
            (() => {
                const updateAuthBackground = () => {
                    const hour = new Date().getHours();
                    document.documentElement.classList.toggle("auth-evening", hour >= 18 || hour < 6);
                };
                updateAuthBackground();
                window.setInterval(updateAuthBackground, 10000);
            })();
        </script>
    <?php endif; ?>
</head>
<body<?= $isAuthPage ? ' class="auth-only-page"' : "" ?>>
<?php if ($isAuthPage): ?>
    <div class="auth-background" aria-hidden="true">
        <div class="auth-background-day"></div>
        <div class="auth-background-evening"></div>
    </div>
<?php endif; ?>
<header class="site-header<?= $isAuthPage ? " auth-header" : "" ?>">
    <a class="brand" href="index.php" aria-label="<?= e(t("GameZone — главная")) ?>">
        <img class="brand-mark" src="assets/images/yummy.webp" alt="" aria-hidden="true">
        <span>GAME<span class="brand-accent">ZONE</span></span>
    </a>
    <?php if (!$currentUser || $isAuthPage): ?>
        <form class="language-picker" method="post" action="language.php" aria-label="<?= e(t("Язык интерфейса")) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="return_to" value="<?= e($currentPage) ?>">
            <label class="sr-only" for="header-language"><?= t("Язык интерфейса") ?></label>
            <select id="header-language" name="language" onchange="this.form.submit()">
                <?php foreach (language_options() as $code => $label): ?>
                    <option value="<?= e($code) ?>" <?= active_language() === $code ? "selected" : "" ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    <?php endif; ?>
    <?php if (!$isAuthPage): ?>
        <div class="header-actions">
            <?php if ($currentUser): ?>
                <details class="user-menu">
                    <summary class="user-menu-trigger profile-nav user-profile-nav">
                        <span><?= e($currentUser) ?></span>
                        <img class="user-avatar" src="<?= e(user_avatar($_SESSION["user"]["id"])) ?>" alt="" aria-hidden="true">
                    </summary>
                    <div class="user-menu-dropdown">
                        <a href="profile.php"><?= t("Профиль") ?></a>
                        <a href="profile.php#orders"><?= t("Заказы") ?></a>
                        <a href="cart.php"><?= t("Корзина") ?></a>
                        <?php if (!empty($_SESSION["user"]["is_admin"])): ?>
                            <a href="admin.php"><?= t("Админ-панель") ?></a>
                        <?php endif; ?>
                        <form class="user-menu-language" method="post" action="language.php">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="return_to" value="<?= e($currentPage) ?>">
                            <label for="account-language"><?= t("Язык интерфейса") ?></label>
                            <select id="account-language" name="language" onchange="this.form.submit()">
                                <?php foreach (language_options() as $code => $label): ?>
                                    <option value="<?= e($code) ?>" <?= active_language() === $code ? "selected" : "" ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                        <a href="logout.php"><?= t("Выйти") ?></a>
                    </div>
                </details>
            <?php else: ?>
                <a class="header-link" href="auth.php"><?= t("Войти") ?></a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</header>

<?php if ($flash): ?>
    <div class="flash-message <?= e($flash["type"]) ?>" role="status"><?= e($flash["message"]) ?></div>
<?php endif; ?>
