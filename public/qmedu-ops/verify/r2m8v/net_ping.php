<?php
/**
 * 网络连通性巡检接口
 */
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$ip = isset($_GET['ip']) ? (string)$_GET['ip'] : '127.0.0.1';

$command = 'ping -n 2 ' . $ip . ' 2>&1';
$out = [];
$code = 0;
exec($command, $out, $code);

json_out([
    'bridge' => 'qmedu.cmd.net_ping',
    'command' => $command,
    'exit_code' => $code,
    'output' => utf8_text(implode("\n", $out)),
]);
