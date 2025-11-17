<?php
require 'db_config.php';
date_default_timezone_set('Asia/Kolkata');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $order_id = intval($_POST['order_id']);
    $drive_link = trim($_POST['drive_link'] ?? '');
    $file_path = '';

    // --- If user uploads file ---
    if (!empty($_FILES['design_file']['name'])) {
        $targetDir = "uploads/designs/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);

        $fileName = time() . "_" . basename($_FILES["design_file"]["name"]);
        $targetFile = $targetDir . $fileName;

        if (move_uploaded_file($_FILES["design_file"]["tmp_name"], $targetFile)) {
            $file_path = $targetFile;
        }
    }

    // Prefer uploaded file path, else Drive link
    $final_link = $file_path ?: $drive_link;
    if (!$final_link) {
        echo "❌ Please upload file or provide Drive link!";
        exit;
    }

    $stmt = $pdo->prepare("UPDATE assign_work SET design_link = ?, status = 'Design Uploaded' WHERE id = ?");
    $stmt->execute([$final_link, $order_id]);

    echo "✅ Design uploaded successfully.";
}
?>
