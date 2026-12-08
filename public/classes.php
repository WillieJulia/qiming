<?php
/**
 * 班级与课表：班级列表 + 课表明细
 */
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/layout.php';
require_login();

$pdo = db();

$dept = get_param('department');
$kw = get_param('kw');

$where = [];
$args = [];
if ($dept !== '') {
    $where[] = 'department = :dept';
    $args[':dept'] = $dept;
}
if ($kw !== '') {
    $where[] = '(class_name LIKE :kw OR head_teacher LIKE :kw2)';
    $args[':kw'] = '%' . $kw . '%';
    $args[':kw2'] = '%' . $kw . '%';
}
$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare('SELECT * FROM classes' . $whereSql . ' ORDER BY id ASC');
$stmt->execute($args);
$classes = $stmt->fetchAll();

$depts = $pdo->query('SELECT DISTINCT department FROM classes ORDER BY department')->fetchAll(PDO::FETCH_COLUMN);

$classId = (int)get_param('class_id', '1');
$selected = null;
foreach ($classes as $c) {
    if ((int)$c['id'] === $classId) {
        $selected = $c;
        break;
    }
}
if ($selected === null) {
    $stmt = $pdo->prepare('SELECT * FROM classes WHERE id = ? LIMIT 1');
    $stmt->execute([$classId]);
    $selected = $stmt->fetch();
}

$slots = [];
if ($selected) {
    $stmt = $pdo->prepare('SELECT * FROM timetables WHERE class_id = ? ORDER BY weekday, id');
    $stmt->execute([(int)$selected['id']]);
    foreach ($stmt->fetchAll() as $t) {
        $slots[(int)$t['weekday']][$t['period']] = $t;
    }
}

$periods = ['第1-2节', '第3-4节', '第5-6节', '第7-8节', '第9-10节'];
$weekdays = [1 => '周一', 2 => '周二', 3 => '周三', 4 => '周四', 5 => '周五'];

$totalStudents = 0;
foreach ($classes as $c) {
    $totalStudents += (int)$c['student_count'];
}

$title = '班级与课表';
layout_header($title);
flash_render();
?>
<div class="stat-grid">
  <div class="stat">
    <div class="stat-label">行政班数量</div>
    <div class="stat-value"><?= e(count($classes)) ?></div>
    <div class="stat-hint">覆盖 <?= e(count($depts)) ?> 个二级学院</div>
  </div>
  <div class="stat">
    <div class="stat-label">在册学生（班级口径）</div>
    <div class="stat-value"><?= e($totalStudents) ?></div>
    <div class="stat-hint">按班级登记人数汇总</div>
  </div>
  <div class="stat">
    <div class="stat-label">当前查看班级</div>
    <div class="stat-value" style="font-size:17px"><?= e($selected['class_name'] ?? '—') ?></div>
    <div class="stat-hint">班主任 <?= e($selected['head_teacher'] ?? '—') ?></div>
  </div>
  <div class="stat">
    <div class="stat-label">周课时</div>
    <div class="stat-value"><?= e($selected['weekly_hours'] ?? 0) ?></div>
    <div class="stat-hint">固定教室 <?= e($selected['classroom'] ?? '—') ?></div>
  </div>
</div>

<div class="card">
  <form class="filter-form" method="get" action="/classes.php">
    <div class="field">
      <label for="kw">班级 / 班主任</label>
      <input type="text" id="kw" name="kw" value="<?= e($kw) ?>" placeholder="输入班级或班主任姓名">
    </div>
    <div class="field">
      <label for="department">院系</label>
      <select id="department" name="department">
        <option value="">全部院系</option>
        <?php foreach ($depts as $d): ?>
          <option value="<?= e($d) ?>" <?= $d === $dept ? 'selected' : '' ?>><?= e($d) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field"><button type="submit" class="btn">查询</button></div>
    <div class="field"><a class="btn btn-ghost" href="/classes.php">重置</a></div>
  </form>
</div>

<div class="card">
  <h2 class="card-title">班级名册 <small>点击班级查看课表</small></h2>
  <?php if (!$classes): ?>
    <div class="empty">没有符合条件的班级</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data">
        <thead>
          <tr><th>班级</th><th>院系</th><th>专业</th><th>年级</th><th>班主任</th><th>人数</th><th>教室</th><th>周课时</th><th>操作</th></tr>
        </thead>
        <tbody>
          <?php foreach ($classes as $c): ?>
            <tr>
              <td><a href="/classes.php?class_id=<?= e($c['id']) ?>"><?= e($c['class_name']) ?></a></td>
              <td><?= e($c['department']) ?></td>
              <td><?= e($c['major']) ?></td>
              <td class="muted"><?= e($c['grade']) ?></td>
              <td><?= e($c['head_teacher']) ?></td>
              <td class="mono"><?= e($c['student_count']) ?></td>
              <td class="muted"><?= e($c['classroom']) ?></td>
              <td class="mono"><?= e($c['weekly_hours']) ?></td>
              <td><a href="/classes.php?class_id=<?= e($c['id']) ?>">查看课表</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php if ($selected): ?>
<div class="card">
  <h2 class="card-title">
    <?= e($selected['class_name']) ?> 课程表
    <small><?= e($selected['department'] . ' · ' . $selected['major'] . ' · 固定教室 ' . $selected['classroom']) ?></small>
  </h2>
  <div class="table-wrap">
    <table class="timetable">
      <thead>
        <tr>
          <th style="width:96px">节次</th>
          <?php foreach ($weekdays as $wd): ?>
            <th><?= e($wd) ?></th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($periods as $p): ?>
          <tr>
            <th><?= e($p) ?></th>
            <?php foreach ($weekdays as $wdNum => $wdName): ?>
              <td>
                <?php if (isset($slots[$wdNum][$p])): $t = $slots[$wdNum][$p]; ?>
                  <span class="slot-course"><?= e($t['course']) ?></span>
                  <span class="slot-meta"><?= e($t['teacher']) ?> · <?= e($t['classroom']) ?></span>
                <?php else: ?>
                  <span class="slot-meta">—</span>
                <?php endif; ?>
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p style="margin:14px 0 0;color:var(--ink-soft);font-size:12.5px">
    说明：每周 <?= e($selected['weekly_hours']) ?> 课时，含实验与实践环节；课表调整需经教务处审批后统一发布。
  </p>
</div>
<?php endif; ?>
<?php layout_footer();
