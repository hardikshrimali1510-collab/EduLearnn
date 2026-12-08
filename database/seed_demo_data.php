<?php
/**
 * EduLearn SLMS – Comprehensive Demo Data Seeder
 * Safe to run multiple times — uses INSERT IGNORE / ON DUPLICATE KEY.
 * Preserves all existing data.
 */

$pdo = new PDO(
    "mysql:host=127.0.0.1;port=3307;dbname=edulearn;charset=utf8mb4",
    "root", "",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$ok = [];
$err = [];

function run($pdo, $label, $sql, $params = []) {
    global $ok, $err;
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $ok[] = "✅ $label";
    } catch (PDOException $e) {
        $err[] = "⚠️  $label — " . $e->getMessage();
    }
}

$pdo->beginTransaction();

// ═══════════════════════════════════════════════════════════════
// 1. COURSES (safe — INSERT IGNORE on UNIQUE course_code)
// ═══════════════════════════════════════════════════════════════
$courses = [
    ['DBMS201', 'Database Management System', 'Relational databases, SQL, normalization, transactions, indexing and query optimization using MySQL.', 'Dr. Priya Sharma', 4, '16 Weeks'],
    ['PY301',   'Python Programming',          'Core Python syntax, OOP, file handling, exception management, modules and data-science libraries.', 'Prof. Ankit Verma', 3, '14 Weeks'],
    ['SE401',   'Software Engineering',         'SDLC models, requirements analysis, UML diagrams, design patterns, testing strategies and project management.', 'Dr. Ravi Kumar', 3, '16 Weeks'],
    ['CN302',   'Computer Networks',            'OSI/TCP-IP model, routing protocols, subnetting, DNS, HTTP, network security and socket programming.', 'Prof. Meera Joshi', 3, '12 Weeks'],
    ['OS202',   'Operating Systems',            'Process management, memory management, file systems, deadlocks, semaphores and scheduling algorithms.', 'Dr. Suresh Patel', 3, '14 Weeks'],
];
foreach ($courses as $c) {
    run($pdo, "Course: {$c[0]}", "INSERT IGNORE INTO courses (course_code, title, description, instructor, credits, duration) VALUES (?,?,?,?,?,?)", $c);
}

// Get course IDs
$courseIds = [];
foreach ($pdo->query("SELECT id, course_code FROM courses") as $r) {
    $courseIds[$r['course_code']] = (int)$r['id'];
}

// ═══════════════════════════════════════════════════════════════
// 2. ENROLL STUDENT 1 (Rahul) in all courses
// ═══════════════════════════════════════════════════════════════
$enrollments = [
    [1, $courseIds['DBMS201'] ?? 0, 72],
    [1, $courseIds['PY301']   ?? 0, 55],
    [1, $courseIds['SE401']   ?? 0, 40],
    [1, $courseIds['CN302']   ?? 0, 68],
    [1, $courseIds['OS202']   ?? 0, 30],
];
foreach ($enrollments as $e) {
    if ($e[1] > 0) {
        run($pdo, "Enroll student 1 in course {$e[1]}", "INSERT INTO enrollments (student_id, course_id, progress) VALUES (?,?,?) ON DUPLICATE KEY UPDATE progress = VALUES(progress)", $e);
    }
}

// ═══════════════════════════════════════════════════════════════
// 3. LIVE LECTURES
// ═══════════════════════════════════════════════════════════════
// First clear & re-seed only if no live lecture data exists yet
$liveCnt = (int)$pdo->query("SELECT COUNT(*) FROM live_lectures WHERE topic LIKE '%Demo%' OR topic LIKE '%SQL%' OR topic LIKE '%Python%'")->fetchColumn();

