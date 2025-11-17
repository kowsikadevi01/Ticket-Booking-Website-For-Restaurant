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

// ------------------ HANDLE BULK ORDERS ------------------
if (isset($_POST['order_ids']) && !empty($_POST['order_ids'])) {
    $order_ids = explode(',', $_POST['order_ids']);
    $status = $_POST['status'] ?? '';
    
    if (empty($status)) {
        echo "Error: Missing status parameter.";
        exit();
    }
    
    $success_count = 0;
    $error_count = 0;
    
    foreach ($order_ids as $order_id) {
        $order_id = trim($order_id);
        if (empty($order_id)) continue;
        
        // ✅ CORRECT: Proper function call for bulk orders
        if (updateSingleOrder($order_id, $status, $pdo, $member_name, true)) {
            $success_count++;
        } else {
            $error_count++;
        }
    }
    
    echo "✅ Success: Updated {$success_count} order(s), {$error_count} failed.";
    exit();
}

// ------------------ HANDLE SINGLE ORDER ------------------
if (!isset($_POST['order_id'], $_POST['status'])) {
    echo "Error: Missing parameters.";
    exit();
}

$order_id = $_POST['order_id'];
$status   = $_POST['status'];

// Process single order
if (updateSingleOrder($order_id, $status, $pdo, $member_name, false)) {
    echo "✅ Success: Status updated, stage history recorded, staff notified, and customer emailed.";
} else {
    echo "❌ Error: Failed to update order.";
}

// ------------------ FUNCTION TO UPDATE SINGLE ORDER ------------------
function updateSingleOrder($order_id, $status, $pdo, $member_name, $isBulk = false) {
    try {
        // ------------------ TIMER HANDLING ------------------
        if ($status === 'StartTimer') {
            $stmt = $pdo->prepare("UPDATE assign_work SET start_time = NOW(), end_time = NULL, total_time = 0 WHERE id = :order_id");
            $stmt->execute([':order_id' => $order_id]);
            return true;
        }

        if ($status === 'StopTimer') {
            $stmt = $pdo->prepare("UPDATE assign_work SET end_time = NOW(), total_time = TIMESTAMPDIFF(SECOND, start_time, NOW()) WHERE id = :order_id");
            $stmt->execute([':order_id' => $order_id]);
            return true;
        }

        // ------------------ VALID STATUS ------------------
        $allowed_status = ['Assigned', 'Progress', 'Completed'];
        if (!in_array($status, $allowed_status)) {
            return false;
        }

        // ------------------ UPDATE STATUS ------------------
        $stmt = $pdo->prepare("UPDATE assign_work SET status = :status WHERE id = :order_id");
        $stmt->execute([
            ':status'   => $status,
            ':order_id' => $order_id
        ]);

        if ($stmt->rowCount() === 0) {
            return false;
        }

        // ------------------ FETCH WORK ------------------
        $work_stmt = $pdo->prepare("SELECT * FROM assign_work WHERE id = :order_id");
        $work_stmt->execute([':order_id' => $order_id]);
        $work = $work_stmt->fetch(PDO::FETCH_ASSOC);

        if (!$work) {
            return false;
        }

        $customer_first_name = $work['customer_first_name'] ?? '';
        $order_number        = $work['order_number'] ?? $order_id;
        $assignee_id         = $work['member_id'];
        $assignee_email      = $work['assignee_email'];
        $team                = $work['team'];
        $customer_email      = $work['customer_email'];
        $current_stage       = $work['current_stage'] ?? 'Tracking';

        // ------------------ UPDATE STAGE HISTORY ------------------
        $stage_history = json_decode($work['stage_history'] ?? '{}', true);
        if (!is_array($stage_history)) {
            $stage_history = [];
        }
        
        // For Tracking stage, always update stage history when completing
        if ($status === 'Completed' && $current_stage === 'Tracking') {
            $stage_history['Tracking'] = $member_name;
            
            $update_history = $pdo->prepare("UPDATE assign_work SET stage_history = :history WHERE id = :id");
            $update_history->execute([
                ':history' => json_encode($stage_history),
                ':id'      => $order_id
            ]);
        }

        // ------------------ AUTO TIMING WHEN COMPLETED ------------------
        if ($status === 'Completed') {
            $stage_columns = [
                'Designer' => 'designer_completed_at',
                'Packing'  => 'packing_completed_at',
                'Dispatch' => 'dispatch_completed_at',
                'Tracking' => 'tracking_completed_at',
                'Delivery' => 'delivery_completed_at'
            ];
            
            // Use the actual current stage from the database
            $stage = $work['current_stage'] ?? 'Tracking';
            
            if (isset($stage_columns[$stage])) {
                $col = $stage_columns[$stage];
                $timestamp_stmt = $pdo->prepare("UPDATE assign_work SET {$col} = NOW() WHERE id = :id");
                $timestamp_stmt->execute([':id' => $order_id]);
                
                // Also update end_time and total_time for Delivery stage
                if ($stage === 'Delivery') {
                    $pdo->prepare("UPDATE assign_work SET end_time = NOW(), total_time = TIMESTAMPDIFF(SECOND, start_time, NOW()) WHERE id = :id")
                        ->execute([':id' => $order_id]);
                }
            }
        }

        // ------------------ STAFF NOTIFICATION ------------------
        $message = '';
        if ($status === 'Assigned') {
            $message = "Order #{$order_number} has been assigned to {$assignee_email} (Team: {$team}, Member ID: {$assignee_id}) by {$member_name}";
        } elseif ($status === 'Progress') {
            $message = "Order #{$order_number} has been started by {$assignee_email} (Team: {$team}, Member ID: {$assignee_id})";
        } elseif ($status === 'Completed') {
            $message = "Order #{$order_number} has been completed by {$assignee_email} (Team: {$team}, Member ID: {$assignee_id})";
        }

        if (!empty($message)) {
            $notif_stmt = $pdo->prepare("
                INSERT INTO notifications (member_id, email, message, created_at)
                VALUES (:member_id, :email, :message, NOW())
            ");
            $notif_stmt->execute([
                ':member_id' => $assignee_id,
                ':email'     => $assignee_email,
                ':message'   => $message
            ]);
        }

        // ------------------ CUSTOMER EMAIL ------------------
        if (!empty($customer_email) && !$isBulk) { // Only send emails for single operations to avoid spam
            $subject = "";
            $body    = "";

            if ($status === 'Assigned') {
                $subject = "Order #{$order_number} Assigned";
                $body    = "Hello, {$customer_first_name}\n\nYour order #{$order_number} has been assigned and work will begin soon.\n\nThanks,\nTeam Tracking -MG";
            } elseif ($status === 'Progress') {
                $subject = "Order #{$order_number} In Progress";
                $body    = "Hello, {$customer_first_name}\n\nYour order #{$order_number} is now being worked on.\n\nThanks,\nTeam Tracking MG";
            } elseif ($status === 'Completed') {
                $subject = "Order #{$order_number} Completed";
                $body    = "Hello, {$customer_first_name}\n\nYour order #{$order_number} has been completed.\n\nThanks,\nTeam Tracking MG";
            }

            if (!empty($subject)) {
                sendCustomerMail($customer_email, $subject, $body);
            }
        }

        return true;

    } catch (PDOException $e) {
        error_log("Error updating order {$order_id}: " . $e->getMessage());
        return false;
    }
}
?>