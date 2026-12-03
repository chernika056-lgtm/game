<?php
require_once __DIR__ . "/config.php";

$token = request_string($_POST, "token", request_string($_GET, "token"));
$tokenIsValid = preg_match('/^[a-f0-9]{64}$/', $token) === 1;
$error = "";
$verified = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrf_valid($_POST["csrf_token"] ?? null)) {
        $error = t("Форма устарела. Обновите страницу и попробуйте ещё раз.");
    } elseif (!$tokenIsValid) {
        $error = t("Ссылка для подтверждения недействительна или устарела.");
    } else {
        $tokenHash = hash("sha256", $token);
        $conn->begin_transaction();
        $stmt = $conn->prepare(
            "SELECT id, pending_email
             FROM users
             WHERE email_verification_token_hash = ?
               AND email_verification_expires_at > NOW()
             LIMIT 1
             FOR UPDATE"
        );
        $stmt->bind_param("s", $tokenHash);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user) {
            $conn->rollback();
            $error = t("Ссылка для подтверждения недействительна или устарела.");
        } else {
            $conflict = false;
            if ($user["pending_email"] !== null) {
                $duplicate = $conn->prepare(
                    "SELECT id FROM users
                     WHERE id <> ? AND (email = ? OR pending_email = ?)
                     LIMIT 1"
                );
                $duplicate->bind_param("iss", $user["id"], $user["pending_email"], $user["pending_email"]);
                $duplicate->execute();
                $conflict = (bool)$duplicate->get_result()->fetch_assoc();
            }

            if ($conflict) {
                $conn->rollback();
                $error = t("Этот адрес электронной почты уже используется.");
            } else {
                $update = $conn->prepare(
                    "UPDATE users
                     SET email = COALESCE(pending_email, email),
                         pending_email = NULL,
                         is_email_verified = 1,
                         email_verification_token_hash = NULL,
                         email_verification_expires_at = NULL,
                         email_verification_sent_at = NULL
                     WHERE id = ?"
                );
                $update->bind_param("i", $user["id"]);
                $update->execute();
                $conn->commit();
                $verified = true;
                set_flash(t("Электронная почта подтверждена. Теперь вы можете войти."));
            }
        }
    }
} elseif (!$tokenIsValid) {
    $error = t("Ссылка для подтверждения недействительна или устарела.");
} else {
    $tokenHash = hash("sha256", $token);
    $stmt = $conn->prepare(
        "SELECT id FROM users
         WHERE email_verification_token_hash = ?
           AND email_verification_expires_at > NOW()
         LIMIT 1"
    );
    $stmt->bind_param("s", $tokenHash);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_assoc()) {
        $error = t("Ссылка для подтверждения недействительна или устарела.");
    }
}

$pageTitle = t("Подтверждение электронной почты");
require __DIR__ . "/partials/header.php";
?>
<main class="content-page auth-wrap">
    <section class="auth-card">
        <?php if ($verified): ?>
            <h1><?= t("Электронная почта подтверждена. Теперь вы можете войти.") ?></h1>
            <a class="button button-primary button-full" href="auth.php"><?= t("Войти") ?></a>
        <?php elseif ($error !== ""): ?>
            <h1><?= t("Ссылка для подтверждения недействительна или устарела.") ?></h1>
            <div class="form-error" role="alert"><?= e($error) ?></div>
            <a class="button button-primary button-full" href="auth.php"><?= t("Войти") ?></a>
        <?php else: ?>
            <h1><?= t("Подтвердить адрес электронной почты?") ?></h1>
            <p><?= t("Нажмите кнопку, чтобы подтвердить адрес и завершить действие.") ?></p>
            <form class="auth-form" method="post" action="verify-email.php">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <button class="button button-primary button-full" type="submit"><?= t("Подтвердить почту") ?></button>
            </form>
        <?php endif; ?>
    </section>
</main>
<?php require __DIR__ . "/partials/footer.php"; ?>
