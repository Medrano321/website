-- RegiCore database (import through phpMyAdmin)
CREATE DATABASE IF NOT EXISTS regicore_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE regicore_db;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(120) NULL,
  role ENUM('super_admin','registrar','staff','student') NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE courses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL,
  major VARCHAR(150) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE applicants (
  id INT AUTO_INCREMENT PRIMARY KEY,
  family_name VARCHAR(60) NOT NULL,
  given_name VARCHAR(60) NOT NULL,
  middle_name VARCHAR(60) NULL,
  name_ext VARCHAR(10) NULL,
  sex ENUM('Male','Female','LGBTQIA++') NOT NULL,
  civil_status VARCHAR(20) NOT NULL,
  birth_date DATE NOT NULL,
  place_of_birth VARCHAR(150) NOT NULL,
  religion VARCHAR(60) NULL,
  citizenship VARCHAR(60) NOT NULL,
  purok_sitio VARCHAR(80) NULL,
  barangay VARCHAR(80) NOT NULL,
  city_municipality VARCHAR(80) NOT NULL,
  province VARCHAR(80) NOT NULL,
  zip_code VARCHAR(10) NULL,
  contact_no VARCHAR(20) NOT NULL,
  email VARCHAR(120) NOT NULL,
  is_pwd TINYINT(1) NOT NULL DEFAULT 0,
  disability VARCHAR(150) NULL,
  father_family_name VARCHAR(60) NULL, father_given_name VARCHAR(60) NULL, father_middle_name VARCHAR(60) NULL, father_name_ext VARCHAR(10) NULL,
  mother_family_name VARCHAR(60) NULL, mother_given_name VARCHAR(60) NULL, mother_middle_name VARCHAR(60) NULL,
  parent_contact_no VARCHAR(20) NULL,
  lrn VARCHAR(20) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (family_name, given_name)
) ENGINE=InnoDB;

