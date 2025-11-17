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
$status     = $_POST['status'] ?? '';
$order_id   = $_POST['order_id'] ?? '';
$order_ids  = $_POST['order_ids'] ?? ''; // comma-separated for bulk

if (!$status) {
    echo "Error: Missing status parameter.";
    exit();
}

try {
    // Bulk update if order_ids present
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

            // Update status
            $stmt = $pdo->prepare("UPDATE assign_work SET status = ? WHERE id = ?");
            $stmt->execute([$status, $id]);

            // Fetch work for notifications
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

            // ------------------ STAGE HISTORY ------------------
            $current_stage = 'Dispatch'; // Fixed for this script
            $stage_history = json_decode($work['stage_history'] ?? '{}', true);
            $stage_history[$current_stage] = $member_name;

            $update_history = $pdo->prepare("UPDATE assign_work SET stage_history = :history WHERE id = :id");
            $update_history->execute([
                ':history' => json_encode($stage_history),
                ':id'      => $id
            ]);

            // ------------------ ✅ AUTO TIMING WHEN COMPLETED ------------------
            if ($status === 'Completed') {
                $stage_columns = [
                    'Designer' => 'designer_completed_at',
                    'Packing'  => 'packing_completed_at',
                    'Dispatch' => 'dispatch_completed_at',
                    'Tracking' => 'tracking_completed_at',
                    'Delivery' => 'delivery_completed_at'
                ];
                $stage = $work['current_stage'] ?? $current_stage;
                if (isset($stage_columns[$stage])) {
                    $col = $stage_columns[$stage];
                    $pdo->prepare("UPDATE assign_work SET $col = NOW() WHERE id = ?")->execute([$id]);
                }
            }
            // ------------------ ✅ END TIMING ------------------

            // Staff notification
            $message = "Order #{$order_number} status changed to {$status} by {$member_name}";
            $notif_stmt = $pdo->prepare("
                INSERT INTO notifications (member_id, email, message, created_at)
                VALUES (:member_id, :email, :message, NOW())
            ");
            $notif_stmt->execute([
                ':member_id' => $assignee_id,
                ':email'     => $assignee_email,
                ':message'   => $message
            ]);

            // Customer email
            if (!empty($customer_email)) {
                $subject = "Order #{$order_number} Status Update";
                $body = "Hello {$customer_first_name},\n\nYour order #{$order_number} is now '{$status}'.\n\nThanks,\nTeam Dispatch MG";
                sendCustomerMail($customer_email, $subject, $body);
            }
        }

        echo "Success: Status updated for " . count($ids) . " orders, stage history recorded.";
        exit();
    }

    //------------------------------------------ SINGLE ORDER -----------------------------------------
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

        $allowed_status = ['Assigned','Progress','Completed'];
        if (!in_array($status, $allowed_status)) {
            echo "Error: Invalid status value.";
            exit();
        }

        $stmt = $pdo->prepare("UPDATE assign_work SET status = ? WHERE id = ?");
        $stmt->execute([$status, $order_id]);

        if ($stmt->rowCount() === 0) {
            echo "Warning: No changes made. Task may not exist or status already '$status'.";
            exit();
        }

        // Fetch updated work
        $work_stmt = $pdo->prepare("SELECT * FROM assign_work WHERE id = ?");
        $work_stmt->execute([$order_id]);
        $work = $work_stmt->fetch(PDO::FETCH_ASSOC);
        if (!$work) { echo "Error: Work not found after update."; exit(); }

        $assignee_id    = $work['member_id'];
        $assignee_email = $work['assignee_email'];
        $team           = $work['team'];
        $customer_email = $work['customer_email'] ?? '';
        $order_number   = $work['order_number'] ?? $order_id;
        $customer_first_name = $work['customer_first_name'] ?? '';

        // ------------------ STAGE HISTORY ------------------
        $current_stage = 'Dispatch';
        $stage_history = json_decode($work['stage_history'] ?? '{}', true);
        $stage_history[$current_stage] = $member_name;

        $update_history = $pdo->prepare("UPDATE assign_work SET stage_history = :history WHERE id = :id");
        $update_history->execute([
            ':history' => json_encode($stage_history),
            ':id'      => $order_id
        ]);

        // ------------------ ✅ AUTO TIMING WHEN COMPLETED ------------------
        if ($status === 'Completed') {
            $stage_columns = [
                'Designer' => 'designer_completed_at',
                'Packing'  => 'packing_completed_at',
                'Dispatch' => 'dispatch_completed_at',
                'Tracking' => 'tracking_completed_at',
                'Delivery' => 'delivery_completed_at'
            ];
            $stage = $work['current_stage'] ?? $current_stage;
            if (isset($stage_columns[$stage])) {
                $col = $stage_columns[$stage];
                $pdo->prepare("UPDATE assign_work SET $col = NOW() WHERE id = ?")->execute([$order_id]);
            }
        }
        // ------------------ ✅ END TIMING ------------------

        // Staff notification
        $message = "Order #{$order_number} status changed to {$status} by {$member_name}";
        $notif_stmt = $pdo->prepare("
            INSERT INTO notifications (member_id, email, message, created_at)
            VALUES (:member_id, :email, :message, NOW())
        ");
        $notif_stmt->execute([
            ':member_id' => $assignee_id,
            ':email'     => $assignee_email,
            ':message'   => $message
        ]);

        // Customer email
        if (!empty($customer_email)) {
            $subject = "Order #{$order_number} Status Update";
            $body = "Hello {$customer_first_name},\n\nYour order #{$order_number} is now '{$status}'.\n\nThanks,\nTeam Dispatch MG";
            sendCustomerMail($customer_email, $subject, $body);
        }

        echo "Success: Status updated, stage history recorded, staff notified, and customer emailed.";
        exit();
    }

    echo "Error: Missing parameters.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
