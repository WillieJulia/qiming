<?php
/**
 * 启明学籍管理平台 应用启动引导
 * 统一初始化会话、数据库连接与公共函数
 */

define('APP_ROOT', dirname(__DIR__));
define('DOC_ROOT', APP_ROOT . DIRECTORY_SEPARATOR . 'public');
define('DB_PATH', APP_ROOT . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'qmedu.db');

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_strict_mode', '1');
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

/**
 * HTML 输出转义
 */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * 输出 JSON 并结束请求
 */
function json_out(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

/**
 * 将命令输出等文本统一转为 UTF-8，避免 JSON 编码失败
 */
function utf8_text($value): string
{
    $text = (string)$value;
    if ($text === '' || mb_check_encoding($text, 'UTF-8')) {
        return $text;
    }
    $converted = @mb_convert_encoding($text, 'UTF-8', 'GBK');
    if ($converted !== false && mb_check_encoding($converted, 'UTF-8')) {
        return $converted;
    }
    return mb_convert_encoding($text, 'UTF-8', 'UTF-8');
}

/**
 * 读取 GET 参数（字符串）
 */
function get_param(string $name, string $default = ''): string
{
    return isset($_GET[$name]) ? trim(utf8_text((string)$_GET[$name])) : $default;
}

/**
 * 读取 POST 参数（字符串）
 */
function post_param(string $name, string $default = ''): string
{
    return isset($_POST[$name]) ? trim(utf8_text((string)$_POST[$name])) : $default;
}

/**
 * 闪存提示：写入会话
 */
function flash_set(string $message, string $type = 'ok'): void
{
    $_SESSION['_flash'] = ['message' => $message, 'type' => $type];
}

/**
 * 闪存提示：取出并清除
 */
function flash_take(): ?array
{
    if (empty($_SESSION['_flash'])) {
        return null;
    }
    $flash = $_SESSION['_flash'];
    unset($_SESSION['_flash']);
    return $flash;
}
