<?php
require_once __DIR__ . "/config.php";
require_login();

$search = trim(request_string($_GET, "q"));
$genreId = filter_var(request_string($_GET, "genre"), FILTER_VALIDATE_INT);
$publisherId = filter_var(request_string($_GET, "publisher"), FILTER_VALIDATE_INT);
$minPriceInput = filter_var(request_string($_GET, "min_price"), FILTER_VALIDATE_FLOAT);
$maxPriceInput = filter_var(request_string($_GET, "max_price"), FILTER_VALIDATE_FLOAT);
$minPrice = $minPriceInput !== false ? price_to_base_currency($minPriceInput) : false;
$maxPrice = $maxPriceInput !== false ? price_to_base_currency($maxPriceInput) : false;
$sort = request_string($_GET, "sort", "popular");
$sortOptions = [
    "popular" => "g.featured DESC, g.id DESC",
    "title" => "g.title ASC",
    "price_asc" => "g.price ASC",
    "price_desc" => "g.price DESC"
];
$orderBy = $sortOptions[$sort] ?? $sortOptions["popular"];
$where = [];
$params = [];
$types = "";

if ($search !== "") {
    $where[] = "(g.title LIKE ? OR g.description LIKE ? OR p.name LIKE ?)";
    $term = "%" . $search . "%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $types .= "sss";
}

if ($genreId !== false && $genreId > 0) {
    $where[] = "g.genre_id = ?";
    $params[] = $genreId;
    $types .= "i";
}

if ($publisherId !== false && $publisherId > 0) {
    $where[] = "g.publisher_id = ?";
    $params[] = $publisherId;
    $types .= "i";
}

if ($minPrice !== false && $minPrice >= 0) {
    $where[] = "g.price >= ?";
    $params[] = $minPrice;
    $types .= "d";
}

if ($maxPrice !== false && $maxPrice >= 0) {
    $where[] = "g.price <= ?";
    $params[] = $maxPrice;
    $types .= "d";
}

$sql = "SELECT g.id, g.title, g.price, g.image, g.short_description, g.featured,
               ge.name AS genre_name, p.name AS publisher_name
        FROM games g
        JOIN genres ge ON ge.id = g.genre_id
        JOIN publishers p ON p.id = g.publisher_id";
if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY " . $orderBy;
$stmt = $conn->prepare($sql);
if ($params) {
    $bindArguments = [$types];
    foreach ($params as $index => $value) {
        $bindArguments[] = &$params[$index];
    }
    call_user_func_array([$stmt, "bind_param"], $bindArguments);
}
$stmt->execute();
$games = $stmt->get_result();

$genres = $conn->query("SELECT id, name FROM genres ORDER BY name");
$publishers = $conn->query("SELECT id, name FROM publishers ORDER BY name");
$pageTitle = "Каталог игр";
require __DIR__ . "/partials/header.php";
?>