CREATE TABLE applicant_education (
  id INT AUTO_INCREMENT PRIMARY KEY,
  applicant_id INT NOT NULL,
  level ENUM('Elementary','Junior High School / ALS','Senior High School','College') NOT NULL,
  school_name VARCHAR(200) NULL,
  school_address VARCHAR(200) NULL,
  academic_year VARCHAR(20) NULL,
  FOREIGN KEY (applicant_id) REFERENCES applicants(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE applications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  reference_no VARCHAR(30) NOT NULL UNIQUE,
  applicant_id INT NOT NULL,
  course_id INT NOT NULL,
  student_type ENUM('New','Transferee','Shiftee','Continuing','Returnee') NOT NULL,
  school_year VARCHAR(9) NOT NULL,
  semester VARCHAR(15) NOT NULL,
  year_level VARCHAR(15) NOT NULL DEFAULT '1st Year',
  tracking_pin_hash VARCHAR(255) NOT NULL,
  status ENUM('Submitted','Pending','Under Review','For Compliance','Approved','Rejected') NOT NULL DEFAULT 'Submitted',
  remarks TEXT NULL,
  consent_given TINYINT(1) NOT NULL DEFAULT 0,
  reviewed_by INT NULL,
  submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (applicant_id) REFERENCES applicants(id),
  FOREIGN KEY (course_id) REFERENCES courses(id),
  FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE application_files (
  id INT AUTO_INCREMENT PRIMARY KEY,
  application_id INT NOT NULL,
  requirement VARCHAR(80) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  stored_path VARCHAR(255) NOT NULL,
  mime_type VARCHAR(60) NOT NULL,
  file_size INT NOT NULL,
  uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL UNIQUE,
  applicant_id INT NULL UNIQUE,            -- links to the original application, if any
  student_no VARCHAR(20) NOT NULL UNIQUE,
  lrn VARCHAR(20) NULL,
  family_name VARCHAR(60) NOT NULL,
  given_name VARCHAR(60) NOT NULL,
  middle_name VARCHAR(60) NULL,
  name_ext VARCHAR(10) NULL,
  sex ENUM('Male','Female','LGBTQIA++') NOT NULL,
  birth_date DATE NOT NULL,
  email VARCHAR(120) NULL,
  contact_no VARCHAR(20) NULL,
  address VARCHAR(255) NULL,
  course_id INT NOT NULL,
  year_level VARCHAR(15) NOT NULL,
  section VARCHAR(20) NULL,
  status ENUM('Regular','Irregular') NOT NULL DEFAULT 'Regular',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_student_identity (family_name, given_name, birth_date),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (applicant_id) REFERENCES applicants(id) ON DELETE SET NULL,
  FOREIGN KEY (course_id) REFERENCES courses(id)
) ENGINE=InnoDB;

CREATE TABLE enrollments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  school_year VARCHAR(9) NOT NULL,
  semester ENUM('First Sem.','Second Sem.','Summer') NOT NULL,
  year_level VARCHAR(15) NOT NULL,
  section VARCHAR(20) NULL,
  total_units INT NOT NULL DEFAULT 0,
  status ENUM('Enrolled','Pending','Dropped','Graduated') NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_enroll (student_id, school_year, semester),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE academic_records (
  id INT AUTO_INCREMENT PRIMARY KEY,
  enrollment_id INT NOT NULL,
  subject_code VARCHAR(20) NOT NULL,
  descriptive_title VARCHAR(150) NOT NULL,
  units INT NOT NULL,
  grade VARCHAR(6) NULL,
  remarks VARCHAR(20) NULL,
  FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE document_types (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE document_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  request_no VARCHAR(30) NOT NULL UNIQUE,
  student_id INT NOT NULL,
  document_type_id INT NOT NULL,
  purpose VARCHAR(255) NOT NULL,
  status ENUM('Pending','Processing','Approved','For Compliance','Released','Rejected') NOT NULL DEFAULT 'Pending',
  remarks TEXT NULL,
  processed_by INT NULL,
  requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (document_type_id) REFERENCES document_types(id),
  FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE uploaded_documents (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  request_id INT NULL,
  category VARCHAR(60) NOT NULL DEFAULT 'General',
  original_name VARCHAR(255) NOT NULL,
  stored_path VARCHAR(255) NOT NULL,
  mime_type VARCHAR(60) NOT NULL,
  file_size INT NOT NULL,
  uploaded_by INT NULL,
  released_at DATETIME NULL,
  uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (request_id) REFERENCES document_requests(id) ON DELETE SET NULL,
  FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE clearance_requirements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  office VARCHAR(100) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE clearance_records (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  requirement_id INT NOT NULL,
  school_year VARCHAR(9) NOT NULL,
  semester ENUM('First Sem.','Second Sem.','Summer') NOT NULL,
  status ENUM('Pending','For Verification','Cleared','Not Cleared') NOT NULL DEFAULT 'Pending',
  remarks VARCHAR(255) NULL,
  verified_by INT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_clear (student_id, requirement_id, school_year, semester),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (requirement_id) REFERENCES clearance_requirements(id),
  FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE announcements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  body TEXT NOT NULL,
  posted_by INT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (posted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action VARCHAR(80) NOT NULL,
  details VARCHAR(255) NULL,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------- Seed data ----------
-- Default accounts:  admin / Admin@12345   (Super Admin)    student: 2026-0001 / Student@12345
INSERT INTO users (username, password_hash, full_name, email, role) VALUES
('admin','$2y$10$PtcvkcxLHHiSc0fjisuuI.jNg3yXbW8dffYeTcPwpChdbui9IReVi','System Administrator','admin@regicore.local','super_admin'),
('2026-0001','$2y$10$AjBA0IYzGc91KPbYg7WcVenqQ9A1o6zFh8rJ.LgV9l37xfZvykVv.','Juan Dela Cruz','juan@example.com','student');

INSERT INTO courses (code, name, major) VALUES
('BINDTECH-CT','Bachelor of Industrial Technology (BIndTech)','Computer Technology'),
('BSIT','Bachelor of Science in Information Technology',NULL),
('BSED','Bachelor of Secondary Education',NULL),
('BSBA','Bachelor of Science in Business Administration',NULL);
-- NOTE: Courses are configurable. Edit them to match the college's official program list.

INSERT INTO applicants (family_name,given_name,middle_name,sex,civil_status,birth_date,place_of_birth,citizenship,barangay,city_municipality,province,contact_no,email)
VALUES ('Dela Cruz','Juan','Santos','Male','Single','2004-05-12','Talisay City, Cebu','Filipino','Poblacion','Talisay City','Cebu','09171234567','juan@example.com');

INSERT INTO students (user_id, applicant_id, student_no, family_name, given_name, middle_name, sex, birth_date, email, contact_no, address, course_id, year_level, section, status)
VALUES (2, 1, '2026-0001','Dela Cruz','Juan','Santos','Male','2004-05-12','juan@example.com','09171234567','Poblacion, Talisay City, Cebu',1,'3rd Year','A','Regular');

INSERT INTO enrollments (student_id, school_year, semester, year_level, section, total_units, status)
VALUES (1,'2026-2027','First Sem.','3rd Year','A',21,'Enrolled');

INSERT INTO academic_records (enrollment_id, subject_code, descriptive_title, units) VALUES
(1,'GE US','Understanding the Self',3),
(1,'PPC ELEC','Philippine Popular Culture',3),
(1,'TAC 6','Industrial Organization and Management',3),
(1,'TAC 7','Industrial Psychology',3),
(1,'COMP 311','Networking',3),
(1,'COMP 312','Web Development',3),
(1,'COMP 313','Project Study 1 with Intellectual Property Rights',3);

INSERT INTO document_types (name, description) VALUES
('Certificate of Enrollment','Proof of current enrollment'),
('Certificate of Grades','Grades for a specific term'),
('Transcript of Records','Official academic record'),
('Certificate of Good Moral Character','Issued upon clearance of conduct records'),
('Other Registrar Document','Specify in the purpose field');

INSERT INTO clearance_requirements (name, office) VALUES
('Library Clearance','College Library'),
('Treasurer''s Clearance','Treasurer''s Office'),
('Guidance Clearance','Guidance Center'),
('Clinic Clearance','School Clinic'),
('Student Affairs Clearance','Student Affairs & Services Office'),
('Program Clearance','Course-in-Charge');

INSERT INTO clearance_records (student_id, requirement_id, school_year, semester, status)
SELECT 1, id, '2026-2027', 'First Sem.', 'Pending' FROM clearance_requirements;

INSERT INTO announcements (title, body, posted_by) VALUES
('Welcome to RegiCore','The Registrar''s Office now accepts online admission applications and document requests.',1);
