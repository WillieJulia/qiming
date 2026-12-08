<?php
/**
 * 缴费管理：列表 + 筛选 + 详情入口
 */
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/layout.php';
require_login();

$pdo = db();

$kw = get_param('kw');
$feeType = get_param('fee_type');
$status = get_param('status');
$page = max(1, (int)get_param('page', '1'));
$perPage = 12;

$where = [];
$args = [];
if ($kw !== '') {
    $where[] = '(order_no LIKE :kw OR student_no LIKE :kw2 OR student_name LIKE :kw3)';
    $args[':kw'] = '%' . $kw . '%';
    $args[':kw2'] = '%' . $kw . '%';
    $args[':kw3'] = '%' . $kw . '%';
}
if ($feeType !== '') {
    $where[] = 'fee_type = :fee_type';
    $args[':fee_type'] = $feeType;
}
if ($status !== '') {
    $where[] = 'status = :status';
    $args[':status'] = $status;
}
$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare('SELECT COUNT(*) FROM fee_orders' . $whereSql);
$stmt->execute($args);
$total = (int)$stmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare('SELECT * FROM fee_orders' . $whereSql . ' ORDER BY created_at DESC LIMIT ' . $perPage . ' OFFSET ' . $offset);
$stmt->execute($args);
$rows = $stmt->fetchAll();

$feeTypes = $pdo->query('SELECT DISTINCT fee_type FROM fee_orders ORDER BY fee_type')->fetchAll(PDO::FETCH_COLUMN);

$sumAll = (float)$pdo->query('SELECT COALESCE(SUM(amount), 0) FROM fee_orders')->fetchColumn();
$sumPaid = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fee_orders WHERE status = '已缴'")->fetchColumn();
$countUnpaid = (int)$pdo->query("SELECT COUNT(*) FROM fee_orders WHERE status <> '已缴'")->fetchColumn();

$query = ['kw' => $kw, 'fee_type' => $feeType, 'status' => $status];

$title = '缴费管理';
layout_header($title);
flash_render();
?>
<div class="stat-grid">
  <div class="stat">
    <div class="stat-label">缴费单总额</div>
    <div class="stat-value">¥<?= e(number_format($sumAll, 2)) ?></div>
    <div class="stat-hint">全部缴费单金额合计</div>
  </div>
  <div class="stat">
    <div class="stat-label">已收缴金额</div>
    <div class="stat-value">¥<?= e(number_format($sumPaid, 2)) ?></div>
    <div class="stat-hint">收缴率 <?= e($sumAll > 0 ? round($sumPaid / $sumAll * 100, 1) : 0) ?>%</div>
  </div>
  <div class="stat">
    <div class="stat-label">待结清缴费单</div>
    <div class="stat-value"><?= e($countUnpaid) ?></div>
    <div class="stat-hint">含部分缴纳与未缴</div>
  </div>
  <div class="stat">
    <div class="stat-label">当前筛选结果</div>
    <div class="stat-value"><?= e($total) ?></div>
    <div class="stat-hint">共 <?= e($pages) ?> 页</div>
  </div>
</div>

<div class="card">
  <form class="filter-form" method="get" action="/fees.php">
    <div class="field">
      <label for="kw">缴费单号 / 学号 / 姓名</label>
      <input type="text" id="kw" name="kw" value="<?= e($kw) ?>" placeholder="输入缴费单号、学号或姓名">
    </div>
    <div class="field">
      <label for="fee_type">费用类型</label>
      <select id="fee_type" name="fee_type">
        <option value="">全部类型</option>
        <?php foreach ($feeTypes as $t): ?>
          <option value="<?= e($t) ?>" <?= $t === $feeType ? 'selected' : '' ?>><?= e($t) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="status">缴费状态</label>
      <select id="status" name="status">
        <option value="">全部状态</option>
        <?php foreach (['已缴', '部分缴纳', '未缴'] as $s): ?>
          <option value="<?= e($s) ?>" <?= $s === $status ? 'selected' : '' ?>><?= e($s) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field"><button type="submit" class="btn">查询</button></div>
    <div class="field"><a class="btn btn-ghost" href="/fees.php">重置</a></div>
  </form>
</div>

<div class="card">
  <h2 class="card-title">缴费单列表 <small>共 <?= e($total) ?> 张</small></h2>
  <?php if (!$rows): ?>
    <div class="empty">没有符合条件的缴费单</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data">
        <thead>
          <tr><th>缴费单号</th><th>学号</th><th>姓名</th><th>费用类型</th><th>金额</th><th>状态</th><th>缴费时间</th><th>操作</th></tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="mono"><?= e($r['order_no']) ?></td>
              <td class="mono"><?= e($r['student_no']) ?></td>
              <td><?= e($r['student_name']) ?></td>
              <td><?= e($r['fee_type']) ?></td>
              <td class="mono">¥<?= e(number_format((float)$r['amount'], 2)) ?></td>
              <td>
                <?php if ($r['status'] === '已缴'): ?>
                  <span class="badge badge-green">已缴</span>
                <?php elseif ($r['status'] === '部分缴纳'): ?>
                  <span class="badge badge-amber">部分缴纳</span>
                <?php else: ?>
                  <span class="badge badge-red">未缴</span>
                <?php endif; ?>
              </td>
              <td class="muted"><?= e($r['paid_at'] ?? '—') ?></td>
              <td><a href="/fee_detail.php?order_no=<?= e(urlencode($r['order_no'])) ?>">查看详情</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php render_pager($page, $pages, $query); ?>
  <?php endif; ?>
</div>
<?php layout_footer();