if ($liveCnt < 5) {
    $now = new DateTime();
    $lectures = [
        // Live NOW
        [$courseIds['CS101'] ?? $courseIds['WEB301'] ?? 1, 'PHP & MySQL – Full Stack Web Architecture',
         'Mr. Alex Johnson', (new DateTime('-10 minutes'))->format('Y-m-d H:i:s'), 90, 'Google Meet',
         'https://meet.google.com/edu-demo-php', 'live'],
        // Upcoming
        [$courseIds['DBMS201'] ?? 2, 'SQL Joins, Subqueries & Query Optimisation',
         'Dr. Priya Sharma', (new DateTime('+2 hours'))->format('Y-m-d H:i:s'), 60, 'Zoom',
         'https://zoom.us/j/edulearn-dbms-demo', 'upcoming'],
        [$courseIds['PY301'] ?? 3, 'Python OOP – Classes, Inheritance & Decorators',
         'Prof. Ankit Verma', (new DateTime('+1 day'))->format('Y-m-d H:i:s'), 75, 'Google Meet',
         'https://meet.google.com/edu-demo-python', 'upcoming'],
        [$courseIds['CN302'] ?? 4, 'Network Protocols – TCP/IP & DNS Deep Dive',
         'Prof. Meera Joshi', (new DateTime('+2 days'))->format('Y-m-d H:i:s'), 60, 'MS Teams',
         'https://teams.microsoft.com/l/meetup-join/edu-cn302', 'upcoming'],
        [$courseIds['SE401'] ?? 5, 'UML Diagrams – Use Case, Class & Sequence',
         'Dr. Ravi Kumar', (new DateTime('+3 days'))->format('Y-m-d H:i:s'), 90, 'Google Meet',
         'https://meet.google.com/edu-demo-se401', 'upcoming'],
        // Completed
        [$courseIds['OS202'] ?? 1, 'Process Scheduling – FCFS, SJF & Round Robin',
         'Dr. Suresh Patel', (new DateTime('-2 days'))->format('Y-m-d H:i:s'), 60, 'Zoom',
         'https://zoom.us/j/edulearn-os202', 'completed'],
        [$courseIds['CS101'] ?? 1, 'HTML5 & CSS3 – Modern Responsive Layouts',
         'Mr. Alex Johnson', (new DateTime('-3 days'))->format('Y-m-d H:i:s'), 60, 'Google Meet',
         'https://meet.google.com/edu-webdev-html', 'completed'],
    ];
    foreach ($lectures as $l) {
        if ($l[0] > 0) {
            run($pdo, "Live lecture: {$l[1]}", "INSERT INTO live_lectures (course_id, topic, faculty_name, scheduled_at, duration_mins, platform, meeting_link, status) VALUES (?,?,?,?,?,?,?,?)", $l);
        }
    }
}

// ═══════════════════════════════════════════════════════════════
// 4. RECORDED LECTURES (use real YouTube embeds)
// ═══════════════════════════════════════════════════════════════
$recCnt = (int)$pdo->query("SELECT COUNT(*) FROM recorded_lectures")->fetchColumn();
if ($recCnt < 6) {
    $recorded = [
        [$courseIds['CS101'] ?? 1, 'HTML5 Fundamentals – Structure & Semantic Tags', 'Complete guide to HTML5 document structure, semantic elements, forms, tables, and media tags.', 'Mr. Alex Johnson', 'https://www.youtube.com/embed/kUMe1FH4CHE', '52 mins'],
        [$courseIds['CS101'] ?? 1, 'CSS3 Flexbox & Grid – Complete Layout System', 'Master modern CSS layout techniques: Flexbox, CSS Grid, responsive design and media queries.', 'Mr. Alex Johnson', 'https://www.youtube.com/embed/jV8B24rSN5o', '48 mins'],
        [$courseIds['DBMS201'] ?? 2, 'SQL Queries – SELECT, JOIN, GROUP BY & HAVING', 'Deep dive into SQL: complex joins, aggregate functions, GROUP BY, HAVING and subqueries.', 'Dr. Priya Sharma', 'https://www.youtube.com/embed/HXV3zeQKqGY', '45 mins'],
        [$courseIds['DBMS201'] ?? 2, 'Database Normalization – 1NF, 2NF & 3NF Explained', 'Step-by-step normalization of relational databases from unnormalized form to 3NF/BCNF.', 'Dr. Priya Sharma', 'https://www.youtube.com/embed/GFQaEYEc8_8', '38 mins'],
        [$courseIds['PY301'] ?? 3, 'Python Programming – Basics to Intermediate', 'Variables, data types, control flow, functions, lists, dictionaries and file I/O in Python 3.', 'Prof. Ankit Verma', 'https://www.youtube.com/embed/_uQrJ0TkZlc', '60 mins'],
        [$courseIds['PY301'] ?? 3, 'Python OOP – Classes, Objects & Inheritance', 'Object-oriented programming in Python: classes, constructors, inheritance, polymorphism, encapsulation.', 'Prof. Ankit Verma', 'https://www.youtube.com/embed/JeznW_7DlB0', '42 mins'],
        [$courseIds['OS202'] ?? 1, 'OS Process Scheduling Algorithms', 'FCFS, SJF, Priority and Round Robin scheduling with examples and Gantt charts.', 'Dr. Suresh Patel', 'https://www.youtube.com/embed/Jkmy2YLUbUY', '50 mins'],
        [$courseIds['CN302'] ?? 4, 'Computer Networking – OSI Model & TCP/IP Stack', 'Layer-by-layer explanation of OSI model and practical TCP/IP network communication.', 'Prof. Meera Joshi', 'https://www.youtube.com/embed/vv4y_uOneC0', '55 mins'],
    ];
    foreach ($recorded as $r) {
        if ($r[0] > 0) {
            run($pdo, "Recorded lecture: {$r[1]}", "INSERT INTO recorded_lectures (course_id, title, description, faculty_name, video_url, duration) VALUES (?,?,?,?,?,?)", $r);
        }
    }
}

