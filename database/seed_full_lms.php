<?php
require_once dirname(__DIR__) . '/config/db.php';
require_once __DIR__ . '/pdf_helper.php';

echo "=== STARTING EDULEARN FULL LMS MIGRATION & SEEDING ===\n";

// 1. Schema Updates
$pdo->exec("
CREATE TABLE IF NOT EXISTS lecture_attendance (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lecture_id INT NOT NULL,
  student_id INT NOT NULL,
  joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  platform VARCHAR(50) DEFAULT 'Google Meet',
  FOREIGN KEY (lecture_id) REFERENCES live_lectures(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  UNIQUE KEY unique_join (lecture_id, student_id)
);

CREATE TABLE IF NOT EXISTS lecture_watch_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lecture_id INT NOT NULL,
  student_id INT NOT NULL,
  watched_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed TINYINT(1) DEFAULT 1,
  FOREIGN KEY (lecture_id) REFERENCES recorded_lectures(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  UNIQUE KEY unique_watch (lecture_id, student_id)
);

CREATE TABLE IF NOT EXISTS quiz_answers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  attempt_id INT NOT NULL,
  question_id INT NOT NULL,
  selected_option_id INT DEFAULT NULL,
  is_correct TINYINT(1) DEFAULT 0,
  FOREIGN KEY (attempt_id) REFERENCES quiz_attempts(id) ON DELETE CASCADE,
  FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE
);

ALTER TABLE live_lectures MODIFY COLUMN status ENUM('upcoming','live','completed','cancelled') DEFAULT 'upcoming';
");

// Add optional columns if not present
try { $pdo->exec("ALTER TABLE quiz_attempts ADD COLUMN total_marks INT DEFAULT 0"); } catch (Exception $e) {}
try { $pdo->exec("ALTER TABLE quiz_attempts ADD COLUMN percentage DECIMAL(5,2) DEFAULT 0.00"); } catch (Exception $e) {}
try { $pdo->exec("ALTER TABLE quiz_attempts ADD COLUMN status ENUM('passed','failed') DEFAULT 'passed'"); } catch (Exception $e) {}

echo "1. Database Schema verified and updated.\n";

// 2. Ensure 5 Demo Courses
$courses = [
    ['code' => 'CS101', 'title' => 'Computer Fundamentals & Programming', 'desc' => 'Hardware, software, algorithms, architecture and basic programming paradigms.', 'inst' => 'Dr. John Smith', 'credits' => 4, 'duration' => '16 Weeks'],
    ['code' => 'WEB301', 'title' => 'Modern Web Development', 'desc' => 'Full-stack development using HTML5, CSS3, JavaScript, PHP and MySQL databases.', 'inst' => 'Prof. Alex Johnson', 'credits' => 4, 'duration' => '16 Weeks'],
    ['code' => 'DBMS201', 'title' => 'Database Management Systems', 'desc' => 'Relational database design, normalization, ACID properties, indexing and SQL queries.', 'inst' => 'Dr. Michael Brown', 'credits' => 3, 'duration' => '14 Weeks'],
    ['code' => 'OS202', 'title' => 'Operating Systems Concepts', 'desc' => 'Processes, concurrency, thread synchronization, memory virtualization and file systems.', 'inst' => 'Dr. Sarah Wilson', 'credits' => 3, 'duration' => '14 Weeks'],
    ['code' => 'CN302', 'title' => 'Computer Networks & Security', 'desc' => 'OSI & TCP/IP models, routing protocols, DNS, TLS security and network diagnostics.', 'inst' => 'Prof. Emily Davis', 'credits' => 3, 'duration' => '12 Weeks']
];

foreach ($courses as $c) {
    $stmt = $pdo->prepare('SELECT id FROM courses WHERE course_code = ?');
    $stmt->execute([$c['code']]);
    if ($stmt->fetch()) {
        $update = $pdo->prepare('UPDATE courses SET title = ?, description = ?, instructor = ?, credits = ?, duration = ?, status = "active" WHERE course_code = ?');
        $update->execute([$c['title'], $c['desc'], $c['inst'], $c['credits'], $c['duration'], $c['code']]);
    } else {
        $insert = $pdo->prepare('INSERT INTO courses (course_code, title, description, instructor, credits, duration, status) VALUES (?,?,?,?,?,?, "active")');
        $insert->execute([$c['code'], $c['title'], $c['desc'], $c['inst'], $c['credits'], $c['duration']]);
    }
}
echo "2. Five Core Demo Courses verified.\n";

// Map course codes to IDs
$courseMap = [];
$cRows = $pdo->query('SELECT id, course_code FROM courses')->fetchAll();
foreach ($cRows as $cr) {
    $courseMap[$cr['course_code']] = $cr['id'];
}

// 3. Ensure All Students Enrolled in Courses
$studentIds = $pdo->query('SELECT id FROM students')->fetchAll(PDO::FETCH_COLUMN);
foreach ($studentIds as $sId) {
    foreach ($courseMap as $cId) {
        $stmt = $pdo->prepare('INSERT IGNORE INTO enrollments (student_id, course_id, progress) VALUES (?, ?, 60)');
        $stmt->execute([$sId, $cId]);
    }
}
echo "3. Student Enrollments synced.\n";

// 4. Seed Live Lectures (1 Live, 3 Scheduled/Upcoming, 2 Completed)
$pdo->exec('DELETE FROM live_lectures');
$liveData = [
    [
        'course_id' => $courseMap['WEB301'],
        'topic' => 'Building Secure RESTful APIs with PHP & PDO',
        'faculty' => 'Prof. Alex Johnson',
        'scheduled' => date('Y-m-d H:i:s', strtotime('-15 minutes')),
        'duration' => 60,
        'platform' => 'Google Meet',
        'link' => 'https://meet.google.com/abc-defg-hij',
        'status' => 'live'
    ],
    [
        'course_id' => $courseMap['CS101'],
        'topic' => 'Computer Architecture & Memory Hierarchy',
        'faculty' => 'Dr. John Smith',
        'scheduled' => date('Y-m-d H:i:s', strtotime('+1 day 10:00:00')),
        'duration' => 90,
        'platform' => 'Zoom',
        'link' => 'https://zoom.us/j/98765432101',
        'status' => 'upcoming'
    ],
    [
        'course_id' => $courseMap['DBMS201'],
        'topic' => 'Advanced SQL Joins, Indexing & Query Optimization',
        'faculty' => 'Dr. Michael Brown',
        'scheduled' => date('Y-m-d H:i:s', strtotime('+2 days 14:00:00')),
        'duration' => 75,
        'platform' => 'Google Meet',
        'link' => 'https://meet.google.com/dbm-sqlt-idx',
        'status' => 'upcoming'
    ],
    [
        'course_id' => $courseMap['CN302'],
        'topic' => 'TCP/IP 3-Way Handshake & Subnetting Workshop',
        'faculty' => 'Prof. Emily Davis',
        'scheduled' => date('Y-m-d H:i:s', strtotime('+3 days 11:30:00')),
        'duration' => 60,
        'platform' => 'Zoom',
        'link' => 'https://zoom.us/j/12345678902',
        'status' => 'upcoming'
    ],
    [
        'course_id' => $courseMap['OS202'],
        'topic' => 'Process Scheduling Algorithms: FCFS, Round Robin & Priority',
        'faculty' => 'Dr. Sarah Wilson',
        'scheduled' => date('Y-m-d H:i:s', strtotime('-2 days 15:00:00')),
        'duration' => 60,
        'platform' => 'Google Meet',
        'link' => 'https://meet.google.com/ops-proc-sch',
        'status' => 'completed'
    ],
    [
        'course_id' => $courseMap['CS101'],
        'topic' => 'Introduction to Binary Systems & Logic Gates',
        'faculty' => 'Dr. John Smith',
        'scheduled' => date('Y-m-d H:i:s', strtotime('-4 days 09:00:00')),
        'duration' => 60,
        'platform' => 'Google Meet',
        'link' => 'https://meet.google.com/bin-logi-gate',
        'status' => 'completed'
    ]
];

$stmtLive = $pdo->prepare('INSERT INTO live_lectures (course_id, topic, faculty_name, scheduled_at, duration_mins, platform, meeting_link, status) VALUES (?,?,?,?,?,?,?,?)');
foreach ($liveData as $ld) {
    $stmtLive->execute([$ld['course_id'], $ld['topic'], $ld['faculty'], $ld['scheduled'], $ld['duration'], $ld['platform'], $ld['link'], $ld['status']]);
}
echo "4. Seeded 6 Live Lectures (1 Live, 3 Scheduled, 2 Completed).\n";

// 5. Seed Recorded Lectures (at least 8)
$pdo->exec('DELETE FROM recorded_lectures');
$recordedData = [
    [
        'course_id' => $courseMap['CS101'],
        'title' => 'Lecture 1: Evolution of Computing & Computer Systems',
        'desc' => 'Comprehensive look at modern computing architecture, Von Neumann model, and input-output subsystems.',
        'faculty' => 'Dr. John Smith',
        'url' => 'https://www.youtube.com/embed/AkFi90lZmXA',
        'duration' => '42 mins'
    ],
    [
        'course_id' => $courseMap['CS101'],
        'title' => 'Lecture 2: Algorithms, Pseudocode & Complexity',
        'desc' => 'Step-by-step introduction to algorithms, flowchart design, and Big-O time-space complexity.',
        'faculty' => 'Dr. John Smith',
        'url' => 'https://www.youtube.com/embed/kPRA0W1kECg',
        'duration' => '48 mins'
    ],
    [
        'course_id' => $courseMap['WEB301'],
        'title' => 'Lecture 3: HTML5 Semantic Layouts & Forms',
        'desc' => 'Modern structural HTML elements, accessible form controls, and validation attributes.',
        'faculty' => 'Prof. Alex Johnson',
        'url' => 'https://www.youtube.com/embed/mJgBOIoGihA',
        'duration' => '45 mins'
    ],
    [
        'course_id' => $courseMap['WEB301'],
        'title' => 'Lecture 4: CSS3 Flexbox & Grid Systems',
        'desc' => 'Mastering responsive layouts, alignment, flex container properties, and multi-track CSS Grid.',
        'faculty' => 'Prof. Alex Johnson',
        'url' => 'https://www.youtube.com/embed/gQojMIhELvM',
        'duration' => '52 mins'
    ],
    [
        'course_id' => $courseMap['DBMS201'],
        'title' => 'Lecture 5: Relational Model & Database Normalization',
        'desc' => 'Understanding 1NF, 2NF, 3NF, BCNF and how to eliminate anomalies in relational database design.',
        'faculty' => 'Dr. Michael Brown',
        'url' => 'https://www.youtube.com/embed/UrYLYV7WSHM',
        'duration' => '55 mins'
    ],
    [
        'course_id' => $courseMap['DBMS201'],
        'title' => 'Lecture 6: SQL Mastery: Group By, Subqueries & Indexes',
        'desc' => 'Practical SQL lecture on writing optimized analytical queries with aggregate functions and joins.',
        'faculty' => 'Dr. Michael Brown',
        'url' => 'https://www.youtube.com/embed/7S_tz1z_5bA',
        'duration' => '47 mins'
    ],
    [
        'course_id' => $courseMap['OS202'],
        'title' => 'Lecture 7: Virtual Memory, Paging & Page Replacement',
        'desc' => 'How operating systems manage physical RAM using MMU, page tables, TLB, and LRU algorithms.',
        'faculty' => 'Dr. Sarah Wilson',
        'url' => 'https://www.youtube.com/embed/qlH4-oHnBb8',
        'duration' => '50 mins'
    ],
    [
        'course_id' => $courseMap['CN302'],
        'title' => 'Lecture 8: The OSI 7-Layer Model & Network Protocols',
        'desc' => 'Detailed exploration of Application, Transport, Network, Data Link and Physical layers with Wireshark analysis.',
        'faculty' => 'Prof. Emily Davis',
        'url' => 'https://www.youtube.com/embed/n2D1o-aM-2s',
        'duration' => '58 mins'
    ]
];

$stmtRec = $pdo->prepare('INSERT INTO recorded_lectures (course_id, title, description, faculty_name, video_url, duration) VALUES (?,?,?,?,?,?)');
foreach ($recordedData as $rd) {
    $stmtRec->execute([$rd['course_id'], $rd['title'], $rd['desc'], $rd['faculty'], $rd['url'], $rd['duration']]);
}
echo "5. Seeded 8 Recorded Lectures.\n";

// 6. Seed Study Materials & Generate Physical PDF Files
$uploadMatDir = dirname(__DIR__) . '/assets/uploads/materials/';
if (!is_dir($uploadMatDir)) {
    mkdir($uploadMatDir, 0777, true);
}

$pdo->exec('DELETE FROM materials');
$matData = [
    [
        'course_id' => $courseMap['CS101'],
        'title' => 'Introduction to Computer Science - Course Notes',
        'desc' => 'Comprehensive textbook notes covering computer fundamentals, CPU architecture, OS, and networking.',
        'file_name' => 'CS101_Computer_Science_Notes.pdf',
        'type' => 'pdf',
        'size' => 124500,
        'lines' => [
            '1. Introduction to Computer Architecture: CPU, ALU, Registers, Cache and Memory Bus.',
            '2. Classification of Software: System Software (OS, Compilers) and Application Software.',
            '3. Storage Systems: Primary Memory (RAM, ROM) and Secondary Storage (SSD, HDD, NVMe).',
            '4. Operating System Roles: Process Management, Memory Management, Device Drivers, File Systems.',
            '5. Networking Basics: IP Addressing, DNS Resolution, Client-Server Architecture and Protocols.'
        ]
    ],
    [
        'course_id' => $courseMap['CS101'],
        'title' => 'Data Structures & Algorithms Cheat Sheet',
        'desc' => 'Quick reference guide for Arrays, Linked Lists, Stacks, Queues, Binary Trees and Sorting Algorithms.',
        'file_name' => 'CS101_Data_Structures_CheatSheet.pdf',
        'type' => 'pdf',
        'size' => 98400,
        'lines' => [
            '1. Linear Data Structures: Arrays (O(1) access), Linked Lists (O(1) insertion at head).',
            '2. Stack (LIFO): push(), pop(), peek() - used in recursion and expression evaluation.',
            '3. Queue (FIFO): enqueue(), dequeue() - used in CPU task scheduling and BFS traversal.',
            '4. Binary Search Tree (BST): Left child < Node <= Right child. Average search O(log N).',
            '5. Sorting Algorithms: QuickSort (O(N log N)), MergeSort (O(N log N)), BubbleSort (O(N^2)).'
        ]
    ],
    [
        'course_id' => $courseMap['WEB301'],
        'title' => 'HTML5 & CSS3 Responsive Design Blueprint',
        'desc' => 'Hands-on guide to semantic tags, CSS Flexbox, Grid, Media Queries, and Mobile-first UI principles.',
        'file_name' => 'WEB301_Responsive_CSS_Guide.pdf',
        'type' => 'pdf',
        'size' => 112000,
        'lines' => [
            '1. Semantic HTML: header, nav, main, section, article, aside, footer tags.',
            '2. CSS Box Model: content, padding, border, and margin. Use box-sizing: border-box.',
            '3. Flexbox Quick-Ref: display: flex, justify-content (main axis), align-items (cross axis).',
            '4. CSS Grid: display: grid, grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)).',
            '5. Media Queries: @media (max-width: 768px) for tablet and mobile responsive adaptations.'
        ]
    ],
    [
        'course_id' => $courseMap['WEB301'],
        'title' => 'Full-Stack PHP, PDO & MySQL Architecture',
        'desc' => 'Best practices for writing modular, secure backend code with PDO prepared statements and session security.',
        'file_name' => 'WEB301_PHP_MySQL_Architecture.pdf',
        'type' => 'pdf',
        'size' => 134000,
        'lines' => [
            '1. PHP PDO Setup: Connecting to MySQL securely using PDO::ATTR_EMULATE_PREPARES => false.',
            '2. Preventing SQL Injection: Always bind parameters using $stmt->prepare() and $stmt->execute().',
            '3. Password Security: Hash passwords with password_hash(..., PASSWORD_DEFAULT) and password_verify().',
            '4. State Management: session_start(), session_regenerate_id(true), CSRF tokens in forms.',
            '5. RESTful Routing: Handling GET, POST, PUT, DELETE with appropriate HTTP status codes.'
        ]
    ],
    [
        'course_id' => $courseMap['DBMS201'],
        'title' => 'Database Normalization & SQL Cheatsheet',
        'desc' => 'Complete guide on 1NF, 2NF, 3NF normalization rules and frequently used SQL queries.',
        'file_name' => 'DBMS201_Normalization_Guide.pdf',
        'type' => 'pdf',
        'size' => 88000,
        'lines' => [
            '1. First Normal Form (1NF): Atomic column values; no repeating groups of attributes.',
            '2. Second Normal Form (2NF): Must be in 1NF and have no partial dependency on a composite key.',
            '3. Third Normal Form (3NF): Must be in 2NF and have no transitive functional dependencies.',
            '4. ACID Properties: Atomicity (all-or-nothing), Consistency, Isolation, and Durability.',
            '5. Indexing: B-Tree vs Hash indexes; balancing faster SELECTs against slower INSERT/UPDATE.'
        ]
    ],
    [
        'course_id' => $courseMap['DBMS201'],
        'title' => 'Transactions, Locks & Concurrency Control',
        'desc' => 'In-depth coverage of pessimistic vs optimistic locking, isolation levels, and deadlock handling.',
        'file_name' => 'DBMS201_Transactions_Concurrency.pdf',
        'type' => 'pdf',
        'size' => 95000,
        'lines' => [
            '1. Transaction Lifecycle: BEGIN, COMMIT, ROLLBACK statements.',
            '2. Concurrency Anomalies: Dirty Reads, Non-repeatable Reads, and Phantom Reads.',
            '3. SQL Isolation Levels: READ UNCOMMITTED, READ COMMITTED, REPEATABLE READ, SERIALIZABLE.',
            '4. Two-Phase Locking (2PL): Growing phase (acquiring locks) and Shrinking phase (releasing locks).',
            '5. Deadlock Detection: Wait-for graphs and automatic transaction victim abort strategies.'
        ]
    ],
    [
        'course_id' => $courseMap['OS202'],
        'title' => 'Operating Systems: Process Synchronization & Deadlocks',
        'desc' => 'Detailed notes on Semaphores, Mutex locks, Critical Sections, and Bankers Algorithm.',
        'file_name' => 'OS202_Process_Synchronization.pdf',
        'type' => 'pdf',
        'size' => 105000,
        'lines' => [
            '1. The Critical Section Problem: Mutual Exclusion, Progress, and Bounded Waiting requirements.',
            '2. Synchronization Primitives: Mutex locks (binary) and Counting Semaphores (P and V operations).',
            '3. Deadlock Necessary Conditions: Mutual Exclusion, Hold & Wait, No Preemption, Circular Wait.',
            '4. Deadlock Avoidance: Dijkstra Bankers Algorithm using Allocation, Max, and Available matrices.',
            '5. Inter-Process Communication (IPC): Shared memory segments and message passing pipelines.'
        ]
    ],
    [
        'course_id' => $courseMap['OS202'],
        'title' => 'Memory Management: Paging & Segmentation',
        'desc' => 'Comprehensive look at address translation, Page Faults, TLB hits, and working set models.',
        'file_name' => 'OS202_Memory_Management.pdf',
        'type' => 'pdf',
        'size' => 97000,
        'lines' => [
            '1. Logical vs Physical Address: Memory Management Unit (MMU) relocates logical addresses.',
            '2. Paging Mechanism: Fixed-size pages mapped to physical frames via the Process Page Table.',
            '3. Translation Lookaside Buffer (TLB): High-speed hardware associative cache for page lookups.',
            '4. Page Replacement Algorithms: FIFO, Optimal (MIN), and Least Recently Used (LRU).',
            '5. Thrashing: Occurs when a process spends more time swapping pages than executing instructions.'
        ]
    ],
    [
        'course_id' => $courseMap['CN302'],
        'title' => 'Computer Networks: TCP/IP Protocol Suite Reference',
        'desc' => 'Reference manual covering TCP header, UDP header, IP addressing, CIDR subnetting and ARP.',
        'file_name' => 'CN302_TCPIP_Reference.pdf',
        'type' => 'pdf',
        'size' => 120000,
        'lines' => [
            '1. TCP vs UDP: Connection-oriented reliable flow vs connectionless low-latency datagrams.',
            '2. 3-Way Handshake: SYN -> SYN-ACK -> ACK establishes an active TCP connection.',
            '3. IP Subnetting & CIDR: Subnet masks, network ID, broadcast address, and assignable host ranges.',
            '4. Domain Name System (DNS): Hierarchical resolution from root servers to authoritative name servers.',
            '5. Transport Layer Security (TLS): Public-key cryptography, symmetric session keys, certificate validation.'
        ]
    ],
    [
        'course_id' => $courseMap['CN302'],
        'title' => 'Network Security, Firewalls & Cryptography',
        'desc' => 'Essential concepts of symmetric encryption (AES), asymmetric RSA, hashing (SHA-256), and packet filtering.',
        'file_name' => 'CN302_Network_Security_Notes.pdf',
        'type' => 'pdf',
        'size' => 110000,
        'lines' => [
            '1. CIA Triad: Confidentiality, Integrity, and Availability principles in cyber defense.',
            '2. Symmetric Encryption: AES-GCM provides high-throughput confidentiality and data authenticity.',
            '3. Asymmetric Cryptography: RSA and Elliptic Curve Diffie-Hellman (ECDH) key exchange.',
            '4. Cryptographic Hash Functions: SHA-256 ensures message integrity; resists preimage collisions.',
            '5. Firewall Architectures: Packet-filtering, Stateful inspection, and Application-layer Proxies.'
        ]
    ]
];

$stmtMat = $pdo->prepare('INSERT INTO materials (course_id, title, description, file_name, file_type, file_size) VALUES (?,?,?,?,?,?)');
foreach ($matData as $m) {
    // Generate physical PDF
    createValidPdf($uploadMatDir . $m['file_name'], $m['title'], 'EduLearn LMS', $m['lines']);
    $stmtMat->execute([$m['course_id'], $m['title'], $m['desc'], $m['file_name'], $m['type'], $m['size']]);
}
echo "6. Seeded 10 Study Materials with actual valid PDF files generated.\n";

// 7. Seed Assignments (at least 5)
$pdo->exec('DELETE FROM assignment_submissions');
$pdo->exec('DELETE FROM assignments');
$assignData = [
    [
        'course_id' => $courseMap['CS101'],
        'title' => 'Algorithm Design & Complexity Analysis',
        'desc' => 'Write a structured report comparing Quicksort, Mergesort, and Heapsort. Implement the algorithms and plot benchmarks for array sizes from 1,000 to 100,000 elements.',
        'due' => date('Y-m-d H:i:s', strtotime('+5 days 23:59:00')),
        'max_marks' => 100
    ],
    [
        'course_id' => $courseMap['WEB301'],
        'title' => 'Full-Stack Student Portal Portfolio',
        'desc' => 'Build a responsive multi-page web application featuring user registration, session authentication, MySQL database connectivity, and an interactive Bootstrap dashboard.',
        'due' => date('Y-m-d H:i:s', strtotime('+8 days 23:59:00')),
        'max_marks' => 100
    ],
    [
        'course_id' => $courseMap['DBMS201'],
        'title' => 'Relational Schema Design & 3NF Normalization',
        'desc' => 'Given an unnormalized enterprise invoicing system, identify functional dependencies, eliminate partial and transitive dependencies, and produce a fully normalized 3NF schema.',
        'due' => date('Y-m-d H:i:s', strtotime('+3 days 18:00:00')),
        'max_marks' => 50
    ],
    [
        'course_id' => $courseMap['OS202'],
        'title' => 'Process Scheduling Simulation in C/Python',
        'desc' => 'Simulate FCFS, Shortest Job First (SJF), and Round Robin (RR) CPU scheduling algorithms. Calculate average waiting time and turnaround time for given process bursts.',
        'due' => date('Y-m-d H:i:s', strtotime('+12 days 23:59:00')),
        'max_marks' => 100
    ],
    [
        'course_id' => $courseMap['CN302'],
        'title' => 'Packet Capture & Wireshark Traffic Analysis',
        'desc' => 'Capture HTTP, HTTPS, DNS and TCP handshake packets using Wireshark. Identify sequence numbers, flags, IP headers and submit a documented PDF analysis.',
        'due' => date('Y-m-d H:i:s', strtotime('-1 day 23:59:00')), // Overdue demo
        'max_marks' => 50
    ]
];

$stmtAssign = $pdo->prepare('INSERT INTO assignments (course_id, title, description, due_date, max_marks) VALUES (?,?,?,?,?)');
foreach ($assignData as $ad) {
    $stmtAssign->execute([$ad['course_id'], $ad['title'], $ad['desc'], $ad['due'], $ad['max_marks']]);
}
echo "7. Seeded 5 Assignments.\n";

// Add sample submission & evaluation for demo students
$firstStudent = $pdo->query('SELECT id FROM students WHERE email = "rahul@student.com"')->fetchColumn() ?: 1;
$hamzaStudent = $pdo->query('SELECT id FROM students WHERE email = "hamza@student.com"')->fetchColumn() ?: 5;
$firstAssign = $pdo->query('SELECT id FROM assignments ORDER BY id ASC LIMIT 1')->fetchColumn();
$secondAssign = $pdo->query('SELECT id FROM assignments ORDER BY id ASC LIMIT 1 OFFSET 1')->fetchColumn();

if ($firstAssign && $firstStudent) {
    $stmtSub = $pdo->prepare('INSERT INTO assignment_submissions (assignment_id, student_id, file_name, text_answer, marks_obtained, feedback, status) VALUES (?,?,?,?,?,?,?)');
    $stmtSub->execute([$firstAssign, $firstStudent, 'sample_report.pdf', 'Completed thorough empirical benchmarking of sorting algorithms across varying input arrays.', 92, 'Outstanding algorithmic analysis and clean presentation. Keep up the great work!', 'graded']);
}
if ($secondAssign && $hamzaStudent) {
    $stmtSub2 = $pdo->prepare('INSERT INTO assignment_submissions (assignment_id, student_id, file_name, text_answer, marks_obtained, feedback, status) VALUES (?,?,?,?,?,?,?)');
    $stmtSub2->execute([$secondAssign, $hamzaStudent, 'portfolio_project.zip', 'Developed a full-stack portfolio website with PHP and MySQL database.', 88, 'Good database design and clear responsive layouts. Minor improvement suggested on CSS styling.', 'graded']);
}
echo "   Added graded assignment submissions for demo students.\n";

// 8. Seed 5 Complete Quizzes with MCQs
$pdo->exec('DELETE FROM quiz_answers');
$pdo->exec('DELETE FROM quiz_attempts');
$pdo->exec('DELETE FROM quiz_options');
$pdo->exec('DELETE FROM quiz_questions');
$pdo->exec('DELETE FROM quizzes');

$quizzesData = [
    [
        'course_id' => $courseMap['CS101'],
        'title' => 'Introduction to Computer Science Comprehensive Examination',
        'desc' => 'Covers Computer fundamentals, Hardware and software, Operating systems, Database management systems, and Computer networks.',
        'time' => 30,
        'total' => 50,
        'passing' => 25,
        'questions' => [
            [
                'q' => 'Which component of the Central Processing Unit (CPU) is responsible for arithmetic calculations and logical decisions?',
                'marks' => 5,
                'opts' => ['Control Unit (CU)', 'Arithmetic Logic Unit (ALU)', 'Memory Management Unit (MMU)', 'Program Counter (PC)'],
                'correct' => 1
            ],
            [
                'q' => 'In computer memory hierarchy, which type of memory provides the fastest data access speeds to the CPU?',
                'marks' => 5,
                'opts' => ['L1 / L2 CPU Cache', 'Main Memory (RAM)', 'Solid State Drive (SSD)', 'Hard Disk Drive (HDD)'],
                'correct' => 0
            ],
            [
                'q' => 'Which category of software directly manages computer hardware resources and provides common services for application programs?',
                'marks' => 5,
                'opts' => ['System Software (Operating System)', 'Utility Software', 'Spreadsheet Applications', 'Web Browsers'],
                'correct' => 0
            ],
            [
                'q' => 'What is the primary function of the Operating System kernel?',
                'marks' => 5,
                'opts' => ['Designing user interface animations', 'Core resource management including process scheduling, memory and I/O', 'Compiling high-level programming languages', 'Rendering HTML and CSS webpages'],
                'correct' => 1
            ],
            [
                'q' => 'In a Relational Database Management System (RDBMS), what does a "Primary Key" uniquely identify?',
                'marks' => 5,
                'opts' => ['A column name in a table', 'Each individual row (record) in a table', 'The database server password', 'An SQL query command'],
                'correct' => 1
            ],
            [
                'q' => 'Which of the following database properties guarantees that a transaction is all-or-nothing (either fully completed or completely rolled back)?',
                'marks' => 5,
                'opts' => ['Atomicity', 'Consistency', 'Isolation', 'Durability'],
                'correct' => 0
            ],
            [
                'q' => 'In computer networking, which device operates at Layer 3 (Network Layer) of the OSI model to forward packets between different networks?',
                'marks' => 5,
                'opts' => ['Network Switch', 'Router', 'Repeater', 'Hub'],
                'correct' => 1
            ],
            [
                'q' => 'Which protocol is responsible for translating human-friendly domain names (e.g., google.com) into IP addresses?',
                'marks' => 5,
                'opts' => ['DHCP', 'DNS (Domain Name System)', 'FTP', 'SMTP'],
                'correct' => 1
            ],
            [
                'q' => 'What is the time complexity of searching for an element in a balanced Binary Search Tree containing N nodes?',
                'marks' => 5,
                'opts' => ['O(1)', 'O(log N)', 'O(N)', 'O(N^2)'],
                'correct' => 1
            ],
            [
                'q' => 'Which data structure follows the Last-In, First-Out (LIFO) operational principle?',
                'marks' => 5,
                'opts' => ['Queue', 'Stack', 'Linked List', 'Binary Tree'],
                'correct' => 1
            ]
        ]
    ],
    [
        'course_id' => $courseMap['WEB301'],
        'title' => 'Web Development & PHP Basics Quiz',
        'desc' => 'Assess knowledge of HTML5, CSS Flexbox, JavaScript events, and secure PHP MySQL operations.',
        'time' => 20,
        'total' => 25,
        'passing' => 12,
        'questions' => [
            [
                'q' => 'Which HTML5 semantic element should be used to wrap navigation links on a website?',
                'marks' => 5,
                'opts' => ['<nav>', '<menu>', '<section>', '<header>'],
                'correct' => 0
            ],
            [
                'q' => 'In CSS Flexbox, which property aligns items along the cross axis?',
                'marks' => 5,
                'opts' => ['justify-content', 'align-items', 'flex-direction', 'align-content'],
                'correct' => 1
            ],
            [
                'q' => 'Which PHP extension provides a secure, database-independent interface with prepared statements?',
                'marks' => 5,
                'opts' => ['PDO (PHP Data Objects)', 'mysql_connect (legacy)', 'php_curl', 'php_gd'],
                'correct' => 0
            ],
            [
                'q' => 'What is the recommended PHP function for securely hashing user passwords?',
                'marks' => 5,
                'opts' => ['md5()', 'sha1()', 'password_hash()', 'base64_encode()'],
                'correct' => 2
            ],
            [
                'q' => 'Which HTTP method should be used when submitting a form that updates data on the server?',
                'marks' => 5,
                'opts' => ['GET', 'POST', 'HEAD', 'OPTIONS'],
                'correct' => 1
            ]
        ]
    ],
    [
        'course_id' => $courseMap['DBMS201'],
        'title' => 'Database Management Systems & SQL Quiz',
        'desc' => 'Test your understanding of normalization, indexing, SQL queries, and transactional integrity.',
        'time' => 20,
        'total' => 25,
        'passing' => 12,
        'questions' => [
            [
                'q' => 'A table is considered to be in Second Normal Form (2NF) if it is in 1NF and contains no what?',
                'marks' => 5,
                'opts' => ['Transitive dependencies', 'Partial functional dependencies on composite keys', 'Duplicate table names', 'Foreign keys'],
                'correct' => 1
            ],
            [
                'q' => 'Which SQL clause is used to filter the results of an aggregate function (e.g., COUNT, SUM)?',
                'marks' => 5,
                'opts' => ['WHERE', 'HAVING', 'GROUP BY', 'ORDER BY'],
                'correct' => 1
            ],
            [
                'q' => 'What is the primary benefit of creating an index on a frequently searched database column?',
                'marks' => 5,
                'opts' => ['Faster SELECT query execution', 'Reduced disk storage space', 'Faster INSERT operations', 'Automatic data encryption'],
                'correct' => 0
            ],
            [
                'q' => 'Which type of SQL JOIN returns all rows from the left table, along with matching rows from the right table?',
                'marks' => 5,
                'opts' => ['INNER JOIN', 'LEFT JOIN (LEFT OUTER JOIN)', 'RIGHT JOIN', 'CROSS JOIN'],
                'correct' => 1
            ],
            [
                'q' => 'In database transaction isolation levels, what is a "Dirty Read"?',
                'marks' => 5,
                'opts' => ['Reading corrupted hardware data', 'Reading uncommitted changes made by another concurrent transaction', 'Reading the same row twice and getting different values', 'Reading rows deleted hours ago'],
                'correct' => 1
            ]
        ]
    ],
    [
        'course_id' => $courseMap['OS202'],
        'title' => 'Operating Systems Fundamentals Quiz',
        'desc' => 'Test on process scheduling, virtual memory, paging, and synchronization primitives.',
        'time' => 20,
        'total' => 25,
        'passing' => 12,
        'questions' => [
            [
                'q' => 'What happens during an Operating System "Context Switch"?',
                'marks' => 5,
                'opts' => ['The computer restarts automatically', 'The CPU saves the state of an active process and loads the state of another', 'Memory is cleared of all running programs', 'A new user logs into the system'],
                'correct' => 1
            ],
            [
                'q' => 'Which CPU scheduling algorithm gives each process a small fixed unit of CPU time called a time quantum?',
                'marks' => 5,
                'opts' => ['First-Come, First-Served (FCFS)', 'Round Robin (RR)', 'Shortest Job First (SJF)', 'Priority Scheduling'],
                'correct' => 1
            ],
            [
                'q' => 'What is the condition called when a system spends more time moving pages in and out of memory than executing actual instructions?',
                'marks' => 5,
                'opts' => ['Paging', 'Thrashing', 'Segmentation', 'Fragmentation'],
                'correct' => 1
            ],
            [
                'q' => 'Which of the following is NOT one of the four Coffman conditions required for a deadlock to occur?',
                'marks' => 5,
                'opts' => ['Mutual Exclusion', 'Hold and Wait', 'Preemption allowed', 'Circular Wait'],
                'correct' => 2
            ],
            [
                'q' => 'What hardware component speeds up virtual-to-physical address translation by caching recent page table entries?',
                'marks' => 5,
                'opts' => ['Translation Lookaside Buffer (TLB)', 'Direct Memory Access (DMA)', 'Arithmetic Logic Unit (ALU)', 'Graphics Processing Unit (GPU)'],
                'correct' => 0
            ]
        ]
    ],
    [
        'course_id' => $courseMap['CN302'],
        'title' => 'Computer Networks & Security Assessment',
        'desc' => 'Covers network models, routing, TCP/UDP differences, DNS, and encryption standards.',
        'time' => 20,
        'total' => 25,
        'passing' => 12,
        'questions' => [
            [
                'q' => 'At which layer of the OSI model does the Transmission Control Protocol (TCP) operate?',
                'marks' => 5,
                'opts' => ['Network Layer (Layer 3)', 'Transport Layer (Layer 4)', 'Session Layer (Layer 5)', 'Data Link Layer (Layer 2)'],
                'correct' => 1
            ],
            [
                'q' => 'What is the default subnet mask for a standard Class C IPv4 network address in slash notation?',
                'marks' => 5,
                'opts' => ['/8', '/16', '/24', '/32'],
                'correct' => 2
            ],
            [
                'q' => 'Which key difference distinguishes User Datagram Protocol (UDP) from TCP?',
                'marks' => 5,
                'opts' => ['UDP is connectionless and does not guarantee packet delivery order', 'UDP is slower than TCP', 'UDP encrypts all packet payloads by default', 'UDP only works on local WiFi networks'],
                'correct' => 0
            ],
            [
                'q' => 'What standard network protocol uses port 443 for encrypted web browsing?',
                'marks' => 5,
                'opts' => ['HTTP', 'HTTPS', 'SSH', 'FTP'],
                'correct' => 1
            ],
            [
                'q' => 'Which cryptographic protocol is widely used to provide secure communications over a computer network (e.g. for web browsing and emails)?',
                'marks' => 5,
                'opts' => ['TLS (Transport Layer Security)', 'WEP', 'Telnet', 'RIP'],
                'correct' => 0
            ]
        ]
    ]
];

$stmtQuiz = $pdo->prepare('INSERT INTO quizzes (course_id, title, description, time_limit, total_marks, passing_marks, status) VALUES (?,?,?,?,?,?, "active")');
$stmtQues = $pdo->prepare('INSERT INTO quiz_questions (quiz_id, question, marks) VALUES (?,?,?)');
$stmtOpt = $pdo->prepare('INSERT INTO quiz_options (question_id, option_text, is_correct) VALUES (?,?,?)');

$createdQuizIds = [];

foreach ($quizzesData as $qd) {
    $stmtQuiz->execute([$qd['course_id'], $qd['title'], $qd['desc'], $qd['time'], $qd['total'], $qd['passing']]);
    $quizId = $pdo->lastInsertId();
    $createdQuizIds[] = $quizId;

    foreach ($qd['questions'] as $q) {
        $stmtQues->execute([$quizId, $q['q'], $q['marks']]);
        $qId = $pdo->lastInsertId();

        foreach ($q['opts'] as $idx => $optText) {
            $isCorrect = ($idx === $q['correct']) ? 1 : 0;
            $stmtOpt->execute([$qId, $optText, $isCorrect]);
        }
    }
}
echo "8. Seeded 5 Quizzes with total " . count($quizzesData) . " quizzes and full MCQ options.\n";

// 9. Seed Demo Quiz Attempts for Students (Rahul & Hamza)
$firstQuizId = $createdQuizIds[0];
$secondQuizId = $createdQuizIds[1];

if ($firstStudent) {
    $stmtAtt = $pdo->prepare('INSERT INTO quiz_attempts (quiz_id, student_id, score, total_questions, correct_answers, total_marks, percentage, status, attempted_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    // Rahul attempted Quiz 1: 45 / 50 (90%) - Passed
    $stmtAtt->execute([$firstQuizId, $firstStudent, 45, 10, 9, 50, 90.00, 'passed', date('Y-m-d H:i:s', strtotime('-1 day 14:30:00'))]);
    $attemptId1 = $pdo->lastInsertId();

    // Rahul attempted Quiz 2: 20 / 25 (80%) - Passed
    $stmtAtt->execute([$secondQuizId, $firstStudent, 20, 5, 4, 25, 80.00, 'passed', date('Y-m-d H:i:s', strtotime('-2 days 11:15:00'))]);
}

if ($hamzaStudent) {
    $stmtAtt2 = $pdo->prepare('INSERT INTO quiz_attempts (quiz_id, student_id, score, total_questions, correct_answers, total_marks, percentage, status, attempted_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    // Hamza attempted Quiz 1: 40 / 50 (80%) - Passed
    $stmtAtt2->execute([$firstQuizId, $hamzaStudent, 40, 10, 8, 50, 80.00, 'passed', date('Y-m-d H:i:s', strtotime('-3 hours'))]);
}
echo "9. Seeded realistic Quiz Attempts & Scores for demo students.\n";

// 10. Seed Notifications
$pdo->exec('DELETE FROM notifications');
$notifications = [
    [
        'student_id' => null,
        'title' => '🔴 Live Lecture Ongoing: Building Secure RESTful APIs',
        'message' => 'Prof. Alex Johnson is currently conducting a live interactive session on Modern Web Development. Click Live Lectures to join now!',
        'type' => 'danger'
    ],
    [
        'student_id' => null,
        'title' => '📝 New Assignment Published: Algorithm Design & Complexity',
        'message' => 'A new assignment on sorting algorithms and empirical complexity analysis has been assigned in Computer Fundamentals. Due in 5 days.',
        'type' => 'warning'
    ],
    [
        'student_id' => null,
        'title' => '🎓 Online Examination Open: Introduction to Computer Science',
        'message' => 'The comprehensive 10-question MCQ quiz for CS101 is now open for all enrolled students. Complete it to test your fundamentals!',
        'type' => 'info'
    ],
    [
        'student_id' => $firstStudent,
        'title' => '🏆 Assignment Graded: Algorithm Design & Analysis',
        'message' => 'Your submission has been evaluated by the faculty. Grade: 92/100. Excellent job!',
        'type' => 'success'
    ],
    [
        'student_id' => null,
        'title' => '📚 New Study Materials Uploaded: Full-Stack Architecture Notes',
        'message' => 'New downloadable PDF notes have been added to the Study Materials section for Web Development and Computer Networks.',
        'type' => 'info'
    ]
];

$stmtNotif = $pdo->prepare('INSERT INTO notifications (student_id, title, message, type) VALUES (?,?,?,?)');
foreach ($notifications as $n) {
    $stmtNotif->execute([$n['student_id'], $n['title'], $n['message'], $n['type']]);
}
echo "10. Seeded System Notifications.\n";

echo "=== MIGRATION AND SEEDING COMPLETED SUCCESSFULLY! ===\n";
?>
