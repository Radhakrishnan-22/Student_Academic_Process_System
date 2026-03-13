use nlp_management_sys;

CREATE TABLE users (
    reference_id VARCHAR(20) PRIMARY KEY,    -- student_id or faculty_id
    password VARCHAR(255) NOT NULL,          -- plain password for now
    user_type ENUM('Student','Faculty','Admin') NOT NULL,
    is_active ENUM('Yes','No') DEFAULT 'Yes',
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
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

CREATE TABLE academic_periods (
    academic_year VARCHAR(9) NOT NULL,   -- 2023-2024
    semester_number INT NOT NULL CHECK (semester_number BETWEEN 1 AND 6),         -- 1 to 6
    study_year INT NOT NULL CHECK (study_year BETWEEN 1 AND 3),              -- 1,2,3
    semester_type ENUM('Odd','Even') NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,

    PRIMARY KEY (academic_year, semester_number)
);

CREATE TABLE academic_periods (

    academic_year VARCHAR(9) NOT NULL, 
    semester_number INT NOT NULL CHECK (semester_number BETWEEN 1 AND 6),

    study_year INT NOT NULL CHECK (study_year BETWEEN 1 AND 3),

    semester_type ENUM('Odd','Even') NOT NULL,

    start_date DATE NOT NULL,
    end_date DATE NOT NULL,

    PRIMARY KEY (academic_year, semester_number),

    CHECK (
        (semester_number IN (1,2) AND study_year = 1) OR
        (semester_number IN (3,4) AND study_year = 2) OR
        (semester_number IN (5,6) AND study_year = 3)
    )
);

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

    FOREIGN KEY (student_id) 
        REFERENCES students(student_id),

    FOREIGN KEY (course_code) 
        REFERENCES courses(course_code),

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


CREATE TABLE class_timetable (

    course_code VARCHAR(4) NOT NULL,
    semester_number INT NOT NULL,
    academic_year VARCHAR(9) NOT NULL,

    class_date DATE NOT NULL,

    period_number INT NOT NULL
        CHECK (period_number BETWEEN 1 AND 8),

    class_mode ENUM('Theory','Lab') NOT NULL,

    batch ENUM('ALL','A','B') NOT NULL DEFAULT 'ALL',

    subject_code VARCHAR(20) NOT NULL,

    faculty_id VARCHAR(20) NOT NULL,

    room_no VARCHAR(20) NOT NULL,

    -- COMPOSITE PRIMARY KEY
    PRIMARY KEY (
        course_code,
        semester_number,
        academic_year,
        class_date,
        period_number,
        batch
    ),

    -- FOREIGN KEYS
    FOREIGN KEY (course_code)
        REFERENCES courses(course_code),

    FOREIGN KEY (subject_code)
        REFERENCES subjects(subject_code),

    FOREIGN KEY (faculty_id)
        REFERENCES faculty(faculty_id),

    FOREIGN KEY (academic_year, semester_number)
        REFERENCES academic_periods(academic_year, semester_number),

    -- BUSINESS RULE
    CHECK (
        (class_mode = 'Theory' AND batch = 'ALL')
        OR
        (class_mode = 'Lab' AND batch IN ('ALL','A','B'))
    )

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

    attendance_status ENUM('Present','Absent','On-Duty')
        DEFAULT 'Present',

    marked_by VARCHAR(20) NOT NULL,

    marked_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    updated_by VARCHAR(20),

    updated_at DATETIME
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    -- COMPOSITE PRIMARY KEY (ONE ATTENDANCE PER STUDENT PER PERIOD)
    PRIMARY KEY (
        student_id,
        course_code,
        academic_year,
        semester_number,
        class_date,
        period_number,
        batch
    ),

    -- FOREIGN KEYS
    FOREIGN KEY (student_id)
        REFERENCES students(student_id),

    FOREIGN KEY (course_code)
        REFERENCES courses(course_code),

    FOREIGN KEY (marked_by)
        REFERENCES faculty(faculty_id),

    FOREIGN KEY (updated_by)
        REFERENCES faculty(faculty_id),

    FOREIGN KEY (academic_year, semester_number)
        REFERENCES academic_periods(academic_year, semester_number),

    FOREIGN KEY (
        course_code,
        semester_number,
        academic_year,
        class_date,
        period_number,
        batch
    )
    REFERENCES class_timetable (
        course_code,
        semester_number,
        academic_year,
        class_date,
        period_number,
        batch
    )
);


CREATE TABLE student_curricular_activities (
    student_id VARCHAR(20) NOT NULL,
    faculty_id VARCHAR(20) NOT NULL,

    activity_category ENUM(
        'Co-Curricular',
        'Extra-Curricular'
    ) NOT NULL,

    event_level ENUM(
        'Intra-College',
        'Inter-College',
        'State',
        'National'
    ) NOT NULL,

    event_name VARCHAR(150) NOT NULL,
    event_date DATE NOT NULL,
    place VARCHAR(100) NOT NULL,

    status ENUM(
        'Pending',
        'Approved',
        'Rejected',
        'Completed'
    ) DEFAULT 'Pending',

    faculty_remarks TEXT,   -- ✅ added here

    certificate_type VARCHAR(30),

    certificate_file VARCHAR(255),
    certificate_uploaded_at DATETIME,

    requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    faculty_action_date DATETIME,

    PRIMARY KEY (
        student_id,
        event_name,
        event_date
    ),

    FOREIGN KEY (student_id) REFERENCES students(student_id),
    FOREIGN KEY (faculty_id) REFERENCES faculty(faculty_id)
);


CREATE TABLE student_centric_learning (

    -- STUDENT & FACULTY
    student_id VARCHAR(20) NOT NULL,
    faculty_id VARCHAR(20) NOT NULL,      -- approving faculty

    -- ACADEMIC CONTEXT
    academic_year VARCHAR(9) NOT NULL,    -- e.g. 2024-2025
    semester_number INT NOT NULL CHECK (semester_number BETWEEN 1 AND 6),

    -- ACTIVITY DETAILS
    activity_type VARCHAR(50) NOT NULL,   -- Course / Workshop / Internship
    activity_title VARCHAR(150) NOT NULL,
    organizer VARCHAR(150) NOT NULL,      -- NPTEL / Industry / College
    learning_source VARCHAR(100),

    event_level ENUM(
        'Intra-College',
        'Inter-College',
        'State',
        'National',
        'International'
    ),

    mode ENUM(
        'Online',
        'Offline',
        'Hybrid'
    ) NOT NULL,

    start_date DATE NOT NULL,
    end_date DATE NOT NULL,

    place VARCHAR(100),

    -- APPROVAL STATUS
    status ENUM(
        'Requested',
        'Approved',
        'Rejected',
        'Completed'
    ) DEFAULT 'Requested',

    faculty_remarks TEXT,
    faculty_action_date DATETIME,

    -- CERTIFICATE MANAGEMENT (CONTROLLED)
    certificate_status ENUM(
        'Not Uploaded',
        'Uploaded',
        'Verified',
        'Rejected'
    ) DEFAULT 'Not Uploaded',

    certificate_file VARCHAR(255),
    certificate_file_type ENUM('PDF','JPG','PNG'),
    certificate_uploaded_at DATETIME,

    -- VERIFICATION & LOCK
    verified_by VARCHAR(20),
    verified_at DATETIME,
    certificate_locked ENUM('Yes','No') DEFAULT 'No',

    -- OPTIONAL ACADEMIC VALUE
    credits INT,
    points INT,

    -- AUDIT
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    -- PRIMARY KEY
    PRIMARY KEY (
        student_id,
        activity_title,
        start_date
    ),

    -- FOREIGN KEYS
    FOREIGN KEY (student_id) REFERENCES students(student_id),
    FOREIGN KEY (faculty_id) REFERENCES faculty(faculty_id),
    FOREIGN KEY (verified_by) REFERENCES faculty(faculty_id),

    -- VALIDATION RULES
    CHECK (start_date <= end_date),

    CHECK (
        (status <> 'Approved' AND certificate_file IS NULL)
        OR
        (status = 'Approved')
    )
);


CREATE TABLE college_schedule_planning (

    -- TYPE OF ACTIVITY
    schedule_type ENUM(
        'College Event',
        'Student Event',
        'Workshop',
        'Seminar',
        'Guest Lecture',
        'Monitoring Meeting'
    ) NOT NULL,

    -- TITLE
    title VARCHAR(150) NOT NULL,

    -- CATEGORY
    category ENUM(
        'Technical',
        'Cultural',
        'Sports',
        'Social',
        'Academic',
        'Administrative'
    ),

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

    -- ORGANIZER / RESOURCE PERSON
    organizer VARCHAR(150),
    resource_person VARCHAR(150),

    -- SCHEDULE DETAILS
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,

    start_time TIME,
    end_time TIME,

    venue VARCHAR(100),
    mode ENUM('Online','Offline','Hybrid') NOT NULL,

    -- STATUS (SIMPLIFIED & CORRECT)
    status ENUM(
        'Planned',
        'Scheduled',
        'Completed',
        'Cancelled',
        'Not Conducted'
    ) DEFAULT 'Planned',

    -- POST-ACTIVITY DETAILS
    discussion_summary TEXT,
    action_points TEXT,
    follow_up_required ENUM('Yes','No') DEFAULT 'No',
    follow_up_date DATE,

    -- FACULTY
    scheduled_by_faculty_id VARCHAR(20) NOT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    -- COMPOSITE PRIMARY KEY
    PRIMARY KEY (
        schedule_type,
        title,
        start_date,
        start_time,
        venue
    ),

    -- FOREIGN KEYS
    FOREIGN KEY (student_id) REFERENCES students(student_id),
    FOREIGN KEY (course_code) REFERENCES courses(course_code),
    FOREIGN KEY (scheduled_by_faculty_id) REFERENCES faculty(faculty_id),

    -- VALIDATIONS
    CHECK (start_date <= end_date),
    CHECK (start_time IS NULL OR end_time IS NULL OR start_time < end_time),
    CHECK (
        (scope = 'Individual Student' AND student_id IS NOT NULL AND course_code IS NULL)
        OR
        (scope = 'Specific Course' AND course_code IS NOT NULL AND student_id IS NULL)
        OR
        (scope = 'All Courses' AND student_id IS NULL AND course_code IS NULL)
    )
);