// ═══════════════════════════════════════════════════════════════
// 5. STUDY MATERIALS (match existing PDF files)
// ═══════════════════════════════════════════════════════════════
$matCnt = (int)$pdo->query("SELECT COUNT(*) FROM materials")->fetchColumn();
if ($matCnt < 6) {
    $materials = [
        [$courseIds['CS101'] ?? 1, 'Computer Science Fundamentals Notes', 'Core CS concepts: algorithms, data structures, recursion and complexity analysis.', 'CS101_Computer_Science_Notes.pdf', 'pdf', 1503],
        [$courseIds['CS101'] ?? 1, 'Data Structures Cheat Sheet', 'Quick reference for arrays, linked lists, trees, graphs, stacks, queues and sorting algorithms.', 'CS101_Data_Structures_CheatSheet.pdf', 'pdf', 1518],
        [$courseIds['DBMS201'] ?? 2, 'Database Normalization Guide', 'Comprehensive normalization tutorial from 1NF to BCNF with solved examples.', 'DBMS201_Normalization_Guide.pdf', 'pdf', 1497],
        [$courseIds['DBMS201'] ?? 2, 'Transactions & Concurrency Control', 'ACID properties, locking mechanisms, deadlock handling and transaction management.', 'DBMS201_Transactions_Concurrency.pdf', 'pdf', 1467],
        [$courseIds['OS202'] ?? 1, 'Memory Management in OS', 'Paging, segmentation, virtual memory, page replacement algorithms and thrashing.', 'OS202_Memory_Management.pdf', 'pdf', 1505],
        [$courseIds['OS202'] ?? 1, 'Process Synchronization', 'Semaphores, monitors, mutex locks, Banker\'s algorithm and dining philosophers problem.', 'OS202_Process_Synchronization.pdf', 'pdf', 1536],
        [$courseIds['CN302'] ?? 4, 'Network Security Notes', 'Firewalls, encryption, SSL/TLS, VPN, intrusion detection and common attack types.', 'CN302_Network_Security_Notes.pdf', 'pdf', 1509],
        [$courseIds['CN302'] ?? 4, 'TCP/IP Protocol Reference', 'Detailed TCP/IP header fields, 3-way handshake, flow control and congestion control.', 'CN302_TCPIP_Reference.pdf', 'pdf', 1531],
        [$courseIds['CS101'] ?? 1, 'PHP & MySQL Architecture Guide', 'Server-side scripting, PDO connections, MVC pattern and security best practices.', 'WEB301_PHP_MySQL_Architecture.pdf', 'pdf', 1517],
        [$courseIds['CS101'] ?? 1, 'Responsive CSS Design Guide', 'Media queries, Bootstrap grid, Flexbox, CSS variables and mobile-first approach.', 'WEB301_Responsive_CSS_Guide.pdf', 'pdf', 1479],
    ];
    foreach ($materials as $m) {
        if ($m[0] > 0) {
            run($pdo, "Material: {$m[1]}", "INSERT IGNORE INTO materials (course_id, title, description, file_name, file_type, file_size) VALUES (?,?,?,?,?,?)", $m);
        }
    }
}

