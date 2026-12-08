<?php
/**
 * 合作平台数据拉取接口
 */
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$target = isset($_GET['target']) ? (string)$_GET['target'] : '';
if ($target === '') {
    json_out([
        'bridge' => 'qmedu.ssrf.platform_pull',
        'ok' => false,
        'message' => '缺少 target 参数',
    ], 400);
}

$body = '';
$contentType = '';
$statusCode = 0;
$error = '';

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $target,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => 0,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_CONNECTTIMEOUT => 8,
]);
$result = curl_exec($ch);
if ($result === false) {
    $error = curl_error($ch);
} else {
    $body = utf8_text($result);
    $contentType = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    $statusCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
}
curl_close($ch);

json_out([
    'bridge' => 'qmedu.ssrf.platform_pull',
    'target' => $target,
    'status_code' => $statusCode,
    'content_type' => $contentType,
    'body' => mb_substr($body, 0, 4000),
    'error' => $error,
]);
