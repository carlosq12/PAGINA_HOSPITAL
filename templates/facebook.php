<?php
$publicacionesFacebook = [];
$errorFacebook = null;

$configFb = $pdo->query("
    SELECT *
    FROM facebook_config
    WHERE activo = 1
    ORDER BY id DESC
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

if ($configFb) {
    $page_id = trim($configFb["page_id"]);
    $access_token = trim($configFb["access_token"]);

    $url = "https://graph.facebook.com/v25.0/" . urlencode($page_id) . "/posts?" . http_build_query([
        "fields" => "id,message,created_time,permalink_url,full_picture",
        "limit" => 6,
        "access_token" => $access_token
    ]);

    $response = @file_get_contents($url);

    if ($response !== false) {
        $data = json_decode($response, true);

        if (isset($data["data"])) {
            $publicacionesFacebook = $data["data"];
        } elseif (isset($data["error"])) {
            $errorFacebook = $data["error"]["message"];
        }
    } else {
        $errorFacebook = "No se pudo conectar con Facebook Graph API.";
    }
}
?>