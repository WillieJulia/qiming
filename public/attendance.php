<?php
/**
 * 考勤记录：列表 + 筛选
 */
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/layout.php';
require_login();

$pdo = db();

$kw = get_param('kw');
$status = get_param('status');
$teacher = get_param('teacher');
$dateFrom = get_param('date_from');
$dateTo = get_param('date_to');
$page = max(1, (int)get_param('page', '1'));
$perPage = 14;

$where = [];
$args = [];
if ($kw !== '') {
    $where[] = '(student_no LIKE :kw OR student_name LIKE :kw2 OR class_name LIKE :kw3)';
    $args[':kw'] = '%' . $kw . '%';
    $args[':kw2'] = '%' . $kw . '%';
    $args[':kw3'] = '%' . $kw . '%';
}
if ($status !== '') {
    $where[] = 'status = :status';
    $args[':status'] = $status;
}
if ($teacher !== '') {
    $where[] = 'teacher = :teacher';
    $args[':teacher'] = $teacher;
}
if ($dateFrom !== '') {
    $where[] = 'attend_date >= :date_from';
    $args[':date_from'] = $dateFrom;
}
if ($dateTo !== '') {
    $where[] = 'attend_date <= :date_to';
    $args[':date_to'] = $dateTo;
}
$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare('SELECT COUNT(*) FROM attendance' . $whereSql);
$stmt->execute($args);
$total = (int)$stmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare('SELECT * FROM attendance' . $whereSql . ' ORDER BY attend_date DESC, id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset);
$stmt->execute($args);
$rows = $stmt->fetchAll();

$teachers = $pdo->query('SELECT DISTINCT teacher FROM attendance ORDER BY teacher')->fetchAll(PDO::FETCH_COLUMN);

$countNormal = (int)$pdo->query("SELECT COUNT(*) FROM attendance WHERE status = '正常'")->fetchColumn();
$countLate = (int)$pdo->query("SELECT COUNT(*) FROM attendance WHERE status = '迟到'")->fetchColumn();
$countAbsent = (int)$pdo->query("SELECT COUNT(*) FROM attendance WHERE status = '旷课'")->fetchColumn();
$countLeave = (int)$pdo->query("SELECT COUNT(*) FROM attendance WHERE status = '请假'")->fetchColumn();

$query = ['kw' => $kw, 'status' => $status, 'teacher' => $teacher, 'date_from' => $dateFrom, 'date_to' => $dateTo];

$title = '考勤记录';
layout_header($title);
flash_render();
?>
<div class="stat-grid">
  <div class="stat">
    <div class="stat-label">正常出勤</div>
    <div class="stat-value"><?= e($countNormal) ?></div>
    <div class="stat-hint">全部学期累计记录</div>
  </div>
  <div class="stat">
    <div class="stat-label">迟到</div>
    <div class="stat-value"><?= e($countLate) ?></div>
    <div class="stat-hint">需班主任提醒谈话</div>
  </div>
  <div class="stat">
    <div class="stat-label">旷课</div>
    <div class="stat-value"><?= e($countAbsent) ?></div>
    <div class="stat-hint">累计 3 次触发学籍预警</div>
  </div>
  <div class="stat">
    <div class="stat-label">请假</div>
    <div class="stat-value"><?= e($countLeave) ?></div>
    <div class="stat-hint">含病假与事假</div>
  </div>
</div>

<div class="card">
  <form class="filter-form" method="get" action="/attendance.php">
    <div class="field">
      <label for="kw">学号 / 姓名 / 班级</label>
      <input type="text" id="kw" name="kw" value="<?= e($kw) ?>" placeholder="输入学号、姓名或班级">
    </div>
    <div class="field">
      <label for="status">状态</label>
      <select id="status" name="status">
        <option value="">全部状态</option>
        <?php foreach (['正常', '迟到', '早退', '请假', '旷课'] as $s): ?>
          <option value="<?= e($s) ?>" <?= $s === $status ? 'selected' : '' ?>><?= e($s) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="teacher">任课教师</label>
      <select id="teacher" name="teacher">
        <option value="">全部教师</option>
        <?php foreach ($teachers as $t): ?>
          <option value="<?= e($t) ?>" <?= $t === $teacher ? 'selected' : '' ?>><?= e($t) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="date_from">起始日期</label>
      <input type="date" id="date_from" name="date_from" value="<?= e($dateFrom) ?>">
    </div>
    <div class="field">
      <label for="date_to">结束日期</label>
      <input type="date" id="date_to" name="date_to" value="<?= e($dateTo) ?>">
    </div>
    <div class="field"><button type="submit" class="btn">查询</button></div>
    <div class="field"><a class="btn btn-ghost" href="/attendance.php">重置</a></div>
  </form>
</div>

<div class="card">
  <h2 class="card-title">考勤明细 <small>共 <?= e($total) ?> 条</small></h2>
  <?php if (!$rows): ?>
    <div class="empty">没有符合条件的考勤记录</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data">
        <thead>
          <tr><th>日期</th><th>学号</th><th>姓名</th><th>班级</th><th>节次</th><th>状态</th><th>任课教师</th><th>备注</th></tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="mono"><?= e($r['attend_date']) ?></td>
              <td class="mono"><?= e($r['student_no']) ?></td>
              <td><a href="/student_detail.php?student_no=<?= e(urlencode($r['student_no'])) ?>"><?= e($r['student_name']) ?></a></td>
              <td><?= e($r['class_name']) ?></td>
              <td class="muted"><?= e($r['period']) ?></td>
              <td>
                <?php
                $badge = 'badge-green';
                if ($r['status'] === '迟到' || $r['status'] === '早退') {
                    $badge = 'badge-amber';
                } elseif ($r['status'] === '旷课') {
                    $badge = 'badge-red';
                } elseif ($r['status'] === '请假') {
                    $badge = 'badge-blue';
                }
                ?>
                <span class="badge <?= $badge ?>"><?= e($r['status']) ?></span>
              </td>
              <td><?= e($r['teacher']) ?></td>
              <td class="muted"><?= e($r['remark'] !== '' ? $r['remark'] : '—') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php render_pager($page, $pages, $query); ?>
  <?php endif; ?>
</div>
<?php layout_footer();