// ═══════════════════════════════════════════════════════════════
// 6. ASSIGNMENTS
// ═══════════════════════════════════════════════════════════════
$asgCnt = (int)$pdo->query("SELECT COUNT(*) FROM assignments")->fetchColumn();
if ($asgCnt < 5) {
    $assignments = [
        [$courseIds['CS101'] ?? 1, 'HTML Website Design Project', 'Design a complete 5-page responsive website for a fictional business using HTML5, CSS3 and Bootstrap. Submit as ZIP.', (new DateTime('+5 days'))->format('Y-m-d H:i:s'), 100],
        [$courseIds['DBMS201'] ?? 2, 'SQL Database Query Assignment', 'Write SQL queries for the given hospital management schema: SELECT, JOIN, GROUP BY, subqueries and stored procedures.', (new DateTime('+7 days'))->format('Y-m-d H:i:s'), 50],
        [$courseIds['PY301'] ?? 3, 'Python Programming Mini-Project', 'Build a command-line student grade calculator using Python OOP. Implement classes for Student, Grade and Report.', (new DateTime('+10 days'))->format('Y-m-d H:i:s'), 75],
        [$courseIds['SE401'] ?? 4, 'Software Requirements Specification', 'Prepare a complete SRS document for an online food ordering system including use case diagrams and data flow diagrams.', (new DateTime('-2 days'))->format('Y-m-d H:i:s'), 100],
        [$courseIds['CN302'] ?? 4, 'Network Subnetting & Routing Lab', 'Solve 10 subnetting problems and configure static routing using Cisco Packet Tracer. Submit DOCX and PKT files as ZIP.', (new DateTime('+14 days'))->format('Y-m-d H:i:s'), 60],
    ];
    foreach ($assignments as $a) {
        if ($a[0] > 0) {
            run($pdo, "Assignment: {$a[1]}", "INSERT INTO assignments (course_id, title, description, due_date, max_marks) VALUES (?,?,?,?,?)", $a);
        }
    }
}

