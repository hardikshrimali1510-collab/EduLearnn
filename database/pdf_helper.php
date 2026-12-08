<?php
// Function to generate a clean, valid standalone single-page PDF document
function createValidPdf($filename, $title, $course, $contentLines) {
    $streamContent = "BT\n";
    $streamContent .= "/F1 20 Tf\n";
    $streamContent .= "50 740 Td\n";
    $streamContent .= "(" . addcslashes("EduLearn LMS: " . $course, "()\\") . ") Tj\n";
    $streamContent .= "/F1 15 Tf\n";
    $streamContent .= "0 -35 Td\n";
    $streamContent .= "(" . addcslashes($title, "()\\") . ") Tj\n";
    $streamContent .= "/F2 11 Tf\n";
    $streamContent .= "0 -30 Td\n";
    $streamContent .= "(Published by EduLearn Faculty - Academic Learning Resource) Tj\n";
    $streamContent .= "0 -25 Td\n";
    $streamContent .= "(---------------------------------------------------------------------------------------------------) Tj\n";
    
    foreach ($contentLines as $line) {
        $streamContent .= "0 -20 Td\n";
        $streamContent .= "(" . addcslashes($line, "()\\") . ") Tj\n";
    }
    $streamContent .= "ET\n";

    $len = strlen($streamContent);

    $pdf = "%PDF-1.4\n";
    $pdf .= "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
    $pdf .= "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
    $pdf .= "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >>\nendobj\n";
    $pdf .= "4 0 obj\n<< /Length $len >>\nstream\n$streamContent\nendstream\nendobj\n";
    $pdf .= "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>\nendobj\n";
    $pdf .= "6 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";
    $pdf .= "xref\n0 7\n";
    $pdf .= "0000000000 65535 f \n";
    $pdf .= "0000000009 00000 n \n";
    $pdf .= "0000000058 00000 n \n";
    $pdf .= "0000000115 00000 n \n";
    $pdf .= "0000000244 00000 n \n";
    $pdf .= "0000000340 00000 n \n";
    $pdf .= "0000000427 00000 n \n";
    $pdf .= "trailer\n<< /Size 7 /Root 1 0 R >>\nstartxref\n509\n%%EOF";

    file_put_contents($filename, $pdf);
}
?>
