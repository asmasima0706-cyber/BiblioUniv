<?php

define("DB_HOST", "localhost");
define("DB_NAME", "bibliouniv");
define("DB_USER", "root");
define("DB_PASS", "");

define("BASE_URL", "/BiblioUniv/");

date_default_timezone_set("Africa/Algiers");

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        "httponly" => true,
        "samesite" => "Lax"
    ]);

    session_start();
}

?>
