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
$member_name = $_SESSION['member_name'];

// ------------------ POST DATA ------------------
// Accept single order_id or multiple order_ids
$order_id_input = $_POST['order_id'] ?? $_POST['order_ids'] ?? null;
$status         = $_POST['status'] ?? null;

if (!$order_id_input || !$status) {
    echo "Error: Missing parameters.";
    exit();
}

// Handle multiple order IDs (comma-separated or array)
$order_ids = is_array($order_id_input) ? $order_id_input : explode(',', $order_id_input);
$order_ids = array_filter($order_ids); // Remove empty values

if (empty($order_ids)) {
    echo "Error: No valid order IDs provided.";
    exit();
}

try {
    // ------------------ TIMER HANDLING (Single order only) ------------------
    if ($status === 'StartTimer' || $status === 'StopTimer') {
        if (count($order_ids) > 1) {
            echo "Error: Timer operations can only be performed on single orders.";
            exit();
        }

        $order_id = $order_ids[0];

        if ($status === 'StartTimer') {
            $stmt = $pdo->prepare("UPDATE assign_work SET start_time = NOW(), end_time = NULL, total_time = 0 WHERE id = :order_id");
            $stmt->execute([':order_id' => $order_id]);
            echo "Timer started.";
            exit();
        }

        if ($status === 'StopTimer') {
            $stmt = $pdo->prepare("UPDATE assign_work SET end_time = NOW(), total_time = TIMESTAMPDIFF(SECOND, start_time, NOW()) WHERE id = :order_id");
            $stmt->execute([':order_id' => $order_id]);
            echo "Timer stopped and time saved.";
            exit();
        }
    }

    // ------------------ VALID STATUS ------------------
    $allowed_status = ['Assigned', 'Progress', 'Completed'];
    if (!in_array($status, $allowed_status)) {
        echo "Error: Invalid status value.";
        exit();
    }

    // ------------------ UPDATE STATUS FOR MULTIPLE ORDERS ------------------
    $placeholders = str_repeat('?,', count($order_ids) - 1) . '?';
    $sql = "UPDATE assign_work SET status = ? WHERE id IN ($placeholders)";
    
    $params = array_merge([$status], $order_ids);
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $affected_rows = $stmt->rowCount();
    
    if ($affected_rows === 0) {
        echo "Warning: No changes made. Tasks may not exist or status already '$status'.";
        exit();
    }

    // ------------------ NOTIFICATIONS, EMAILS & STAGE HISTORY ------------------
    $success_count = 0;
    
    foreach ($order_ids as $order_id) {
        // Fetch updated work
        $work_stmt = $pdo->prepare("SELECT * FROM assign_work WHERE id = ?");
        $work_stmt->execute([$order_id]);
        $work = $work_stmt->fetch(PDO::FETCH_ASSOC);

        if (!$work) continue;

        $customer_first_name = $work['customer_first_name'] ?? '';
        $order_number        = $work['order_number'] ?? $order_id;
        $assignee_id         = $work['member_id'];
        $assignee_email      = $work['assignee_email'];
        $team                = $work['team'];
        $customer_email      = $work['customer_email'];

        // ------------------ STAGE HISTORY ------------------
        $current_stage = 'Packing'; // Fixed for this script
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

        // ------------------ STAFF NOTIFICATION ------------------
        $message = '';
        if ($status === 'Assigned') {
            $message = "Order #{$order_number} has been assigned to {$assignee_email} (Team: {$team}, Member ID: {$assignee_id}) by {$member_name}";
        } elseif ($status === 'Progress') {
            $message = "Order #{$order_number} has been started by {$assignee_email} (Team: {$team}, Member ID: {$assignee_id})";
        } elseif ($status === 'Completed') {
            $message = "Order #{$order_number} has been completed by {$assignee_email} (Team: {$team}, Member ID: {$assignee_id})";
        }

        $notif_stmt = $pdo->prepare("
            INSERT INTO notifications (member_id, email, message, created_at)
            VALUES (:member_id, :email, :message, NOW())
        ");
        $notif_stmt->execute([
            ':member_id' => $assignee_id,
            ':email'     => $assignee_email,
            ':message'   => $message
        ]);

        // ------------------ CUSTOMER EMAIL ------------------
        if (!empty($customer_email)) {
            $subject = "";
            $body    = "";

            if ($status === 'Assigned') {
                $subject = "Order #{$order_number} Assigned";
                $body    = "Hello, {$customer_first_name}\n\nYour order #{$order_number} has been assigned and work will begin soon.\n\nThanks,\nTeam Packing -MG";
            } elseif ($status === 'Progress') {
                $subject = "Order #{$order_number} In Progress";
                $body    = "Hello, {$customer_first_name}\n\nYour order #{$order_number} is now being worked on.\n\nThanks,\nTeam Packing MG";
            } elseif ($status === 'Completed') {
                $subject = "Order #{$order_number} Completed";
                $body    = "Hello, {$customer_first_name}\n\nYour order #{$order_number} has been completed.\n\nThanks,\nTeam Packing MG";
            }

            sendCustomerMail($customer_email, $subject, $body);
        }

        $success_count++;
    }

    echo "Success: {$success_count} order(s) updated to {$status}, notifications sent and stage history recorded.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
