<?php
require_once __DIR__ . "/config.php";

if (!empty($_SESSION["user"]["id"])) {
    redirect_to("index.php");
}

$mode = request_string($_POST, "mode", request_string($_GET, "mode", "login"));
$mode = $mode === "register" ? "register" : "login";
$next = safe_return_url(request_string($_POST, "next", request_string($_GET, "next", "index.php")));
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrf_valid($_POST["csrf_token"] ?? null)) {
        $error = t("Форма устарела. Обновите страницу и попробуйте ещё раз.");
    } elseif ($mode === "register") {
        $username = trim(request_string($_POST, "username"));
        $email = trim(request_string($_POST, "email"));
        $password = request_string($_POST, "password");
        $confirmPassword = request_string($_POST, "confirm_password");

        if (mb_strlen($username) < 3 || mb_strlen($username) > 40) {
            $error = t("Имя пользователя должно содержать от 3 до 40 символов.");
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $error = t("Укажите корректный адрес электронной почты.");
        } elseif (strlen($password) < 8) {
            $error = t("Пароль должен содержать не менее 8 символов.");
        } elseif ($password !== $confirmPassword) {
            $error = t("Пароли не совпадают.");
        } else {
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
            $stmt->bind_param("ss", $username, $email);
            $stmt->execute();

            if ($stmt->get_result()->fetch_assoc()) {
                $error = t("Пользователь с таким именем или адресом почты уже существует.");
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $displayName = $username;
                $preferredLanguage = active_language();
                $stmt = $conn->prepare(
                    "INSERT INTO users
                        (username, email, password_hash, display_name, preferred_language, is_email_verified)
                     VALUES (?, ?, ?, ?, ?, 1)"
                );
                $stmt->bind_param(
                    "sssss",
                    $username,
                    $email,
                    $passwordHash,
                    $displayName,
                    $preferredLanguage
                );
                $stmt->execute();

                session_regenerate_id(true);
                $_SESSION["language"] = $preferredLanguage;
                $_SESSION["user"] = [
                    "id" => (int)$conn->insert_id,
                    "username" => $username,
                    "display_name" => $displayName,
                    "is_admin" => 0
                ];
                set_flash(t("Аккаунт создан. Добро пожаловать в GameZone!"));
                redirect_to($next);
            }
        }
    } else {
        $login = trim(request_string($_POST, "login"));
        $password = request_string($_POST, "password");

        if ($login === "" || $password === "") {
            $error = t("Введите имя пользователя или почту и пароль.");
        } else {
            $stmt = $conn->prepare(
                "SELECT id, username, password_hash, display_name, preferred_language, is_admin
                 FROM users WHERE username = ? OR email = ? LIMIT 1"
            );
            $stmt->bind_param("ss", $login, $login);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();

            if (!$user || !password_verify($password, $user["password_hash"])) {
                $error = t("Неверное имя пользователя, почта или пароль.");
            } else {
                session_regenerate_id(true);
                $preferredLanguage = $user["preferred_language"];
                if (!isset(language_options()[$preferredLanguage])) {
                    $preferredLanguage = "en";
                }
                $_SESSION["language"] = $preferredLanguage;
                $_SESSION["user"] = [
                    "id" => (int)$user["id"],
                    "username" => $user["username"],
                    "display_name" => $user["display_name"] !== "" ? $user["display_name"] : $user["username"],
                    "is_admin" => (int)$user["is_admin"]
                ];
                set_flash(t("Вы вошли в аккаунт."));
                redirect_to($next);
            }
        }
    }
}

$pageTitle = $mode === "register" ? "Регистрация" : "Вход";
require __DIR__ . "/partials/header.php";
?>
<main class="content-page auth-wrap">
    <section class="auth-card">
        <h1><?= t($mode === "register" ? "Создать аккаунт" : "С возвращением") ?></h1>
        <div class="auth-tabs">
            <a class="<?= $mode === "login" ? "active" : "" ?>" href="auth.php?mode=login&next=<?= urlencode($next) ?>"><?= t("Войти") ?></a>
            <a class="<?= $mode === "register" ? "active" : "" ?>" href="auth.php?mode=register&next=<?= urlencode($next) ?>"><?= t("Регистрация") ?></a>
        </div>
        <?php if ($error !== ""): ?><div class="form-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form class="auth-form" method="post" action="auth.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="mode" value="<?= e($mode) ?>">
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <?php if ($mode === "register"): ?>
                <label><?= t("Имя пользователя") ?>
                    <input type="text" name="username" minlength="3" maxlength="40" autocomplete="username" required value="<?= e(request_string($_POST, "username")) ?>">
                </label>
                <label><?= t("Электронная почта") ?>
                    <input type="email" name="email" maxlength="190" autocomplete="email" required value="<?= e(request_string($_POST, "email")) ?>">
                </label>
                <label><?= t("Пароль") ?>
                    <input type="password" name="password" minlength="8" autocomplete="new-password" required>
                </label>
                <label><?= t("Повторите пароль") ?>
                    <input type="password" name="confirm_password" minlength="8" autocomplete="new-password" required>
                </label>
            <?php else: ?>
                <label><?= t("Имя пользователя или почта") ?>
                    <input type="text" name="login" autocomplete="username" required value="<?= e(request_string($_POST, "login")) ?>">
                </label>
                <label><?= t("Пароль") ?>
                    <input type="password" name="password" autocomplete="current-password" required>
                </label>
            <?php endif; ?>
            <button class="button button-primary button-full" type="submit"><?= t($mode === "register" ? "Зарегистрироваться" : "Войти в аккаунт") ?></button>
        </form>
    </section>
</main>
<?php require __DIR__ . "/partials/footer.php"; ?>
