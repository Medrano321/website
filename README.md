# RegiCore – Student Records, Enrollment, Document Request, and Academic Clearance Management System
Talisay City College • Registrar's Office • Local web app (HTML, CSS, JavaScript, PHP, MySQL, XAMPP)

## 1. Install
1. Install XAMPP. In the XAMPP Control Panel click **Start** for **Apache** and **MySQL**.
2. Copy this `regicore` folder to `C:\xampp\htdocs\` so that `C:\xampp\htdocs\regicore\index.php` exists.
3. Open http://localhost/phpmyadmin → **Import** → choose `regicore\database\regicore_db.sql` → **Import**.
   (If `regicore_db` already exists and you want a clean start: select it → Operations → Drop the database, then import again.)
4. Open http://localhost/regicore/

Settings (database password, folder name) are in `config/config.php`.

## 2. Default accounts (change the passwords!)
| Portal | URL | Username | Password |
|---|---|---|---|
| Admin (Super Admin) | /regicore/authentication/admin_login.php | admin | Admin@12345 |
| Student (demo) | /regicore/authentication/student_login.php | 2026-0001 | Student@12345 |
Use the **Change password** link in the top bar after logging in.

## 3. Portals and modules
- **Public:** landing page, online application (7 steps, file uploads), application tracking (reference no. + PIN).
- **Student:** dashboard, profile, enrollment/study load, document requests, clearance, digital documents.
- **Admin:** dashboard with charts, applications, student records, enrollment, document requests, clearance, documents, reports (print/CSV), announcements, users, activity logs.

## 4. Roles
| Role | Can do |
|---|---|
| Super Admin | Everything, including Users and Activity Logs |
| Registrar | Everything except Users and Logs (approve/reject/release, register & edit students, enrollment, upload documents, clearance setup) |
| Staff | View records; set Under Review / Processing / For Compliance; verify clearance items |

## 5. Main workflows
New student: Apply → (admin) review → Approve → Register as student → temporary password → student logs in.
Existing student: Login → request a document → (admin) process, upload file, Release → student downloads; clearance is verified office by office.

## 6. Folder structure
`assets/` css, js (incl. local charts.js), images (logo), uploads (private, served only via PHP) • `config/` • `includes/` shared PHP • `database/` SQL • `public/` visitor pages • `student/` • `admin/` • `authentication/` login, logout, change password • `index.php`.

## 7. Troubleshooting
- **Page has no styling / images** – the folder must be `htdocs\regicore`. If it lives elsewhere, set BASE_URL in `config/config.php` to that path (e.g. `/myfolder/regicore`).
- **"Database connection failed"** – MySQL not started, SQL not imported, or wrong DB_PASS in `config/config.php`.
- **"Not found"** – wrong folder name/location (Windows treats REGICORE and regicore as the same name).
- **Apache won't start** – port 80 in use (Skype, IIS). Stop it or change Apache's port and use `http://localhost:8080/regicore/`.
- **Upload fails** – raise `upload_max_filesize` and `post_max_size` in php.ini (3 MB files are used) and restart Apache.
- **Blank page / HTTP 500** – see `C:\xampp\apache\logs\error.log`; set `display_errors=On` in php.ini while testing.
- **"Invalid or expired form"** – the session expired; reload the page and retry.
- **Logged out after idle** – sessions expire after 30 minutes of inactivity.

## 8. Items the college should confirm
Admission requirements list, course/program list, contact details on the landing page, document types and clearance offices are sample values. Edit them in the system (Documents, Clearance) or in `index.php` / `public/apply.php`.

## 9. Security summary
Passwords hashed (password_hash), prepared statements (PDO), CSRF tokens on all forms, output escaping, session regeneration at login, login throttling, role checks on every admin page, students restricted to their own records, uploads validated (type, size, MIME) and stored under random names, served only through authenticated PHP.
