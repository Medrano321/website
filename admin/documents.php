<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
$u = require_admin(); $pdo = db(); $canEdit = can_edit_records($u);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!$canEdit) { flash('error', 'Only the Registrar or Super Admin can manage documents.'); redirect('admin/documents.php'); }
    $a = post('action');
    try {
        if ($a === 'upload') {
            $sid = (int)post('student_id'); $cat = post('category');
            $chk = $pdo->prepare('SELECT 1 FROM students WHERE id=?'); $chk->execute([$sid]);
            if (!$chk->fetch() || $cat === '' || mb_strlen($cat) > 60) flash('error', 'Select a student and a category.');
            else {
                $f = save_upload($_FILES['file'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'documents');
                if (!$f) flash('error', 'Choose a file.');
                else {
                    $pdo->prepare('INSERT INTO uploaded_documents (student_id,category,original_name,stored_path,mime_type,file_size,uploaded_by,released_at) VALUES (?,?,?,?,?,?,?,?)')
                        ->execute([$sid, $cat, $f['original'], $f['stored'], $f['mime'], $f['size'], $u['id'], !empty($_POST['visible']) ? date('Y-m-d H:i:s') : null]);
                    log_activity($u['id'], 'document_uploaded', "student $sid / $cat"); flash('success', 'Document uploaded.');
                }
            }
        } elseif ($a === 'replace') {
            $d = $pdo->prepare('SELECT * FROM uploaded_documents WHERE id=?'); $d->execute([(int)post('doc_id')]); $d = $d->fetch();
            $f = $d ? save_upload($_FILES['file'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'documents') : null;
            if (!$d || !$f) flash('error', 'Choose a replacement file.');
            else {
                $pdo->prepare('UPDATE uploaded_documents SET original_name=?, stored_path=?, mime_type=?, file_size=?, uploaded_by=? WHERE id=?')->execute([$f['original'], $f['stored'], $f['mime'], $f['size'], $u['id'], $d['id']]);
                @unlink(UPLOAD_DIR . $d['stored_path']); log_activity($u['id'], 'document_replaced', (string)$d['id']); flash('success', 'Document replaced.');
            }
        } elseif ($a === 'toggle_visible') {
            $pdo->prepare('UPDATE uploaded_documents SET released_at=IF(released_at IS NULL, NOW(), NULL) WHERE id=? AND request_id IS NULL')->execute([(int)post('doc_id')]); flash('success', 'Visibility updated.');
        } elseif ($a === 'delete') {
            $d = $pdo->prepare('SELECT * FROM uploaded_documents WHERE id=?'); $d->execute([(int)post('doc_id')]); $d = $d->fetch();
            if ($d) { $pdo->prepare('DELETE FROM uploaded_documents WHERE id=?')->execute([$d['id']]); @unlink(UPLOAD_DIR . $d['stored_path']); log_activity($u['id'], 'document_deleted', (string)$d['id']); flash('success', 'Document deleted.'); }
        } elseif ($a === 'add_type') {
            $n = post('name');
            if ($n === '' || mb_strlen($n) > 100) flash('error', 'Enter a document type name.');
            else { $pdo->prepare('INSERT INTO document_types (name, description) VALUES (?,?)')->execute([$n, post('description') ?: null]); flash('success', 'Document type added.'); }
        } elseif ($a === 'toggle_type') {
            $pdo->prepare('UPDATE document_types SET is_active=1-is_active WHERE id=?')->execute([(int)post('type_id')]); flash('success', 'Document type updated.');
        }
    } catch (RuntimeException $ex) { flash('error', $ex->getMessage()); }
    catch (PDOException $ex) { flash('error', 'That document type already exists.'); }
    redirect('admin/documents.php');
}
$q = trim($_GET['q'] ?? ''); $w = '1=1'; $args = [];
if ($q !== '') { $w = '(s.student_no LIKE ? OR s.family_name LIKE ? OR s.given_name LIKE ? OR d.category LIKE ?)'; $args = array_fill(0, 4, "%$q%"); }
$st = $pdo->prepare("SELECT d.*, s.student_no, s.family_name, s.given_name, r.request_no FROM uploaded_documents d JOIN students s ON s.id=d.student_id LEFT JOIN document_requests r ON r.id=d.request_id WHERE $w ORDER BY d.id DESC LIMIT 300");
$st->execute($args); $docs = $st->fetchAll();
$students = $canEdit ? $pdo->query('SELECT id,student_no,family_name,given_name FROM students ORDER BY family_name,given_name')->fetchAll() : [];
$types = $pdo->query('SELECT * FROM document_types ORDER BY name')->fetchAll();
portal_start('Document Management', 'admin', 'documents'); ?>
<?php if ($canEdit): ?>
<div class="card" style="margin-bottom:16px"><h3>Upload Document</h3>
  <form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="upload">
    <div class="row">
      <div><label>Student</label><select name="student_id" required><option value="">Select</option><?php foreach ($students as $s) echo '<option value="' . $s['id'] . '">' . e($s['student_no'] . ' — ' . $s['family_name'] . ', ' . $s['given_name']) . '</option>'; ?></select></div>
      <div><label>Category</label><input type="text" name="category" list="cats" required maxlength="60" value="General"><datalist id="cats"><option>General</option><?php foreach ($types as $t) echo '<option>' . e($t['name']) . '</option>'; ?></datalist></div>
      <div><label>File (PDF, JPG, PNG; max 3 MB)</label><input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png"></div>
    </div>
    <label style="display:flex;gap:8px;align-items:center;color:var(--text)"><input type="checkbox" name="visible" value="1"> Make visible to the student now</label>
    <p><button class="btn btn-green">Upload</button></p></form></div>
<?php endif; ?>
<div class="card"><h3>All Documents</h3>
  <form method="get" class="row no-print" style="align-items:end"><div><label>Search (student, category)</label><input type="text" name="q" value="<?= e($q) ?>"></div><div><button class="btn">Search</button></div></form>
  <div class="table-wrap"><table><tr><th>Student</th><th>Category</th><th>File</th><th>Request</th><th>Visible to student</th><th></th></tr>
  <?php foreach ($docs as $d): ?><tr><td><?= e($d['student_no'] . ' — ' . $d['family_name'] . ', ' . $d['given_name']) ?></td><td><?= e($d['category']) ?></td>
    <td><a target="_blank" href="doc_file.php?id=<?= (int)$d['id'] ?>"><?= e($d['original_name']) ?></a></td><td><?= e($d['request_no'] ?: '—') ?></td>
    <td><?= $d['released_at'] ? badge('Released') : badge('Pending') ?></td>
    <td><?php if ($canEdit): ?>
      <form method="post" enctype="multipart/form-data" style="display:flex;gap:4px;flex-wrap:wrap"><?= csrf_field() ?><input type="hidden" name="doc_id" value="<?= (int)$d['id'] ?>">
        <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" style="width:150px"><button class="btn btn-sm" name="action" value="replace">Replace</button>
        <?php if (!$d['request_id']) echo '<button class="btn btn-sm" name="action" value="toggle_visible">' . ($d['released_at'] ? 'Hide' : 'Show') . '</button>'; ?>
        <button class="btn btn-sm btn-red" name="action" value="delete" onclick="return confirm('Delete this document?')">Delete</button></form><?php endif; ?></td></tr>
  <?php endforeach; if (!$docs) echo '<tr><td colspan="6">No documents.</td></tr>'; ?></table></div></div>
<div class="card" style="margin-top:16px"><h3>Document Types / Categories</h3>
  <p style="color:var(--muted)">These are the documents students can request. Deactivate instead of deleting so past requests stay intact.</p>
  <div class="table-wrap"><table><tr><th>Name</th><th>Description</th><th>Status</th><th></th></tr>
  <?php foreach ($types as $t): ?><tr><td><?= e($t['name']) ?></td><td><?= e($t['description'] ?: '—') ?></td><td><?= badge($t['is_active'] ? 'Active' : 'Inactive') ?></td>
    <td><?php if ($canEdit): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_type"><input type="hidden" name="type_id" value="<?= (int)$t['id'] ?>"><button class="btn btn-sm"><?= $t['is_active'] ? 'Deactivate' : 'Activate' ?></button></form><?php endif; ?></td></tr>
  <?php endforeach; ?></table></div>
  <?php if ($canEdit): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add_type"><div class="row">
    <div><label>New document type</label><input type="text" name="name" maxlength="100" required></div><div><label>Description</label><input type="text" name="description" maxlength="255"></div></div>
    <button class="btn btn-sm btn-green">+ Add Type</button></form><?php endif; ?></div>
<?php portal_end();
