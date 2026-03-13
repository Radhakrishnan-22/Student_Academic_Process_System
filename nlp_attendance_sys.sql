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
    academic_year VARCHAR(9) NOT NULL,   -- 2023-2024
    semester_number INT NOT NULL CHECK (semester_number BETWEEN 1 AND 6),         -- 1 to 6
    study_year INT NOT NULL,              -- 1,2,3
    semester_type ENUM('Odd','Even') NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,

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

CREATE TABLE student_academic_status (

    student_id VARCHAR(20) NOT NULL,
    course_code VARCHAR(4) NOT NULL,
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
    FOREIGN KEY (course_code) REFERENCES courses(course_code),
    FOREIGN KEY (academic_year, semester_number)
        REFERENCES academic_periods(academic_year, semester_number)
); 

CREATE TABLE student_continuation_tracker (
    student_id VARCHAR(20) PRIMARY KEY,
    continuation_count INT DEFAULT 0,
    FOREIGN KEY (student_id) REFERENCES students(student_id)
);

CREATE TABLE semester_required_hours (
    course_code VARCHAR(4),
    semester_number INT,
    required_hours INT NOT NULL,
    PRIMARY KEY (course_code, semester_number),
    FOREIGN KEY (course_code) REFERENCES courses(course_code)
);

27-02-2026  1:00 PM

DROP TABLE academic_periods;

CREATE TABLE academic_periods (
    academic_year VARCHAR(9) NOT NULL,
    semester_number INT NOT NULL CHECK (semester_number BETWEEN 1 AND 6),
    study_year INT NOT NULL,
    semester_type ENUM('Odd','Even') NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,

    semester_status ENUM('Upcoming','Running','Completed') DEFAULT 'Upcoming',
    attendance_locked BOOLEAN DEFAULT FALSE,

    PRIMARY KEY (academic_year, semester_number)
);

ALTER TABLE students
ADD continuation_count INT DEFAULT 0;

DROP TABLE semester_required_hours;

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

DROP TABLE student_academic_status;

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


27-02-2026  2:00 PM
DROP TABLE academic_periods;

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

ALTER TABLE academic_periods
ADD semester_status ENUM('Upcoming','Running','Completed') DEFAULT 'Upcoming',
ADD decision_generated BOOLEAN DEFAULT FALSE,   -- When required hours reached
ADD semester_finalized BOOLEAN DEFAULT FALSE;  -- When admin freezes semester

ALTER TABLE students
ADD continuation_count INT DEFAULT 0;

DROP TABLE semester_required_hours;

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

DROP TABLE student_academic_status;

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

CREATE INDEX idx_attendance_lookup
ON attendance(student_id, academic_year, semester_number);

CREATE INDEX idx_status_lookup
ON student_academic_status(student_id, academic_year, semester_number);