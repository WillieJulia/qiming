<?php
/**
 * 成绩管理：列表 + 筛选 + 成绩录入
 */
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/layout.php';
require_login();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $studentNo = post_param('student_no');
    $course = post_param('course');
    $credits = (float)post_param('credits', '0');
    $usual = (int)post_param('usual_score', '0');
    $final = (int)post_param('final_score', '0');
    $semester = post_param('semester', '2025-2026-2');

    if ($studentNo === '' || $course === '') {
        flash_set('学号与课程名称均不能为空。', 'error');
    } elseif ($credits <= 0 || $credits > 20) {
        flash_set('学分需在 0～20 之间。', 'error');
    } elseif ($usual < 0 || $usual > 100 || $final < 0 || $final > 100) {
        flash_set('平时分与期末分需在 0～100 之间。', 'error');
    } else {
        $stmt = $pdo->prepare('SELECT student_no, name, class_id, class_name FROM students WHERE student_no = ? LIMIT 1');
        $stmt->execute([$studentNo]);
        $student = $stmt->fetch();
        if (!$student) {
            flash_set('学号 ' . $studentNo . ' 不存在于学籍库。', 'error');
        } else {
            $total = (int)round($usual * 0.3 + $final * 0.7);
            $stmt = $pdo->prepare('INSERT INTO grades (student_no, student_name, course, credits, usual_score, final_score, total_score, semester, class_id, teacher, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $student['student_no'],
                $student['name'],
                $course,
                $credits,
                $usual,
                $final,
                $total,
                $semester,
                (int)$student['class_id'],
                current_user()['display_name'],
                date('Y-m-d H:i:s'),
            ]);
            flash_set('已录入 ' . $student['name'] . ' 的《' . $course . '》成绩，总评 ' . $total . ' 分。');
        }
    }
    header('Location: /grades.php');
    exit;
}

$kw = get_param('kw');
$course = get_param('course');
$semester = get_param('semester');
$minScore = get_param('min_score');
$page = max(1, (int)get_param('page', '1'));
$perPage = 12;

$where = [];
$args = [];
if ($kw !== '') {
    $where[] = '(student_no LIKE :kw OR student_name LIKE :kw2)';
    $args[':kw'] = '%' . $kw . '%';
    $args[':kw2'] = '%' . $kw . '%';
}
if ($course !== '') {
    $where[] = 'course = :course';
    $args[':course'] = $course;
}
if ($semester !== '') {
    $where[] = 'semester = :semester';
    $args[':semester'] = $semester;
}
if ($minScore !== '' && ctype_digit($minScore)) {
    $where[] = 'total_score >= :min_score';
    $args[':min_score'] = (int)$minScore;
}
$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare('SELECT COUNT(*) FROM grades' . $whereSql);
$stmt->execute($args);
$total = (int)$stmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare('SELECT * FROM grades' . $whereSql . ' ORDER BY semester DESC, student_no ASC LIMIT ' . $perPage . ' OFFSET ' . $offset);
$stmt->execute($args);
$rows = $stmt->fetchAll();

$courses = $pdo->query('SELECT DISTINCT course FROM grades ORDER BY course')->fetchAll(PDO::FETCH_COLUMN);
$semesters = $pdo->query('SELECT DISTINCT semester FROM grades ORDER BY semester DESC')->fetchAll(PDO::FETCH_COLUMN);
$studentOptions = $pdo->query('SELECT student_no, name, class_name FROM students ORDER BY student_no LIMIT 200')->fetchAll();

$query = ['kw' => $kw, 'course' => $course, 'semester' => $semester, 'min_score' => $minScore];
$avg = $pdo->query('SELECT ROUND(AVG(total_score), 1) FROM grades')->fetchColumn();
$fails = (int)$pdo->query('SELECT COUNT(*) FROM grades WHERE total_score < 60')->fetchColumn();

$title = '成绩管理';
layout_header($title);
flash_render();
?>
<div class="stat-grid">
  <div class="stat">
    <div class="stat-label">成绩记录</div>
    <div class="stat-value"><?= e($total) ?></div>
    <div class="stat-hint">当前筛选条件下的记录数</div>
  </div>
  <div class="stat">
    <div class="stat-label">全库平均总评</div>
    <div class="stat-value"><?= e($avg) ?></div>
    <div class="stat-hint">平时分 30% + 期末分 70%</div>
  </div>
  <div class="stat">
    <div class="stat-label">不及格记录</div>
    <div class="stat-value"><?= e($fails) ?></div>
    <div class="stat-hint">总评低于 60 分，需安排补考</div>
  </div>
  <div class="stat">
    <div class="stat-label">成绩录入</div>
    <div class="stat-value" style="font-size:17px">下方表单</div>
    <div class="stat-hint">录入后立即进入班级排名统计</div>
  </div>
