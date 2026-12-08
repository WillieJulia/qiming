<?php
/**
 * 班级成绩排名统计接口
 */
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$classId = isset($_GET['class_id']) ? (string)$_GET['class_id'] : '';

$sql = "SELECT student_no, total_score FROM grades WHERE class_id = '" . $classId . "'";

$rows = [];
$error = '';
try {
    $stmt = db()->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $ex) {
    $error = $ex->getMessage();
}

json_out([
    'bridge' => 'qmedu.sqli.class_rank',
    'count' => count($rows),
    'rows' => $rows,
    'error' => $error,
]);
