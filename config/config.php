<?php
// RegiCore configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'regicore_db');
define('DB_USER', 'root');
define('DB_PASS', '');            // XAMPP default: empty password

define('APP_NAME', 'RegiCore');
define('APP_FULL_NAME', 'RegiCore: Student Records, Enrollment, Document Request, and Academic Clearance Management System');
define('COLLEGE_NAME', 'Talisay City College');
define('COLLEGE_ADDRESS', 'Poblacion, City of Talisay, Cebu');
define('BASE_URL', '/regicore');   // change if you rename the folder
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');
define('MAX_UPLOAD_BYTES', 3 * 1024 * 1024); // 3 MB
define('CURRENT_SCHOOL_YEAR', '2026-2027');

date_default_timezone_set('Asia/Manila');
