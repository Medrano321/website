<?php
// Loads the logged-in student's own record. Students can only ever see their own data.
function current_student(array $u): array {
    $st = db()->prepare('SELECT s.*, c.name course, c.major FROM students s JOIN courses c ON c.id=s.course_id WHERE s.user_id=?');
    $st->execute([$u['id']]); $s = $st->fetch();
    if (!$s) { flash('error', 'No student record is linked to this account.'); redirect('authentication/logout.php'); }
    return $s;
}
