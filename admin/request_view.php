<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
$u = require_admin(); $pdo = db(); $id = (int)($_GET['id'] ?? 0);
$canDecide = can_edit_records($u);
$load = function () use ($pdo, $id) {
    $st = $pdo->prepare('SELECT r.*, d.name type_name, s.student_no, s.family_name, s.given_name, s.middle_name, s.year_level, s.email, c.name course
        FROM document_requests r JOIN document_types d ON d.id=r.document_type_id JOIN students s ON s.id=r.student_id JOIN courses c ON c.id=s.course_id WHERE r.id=?');
    $st->execute([$id]); return $st->fetch();
};
$r = $load();
if (!$r) { flash('error', 'Request not found.'); redirect('admin/requests.php'); }
$files = function () use ($pdo, $id) { $f = $pdo->prepare('SELECT * FROM uploaded_documents WHERE request_id=? ORDER BY id'); $f->execute([$id]); return $f->fetchAll(); };

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $a = post('action');
    if ($a === 'status') {
        $new = post('status'); $remarks = post('remarks');
        if (!in_array($new, REQUEST_STATUSES, true)) flash('error', 'Invalid status.');
        elseif (in_array($new, ['Approved','Rejected','Released'], true) && !$canDecide) flash('error', 'Only the Registrar or Super Admin can approve, reject, or release.');
        elseif (in_array($new, ['For Compliance','Rejected'], true) && $remarks === '') flash('error', 'Please enter remarks for this status.');
        elseif ($new === 'Released' && !$files()) flash('error', 'Upload the digital copy before marking the request as Released.');
        else {
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE document_requests SET status=?, remarks=?, processed_by=? WHERE id=?')->execute([$new, $remarks !== '' ? $remarks : null, $u['id'], $id]);
            // Digital copies become visible to the student only when the request is Released
            $pdo->prepare('UPDATE uploaded_documents SET released_at=' . ($new === 'Released' ? 'COALESCE(released_at, NOW())' : 'NULL') . ' WHERE request_id=?')->execute([$id]);
            $pdo->commit();
            log_activity($u['id'], 'request_status', $r['request_no'] . ' -> ' . $new); flash('success', 'Request updated to ' . $new . '.');
        }
    } elseif ($a === 'upload' && $canDecide) {
        try {
            $f = save_upload($_FILES['file'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'documents');
            if (!$f) flash('error', 'Choose a file to upload.');
            else {
                $rel = $r['status'] === 'Released' ? date('Y-m-d H:i:s') : null;
                $pdo->prepare('INSERT INTO uploaded_documents (student_id,request_id,category,original_name,stored_path,mime_type,file_size,uploaded_by,released_at) VALUES (?,?,?,?,?,?,?,?,?)')
                    ->execute([$r['student_id'], $id, $r['type_name'], $f['original'], $f['stored'], $f['mime'], $f['size'], $u['id'], $rel]);
                log_activity($u['id'], 'document_uploaded', $r['request_no']); flash('success', 'File uploaded. It becomes visible to the student once the request is marked Released.');
            }
        } catch (RuntimeException $ex) { flash('error', $ex->getMessage()); }
    } elseif ($a === 'delete_file' && $canDecide) {
        $d = $pdo->prepare('SELECT * FROM uploaded_documents WHERE id=? AND request_id=?'); $d->execute([(int)post('file_id'), $id]); $d = $d->fetch();
        if ($d) { $pdo->prepare('DELETE FROM uploaded_documents WHERE id=?')->execute([$d['id']]); @unlink(UPLOAD_DIR . $d['stored_path']); flash('success', 'File removed.'); }
    } else flash('error', 'You are not allowed to do that.');
    redirect('admin/request_view.php?id=' . $id);
}
$docs = $files();
portal_start('Request ' . $r['request_no'], 'admin', 'requests'); ?>
<p><a href="requests.php">&larr; Back to requests</a></p>
<div class="grid g2">
  <div class="card"><h3>Request <?= badge($r['status']) ?></h3><table>
    <tr><th>Request No.</th><td><?= e($r['request_no']) ?></td></tr><tr><th>Document</th><td><?= e($r['type_name']) ?></td></tr>
    <tr><th>Purpose</th><td><?= e($r['purpose']) ?></td></tr><tr><th>Requested</th><td><?= e(date('M d, Y h:i A', strtotime($r['requested_at']))) ?></td></tr>
    <tr><th>Remarks</th><td><?= e($r['remarks'] ?: '—') ?></td></tr></table></div>
  <div class="card"><h3>Student</h3><table>
    <tr><th>Name</th><td><?= e($r['family_name'] . ', ' . $r['given_name'] . ' ' . $r['middle_name']) ?></td></tr>
    <tr><th>Student No.</th><td><?= e($r['student_no']) ?></td></tr><tr><th>Course</th><td><?= e($r['course']) ?></td></tr>
    <tr><th>Year level</th><td><?= e($r['year_level']) ?></td></tr><tr><th>Email</th><td><?= e($r['email'] ?: '—') ?></td></tr></table>
    <p><a class="btn btn-sm" href="student_view.php?id=<?= (int)$r['student_id'] ?>">View student record</a></p></div>
</div>
<div class="card" style="margin-top:16px"><h3>Update Status</h3>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="status">
    <div class="row"><div><label>Status</label><select name="status"><?php foreach (REQUEST_STATUSES as $x) echo '<option' . ($x === $r['status'] ? ' selected' : '') . ">$x</option>"; ?></select></div>
    <div style="grid-column:span 2"><label>Remarks (required for For Compliance / Rejected; shown to the student)</label><textarea name="remarks" rows="2"><?= e($r['remarks']) ?></textarea></div></div>
    <button class="btn">Save Status</button>
    <?php if (!$canDecide) echo '<small style="color:var(--muted)"> Approve, Reject and Release require the Registrar or Super Admin role.</small>'; ?></form></div>
<div class="card" style="margin-top:16px"><h3>Digital Copy</h3>
  <?php foreach ($docs as $d): ?><p><a target="_blank" href="doc_file.php?id=<?= (int)$d['id'] ?>"><?= e($d['original_name']) ?></a> (<?= round($d['file_size'] / 1024) ?> KB) — <?= $d['released_at'] ? 'released ' . e(date('M d, Y', strtotime($d['released_at']))) : '<i>not yet visible to student</i>' ?>
    <?php if ($canDecide): ?><form method="post" style="display:inline" onsubmit="return confirm('Remove this file?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete_file"><input type="hidden" name="file_id" value="<?= (int)$d['id'] ?>"><button class="btn btn-sm btn-red">Remove</button></form><?php endif; ?></p>
  <?php endforeach; if (!$docs) echo '<p>No file uploaded yet.</p>'; ?>
  <?php if ($canDecide): ?><form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="upload">
    <div class="row"><div><label>Upload released copy (PDF, JPG, PNG; max 3 MB)</label><input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" required></div></div>
    <button class="btn btn-green btn-sm">Upload</button></form><?php endif; ?></div>
<?php portal_end();
