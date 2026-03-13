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