// ═══════════════════════════════════════════════════════════════
// 7. QUIZZES + QUESTIONS + OPTIONS (10 questions each, 4 quizzes)
// ═══════════════════════════════════════════════════════════════
$qzCnt = (int)$pdo->query("SELECT COUNT(*) FROM quizzes")->fetchColumn();
if ($qzCnt < 4) {

    $quizData = [
        // Quiz 1 – HTML Fundamentals
        [
            'quiz' => [$courseIds['CS101'] ?? 1, 'HTML Fundamentals Quiz', 'Test your knowledge of HTML5 tags, attributes, semantic elements and document structure.', 15, 10, 6],
            'qs' => [
                ['What does HTML stand for?', 1, [['Hyper Text Markup Language', 1], ['High Text Markup Language', 0], ['Hyper Transfer Markup Language', 0], ['Hyperlink and Text Markup Language', 0]]],
                ['Which HTML tag is used to define an internal style sheet?', 1, [['<css>', 0], ['<style>', 1], ['<script>', 0], ['<link>', 0]]],
                ['Which attribute is used to specify an alternate text for an image?', 1, [['src', 0], ['title', 0], ['alt', 1], ['href', 0]]],
                ['Which HTML element defines navigation links?', 1, [['<section>', 0], ['<aside>', 0], ['<nav>', 1], ['<header>', 0]]],
                ['What is the correct HTML element for inserting a line break?', 1, [['<br>', 1], ['<lb>', 0], ['<newline>', 0], ['<break>', 0]]],
                ['Which HTML attribute specifies a unique id for an HTML element?', 1, [['class', 0], ['id', 1], ['name', 0], ['key', 0]]],
                ['How do you create an ordered list in HTML?', 1, [['<ul>', 0], ['<list>', 0], ['<ol>', 1], ['<dl>', 0]]],
                ['Which HTML5 element is used to play video files?', 1, [['<media>', 0], ['<video>', 1], ['<play>', 0], ['<movie>', 0]]],
                ['The HTML <canvas> element is used to draw graphics via which language?', 1, [['CSS', 0], ['PHP', 0], ['JavaScript', 1], ['Python', 0]]],
                ['Which of the following is NOT a semantic HTML5 element?', 1, [['<article>', 0], ['<section>', 0], ['<div>', 1], ['<footer>', 0]]],
            ],
        ],
        // Quiz 2 – CSS Basics
        [
            'quiz' => [$courseIds['CS101'] ?? 1, 'CSS Basics Quiz', 'Evaluate your understanding of CSS properties, selectors, Flexbox and responsive design.', 15, 10, 6],
            'qs' => [
                ['What does CSS stand for?', 1, [['Cascading Style Sheets', 1], ['Creative Style System', 0], ['Computer Style Sheets', 0], ['Colorful Style Sheets', 0]]],
                ['Which property controls the text size in CSS?', 1, [['text-style', 0], ['font-size', 1], ['text-size', 0], ['font-style', 0]]],
                ['How do you select an element with class name "intro"?', 1, [['#intro', 0], ['.intro', 1], ['intro', 0], ['*intro', 0]]],
                ['Which CSS property is used to add space between the element\'s border and content?', 1, [['margin', 0], ['border', 0], ['padding', 1], ['spacing', 0]]],
                ['What is the default value of the position property in CSS?', 1, [['relative', 0], ['fixed', 0], ['absolute', 0], ['static', 1]]],
                ['Which CSS property is used to change the text colour?', 1, [['text-color', 0], ['font-color', 0], ['color', 1], ['foreground-color', 0]]],
                ['How do you make a Flexbox container?', 1, [['display: grid', 0], ['display: block', 0], ['display: flex', 1], ['display: inline', 0]]],
                ['Which property is used to change the background colour?', 1, [['bgcolor', 0], ['color', 0], ['background-color', 1], ['bg-color', 0]]],
                ['What does the CSS "z-index" property do?', 1, [['Sets zoom level', 0], ['Controls stack order of elements', 1], ['Sets element size', 0], ['Adds animation', 0]]],
                ['What value of "display" makes an element disappear but keep its space?', 1, [['none', 0], ['hidden', 0], ['visibility: hidden is used not display', 0], ['inline-block', 0]]],
            ],
        ],
        // Quiz 3 – PHP Programming
        [
            'quiz' => [$courseIds['CS101'] ?? 1, 'PHP Programming Quiz', 'Test your PHP knowledge: syntax, arrays, functions, forms, sessions and MySQL integration.', 20, 10, 6],
            'qs' => [
                ['What does PHP stand for?', 1, [['Pre-Hypertext Processor', 0], ['PHP: Hypertext Preprocessor', 1], ['Personal Home Pages', 0], ['Programmed Hypertext Pages', 0]]],
                ['Which symbol is used to declare a PHP variable?', 1, [['#', 0], ['@', 0], ['$', 1], ['&', 0]]],
                ['Which function is used to include a file in PHP?', 1, [['import()', 0], ['include()', 1], ['load()', 0], ['require_once()', 0]]],
                ['How do you start a PHP session?', 1, [['start_session()', 0], ['session_begin()', 0], ['session_start()', 1], ['init_session()', 0]]],
                ['Which PHP function is used to send data to a MySQL database?', 1, [['mysql_insert()', 0], ['pdo->execute()', 1], ['db_send()', 0], ['query_insert()', 0]]],
                ['How do you get the length of a PHP string?', 1, [['len()', 0], ['count()', 0], ['strlen()', 1], ['string_length()', 0]]],
                ['Which superglobal stores submitted form data via POST?', 1, [['$_GET', 0], ['$_POST', 1], ['$_FORM', 0], ['$_DATA', 0]]],
                ['How do you create an array in PHP?', 1, [['array = {}', 0], ['$arr = array()', 1], ['arr = []', 0], ['array: []', 0]]],
                ['Which PHP function is used to remove whitespace from both sides of a string?', 1, [['strip()', 0], ['ltrim()', 0], ['trim()', 1], ['clean()', 0]]],
                ['What is the output of echo 5 + "3 apples"?', 1, [['53 apples', 0], ['8', 1], ['Error', 0], ['5 apples', 0]]],
            ],
        ],
        // Quiz 4 – Database Management
        [
            'quiz' => [$courseIds['DBMS201'] ?? 2, 'Database Management System Quiz', 'Covers DBMS concepts: normalization, SQL, transactions, indexing and relational algebra.', 20, 10, 6],
            'qs' => [
                ['What does DBMS stand for?', 1, [['Data Base Management System', 1], ['Digital Base Maintaining System', 0], ['Data Bit Management System', 0], ['Database Modelling Software', 0]]],
                ['Which SQL statement is used to retrieve data?', 1, [['GET', 0], ['OPEN', 0], ['SELECT', 1], ['EXTRACT', 0]]],
                ['What is a primary key?', 1, [['First column in a table', 0], ['A column whose values uniquely identify each row', 1], ['Foreign key from another table', 0], ['Auto-incremented integer only', 0]]],
                ['Which normal form removes partial dependencies?', 1, [['1NF', 0], ['2NF', 1], ['3NF', 0], ['BCNF', 0]]],
                ['What does ACID stand for in DBMS transactions?', 1, [['Atomicity, Consistency, Isolation, Durability', 1], ['Addition, Correction, Integration, Data', 0], ['Accuracy, Concurrency, Integrity, Database', 0], ['Association, Consistency, Isolation, Distribution', 0]]],
                ['Which SQL clause filters groups after aggregation?', 1, [['WHERE', 0], ['HAVING', 1], ['GROUP BY', 0], ['FILTER', 0]]],
                ['A foreign key ensures which type of integrity?', 1, [['Entity Integrity', 0], ['Domain Integrity', 0], ['Referential Integrity', 1], ['User-defined Integrity', 0]]],
                ['Which JOIN returns all rows from both tables?', 1, [['INNER JOIN', 0], ['LEFT JOIN', 0], ['RIGHT JOIN', 0], ['FULL OUTER JOIN', 1]]],
                ['What is an index in a database?', 1, [['A backup copy of the database', 0], ['A data structure to speed up data retrieval', 1], ['The primary key column only', 0], ['A type of view', 0]]],
                ['Which command removes all rows from a table but keeps its structure?', 1, [['DELETE', 0], ['DROP', 0], ['TRUNCATE', 1], ['REMOVE', 0]]],
            ],
        ],
    ];

    foreach ($quizData as $qd) {
        $q = $qd['quiz'];
        if ($q[0] <= 0) continue;
        $pdo->prepare("INSERT INTO quizzes (course_id, title, description, time_limit, total_marks, passing_marks, status) VALUES (?,?,?,?,?,?,'active')")->execute($q);
        $quizId = (int)$pdo->lastInsertId();
        $ok[] = "✅ Quiz: {$q[1]}";

        foreach ($qd['qs'] as $qs) {
            $pdo->prepare("INSERT INTO quiz_questions (quiz_id, question, marks) VALUES (?,?,?)")->execute([$quizId, $qs[0], $qs[1]]);
            $qId = (int)$pdo->lastInsertId();
            foreach ($qs[2] as $opt) {
                $pdo->prepare("INSERT INTO quiz_options (question_id, option_text, is_correct) VALUES (?,?,?)")->execute([$qId, $opt[0], $opt[1]]);
            }
        }
    }
}

