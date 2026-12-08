<?php
/**
 * 学籍详情
 */
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/layout.php';
require_login();

$pdo = db();
$studentNo = get_param('student_no');

$stmt = $pdo->prepare('SELECT * FROM students WHERE student_no = ? LIMIT 1');
$stmt->execute([$studentNo]);
$student = $stmt->fetch();

$title = '学籍详情';
layout_header($title);
flash_render();

if (!$student) {
    echo '<div class="card"><div class="empty">未找到学号为 ' . e($studentNo) . ' 的学籍记录。</div>'
        . '<p style="text-align:center"><a href="/students.php">返回学籍列表</a></p></div>';
    layout_footer();
    exit;
}

$stmt = $pdo->prepare('SELECT course, credits, usual_score, final_score, total_score, semester, teacher FROM grades WHERE student_no = ? ORDER BY semester DESC, id DESC');
$stmt->execute([$student['student_no']]);
$grades = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT order_no, fee_type, amount, status, created_at, paid_at FROM fee_orders WHERE student_no = ? ORDER BY created_at DESC');
$stmt->execute([$student['student_no']]);
$fees = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT attend_date, period, status, teacher, remark FROM attendance WHERE student_no = ? ORDER BY attend_date DESC LIMIT 10');
$stmt->execute([$student['student_no']]);
$attendance = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT * FROM classes WHERE id = ? LIMIT 1');
$stmt->execute([$student['class_id']]);
$class = $stmt->fetch();

$avgScore = 0.0;
if ($grades) {
    $sum = 0;
    foreach ($grades as $g) {
        $sum += (int)$g['total_score'];
    }
    $avgScore = round($sum / count($grades), 1);
}
$unpaid = 0.0;
foreach ($fees as $f) {
    if ($f['status'] !== '已缴') {
        $unpaid += (float)$f['amount'];
    }
}
?>
<div class="split">
  <div>
    <div class="card">
      <h2 class="card-title">基本信息 <small>学号 <?= e($student['student_no']) ?></small></h2>
      <table class="detail">
        <tr><th>姓名</th><td><?= e($student['name']) ?></td></tr>
        <tr><th>性别</th><td><?= e($student['gender']) ?></td></tr>
        <tr><th>学号</th><td class="mono"><?= e($student['student_no']) ?></td></tr>
        <tr><th>院系</th><td><?= e($student['department']) ?></td></tr>
        <tr><th>专业</th><td><?= e($student['major']) ?></td></tr>
        <tr><th>年级</th><td><?= e($student['grade']) ?></td></tr>
        <tr><th>行政班</th><td><?= e($student['class_name']) ?></td></tr>
        <tr><th>学籍状态</th><td><span class="badge badge-green"><?= e($student['status']) ?></span></td></tr>
        <tr><th>联系电话</th><td class="mono"><?= e($student['phone']) ?></td></tr>
        <tr><th>入学日期</th><td><?= e($student['enrolled_at']) ?></td></tr>
        <tr><th>班主任</th><td><?= e($class['head_teacher'] ?? '—') ?></td></tr>
        <tr><th>固定教室</th><td><?= e($class['classroom'] ?? '—') ?></td></tr>
      </table>
    </div>

    <div class="card">
      <h2 class="card-title">成绩记录 <small>平均总评 <?= e($avgScore) ?> 分</small></h2>
      <?php if (!$grades): ?>
        <div class="empty">该生暂无成绩记录</div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="data">
            <thead><tr><th>学期</th><th>课程</th><th>学分</th><th>平时分</th><th>期末分</th><th>总评</th><th>任课教师</th></tr></thead>
            <tbody>
              <?php foreach ($grades as $g): ?>
                <tr>
                  <td class="muted"><?= e($g['semester']) ?></td>
                  <td><?= e($g['course']) ?></td>
                  <td class="mono"><?= e($g['credits']) ?></td>
                  <td><?= e($g['usual_score']) ?></td>
                  <td><?= e($g['final_score']) ?></td>
                  <td><span class="badge <?= (int)$g['total_score'] >= 60 ? 'badge-green' : 'badge-red' ?>"><?= e($g['total_score']) ?></span></td>
                  <td><?= e($g['teacher']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <div class="card">
      <h2 class="card-title">考勤记录 <small>最近 10 条</small></h2>
      <?php if (!$attendance): ?>
        <div class="empty">该生暂无考勤记录</div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="data">
            <thead><tr><th>日期</th><th>节次</th><th>状态</th><th>任课教师</th><th>备注</th></tr></thead>
            <tbody>
              <?php foreach ($attendance as $a): ?>
                <tr>
                  <td class="mono"><?= e($a['attend_date']) ?></td>
                  <td class="muted"><?= e($a['period']) ?></td>
                  <td><?= e($a['status']) ?></td>
                  <td><?= e($a['teacher']) ?></td>
                  <td class="muted"><?= e($a['remark'] !== '' ? $a['remark'] : '—') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div>
    <div class="card">
      <h2 class="card-title">缴费情况</h2>
      <p style="margin:0 0 12px;font-size:13px;color:var(--ink-soft)">
        共 <?= e(count($fees)) ?> 张缴费单 · 未结清金额
        <strong style="color:var(--danger)">¥<?= e(number_format($unpaid, 2)) ?></strong>
      </p>
      <?php if (!$fees): ?>
        <div class="empty">暂无缴费单</div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="data">
            <thead><tr><th>缴费单号</th><th>类型</th><th>金额</th><th>状态</th></tr></thead>
            <tbody>
              <?php foreach ($fees as $f): ?>
                <tr>
                  <td><a class="mono" href="/fee_detail.php?order_no=<?= e(urlencode($f['order_no'])) ?>"><?= e($f['order_no']) ?></a></td>
                  <td><?= e($f['fee_type']) ?></td>
                  <td class="mono">¥<?= e(number_format((float)$f['amount'], 2)) ?></td>
                  <td>
                    <?php if ($f['status'] === '已缴'): ?>
                      <span class="badge badge-green">已缴</span>
                    <?php elseif ($f['status'] === '部分缴纳'): ?>
                      <span class="badge badge-amber">部分缴纳</span>
                    <?php else: ?>
                      <span class="badge badge-red">未缴</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <div class="card">
      <h2 class="card-title">操作</h2>
      <p style="margin:0;display:flex;gap:10px;flex-wrap:wrap">
        <a class="btn btn-ghost btn-sm" href="/students.php">返回列表</a>
        <a class="btn btn-ghost btn-sm" href="/grades.php?kw=<?= e(urlencode($student['student_no'])) ?>">查看成绩单</a>
      </p>
    </div>
  </div>
</div>
<?php layout_footer();
