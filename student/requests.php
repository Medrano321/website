<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/student_ctx.php';
$u = require_student(); $s = current_student($u); $pdo = db();
$types = $pdo->query('SELECT * FROM document_types WHERE is_active=1 ORDER BY name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $tid = (int)post('document_type_id'); $purpose = post('purpose');
    $t = $pdo->prepare('SELECT id,name FROM document_types WHERE id=? AND is_active=1'); $t->execute([$tid]); $type = $t->fetch();
    if (!$type) flash('error', 'Select a document type.');
    elseif (mb_strlen($purpose) < 3 || mb_strlen($purpose) > 255) flash('error', 'Please state the purpose of your request (3–255 characters).');
    else {
        $d = $pdo->prepare('SELECT 1 FROM document_requests WHERE student_id=? AND document_type_id=? AND status IN ("Pending","Processing","For Compliance","Approved")');
        $d->execute([$s['id'], $tid]);
        if ($d->fetch()) flash('warning', 'You already have an open request for ' . $type['name'] . '. Wait for it to be released or contact the Registrar\'s Office.');
        else {
            $no = 'DR-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $pdo->prepare('INSERT INTO document_requests (request_no,student_id,document_type_id,purpose) VALUES (?,?,?,?)')->execute([$no, $s['id'], $tid, $purpose]);
            log_activity($u['id'], 'document_requested', $no);
            flash('success', "Request submitted. Your request number is $no.");
        }
    }
    redirect('student/requests.php');
}
$st = $pdo->prepare('SELECT r.*, d.name type_name,
   (SELECT id FROM uploaded_documents WHERE request_id=r.id AND released_at IS NOT NULL ORDER BY id DESC LIMIT 1) doc_id
   FROM document_requests r JOIN document_types d ON d.id=r.document_type_id WHERE r.student_id=? ORDER BY r.id DESC');
$st->execute([$s['id']]); $rows = $st->fetchAll();
portal_start('Document Requests', 'student', 'requests'); ?>
<div class="card" style="margin-bottom:16px"><h3>New Request</h3>
  <form method="post"><?= csrf_field() ?>
    <div class="row">
      <div><label>Document type</label><select name="document_type_id" required><option value="">Select</option>
        <?php foreach ($types as $t) echo '<option value="' . $t['id'] . '">' . e($t['name']) . '</option>'; ?></select></div>
      <div style="grid-column:span 2"><label>Purpose of request</label><input type="text" name="purpose" required maxlength="255" placeholder="e.g. Scholarship application"></div>
    </div>
    <button class="btn">Submit Request</button>
  </form></div>
<div class="card"><h3>Request History</h3><div class="table-wrap"><table>
  <tr><th>Request No.</th><th>Document</th><th>Purpose</th><th>Requested</th><th>Status</th><th>Remarks</th><th></th></tr>
  <?php foreach ($rows as $r): ?><tr><td><?= e($r['request_no']) ?></td><td><?= e($r['type_name']) ?></td><td><?= e($r['purpose']) ?></td>
    <td><?= e(date('M d, Y', strtotime($r['requested_at']))) ?></td><td><?= badge($r['status']) ?></td><td><?= e($r['remarks'] ?: '—') ?></td>
    <td><?php if ($r['status'] === 'Released' && $r['doc_id']) echo '<a class="btn btn-sm btn-green" href="download.php?id=' . (int)$r['doc_id'] . '">Download</a>'; ?></td></tr>
  <?php endforeach; if (!$rows) echo '<tr><td colspan="7">No requests yet.</td></tr>'; ?></table></div></div>
<?php portal_end();
