<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['member_id'])) {
    echo "Error: You must be logged in.";
    exit();
}

require 'db_config.php';
require 'mailer.php';

$member_id   = $_SESSION['member_id'];
$member_name = $_SESSION['member_name'] ?? 'Staff';

$status     = $_POST['status'] ?? '';
$order_id   = $_POST['order_id'] ?? '';
$order_ids  = $_POST['order_ids'] ?? '';

if (!$status) {
    echo "Error: Missing status parameter.";
    exit();
}

try {
    //---------------------------------- BULK UPDATE ----------------------------------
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

            // --- fetch record immediately after update ---
            $work_stmt = $pdo->prepare("SELECT * FROM assign_work WHERE id = ?");
            $work_stmt->execute([$id]);
            $work = $work_stmt->fetch(PDO::FETCH_ASSOC);
            if (!$work) continue;

            // ----- Auto mark stage completed time -----
            if ($status === 'Completed') {
                $stage = strtolower(trim($work['current_stage'] ?? ''));

                $stage_columns = [
                    'designer' => 'designer_completed_at',
                    'packing'  => 'packing_completed_at',
                    'dispatch' => 'dispatch_completed_at',
                    'tracking' => 'tracking_completed_at',
                    'delivery' => 'delivery_completed_at'
                ];

                if (isset($stage_columns[$stage])) {
                    $col = $stage_columns[$stage];
                    $pdo->prepare("UPDATE assign_work SET $col = NOW() WHERE id = ?")->execute([$id]);
                }
            }

            // --- Stage history update ---
            $current_stage = $work['current_stage'] ?? '';
            $completed_member = $member_name;

            $stage_history = json_decode($work['stage_history'] ?? '{}', true);
            if ($current_stage && $completed_member) {
                $stage_history[$current_stage] = $completed_member;
                $update_history = $pdo->prepare("UPDATE assign_work SET stage_history = :history WHERE id = :id");
                $update_history->execute([
                    ':history' => json_encode($stage_history),
                    ':id'      => $id
                ]);
            }

            // --- Staff Notification ---
            $assignee_id    = $work['member_id'];
            $assignee_email = $work['assignee_email'];
            $order_number   = $work['order_number'] ?? $id;
            $customer_email = $work['customer_email'] ?? '';
            $customer_first_name = $work['customer_first_name'] ?? '';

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

            // --- Customer Email ---
            if (!empty($customer_email)) {
                $subject = "Order #{$order_number} Status Update";
                $body = "Hello {$customer_first_name},\n\nYour order #{$order_number} is now '{$status}'.\n\nThanks,\nTeam Designer MG";
                sendCustomerMail($customer_email, $subject, $body);
            }
        }

        echo "Success: Status updated for " . count($ids) . " orders.";
        exit();
    }

    //---------------------------------- SINGLE ORDER ----------------------------------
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

        // Update status
        $stmt = $pdo->prepare("UPDATE assign_work SET status = ? WHERE id = ?");
        $stmt->execute([$status, $order_id]);

        // Fetch work right after update
        $work_stmt = $pdo->prepare("SELECT * FROM assign_work WHERE id = ?");
        $work_stmt->execute([$order_id]);
        $work = $work_stmt->fetch(PDO::FETCH_ASSOC);
        if (!$work) { echo "Error: Work not found after update."; exit(); }

        // ----- Auto mark stage completed time -----
        if ($status === 'Completed') {
            $stage = strtolower(trim($work['current_stage'] ?? ''));

            $stage_columns = [
                'designer' => 'designer_completed_at',
                'packing'  => 'packing_completed_at',
                'dispatch' => 'dispatch_completed_at',
                'tracking' => 'tracking_completed_at',
                'delivery' => 'delivery_completed_at'
            ];

            if (isset($stage_columns[$stage])) {
                $col = $stage_columns[$stage];
                $pdo->prepare("UPDATE assign_work SET $col = NOW() WHERE id = ?")->execute([$order_id]);
            }
        }

        // --- Stage history update ---
        $current_stage = $work['current_stage'] ?? '';
        $completed_member = $member_name;

        $stage_history = json_decode($work['stage_history'] ?? '{}', true);
        if ($current_stage && $completed_member) {
            $stage_history[$current_stage] = $completed_member;
            $update_history = $pdo->prepare("UPDATE assign_work SET stage_history = :history WHERE id = :id");
            $update_history->execute([
                ':history' => json_encode($stage_history),
                ':id'      => $order_id
            ]);
        }

        // --- Staff Notification ---
        $assignee_id    = $work['member_id'];
        $assignee_email = $work['assignee_email'];
        $order_number   = $work['order_number'] ?? $order_id;
        $customer_email = $work['customer_email'] ?? '';
        $customer_first_name = $work['customer_first_name'] ?? '';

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

        // --- Customer Email ---
        if (!empty($customer_email)) {
            $subject = "Order #{$order_number} Status Update";
            $body = "Hello {$customer_first_name},\n\nYour order #{$order_number} is now '{$status}'.\n\nThanks,\nTeam Designer MG";
            sendCustomerMail($customer_email, $subject, $body);
        }

        echo "Success: Status updated, staff notified, and customer emailed.";
        exit();
    }

    echo "Error: Missing parameters.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
