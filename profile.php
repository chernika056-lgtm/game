<?php
require_once __DIR__ . "/config.php";
require_login();

$userId = (int)$_SESSION["user"]["id"];
$error = "";
$userStmt = $conn->prepare(
    "SELECT id, username, email, pending_email, is_email_verified, display_name, bio, country,
            preferred_language, created_at
     FROM users WHERE id = ?"
);
$userStmt->bind_param("i", $userId);
$userStmt->execute();
$profile = $userStmt->get_result()->fetch_assoc();

if (!$profile) {
    unset($_SESSION["user"]);
    set_flash(t("Аккаунт не найден. Войдите снова."), "error");
    redirect_to("auth.php");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrf_valid($_POST["csrf_token"] ?? null)) {
        $error = t("Форма устарела. Обновите страницу и попробуйте ещё раз.");
    } else {
        $action = request_string($_POST, "action");

        if ($action === "profile") {
            $username = trim(request_string($_POST, "username"));
            $email = trim(request_string($_POST, "email"));
            $displayName = trim(request_string($_POST, "display_name"));
            $bio = trim(request_string($_POST, "bio"));
            $country = trim(request_string($_POST, "country"));
            $language = request_string($_POST, "preferred_language");

            if (mb_strlen($username) < 3 || mb_strlen($username) > 40) {
                $error = t("Имя пользователя должно содержать от 3 до 40 символов.");
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
                $error = t("Укажите корректный адрес электронной почты.");
            } elseif ($displayName === "" || mb_strlen($displayName) > 80) {
                $error = t("Отображаемое имя должно содержать от 1 до 80 символов.");
            } elseif (mb_strlen($bio) > 500 || mb_strlen($country) > 80) {
                $error = t("Проверьте длину описания и страны.");
            } elseif (!isset(language_options()[$language])) {
                $error = t("Выберите язык из списка.");
            } else {
                $duplicate = $conn->prepare(
                    "SELECT id FROM users
                     WHERE (username = ? OR email = ? OR pending_email = ?) AND id <> ? LIMIT 1"
                );
                $duplicate->bind_param("sssi", $username, $email, $email, $userId);
                $duplicate->execute();
                if ($duplicate->get_result()->fetch_assoc()) {
                    $error = t("Имя пользователя или почта уже используются.");
                } elseif ($email !== $profile["email"]) {
                    $verificationToken = bin2hex(random_bytes(32));
                    $verificationHash = hash("sha256", $verificationToken);
                    $verificationExpires = (new DateTimeImmutable("+24 hours"))->format("Y-m-d H:i:s");
                    $verificationSent = date("Y-m-d H:i:s");
                    $conn->begin_transaction();
                    $update = $conn->prepare(
                        "UPDATE users
                         SET username = ?, display_name = ?, bio = ?, country = ?, preferred_language = ?,
                             pending_email = ?, email_verification_token_hash = ?,
                             email_verification_expires_at = ?, email_verification_sent_at = ?
                         WHERE id = ?"
                    );
                    $update->bind_param(
                        "sssssssssi",
                        $username,
                        $displayName,
                        $bio,
                        $country,
                        $language,
                        $email,
                        $verificationHash,
                        $verificationExpires,
                        $verificationSent,
                        $userId
                    );
                    $update->execute();
                    try {
                        send_verification_email($email, email_verification_url($verificationToken));
                        $conn->commit();
                        $_SESSION["language"] = $language;
                        $_SESSION["user"]["username"] = $username;
                        $_SESSION["user"]["display_name"] = $displayName;
                        set_flash(t("Ссылка для подтверждения нового адреса отправлена на вашу почту."));
                        redirect_to("profile.php");
                    } catch (RuntimeException $exception) {
                        $conn->rollback();
                        error_log("GameZone could not send profile email verification: " . $exception->getMessage());
                        $error = t("Не удалось отправить письмо. Запустите Mailpit и попробуйте снова.");
                    }
                } else {
                    $update = $conn->prepare(
                        "UPDATE users
                         SET username = ?, email = ?, display_name = ?, bio = ?, country = ?, preferred_language = ?
                         WHERE id = ?"
                    );
                    $update->bind_param(
                        "ssssssi",
                        $username,
                        $email,
                        $displayName,
                        $bio,
                        $country,
                        $language,
                        $userId
                    );
                    $update->execute();
                    $_SESSION["language"] = $language;
                    $_SESSION["user"]["username"] = $username;
                    $_SESSION["user"]["display_name"] = $displayName;
                    set_flash(t("Профиль обновлён."));
                    redirect_to("profile.php");
                }
            }
        } elseif ($action === "avatar") {
            $upload = $_FILES["avatar"] ?? null;
            if (!$upload || $upload["error"] === UPLOAD_ERR_NO_FILE) {
                $error = t("Выберите файл изображения.");
            } elseif ($upload["error"] !== UPLOAD_ERR_OK) {
                $error = t("Не удалось загрузить изображение.");
            } elseif ($upload["size"] > 5 * 1024 * 1024) {
                $error = t("Изображение должно быть не больше 5 МБ.");
            } elseif (!is_uploaded_file($upload["tmp_name"])) {
                $error = t("Не удалось загрузить изображение.");
            } else {
                $imageInfo = getimagesize($upload["tmp_name"]);
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($upload["tmp_name"]);
                $extensionsByMime = [
                    "image/avif" => "avif",
                    "image/gif" => "gif",
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                if ($imageInfo === false || !isset($extensionsByMime[$mime]) || $imageInfo["mime"] !== $mime) {
                    $error = t("Загрузите изображение в формате JPG, PNG, GIF, WEBP или AVIF.");
                } else {
                    $avatarDirectory = __DIR__ . DIRECTORY_SEPARATOR . "assets" . DIRECTORY_SEPARATOR . "images" . DIRECTORY_SEPARATOR . "avatars";
                    if (!is_dir($avatarDirectory) && !mkdir($avatarDirectory, 0755, true) && !is_dir($avatarDirectory)) {
                        error_log("GameZone could not create the user avatar directory: " . $avatarDirectory);
                        $error = t("Не удалось сохранить аватар.");
                    } else {
                        $avatarFilename = "user-" . $userId . "." . $extensionsByMime[$mime];
                        $destination = $avatarDirectory . DIRECTORY_SEPARATOR . $avatarFilename;
                        if (!move_uploaded_file($upload["tmp_name"], $destination)) {
                            error_log("GameZone could not save the user avatar: " . $destination);
                            $error = t("Не удалось сохранить аватар.");
                        } else {
                            foreach (glob($avatarDirectory . DIRECTORY_SEPARATOR . "user-" . $userId . ".*") as $oldAvatar) {
                                if ($oldAvatar !== $destination && is_file($oldAvatar) && !unlink($oldAvatar)) {
                                    error_log("GameZone could not remove an old user avatar: " . $oldAvatar);
                                }
                            }
                            set_flash(t("Профиль обновлён."));
                            redirect_to("profile.php");
                        }
                    }
                }
            }
        } elseif ($action === "avatar_reset") {
            $avatarDirectory = __DIR__ . DIRECTORY_SEPARATOR . "assets" . DIRECTORY_SEPARATOR . "images" . DIRECTORY_SEPARATOR . "avatars";
            $resetFailed = false;
            foreach (glob($avatarDirectory . DIRECTORY_SEPARATOR . "user-" . $userId . ".*") as $avatarFile) {
                if (is_file($avatarFile) && !unlink($avatarFile)) {
                    error_log("GameZone could not remove the user avatar: " . $avatarFile);
                    $resetFailed = true;
                }
            }

            if ($resetFailed) {
                $error = t("Не удалось сохранить аватар.");
            } else {
                set_flash(t("Профиль обновлён."));
                redirect_to("profile.php");
            }
        } elseif ($action === "password") {
            $currentPassword = request_string($_POST, "current_password");
            $newPassword = request_string($_POST, "new_password");
            $confirmPassword = request_string($_POST, "confirm_password");

            $passwordStmt = $conn->prepare("SELECT password_hash FROM users WHERE id = ?");
            $passwordStmt->bind_param("i", $userId);
            $passwordStmt->execute();
            $passwordHash = $passwordStmt->get_result()->fetch_assoc()["password_hash"];

            if (!password_verify($currentPassword, $passwordHash)) {
                $error = t("Текущий пароль указан неверно.");
            } elseif (strlen($newPassword) < 8) {
                $error = t("Новый пароль должен содержать не менее 8 символов.");
            } elseif (password_verify($newPassword, $passwordHash)) {
                $error = t("Новый пароль должен отличаться от текущего.");
            } elseif ($newPassword !== $confirmPassword) {
                $error = t("Пароли не совпадают.");
            } else {
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $update = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $update->bind_param("si", $newHash, $userId);
                $update->execute();
                session_regenerate_id(true);
                set_flash(t("Пароль изменён."));
                redirect_to("profile.php");
            }
        } else {
            $error = t("Не удалось выполнить действие.");
        }
    }

    $userStmt->execute();
    $profile = $userStmt->get_result()->fetch_assoc();
}

