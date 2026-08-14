<?php
// export_excel.php
session_start();
require_once 'db.php';
require_once 'auth.php';

// Guard for Admin users
requireRole('admin');

// File header stream configuration for Excel download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=dodo_orders_' . date('Y-m-d') . '.csv');

$output = fopen('php://output', 'w');

// Set Header Column Titles
fputcsv($output, ['Order ID', 'Customer Name', 'Email', 'Tracking Code', 'Total Amount', 'Status', 'Payment Status', 'Created At']);

// Fetch Orders Data
$sql = "SELECT o.id, u.name, u.email, o.tracking_code, o.total_amount, o.status, o.payment_status, o.created_at 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        ORDER BY o.id DESC";

$stmt = $pdo->query($sql);

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, $row);
}

fclose($output);
exit();
?>