<?php
/**
 * 工作台
 */
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/layout.php';
require_login();

$pdo = db();

// 以考勤库中最新一条记录的当周作为"本周"口径
$latestDate = (string)$pdo->query('SELECT MAX(attend_date) FROM attendance')->fetchColumn();
if ($latestDate === '' || $latestDate === null) {
    $latestDate = date('Y-m-d');
}
$weekStartTs = strtotime($latestDate . ' -' . ((int)date('N', strtotime($latestDate)) - 1) . ' days');
$weekStart = date('Y-m-d', $weekStartTs);
$weekEnd = date('Y-m-d', $weekStartTs + 6 * 86400);

$totalStudents = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status = '在读'")->fetchColumn();
$totalAll = (int)$pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$deptCount = (int)$pdo->query("SELECT COUNT(DISTINCT department) FROM students")->fetchColumn();
$classCount = (int)$pdo->query("SELECT COUNT(*) FROM classes")->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM attendance WHERE attend_date BETWEEN ? AND ? AND status <> ?');
$stmt->execute([$weekStart, $weekEnd, '正常']);
$abnormalWeek = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM attendance WHERE attend_date BETWEEN ? AND ?');
$stmt->execute([$weekStart, $weekEnd]);
$totalWeek = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE status <> '在读'");
$stmt->execute();
$pendingChanges = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM grades');
$stmt->execute();
$gradeTotal = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM fee_orders WHERE status <> ?');
$stmt->execute(['已缴']);
$unpaidOrders = (int)$stmt->fetchColumn();

$recentGrades = $pdo->query('SELECT student_no, student_name, course, usual_score, final_score, total_score, semester FROM grades ORDER BY id DESC LIMIT 8')->fetchAll();

$recentAttendance = $pdo->query("SELECT student_no, student_name, class_name, attend_date, period, status, teacher FROM attendance WHERE status <> '正常' ORDER BY attend_date DESC, id DESC LIMIT 8")->fetchAll();

$pendingList = $pdo->query("SELECT student_no, name, status, department, major, class_name FROM students WHERE status <> '在读' ORDER BY id DESC LIMIT 8")->fetchAll();

$deptStats = $pdo->query("SELECT department, COUNT(*) AS total FROM students GROUP BY department ORDER BY total DESC")->fetchAll();

$title = '工作台';
layout_header($title);
flash_render();
?>
<section class="stat-grid">
  <div class="stat">
    <div class="stat-label">在校生人数</div>
    <div class="stat-value"><?= e($totalStudents) ?></div>
    <div class="stat-hint">学籍库在册 <?= e($totalAll) ?> 人 · 覆盖 <?= e($deptCount) ?> 个二级学院</div>
  </div>
  <div class="stat">
    <div class="stat-label">本周考勤异常</div>
    <div class="stat-value"><?= e($abnormalWeek) ?></div>
    <div class="stat-hint"><?= e($weekStart) ?> 至 <?= e($weekEnd) ?> 共记录 <?= e($totalWeek) ?> 条</div>
  </div>
  <div class="stat">
    <div class="stat-label">待审批学籍异动</div>
    <div class="stat-value"><?= e($pendingChanges) ?></div>
    <div class="stat-hint">休学 / 转专业 / 毕业归档等待处理</div>
  </div>
  <div class="stat">
    <div class="stat-label">成绩记录总数</div>
    <div class="stat-value"><?= e($gradeTotal) ?></div>
    <div class="stat-hint"><?= e($classCount) ?> 个行政班 · 未结清缴费单 <?= e($unpaidOrders) ?> 张</div>
  </div>
</section>

