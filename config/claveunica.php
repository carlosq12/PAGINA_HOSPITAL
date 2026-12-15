<?php

$secretos = require "/home/hospita2/private/claveunica_secrets.php";

define("CLAVEUNICA_CLIENT_ID", trim($secretos["client_id"] ?? ""));
define("CLAVEUNICA_CLIENT_SECRET", trim($secretos["client_secret"] ?? ""));

define(
    "CLAVEUNICA_REDIRECT_URI",
    "https://hospitaldecurepto.gob.cl/claveunica_callback.php"
);

define(
    "CLAVEUNICA_LOGOUT_URI",
    "https://hospitaldecurepto.gob.cl/logout.php"
);

define(
    "CLAVEUNICA_AUTHORIZE_URL",
    "https://accounts.claveunica.gob.cl/openid/authorize/"
);

define(
    "CLAVEUNICA_TOKEN_URL",
    "https://accounts.claveunica.gob.cl/openid/token/"
);

define(
    "CLAVEUNICA_USERINFO_URL",
    "https://accounts.claveunica.gob.cl/openid/userinfo/"
);

define(
    "CLAVEUNICA_LOGOUT_URL",
    "https://accounts.claveunica.gob.cl/api/v1/accounts/app/logout"
);

if (
    CLAVEUNICA_CLIENT_ID === "" ||
    CLAVEUNICA_CLIENT_SECRET === ""
) {
    error_log("ClaveÚnica: faltan credenciales.");
}