$ordersStmt = $conn->prepare(
    "SELECT o.id, o.total, o.status, o.created_at,
            GROUP_CONCAT(oi.game_title ORDER BY oi.id SEPARATOR ', ') AS games
     FROM orders o
     LEFT JOIN order_items oi ON oi.order_id = o.id
     WHERE o.user_id = ?
     GROUP BY o.id, o.total, o.status, o.created_at
     ORDER BY o.created_at DESC
     LIMIT 10"
);
$ordersStmt->bind_param("i", $userId);
$ordersStmt->execute();
$orders = $ordersStmt->get_result();
$pageTitle = t("Профиль пользователя");
require __DIR__ . "/partials/header.php";
?>
<main class="content-page profile-page">
    <div class="profile-banner">
        <img class="profile-avatar" src="<?= e(user_avatar($userId)) ?>" alt="" aria-hidden="true">
        <div class="profile-banner-copy">
            <h1><?= e($profile["display_name"] ?: $profile["username"]) ?></h1>
            <p>@<?= e($profile["username"]) ?> <span>·</span> <?= t("Участник с") ?> <?= e(date("d.m.Y", strtotime($profile["created_at"]))) ?></p>
        </div>
        <a class="button button-small" href="index.php"><?= t("В магазин") ?></a>
    </div>

    <?php if ($error !== ""): ?><div class="form-error" role="alert"><?= e($error) ?></div><?php endif; ?>

    <div class="profile-layout">
        <div class="profile-main">
            <section class="profile-card profile-avatar-card">
                <div class="profile-card-heading">
                    <div><h2><?= t("Аватар профиля") ?></h2></div>
                </div>
                <form class="profile-form avatar-upload-form" method="post" action="profile.php" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="avatar">
                    <label><?= t("Выберите файл изображения") ?>
                        <input type="file" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp,image/avif" required>
                    </label>
                    <button class="button button-primary" type="submit"><?= t("Загрузить аватар") ?></button>
                </form>
                <?php if (user_avatar($userId) !== "assets/gifs/duckyy.gif"): ?>
                    <form class="avatar-reset-form" method="post" action="profile.php">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="avatar_reset">
                        <button class="button button-small" type="submit"><?= t("Вернуть стандартный аватар") ?></button>
                    </form>
                <?php endif; ?>
            </section>

            <section class="profile-card">
                <div class="profile-card-heading">
                    <div><span class="eyebrow"><?= t("ВАШИ ДАННЫЕ") ?></span><h2><?= t("Настройки профиля") ?></h2></div>
                </div>
                <form class="profile-form" method="post" action="profile.php">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="profile">
                    <div class="profile-form-grid">
                        <label><?= t("Отображаемое имя") ?>
                            <input type="text" name="display_name" maxlength="80" required value="<?= e(request_string($_POST, "display_name", $profile["display_name"])) ?>">
                        </label>
                        <label><?= t("Имя пользователя") ?>
                            <input type="text" name="username" minlength="3" maxlength="40" required value="<?= e(request_string($_POST, "username", $profile["username"])) ?>">
                        </label>
                        <label><?= t("Электронная почта") ?>
                            <input type="email" name="email" maxlength="190" required value="<?= e(request_string($_POST, "email", $profile["email"])) ?>">
                            <small class="profile-email-note"><?= $profile["pending_email"] !== null
                                ? e(t("Текущий адрес электронной почты активен, пока вы не подтвердите новый.")) . " " . e($profile["pending_email"])
                                : e(t("Изменение почты вступит в силу после подтверждения нового адреса.")) ?></small>
                        </label>
                        <label><?= t("Страна/регион") ?>
                            <input type="text" name="country" maxlength="80" value="<?= e(request_string($_POST, "country", $profile["country"])) ?>">
                        </label>
                        <label class="profile-full-row"><?= t("О себе")
                            ?><textarea name="bio" maxlength="500" rows="4" placeholder="<?= e(t("Расскажите о себе и любимых играх")) ?>"><?= e(request_string($_POST, "bio", $profile["bio"])) ?></textarea>
                        </label>
                        <label><?= t("Язык интерфейса") ?>
                            <select name="preferred_language">
                                <?php foreach (language_options() as $code => $label): ?>
                                    <option value="<?= e($code) ?>" <?= $profile["preferred_language"] === $code ? "selected" : "" ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                    <button class="button button-primary" type="submit"><?= t("Сохранить настройки") ?></button>
                </form>
            </section>

            <section class="profile-card" id="orders">
                <div class="profile-card-heading">
                    <div><span class="eyebrow"><?= t("ВАША ИСТОРИЯ") ?></span><h2><?= t("История заказов") ?></h2></div>
                </div>
                <?php if ($orders->num_rows > 0): ?>
                    <div class="order-history">
                        <?php while ($order = $orders->fetch_assoc()): ?>
                            <article class="order-history-row">
                                <span class="order-icon">▣</span>
                                <div class="order-history-info">
                                    <strong><?= t("Заказ") ?> #<?= (int)$order["id"] ?></strong>
                                    <span><?= e($order["games"] ?: t("Игры")) ?></span>
                                    <small><?= e(date("d.m.Y H:i", strtotime($order["created_at"]))) ?></small>
                                </div>
                                <div class="order-history-total">
                                    <strong><?= e(format_price($order["total"])) ?></strong>
                                    <span><?= e(t($order["status"] === "placed" ? "Оформлен" : $order["status"])) ?></span>
                                </div>
                            </article>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="profile-empty">
                        <span class="empty-icon">▣</span>
                        <p><?= t("Заказов пока нет — ваши покупки появятся здесь.") ?></p>
                        <a class="button button-small" href="index.php"><?= t("Найти игру") ?></a>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <aside class="profile-sidebar">
            <section class="profile-card account-card">
                <span class="eyebrow"><?= t("БЕЗОПАСНОСТЬ") ?></span>
                <h2><?= t("Сменить пароль") ?></h2>
                <form class="profile-form password-form" method="post" action="profile.php">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="password">
                    <label><?= t("Текущий пароль") ?>
                        <input type="password" name="current_password" autocomplete="current-password" required>
                    </label>
                    <label><?= t("Новый пароль") ?>
                        <input type="password" name="new_password" minlength="8" autocomplete="new-password" required>
                    </label>
                    <label><?= t("Повторите пароль") ?>
                        <input type="password" name="confirm_password" minlength="8" autocomplete="new-password" required>
                    </label>
                    <button class="button button-primary button-full" type="submit"><?= t("Обновить пароль") ?></button>
                </form>
            </section>
            <section class="profile-card profile-tip">
                <span class="profile-tip-icon">✦</span>
                <h3><?= t("Твой профиль") ?></h3>
                <p><?= t("Здесь хранятся настройки аккаунта, язык интерфейса и история заказов.") ?></p>
            </section>
        </aside>
    </div>
</main>
<?php require __DIR__ . "/partials/footer.php"; ?>
