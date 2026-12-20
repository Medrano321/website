<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
$u = require_admin(['super_admin']); $pdo = db();
$ROLES = ['super_admin' => 'Super Admin', 'registrar' => 'Registrar', 'staff' => 'Staff'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $a = post('action'); $uid = (int)post('user_id');
    $t = $pdo->prepare('SELECT * FROM users WHERE id=?'); $t->execute([$uid]); $target = $t->fetch();
    try {
        if ($a === 'create') {
            $un = post('username'); $fn = post('full_name'); $em = post('email'); $role = post('role');
            if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $un) || $fn === '' || !isset($ROLES[$role])) flash('error', 'Enter a username (3–50 letters/numbers), full name and role.');
            elseif ($em !== '' && !filter_var($em, FILTER_VALIDATE_EMAIL)) flash('error', 'Enter a valid email.');
            else {
                $pw = random_password();
                $pdo->prepare('INSERT INTO users (username,password_hash,full_name,email,role) VALUES (?,?,?,?,?)')->execute([$un, password_hash($pw, PASSWORD_DEFAULT), $fn, $em !== '' ? $em : null, $role]);
                log_activity($u['id'], 'user_created', "$un ($role)");
                flash('success', "Account created. Username: $un — Temporary password: $pw (shown only once; ask the user to change it after logging in).");
            }
        } elseif ($a === 'student_account') {
            $s = $pdo->prepare('SELECT * FROM students WHERE id=? AND user_id IS NULL'); $s->execute([(int)post('student_id')]); $s = $s->fetch();
            if (!$s) flash('error', 'Student not found or already has an account.');
            else {
                $pw = random_password(); $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO users (username,password_hash,full_name,email,role) VALUES (?,?,?,?,"student")')->execute([$s['student_no'], password_hash($pw, PASSWORD_DEFAULT), $s['given_name'] . ' ' . $s['family_name'], $s['email']]);
                $pdo->prepare('UPDATE students SET user_id=? WHERE id=?')->execute([(int)$pdo->lastInsertId(), $s['id']]); $pdo->commit();
                log_activity($u['id'], 'student_account_created', $s['student_no']);
                flash('success', "Student account created. Username: {$s['student_no']} — Temporary password: $pw (shown only once).");
            }
        } elseif (!$target) { flash('error', 'User not found.');
        } elseif ($a === 'toggle') {
            if ($uid === $u['id']) flash('error', 'You cannot deactivate your own account.');
            else { $pdo->prepare('UPDATE users SET is_active=1-is_active WHERE id=?')->execute([$uid]); log_activity($u['id'], 'user_toggled', $target['username']); flash('success', 'Account ' . ($target['is_active'] ? 'deactivated' : 'activated') . '.'); }
        } elseif ($a === 'reset') {
            $pw = random_password(); $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($pw, PASSWORD_DEFAULT), $uid]);
            log_activity($u['id'], 'password_reset', $target['username']);
            flash('success', "Password reset for {$target['username']}. Temporary password: $pw (shown only once).");
        } elseif ($a === 'role') {
            $role = post('role');
            if ($uid === $u['id']) flash('error', 'You cannot change your own role.');
            elseif ($target['role'] === 'student' || !isset($ROLES[$role])) flash('error', 'Invalid role change.');
            else { $pdo->prepare('UPDATE users SET role=? WHERE id=?')->execute([$role, $uid]); log_activity($u['id'], 'role_changed', $target['username'] . " -> $role"); flash('success', 'Role updated.'); }
        }
    } catch (PDOException $e) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('error', 'That username is already taken.'); }
    redirect('admin/users.php' . (isset($_GET['tab']) ? '?tab=' . urlencode($_GET['tab']) : ''));
}
$tab = ($_GET['tab'] ?? 'staff') === 'students' ? 'students' : 'staff'; $q = trim($_GET['q'] ?? '');
$w = $tab === 'staff' ? "role<>'student'" : "role='student'"; $args = [];
if ($q !== '') { $w .= ' AND (username LIKE ? OR full_name LIKE ?)'; $args = ["%$q%", "%$q%"]; }
$st = $pdo->prepare("SELECT * FROM users WHERE $w ORDER BY role, full_name LIMIT 500"); $st->execute($args); $users = $st->fetchAll();
$noAcct = $pdo->query('SELECT id, student_no, family_name, given_name FROM students WHERE user_id IS NULL ORDER BY family_name')->fetchAll();
portal_start('User Management', 'admin', 'users'); ?>
<p class="no-print"><a class="btn btn-sm<?= $tab === 'staff' ? '' : '" style="background:#7a8896' ?>" href="users.php?tab=staff">Personnel accounts</a>
   <a class="btn btn-sm<?= $tab === 'students' ? '' : '" style="background:#7a8896' ?>" href="users.php?tab=students">Student accounts</a></p>
