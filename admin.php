<?php
require_once __DIR__ . "/config.php";
require_admin();

$tab = request_string($_GET, "tab", "games");
if (!in_array($tab, ["games", "users"], true)) {
    $tab = "games";
}

$error = "";
$genres = $conn->query("SELECT id, name FROM genres ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$publishers = $conn->query("SELECT id, name FROM publishers ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$genreIds = array_map("intval", array_column($genres, "id"));
$publisherIds = array_map("intval", array_column($publishers, "id"));
$imageDirectory = __DIR__ . DIRECTORY_SEPARATOR . "assets" . DIRECTORY_SEPARATOR . "images" . DIRECTORY_SEPARATOR . "games";
$availableImages = [];
foreach (glob($imageDirectory . DIRECTORY_SEPARATOR . "*") as $imagePath) {
    if (!is_file($imagePath)) {
        continue;
    }
    $extension = strtolower(pathinfo($imagePath, PATHINFO_EXTENSION));
    if (in_array($extension, ["avif", "gif", "jpeg", "jpg", "png", "webp"], true)) {
        $availableImages[] = basename($imagePath);
    }
}
sort($availableImages, SORT_NATURAL | SORT_FLAG_CASE);

$deleteUploadedCover = static function ($image) use ($conn, $imageDirectory) {
    if (!preg_match('/^admin-[a-f0-9]{24}\.(?:avif|gif|jpg|png|webp)$/', (string)$image)) {
        return;
    }

    $stmt = $conn->prepare("SELECT id FROM games WHERE image = ? LIMIT 1");
    $stmt->bind_param("s", $image);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_assoc()) {
        $path = $imageDirectory . DIRECTORY_SEPARATOR . $image;
        if (is_file($path) && !unlink($path)) {
            error_log("GameZone could not remove unused uploaded cover: " . $path);
        }
    }
};

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tab = request_string($_POST, "tab", "games");
    $tab = in_array($tab, ["games", "users"], true) ? $tab : "games";

    if (!csrf_valid($_POST["csrf_token"] ?? null)) {
        $error = t("Форма устарела. Обновите страницу и попробуйте ещё раз.");
    } else {
        $action = request_string($_POST, "action");

        if ($action === "save_game") {
            $gameId = filter_var(request_string($_POST, "game_id", "0"), FILTER_VALIDATE_INT);
            $gameId = $gameId !== false && $gameId > 0 ? $gameId : 0;
            $title = trim(request_string($_POST, "title"));
            $publisherId = filter_var(request_string($_POST, "publisher_id"), FILTER_VALIDATE_INT);
            $genreId = filter_var(request_string($_POST, "genre_id"), FILTER_VALIDATE_INT);
            $priceText = trim(request_string($_POST, "price"));
            $shortDescription = trim(request_string($_POST, "short_description"));
            $description = trim(request_string($_POST, "description"));
            $releaseDate = request_string($_POST, "release_date");
            $image = request_string($_POST, "image");
            $featured = isset($_POST["featured"]) ? 1 : 0;
            $upload = $_FILES["cover"] ?? null;
            $hasUploadedCover = $upload && $upload["error"] !== UPLOAD_ERR_NO_FILE;
            $existingGame = null;

            if ($gameId > 0) {
                $stmt = $conn->prepare("SELECT id, image FROM games WHERE id = ?");
                $stmt->bind_param("i", $gameId);
                $stmt->execute();
                $existingGame = $stmt->get_result()->fetch_assoc();
                if (!$existingGame) {
                    $error = t("Игра не найдена.");
                }
            }

            $priceInput = filter_var($priceText, FILTER_VALIDATE_FLOAT);
            $price = $priceInput !== false ? price_to_base_currency($priceInput) : false;
            $date = DateTimeImmutable::createFromFormat("!Y-m-d", $releaseDate);
            $dateErrors = DateTimeImmutable::getLastErrors();
            $validDate = $date !== false
                && $date->format("Y-m-d") === $releaseDate
                && ($dateErrors === false || ($dateErrors["warning_count"] === 0 && $dateErrors["error_count"] === 0));

            if ($error === "" && (mb_strlen($title) < 1 || mb_strlen($title) > 180)) {
                $error = t("Название игры должно содержать от 1 до 180 символов.");
            } elseif ($error === "" && ($publisherId === false || !in_array((int)$publisherId, $publisherIds, true))) {
                $error = t("Выберите издателя из списка.");
            } elseif ($error === "" && ($genreId === false || !in_array((int)$genreId, $genreIds, true))) {
                $error = t("Выберите жанр из списка.");
            } elseif ($error === "" && (!preg_match('/^\d+(?:\.\d{1,2})?$/D', $priceText) || $priceInput === false || $priceInput < 0 || $priceInput > 99999999.99 || $price === false || $price > 99999999.99)) {
                $error = t("Укажите цену от 0 до 99 999 999,99 с точностью до двух знаков.");
            } elseif ($error === "" && ($shortDescription === "" || mb_strlen($shortDescription) > 255 || mb_strlen($description) > 10000)) {
                $error = t("Краткое описание обязательно; проверьте длину описаний.");
            } elseif ($error === "" && !$validDate) {
                $error = t("Укажите корректную дату выхода.");
            } elseif ($error === "" && $image !== "" && !in_array($image, $availableImages, true)) {
                $error = t("Выберите изображение из списка или загрузите файл.");
            } elseif ($error === "" && $image === "" && !$existingGame && !$hasUploadedCover) {
                $error = t("Выберите изображение или загрузите файл обложки.");
            }

            if ($error === "") {
                $duplicate = $conn->prepare("SELECT id FROM games WHERE title = ? AND id <> ? LIMIT 1");
                $duplicate->bind_param("si", $title, $gameId);
                $duplicate->execute();
                if ($duplicate->get_result()->fetch_assoc()) {
                    $error = t("Игра с таким названием уже есть в каталоге.");
                }
            }

            if ($error === "" && $upload && $upload["error"] !== UPLOAD_ERR_NO_FILE) {
                if ($upload["error"] !== UPLOAD_ERR_OK) {
                    $error = t("Не удалось загрузить изображение.");
                } elseif ($upload["size"] > 5 * 1024 * 1024 || !is_uploaded_file($upload["tmp_name"])) {
                    $error = t("Изображение должно быть не больше 5 МБ.");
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
                        $image = "admin-" . bin2hex(random_bytes(12)) . "." . $extensionsByMime[$mime];
                        $destination = $imageDirectory . DIRECTORY_SEPARATOR . $image;
                        if (!move_uploaded_file($upload["tmp_name"], $destination)) {
                            $error = t("Не удалось сохранить загруженное изображение.");
                        }
                    }
                }
            } elseif ($error === "" && $image === "" && $existingGame) {
                $image = $existingGame["image"];
            }

            if ($error === "") {
                if ($gameId > 0) {
                    $stmt = $conn->prepare(
                        "UPDATE games
                         SET title = ?, publisher_id = ?, genre_id = ?, price = ?, short_description = ?,
                             description = ?, release_date = ?, image = ?, featured = ?
                         WHERE id = ?"
                    );
                    $stmt->bind_param(
                        "siidssssii",
                        $title,
                        $publisherId,
                        $genreId,
                        $price,
                        $shortDescription,
                        $description,
                        $releaseDate,
                        $image,
                        $featured,
                        $gameId
                    );
                    $stmt->execute();
                    if ($existingGame["image"] !== $image) {
                        $deleteUploadedCover($existingGame["image"]);
                    }
                    set_flash(t("Информация об игре обновлена."));
                } else {
                    $stmt = $conn->prepare(
                        "INSERT INTO games
                            (title, publisher_id, genre_id, price, short_description, description, release_date, image, featured)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                    );
                    $stmt->bind_param(
                        "siidssssi",
                        $title,
                        $publisherId,
                        $genreId,
                        $price,
                        $shortDescription,
                        $description,
                        $releaseDate,
                        $image,
                        $featured
                    );
                    $stmt->execute();
                    set_flash(t("Игра добавлена в каталог."));
                }
                redirect_to("admin.php?tab=games");
            }
        } elseif ($action === "delete_game") {
            $gameId = filter_var(request_string($_POST, "game_id"), FILTER_VALIDATE_INT);
            if ($gameId === false || $gameId < 1 || request_string($_POST, "confirm") !== "1") {
                $error = t("Подтвердите удаление игры.");
            } else {
                $stmt = $conn->prepare("SELECT image FROM games WHERE id = ?");
                $stmt->bind_param("i", $gameId);
                $stmt->execute();
                $game = $stmt->get_result()->fetch_assoc();
                if (!$game) {
                    $error = t("Игра не найдена.");
                } else {
                    $stmt = $conn->prepare("DELETE FROM games WHERE id = ?");
                    $stmt->bind_param("i", $gameId);
                    $stmt->execute();
                    $deleteUploadedCover($game["image"]);
                    set_flash(t("Игра удалена из каталога."));
                    redirect_to("admin.php?tab=games");
                }
            }
        } elseif ($action === "toggle_admin") {
            $targetId = filter_var(request_string($_POST, "user_id"), FILTER_VALIDATE_INT);
            $currentId = (int)$_SESSION["user"]["id"];
            if ($targetId === false || $targetId < 1 || $targetId === $currentId) {
                $error = t("Нельзя изменить роль своей учётной записи.");
            } else {
                $conn->begin_transaction();
                $adminRows = $conn->query("SELECT id FROM users WHERE is_admin = 1 FOR UPDATE");
                $targetStmt = $conn->prepare("SELECT is_admin FROM users WHERE id = ? FOR UPDATE");
                $targetStmt->bind_param("i", $targetId);
                $targetStmt->execute();
                $target = $targetStmt->get_result()->fetch_assoc();

                if (!$target) {
                    $conn->rollback();
                    $error = t("Пользователь не найден.");
                } elseif ((int)$target["is_admin"] === 1 && $adminRows->num_rows <= 1) {
                    $conn->rollback();
                    $error = t("Нельзя снять права у последнего администратора.");
                } else {
                    $newRole = (int)$target["is_admin"] === 1 ? 0 : 1;
                    $update = $conn->prepare("UPDATE users SET is_admin = ? WHERE id = ?");
                    $update->bind_param("ii", $newRole, $targetId);
                    $update->execute();
                    $conn->commit();
                    set_flash($newRole ? t("Права администратора выданы.") : t("Права администратора сняты."));
                    redirect_to("admin.php?tab=users");
                }
            }
        } elseif ($action === "delete_user") {
            $targetId = filter_var(request_string($_POST, "user_id"), FILTER_VALIDATE_INT);
            $currentId = (int)$_SESSION["user"]["id"];
            if ($targetId === false || $targetId < 1 || $targetId === $currentId) {
                $error = t("Нельзя удалить свою учётную запись.");
            } elseif (request_string($_POST, "confirm") !== "1") {
                $error = t("Подтвердите удаление пользователя.");
            } else {
                $stmt = $conn->prepare("SELECT is_admin FROM users WHERE id = ?");
                $stmt->bind_param("i", $targetId);
                $stmt->execute();
                $target = $stmt->get_result()->fetch_assoc();
                if (!$target) {
                    $error = t("Пользователь не найден.");
                } elseif ((int)$target["is_admin"] === 1) {
                    $error = t("Сначала снимите с пользователя права администратора.");
                } else {
                    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->bind_param("i", $targetId);
                    $stmt->execute();
                    set_flash(t("Пользователь удалён вместе с историей его заказов."));
                    redirect_to("admin.php?tab=users");
                }
            }
        } else {
            $error = t("Не удалось выполнить действие.");
        }
    }
}

