<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli("localhost", "root", "", "gamezone_store");
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $exception) {
    http_response_code(500);
    exit("Не удалось подключиться к базе данных. Импортируйте файл gamezone.sql в phpMyAdmin и проверьте настройки в config.php.");
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . "/i18n.php";
require_once __DIR__ . "/game_translations.php";
if (empty($_SESSION["language"])) {
    $_SESSION["language"] = detect_language(
        $_SERVER["HTTP_ACCEPT_LANGUAGE"] ?? "",
        language_options()
    );
}

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function request_string($source, $key, $default = "")
{
    $value = $source[$key] ?? $default;
    return is_string($value) ? $value : $default;
}

function currency_settings()
{
    // Fixed approximate demo rates; catalog prices are stored in RUB.
    static $currencies = [
        "pl" => ["code" => "PLN", "symbol" => "zł", "rate" => 0.04, "decimals" => 2, "decimal_separator" => ",", "thousands_separator" => " ", "prefix" => false],
        "en" => ["code" => "USD", "symbol" => "$", "rate" => 0.01, "decimals" => 2, "decimal_separator" => ".", "thousands_separator" => ",", "prefix" => true],
        "de" => ["code" => "EUR", "symbol" => "€", "rate" => 0.01, "decimals" => 2, "decimal_separator" => ",", "thousands_separator" => ".", "prefix" => false],
        "ru" => ["code" => "RUB", "symbol" => "₽", "rate" => 1.0, "decimals" => 0, "decimal_separator" => ",", "thousands_separator" => " ", "prefix" => false],
        "uk" => ["code" => "UAH", "symbol" => "₴", "rate" => 0.42, "decimals" => 2, "decimal_separator" => ",", "thousands_separator" => " ", "prefix" => false],
        "es" => ["code" => "EUR", "symbol" => "€", "rate" => 0.01, "decimals" => 2, "decimal_separator" => ",", "thousands_separator" => ".", "prefix" => false]
    ];

    return $currencies[active_language()];
}

function currency_code()
{
    return currency_settings()["code"];
}

function currency_symbol()
{
    return currency_settings()["symbol"];
}

function price_from_base_currency($amount)
{
    return (float)$amount * currency_settings()["rate"];
}

function price_to_base_currency($amount)
{
    return round((float)$amount / currency_settings()["rate"], 2);
}

function format_price($amount)
{
    $currency = currency_settings();
    $formatted = number_format(
        price_from_base_currency($amount),
        $currency["decimals"],
        $currency["decimal_separator"],
        $currency["thousands_separator"]
    );

    return $currency["prefix"]
        ? $currency["symbol"] . $formatted
        : $formatted . " " . $currency["symbol"];
}

function format_price_input($amount)
{
    return number_format(price_from_base_currency($amount), 2, ".", "");
}

function currency_filter_placeholder($translationKey)
{
    $label = t($translationKey);
    if (strpos($label, "₽") !== false) {
        return str_replace("₽", currency_symbol(), $label);
    }

    return $label . " " . currency_symbol();
}

function csrf_token()
{
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf_token"];
}

function csrf_valid($token)
{
    return isset($_SESSION["csrf_token"]) && is_string($token)
        && hash_equals($_SESSION["csrf_token"], $token);
}

function email_verification_url($token)
{
    $baseUrl = getenv("GAMEZONE_BASE_URL");
    if ($baseUrl === false || $baseUrl === "") {
        $baseUrl = "http://127.0.0.1:8000";
    }

    return rtrim($baseUrl, "/") . "/verify-email.php?token=" . rawurlencode($token);
}

function send_verification_email($recipient, $verificationUrl)
{
    $host = getenv("GAMEZONE_SMTP_HOST");
    $host = $host !== false && $host !== "" ? $host : "127.0.0.1";
    $port = getenv("GAMEZONE_SMTP_PORT");
    $port = $port !== false && ctype_digit($port) ? (int)$port : 1025;
    $from = getenv("GAMEZONE_MAIL_FROM");
    $from = $from !== false && filter_var($from, FILTER_VALIDATE_EMAIL)
        ? $from
        : "no-reply@gamezone.local";
    $timeout = 5;

    $connection = @fsockopen($host, $port, $errorCode, $errorMessage, $timeout);
    if (!$connection) {
        throw new RuntimeException("Mailpit SMTP connection failed ({$errorCode}): {$errorMessage}");
    }

    stream_set_timeout($connection, $timeout);
    $expect = static function ($expectedCodes) use ($connection) {
        $response = "";
        do {
            $line = fgets($connection, 515);
            if ($line === false) {
                throw new RuntimeException("Mailpit SMTP server closed the connection.");
            }
            $response .= $line;
        } while (isset($line[3]) && $line[3] === "-");

        $code = (int)substr($response, 0, 3);
        if (!in_array($code, $expectedCodes, true)) {
            throw new RuntimeException("Mailpit SMTP server returned an unexpected response: " . trim($response));
        }
    };
    $command = static function ($value, $expectedCodes) use ($connection, $expect) {
        if (fwrite($connection, $value . "\r\n") === false) {
            throw new RuntimeException("Could not send a command to the Mailpit SMTP server.");
        }
        $expect($expectedCodes);
    };

    try {
        $expect([220]);
        $command("EHLO gamezone.local", [250]);
        $command("MAIL FROM:<{$from}>", [250]);
        $command("RCPT TO:<{$recipient}>", [250, 251]);
        $command("DATA", [354]);

        $subject = "=?UTF-8?B?" . base64_encode(t("Подтверждение электронной почты GameZone")) . "?=";
        $body = t("Чтобы подтвердить адрес электронной почты, откройте ссылку:")
            . "\r\n\r\n" . $verificationUrl
            . "\r\n\r\n" . t("Ссылка действительна 24 часа.");
        $message = implode("\r\n", [
            "From: GameZone <{$from}>",
            "To: <{$recipient}>",
            "Subject: {$subject}",
            "MIME-Version: 1.0",
            "Content-Type: text/plain; charset=UTF-8",
            "Content-Transfer-Encoding: 8bit",
            "",
            preg_replace('/^\./m', '..', str_replace(["\r\n", "\r", "\n"], "\r\n", $body))
        ]);
        if (fwrite($connection, $message . "\r\n.\r\n") === false) {
            throw new RuntimeException("Could not send the verification email through Mailpit.");
        }
        $expect([250]);
        $command("QUIT", [221]);
    } finally {
        fclose($connection);
    }
}

function redirect_to($url)
{
    header("Location: " . $url);
    exit;
}

function safe_return_url($url, $fallback = "index.php")
{
    if (is_string($url) && preg_match('/^(?:index|game|about|cart|checkout|profile|auth|admin)\.php(?:\?[a-zA-Z0-9_.=&%+-]*)?$/', $url)) {
        return $url;
    }

    return $fallback;
}

function require_login()
{
    if (!empty($_SESSION["user"]["id"])) {
        $userId = (int)$_SESSION["user"]["id"];
        $stmt = $GLOBALS["conn"]->prepare(
            "SELECT username, display_name, is_admin FROM users WHERE id = ?"
        );
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user) {
            $_SESSION["user"]["username"] = $user["username"];
            $_SESSION["user"]["display_name"] = $user["display_name"] !== ""
                ? $user["display_name"]
                : $user["username"];
            $_SESSION["user"]["is_admin"] = (int)$user["is_admin"];
            return;
        }

        unset($_SESSION["user"]);
        set_flash(t("Аккаунт не найден. Войдите снова."), "error");
    }

    $page = basename(request_string($_SERVER, "PHP_SELF", "index.php"));
    $allowedPages = ["index.php", "game.php", "about.php", "cart.php", "checkout.php", "profile.php", "admin.php"];
    if (!in_array($page, $allowedPages, true)) {
        $page = "index.php";
    }

    $query = [];
    foreach ($_GET as $key => $value) {
        if (is_string($key) && (is_string($value) || is_int($value) || is_float($value))) {
            $query[$key] = $value;
        }
    }

    $returnTo = $page . ($query ? "?" . http_build_query($query) : "");
    redirect_to("auth.php?next=" . urlencode(safe_return_url($returnTo)));
}

