-- EduLearn LMS Database Schema
CREATE DATABASE IF NOT EXISTS edulearn CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE edulearn;

-- Admins table
CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL,
  avatar VARCHAR(255) DEFAULT 'default.png',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Students table  
CREATE TABLE IF NOT EXISTS students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id VARCHAR(20) UNIQUE NOT NULL,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL,
  phone VARCHAR(20),
  avatar VARCHAR(255) DEFAULT 'default.png',
  address TEXT,
  dob DATE,
  gender ENUM('Male','Female','Other'),
  status ENUM('active','inactive') DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Courses table
CREATE TABLE IF NOT EXISTS courses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_code VARCHAR(20) UNIQUE NOT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT,
  instructor VARCHAR(100),
  credits INT DEFAULT 3,
  duration VARCHAR(50),
  thumbnail VARCHAR(255) DEFAULT 'default-course.jpg',
  status ENUM('active','inactive') DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Enrollments table
CREATE TABLE IF NOT EXISTS enrollments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  course_id INT NOT NULL,
  enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  progress INT DEFAULT 0,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  UNIQUE KEY unique_enrollment (student_id, course_id)
);

-- Materials table
CREATE TABLE IF NOT EXISTS materials (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT,
  file_name VARCHAR(255) NOT NULL,
  file_type VARCHAR(50),
  file_size INT,
  uploaded_by INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- Assignments table
CREATE TABLE IF NOT EXISTS assignments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT,
  due_date DATETIME NOT NULL,
  max_marks INT DEFAULT 100,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- Assignment Submissions table
CREATE TABLE IF NOT EXISTS assignment_submissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  assignment_id INT NOT NULL,
  student_id INT NOT NULL,
  file_name VARCHAR(255),
  text_answer TEXT,
  submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  marks_obtained INT DEFAULT NULL,
  feedback TEXT,
  status ENUM('submitted','graded','late') DEFAULT 'submitted',
  FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  UNIQUE KEY unique_submission (assignment_id, student_id)
);

-- Quizzes table
CREATE TABLE IF NOT EXISTS quizzes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT,
  time_limit INT DEFAULT 30 COMMENT 'in minutes',
  total_marks INT DEFAULT 100,
  passing_marks INT DEFAULT 40,
  status ENUM('active','inactive') DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- Quiz Questions table
CREATE TABLE IF NOT EXISTS quiz_questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  quiz_id INT NOT NULL,
  question TEXT NOT NULL,
  marks INT DEFAULT 1,
  FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
);

-- Quiz Options table
CREATE TABLE IF NOT EXISTS quiz_options (
  id INT AUTO_INCREMENT PRIMARY KEY,
  question_id INT NOT NULL,
  option_text VARCHAR(500) NOT NULL,
  is_correct TINYINT(1) DEFAULT 0,
  FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE
);

-- Quiz Attempts table
CREATE TABLE IF NOT EXISTS quiz_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  quiz_id INT NOT NULL,
  student_id INT NOT NULL,
  score INT DEFAULT 0,
  total_questions INT DEFAULT 0,
  correct_answers INT DEFAULT 0,
  attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  time_taken INT COMMENT 'seconds',
  FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- Attendance table
CREATE TABLE IF NOT EXISTS attendance (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  course_id INT NOT NULL,
  date DATE NOT NULL,
  status ENUM('present','absent','late') DEFAULT 'present',
  marked_by INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  UNIQUE KEY unique_attendance (student_id, course_id, date)
);