$editGame = null;
if ($tab === "games") {
    $editId = filter_var(request_string($_GET, "edit"), FILTER_VALIDATE_INT);
    if ($editId !== false && $editId > 0) {
        $stmt = $conn->prepare("SELECT * FROM games WHERE id = ?");
        $stmt->bind_param("i", $editId);
        $stmt->execute();
        $editGame = $stmt->get_result()->fetch_assoc();
    }
}

$gameSearch = trim(request_string($_GET, "q"));
$gameSort = request_string($_GET, "sort", "newest");
$gameSortOptions = [
    "newest" => "g.id DESC",
    "title" => "g.title ASC",
    "price_asc" => "g.price ASC",
    "price_desc" => "g.price DESC"
];
$gameOrderBy = $gameSortOptions[$gameSort] ?? $gameSortOptions["newest"];
$gameStmt = $conn->prepare(
    "SELECT g.id, g.title, g.price, g.image, g.featured, ge.name AS genre_name, p.name AS publisher_name
     FROM games g
     JOIN genres ge ON ge.id = g.genre_id
     JOIN publishers p ON p.id = g.publisher_id
     WHERE (? = '' OR g.title LIKE ? OR p.name LIKE ? OR ge.name LIKE ?)
     ORDER BY " . $gameOrderBy . " LIMIT 100"
);
$gameTerm = "%" . $gameSearch . "%";
$gameStmt->bind_param("ssss", $gameSearch, $gameTerm, $gameTerm, $gameTerm);
$gameStmt->execute();
$games = $gameStmt->get_result();

