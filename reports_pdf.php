<?php
require_once 'config/config.php';
requireLogin();

$date_start = $_GET['date_start'] ?? '';
$date_end = $_GET['date_end'] ?? '';

$conn = getDBConnection();
$query = "SELECT o.id, o.order_number, o.total_amount, o.date_added, u.full_name as cashier_name, 
          COUNT(oi.id) as item_count 
          FROM orders o 
          LEFT JOIN users u ON o.cashier_id = u.id 
          LEFT JOIN order_items oi ON o.id = oi.order_id 
          WHERE 1=1";

if ($date_start) $query .= " AND DATE(o.date_added) >= '$date_start'";
if ($date_end) $query .= " AND DATE(o.date_added) <= '$date_end'";

$query .= " GROUP BY o.id ORDER BY o.date_added DESC";
$result = $conn->query($query);

$transactions = [];
$total_sum = 0;
while ($row = $result->fetch_assoc()) {
    $transactions[] = $row;
    $total_sum += floatval($row['total_amount']);
}
$conn->close();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Transaction Report</title>
    <style>
        body { font-family: Arial; font-size: 12px; }
        h1 { text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #361f10; color: white; }
        .total-row { background-color: #8B6B4D; color: white; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Samgyupiee - Transaction Report</h1>
    <p><strong>Period:</strong> <?php echo $date_start ?: 'All'; ?> to <?php echo $date_end ?: 'All'; ?></p>
    <p><strong>Generated:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
    
    <table>
        <tr>
            <th>Order Number</th>
            <th>Date</th>
            <th>Cashier</th>
            <th>Items</th>
            <th>Total (PHP)</th>
        </tr>
        <?php foreach ($transactions as $t): ?>
        <tr>
            <td><?php echo htmlspecialchars($t['order_number']); ?></td>
            <td><?php echo date('Y-m-d H:i:s', strtotime($t['date_added'])); ?></td>
            <td><?php echo htmlspecialchars($t['cashier_name'] ?? 'N/A'); ?></td>
            <td><?php echo $t['item_count']; ?></td>
            <td>₱<?php echo number_format($t['total_amount'], 2); ?></td>
        </tr>
        <?php endforeach; ?>
        <tr class="total-row">
            <td colspan="4" style="text-align: right;"><strong>TOTAL:</strong></td>
            <td><strong>₱<?php echo number_format($total_sum, 2); ?></strong></td>
        </tr>
    </table>
    <script>
        window.onload = function() { window.print(); };
    </script>
</body>
</html>