<main class="page-shell">
    <section class="hero">
        <div class="hero-copy">
            <span class="eyebrow"><?= t("Твоя следующая игра ждёт") ?></span>
            <h1><?= t("Открывай новые") ?><br><span><?= t("игровые миры") ?></span></h1>
            <p><?= t("Подборка игр разных жанров — от шутеров и симуляторов до приключений и стратегий.") ?></p>
        </div>
        <div class="hero-art" role="img" aria-label="<?= e(t("Анимированный игровой пиксельный фон")) ?>"></div>
        <div class="hero-glow"></div>
    </section>

    <section class="catalog-layout" id="catalog">
        <aside class="filters">
            <div class="section-heading">
                <h2><?= t("Фильтры") ?></h2>
                <a class="muted-link" href="index.php"><?= t("Сбросить") ?></a>
            </div>
            <form method="get" action="index.php" class="filter-form">
                <label for="q"><?= t("Поиск по каталогу") ?></label>
                <div class="search-control">
                    <input id="q" type="search" name="q" placeholder="<?= e(t("Название игры...")) ?>" value="<?= e($search) ?>">
                    <button type="submit" aria-label="<?= e(t("Искать")) ?>">⌕</button>
                </div>

                <label for="genre"><?= t("Жанр") ?></label>
                <select id="genre" name="genre">
                    <option value=""><?= t("Все жанры") ?></option>
                    <?php while ($genre = $genres->fetch_assoc()): ?>
                        <option value="<?= (int)$genre["id"] ?>" <?= (string)$genreId === (string)$genre["id"] ? "selected" : "" ?>>
                            <?= e(t($genre["name"])) ?>
                        </option>
                    <?php endwhile; ?>
                </select>

                <label for="publisher"><?= t("Издатель") ?></label>
                <select id="publisher" name="publisher">
                    <option value=""><?= t("Все издатели") ?></option>
                    <?php while ($publisher = $publishers->fetch_assoc()): ?>
                        <option value="<?= (int)$publisher["id"] ?>" <?= (string)$publisherId === (string)$publisher["id"] ? "selected" : "" ?>>
                            <?= e($publisher["name"]) ?>
                        </option>
                    <?php endwhile; ?>
                </select>

                <label><?= t("Диапазон цены") ?></label>
                <div class="price-range">
                    <input type="number" name="min_price" min="0" step="0.01" placeholder="<?= e(currency_filter_placeholder("От ₽")) ?>" aria-label="<?= e(t("Минимальная цена")) ?>" value="<?= $minPriceInput !== false ? e($minPriceInput) : "" ?>">
                    <input type="number" name="max_price" min="0" step="0.01" placeholder="<?= e(currency_filter_placeholder("До ₽")) ?>" aria-label="<?= e(t("Максимальная цена")) ?>" value="<?= $maxPriceInput !== false ? e($maxPriceInput) : "" ?>">
                </div>

                <label for="sort"><?= t("Сортировка") ?></label>
                <select id="sort" name="sort">
                    <option value="popular" <?= $sort === "popular" ? "selected" : "" ?>><?= t("Популярные") ?></option>
                    <option value="title" <?= $sort === "title" ? "selected" : "" ?>><?= t("По названию") ?></option>
                    <option value="price_asc" <?= $sort === "price_asc" ? "selected" : "" ?>><?= t("Сначала дешевле") ?></option>
                    <option value="price_desc" <?= $sort === "price_desc" ? "selected" : "" ?>><?= t("Сначала дороже") ?></option>
                </select>
                <button class="button button-primary filter-submit" type="submit"><?= t("Показать игры") ?></button>
            </form>

        </aside>

        <div class="catalog-content">
            <div class="section-heading catalog-heading">
                <div>
                    <span class="eyebrow"><?= t("ВЫБИРАЙ И ИГРАЙ") ?></span>
                    <h2><?= t("Каталог игр") ?></h2>
                </div>
                <p class="result-count"><?= t("Найдено: ") ?><strong><?= $games->num_rows ?></strong></p>
            </div>

            <?php if ($games->num_rows > 0): ?>
                <div class="game-grid">
                    <?php while ($game = $games->fetch_assoc()): ?>
                        <article class="game-card">
                            <a class="cover-link" href="game.php?id=<?= (int)$game["id"] ?>" aria-label="<?= e(t("Подробнее: ")) ?><?= e($game["title"]) ?>">
                                <img src="<?= e(game_image($game["image"])) ?>" alt="<?= e($game["title"]) ?>" loading="lazy">
                                <?php if ((int)$game["featured"] === 1): ?><span class="game-badge"><?= t("ХИТ") ?></span><?php endif; ?>
                            </a>
                            <div class="game-card-body">
                                <div class="game-meta"><span><?= e(t($game["genre_name"])) ?></span><span><?= e($game["publisher_name"]) ?></span></div>
                                <h3><a href="game.php?id=<?= (int)$game["id"] ?>"><?= e($game["title"]) ?></a></h3>
                                <p class="game-description"><?= e(localized_game_text($game["id"], "short", $game["short_description"])) ?></p>
                                <div class="game-card-bottom">
                                    <strong class="price"><?= e(format_price($game["price"])) ?></strong>
                                    <form method="post" action="cart.php">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="add">
                                        <input type="hidden" name="game_id" value="<?= (int)$game["id"] ?>">
                                        <input type="hidden" name="return_to" value="index.php">
                                        <button class="button button-small" type="submit"><?= t("В корзину") ?></button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <span class="empty-icon">⌕</span>
                    <h3><?= t("Ничего не найдено") ?></h3>
                    <p><?= t("Попробуйте изменить запрос или сбросить фильтры.") ?></p>
                    <a class="button button-primary" href="index.php"><?= t("Показать все игры") ?></a>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php require __DIR__ . "/partials/footer.php"; ?>
