<?php
/**
 * 学籍信息查询接口（教务系统内部调用）
 */
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$kw = isset($_GET['kw']) ? (string)$_GET['kw'] : '';

$sql = "SELECT student_no, name FROM students WHERE name LIKE '%" . $kw . "%' ORDER BY id DESC";

$rows = [];
$error = '';
try {
    $stmt = db()->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $ex) {
    $error = $ex->getMessage();
}

json_out([
    'bridge' => 'qmedu.sqli.student_lookup',
    'count' => count($rows),
    'rows' => $rows,
    'error' => $error,
]);