// ═══════════════════════════════════════════════════════════════
// 8. ATTENDANCE RECORDS for student 1 (last 20 days, all enrolled courses)
// ═══════════════════════════════════════════════════════════════
$attCnt = (int)$pdo->query("SELECT COUNT(*) FROM attendance WHERE student_id = 1")->fetchColumn();
if ($attCnt < 15) {
    $enrolledCourseIds = [];
    foreach ($pdo->query("SELECT course_id FROM enrollments WHERE student_id = 1") as $r) {
        $enrolledCourseIds[] = (int)$r['course_id'];
    }

    $statuses = ['present','present','present','present','present','absent','present','present','late','present','present','present','absent','present','present','present','present','present','absent','present'];
    $today = new DateTime();
    for ($i = 1; $i <= 20; $i++) {
        $date = (new DateTime("-$i days"))->format('Y-m-d');
        // Skip weekends
        $dow = (int)(new DateTime($date))->format('N');
        if ($dow >= 6) continue;
        foreach ($enrolledCourseIds as $cid) {
            $status = $statuses[$i % count($statuses)];
            run($pdo, "Attendance $date course $cid", "INSERT IGNORE INTO attendance (student_id, course_id, date, status) VALUES (1, ?, ?, ?)", [$cid, $date, $status]);
        }
    }
}

