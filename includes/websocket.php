<?php

function insert_websocket_connection(): void
{
    global $_USER, $_WEBSOCKET_INSERTED;
    if (!$_USER || $_WEBSOCKET_INSERTED) return;

    $_WEBSOCKET_INSERTED = true;
    include_once(__DIR__ . "/scripts/websocket.php");
?>
<?php
}

function send_websocket_notification($content): void
{
    global $_USER, $_ACHIEVEMENT_NOTIFICATIONS;
    if (!$_USER) return;
    $msg = json_encode($content);
    @file_get_contents(
        "http://127.0.0.1:6442/push",
        false,
        stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Content-Type: text/plain\r\n",
            'content' => "cestmoi/". $_USER["username"] .":" . $msg
        ]])
    );

    // emitted as a JS object literal: the HEX flags keep </script>, quotes and & inert
    $js = json_encode($content, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    if ($js !== false)
        $_ACHIEVEMENT_NOTIFICATIONS .= "\ncestmoi_handleMsg(" . $js . ");\n";
}
