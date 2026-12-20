<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
$u = require_admin(['super_admin']);
$q = trim($_GET['q'] ?? ''); $w = '1=1'; $a = [];
if ($q !== '') { $w = '(l.action LIKE ? OR l.details LIKE ? OR u.username LIKE ?)'; $a = ["%$q%", "%$q%", "%$q%"]; }
$st = db()->prepare("SELECT l.*, u.username FROM activity_logs l LEFT JOIN users u ON u.id=l.user_id WHERE $w ORDER BY l.id DESC LIMIT 300"); $st->execute($a); $rows = $st->fetchAll();
portal_start('Activity Logs', 'admin', 'logs'); ?>
<div class="card"><form method="get" class="row no-print" style="align-items:end"><div><label>Search (action, details, user)</label><input type="text" name="q" value="<?= e($q) ?>"></div><div><button class="btn">Search</button> <button type="button" class="btn" onclick="window.print()">Print</button></div></form>
  <div class="table-wrap"><table><tr><th>Date / time</th><th>User</th><th>Action</th><th>Details</th><th>IP</th></tr>
  <?php foreach ($rows as $r) echo '<tr><td>' . e(date('M d, Y h:i:s A', strtotime($r['created_at']))) . '</td><td>' . e($r['username'] ?: 'guest') . '</td><td>' . e($r['action']) . '</td><td>' . e($r['details']) . '</td><td>' . e($r['ip_address']) . '</td></tr>';
  if (!$rows) echo '<tr><td colspan="5">No activity yet.</td></tr>'; ?></table></div><p class="filters-note">Showing the latest 300 entries.</p></div>
<?php portal_end();
