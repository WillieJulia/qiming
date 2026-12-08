<?php
/**
 * 系统设置：参数与账号权限
 */
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/layout.php';
require_login();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = post_param('action');
    if ($action === 'update_setting') {
        $key = post_param('setting_key');
        $value = post_param('setting_value');
        if ($key === '') {
            flash_set('参数名称不能为空。', 'error');
        } else {
            $stmt = $pdo->prepare('UPDATE settings SET setting_value = ?, updated_at = ? WHERE setting_key = ?');
            $stmt->execute([$value, date('Y-m-d H:i:s'), $key]);
            flash_set('参数「' . $key . '」已更新。');
        }
    } elseif ($action === 'change_password') {
        $old = isset($_POST['old_password']) ? (string)$_POST['old_password'] : '';
        $new = isset($_POST['new_password']) ? (string)$_POST['new_password'] : '';
        $confirm = isset($_POST['confirm_password']) ? (string)$_POST['confirm_password'] : '';
        $user = current_user();
        $stmt = $pdo->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$user['id']]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($old, $row['password'])) {
            flash_set('原口令不正确。', 'error');
        } elseif (strlen($new) < 8) {
            flash_set('新口令至少 8 位字符。', 'error');
        } elseif ($new !== $confirm) {
            flash_set('两次输入的新口令不一致。', 'error');
        } else {
            $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            flash_set('登录口令已更新，下次登录请使用新口令。');
        }
    }
    header('Location: /settings.php');
    exit;
}

$settings = $pdo->query('SELECT * FROM settings ORDER BY id')->fetchAll();
$users = $pdo->query('SELECT id, username, display_name, role, created_at FROM users ORDER BY id')->fetchAll();
$user = current_user();

$tableCounts = [
    'students' => (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn(),
    'grades' => (int)$pdo->query('SELECT COUNT(*) FROM grades')->fetchColumn(),
    'fee_orders' => (int)$pdo->query('SELECT COUNT(*) FROM fee_orders')->fetchColumn(),
    'attendance' => (int)$pdo->query('SELECT COUNT(*) FROM attendance')->fetchColumn(),
];

$title = '系统设置';
layout_header($title);
flash_render();
?>
<div class="split-even">
  <div class="card">
    <h2 class="card-title">平台参数 <small>修改后即时生效</small></h2>
    <div class="table-wrap">
      <table class="data">
        <thead><tr><th>参数名称</th><th>当前值</th><th>说明</th><th>更新时间</th></tr></thead>
        <tbody>
          <?php foreach ($settings as $s): ?>
            <tr>
              <td class="mono"><?= e($s['setting_key']) ?></td>
              <td><?= e($s['setting_value']) ?></td>
              <td class="muted"><?= e($s['remark']) ?></td>
              <td class="muted mono"><?= e($s['updated_at']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <h2 class="card-title">账号与权限</h2>
    <div class="table-wrap">
      <table class="data">
        <thead><tr><th>账号</th><th>姓名</th><th>角色</th><th>创建时间</th></tr></thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td class="mono"><?= e($u['username']) ?></td>
              <td><?= e($u['display_name']) ?><?= (int)$u['id'] === (int)$user['id'] ? '（当前）' : '' ?></td>
              <td><span class="badge badge-blue"><?= e($u['role']) ?></span></td>
              <td class="muted mono"><?= e($u['created_at']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p style="margin:14px 0 0;color:var(--ink-soft);font-size:12.5px">
      角色权限：超级管理员可维护全部模块；教务管理员可维护学籍、成绩与课表；辅导员可查看学籍与考勤记录。
    </p>
  </div>
</div>

<div class="split-even">
  <div class="card">
    <h2 class="card-title">参数维护</h2>
    <form method="post" action="/settings.php">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="update_setting">
      <div class="form-grid">
        <div class="field">
          <label for="setting_key">参数名称</label>
          <select id="setting_key" name="setting_key">
            <?php foreach ($settings as $s): ?>
              <option value="<?= e($s['setting_key']) ?>"><?= e($s['setting_key']) ?>（<?= e($s['remark']) ?>）</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="setting_value">参数值</label>
          <input type="text" id="setting_value" name="setting_value" placeholder="输入新的参数值" required>
        </div>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn">保存参数</button>
      </div>
    </form>
  </div>

  <div class="card">
    <h2 class="card-title">修改登录口令</h2>
    <form method="post" action="/settings.php" autocomplete="off">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="change_password">
      <div class="form-grid">
        <div class="field">
          <label for="old_password">原口令</label>
          <input type="password" id="old_password" name="old_password" required>
        </div>
        <div class="field">
          <label for="new_password">新口令</label>
          <input type="password" id="new_password" name="new_password" required>
        </div>
        <div class="field">
          <label for="confirm_password">确认新口令</label>
          <input type="password" id="confirm_password" name="confirm_password" required>
        </div>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn">更新口令</button>
      </div>
    </form>
    <p style="margin:14px 0 0;color:var(--ink-soft);font-size:12.5px">
      口令要求：不少于 8 位，建议包含大小写字母、数字与符号组合。
    </p>
  </div>
</div>

<div class="card">
  <h2 class="card-title">数据概览</h2>
  <div class="table-wrap">
    <table class="data">
      <thead><tr><th>数据表</th><th>记录数</th><th>用途</th></tr></thead>
      <tbody>
        <tr><td class="mono">students</td><td class="mono"><?= e($tableCounts['students']) ?></td><td>学籍主档</td></tr>
        <tr><td class="mono">grades</td><td class="mono"><?= e($tableCounts['grades']) ?></td><td>课程成绩</td></tr>
        <tr><td class="mono">fee_orders</td><td class="mono"><?= e($tableCounts['fee_orders']) ?></td><td>缴费单据</td></tr>
        <tr><td class="mono">attendance</td><td class="mono"><?= e($tableCounts['attendance']) ?></td><td>课堂考勤</td></tr>
      </tbody>
    </table>
  </div>
</div>
<?php layout_footer();
