
CREATE TABLE users (
    reference_id VARCHAR(20) PRIMARY KEY,    -- student_id or faculty_id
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

INSERT INTO users (
    reference_id,
    password,
    user_type
)
VALUES
('FAC1052C01', 'faculty123', 'Faculty'),
('FAC1020M02', 'faculty123', 'Faculty'),
('FAC1052C02', 'faculty123', 'Faculty'),
('FAC1052C03', 'faculty123', 'Faculty'),
('FAC1052C04', 'faculty123', 'Faculty'),
('FAC1052C05', 'faculty123', 'Faculty'),
('FAC1052C06', 'faculty123', 'Faculty');

INSERT INTO users (
    reference_id,
    password,
    user_type
)
VALUES (
    'ADMIN001',
    'admin123',
    'Admin'
);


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


CREATE TABLE date_timetable_mapping (

    date DATE PRIMARY KEY,

    is_working ENUM('Yes','No') NOT NULL,

    follow_day ENUM(
        'Monday',
        'Tuesday',
        'Wednesday',
        'Thursday',
        'Friday'
    ) DEFAULT NULL,

    reason VARCHAR(100)
);

CREATE TABLE student_activity_records (

    -- TYPE OF ACTIVITY
    activity_type ENUM(
        'Industrial Visit',
        'Workshop',
        'Seminar',
        'Guest Lecture',
        'Hands-on Training',
        'Project',
        'PTM',
        'Tutor Ward Meeting',
        'Class Committee Meeting'
    ) NOT NULL,

    -- ACADEMIC CONTEXT
    academic_year VARCHAR(9) NOT NULL,
    semester_number INT NOT NULL CHECK (semester_number BETWEEN 1 AND 6),

    -- SCOPE
    scope ENUM(
        'Individual Student',
        'Specific Course',
        'All Courses'
    ) NOT NULL,

    student_id VARCHAR(20),
    course_code VARCHAR(4),
    faculty_id VARCHAR(20),

    -- ORGANIZER / RESOURCE PERSON
    organizer VARCHAR(150),
    resource_person VARCHAR(150),

    -- SCHEDULE DETAILS
    activity_start_date DATE NOT NULL,
    activity_end_date DATE NOT NULL,

    activity_start_time TIME,
    activity_end_time TIME,

    venue VARCHAR(100),
    mode ENUM('Online','Offline','Hybrid') DEFAULT 'Offline' NOT NULL,

    -- STATUS
    status ENUM(
        'Planned',
        'Scheduled',
        'Completed',
        'Cancelled'
    ) DEFAULT 'Planned',

    -- FILES
    proof_document VARCHAR(255),
    photo_report VARCHAR(255),

    -- POST-ACTIVITY
    discussion_summary TEXT,
    follow_up_required ENUM('Yes','No') DEFAULT 'No',
    follow_up_date DATE,

    scheduled_by_faculty_id VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    -- COMPOSITE PRIMARY KEY
    PRIMARY KEY (
        activity_type,
        activity_start_date,
        activity_start_time,
        venue
    ),

    -- FOREIGN KEYS
    FOREIGN KEY (student_id) REFERENCES students(student_id),
    FOREIGN KEY (course_code) REFERENCES courses(course_code),
    FOREIGN KEY (faculty_id) REFERENCES faculty(faculty_id),
    FOREIGN KEY (scheduled_by_faculty_id) REFERENCES faculty(faculty_id),

    -- VALIDATIONS
    CHECK (activity_start_date <= activity_end_date),
    CHECK (
        activity_start_time IS NULL 
        OR activity_end_time IS NULL 
        OR activity_start_time < activity_end_time
    ),
    CHECK (
        (scope = 'Individual Student' AND student_id IS NOT NULL AND course_code IS NULL)
        OR
        (scope = 'Specific Course' AND course_code IS NOT NULL AND student_id IS NULL)
        OR
        (scope = 'All Courses' AND student_id IS NULL AND course_code IS NULL)
    )

);

Admin and faculty can create and manage the event, Student can view to attend the event. 