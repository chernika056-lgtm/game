<?php
require_once __DIR__ . "/config.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !csrf_valid($_POST["csrf_token"] ?? null)) {
    set_flash(t("Форма устарела. Обновите страницу и попробуйте ещё раз."), "error");
    redirect_to("index.php");
}

$language = request_string($_POST, "language");
if (!isset(language_options()[$language])) {
    set_flash(t("Выберите язык из списка."), "error");
    redirect_to("index.php");
}

$_SESSION["language"] = $language;
if (!empty($_SESSION["user"]["id"])) {
    $userId = (int)$_SESSION["user"]["id"];
    $stmt = $conn->prepare("UPDATE users SET preferred_language = ? WHERE id = ?");
    $stmt->bind_param("si", $language, $userId);
    $stmt->execute();
}

$returnTo = safe_return_url(request_string($_POST, "return_to"), "index.php");
redirect_to($returnTo);
