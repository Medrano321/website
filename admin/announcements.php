<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
$u = require_admin(); $pdo = db(); $canEdit = can_edit_records($u);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!$canEdit) { flash('error', 'Only the Registrar or Super Admin can manage announcements.'); redirect('admin/announcements.php'); }
    $a = post('action');
    if ($a === 'add') {
        if (post('title') === '' || post('body') === '' || mb_strlen(post('title')) > 150) flash('error', 'Enter a title and a message.');
        else { $pdo->prepare('INSERT INTO announcements (title, body, posted_by) VALUES (?,?,?)')->execute([post('title'), post('body'), $u['id']]); log_activity($u['id'], 'announcement_posted', post('title')); flash('success', 'Announcement posted. Students see it on their dashboard.'); }
    } elseif ($a === 'toggle') { $pdo->prepare('UPDATE announcements SET is_active=1-is_active WHERE id=?')->execute([(int)post('id')]); flash('success', 'Updated.'); }
    elseif ($a === 'delete') { $pdo->prepare('DELETE FROM announcements WHERE id=?')->execute([(int)post('id')]); flash('success', 'Announcement deleted.'); }
    redirect('admin/announcements.php');
}
$rows = $pdo->query('SELECT a.*, u.full_name FROM announcements a LEFT JOIN users u ON u.id=a.posted_by ORDER BY a.id DESC LIMIT 100')->fetchAll();
portal_start('Announcements', 'admin', 'announcements'); ?>
<?php if ($canEdit): ?><div class="card" style="margin-bottom:16px"><h3>Post Announcement</h3>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add">
    <label>Title</label><input type="text" name="title" maxlength="150" required>
    <label style="margin-top:10px">Message</label><textarea name="body" rows="3" required></textarea>
    <p><button class="btn btn-green">Post</button></p></form></div><?php endif; ?>
<div class="card"><h3>All Announcements</h3><div class="table-wrap"><table><tr><th>Date</th><th>Title</th><th>Message</th><th>Posted by</th><th>Status</th><th></th></tr>
  <?php foreach ($rows as $r): ?><tr><td><?= e(date('M d, Y', strtotime($r['created_at']))) ?></td><td><?= e($r['title']) ?></td><td><?= e($r['body']) ?></td><td><?= e($r['full_name'] ?: '—') ?></td>
    <td><?= badge($r['is_active'] ? 'Active' : 'Inactive') ?></td>
    <td><?php if ($canEdit): ?><form method="post" style="display:flex;gap:4px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
      <button class="btn btn-sm" name="action" value="toggle"><?= $r['is_active'] ? 'Hide' : 'Show' ?></button>
      <button class="btn btn-sm btn-red" name="action" value="delete" onclick="return confirm('Delete this announcement?')">Delete</button></form><?php endif; ?></td></tr>
  <?php endforeach; if (!$rows) echo '<tr><td colspan="6">No announcements.</td></tr>'; ?></table></div></div>
<?php portal_end();
