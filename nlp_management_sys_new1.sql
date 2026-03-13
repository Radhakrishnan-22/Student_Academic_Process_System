use nlp_management_sys;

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
        'Integrated Learning Experience'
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

CREATE TABLE faculty_subjects (

    -- ASSIGNED FACULTY
    faculty_id VARCHAR(20) NOT NULL,

    -- SUBJECT BEING HANDLED
    subject_code VARCHAR(20) NOT NULL,

    -- ACADEMIC CONTEXT
    academic_year VARCHAR(9) NOT NULL,
    semester_number INT NOT NULL CHECK (semester_number BETWEEN 1 AND 6),

    -- FACULTY SOURCE (IMPORTANT)
    faculty_source ENUM(
    'Parent Course',
    'Other Course'
    ) NOT NULL DEFAULT 'Parent Course',


    -- STATUS & AUDIT
    status ENUM('Active','Inactive') DEFAULT 'Active',
    assigned_date DATE DEFAULT CURRENT_DATE,

    -- COMPOSITE PRIMARY KEY
    PRIMARY KEY (
        faculty_id,
        subject_code,
        academic_year,
        semester_number
    ),

    -- FOREIGN KEYS
    FOREIGN KEY (faculty_id) REFERENCES faculty(faculty_id),
    FOREIGN KEY (subject_code) REFERENCES subjects(subject_code),
    FOREIGN KEY (academic_year, semester_number)
        REFERENCES academic_periods(academic_year, semester_number)
);


CREATE TABLE student_batches (
    student_id VARCHAR(20) NOT NULL,
    course_code VARCHAR(4) NOT NULL,
    academic_year VARCHAR(9) NOT NULL,
    semester_number INT NOT NULL CHECK (semester_number BETWEEN 1 AND 6),
    batch ENUM('A','B') NOT NULL,

    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (
        student_id,
        course_code,
        academic_year,
        semester_number
    ),

    FOREIGN KEY (student_id) REFERENCES students(student_id),
    FOREIGN KEY (course_code) REFERENCES courses(course_code),
    FOREIGN KEY (academic_year, semester_number)
        REFERENCES academic_periods(academic_year, semester_number)
);

CREATE TABLE class_timetable (

    course_code VARCHAR(4) NOT NULL,
    academic_year VARCHAR(9) NOT NULL,
    semester_number INT NOT NULL CHECK (semester_number BETWEEN 1 AND 6),

    day ENUM('Monday','Tuesday','Wednesday','Thursday','Friday') NOT NULL,

    period_number INT NOT NULL CHECK (period_number BETWEEN 1 AND 8),

    class_mode ENUM('Theory','Lab') NOT NULL,

    batch ENUM('ALL','A','B') NOT NULL,

    subject_code VARCHAR(20) NOT NULL,

    faculty_id VARCHAR(20) NOT NULL,

    room_no VARCHAR(20) NOT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (
        course_code,
        academic_year,
        semester_number,
        day,
        period_number,
        batch
    ),

    UNIQUE (
        academic_year,
        semester_number,
        day,
        period_number,
        room_no
    ),

    FOREIGN KEY (course_code)
        REFERENCES courses(course_code),

    FOREIGN KEY (academic_year, semester_number)
        REFERENCES academic_periods(academic_year, semester_number),

    FOREIGN KEY (subject_code)
        REFERENCES subjects(subject_code),

    FOREIGN KEY (faculty_id)
        REFERENCES faculty(faculty_id),

    CHECK (
        (class_mode = 'Theory' AND batch = 'ALL')
        OR
        (class_mode = 'Lab' AND batch IN ('A','B'))
    )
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

    performance_status ENUM('Excellent','Good','Average','Poor'),

    exam_date DATE,
    entered_by VARCHAR(20),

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

    FOREIGN KEY (entered_by)
        REFERENCES faculty(faculty_id),

    FOREIGN KEY (academic_year, semester_number)
        REFERENCES academic_periods(academic_year, semester_number)
);

CREATE TABLE end_exam_results (

    student_id VARCHAR(20) NOT NULL,
    subject_code VARCHAR(20) NOT NULL,

    academic_year VARCHAR(9) NOT NULL,
    semester_number INT NOT NULL,

    grade ENUM('O','A+','A','B+','B','C','F') NOT NULL,
    result ENUM('PASS','FAIL') NOT NULL,

    regulation VARCHAR(10) DEFAULT 'R2023',
    published_date DATE,

    PRIMARY KEY (student_id, subject_code, academic_year, semester_number),

    FOREIGN KEY (student_id) REFERENCES students(student_id),
    FOREIGN KEY (subject_code) REFERENCES subjects(subject_code)
);