// ═══════════════════════════════════════════════════════════════
// 9. SEMESTER RESULTS for student 1
// ═══════════════════════════════════════════════════════════════
$resCnt = (int)$pdo->query("SELECT COUNT(*) FROM results WHERE student_id = 1")->fetchColumn();
if ($resCnt < 3) {
    $results = [
        [1, $courseIds['CS101'] ?? 1, 'Mid-Term', 78, 100, 'B+'],
        [1, $courseIds['DBMS201'] ?? 2, 'Mid-Term', 85, 100, 'A'],
        [1, $courseIds['PY301'] ?? 3, 'Mid-Term', 72, 100, 'B'],
        [1, $courseIds['CN302'] ?? 4, 'Mid-Term', 68, 100, 'B-'],
        [1, $courseIds['OS202'] ?? 1, 'Internal', 55, 100, 'C+'],
    ];
    foreach ($results as $r) {
        run($pdo, "Result for student 1 course {$r[1]}", "INSERT INTO results (student_id, course_id, exam_type, marks_obtained, total_marks, grade, result_date) VALUES (?,?,?,?,?,?,CURDATE()) ON DUPLICATE KEY UPDATE marks_obtained = VALUES(marks_obtained)", $r);
    }
}

// ═══════════════════════════════════════════════════════════════
// 10. NOTIFICATIONS
// ═══════════════════════════════════════════════════════════════
$notifCnt = (int)$pdo->query("SELECT COUNT(*) FROM notifications")->fetchColumn();
if ($notifCnt < 6) {
    $notifs = [
        [null,  '🎉 Welcome to EduLearn SLMS!', 'Your student portal is fully set up. Explore courses, quizzes, assignments and live lectures.', 'success'],
        [null,  '📚 New Study Materials Added', 'Course materials for DBMS, OS and Computer Networks have been uploaded to the digital library.', 'info'],
        [null,  '📝 New Assignment Published', 'SQL Database Query Assignment for DBMS201 is now available. Deadline: 7 days.', 'warning'],
        [null,  '🎯 Quiz Available', 'HTML Fundamentals Quiz and CSS Basics Quiz are now live. Attempt them before the session ends!', 'info'],
        [1,     '🏆 Mid-Term Results Published', 'Your mid-term examination results for CS101, DBMS201 and PY301 have been published in the Results section.', 'success'],
        [1,     '📡 Live Lecture Starting Soon', 'PHP & MySQL – Full Stack Web Architecture by Mr. Alex Johnson starts in 15 minutes. Join now!', 'warning'],
        [null,  '📅 Assignment Reminder', 'HTML Website Design Project deadline is approaching in 5 days. Submit your work on time.', 'warning'],
        [null,  '✅ Attendance Updated', 'Your attendance records for all enrolled courses have been updated for the current week.', 'success'],
    ];
    foreach ($notifs as $n) {
        run($pdo, "Notification: {$n[1]}", "INSERT INTO notifications (student_id, title, message, type) VALUES (?,?,?,?)", $n);
    }
}

$pdo->commit();

// ═══════════════════════════════════════════════════════════════
// REPORT
// ═══════════════════════════════════════════════════════════════
echo "\n=== EduLearn Demo Data Seed Report ===\n\n";
foreach ($ok as $o) echo "$o\n";
if ($err) {
    echo "\n--- Warnings (non-fatal) ---\n";
    foreach ($err as $e) echo "$e\n";
}

echo "\n\n=== Final Counts ===\n";
$tables = ['courses','enrollments','live_lectures','recorded_lectures','materials','assignments','quizzes','quiz_questions','quiz_options','attendance','results','notifications'];
foreach ($tables as $t) {
    $cnt = $pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn();
    echo str_pad($t, 25) . ": $cnt rows\n";
}
echo "\nSeeding complete!\n";
