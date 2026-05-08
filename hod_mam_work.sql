INSERT INTO students (
    student_id, student_name, dob, mother_tongue, gender,
    religion, community, caste,
    aadhar_no, umis_no, emis_no,
    blood_group, phone, email, address,
    course_code, date_of_joining, batch_year, reg_no,
    current_year, current_semester
) VALUES
('STU20241052001','Nirmal Prasath B','2005-01-01','Tamil','Male','Hindu','BC','NA','900000000011','UMIS1052011','EMIS1052011','O+','9000000001','cse01@mail.com','TN','1052','2024-06-01','2024-2027',24502726,2,3),
('STU20241052002','Sivesh M','2005-01-02','Tamil','Male','Hindu','BC','NA','900000000012','UMIS1052012','EMIS1052012','O+','9000000002','cse02@mail.com','TN','1052','2024-06-01','2024-2027',24502738,2,3),
('STU20241052003','Adeshvarun M','2005-01-03','Tamil','Female','Hindu','BC','NA','900000000013','UMIS1052013','EMIS1052013','B+','9000000003','cse03@mail.com','TN','1052','2024-06-01','2024-2027',25502425,2,3),
('STU20241052004','Bharathi S','2005-01-04','Tamil','Male','Hindu','BC','NA','900000000014','UMIS1052014','EMIS1052014','A+','9000000004','cse04@mail.com','TN','1052','2024-06-01','2024-2027',25502426,2,3),
('STU20241052005','Dhakshina R','2005-01-05','Tamil','Female','Hindu','BC','NA','900000000015','UMIS1052015','EMIS1052015','O+','9000000005','cse05@mail.com','TN','1052','2024-06-01','2024-2027',25502427,2,3),
('STU20241052006','Dharnish S R','2005-01-06','Tamil','Male','Hindu','BC','NA','900000000016','UMIS1052016','EMIS1052016','B+','9000000006','cse06@mail.com','TN','1052','2024-06-01','2024-2027',25502429,2,3),
('STU20241052007','Dhileep Kumar S','2005-01-07','Tamil','Female','Hindu','BC','NA','900000000017','UMIS1052017','EMIS1052017','A+','9000000007','cse07@mail.com','TN','1052','2024-06-01','2024-2027',25502430,2,3),
('STU20241052008','Dhivagar Y','2005-01-08','Tamil','Male','Hindu','BC','NA','900000000018','UMIS1052018','EMIS1052018','O+','9000000008','cse08@mail.com','TN','1052','2024-06-01','2024-2027',25502431,2,3),
('STU20241052009','Diwahar C','2005-01-09','Tamil','Female','Hindu','BC','NA','900000000019','UMIS1052019','EMIS1052019','B+','9000000009','cse09@mail.com','TN','1052','2024-06-01','2024-2027',25502432,2,3),
('STU20241052010','Diwaher S','2005-01-10','Tamil','Male','Hindu','BC','NA','900000000020','UMIS1052020','EMIS1052020','A+','9000000010','cse10@mail.com','TN','1052','2024-06-01','2024-2027',25502433,2,3);


INSERT INTO academic_periods (
    academic_year,
    semester_number,
    study_year,
    semester_type,
    start_date,
    end_date
) VALUES
('2025-2026', 3, 2, 'Odd',  '2025-06-09', '2025-10-03');


INSERT INTO faculty (
    faculty_id,
    first_name,
    last_name,
    email,
    phone,
    course_code,
    designation,
    qualification,
    specialization,
    date_of_joining,
    pan_id,
    aadhar_id,
    profile_photo,
    status
) VALUES
-- COMPUTER ENGINEERING
('FAC1052C07','Anusuya','K','anusuya.cse@college.edu','9005000007','1052',
 'Lecturer','B.E','Python','2016-06-05','ABCDE5234G','555566667783',
 'photos/fac1052c07.jpg','active');

 INSERT INTO users (
    reference_id,
    password,
    user_type
)
VALUES
('STU20241052001', 'student123', 'Student'),
('STU20241052002', 'student123', 'Student'),
('STU20241052003', 'student123', 'Student'),
('STU20241052004', 'student123', 'Student'),
('STU20241052005', 'student123', 'Student'),
('STU20241052006', 'student123', 'Student'),
('STU20241052007', 'student123', 'Student'),
('STU20241052008', 'student123', 'Student'),
('STU20241052009', 'student123', 'Student'),
('STU20241052010', 'student123', 'Student');

INSERT INTO users (
    reference_id,
    password,
    user_type
)
VALUES
('FAC1052C07', 'faculty123', 'Faculty');

CREATE TABLE academic_periods (
    academic_year VARCHAR(9) NOT NULL,   -- 2023-2024
    semester_number INT NOT NULL CHECK (semester_number BETWEEN 1 AND 6),         -- 1 to 6
    study_year INT NOT NULL,              -- 1,2,3
    semester_type ENUM('Odd','Even') NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,

    PRIMARY KEY (academic_year, semester_number)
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


