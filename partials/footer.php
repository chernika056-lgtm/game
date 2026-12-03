<footer class="site-footer">
    <div class="footer-main">
        <div class="footer-about">
            <a class="brand footer-brand" href="index.php" aria-label="GameZone">
                <img class="brand-mark" src="assets/images/yummy.webp" alt="" aria-hidden="true">
                <span>GAME<span class="brand-accent">ZONE</span></span>
            </a>
            <p class="footer-legal-copy">
                © <?= date("Y") ?> GameZone. <?= t("Все права защищены.") ?><br>
                <?= t("Все названия и торговые марки принадлежат их владельцам.") ?><br>
                <?= t("Цены и оплата указаны только для демонстрации.") ?>
            </p>
            <div class="footer-socials">
                <a class="footer-social-icon" href="https://www.youtube.com/watch?v=dQw4w9WgXcQ" target="_blank" rel="noopener noreferrer" aria-label="YouTube" title="YouTube">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 0 0 .5 6.2 31 31 0 0 0 0 12a31 31 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1A31 31 0 0 0 24 12a31 31 0 0 0-.5-5.8ZM9.6 15.6V8.4l6.3 3.6-6.3 3.6Z"/></svg>
                </a>
                <button class="footer-social-icon footer-social-button" type="button" data-duck-sound
                    data-unsupported-message="<?= e(t("Аудио не поддерживается этим браузером.")) ?>"
                    data-error-message="<?= e(t("Не удалось воспроизвести звук уточки.")) ?>"
                    aria-label="<?= e(t("Звук уточки")) ?>" title="<?= e(t("Звук уточки")) ?>">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9v6h4l5 4V5L7 9H3Zm12.2-.8a1 1 0 0 1 1.4 0 5.4 5.4 0 0 1 0 7.6 1 1 0 0 1-1.4-1.4 3.4 3.4 0 0 0 0-4.8 1 1 0 0 1 0-1.4Zm3.2-3a1 1 0 0 1 1.4 0 9.7 9.7 0 0 1 0 13.6 1 1 0 0 1-1.4-1.4 7.7 7.7 0 0 0 0-10.8 1 1 0 0 1 0-1.4Z"/></svg>
                </button>
                <button class="footer-social-icon footer-social-button ducklings-button" type="button" data-ducklings
                    aria-label="<?= e(t("Выпустить утят")) ?>" title="<?= e(t("Выпустить утят")) ?>">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 2 1.8 6.1L20 10l-6.2 1.9L12 18l-1.8-6.1L4 10l6.2-1.9L12 2Zm7 12 .9 2.1L22 17l-2.1.9L19 20l-.9-2.1L16 17l2.1-.9L19 14ZM5 16v2M4 17h2M19 3v2M18 4h2"/></svg>
                </button>
                <span class="sr-only" data-audio-status aria-live="polite"></span>
                <a class="footer-social-icon" href="https://poki.com/en/g/crossy-road" target="_blank" rel="noopener noreferrer" aria-label="Crossy Road" title="Crossy Road">
                    <svg viewBox="0 0 24 24" shape-rendering="crispEdges" aria-hidden="true"><path fill="currentColor" d="M6 7h2V5h3V3h4v2h3v3h2v5h-3v2h-2v4H9v-2H7v-4H5V9h1z"/><path fill="currentColor" d="M18 8h4v2h-4zM10 19h3v2H8v-1h2zM15 19h2v2h-3v-1h1z"/><path fill="currentColor" d="M9 3h2v2H9zM14 4h2v2h-2z"/><path fill="currentColor" d="M16 7h2v2h-2z"/></svg>
                </a>
            </div>
        </div>

        <nav class="footer-column" aria-label="<?= e(t("Магазин")) ?>">
            <h2><?= t("GAMEZONE") ?></h2>
            <a href="about.php"><?= t("О GameZone") ?></a>
            <a href="index.php#catalog"><?= t("Каталог игр") ?></a>
            <a href="cart.php"><?= t("Корзина") ?></a>
        </nav>

        <nav class="footer-column" aria-label="<?= e(t("РАЗРАБОТЧИКИ")) ?>">
            <h2><?= t("РАЗРАБОТЧИКИ") ?></h2>
            <a href="publisher-games.php"><?= t("Каталог разработчиков") ?></a>
            <a href="genres.php"><?= t("Жанры игр") ?></a>
            <a href="publisher.php"><?= t("Издатели") ?></a>
        </nav>

    </div>
</footer>
    <a class="cart-link" href="cart.php" aria-label="<?= e(t("Корзина")) ?>, <?= cart_count() ?>">
        <svg class="cart-icon" viewBox="0 0 24 24" shape-rendering="crispEdges" aria-hidden="true">
            <path fill="currentColor" d="M2 2h4v3h2v3h15v3h-1v6H8v-3H7V8H5V5H2V2z"></path>
            <path fill="var(--accent)" d="M10 10h10v2H10zm0 4h10v2H10z"></path>
            <path fill="currentColor" d="M9 18h3v3H9zm7 0h3v3h-3z"></path>
        </svg>
    </a>
