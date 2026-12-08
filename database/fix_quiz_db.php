<?php
$pdo = new PDO("mysql:host=127.0.0.1;port=3307;dbname=edulearn;charset=utf8mb4", "root", "", [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);

$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
echo "Tables: " . implode(", ", $tables) . "\n";

// 1. Create quiz_answers table if missing
if (!in_array('quiz_answers', $tables)) {
    $pdo->exec("
        CREATE TABLE quiz_answers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            attempt_id INT NOT NULL,
            question_id INT NOT NULL,
            selected_option_id INT DEFAULT NULL,
            is_correct TINYINT(1) DEFAULT 0,
            FOREIGN KEY (attempt_id) REFERENCES quiz_attempts(id) ON DELETE CASCADE,
            FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE,
            FOREIGN KEY (selected_option_id) REFERENCES quiz_options(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "Created quiz_answers table.\n";
} else {
    echo "quiz_answers table already exists.\n";
}

// 2. Check questions without any correct option
$badQs = $pdo->query("
    SELECT q.id, q.question 
    FROM quiz_questions q
    LEFT JOIN quiz_options o ON q.id = o.question_id AND o.is_correct = 1
    WHERE o.id IS NULL
")->fetchAll(PDO::FETCH_ASSOC);

echo "Questions without correct option: " . count($badQs) . "\n";
foreach ($badQs as $bq) {
    echo " - Q{$bq['id']}: {$bq['question']}\n";
    // Fix CSS Q10
    if (strpos($bq['question'], 'disappear') !== false) {
        $pdo->prepare("UPDATE quiz_questions SET question = ? WHERE id = ?")
            ->execute(['Which CSS property hides an element while preserving its layout space?', $bq['id']]);
        $opts = $pdo->prepare("SELECT id, option_text FROM quiz_options WHERE question_id = ? ORDER BY id ASC");
        $opts->execute([$bq['id']]);
        $rows = $opts->fetchAll(PDO::FETCH_ASSOC);
        if (count($rows) >= 4) {
            $pdo->prepare("UPDATE quiz_options SET option_text = 'display: none', is_correct = 0 WHERE id = ?")->execute([$rows[0]['id']]);
            $pdo->prepare("UPDATE quiz_options SET option_text = 'display: hidden', is_correct = 0 WHERE id = ?")->execute([$rows[1]['id']]);
            $pdo->prepare("UPDATE quiz_options SET option_text = 'visibility: hidden', is_correct = 1 WHERE id = ?")->execute([$rows[2]['id']]);
            $pdo->prepare("UPDATE quiz_options SET option_text = 'opacity: inline', is_correct = 0 WHERE id = ?")->execute([$rows[3]['id']]);
            echo "   Fixed CSS question options.\n";
        }
    }
}
