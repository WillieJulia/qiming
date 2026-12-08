<?php
/**
 * 缴费单详情
 */
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/layout.php';
require_login();

$pdo = db();
$orderNo = get_param('order_no');

$stmt = $pdo->prepare('SELECT * FROM fee_orders WHERE order_no = ? LIMIT 1');
$stmt->execute([$orderNo]);
$order = $stmt->fetch();

$title = '缴费单详情';
layout_header($title);
flash_render();

if (!$order) {
    echo '<div class="card"><div class="empty">未找到缴费单号 ' . e($orderNo) . ' 的记录。</div>'
        . '<p style="text-align:center"><a href="/fees.php">返回缴费列表</a></p></div>';
    layout_footer();
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM students WHERE student_no = ? LIMIT 1');
$stmt->execute([$order['student_no']]);
$student = $stmt->fetch();

$stmt = $pdo->prepare('SELECT order_no, fee_type, amount, status, created_at FROM fee_orders WHERE student_no = ? ORDER BY created_at DESC');
$stmt->execute([$order['student_no']]);
$others = $stmt->fetchAll();
?>
<div class="split">
  <div class="card">
    <h2 class="card-title">缴费单信息 <small><?= e($order['order_no']) ?></small></h2>
    <table class="detail">
      <tr><th>缴费单号</th><td class="mono"><?= e($order['order_no']) ?></td></tr>
      <tr><th>学号</th><td class="mono"><?= e($order['student_no']) ?></td></tr>
      <tr><th>学生姓名</th><td><?= e($order['student_name']) ?></td></tr>
      <tr><th>费用类型</th><td><?= e($order['fee_type']) ?></td></tr>
      <tr><th>应缴金额</th><td class="mono">¥<?= e(number_format((float)$order['amount'], 2)) ?></td></tr>
      <tr><th>缴费状态</th>
        <td>
          <?php if ($order['status'] === '已缴'): ?>
            <span class="badge badge-green">已缴</span>
          <?php elseif ($order['status'] === '部分缴纳'): ?>
            <span class="badge badge-amber">部分缴纳</span>
          <?php else: ?>
            <span class="badge badge-red">未缴</span>
          <?php endif; ?>
        </td>
      </tr>
      <tr><th>开单时间</th><td><?= e($order['created_at']) ?></td></tr>
      <tr><th>缴费时间</th><td><?= e($order['paid_at'] ?? '尚未缴费') ?></td></tr>
      <tr><th>所属院系</th><td><?= e($student['department'] ?? '—') ?></td></tr>
      <tr><th>专业班级</th><td><?= e(($student['major'] ?? '—') . ' · ' . ($student['class_name'] ?? '—')) ?></td></tr>
    </table>
    <p style="margin:18px 0 0;display:flex;gap:10px;flex-wrap:wrap">
      <a class="btn btn-ghost btn-sm" href="/fees.php">返回列表</a>
      <a class="btn btn-ghost btn-sm" href="/student_detail.php?student_no=<?= e(urlencode($order['student_no'])) ?>">查看学籍</a>
    </p>
  </div>

  <div>
    <div class="card">
      <h2 class="card-title">该生其他缴费单</h2>
      <div class="table-wrap">
        <table class="data">
          <thead><tr><th>单号</th><th>类型</th><th>金额</th><th>状态</th></tr></thead>
          <tbody>
            <?php foreach ($others as $o): ?>
              <tr>
                <td><a class="mono" href="/fee_detail.php?order_no=<?= e(urlencode($o['order_no'])) ?>"><?= e($o['order_no']) ?></a></td>
                <td><?= e($o['fee_type']) ?></td>
                <td class="mono">¥<?= e(number_format((float)$o['amount'], 2)) ?></td>
                <td class="muted"><?= e($o['status']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <h2 class="card-title">缴费须知</h2>
      <ul style="margin:0;padding-left:18px;font-size:12.5px;color:var(--ink-soft);line-height:2">
        <li>缴费请通过学校统一支付平台完成，缴费单号是唯一对账凭据。</li>
        <li>部分缴纳的缴费单需在开学后 30 日内补齐差额。</li>
        <li>缴费完成 3 个工作日后可在本平台查询到账状态。</li>
        <li>如遇金额差异，请联系财务处收费科核对。</li>
      </ul>
    </div>
  </div>
</div>
<?php layout_footer();
