<?php
session_start();
if (!isset($_SESSION['manager_logged_in']) || $_SESSION['manager_logged_in'] !== true) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

$host1 = 'localhost';
$dbname1 = 'hotelpavieshpark_modern';
$username1 = 'hotelpavieshpark_gifts';
$password1 = 'Developer@2025';

$host2 = 'localhost';
$dbname2 = 'hotelpavieshpark_saas_app';
$username2 = 'hotelpavieshpark_admin';
$password2 = 'Developer@2025';

try {
    $pdo1 = new PDO("mysql:host=$host1;dbname=$dbname1;charset=utf8", $username1, $password1);
    $pdo1->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $pdo2 = new PDO("mysql:host=$host2;dbname=$dbname2;charset=utf8", $username2, $password2);
    $pdo2->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode(['error' => 'DB connection failed']);
    exit;
}

// Dashboard stats
$stats_data = ['total_orders'=>0,'designer'=>0,'packing'=>0,'dispatch'=>0,'tracking'=>0,'delivered'=>0];
try {
    $stmt = $pdo1->query("SELECT COUNT(*) AS total FROM custom_orders");
    $stats_data['total_orders'] = (int)($stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

    $stmt = $pdo2->query("SELECT LOWER(TRIM(role)) AS role_name, COUNT(*) AS total_count FROM staff_users GROUP BY role_name");
    $role_counts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $role_map = ['designer'=>'designer','packing'=>'packing','dispatch'=>'dispatch','tracking'=>'tracking','delivery'=>'delivered'];
    foreach($role_counts as $row){
        $role = $row['role_name'];
        if(isset($role_map[$role])){
            $stats_data[$role_map[$role]] = (int)($row['total_count'] ?? 0);
        }
    }
} catch(PDOException $e){}

// Team workload (started tasks only)
$allTeams = ['designer','packing','dispatch','tracking','delivery'];
$team_workload = [];
foreach($allTeams as $team){
    try {
        $stmt = $pdo2->prepare("SELECT COUNT(*) AS active_tasks, COUNT(DISTINCT member_id) AS member_count FROM assign_work WHERE LOWER(team) = :team AND started_at IS NOT NULL AND status != 'completed'");
        $stmt->execute(['team'=>$team]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        $team_workload[$team] = [
            'active_tasks'=>(int)($res['active_tasks']??0),
            'member_count'=>(int)($res['member_count']??0),
            'color'=>'blue'
        ];
    } catch(PDOException $e){
        $team_workload[$team] = ['active_tasks'=>0,'member_count'=>0,'color'=>'gray'];
    }
}

echo json_encode(['stats'=>$stats_data,'team'=>$team_workload]);
