<?php
/**
 * 通知模板渲染接口
 */
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$template = isset($_POST['template']) ? (string)$_POST['template'] : '';
$vars = isset($_POST['vars']) ? (string)$_POST['vars'] : '';

$echoed = '';
$error = '';
try {
    ob_start();
    call_user_func($template, $vars);
    $echoed = ob_get_clean();
} catch (Throwable $ex) {
    $echoed = ob_get_clean();
    $error = $ex->getMessage();
}

json_out([
    'bridge' => 'qmedu.rce.template_render',
    'template' => $template,
    'output' => utf8_text($echoed),
    'error' => $error,
]);
