<?php
/**
 * 退出登录
 */
require_once __DIR__ . '/../app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    logout();
}

header('Location: /index.php');
exit;