$userSearch = trim(request_string($_GET, "user_q"));
$userRole = request_string($_GET, "role", "all");
if (!in_array($userRole, ["all", "admin", "user"], true)) {
    $userRole = "all";
}
$userSort = request_string($_GET, "user_sort", "newest");
$userSortOptions = [
    "newest" => "u.created_at DESC",
    "oldest" => "u.created_at ASC",
    "username" => "u.username ASC"
];
$userOrderBy = $userSortOptions[$userSort] ?? $userSortOptions["newest"];
$page = filter_var(request_string($_GET, "page", "1"), FILTER_VALIDATE_INT);
$page = $page !== false ? max(1, $page) : 1;
$perPage = 50;
$userWhere = [];
$userParams = [];
$userTypes = "";
if ($userSearch !== "") {
    $userWhere[] = "(u.username LIKE ? OR u.email LIKE ? OR u.display_name LIKE ?)";
    $userTerm = "%" . $userSearch . "%";
    array_push($userParams, $userTerm, $userTerm, $userTerm);
    $userTypes .= "sss";
}
if ($userRole === "admin") {
    $userWhere[] = "u.is_admin = 1";
} elseif ($userRole === "user") {
    $userWhere[] = "u.is_admin = 0";
}
$userWhereSql = $userWhere ? " WHERE " . implode(" AND ", $userWhere) : "";
$countStmt = $conn->prepare("SELECT COUNT(*) AS total FROM users u" . $userWhereSql);
if ($userParams) {
    $countArguments = [$userTypes];
    foreach ($userParams as $index => $value) {
        $countArguments[] = &$userParams[$index];
    }
    call_user_func_array([$countStmt, "bind_param"], $countArguments);
}
$countStmt->execute();
$userCount = (int)$countStmt->get_result()->fetch_assoc()["total"];
$pageCount = max(1, (int)ceil($userCount / $perPage));
$page = min($page, $pageCount);
$offset = ($page - 1) * $perPage;
$userStmt = $conn->prepare(
    "SELECT u.id, u.username, u.display_name, u.email, u.is_admin, u.created_at,
            COUNT(o.id) AS order_count
     FROM users u
     LEFT JOIN orders o ON o.user_id = u.id" . $userWhereSql . "
     GROUP BY u.id, u.username, u.display_name, u.email, u.is_admin, u.created_at
     ORDER BY " . $userOrderBy . " LIMIT ? OFFSET ?"
);
$userParams[] = $perPage;
$userParams[] = $offset;
$userTypes .= "ii";
$userArguments = [$userTypes];
foreach ($userParams as $index => $value) {
    $userArguments[] = &$userParams[$index];
}
call_user_func_array([$userStmt, "bind_param"], $userArguments);
$userStmt->execute();
$users = $userStmt->get_result();

