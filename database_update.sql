USE department_management;

-- Faculty subject allocations (semester/division scope is explicit).
CREATE TABLE IF NOT EXISTS faculty_subjects (
 id INT AUTO_INCREMENT PRIMARY KEY, faculty_id INT NOT NULL, subject_id INT NOT NULL,
 semester TINYINT NOT NULL, division VARCHAR(10) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_faculty_subject_scope(faculty_id,subject_id,semester,division),
 INDEX idx_subject_scope(subject_id,semester,division),
 CONSTRAINT fk_fs_faculty FOREIGN KEY(faculty_id) REFERENCES faculty(id) ON DELETE CASCADE,
 CONSTRAINT fk_fs_subject FOREIGN KEY(subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS e_contents (
 content_id INT AUTO_INCREMENT PRIMARY KEY, faculty_id INT NOT NULL, subject_id INT NOT NULL,
 semester TINYINT NOT NULL, division VARCHAR(10) NOT NULL, unit_number TINYINT NOT NULL,
 category VARCHAR(60) NOT NULL, title VARCHAR(200) NOT NULL, description TEXT,
 file_path VARCHAR(500), file_type VARCHAR(20), video_url VARCHAR(500),
 visibility_status ENUM('Draft','Published') NOT NULL DEFAULT 'Draft',
 uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_content_scope(subject_id,semester,division,unit_number,visibility_status),
 CONSTRAINT fk_ec_faculty FOREIGN KEY(faculty_id) REFERENCES faculty(id) ON DELETE CASCADE,
 CONSTRAINT fk_ec_subject FOREIGN KEY(subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS placement_permissions (
 id INT AUTO_INCREMENT PRIMARY KEY, faculty_id INT NOT NULL UNIQUE,
 can_manage_placements TINYINT(1) NOT NULL DEFAULT 0, assigned_by INT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_pp_faculty FOREIGN KEY(faculty_id) REFERENCES faculty(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS placement_drives (
 drive_id INT AUTO_INCREMENT PRIMARY KEY, company_name VARCHAR(180) NOT NULL, company_logo VARCHAR(500),
 job_role VARCHAR(180) NOT NULL, job_description TEXT, required_skills TEXT, eligibility_criteria TEXT,
 minimum_cgpa DECIMAL(3,2) DEFAULT 0, eligible_branch VARCHAR(120) DEFAULT 'Computer Engineering',
 eligible_semester VARCHAR(80), minimum_10th_percentage DECIMAL(5,2), minimum_12th_percentage DECIMAL(5,2),
 backlogs_allowed TINYINT(1) DEFAULT 0, job_location VARCHAR(180), salary_package VARCHAR(100),
 employment_type VARCHAR(80), drive_date DATE, application_start_date DATE, application_deadline DATE,
 interview_details TEXT, company_website VARCHAR(500), application_instructions TEXT,
 drive_status ENUM('Upcoming','Active','Closed') DEFAULT 'Upcoming', created_by INT NOT NULL,
 created_role ENUM('admin','faculty') NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_drive_status(drive_status), INDEX idx_drive_deadline(application_deadline)
) ENGINE=InnoDB;

-- Expand existing application table without deleting old rows.
ALTER TABLE placement_applications ADD COLUMN IF NOT EXISTS remarks TEXT NULL;
ALTER TABLE placement_applications ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
ALTER TABLE placement_applications ADD COLUMN IF NOT EXISTS drive_id INT NULL;
ALTER TABLE placement_applications ADD COLUMN IF NOT EXISTS application_date TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP;

-- Expand legacy placements table used by existing pages.
ALTER TABLE placements ADD COLUMN IF NOT EXISTS company_logo VARCHAR(500) NULL;
ALTER TABLE placements ADD COLUMN IF NOT EXISTS job_role VARCHAR(180) NULL;
ALTER TABLE placements ADD COLUMN IF NOT EXISTS job_description TEXT NULL;
ALTER TABLE placements ADD COLUMN IF NOT EXISTS required_skills TEXT NULL;
ALTER TABLE placements ADD COLUMN IF NOT EXISTS eligible_branch VARCHAR(120) NULL;
ALTER TABLE placements ADD COLUMN IF NOT EXISTS eligible_semester VARCHAR(80) NULL;
ALTER TABLE placements ADD COLUMN IF NOT EXISTS application_start_date DATE NULL;
ALTER TABLE placements ADD COLUMN IF NOT EXISTS application_deadline DATE NULL;
ALTER TABLE placements ADD COLUMN IF NOT EXISTS job_location VARCHAR(180) NULL;
ALTER TABLE placements ADD COLUMN IF NOT EXISTS employment_type VARCHAR(80) NULL;
ALTER TABLE placements ADD COLUMN IF NOT EXISTS interview_details TEXT NULL;
ALTER TABLE placements ADD COLUMN IF NOT EXISTS company_website VARCHAR(500) NULL;
ALTER TABLE placements ADD COLUMN IF NOT EXISTS application_instructions TEXT NULL;
ALTER TABLE placements ADD COLUMN IF NOT EXISTS created_by INT NULL;
ALTER TABLE placements ADD COLUMN IF NOT EXISTS created_role VARCHAR(20) DEFAULT 'admin';
ALTER TABLE students ADD COLUMN IF NOT EXISTS cgpa DECIMAL(3,2) NULL;
ALTER TABLE students ADD COLUMN IF NOT EXISTS tenth_percentage DECIMAL(5,2) NULL;
ALTER TABLE students ADD COLUMN IF NOT EXISTS twelfth_percentage DECIMAL(5,2) NULL;
ALTER TABLE students ADD COLUMN IF NOT EXISTS account_status VARCHAR(20) DEFAULT 'Active';
ALTER TABLE faculty ADD COLUMN IF NOT EXISTS account_status VARCHAR(20) DEFAULT 'Active';
ALTER TABLE placement_applications MODIFY placement_id INT NULL;
ALTER TABLE placement_applications ADD UNIQUE KEY uq_drive_student(drive_id,student_id);
CREATE TABLE IF NOT EXISTS assignment_submissions (
 submission_id INT AUTO_INCREMENT PRIMARY KEY, content_id INT NOT NULL, student_id INT NOT NULL,
 file_path VARCHAR(500) NOT NULL, submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 marks DECIMAL(6,2) NULL, feedback TEXT NULL, status VARCHAR(30) DEFAULT 'Submitted',
 UNIQUE KEY uq_assignment_student(content_id,student_id),
 FOREIGN KEY(content_id) REFERENCES e_contents(content_id) ON DELETE CASCADE,
 FOREIGN KEY(student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;
ALTER TABLE placement_applications MODIFY status ENUM('Applied','Under Review','Shortlisted','Selected','Rejected') NOT NULL DEFAULT 'Applied';
-- New applications reference the new placement drive table; old placement_id records remain intact.
ALTER TABLE placement_applications ADD CONSTRAINT fk_pa_drive FOREIGN KEY(drive_id) REFERENCES placement_drives(drive_id) ON DELETE CASCADE;
ALTER TABLE e_contents ADD COLUMN issue_date DATE NULL;
ALTER TABLE e_contents ADD COLUMN submission_deadline DATETIME NULL;
ALTER TABLE e_contents ADD COLUMN max_marks DECIMAL(7,2) NULL;
ALTER TABLE students ADD COLUMN backlogs_count INT NOT NULL DEFAULT 0;
