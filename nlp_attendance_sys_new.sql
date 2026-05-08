use nlp_management_sys;

CREATE TABLE users (
    reference_id VARCHAR(20) PRIMARY KEY,    -- student_id or faculty_id or admin id
    password VARCHAR(255) NOT NULL,          -- plain password for now
    user_type ENUM('Student','Faculty','Admin') NOT NULL,
    is_active ENUM('Yes','No') DEFAULT 'Yes',
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO users (
    reference_id,
    password,
    user_type
)
VALUES
('STU20231052001', 'student123', 'Student'),
('STU20231052002', 'student123', 'Student'),
('STU20231052003', 'student123', 'Student'),
('STU2023102001',  'student123', 'Student');


CREATE TABLE courses (
    course_code VARCHAR(4) PRIMARY KEY,
    course_name VARCHAR(60) NOT NULL,
    approved_intake INT NOT NULL, 
    duration_years INT NOT NULL,    -- 3
    total_semesters INT NOT NULL,   -- 6
    year_of_established INT NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active'
);


INSERT INTO courses (
    course_code,
    course_name,
    approved_intake,
    duration_years,
    total_semesters,
    year_of_established,
    status
) VALUES
('1010', 'CIVIL ENGINEERING (FULL TIME)', 60, 3, 6, 2007, 'active'),
('1020', 'MECHANICAL ENGINEERING (FULL TIME)', 60, 3, 6, 2007, 'active'),
('1021', 'AUTOMOBILE ENGINEERING (FULL TIME)', 60, 3, 6, 2007, 'active'),
('1030', 'ELECTRICAL AND ELECTRONICS ENGINEERING (FULL TIME)', 60, 3, 6, 2010, 'active'),
('1040', 'ELECTRONICS AND COMMUNICATION ENGINEERING (FULL TIME)', 60, 3, 6, 2010, 'active'),
('1052', 'COMPUTER ENGINEERING (FULL TIME)', 60, 3, 6, 2013, 'active'),
('1056', 'ARTIFICIAL INTELLIGENCE AND MACHINE LEARNING (FULL TIME)', 60, 3, 6, 2023, 'active');



CREATE TABLE academic_periods (
    academic_year VARCHAR(9) NOT NULL,
    semester_number INT NOT NULL CHECK (semester_number BETWEEN 1 AND 6),
    study_year INT NOT NULL,
    semester_type ENUM('Odd','Even') NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,

    semester_status ENUM('Upcoming','Running','Completed') DEFAULT 'Upcoming',

    decision_generated BOOLEAN DEFAULT FALSE,   -- When required hours reached
    semester_finalized BOOLEAN DEFAULT FALSE,   -- When admin freezes semester

    PRIMARY KEY (academic_year, semester_number)
); 

INSERT INTO academic_periods (
    academic_year,
    semester_number,
    study_year,
    semester_type,
    start_date,
    end_date
) VALUES
('2024-2025', 1, 1, 'Odd',  '2024-06-17', '2024-10-31'),
('2024-2025', 2, 1, 'Even', '2024-11-15', '2025-03-31'),

('2024-2025', 3, 2, 'Odd',  '2024-06-17', '2024-10-31'),
('2024-2025', 4, 2, 'Even', '2024-11-15', '2025-03-31'),

('2024-2025', 5, 3, 'Odd',  '2024-06-17', '2024-10-31'),
('2024-2025', 6, 3, 'Even', '2024-11-15', '2025-03-31');

CREATE TABLE students (
    student_id VARCHAR(20) PRIMARY KEY,
    student_name VARCHAR(30) NOT NULL,
    continuation_count INT DEFAULT 0,
    dob DATE NOT NULL,

    mother_tongue VARCHAR(20),
    gender ENUM('Male', 'Female'),
    religion VARCHAR(20),
    community VARCHAR(20),
    caste VARCHAR(30),

    aadhar_no CHAR(12) UNIQUE,
    umis_no VARCHAR(20) UNIQUE,
    emis_no VARCHAR(20) UNIQUE,

    blood_group ENUM('A+','A-','B+','B-','O+','O-','AB+','AB-'),
    phone VARCHAR(15),
    email VARCHAR(30),
    address TEXT,
    student_photo VARCHAR(255),

    course_code VARCHAR(4) NOT NULL,
    date_of_joining DATE NOT NULL,
    batch_year VARCHAR(9) NOT NULL,     -- 2023-2026
    reg_no BIGINT UNIQUE NOT NULL,

    current_year INT DEFAULT 1,
    current_semester INT DEFAULT 1,

    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (course_code) REFERENCES courses(course_code)
);

CREATE TABLE faculty (
    faculty_id VARCHAR(20) PRIMARY KEY,

    first_name VARCHAR(20) NOT NULL,
    last_name VARCHAR(20) NOT NULL,

    email VARCHAR(50) UNIQUE,
    phone VARCHAR(15),

    course_code VARCHAR(4),
    designation VARCHAR(50),

    qualification VARCHAR(30),
    specialization VARCHAR(30),
    date_of_joining DATE,

    pan_id CHAR(10) UNIQUE,
    aadhar_id CHAR(12) UNIQUE,
    relieving_date DATE,

    resume_pdf VARCHAR(255),
    sslc_hsc_certificate VARCHAR(255),
    higher_degree_proof VARCHAR(255),

    profile_photo VARCHAR(255),

    status ENUM('active', 'inactive') DEFAULT 'active',
    last_login DATETIME,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (course_code) REFERENCES courses(course_code)
);


CREATE TABLE subjects (
    subject_code VARCHAR(20) PRIMARY KEY,
    course_code VARCHAR(4) NOT NULL,

    semester_number INT NOT NULL,
    subject_name VARCHAR(100) NOT NULL,

    L INT DEFAULT 0,
    T INT DEFAULT 0,
    P INT DEFAULT 0,

    min_pass_percentage DECIMAL(5,2) DEFAULT 35.00,
    max_percentage DECIMAL(5,2) DEFAULT 100.00,

    periods INT DEFAULT 0,
    credits INT DEFAULT 0,

    regulation VARCHAR(20) NOT NULL,

    subject_type ENUM(
        'Theory',
        'Practicum',
        'Practical/Lab',
        'Elective',
        'Project/Internship',
        'Advanced Skill Certification',
        'Integrated Learning Experience',
        'Project / Internship'
    ),

    end_exam ENUM('Theory','Practical','Project','NA') DEFAULT 'Theory',

    elective_type ENUM(
        'None',
        'Elective 1',
        'Elective 2',
        'Elective 3 (Pathway)',
        'Elective 4 (Specialisation)'
    ) DEFAULT 'None',

    FOREIGN KEY (course_code) REFERENCES courses(course_code)
);


CREATE TABLE attendance (

    student_id VARCHAR(20) NOT NULL,

    course_code VARCHAR(4) NOT NULL,
    academic_year VARCHAR(9) NOT NULL,
    semester_number INT NOT NULL,

    class_date DATE NOT NULL,

    period_number INT NOT NULL
        CHECK (period_number BETWEEN 1 AND 8),

    batch ENUM('ALL','A','B') NOT NULL,

    subject_code VARCHAR(20) NOT NULL,

    attendance_status ENUM('Present','Absent','On-Duty')
        DEFAULT 'Present',

    marked_by VARCHAR(20) NOT NULL,
    marked_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    updated_by VARCHAR(20),
    updated_at DATETIME,

    /* ✅ PRIMARY KEY (natural key) */
    PRIMARY KEY (
        student_id,
        academic_year,
        semester_number,
        class_date,
        period_number,
        subject_code,
        batch
    ),

    FOREIGN KEY (student_id)
        REFERENCES students(student_id),

    FOREIGN KEY (course_code)
        REFERENCES courses(course_code),

    FOREIGN KEY (subject_code)
        REFERENCES subjects(subject_code),

    FOREIGN KEY (marked_by)
        REFERENCES faculty(faculty_id),

    FOREIGN KEY (updated_by)
        REFERENCES faculty(faculty_id),

    FOREIGN KEY (academic_year, semester_number)
        REFERENCES academic_periods(academic_year, semester_number)
);

CREATE TABLE semester_required_hours (
    course_code VARCHAR(4),
    academic_year VARCHAR(9),
    semester_number INT,
    required_hours INT NOT NULL,

    PRIMARY KEY (course_code, academic_year, semester_number),

    FOREIGN KEY (course_code) REFERENCES courses(course_code),
    FOREIGN KEY (academic_year, semester_number)
        REFERENCES academic_periods(academic_year, semester_number)
);
CREATE TABLE student_academic_status (

    student_id VARCHAR(20) NOT NULL,
    academic_year VARCHAR(9) NOT NULL,
    semester_number INT NOT NULL,

    total_hours_completed INT DEFAULT 0,
    semester_required_hours INT NOT NULL,
    attendance_percentage DECIMAL(5,2) DEFAULT 0.00,

    exam_eligible BOOLEAN DEFAULT FALSE,
    medical_condonation BOOLEAN DEFAULT FALSE,
    continuation_used BOOLEAN DEFAULT FALSE,
    detained BOOLEAN DEFAULT FALSE,

    academic_decision ENUM(
        'In Progress',
        'Promoted',
        'Promoted (Medical)',
        'Continuation (One Time)',
        'Detained (Repeat Semester)'
    ) DEFAULT 'In Progress',

    calculated_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (student_id, academic_year, semester_number),

    FOREIGN KEY (student_id) REFERENCES students(student_id),
    FOREIGN KEY (academic_year, semester_number)
        REFERENCES academic_periods(academic_year, semester_number)
); 

CREATE TABLE `student_transfers` (
  `transfer_id` varchar(20) NOT NULL,
  `student_id` varchar(20) DEFAULT NULL,
  `register_no` varchar(20) NOT NULL,
  `student_name` varchar(50) NOT NULL,
  `date_of_birth` date NOT NULL,
  `year_of_joining` varchar(10) NOT NULL,
  `course_code` varchar(10) NOT NULL,
  `course_name` varchar(100) NOT NULL,
  `branch_code` varchar(10) DEFAULT NULL,
  `branch_name` varchar(100) DEFAULT NULL,
  `transfer_type` enum('IN','OUT') NOT NULL,
  `from_institution_name` varchar(100) NOT NULL,
  `from_institution_code` varchar(20) NOT NULL,
  `to_institution_name` varchar(100) NOT NULL,
  `to_institution_code` varchar(20) NOT NULL,
  `last_exam_month_year` varchar(20) NOT NULL,
  `transfer_to_semester` int(11) NOT NULL,
  `attendance_percentage` decimal(5,2) NOT NULL,
  `request_reason` text NOT NULL,
  `particulars_correct` enum('Yes','No') DEFAULT 'Yes',
  `no_objection_certificate` enum('Yes','No') DEFAULT 'No',
  `disciplinary_clearance` enum('Yes','No') DEFAULT 'No',
  `character_certificate` enum('Yes','No') DEFAULT 'No',
  `eligible_for_course` enum('Yes','No') DEFAULT 'Yes',
  `sanctioned_strength` int(11) DEFAULT 0,
  `present_strength` int(11) DEFAULT 0,
  `vacancy` int(11) DEFAULT 0,
  `hod_approved` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `principal_approved` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `transfer_status` enum('APPLIED','HOD_APPROVED','COMPLETED','REJECTED') DEFAULT 'APPLIED',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
);

ALTER TABLE student_academic_status
ADD COLUMN course_code VARCHAR(4) AFTER student_id,
ADD FOREIGN KEY (course_code) REFERENCES courses(course_code);

ALTER TABLE students ADD course_completed TINYINT DEFAULT 0;

UPDATE students
SET course_completed=1

CREATE TABLE subject_internal_rules (
course_code VARCHAR(20),
academic_year VARCHAR(20),
semester_number INT,
subject_code VARCHAR(20),

ca1_exam_mark INT,
ca1_convert_mark INT,

ca2_exam_mark INT,
ca2_convert_mark INT,

ca3_exam_mark INT,
ca3_convert_mark INT,

ca4_exam_mark INT,
ca4_convert_mark INT,

best_of VARCHAR(20),

PRIMARY KEY (course_code, academic_year, semester_number, subject_code)
);

CREATE TABLE internal_marks (
    student_id VARCHAR(20) NOT NULL,
    course_code VARCHAR(4) NOT NULL,
    academic_year VARCHAR(9) NOT NULL,
    semester_number INT NOT NULL,
    subject_code VARCHAR(20) NOT NULL,

    cat_type ENUM('CAT1','CAT2','CAT3','CAT4') NOT NULL,

    cat_max_marks INT NOT NULL,
    marks_obtained INT NOT NULL,

    internal_max_marks INT NOT NULL,
    converted_marks DECIMAL(5,2),

    exam_date DATE,
    entered_by VARCHAR(20),

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY unique_student_cat
    (student_id,course_code,academic_year,semester_number,subject_code,cat_type)
);


CREATE TABLE internal_marks (

    student_id VARCHAR(20) NOT NULL,
    course_code VARCHAR(4) NOT NULL,

    academic_year VARCHAR(9) NOT NULL,     -- e.g. 2023-2024
    semester_number INT NOT NULL
        CHECK (semester_number BETWEEN 1 AND 6),

    subject_code VARCHAR(20) NOT NULL,

    cat_type ENUM('CAT1','CAT2','CAT3','CAT4') NOT NULL,

    cat_max_marks INT NOT NULL,
    marks_obtained INT NOT NULL,

    internal_max_marks INT NOT NULL,
    converted_marks DECIMAL(5,2),

    /* Prevent duplicate CAT entries */
    UNIQUE (
        student_id,
        course_code,
        academic_year,
        semester_number,
        subject_code,
        cat_type
    ),

    /* Foreign Keys */
    FOREIGN KEY (student_id)
        REFERENCES students(student_id),

    FOREIGN KEY (course_code)
        REFERENCES courses(course_code),

    FOREIGN KEY (subject_code)
        REFERENCES subjects(subject_code),

    FOREIGN KEY (academic_year, semester_number)
        REFERENCES academic_periods(academic_year, semester_number)
); 


CREATE TABLE subject_internal_rules (
    course_code VARCHAR(20),
    academic_year VARCHAR(20),
    semester_number INT,
    subject_code VARCHAR(20),
    ca1_exam_mark INT,
    ca1_convert_mark INT,

ca2_exam_mark INT,
ca2_convert_mark INT,

ca3_exam_mark INT,
ca3_convert_mark INT,

ca4_exam_mark INT,
ca4_convert_mark INT,

best_of VARCHAR(20),

PRIMARY KEY (course_code, academic_year, semester_number, subject_code)

    FOREIGN KEY (course_code)
        REFERENCES courses(course_code),

    FOREIGN KEY (subject_code)
        REFERENCES subjects(subject_code),

    FOREIGN KEY (academic_year, semester_number)
        REFERENCES academic_periods(academic_year, semester_number)
);



CREATE TABLE student_total_marks (

    student_id VARCHAR(20) NOT NULL,
    course_code VARCHAR(4) NOT NULL,

    academic_year VARCHAR(9) NOT NULL,     -- e.g. 2023-2024
    semester_number INT NOT NULL
        CHECK (semester_number BETWEEN 1 AND 6),

    subject_code VARCHAR(20) NOT NULL,

    cat_type ENUM('CAT1','CAT2','CAT3','CAT4') NOT NULL,

    cat_max_marks INT NOT NULL,
    marks_obtained INT NOT NULL,

    /* Prevent duplicate CAT entries */
    UNIQUE (
        student_id,
        course_code,
        academic_year,
        semester_number,
        subject_code,
        cat_type
    ),

    /* Foreign Keys */
    FOREIGN KEY (student_id)
        REFERENCES students(student_id),

    FOREIGN KEY (course_code)
        REFERENCES courses(course_code),

    FOREIGN KEY (subject_code)
        REFERENCES subjects(subject_code),

    FOREIGN KEY (academic_year, semester_number)
        REFERENCES academic_periods(academic_year, semester_number)
); 

CREATE TABLE internal_conversion_rules (

    course_code VARCHAR(4) NOT NULL,

    academic_year VARCHAR(9) NOT NULL,

    semester_number INT NOT NULL
        CHECK (semester_number BETWEEN 1 AND 6),

    subject_code VARCHAR(20) NOT NULL,

    rule_type ENUM('INDIVIDUAL','BEST_OF') NOT NULL,

    cat_type ENUM('CAT1','CAT2','CAT3','CAT4') DEFAULT NULL,

    selected_cats SET('CAT1','CAT2','CAT3','CAT4') DEFAULT NULL,

    best_of INT DEFAULT NULL,

    convert_to INT NOT NULL,

    /* Main rule key */
    PRIMARY KEY (
        course_code,
        academic_year,
        semester_number,
        subject_code,
        rule_type
    ),

    /* Prevent duplicate CAT conversion rules */
    UNIQUE (
        course_code,
        academic_year,
        semester_number,
        subject_code,
        cat_type
    ),

    FOREIGN KEY (course_code)
        REFERENCES courses(course_code),

    FOREIGN KEY (subject_code)
        REFERENCES subjects(subject_code),

    FOREIGN KEY (academic_year, semester_number)
        REFERENCES academic_periods(academic_year, semester_number)

);

CREATE TABLE student_internal_marks (

    student_id VARCHAR(20) NOT NULL,
    course_code VARCHAR(4) NOT NULL,

    academic_year VARCHAR(9) NOT NULL,
    semester_number INT NOT NULL,

    subject_code VARCHAR(20) NOT NULL,

    cat1_internal INT DEFAULT NULL,
    cat2_internal INT DEFAULT NULL,
    cat3_internal INT DEFAULT NULL,
    cat4_internal INT DEFAULT NULL,

    total_internal INT NOT NULL,

    PRIMARY KEY (
        student_id,
        course_code,
        academic_year,
        semester_number,
        subject_code
    ),

    FOREIGN KEY (student_id)
        REFERENCES students(student_id),

    FOREIGN KEY (course_code)
        REFERENCES courses(course_code),

    FOREIGN KEY (subject_code)
        REFERENCES subjects(subject_code),

    FOREIGN KEY (academic_year, semester_number)
        REFERENCES academic_periods(academic_year, semester_number)
);


INSERT INTO student_total_marks
(student_id, course_code, academic_year, semester_number, subject_code, cat_type, cat_max_marks, marks_obtained)
VALUES
('STU20231052001','1052','2024-2025',4,'1052234230','CAT1',50,40),
('STU20231052001','1052','2024-2025',4,'1052234230','CAT2',50,35),
('STU20231052001','1052','2024-2025',4,'1052234230','CAT3',50,42),
('STU20231052001','1052','2024-2025',4,'1052234230','CAT4',50,38);

INSERT INTO student_total_marks
(student_id, course_code, academic_year, semester_number, subject_code, cat_type, cat_max_marks, marks_obtained)
VALUES
('STU20231052002','1052','2024-2025',4,'1052234230','CAT1',50,45),
('STU20231052002','1052','2024-2025',4,'1052234230','CAT2',50,39),
('STU20231052002','1052','2024-2025',4,'1052234230','CAT3',50,41),
('STU20231052002','1052','2024-2025',4,'1052234230','CAT4',50,37);

INSERT INTO student_total_marks
(student_id, course_code, academic_year, semester_number, subject_code, cat_type, cat_max_marks, marks_obtained)
VALUES
('STU20231052003','1052','2024-2025',4,'1052234230','CAT1',50,38),
('STU20231052003','1052','2024-2025',4,'1052234230','CAT2',50,34),
('STU20231052003','1052','2024-2025',4,'1052234230','CAT3',50,40),
('STU20231052003','1052','2024-2025',4,'1052234230','CAT4',50,36);