function require_admin()
{
    require_login();

    if (empty($_SESSION["user"]["is_admin"])) {
        http_response_code(403);
        $pageTitle = t("Доступ запрещён");
        require __DIR__ . "/partials/header.php";
        echo '<main class="content-page"><div class="empty-state"><h1>' . e(t("Доступ запрещён")) . '</h1><p>' . e(t("Эта страница доступна только администратору.")) . '</p><a class="button button-primary" href="index.php">' . e(t("Вернуться в магазин")) . '</a></div></main>';
        require __DIR__ . "/partials/footer.php";
        exit;
    }
}

function set_flash($message, $type = "success")
{
    $_SESSION["flash"] = ["message" => $message, "type" => $type];
}

function get_flash()
{
    $flash = $_SESSION["flash"] ?? null;
    unset($_SESSION["flash"]);
    return $flash;
}

function cart_count()
{
    $count = 0;
    foreach ($_SESSION["cart"] ?? [] as $quantity) {
        $count += (int)$quantity;
    }

    return $count;
}

function cart_items($conn)
{
    $items = [];
    foreach ($_SESSION["cart"] ?? [] as $id => $quantity) {
        $id = (int)$id;
        $quantity = max(1, min(99, (int)$quantity));
        if ($id < 1) {
            continue;
        }

        $stmt = $conn->prepare(
            "SELECT id, title, price, image FROM games WHERE id = ?"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $game = $stmt->get_result()->fetch_assoc();
        if ($game) {
            $game["quantity"] = $quantity;
            $game["line_total"] = (float)$game["price"] * $quantity;
            $items[] = $game;
        } else {
            unset($_SESSION["cart"][$id]);
        }
    }

    return $items;
}

function game_image($filename)
{
    $filename = basename((string)$filename);
    $path = __DIR__ . "/assets/images/games/" . $filename;
    if ($filename !== "" && is_file($path)) {
        return "assets/images/games/" . rawurlencode($filename);
    }

    return "assets/images/games/image.png";
}

function user_avatar($userId)
{
    $userId = (int)$userId;
    $directory = __DIR__ . DIRECTORY_SEPARATOR . "assets" . DIRECTORY_SEPARATOR . "images" . DIRECTORY_SEPARATOR . "avatars";
    $avatarFiles = $userId > 0
        ? glob($directory . DIRECTORY_SEPARATOR . "user-" . $userId . ".*")
        : [];
    $avatarPath = "";
    $avatarModified = -1;
    $allowedExtensions = ["avif", "gif", "jpg", "png", "webp"];

    foreach ($avatarFiles as $file) {
        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (!is_file($file) || !in_array($extension, $allowedExtensions, true)) {
            continue;
        }

        $modified = filemtime($file);
        if ($modified !== false && $modified > $avatarModified) {
            $avatarPath = $file;
            $avatarModified = $modified;
        }
    }

    return $avatarPath !== ""
        ? "assets/images/avatars/" . rawurlencode(basename($avatarPath))
        : "assets/gifs/duckyy.gif";
}
