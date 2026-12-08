<?php
/**
 * 登录页
 */
require_once __DIR__ . '/../app/bootstrap.php';

if (is_logged_in()) {
    header('Location: /dashboard.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = post_param('username');
    $password = isset($_POST['password']) ? (string)$_POST['password'] : '';
    $token = $_POST['_csrf'] ?? '';

    if (!is_string($token) || $token === '' || !hash_equals($_SESSION['_csrf'] ?? '', $token)) {
        $error = '页面令牌已失效，请重新提交。';
    } elseif ($username === '' || $password === '') {
        $error = '请输入账号与口令。';
    } elseif (attempt_login($username, $password)) {
        flash_set('登录成功，欢迎回到启明学籍管理平台。');
        header('Location: /dashboard.php');
        exit;
    } else {
        $error = '账号或口令不正确，请核对后重试。';
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>登录 · 启明学籍管理平台</title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<div class="login-wrap">
  <div class="login-panel">
    <aside class="login-side">
      <div>
        <h2>启明学籍管理平台</h2>
        <p>面向高校教务处的学籍、成绩、课表与缴费一体化管理平台，覆盖在校生从入学注册到毕业归档的全流程业务。</p>
        <ul>
          <li>学籍异动线上审批与档案留痕</li>
          <li>成绩录入、总评核算与班级排名</li>
          <li>班级课表编排与考勤异常跟踪</li>
          <li>缴费单核对与欠费提醒</li>
        </ul>
      </div>
      <div class="login-side-foot">安徽启明教育科技有限公司 · 合肥市高新区望江西路 5089 号</div>
    </aside>
    <section class="login-form">
      <h1>账号登录</h1>
      <p class="sub">请使用教务处统一分配的账号登录</p>
      <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
      <?php endif; ?>
      <form method="post" action="/index.php" autocomplete="off">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <div class="field">
          <label for="username">账号</label>
          <input type="text" id="username" name="username" value="<?= e($username) ?>" placeholder="请输入登录账号" required>
        </div>
        <div class="field">
          <label for="password">口令</label>
          <input type="password" id="password" name="password" placeholder="请输入登录口令" required>
        </div>
        <button type="submit" class="btn">登录平台</button>
      </form>
      <div class="login-hint">
        默认账号：admin@qiming-edu.cn<br>
        初始口令：Qmedu@2026<br>
        首次登录后请在系统设置中修改口令。
      </div>
    </section>
  </div>
</div>
</body>
</html>
