<?php
/**
 * 学籍管理：列表 + 筛选
 */
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/layout.php';
require_login();

$pdo = db();

$kw = get_param('kw');
$dept = get_param('department');
$grade = get_param('grade');
$status = get_param('status');
$page = max(1, (int)get_param('page', '1'));
$perPage = 12;

$where = [];
$args = [];
if ($kw !== '') {
    $where[] = '(student_no LIKE :kw OR name LIKE :kw2)';
    $args[':kw'] = '%' . $kw . '%';
    $args[':kw2'] = '%' . $kw . '%';
}
if ($dept !== '') {
    $where[] = 'department = :dept';
    $args[':dept'] = $dept;
}
if ($grade !== '') {
    $where[] = 'grade = :grade';
    $args[':grade'] = $grade;
}
if ($status !== '') {
    $where[] = 'status = :status';
    $args[':status'] = $status;
}
$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare('SELECT COUNT(*) FROM students' . $whereSql);
$stmt->execute($args);
$total = (int)$stmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare('SELECT * FROM students' . $whereSql . ' ORDER BY student_no ASC LIMIT ' . $perPage . ' OFFSET ' . $offset);
$stmt->execute($args);
$rows = $stmt->fetchAll();

$depts = $pdo->query('SELECT DISTINCT department FROM students ORDER BY department')->fetchAll(PDO::FETCH_COLUMN);
$grades = $pdo->query('SELECT DISTINCT grade FROM students ORDER BY grade DESC')->fetchAll(PDO::FETCH_COLUMN);

$query = ['kw' => $kw, 'department' => $dept, 'grade' => $grade, 'status' => $status];

$title = '学籍管理';
layout_header($title);
flash_render();
?>
<div class="card">
  <form class="filter-form" method="get" action="/students.php">
    <div class="field">
      <label for="kw">学号 / 姓名</label>
      <input type="text" id="kw" name="kw" value="<?= e($kw) ?>" placeholder="输入学号或姓名">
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
    <div class="field">
      <label for="grade">年级</label>
      <select id="grade" name="grade">
        <option value="">全部年级</option>
        <?php foreach ($grades as $g): ?>
          <option value="<?= e($g) ?>" <?= $g === $grade ? 'selected' : '' ?>><?= e($g) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="status">学籍状态</label>
      <select id="status" name="status">
        <option value="">全部状态</option>
        <?php foreach (['在读', '休学', '转专业', '毕业'] as $s): ?>
          <option value="<?= e($s) ?>" <?= $s === $status ? 'selected' : '' ?>><?= e($s) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <button type="submit" class="btn">查询</button>
    </div>
    <div class="field">
      <a class="btn btn-ghost" href="/students.php">重置</a>
    </div>
  </form>
</div>

<div class="card">
  <h2 class="card-title">学籍名册 <small>共 <?= e($total) ?> 条记录</small></h2>
  <?php if (!$rows): ?>
    <div class="empty">没有符合条件的学籍记录</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data">
        <thead>
          <tr>
            <th>学号</th><th>姓名</th><th>性别</th><th>院系</th><th>专业</th><th>年级</th><th>班级</th><th>状态</th><th>操作</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="mono"><?= e($r['student_no']) ?></td>
              <td><?= e($r['name']) ?></td>
              <td class="muted"><?= e($r['gender']) ?></td>
              <td><?= e($r['department']) ?></td>
              <td><?= e($r['major']) ?></td>
              <td class="muted"><?= e($r['grade']) ?></td>
              <td><?= e($r['class_name']) ?></td>
              <td>
                <?php
                $badge = 'badge-gray';
                if ($r['status'] === '在读') {
                    $badge = 'badge-green';
                } elseif ($r['status'] === '休学') {
                    $badge = 'badge-amber';
                } elseif ($r['status'] === '毕业') {
                    $badge = 'badge-blue';
                }
                ?>
                <span class="badge <?= $badge ?>"><?= e($r['status']) ?></span>
              </td>
              <td><a href="/student_detail.php?student_no=<?= e(urlencode($r['student_no'])) ?>">查看详情</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php render_pager($page, $pages, $query); ?>
  <?php endif; ?>
</div>
<?php layout_footer();