-- Results table
CREATE TABLE IF NOT EXISTS results (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  course_id INT NOT NULL,
  exam_type VARCHAR(50) DEFAULT 'Final',
  marks_obtained DECIMAL(5,2),
  total_marks DECIMAL(5,2) DEFAULT 100,
  grade VARCHAR(5),
  remarks TEXT,
  result_date DATE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- Notifications table
CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT DEFAULT NULL COMMENT 'NULL means broadcast to all',
  title VARCHAR(200) NOT NULL,
  message TEXT NOT NULL,
  type ENUM('info','success','warning','danger') DEFAULT 'info',
  is_read TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- Live Lectures table
CREATE TABLE IF NOT EXISTS live_lectures (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  topic VARCHAR(200) NOT NULL,
  faculty_name VARCHAR(100) NOT NULL,
  scheduled_at DATETIME NOT NULL,
  duration_mins INT DEFAULT 60,
  platform VARCHAR(50) DEFAULT 'Google Meet',
  meeting_link VARCHAR(500) NOT NULL,
  status ENUM('upcoming', 'live', 'completed') DEFAULT 'upcoming',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- Recorded Lectures table
CREATE TABLE IF NOT EXISTS recorded_lectures (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT,
  faculty_name VARCHAR(100) NOT NULL,
  video_url VARCHAR(500) NOT NULL,
  duration VARCHAR(50) DEFAULT '45 mins',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- SEED DATA
-- Admin (password: admin123)
INSERT INTO admins (name, email, password) VALUES 
('Admin User', 'admin@edulearn.com', '$2y$10$G/3idRjQgr7FJolE8w8D9.rSIKzhz1PAjwsDroR6nRJ9xfaroQWWy');

-- Courses
INSERT INTO courses (course_code, title, description, instructor, credits, duration) VALUES
('CS101', 'Introduction to Computer Science', 'Fundamentals of computing, algorithms, and programming concepts.', 'Dr. John Smith', 3, '16 Weeks'),
('MATH201', 'Advanced Mathematics', 'Calculus, linear algebra, and statistical analysis.', 'Prof. Sarah Wilson', 4, '16 Weeks'),
('PHY101', 'Physics Fundamentals', 'Mechanics, thermodynamics, and electromagnetism.', 'Dr. Michael Brown', 3, '16 Weeks'),
('ENG101', 'English Communication', 'Written and oral communication skills for professionals.', 'Ms. Emily Davis', 2, '12 Weeks'),
('WEB301', 'Web Development', 'HTML, CSS, JavaScript, PHP, and MySQL for full-stack development.', 'Mr. Alex Johnson', 4, '20 Weeks');

-- Students (password for all: student123)
INSERT INTO students (student_id, name, email, password, phone, gender) VALUES
('STU001', 'Rahul Sharma', 'rahul@student.com', '$2y$10$DY6wNheQwsi2Q0zR3BZ0xet/jXtG3Nzm6rbBdK490X/3gkGx8f/lK', '9876543210', 'Male'),
('STU002', 'Priya Patel', 'priya@student.com', '$2y$10$DY6wNheQwsi2Q0zR3BZ0xet/jXtG3Nzm6rbBdK490X/3gkGx8f/lK', '9876543211', 'Female'),
('STU003', 'Arjun Singh', 'arjun@student.com', '$2y$10$DY6wNheQwsi2Q0zR3BZ0xet/jXtG3Nzm6rbBdK490X/3gkGx8f/lK', '9876543212', 'Male');

-- Enrollments
INSERT INTO enrollments (student_id, course_id, progress) VALUES
(1, 1, 65), (1, 2, 45), (1, 5, 80),
(2, 1, 70), (2, 3, 55), (2, 4, 90),
(3, 2, 30), (3, 5, 60);

-- Assignments
INSERT INTO assignments (course_id, title, description, due_date, max_marks) VALUES
(1, 'Algorithm Analysis Report', 'Write a 5-page report analyzing time and space complexity of common algorithms.', DATE_ADD(NOW(), INTERVAL 7 DAY), 100),
(5, 'Portfolio Website', 'Build a personal portfolio website using HTML, CSS, and JavaScript.', DATE_ADD(NOW(), INTERVAL 14 DAY), 100),
(2, 'Calculus Problem Set', 'Solve the given set of integration and differentiation problems.', DATE_ADD(NOW(), INTERVAL 3 DAY), 50);

-- Quizzes
INSERT INTO quizzes (course_id, title, description, time_limit, total_marks, passing_marks) VALUES
(1, 'CS101 Midterm Quiz', 'Test your knowledge of algorithms and data structures.', 30, 50, 20),
(5, 'Web Dev Basics Quiz', 'HTML, CSS, JavaScript fundamentals quiz.', 20, 40, 16);

-- Quiz Questions for Quiz 1
INSERT INTO quiz_questions (quiz_id, question, marks) VALUES
(1, 'What is the time complexity of Binary Search?', 1),
(1, 'Which data structure uses LIFO principle?', 1),
(1, 'What does CPU stand for?', 1),
(1, 'Which sorting algorithm has the best average-case complexity?', 1),
(1, 'What is recursion?', 1);

-- Quiz Options
INSERT INTO quiz_options (question_id, option_text, is_correct) VALUES
(1, 'O(n)', 0), (1, 'O(log n)', 1), (1, 'O(n²)', 0), (1, 'O(1)', 0),
(2, 'Queue', 0), (2, 'Stack', 1), (2, 'Array', 0), (2, 'Tree', 0),
(3, 'Central Processing Unit', 1), (3, 'Computer Processing Unit', 0), (3, 'Core Processing Unit', 0), (3, 'Control Processing Unit', 0),
(4, 'Bubble Sort', 0), (4, 'Merge Sort', 1), (4, 'Selection Sort', 0), (4, 'Insertion Sort', 0),
(5, 'A loop structure', 0), (5, 'A function calling itself', 1), (5, 'A variable type', 0), (5, 'A conditional statement', 0);

-- Attendance (last 7 days)
INSERT INTO attendance (student_id, course_id, date, status) VALUES
(1, 1, CURDATE(), 'present'),
(1, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'present'),
(1, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'absent'),
(1, 1, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'present'),
(1, 1, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'present'),
(2, 1, CURDATE(), 'present'),
(2, 3, CURDATE(), 'present');

-- Results
INSERT INTO results (student_id, course_id, exam_type, marks_obtained, total_marks, grade, result_date) VALUES
(1, 1, 'Mid-Term', 78, 100, 'B+', CURDATE()),
(1, 2, 'Mid-Term', 85, 100, 'A', CURDATE()),
(2, 1, 'Mid-Term', 92, 100, 'A+', CURDATE()),
(2, 3, 'Mid-Term', 70, 100, 'B', CURDATE());

-- Notifications
INSERT INTO notifications (student_id, title, message, type) VALUES
(NULL, 'Welcome to EduLearn!', 'Welcome to the EduLearn platform. Start exploring your courses today!', 'success'),
(NULL, 'Assignment Reminder', 'Algorithm Analysis Report is due in 7 days. Submit on time!', 'warning'),
(1, 'Quiz Available', 'CS101 Midterm Quiz is now available. Good luck!', 'info'),
(2, 'Grade Published', 'Your Physics mid-term results have been published.', 'success');

-- Live Lectures Seed
INSERT INTO live_lectures (course_id, topic, faculty_name, scheduled_at, duration_mins, platform, meeting_link, status) VALUES
(5, 'Full-Stack PHP & MySQL Architecture', 'Mr. Alex Johnson', NOW(), 60, 'Google Meet', 'https://meet.google.com/abc-defg-hij', 'live'),
(1, 'Data Structures & Trees Deep Dive', 'Dr. John Smith', DATE_ADD(NOW(), INTERVAL 1 DAY), 90, 'Zoom', 'https://zoom.us/j/123456789', 'upcoming');

-- Recorded Lectures Seed
INSERT INTO recorded_lectures (course_id, title, description, faculty_name, video_url, duration) VALUES
(5, 'HTML5 & CSS3 Flexbox Masterclass', 'Complete breakdown of modern responsive CSS layouts and flex properties.', 'Mr. Alex Johnson', 'https://www.youtube.com/embed/gQojMIhELvM', '45 mins'),
(1, 'Binary Search Trees & Complexity', 'Understanding BST operations, insertion, deletion, and big-O analysis.', 'Dr. John Smith', 'https://www.youtube.com/embed/f55qeLUJ_5k', '50 mins');
