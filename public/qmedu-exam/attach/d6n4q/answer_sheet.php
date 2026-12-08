<?php
/**
 * 答题卡扫描件上传接口
 */
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

if (!isset($_FILES['sheet']) || !is_array($_FILES['sheet'])) {
    json_out([
        'bridge' => 'qmedu.upload.sheet',
        'ok' => false,
        'message' => '未接收到上传文件',
    ], 400);
}

$file = $_FILES['sheet'];
$allowed = ['image/jpeg', 'image/png', 'application/pdf'];

if (!in_array($file['type'], $allowed, true)) {
    json_out([
        'bridge' => 'qmedu.upload.sheet',
        'ok' => false,
        'message' => '文件类型不在允许范围内',
        'client_type' => $file['type'],
    ], 400);
}

$targetDir = DOC_ROOT . DIRECTORY_SEPARATOR . 'uploads';
if (!is_dir($targetDir)) {
    @mkdir($targetDir, 0777, true);
}

$target = $targetDir . DIRECTORY_SEPARATOR . $file['name'];
$moved = move_uploaded_file($file['tmp_name'], $target);

json_out([
    'bridge' => 'qmedu.upload.sheet',
    'ok' => (bool)$moved,
    'url' => '/uploads/' . $file['name'],
    'filename' => $file['name'],
    'client_type' => $file['type'],
    'size' => (int)$file['size'],
]);
