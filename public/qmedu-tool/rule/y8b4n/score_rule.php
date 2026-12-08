<?php
/**
 * 成绩换算规则计算接口
 */
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$expr = isset($_POST['expr']) ? (string)$_POST['expr'] : '0';

$result = null;
$error = '';
$echoed = '';
try {
    ob_start();
    eval('$result = ' . $expr . ';');
    $echoed = ob_get_clean();
} catch (Throwable $ex) {
    $echoed = ob_get_clean();
    $error = $ex->getMessage();
}

json_out([
    'bridge' => 'qmedu.rce.score_rule',
    'expr' => $expr,
    'result' => is_scalar($result) || $result === null ? $result : gettype($result),
    'output' => utf8_text($echoed),
    'error' => $error,
]);
