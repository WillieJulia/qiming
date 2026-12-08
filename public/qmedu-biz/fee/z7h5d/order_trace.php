<?php
/**
 * 缴费单轨迹查询接口
 */
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$orderNo = isset($_GET['order_no']) ? (string)$_GET['order_no'] : '';

$sql = "SELECT order_no, amount FROM fee_orders WHERE order_no = '" . $orderNo . "'";

$rows = [];
$error = '';
try {
    $stmt = db()->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $ex) {
    $error = $ex->getMessage();
}

json_out([
    'bridge' => 'qmedu.sqli.order_trace',
    'count' => count($rows),
    'rows' => $rows,
    'error' => $error,
]);
