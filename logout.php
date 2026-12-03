<?php
require_once __DIR__ . "/config.php";

unset($_SESSION["user"]);
session_regenerate_id(true);
set_flash(t("Вы вышли из аккаунта."));
redirect_to("index.php");
