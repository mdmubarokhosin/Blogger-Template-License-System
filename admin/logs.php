<?php
/**
 * BTL - Admin: অ্যাক্টিভিটি লগ
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_admin_page();

$page = max(1, (int)($_GET['p'] ?? 1));
$per = 40;
$total = (int)qv('SELECT COUNT(*) FROM activity_logs');
$pages = max(1, (int)ceil($total / $per));
$offset = ($page - 1) * $per;
$rows = qall("SELECT l.*, a.username FROM activity_logs l LEFT JOIN admins a ON a.id = l.admin_id ORDER BY l.id DESC LIMIT $per OFFSET $offset");

admin_header('অ্যাক্টিভিটি লগ', 'logs');
?>
<div class="filter-bar">
  <input class="form-control" style="max-width:300px" placeholder="টেবিলে সার্চ…" data-table-filter="#logTable">
  <span class="ms-auto badge bg-primary-subtle text-primary-emphasis"><?php echo $total; ?> রেকর্ড</span>
</div>
<div class="card">
  <div class="card-body table-wrap">
    <table class="table table-hover align-middle" id="logTable">
      <thead><tr><th class="d-none d-sm-table-cell">#</th><th>অ্যাকশন</th><th>বিস্তারিত</th><th class="d-none d-md-table-cell">ইউজার</th><th class="d-none d-md-table-cell">IP</th><th>সময়</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $l): ?>
        <tr>
          <td class="mono d-none d-sm-table-cell"><?php echo $l['id']; ?></td>
          <td><span class="badge bg-light text-dark"><?php echo e($l['action']); ?></span></td>
          <td class="fs-13"><?php echo e(mb_substr($l['details'], 0, 90)); ?></td>
          <td class="fs-13 d-none d-md-table-cell"><?php echo e($l['username'] ?: 'সিস্টেম'); ?></td>
          <td class="mono fs-13 d-none d-md-table-cell"><?php echo e($l['ip_address']); ?></td>
          <td class="fs-13 text-nowrap"><?php echo time_ago($l['created_at']); ?></td>
        </tr>
      <?php endforeach; if (!$rows): ?>
        <tr><td colspan="6" class="text-center text-muted2 py-5">লগ খালি</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php if ($pages > 1): ?>
<nav class="mt-3"><ul class="pagination pagination-sm">
  <?php for ($i = 1; $i <= $pages; $i++): if (abs($i - $page) > 4 && $i != 1 && $i != $pages) continue; ?>
    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>"><a class="page-link" href="?p=<?php echo $i; ?>"><?php echo $i; ?></a></li>
  <?php endfor; ?>
</ul></nav>
<?php endif; ?>
<?php admin_footer(); ?>
