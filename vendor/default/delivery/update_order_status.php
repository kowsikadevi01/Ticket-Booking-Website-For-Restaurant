<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['member_id'])) {
    echo "Error: You must be logged in.";
    exit();
}

// ------------------ DATABASE & MAILER ------------------
require 'db_config.php';
require 'mailer.php';

$member_id   = $_SESSION['member_id'];
$member_name = $_SESSION['member_name'] ?? 'Staff';

// ------------------ POST DATA ------------------
$status     = trim($_POST['status'] ?? '');
$order_id   = $_POST['order_id'] ?? '';
$order_ids  = $_POST['order_ids'] ?? ''; // comma-separated for bulk

if (!$status) {
    echo "Error: Missing status parameter.";
    exit();
}

try {

    // ------------------ BULK UPDATE ------------------
    if ($order_ids) {
        $ids = explode(',', $order_ids);
        foreach ($ids as $id) {
            $id = trim($id);
            if (!$id) continue;

            // Timer handling
            if ($status === 'StartTimer') {
                $stmt = $pdo->prepare("UPDATE assign_work SET start_time = NOW(), end_time = NULL, total_time = 0 WHERE id = ?");
                $stmt->execute([$id]);
                continue;
            }
            if ($status === 'StopTimer') {
                $stmt = $pdo->prepare("UPDATE assign_work SET end_time = NOW(), total_time = TIMESTAMPDIFF(SECOND, start_time, NOW()) WHERE id = ?");
                $stmt->execute([$id]);
                continue;
            }

            // ------------------ UPDATE STATUS ------------------
            $stmt = $pdo->prepare("UPDATE assign_work SET status = ? WHERE id = ?");
            $stmt->execute([$status, $id]);

            // ------------------ UPDATE STAGE TIMESTAMPS & COMPLETION TRACKING ------------------
            $timestampUpdates = [];

            // Map status to timestamp columns
            $stageTimestamps = [
                'Delivery' => 'delivery_completed_at',
                'Dispatch' => 'dispatch_completed_at',
                'Packing' => 'packing_completed_at',
                'Tracking' => 'tracking_completed_at',
                'Designer' => 'designer_completed_at'
            ];

            // Build update query for timestamps
            if (isset($stageTimestamps[$status])) {
                $timestampColumn = $stageTimestamps[$status];
                $timestampUpdates[] = "{$timestampColumn} = NOW()";
            }

            // ✅ FIX: Update completion tracking for delivery
            if ($status === 'Delivery' || $status === 'Completed') {
                $timestampUpdates[] = "end_time = NOW()";
                $timestampUpdates[] = "total_time = TIMESTAMPDIFF(SECOND, start_time, NOW())";
                $timestampUpdates[] = "stage_completed_at = NOW()";
                $timestampUpdates[] = "completed_by_member_id = '{$member_id}'";
            }

            // Execute timestamp updates if any
            if (!empty($timestampUpdates)) {
                $updateQuery = "UPDATE assign_work SET " . implode(', ', $timestampUpdates) . " WHERE id = ?";
                $timestampStmt = $pdo->prepare($updateQuery);
                $timestampStmt->execute([$id]);
            }

            // ------------------ UPDATE stage_history JSON ------------------
            $stageStmt = $pdo->prepare("SELECT stage_history FROM assign_work WHERE id = ?");
            $stageStmt->execute([$id]);
            $currentStageHistory = $stageStmt->fetchColumn();

            // ✅ FIXED: Proper JSON handling
            $stage_history = [];
            if (!empty($currentStageHistory)) {
                $decoded = json_decode($currentStageHistory, true);
                if (is_array($decoded)) {
                    $stage_history = $decoded;
                }
            }

            // ✅ FIXED: Create proper stage history entry
            $stage_history[$status] = [
                'completed_by' => $member_name,
                'completed_by_id' => (int)$member_id,
                'completed_at' => date('Y-m-d H:i:s'),
                'status' => $status
            ];

            $updateStage = $pdo->prepare("UPDATE assign_work SET stage_history = ? WHERE id = ?");
            $updateStage->execute([json_encode($stage_history, JSON_UNESCAPED_UNICODE), $id]);

            // ------------------ ADD HISTORY STATUS ------------------
            $history_stmt = $pdo->prepare("INSERT INTO assign_work_history (assign_work_id, status, changed_by, changed_at) VALUES (?, ?, ?, NOW())");
            $history_stmt->execute([$id, $status, $member_id]);

            // ------------------ NOTIFICATIONS ------------------
            $work_stmt = $pdo->prepare("SELECT * FROM assign_work WHERE id = ?");
            $work_stmt->execute([$id]);
            $work = $work_stmt->fetch(PDO::FETCH_ASSOC);
            if (!$work) continue;

            $assignee_id    = $work['member_id'];
            $assignee_email = $work['assignee_email'];
            $team           = $work['team'];
            $customer_email = $work['customer_email'] ?? '';
            $order_number   = $work['order_number'] ?? $id;
            $customer_first_name = $work['customer_first_name'] ?? '';

            $message = "Order #{$order_number} status changed to {$status} by {$member_name}";
            $notif_stmt = $pdo->prepare("INSERT INTO notifications (member_id, email, message, created_at) VALUES (:member_id, :email, :message, NOW())");
            $notif_stmt->execute([
                ':member_id' => $assignee_id,
                ':email'     => $assignee_email,
                ':message'   => $message
            ]);

            // ------------------ CUSTOMER EMAIL ------------------
            if (!empty($customer_email)) {
                $subject = "Order #{$order_number} Status Update";
                $body = "Hello {$customer_first_name},\n\nYour order #{$order_number} is now '{$status}'.\n\nThanks,\nTeam Delivery MG";
                sendCustomerMail($customer_email, $subject, $body);
            }
        }

        echo "✅ Success: Status updated for " . count($ids) . " orders (stage_history also saved).";
        exit();
    }

    // ------------------ SINGLE ORDER ------------------
    if ($order_id) {

        // Timer handling
        if ($status === 'StartTimer') {
            $stmt = $pdo->prepare("UPDATE assign_work SET start_time = NOW(), end_time = NULL, total_time = 0 WHERE id = ?");
            $stmt->execute([$order_id]);
            echo "Timer started.";
            exit();
        }
        if ($status === 'StopTimer') {
            $stmt = $pdo->prepare("UPDATE assign_work SET end_time = NOW(), total_time = TIMESTAMPDIFF(SECOND, start_time, NOW()) WHERE id = ?");
            $stmt->execute([$order_id]);
            echo "Timer stopped and time saved.";
            exit();
        }

        // ------------------ UPDATE STATUS ------------------
        $stmt = $pdo->prepare("UPDATE assign_work SET status = ? WHERE id = ?");
        $stmt->execute([$status, $order_id]);

        // ------------------ UPDATE STAGE TIMESTAMPS & COMPLETION TRACKING ------------------
        $timestampUpdates = [];

        // Map status to timestamp columns
        $stageTimestamps = [
            'Delivery' => 'delivery_completed_at',
            'Dispatch' => 'dispatch_completed_at',
            'Packing' => 'packing_completed_at',
            'Tracking' => 'tracking_completed_at',
            'Designer' => 'designer_completed_at'
        ];

        // Build update query for timestamps
        if (isset($stageTimestamps[$status])) {
            $timestampColumn = $stageTimestamps[$status];
            $timestampUpdates[] = "{$timestampColumn} = NOW()";
        }

        // ✅ FIX: Update completion tracking for delivery
        if ($status === 'Delivery' || $status === 'Completed') {
            $timestampUpdates[] = "end_time = NOW()";
            $timestampUpdates[] = "total_time = TIMESTAMPDIFF(SECOND, start_time, NOW())";
            $timestampUpdates[] = "stage_completed_at = NOW()";
            $timestampUpdates[] = "completed_by_member_id = '{$member_id}'";
        }

        // Execute timestamp updates if any
        if (!empty($timestampUpdates)) {
            $updateQuery = "UPDATE assign_work SET " . implode(', ', $timestampUpdates) . " WHERE id = ?";
            $timestampStmt = $pdo->prepare($updateQuery);
            $timestampStmt->execute([$order_id]);
        }

        // ------------------ UPDATE stage_history JSON ------------------
        $stageStmt = $pdo->prepare("SELECT stage_history FROM assign_work WHERE id = ?");
        $stageStmt->execute([$order_id]);
        $currentStageHistory = $stageStmt->fetchColumn();

        // ✅ FIXED: Proper JSON handling
        $stage_history = [];
        if (!empty($currentStageHistory)) {
            $decoded = json_decode($currentStageHistory, true);
            if (is_array($decoded)) {
                $stage_history = $decoded;
            }
        }

        // ✅ FIXED: Create proper stage history entry
        $stage_history[$status] = [
            'completed_by' => $member_name,
            'completed_by_id' => (int)$member_id,
            'completed_at' => date('Y-m-d H:i:s'),
            'status' => $status
        ];

        $updateStage = $pdo->prepare("UPDATE assign_work SET stage_history = ? WHERE id = ?");
        $updateStage->execute([json_encode($stage_history, JSON_UNESCAPED_UNICODE), $order_id]);

        // ------------------ ADD HISTORY STATUS ------------------
        $history_stmt = $pdo->prepare("INSERT INTO assign_work_history (assign_work_id, status, changed_by, changed_at) VALUES (?, ?, ?, NOW())");
        $history_stmt->execute([$order_id, $status, $member_id]);

        // ------------------ NOTIFICATIONS ------------------
        $work_stmt = $pdo->prepare("SELECT * FROM assign_work WHERE id = ?");
        $work_stmt->execute([$order_id]);
        $work = $work_stmt->fetch(PDO::FETCH_ASSOC);

        if (!$work) { 
            echo "Error: Work not found after update."; 
            exit(); 
        }

        $assignee_id    = $work['member_id'];
        $assignee_email = $work['assignee_email'];
        $team           = $work['team'];
        $customer_email = $work['customer_email'] ?? '';
        $order_number   = $work['order_number'] ?? $order_id;
        $customer_first_name = $work['customer_first_name'] ?? '';

        $message = "Order #{$order_number} status changed to {$status} by {$member_name}";
        $notif_stmt = $pdo->prepare("INSERT INTO notifications (member_id, email, message, created_at) VALUES (:member_id, :email, :message, NOW())");
        $notif_stmt->execute([
            ':member_id' => $assignee_id,
            ':email'     => $assignee_email,
            ':message'   => $message
        ]);

        // ------------------ CUSTOMER EMAIL ------------------
        if (!empty($customer_email)) {
            $subject = "Order #{$order_number} Status Update";
            $body = "Hello {$customer_first_name},\n\nYour order #{$order_number} is now '{$status}'.\n\nThanks,\nTeam Delivery MG";
            sendCustomerMail($customer_email, $subject, $body);
        }

        // ✅ DEBUG: Check if stage_history was actually updated
        $checkStmt = $pdo->prepare("SELECT stage_history FROM assign_work WHERE id = ?");
        $checkStmt->execute([$order_id]);
        $updatedHistory = $checkStmt->fetchColumn();
        
        echo "✅ Success: Status '{$status}' updated.<br>";
        echo "✅ Stage History Updated: " . (!empty($updatedHistory) ? "YES" : "NO") . "<br>";
        echo "✅ History Content: " . htmlspecialchars($updatedHistory) . "<br>";
        echo "✅ Staff notified, customer emailed.";
        exit();
    }

    echo "Error: Missing parameters.";

} catch (PDOException $e) {
    echo "❌ Database Error: " . $e->getMessage();
} catch (Exception $e) {
    echo "❌ General Error: " . $e->getMessage();
}
?>