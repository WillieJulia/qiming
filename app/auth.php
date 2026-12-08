<?php
/**
 * 登录、登出、CSRF 与会话校验
 */

function is_logged_in(): bool
{
    return isset($_SESSION['uid']);
}

/**
 * 业务页统一守卫：未登录跳转登录页
 */
function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: /index.php');
        exit;
    }
}

/**
 * 当前登录用户信息
 */
function current_user(): array
{
    return [
        'id' => $_SESSION['uid'] ?? 0,
        'username' => $_SESSION['username'] ?? '',
        'display_name' => $_SESSION['display_name'] ?? '',
        'role' => $_SESSION['role'] ?? '',
    ];
}

/**
 * 生成/复用会话 CSRF 令牌
 */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['_csrf'];
}

/**
 * 校验 POST 请求的 CSRF 令牌
 */
function check_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || $token === '' || !hash_equals($_SESSION['_csrf'] ?? '', $token)) {
        http_response_code(400);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="utf-8"><title>请求校验失败</title></head>'
            . '<body style="font-family:sans-serif;padding:48px;color:#33413d">'
            . '<h2>会话校验未通过</h2><p>页面令牌已失效，请返回上一页重新提交。</p>'
            . '<p><a href="/index.php">返回登录</a></p></body></html>';
        exit;
    }
}

/**
 * 处理登录表单
 */
function attempt_login(string $username, string $password): bool
{
    $stmt = db()->prepare('SELECT * FROM users WHERE username = :u LIMIT 1');
    $stmt->execute([':u' => $username]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['display_name'] = $user['display_name'];
    $_SESSION['role'] = $user['role'];
    return true;
}

/**
 * 退出登录
 */
function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
