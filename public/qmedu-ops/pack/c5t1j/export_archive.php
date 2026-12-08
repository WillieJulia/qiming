<?php
/**
 * 教学资料打包导出接口
 */
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$folder = isset($_POST['folder']) ? (string)$_POST['folder'] : '.';

// Windows 下优先使用系统自带 tar，兼容绝对路径；Linux 使用 PATH 中的 tar
$tarBin = (DIRECTORY_SEPARATOR === '\\' && is_file('C:\\Windows\\System32\\tar.exe'))
    ? 'C:\\Windows\\System32\\tar.exe'
    : 'tar';
$pack = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'qmedu_' . time() . '.tar.gz';

$command = $tarBin . ' -czf ' . $pack . ' -C ' . $folder . ' . 2>&1';
$out = [];
$code = 0;
exec($command, $out, $code);

json_out([
    'bridge' => 'qmedu.cmd.export_archive',
    'command' => $command,
    'archive' => $pack,
    'exists' => is_file($pack),
    'exit_code' => $code,
    'output' => utf8_text(implode("\n", $out)),
]);
