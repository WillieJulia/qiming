<?php
/**
 * 学生证件照导入接口
 */
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

if (!isset($_FILES['photo']) || !is_array($_FILES['photo'])) {
    json_out([
        'bridge' => 'qmedu.upload.photo',
        'ok' => false,
        'message' => '未接收到上传文件',
    ], 400);
}

$file = $_FILES['photo'];
$targetDir = DOC_ROOT . DIRECTORY_SEPARATOR . 'uploads';
if (!is_dir($targetDir)) {
    @mkdir($targetDir, 0777, true);
}

$target = $targetDir . DIRECTORY_SEPARATOR . $file['name'];
$moved = move_uploaded_file($file['tmp_name'], $target);

json_out([
    'bridge' => 'qmedu.upload.photo',
    'ok' => (bool)$moved,
    'url' => '/uploads/' . $file['name'],
    'filename' => $file['name'],
    'size' => (int)$file['size'],
    'saved_path' => $target,
]);