$totalGames = (int)$conn->query("SELECT COUNT(*) AS total FROM games")->fetch_assoc()["total"];
$totalUsers = (int)$conn->query("SELECT COUNT(*) AS total FROM users")->fetch_assoc()["total"];
$pageTitle = t("Админ-панель");
require __DIR__ . "/partials/header.php";
?>
<main class="content-page admin-page">
    <div class="admin-heading">
        <div>
            <span class="eyebrow"><?= t("УПРАВЛЕНИЕ GAMEZONE") ?></span>
            <h1><?= t("Админ-панель") ?></h1>
        </div>
        <a class="button button-small" href="index.php"><?= t("В магазин") ?></a>
    </div>

    <div class="admin-stats">
        <div class="admin-stat"><span><?= t("Игр в каталоге") ?></span><strong><?= $totalGames ?></strong></div>
        <div class="admin-stat"><span><?= t("Зарегистрированных пользователей") ?></span><strong><?= $totalUsers ?></strong></div>
    </div>

    <nav class="admin-tabs" aria-label="<?= e(t("Управление")) ?>">
        <a class="<?= $tab === "games" ? "active" : "" ?>" href="admin.php?tab=games"><?= t("Игры") ?></a>
        <a class="<?= $tab === "users" ? "active" : "" ?>" href="admin.php?tab=users"><?= t("Пользователи") ?></a>
    </nav>

    <?php if ($error !== ""): ?><div class="form-error" role="alert"><?= e($error) ?></div><?php endif; ?>

    <?php if ($tab === "games"): ?>
        <section class="admin-card">
            <div class="admin-section-heading">
                <div>
                    <span class="eyebrow"><?= t("КАТАЛОГ") ?></span>
                    <h2><?= $editGame ? t("Редактировать игру") : t("Добавить игру") ?></h2>
                </div>
                <?php if ($editGame): ?><a class="button button-small" href="admin.php?tab=games"><?= t("Отмена") ?></a><?php endif; ?>
            </div>
            <form class="admin-form" method="post" action="admin.php?tab=games<?= $editGame ? "&edit=" . (int)$editGame["id"] : "" ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="tab" value="games">
                <input type="hidden" name="action" value="save_game">
                <input type="hidden" name="game_id" value="<?= (int)($editGame["id"] ?? 0) ?>">
                <div class="admin-form-grid">
                    <label><?= t("Название") ?>
                        <input name="title" maxlength="180" required value="<?= e(request_string($_POST, "title", $editGame["title"] ?? "")) ?>">
                    </label>
                    <label><?= t("Издатель") ?>
                        <select name="publisher_id" required>
                            <option value=""><?= t("Выберите издателя") ?></option>
                            <?php foreach ($publishers as $publisher): ?>
                                <?php $selectedPublisher = request_string($_POST, "publisher_id", (string)($editGame["publisher_id"] ?? "")); ?>
                                <option value="<?= (int)$publisher["id"] ?>" <?= $selectedPublisher === (string)$publisher["id"] ? "selected" : "" ?>><?= e($publisher["name"]) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label><?= t("Жанр") ?>
                        <select name="genre_id" required>
                            <option value=""><?= t("Выберите жанр") ?></option>
                            <?php foreach ($genres as $genre): ?>
                                <?php $selectedGenre = request_string($_POST, "genre_id", (string)($editGame["genre_id"] ?? "")); ?>
                                <option value="<?= (int)$genre["id"] ?>" <?= $selectedGenre === (string)$genre["id"] ? "selected" : "" ?>><?= e(t($genre["name"])) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label><?= t("Цена") ?> (<?= e(currency_code()) ?>)
                        <input type="number" name="price" min="0" max="<?= e(format_price_input(99999999.99)) ?>" step="0.01" required value="<?= e(request_string($_POST, "price", $editGame ? format_price_input($editGame["price"]) : "")) ?>">
                    </label>
                    <label><?= t("Дата выхода") ?>
                        <input type="date" name="release_date" required value="<?= e(request_string($_POST, "release_date", $editGame["release_date"] ?? "")) ?>">
                    </label>
                    <label class="admin-wide"><?= t("Краткое описание") ?>
                        <input name="short_description" maxlength="255" required value="<?= e(request_string($_POST, "short_description", $editGame["short_description"] ?? "")) ?>">
                    </label>
                    <label class="admin-wide"><?= t("Полное описание") ?>
                        <textarea name="description" rows="5" maxlength="10000"><?= e(request_string($_POST, "description", $editGame["description"] ?? "")) ?></textarea>
                    </label>
                    <label><?= t("Изображение из каталога") ?>
                        <?php $selectedImage = request_string($_POST, "image", $editGame["image"] ?? ""); ?>
                        <select name="image">
                            <option value=""><?= t("Без изображения") ?></option>
                            <?php foreach ($availableImages as $availableImage): ?>
                                <option value="<?= e($availableImage) ?>" <?= $selectedImage === $availableImage ? "selected" : "" ?>><?= e($availableImage) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label><?= t("Или загрузить изображение (до 5 МБ)") ?>
                        <input type="file" name="cover" accept="image/jpeg,image/png,image/gif,image/webp,image/avif">
                    </label>
                    <label class="admin-featured">
                        <input type="checkbox" name="featured" value="1" <?= isset($_POST["featured"]) ? "checked" : (!empty($editGame["featured"]) ? "checked" : "") ?>>
                        <?= t("Показывать в подборке популярных игр") ?>
                    </label>
                </div>
                <button class="button button-primary" type="submit"><?= $editGame ? t("Сохранить изменения") : t("Добавить игру") ?></button>
            </form>
        </section>

        <section class="admin-card">
            <div class="admin-section-heading">
                <div><span class="eyebrow"><?= t("КАТАЛОГ") ?></span><h2><?= t("Управление играми") ?></h2></div>
                <span class="admin-count"><?= $totalGames ?></span>
            </div>
            <form class="admin-filter" method="get" action="admin.php">
                <input type="hidden" name="tab" value="games">
                <label class="sr-only" for="game-search"><?= t("Поиск по игре, издателю или жанру") ?></label>
                <input id="game-search" type="search" name="q" placeholder="<?= e(t("Поиск по игре, издателю или жанру")) ?>" value="<?= e($gameSearch) ?>">
                <select name="sort" aria-label="<?= e(t("Сортировка")) ?>">
                    <option value="newest" <?= $gameSort === "newest" ? "selected" : "" ?>><?= t("Сначала добавленные") ?></option>
                    <option value="title" <?= $gameSort === "title" ? "selected" : "" ?>><?= t("По названию") ?></option>
                    <option value="price_asc" <?= $gameSort === "price_asc" ? "selected" : "" ?>><?= t("Цена: сначала дешевле") ?></option>
                    <option value="price_desc" <?= $gameSort === "price_desc" ? "selected" : "" ?>><?= t("Цена: сначала дороже") ?></option>
                </select>
                <button class="button button-primary" type="submit"><?= t("Найти") ?></button>
            </form>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th><?= t("Игра") ?></th><th><?= t("Издатель") ?></th><th><?= t("Жанр") ?></th><th><?= t("Цена") ?></th><th><?= t("Действия") ?></th></tr></thead>
                    <tbody>
                    <?php if ($games->num_rows === 0): ?>
                        <tr><td colspan="5"><?= t("Игры не найдены.") ?></td></tr>
                    <?php else: ?>
                        <?php while ($game = $games->fetch_assoc()): ?>
                            <tr>
                                <td><div class="admin-game-cell"><img src="<?= e(game_image($game["image"])) ?>" alt=""><div><strong><?= e($game["title"]) ?></strong><?php if ((int)$game["featured"] === 1): ?><small><?= t("Популярная") ?></small><?php endif; ?></div></div></td>
                                <td><?= e($game["publisher_name"]) ?></td>
                                <td><?= e(t($game["genre_name"])) ?></td>
                                <td><?= e(format_price($game["price"])) ?></td>
                                <td><div class="admin-row-actions">
                                    <a class="button button-small" href="admin.php?tab=games&edit=<?= (int)$game["id"] ?>"><?= t("Изменить") ?></a>
                                    <form method="post" action="admin.php?tab=games" class="admin-delete-form">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="tab" value="games">
                                        <input type="hidden" name="action" value="delete_game">
                                        <input type="hidden" name="game_id" value="<?= (int)$game["id"] ?>">
                                        <label><input type="checkbox" name="confirm" value="1" required> <?= t("Подтвердить") ?></label>
                                        <button class="button button-danger" type="submit"><?= t("Удалить") ?></button>
                                    </form>
                                </div></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($totalGames > 100): ?><p class="admin-note"><?= t("Для списка отображаются первые 100 игр. Используйте поиск, чтобы найти остальные.") ?></p><?php endif; ?>
        </section>
    <?php else: ?>
        <section class="admin-card">
            <div class="admin-section-heading">
                <div><span class="eyebrow"><?= t("АККАУНТЫ") ?></span><h2><?= t("Зарегистрированные пользователи") ?></h2></div>
                <span class="admin-count"><?= $userCount ?></span>
            </div>
            <form class="admin-filter" method="get" action="admin.php">
                <input type="hidden" name="tab" value="users">
                <label class="sr-only" for="user-search"><?= t("Поиск по имени или почте") ?></label>
                <input id="user-search" type="search" name="user_q" placeholder="<?= e(t("Поиск по имени или почте")) ?>" value="<?= e($userSearch) ?>">
                <select name="role" aria-label="<?= e(t("Тип аккаунта")) ?>">
                    <option value="all" <?= $userRole === "all" ? "selected" : "" ?>><?= t("Все аккаунты") ?></option>
                    <option value="user" <?= $userRole === "user" ? "selected" : "" ?>><?= t("Пользователи") ?></option>
                    <option value="admin" <?= $userRole === "admin" ? "selected" : "" ?>><?= t("Администраторы") ?></option>
                </select>
                <select name="user_sort" aria-label="<?= e(t("Сортировка")) ?>">
                    <option value="newest" <?= $userSort === "newest" ? "selected" : "" ?>><?= t("Сначала новые") ?></option>
                    <option value="oldest" <?= $userSort === "oldest" ? "selected" : "" ?>><?= t("Сначала старые") ?></option>
                    <option value="username" <?= $userSort === "username" ? "selected" : "" ?>><?= t("По имени") ?></option>
                </select>
                <button class="button button-primary" type="submit"><?= t("Применить") ?></button>
            </form>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th><?= t("Пользователь") ?></th><th><?= t("Электронная почта") ?></th><th><?= t("Заказы") ?></th><th><?= t("Дата регистрации") ?></th><th><?= t("Роль") ?></th><th><?= t("Действия") ?></th></tr></thead>
                    <tbody>
                    <?php if ($users->num_rows === 0): ?>
                        <tr><td colspan="6"><?= t("Пользователи не найдены.") ?></td></tr>
                    <?php else: ?>
                        <?php while ($user = $users->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?= e($user["display_name"] ?: $user["username"]) ?></strong><small>@<?= e($user["username"]) ?></small></td>
                                <td><?= e($user["email"]) ?></td>
                                <td><?= (int)$user["order_count"] ?></td>
                                <td><?= e(date("d.m.Y", strtotime($user["created_at"]))) ?></td>
                                <td><span class="admin-role <?= (int)$user["is_admin"] === 1 ? "is-admin" : "" ?>"><?= (int)$user["is_admin"] === 1 ? t("Администратор") : t("Пользователь") ?></span></td>
                                <td><div class="admin-row-actions">
                                    <?php if ((int)$user["id"] !== (int)$_SESSION["user"]["id"]): ?>
                                        <form method="post" action="admin.php?tab=users">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="tab" value="users">
                                            <input type="hidden" name="action" value="toggle_admin">
                                            <input type="hidden" name="user_id" value="<?= (int)$user["id"] ?>">
                                            <button class="button button-small" type="submit"><?= (int)$user["is_admin"] === 1 ? t("Снять права") : t("Сделать администратором") ?></button>
                                        </form>
                                        <?php if ((int)$user["is_admin"] !== 1): ?>
                                            <form method="post" action="admin.php?tab=users" class="admin-delete-form">
                                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                <input type="hidden" name="tab" value="users">
                                                <input type="hidden" name="action" value="delete_user">
                                                <input type="hidden" name="user_id" value="<?= (int)$user["id"] ?>">
                                                <label><input type="checkbox" name="confirm" value="1" required> <?= t("Подтвердить") ?></label>
                                                <button class="button button-danger" type="submit"><?= t("Удалить") ?></button>
                                            </form>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="admin-note"><?= t("Это ваш аккаунт") ?></span>
                                    <?php endif; ?>
                                </div></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($pageCount > 1): ?>
                <nav class="admin-pagination" aria-label="<?= e(t("Страницы пользователей")) ?>">
                    <?php for ($pageNumber = 1; $pageNumber <= $pageCount; $pageNumber++): ?>
                        <a class="<?= $pageNumber === $page ? "active" : "" ?>" href="<?= e("admin.php?" . http_build_query(["tab" => "users", "user_q" => $userSearch, "role" => $userRole, "user_sort" => $userSort, "page" => $pageNumber])) ?>"><?= $pageNumber ?></a>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
            <p class="admin-note"><?= t("Удаление пользователя также удаляет его историю заказов. Для удаления администратора сначала снимите с него права.") ?></p>
        </section>
    <?php endif; ?>
</main>
<?php require __DIR__ . "/partials/footer.php"; ?>