<div class="split">
  <div>
    <div class="card">
      <h2 class="card-title">最近成绩录入 <small>按录入时间倒序</small></h2>
      <div class="table-wrap">
        <table class="data">
          <thead>
            <tr><th>学号</th><th>姓名</th><th>课程</th><th>平时分</th><th>期末分</th><th>总评</th><th>学期</th></tr>
          </thead>
          <tbody>
            <?php foreach ($recentGrades as $g): ?>
              <tr>
                <td class="mono"><?= e($g['student_no']) ?></td>
                <td><?= e($g['student_name']) ?></td>
                <td><?= e($g['course']) ?></td>
                <td><?= e($g['usual_score']) ?></td>
                <td><?= e($g['final_score']) ?></td>
                <td>
                  <?php if ((int)$g['total_score'] >= 60): ?>
                    <span class="badge badge-green"><?= e($g['total_score']) ?></span>
                  <?php else: ?>
                    <span class="badge badge-red"><?= e($g['total_score']) ?></span>
                  <?php endif; ?>
                </td>
                <td class="muted"><?= e($g['semester']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p style="margin:14px 0 0"><a href="/grades.php">进入成绩管理 →</a></p>
    </div>

    <div class="card">
      <h2 class="card-title">近期考勤异常 <small>近 30 天记录</small></h2>
      <div class="table-wrap">
        <table class="data">
          <thead>
            <tr><th>日期</th><th>学号</th><th>姓名</th><th>班级</th><th>节次</th><th>状态</th><th>任课教师</th></tr>
          </thead>
          <tbody>
            <?php foreach ($recentAttendance as $a): ?>
              <tr>
                <td class="mono"><?= e($a['attend_date']) ?></td>
                <td class="mono"><?= e($a['student_no']) ?></td>
                <td><?= e($a['student_name']) ?></td>
                <td><?= e($a['class_name']) ?></td>
                <td class="muted"><?= e($a['period']) ?></td>
                <td>
                  <?php if ($a['status'] === '旷课'): ?>
                    <span class="badge badge-red"><?= e($a['status']) ?></span>
                  <?php elseif ($a['status'] === '请假'): ?>
                    <span class="badge badge-blue"><?= e($a['status']) ?></span>
                  <?php else: ?>
                    <span class="badge badge-amber"><?= e($a['status']) ?></span>
                  <?php endif; ?>
                </td>
                <td><?= e($a['teacher']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p style="margin:14px 0 0"><a href="/attendance.php">查看全部考勤记录 →</a></p>
    </div>
  </div>

  <div>
    <div class="card">
      <h2 class="card-title">待审批学籍异动</h2>
      <?php if (!$pendingList): ?>
        <div class="empty">暂无待处理事项</div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="data">
            <thead><tr><th>学号</th><th>姓名</th><th>异动类型</th></tr></thead>
            <tbody>
              <?php foreach ($pendingList as $p): ?>
                <tr>
                  <td class="mono"><?= e($p['student_no']) ?></td>
                  <td><a href="/student_detail.php?student_no=<?= e(urlencode($p['student_no'])) ?>"><?= e($p['name']) ?></a></td>
                  <td><span class="badge badge-amber"><?= e($p['status']) ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <p style="margin:14px 0 0"><a href="/students.php?status=休学">前往学籍管理 →</a></p>
      <?php endif; ?>
    </div>

    <div class="card">
      <h2 class="card-title">按学院分布</h2>
      <div class="table-wrap">
        <table class="data">
          <thead><tr><th>二级学院</th><th>在册人数</th></tr></thead>
          <tbody>
            <?php foreach ($deptStats as $d): ?>
              <tr>
                <td><?= e($d['department']) ?></td>
                <td class="mono"><?= e($d['total']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <h2 class="card-title">教务提醒</h2>
      <ul style="margin:0;padding-left:18px;font-size:13px;color:var(--ink-soft);line-height:2">
        <li>2026 年春季学期学籍异动材料请于 3 月 20 日前归档。</li>
        <li>2025-2026-2 学期成绩录入通道开放至 6 月 30 日。</li>
        <li>毕业班学籍档案核查已启动，涉及英语 2301 班 1 人。</li>
        <li>欠费学生缴费提醒由财务处统一推送。</li>
      </ul>
    </div>
  </div>
</div>
<?php layout_footer();