<script>
    document.querySelectorAll(".language-picker select, .footer-language select").forEach((select) => {
        const form = select.form;
        const label = Array.from(form.querySelectorAll("label")).find((item) => item.htmlFor === select.id);
        const dropdown = document.createElement("div");
        const trigger = document.createElement("button");
        const menu = document.createElement("div");
        const title = document.createElement("div");
        const current = document.createElement("span");
        const options = [];
        let activeIndex = select.selectedIndex;

        dropdown.className = "language-dropdown";
        trigger.className = "language-trigger";
        trigger.type = "button";
        trigger.id = `${select.id}-trigger`;
        trigger.setAttribute("role", "combobox");
        trigger.setAttribute("aria-haspopup", "listbox");
        trigger.setAttribute("aria-expanded", "false");
        trigger.setAttribute("aria-controls", `${select.id}-menu`);
        trigger.setAttribute("aria-label", label ? label.textContent.trim() : select.name);

        const globe = document.createElement("span");
        globe.className = "language-globe";
        globe.setAttribute("aria-hidden", "true");
        globe.innerHTML = '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"></circle><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"></path></svg>';

        current.className = "language-current";
        current.setAttribute("aria-hidden", "true");
        const chevron = document.createElement("span");
        chevron.className = "language-chevron";
        chevron.setAttribute("aria-hidden", "true");
        trigger.append(globe, current, chevron);

        menu.className = "language-menu";
        menu.id = `${select.id}-menu`;
        menu.setAttribute("role", "listbox");
        menu.setAttribute("aria-label", label ? label.textContent.trim() : select.name);
        menu.hidden = true;
        title.className = "language-menu-title";
        title.textContent = label ? label.textContent.trim() : select.name;
        menu.append(title);

        Array.from(select.options).forEach((option, index) => {
            const item = document.createElement("div");
            const code = document.createElement("span");
            const name = document.createElement("span");
            const check = document.createElement("span");
            item.className = "language-option";
            item.id = `${select.id}-option-${index}`;
            item.setAttribute("role", "option");
            item.tabIndex = -1;
            code.className = "language-code";
            code.textContent = option.value.toUpperCase();
            code.setAttribute("aria-hidden", "true");
            name.className = "language-name";
            name.textContent = option.textContent.trim();
            check.className = "language-check";
            check.textContent = "✓";
            check.setAttribute("aria-hidden", "true");
            item.append(code, name, check);
            item.addEventListener("pointerenter", () => setActive(index));
            item.addEventListener("click", () => {
                select.selectedIndex = index;
                select.dispatchEvent(new Event("change", { bubbles: true }));
            });
            menu.append(item);
            options.push(item);
        });

        const refresh = () => {
            const selectedOption = select.options[select.selectedIndex];
            current.textContent = selectedOption ? selectedOption.textContent.trim() : "";
            trigger.setAttribute("aria-valuetext", current.textContent);
            options.forEach((item, index) => {
                const selected = index === select.selectedIndex;
                item.classList.toggle("is-selected", selected);
                item.setAttribute("aria-selected", String(selected));
            });
        };
        const setActive = (index) => {
            activeIndex = (index + options.length) % options.length;
            options.forEach((item, optionIndex) => item.classList.toggle("is-active", optionIndex === activeIndex));
            trigger.setAttribute("aria-activedescendant", options[activeIndex].id);
        };
        const close = () => {
            menu.hidden = true;
            trigger.setAttribute("aria-expanded", "false");
            trigger.removeAttribute("aria-activedescendant");
        };
        const open = (index = select.selectedIndex) => {
            menu.hidden = false;
            trigger.setAttribute("aria-expanded", "true");
            setActive(index);
        };

        trigger.addEventListener("click", () => {
            if (menu.hidden) open();
            else close();
        });
        trigger.addEventListener("keydown", (event) => {
            if (event.key === "ArrowDown" || event.key === "ArrowUp") {
                event.preventDefault();
                if (menu.hidden) open(event.key === "ArrowUp" ? select.selectedIndex - 1 : select.selectedIndex);
                else setActive(activeIndex + (event.key === "ArrowDown" ? 1 : -1));
            } else if (event.key === "Home" && !menu.hidden) {
                event.preventDefault();
                setActive(0);
            } else if (event.key === "End" && !menu.hidden) {
                event.preventDefault();
                setActive(options.length - 1);
            } else if ((event.key === "Enter" || event.key === " ") && !menu.hidden) {
                event.preventDefault();
                options[activeIndex].click();
            } else if (event.key === "Escape" && !menu.hidden) {
                event.preventDefault();
                close();
            } else if (event.key === "Tab") {
                close();
            }
        });
        select.addEventListener("change", () => {
            refresh();
            close();
        });
        document.addEventListener("pointerdown", (event) => {
            if (!dropdown.contains(event.target)) close();
        });

        refresh();
        dropdown.append(trigger, menu);
        select.classList.add("native-language-select");
        select.hidden = true;
        select.setAttribute("aria-hidden", "true");
        select.tabIndex = -1;
        if (label) label.htmlFor = trigger.id;
        select.after(dropdown);
    });
</script>
<script src="footer-effects.js?v=10" defer></script>
</body>
</html>
