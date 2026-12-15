<?php
$publicacionesInstagram = [];

$configIg = $pdo->query("
    SELECT *
    FROM instagram_config
    WHERE activo = 1
    ORDER BY id DESC
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

if ($configIg) {
    $instagram_id = $configIg["instagram_id"];
    $access_token = $configIg["access_token"];

    $url = "https://graph.facebook.com/v23.0/$instagram_id/media?fields=id,caption,media_url,permalink,timestamp,media_type&limit=6&access_token=$access_token";

    $response = @file_get_contents($url);

    if ($response !== false) {
        $data = json_decode($response, true);

        if (isset($data["data"])) {
            $publicacionesInstagram = $data["data"];
        }
    }
}
?>