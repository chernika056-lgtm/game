SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS gamezone_store
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE gamezone_store;

CREATE TABLE IF NOT EXISTS genres (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_genres_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS publishers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_publishers_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS games (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(180) NOT NULL,
    publisher_id INT UNSIGNED NOT NULL,
    genre_id INT UNSIGNED NOT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    short_description VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    release_date DATE NOT NULL,
    image VARCHAR(255) NOT NULL DEFAULT '',
    featured TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_games_title (title),
    KEY idx_games_genre (genre_id),
    KEY idx_games_publisher (publisher_id),
    CONSTRAINT fk_games_genre FOREIGN KEY (genre_id) REFERENCES genres (id),
    CONSTRAINT fk_games_publisher FOREIGN KEY (publisher_id) REFERENCES publishers (id),
    CONSTRAINT chk_games_price CHECK (price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(40) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    display_name VARCHAR(80) NOT NULL DEFAULT '',
    bio VARCHAR(500) NOT NULL DEFAULT '',
    country VARCHAR(80) NOT NULL DEFAULT '',
    preferred_language CHAR(2) NOT NULL DEFAULT 'en',
    is_admin TINYINT(1) NOT NULL DEFAULT 0,
    is_email_verified TINYINT(1) NOT NULL DEFAULT 1,
    pending_email VARCHAR(190) NULL DEFAULT NULL,
    email_verification_token_hash CHAR(64) NULL DEFAULT NULL,
    email_verification_expires_at DATETIME NULL DEFAULT NULL,
    email_verification_sent_at DATETIME NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_pending_email (pending_email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    customer_name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    note VARCHAR(1000) NOT NULL DEFAULT '',
    status VARCHAR(30) NOT NULL DEFAULT 'placed',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_orders_user (user_id),
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE users
SET is_admin = 1
WHERE username = 'Abrakadabra321';

CREATE TABLE IF NOT EXISTS order_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id INT UNSIGNED NOT NULL,
    game_id INT UNSIGNED NULL,
    game_title VARCHAR(180) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY idx_order_items_order (order_id),
    KEY idx_order_items_game (game_id),
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_game FOREIGN KEY (game_id) REFERENCES games (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO genres (id, name) VALUES
    (1, 'Шутеры'),
    (2, 'Симуляторы'),
    (3, 'Стратегии'),
    (4, 'Экшен'),
    (5, 'Приключения'),
    (6, 'RPG'),
    (7, 'Хоррор')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO publishers (id, name) VALUES
    (1, 'Quantic Dream'),
    (2, '11 bit studios'),
    (3, 'Sony Interactive Entertainment'),
    (4, 'Team Cherry'),
    (5, 'Telltale Games'),
    (6, 'Toby Fox'),
    (7, '2K Games'),
    (8, 'Gearbox Publishing'),
    (10, 'Verity Studio'),
    (11, 'CD Projekt Red'),
    (12, 'ConcernedApe'),
    (13, 'Valve'),
    (14, 'Supergiant Games'),
    (15, 'Capcom')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO games
    (id, title, publisher_id, genre_id, price, short_description, description, release_date, image, featured)
VALUES
    (1, 'Detroit: Become Human', 1, 5, 1299.00,
     'Интерактивная история об андроидах и будущем человечества.',
     'В недалёком будущем андроиды стали частью повседневной жизни. Проживите историю трёх героев, принимайте решения и наблюдайте, как ваши поступки меняют ход событий.',
     '2018-05-25', 'Detroid Become Human.jpg', 1),
    (2, 'Frostpunk', 2, 2, 599.00,
     'Градостроительный симулятор на краю замёрзшего мира.',
     'Возглавьте последний город на Земле и постройте общество вокруг огромного парового генератора. Управляйте ресурсами, принимайте трудные законы и отвечайте за судьбу жителей.',
     '2018-04-24', 'Frostpunk.jpg', 1),
    (3, 'God of War', 3, 4, 1499.00,
     'Эпическое приключение Кратоса и его сына в мире скандинавских мифов.',
     'Кратос и Атрей отправляются в опасное путешествие по суровым северным землям. Исследуйте мир, сражайтесь с мифическими существами и узнайте, как меняются отношения отца и сына.',
     '2018-04-20', 'God Of War.jpg', 1),
    (4, 'Hollow Knight', 4, 5, 499.00,
     'Атмосферное приключение в руинах подземного королевства.',
     'Исследуйте взаимосвязанный мир Hallownest, открывайте новые способности и сражайтесь с необычными противниками в нарисованном вручную приключении.',
     '2017-02-24', 'Hollow Knight.webp', 1),
    (5, 'Marvel’s Spider-Man Remastered', 3, 4, 1999.00,
     'Станьте Человеком-пауком и защитите улицы Нью-Йорка.',
     'Питер Паркер балансирует между обычной жизнью и обязанностями супергероя. Перемещайтесь по городу, раскрывайте преступления и вступайте в динамичные сражения.',
     '2022-08-12', 'Spider-man remastered.avif', 1),
    (6, 'The Last of Us Part I', 3, 4, 2499.00,
     'Путешествие через разрушенный мир, где каждый день — борьба за жизнь.',
     'Джоэл и Элли пересекают опустошённые территории в эмоциональном приключении о доверии, выживании и человеческих связях.',
     '2023-03-28', 'The Last Of Us1.webp', 1),
    (7, 'The Last of Us Part II', 3, 4, 2499.00,
     'Продолжение истории Элли в опасном постапокалиптическом мире.',
     'Новая глава истории разворачивается через несколько лет после первой части. Исследуйте суровые локации и переживите непростую историю о последствиях выбора.',
     '2020-06-19', 'The Last Of Us2.jpg', 0),
    (8, 'The Walking Dead: The Telltale Series', 5, 5, 899.00,
     'Сюжетное приключение, где решения определяют судьбы героев.',
     'Во время вспышки зомби-эпидемии Ли встречает Клементину. Защищайте спутников и выбирайте, кому доверять: последствия решений сопровождают вас на протяжении истории.',
     '2012-04-24', 'The Walking Dead.png', 1),
    (9, 'DELTARUNE', 6, 6, 0.00,
     'Необычная ролевая игра с юмором, загадками и запоминающимися героями.',
     'Отправляйтесь в странное приключение вместе с Крисом, Сьюзи и Ральзеем. Исследуйте Тёмный мир, участвуйте в пошаговых сражениях и знакомьтесь с его обитателями.',
     '2018-10-31', 'deltarune.png', 0),
    (10, 'Verity', 10, 7, 399.00,
     'Мрачная история с тайнами и неожиданными поворотами.',
     'Исследуйте тревожный мир, собирайте подсказки и постепенно раскрывайте историю, скрытую за загадочным названием Verity.',
     '2024-01-01', 'Verity.png', 0),
    (11, 'Duke Nukem 3D: 20th Anniversary World Tour', 7, 1, 499.00,
     'Классический динамичный шутер с инопланетным вторжением.',
     'Сражайтесь с пришельцами в узнаваемом олдскульном шутере, исследуйте уровни и используйте разнообразный арсенал.',
     '2016-10-11', 'image.png', 0),
    (12, 'Frostpunk: The Last Autumn', 2, 3, 399.00,
     'Дополнение к Frostpunk о строительстве генератора до наступления зимы.',
     'Организуйте масштабную строительную площадку, управляйте рабочими и подготовьте генератор до того, как мир окончательно замёрзнет.',
     '2020-01-21', 'Frostpunk.jpg', 0),
    (13, 'Cyberpunk 2077', 11, 6, 2999.00,
     'Ролевая игра с открытым миром в мрачном будущем Найт-Сити.',
     'Исследуйте Найт-Сити в роли наёмника Ви, выполняйте задания и улучшайте навыки и снаряжение. Решения влияют на отношения с персонажами и развитие истории.',
     '2020-12-10', 'Cyberpunk 2077.jpg', 1),
    (14, 'Stardew Valley', 12, 2, 599.00,
     'Фермерская жизнь, исследование долины и знакомство с её жителями.',
     'Начните новую жизнь на ферме: выращивайте урожай, ухаживайте за животными, добывайте ресурсы и знакомьтесь с жителями долины.',
     '2016-02-26', 'stardew valley.png', 1),
    (15, 'Portal 2', 13, 1, 599.00,
     'Головоломки с порталами в научно-фантастическом приключении.',
     'Решайте пространственные задачи с помощью портальной пушки, исследуйте лабораторию Aperture и проходите испытания в одиночку или вместе с другом.',
     '2011-04-19', 'portal 2.webp', 0),
    (16, 'Hades', 14, 4, 899.00,
     'Динамичный roguelike-экшен о побеге из подземного мира.',
     'Сражайтесь на пути из царства Аида, комбинируйте дары олимпийских богов и открывайте новые детали истории в каждом забеге.',
     '2020-09-17', 'hades.webp', 1),
    (17, 'Resident Evil 4', 15, 7, 1999.00,
     'Хоррор-экшен о спасательной миссии в изолированной деревне.',
     'В роли Леона Кеннеди отправляйтесь на поиски пропавшей дочери президента. Исследуйте опасные места, берегите ресурсы и сражайтесь с заражёнными противниками.',
     '2023-03-24', 'resident evil 4.jpg', 1)
ON DUPLICATE KEY UPDATE
    title = VALUES(title),
    publisher_id = VALUES(publisher_id),
    genre_id = VALUES(genre_id),
    price = VALUES(price),
    short_description = VALUES(short_description),
    description = VALUES(description),
    release_date = VALUES(release_date),
    image = VALUES(image),
    featured = VALUES(featured);
