<?php
/**
 * 页面通用布局：页头导航与页脚
 */

/**
 * 当前页面文件名（用于导航高亮）
 */
function qmedu_current_page(): string
{
    return basename($_SERVER['SCRIPT_NAME'] ?? '');
}

/**
 * 输出页头
 */
function layout_header(string $title): void
{
    $user = current_user();
    $current = qmedu_current_page();
    $menus = [
        ['dashboard.php', '工作台'],
        ['students.php', '学籍管理'],
        ['grades.php', '成绩管理'],
        ['classes.php', '班级与课表'],
        ['fees.php', '缴费管理'],
        ['attendance.php', '考勤记录'],
        ['settings.php', '系统设置'],
    ];
    ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · 启明学籍管理平台</title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="/dashboard.php">
      <span class="brand-mark">启明</span>
      <span class="brand-text">
        <strong>启明学籍管理平台</strong>
        <small>安徽启明教育科技有限公司</small>
      </span>
    </a>
    <nav class="nav">
      <?php foreach ($menus as $m): ?>
        <a href="/<?= e($m[0]) ?>" class="<?= $current === $m[0] ? 'active' : '' ?>"><?= e($m[1]) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="topbar-user">
      <span class="user-name"><?= e($user['display_name']) ?></span>
      <span class="user-role"><?= e($user['role']) ?></span>
      <form method="post" action="/logout.php" class="logout-form">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <button type="submit" class="btn btn-ghost btn-sm">退出</button>
      </form>
    </div>
  </div>
</header>
<main class="page">
  <div class="page-head">
    <h1><?= e($title) ?></h1>
    <p class="page-sub">数据同步至 2026-09-22 · 覆盖 2025-2026 学年全量业务</p>
  </div>
    <?php
}

/**
 * 输出页脚
 */
function layout_footer(): void
{
    ?>
</main>
<footer class="footer">
  <div class="footer-inner">
    <span>安徽启明教育科技有限公司 · 启明学籍管理平台</span>
    <span>教务处值班电话 0551-6532 8800</span>
  </div>
</footer>
</body>
</html>
    <?php
}

/**
 * 闪存提示由 bootstrap.php 提供 flash_set / flash_take
 * 此处仅负责渲染
 */
function flash_render(): void
{
    $flash = flash_take();
    if ($flash === null) {
        return;
    }
    $class = $flash['type'] === 'error' ? 'alert alert-error' : 'alert alert-ok';
    echo '<div class="' . $class . '">' . e($flash['message']) . '</div>';
}

/**
 * 分页条
 */
function render_pager(int $page, int $pages, array $query): void
{
    if ($pages <= 1) {
        return;
    }
    $base = $query;
    echo '<div class="pager">';
    $prev = max(1, $page - 1);
    $next = min($pages, $page + 1);
    $base['page'] = $prev;
    echo '<a class="pager-link" href="?' . e(http_build_query($base)) . '">上一页</a>';
    for ($i = 1; $i <= $pages; $i++) {
        if ($pages > 9 && abs($i - $page) > 2 && $i !== 1 && $i !== $pages) {
            if (abs($i - $page) === 3) {
                echo '<span class="pager-gap">…</span>';
            }
            continue;
        }
        $base['page'] = $i;
        $class = $i === $page ? 'pager-link active' : 'pager-link';
        echo '<a class="' . $class . '" href="?' . e(http_build_query($base)) . '">' . $i . '</a>';
    }
    $base['page'] = $next;
    echo '<a class="pager-link" href="?' . e(http_build_query($base)) . '">下一页</a>';
    echo '</div>';
}
