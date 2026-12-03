<?php
function localized_game_text($gameId, $field, $fallback)
{
    static $translations = [
        "ru" => [
            1 => ["short" => "Интерактивная история об андроидах и будущем человечества.", "description" => "В недалёком будущем андроиды стали частью повседневной жизни. Проживите историю трёх героев, принимайте решения и наблюдайте, как ваши поступки меняют ход событий."],
            2 => ["short" => "Градостроительный симулятор на краю замёрзшего мира.", "description" => "Возглавьте последний город на Земле и постройте общество вокруг огромного парового генератора. Управляйте ресурсами, принимайте трудные законы и отвечайте за судьбу жителей."],
            3 => ["short" => "Эпическое приключение Кратоса и его сына в мире скандинавских мифов.", "description" => "Кратос и Атрей отправляются в опасное путешествие по суровым северным землям. Исследуйте мир, сражайтесь с мифическими существами и узнайте, как меняются отношения отца и сына."],
            4 => ["short" => "Атмосферное приключение в руинах подземного королевства.", "description" => "Исследуйте взаимосвязанный мир Hallownest, открывайте новые способности и сражайтесь с необычными противниками в нарисованном вручную приключении."],
            5 => ["short" => "Станьте Человеком-пауком и защитите улицы Нью-Йорка.", "description" => "Питер Паркер балансирует между обычной жизнью и обязанностями супергероя. Перемещайтесь по городу, раскрывайте преступления и вступайте в динамичные сражения."],
            6 => ["short" => "Путешествие через разрушенный мир, где каждый день — борьба за жизнь.", "description" => "Джоэл и Элли пересекают опустошённые территории в эмоциональном приключении о доверии, выживании и человеческих связях."],
            7 => ["short" => "Продолжение истории Элли в опасном постапокалиптическом мире.", "description" => "Новая глава истории разворачивается через несколько лет после первой части. Исследуйте суровые локации и переживите непростую историю о последствиях выбора."],
            8 => ["short" => "Сюжетное приключение, где решения определяют судьбы героев.", "description" => "Во время вспышки зомби-эпидемии Ли встречает Клементину. Защищайте спутников и выбирайте, кому доверять: последствия решений сопровождают вас на протяжении истории."],
            9 => ["short" => "Необычная ролевая игра с юмором, загадками и запоминающимися героями.", "description" => "Отправляйтесь в странное приключение вместе с Крисом, Сьюзи и Ральзеем. Исследуйте Тёмный мир, участвуйте в пошаговых сражениях и знакомьтесь с его обитателями."],
            10 => ["short" => "Мрачная история с тайнами и неожиданными поворотами.", "description" => "Исследуйте тревожный мир, собирайте подсказки и постепенно раскрывайте историю, скрытую за загадочным названием Verity."],
            11 => ["short" => "Классический динамичный шутер с инопланетным вторжением.", "description" => "Сражайтесь с пришельцами в узнаваемом олдскульном шутере, исследуйте уровни и используйте разнообразный арсенал."],
            12 => ["short" => "Дополнение к Frostpunk о строительстве генератора до наступления зимы.", "description" => "Организуйте масштабную строительную площадку, управляйте рабочими и подготовьте генератор до того, как мир окончательно замёрзнет."],
            13 => ["short" => "Ролевая игра с открытым миром в мрачном будущем Найт-Сити.", "description" => "Исследуйте Найт-Сити в роли наёмника Ви, выполняйте задания и улучшайте навыки и снаряжение. Решения влияют на отношения с персонажами и развитие истории."],
            14 => ["short" => "Фермерская жизнь, исследование долины и знакомство с её жителями.", "description" => "Начните новую жизнь на ферме: выращивайте урожай, ухаживайте за животными, добывайте ресурсы и знакомьтесь с жителями долины."],
            15 => ["short" => "Головоломки с порталами в научно-фантастическом приключении.", "description" => "Решайте пространственные задачи с помощью портальной пушки, исследуйте лабораторию Aperture и проходите испытания в одиночку или вместе с другом."],
            16 => ["short" => "Динамичный roguelike-экшен о побеге из подземного мира.", "description" => "Сражайтесь на пути из царства Аида, комбинируйте дары олимпийских богов и открывайте новые детали истории в каждом забеге."],
            17 => ["short" => "Хоррор-экшен о спасательной миссии в изолированной деревне.", "description" => "В роли Леона Кеннеди отправляйтесь на поиски пропавшей дочери президента. Исследуйте опасные места, берегите ресурсы и сражайтесь с заражёнными противниками."]
        ],
        "pl" => [
            1 => ["short" => "Interaktywna opowieść o androidach i przyszłości ludzkości.", "description" => "W niedalekiej przyszłości androidy stają się częścią codziennego życia. Poznaj losy trojga bohaterów, podejmuj decyzje i zmieniaj bieg wydarzeń."],
            2 => ["short" => "Symulator miasta na skraju zamarzniętego świata.", "description" => "Poprowadź ostatnie miasto na Ziemi i zbuduj społeczeństwo wokół ogromnego generatora. Zarządzaj zasobami, ustanawiaj prawa i odpowiadaj za los mieszkańców."],
            3 => ["short" => "Epicka przygoda Kratosa i jego syna w świecie mitologii nordyckiej.", "description" => "Kratos i Atreus wyruszają w niebezpieczną podróż przez surowe północne krainy. Odkrywaj świat, walcz z mitologicznymi stworami i obserwuj relację ojca z synem."],
            4 => ["short" => "Nastrojowa przygoda w ruinach podziemnego królestwa.", "description" => "Odkrywaj połączony świat Hallownest, zdobywaj nowe umiejętności i walcz z niezwykłymi przeciwnikami w ręcznie rysowanej przygodzie."],
            5 => ["short" => "Wciel się w Spider-Mana i chroń ulice Nowego Jorku.", "description" => "Peter Parker godzi zwyczajne życie z obowiązkami superbohatera. Przemierzaj miasto, rozwiązuj sprawy i bierz udział w dynamicznych walkach."],
            6 => ["short" => "Podróż przez zniszczony świat, w którym każdy dzień to walka o przetrwanie.", "description" => "Joel i Ellie przemierzają spustoszone tereny w emocjonującej opowieści o zaufaniu, przetrwaniu i więziach między ludźmi."],
            7 => ["short" => "Dalsze losy Ellie w niebezpiecznym postapokaliptycznym świecie.", "description" => "Nowy rozdział historii rozgrywa się kilka lat po pierwszej części. Odkrywaj surowe krainy i przeżyj opowieść o konsekwencjach wyborów."],
            8 => ["short" => "Fabularna przygoda, w której decyzje kształtują losy bohaterów.", "description" => "Podczas epidemii zombie Lee spotyka Clementine. Chroń swoich towarzyszy i wybieraj, komu zaufać — konsekwencje decyzji pozostaną z tobą."],
            9 => ["short" => "Niezwykła gra RPG pełna humoru, zagadek i barwnych bohaterów.", "description" => "Wyrusz w dziwną podróż z Krisem, Susie i Ralseiem. Odkrywaj Mroczny Świat, walcz turowo i poznawaj jego mieszkańców."],
            10 => ["short" => "Mroczna opowieść pełna tajemnic i nieoczekiwanych zwrotów.", "description" => "Odkrywaj niepokojący świat, zbieraj wskazówki i stopniowo poznawaj historię skrytą za tajemniczym tytułem Verity."],
            11 => ["short" => "Klasyczna dynamiczna strzelanka z inwazją obcych.", "description" => "Walcz z kosmitami w oldschoolowej strzelance, eksploruj poziomy i korzystaj z różnorodnego arsenału."],
            12 => ["short" => "Dodatek do Frostpunk o budowie generatora przed nadejściem zimy.", "description" => "Zorganizuj wielką budowę, zarządzaj pracownikami i przygotuj generator, zanim świat całkowicie zamarznie."]
        ],
        "en" => [
            1 => ["short" => "An interactive story about androids and the future of humanity.", "description" => "In the near future, androids are part of everyday life. Follow three heroes, make choices, and see how your actions change the story."],
            2 => ["short" => "A city-building survival simulator at the edge of a frozen world.", "description" => "Lead Earth's last city and build a society around a giant generator. Manage resources, pass laws, and answer for the fate of your citizens."],
            3 => ["short" => "An epic adventure with Kratos and his son in Norse mythology.", "description" => "Kratos and Atreus journey through harsh northern lands. Explore, fight mythical creatures, and discover how a father and son grow together."],
            4 => ["short" => "An atmospheric adventure through the ruins of a kingdom below.", "description" => "Explore the interconnected world of Hallownest, unlock new abilities, and battle unusual foes in a hand-drawn adventure."],
            5 => ["short" => "Become Spider-Man and protect the streets of New York.", "description" => "Peter Parker balances everyday life with his duties as a superhero. Swing through the city, investigate crimes, and fight dynamic battles."],
            6 => ["short" => "A journey through a ruined world where every day is a fight to survive.", "description" => "Joel and Ellie cross a devastated land in an emotional story about trust, survival, and human connection."],
            7 => ["short" => "Ellie's story continues in a dangerous post-apocalyptic world.", "description" => "Set years after the first game, this new chapter takes you through a harsh world and a story about the consequences of choice."],
            8 => ["short" => "A story-driven adventure where choices shape every character's fate.", "description" => "Lee meets Clementine during a zombie outbreak. Protect your companions and choose whom to trust as your decisions follow you."],
            9 => ["short" => "An unusual RPG filled with humor, puzzles, and memorable characters.", "description" => "Join Kris, Susie, and Ralsei on a strange adventure. Explore the Dark World, battle in turns, and meet its many residents."],
            10 => ["short" => "A dark story filled with mysteries and unexpected twists.", "description" => "Explore an unsettling world, gather clues, and uncover the story hidden behind the mysterious name Verity."],
            11 => ["short" => "A classic fast-paced shooter about an alien invasion.", "description" => "Fight aliens in an old-school shooter, explore its levels, and make use of a varied arsenal."],
            12 => ["short" => "A Frostpunk expansion about building the generator before winter.", "description" => "Organize a massive construction site, manage its workers, and finish the generator before the world freezes."],
            13 => ["short" => "An open-world RPG set in the dark future of Night City.", "description" => "Explore Night City as mercenary V, take on jobs, and improve your skills and gear. Your choices shape relationships and the story."],
            14 => ["short" => "A farming life sim about growing a homestead and meeting the valley's residents.", "description" => "Start a new life on a farm: grow crops, care for animals, gather resources, and get to know the people of the valley."],
            15 => ["short" => "A sci-fi puzzle adventure built around portal-based challenges.", "description" => "Solve spatial puzzles with a portal gun, explore the Aperture facility, and take on tests alone or with a friend."],
            16 => ["short" => "A fast-paced roguelike about escaping the Underworld.", "description" => "Fight your way out of Hades, combine gifts from the Olympian gods, and uncover more of the story with every attempt."],
            17 => ["short" => "A survival horror action game set in an isolated village.", "description" => "Play as Leon Kennedy on a mission to find the president's missing daughter. Explore dangerous places, conserve supplies, and face infected enemies."]
        ],
        "de" => [
            1 => ["short" => "Eine interaktive Geschichte über Androiden und die Zukunft der Menschheit.", "description" => "In naher Zukunft gehören Androiden zum Alltag. Begleite drei Helden, triff Entscheidungen und verändere den Verlauf der Geschichte."],
            2 => ["short" => "Städtebau-Simulation am Rand einer gefrorenen Welt.", "description" => "Führe die letzte Stadt der Erde und errichte eine Gesellschaft rund um einen riesigen Generator. Verwalte Ressourcen und bestimme das Schicksal der Bewohner."],
            3 => ["short" => "Ein episches Abenteuer mit Kratos und seinem Sohn in der nordischen Mythologie.", "description" => "Kratos und Atreus reisen durch raue nördliche Länder. Erkunde die Welt, kämpfe gegen Fabelwesen und erlebe die Beziehung zwischen Vater und Sohn."],
            4 => ["short" => "Ein atmosphärisches Abenteuer in den Ruinen eines unterirdischen Königreichs.", "description" => "Erkunde die miteinander verbundene Welt von Hallownest, entdecke neue Fähigkeiten und kämpfe in einem handgezeichneten Abenteuer."],
            5 => ["short" => "Werde Spider-Man und beschütze die Straßen von New York.", "description" => "Peter Parker verbindet sein Alltagsleben mit seinen Pflichten als Superheld. Durchquere die Stadt, untersuche Verbrechen und kämpfe dynamisch."],
            6 => ["short" => "Eine Reise durch eine zerstörte Welt, in der jeder Tag ums Überleben geht.", "description" => "Joel und Ellie durchqueren ein verwüstetes Land in einer bewegenden Geschichte über Vertrauen, Überleben und menschliche Nähe."],
            7 => ["short" => "Ellies Geschichte geht in einer gefährlichen postapokalyptischen Welt weiter.", "description" => "Jahre nach dem ersten Teil führt ein neues Kapitel durch eine raue Welt und erzählt von den Folgen schwieriger Entscheidungen."],
            8 => ["short" => "Ein storybasiertes Abenteuer, in dem Entscheidungen das Schicksal prägen.", "description" => "Während einer Zombie-Epidemie trifft Lee auf Clementine. Beschütze deine Begleiter und entscheide, wem du vertrauen kannst."],
            9 => ["short" => "Ein ungewöhnliches Rollenspiel voller Humor, Rätsel und Figuren.", "description" => "Begleite Kris, Susie und Ralsei auf ein seltsames Abenteuer. Erkunde die Dunkle Welt, kämpfe rundenbasiert und triff ihre Bewohner."],
            10 => ["short" => "Eine düstere Geschichte voller Geheimnisse und Wendungen.", "description" => "Erkunde eine unheimliche Welt, sammle Hinweise und decke die Geschichte hinter dem geheimnisvollen Namen Verity auf."],
            11 => ["short" => "Ein klassischer, temporeicher Shooter über eine Alien-Invasion.", "description" => "Kämpfe in einem Oldschool-Shooter gegen Außerirdische, erkunde Level und nutze ein vielseitiges Waffenarsenal."],
            12 => ["short" => "Eine Frostpunk-Erweiterung über den Generatorbau vor dem Winter.", "description" => "Organisiere eine riesige Baustelle, verwalte die Arbeiter und stelle den Generator fertig, bevor die Welt einfriert."]
        ],
        "uk" => [
            1 => ["short" => "Інтерактивна історія про андроїдів і майбутнє людства.", "description" => "У недалекому майбутньому андроїди стали частиною повсякденного життя. Пройдіть історії трьох героїв і змініть перебіг подій своїми рішеннями."],
            2 => ["short" => "Містобудівний симулятор на краю замерзлого світу.", "description" => "Очольте останнє місто на Землі та побудуйте суспільство навколо величезного генератора. Керуйте ресурсами й долями мешканців."],
            3 => ["short" => "Епічна пригода Кратоса та його сина у світі скандинавських міфів.", "description" => "Кратос і Атрей вирушають у подорож суворими північними землями. Досліджуйте світ, бийтеся з міфічними істотами та спостерігайте за стосунками батька й сина."],
            4 => ["short" => "Атмосферна пригода серед руїн підземного королівства.", "description" => "Досліджуйте взаємопов’язаний світ Hallownest, відкривайте здібності та бийтеся з незвичайними ворогами у мальованій пригоді."],
            5 => ["short" => "Станьте Людиною-павуком і захистіть вулиці Нью-Йорка.", "description" => "Пітер Паркер поєднує звичайне життя з обов’язками супергероя. Пересувайтеся містом, розкривайте злочини та беріть участь у динамічних боях."],
            6 => ["short" => "Подорож зруйнованим світом, де кожен день — боротьба за виживання.", "description" => "Джоел і Еллі перетинають спустошені землі в емоційній історії про довіру, виживання та людські зв’язки."],
            7 => ["short" => "Історія Еллі триває в небезпечному постапокаліптичному світі.", "description" => "Новий розділ подій відбувається через роки після першої частини. Досліджуйте суворі місця та відчуйте наслідки вибору."],
            8 => ["short" => "Сюжетна пригода, де рішення визначають долі героїв.", "description" => "Під час епідемії зомбі Лі зустрічає Клементіну. Захищайте супутників і вирішуйте, кому довіряти."],
            9 => ["short" => "Незвичайна рольова гра з гумором, загадками та яскравими героями.", "description" => "Вирушайте у дивну пригоду разом із Крісом, Сюзі та Ральзеєм. Досліджуйте Темний світ і беріть участь у покрокових битвах."],
            10 => ["short" => "Похмура історія, сповнена таємниць і несподіваних поворотів.", "description" => "Досліджуйте тривожний світ, збирайте підказки та поступово розкривайте історію загадкової Verity."],
            11 => ["short" => "Класичний динамічний шутер про вторгнення прибульців.", "description" => "Бийтеся з прибульцями у шутері старої школи, досліджуйте рівні та користуйтеся різноманітним арсеналом."],
            12 => ["short" => "Доповнення до Frostpunk про будівництво генератора до зими.", "description" => "Організуйте великий будівельний майданчик, керуйте робітниками та завершіть генератор до того, як світ замерзне."]
        ],
        "es" => [
            1 => ["short" => "Una historia interactiva sobre androides y el futuro de la humanidad.", "description" => "En un futuro cercano, los androides forman parte de la vida diaria. Sigue a tres protagonistas, toma decisiones y cambia el rumbo de la historia."],
            2 => ["short" => "Un simulador de ciudades al borde de un mundo helado.", "description" => "Lidera la última ciudad de la Tierra y construye una sociedad alrededor de un enorme generador. Gestiona recursos y decide el destino de sus habitantes."],
            3 => ["short" => "Una aventura épica con Kratos y su hijo en la mitología nórdica.", "description" => "Kratos y Atreus viajan por tierras nórdicas hostiles. Explora, lucha contra criaturas míticas y descubre cómo cambia la relación entre padre e hijo."],
            4 => ["short" => "Una aventura atmosférica entre las ruinas de un reino subterráneo.", "description" => "Explora el mundo interconectado de Hallownest, descubre habilidades y combate a enemigos extraordinarios en esta aventura dibujada a mano."],
            5 => ["short" => "Conviértete en Spider-Man y protege las calles de Nueva York.", "description" => "Peter Parker compagina su vida cotidiana con sus deberes de superhéroe. Recorre la ciudad, investiga delitos y participa en combates dinámicos."],
            6 => ["short" => "Un viaje por un mundo devastado donde cada día es una lucha por sobrevivir.", "description" => "Joel y Ellie cruzan tierras arrasadas en una emotiva historia sobre la confianza, la supervivencia y los vínculos humanos."],
            7 => ["short" => "La historia de Ellie continúa en un peligroso mundo posapocalíptico.", "description" => "Años después de la primera parte, un nuevo capítulo recorre tierras hostiles y cuenta una historia sobre las consecuencias de elegir."],
            8 => ["short" => "Una aventura narrativa donde tus decisiones marcan el destino.", "description" => "Lee conoce a Clementine durante una epidemia zombi. Protege a tus compañeros y decide en quién confiar."],
            9 => ["short" => "Un RPG singular lleno de humor, acertijos y personajes inolvidables.", "description" => "Acompaña a Kris, Susie y Ralsei en una extraña aventura. Explora el Mundo Oscuro y participa en combates por turnos."],
            10 => ["short" => "Una historia oscura llena de misterios y giros inesperados.", "description" => "Explora un mundo inquietante, reúne pistas y descubre poco a poco la historia oculta tras el misterioso nombre Verity."],
            11 => ["short" => "Un clásico shooter trepidante sobre una invasión alienígena.", "description" => "Combate a los alienígenas en un shooter clásico, explora sus niveles y utiliza un arsenal variado."],
            12 => ["short" => "Una expansión de Frostpunk sobre construir el generador antes del invierno.", "description" => "Organiza una enorme obra, gestiona a los trabajadores y termina el generador antes de que el mundo se congele."]
        ]
    ];

    $language = active_language();
    return $translations[$language][$gameId][$field]
        ?? $translations["en"][$gameId][$field]
        ?? $fallback;
}