<?php if ($tab === 'staff'): ?>
<div class="card" style="margin-bottom:16px"><h3>Create Personnel Account</h3>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="create"><div class="row">
    <div><label>Username</label><input type="text" name="username" required maxlength="50"></div><div><label>Full name</label><input type="text" name="full_name" required maxlength="120"></div>
    <div><label>Email</label><input type="email" name="email"></div>
    <div><label>Role</label><select name="role"><?php foreach ($ROLES as $k => $v) echo '<option value="' . $k . '"' . ($k === 'staff' ? ' selected' : '') . '>' . $v . '</option>'; ?></select></div></div>
    <button class="btn btn-green">Create Account</button></form></div>
<div class="card" style="margin-bottom:16px"><h3>Role Permissions</h3><div class="table-wrap"><table>
  <tr><th>Area</th><th>Super Admin</th><th>Registrar</th><th>Staff</th></tr>
  <tr><td>View applications, students, enrollment, requests, documents</td><td>✔</td><td>✔</td><td>✔</td></tr>
  <tr><td>Set application / request to Under Review, Processing, For Compliance</td><td>✔</td><td>✔</td><td>✔</td></tr>
  <tr><td>Verify clearance requirements</td><td>✔</td><td>✔</td><td>✔</td></tr>
  <tr><td>Approve / reject / release, register & edit students, enrollment, upload documents, manage clearance setup</td><td>✔</td><td>✔</td><td>—</td></tr>
  <tr><td>User management (this page)</td><td>✔</td><td>—</td><td>—</td></tr></table></div></div>
<?php else: ?>
<div class="card" style="margin-bottom:16px"><h3>Students without a portal account</h3>
  <?php if (!$noAcct) echo '<p>All students have accounts.</p>'; foreach ($noAcct as $s): ?>
  <form method="post" style="display:inline-block;margin:3px"><?= csrf_field() ?><input type="hidden" name="action" value="student_account"><input type="hidden" name="student_id" value="<?= (int)$s['id'] ?>">
    <button class="btn btn-sm"><?= e($s['student_no'] . ' ' . $s['family_name']) ?> — create account</button></form><?php endforeach; ?></div>
<?php endif; ?>
<div class="card"><form method="get" class="row no-print" style="align-items:end"><input type="hidden" name="tab" value="<?= e($tab) ?>"><div><label>Search</label><input type="text" name="q" value="<?= e($q) ?>"></div><div><button class="btn">Search</button></div></form>
  <div class="table-wrap"><table><tr><th>Username</th><th>Name</th><th>Role</th><th>Status</th><th>Last login</th><th>Actions</th></tr>
  <?php foreach ($users as $x): $me = (int)$x['id'] === $u['id']; ?><tr><td><?= e($x['username']) ?></td><td><?= e($x['full_name']) ?></td>
    <td><?php if ($x['role'] !== 'student' && !$me): ?><form method="post" style="display:flex;gap:4px"><?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="user_id" value="<?= (int)$x['id'] ?>">
      <select name="role" style="width:130px"><?php foreach ($ROLES as $k => $v) echo '<option value="' . $k . '"' . ($k === $x['role'] ? ' selected' : '') . '>' . $v . '</option>'; ?></select><button class="btn btn-sm">Set</button></form>
      <?php else: echo e($ROLES[$x['role']] ?? 'Student') . ($me ? ' (you)' : ''); endif; ?></td>
    <td><?= badge($x['is_active'] ? 'Active' : 'Inactive') ?></td><td><?= $x['last_login'] ? e(date('M d, Y h:i A', strtotime($x['last_login']))) : '—' ?></td>
    <td><form method="post" style="display:flex;gap:4px;flex-wrap:wrap"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$x['id'] ?>">
      <?php if (!$me) echo '<button class="btn btn-sm" name="action" value="toggle">' . ($x['is_active'] ? 'Deactivate' : 'Activate') . '</button>'; ?>
      <button class="btn btn-sm btn-red" name="action" value="reset" onclick="return confirm('Reset this password? The old password stops working.')">Reset password</button></form></td></tr>
  <?php endforeach; if (!$users) echo '<tr><td colspan="6">No accounts found.</td></tr>'; ?></table></div></div>
<?php portal_end();