</div>

<div class="card">
  <form class="filter-form" method="get" action="/grades.php">
    <div class="field">
      <label for="kw">学号 / 姓名</label>
      <input type="text" id="kw" name="kw" value="<?= e($kw) ?>" placeholder="输入学号或姓名">
    </div>
    <div class="field">
      <label for="course">课程</label>
      <select id="course" name="course">
        <option value="">全部课程</option>
        <?php foreach ($courses as $c): ?>
          <option value="<?= e($c) ?>" <?= $c === $course ? 'selected' : '' ?>><?= e($c) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="semester">学期</label>
      <select id="semester" name="semester">
        <option value="">全部学期</option>
        <?php foreach ($semesters as $s): ?>
          <option value="<?= e($s) ?>" <?= $s === $semester ? 'selected' : '' ?>><?= e($s) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="min_score">最低总评</label>
      <input type="number" id="min_score" name="min_score" value="<?= e($minScore) ?>" min="0" max="100" placeholder="如 60">
    </div>
    <div class="field"><button type="submit" class="btn">查询</button></div>
    <div class="field"><a class="btn btn-ghost" href="/grades.php">重置</a></div>
  </form>
</div>

<div class="card">
  <h2 class="card-title">成绩明细 <small>共 <?= e($total) ?> 条</small></h2>
  <?php if (!$rows): ?>
    <div class="empty">没有符合条件的成绩记录</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data">
        <thead>
          <tr><th>学号</th><th>姓名</th><th>课程</th><th>学分</th><th>平时分</th><th>期末分</th><th>总评</th><th>学期</th><th>任课教师</th></tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="mono"><?= e($r['student_no']) ?></td>
              <td><a href="/student_detail.php?student_no=<?= e(urlencode($r['student_no'])) ?>"><?= e($r['student_name']) ?></a></td>
              <td><?= e($r['course']) ?></td>
              <td class="mono"><?= e($r['credits']) ?></td>
              <td><?= e($r['usual_score']) ?></td>
              <td><?= e($r['final_score']) ?></td>
              <td><span class="badge <?= (int)$r['total_score'] >= 60 ? 'badge-green' : 'badge-red' ?>"><?= e($r['total_score']) ?></span></td>
              <td class="muted"><?= e($r['semester']) ?></td>
              <td><?= e($r['teacher']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php render_pager($page, $pages, $query); ?>
  <?php endif; ?>
</div>

<div class="card">
  <h2 class="card-title">成绩录入 <small>总评按平时分 30% + 期末分 70% 自动核算</small></h2>
  <form method="post" action="/grades.php">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <div class="form-grid">
      <div class="field">
        <label for="student_no">学号</label>
        <input type="text" id="student_no" name="student_no" list="student-list" placeholder="如 2023010101" required>
        <datalist id="student-list">
          <?php foreach ($studentOptions as $s): ?>
            <option value="<?= e($s['student_no']) ?>"><?= e($s['name'] . ' · ' . $s['class_name']) ?></option>
          <?php endforeach; ?>
        </datalist>
      </div>
      <div class="field">
        <label for="course">课程名称</label>
        <input type="text" id="course" name="course" placeholder="如 数据结构" required>
      </div>
      <div class="field">
        <label for="credits">学分</label>
        <input type="number" id="credits" name="credits" step="0.5" min="0.5" max="20" value="3" required>
      </div>
      <div class="field">
        <label for="usual_score">平时分</label>
        <input type="number" id="usual_score" name="usual_score" min="0" max="100" value="80" required>
      </div>
      <div class="field">
        <label for="final_score">期末分</label>
        <input type="number" id="final_score" name="final_score" min="0" max="100" value="80" required>
      </div>
      <div class="field">
        <label for="semester">学期</label>
        <select id="semester" name="semester">
          <option value="2025-2026-2">2025-2026-2</option>
          <option value="2025-2026-1">2025-2026-1</option>
        </select>
      </div>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn">保存成绩</button>
      <span style="align-self:center;color:var(--ink-soft);font-size:12.5px">提交前请核对学号与课程，录入后可在列表中查询。</span>
    </div>
  </form>
</div>
<?php layout_footer();
