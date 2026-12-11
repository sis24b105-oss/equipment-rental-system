<?php
require 'db.php';

// Fetch complete settlement history with customer, equipment, and inspection details
$query = "
    SELECT 
        s.settlement_id,
        r.rental_id,
        c.full_name AS customer_name,
        e.equipment_name,
        r.deposit_held,
        s.total_rental_fee,
        s.late_fee,
        s.damage_fee,
        s.deposit_refunded,
        s.extra_amount_due,
        i.condition_status,
        s.settled_at
    FROM settlements s
    JOIN rentals r ON s.rental_id = r.rental_id
    JOIN customers c ON r.customer_id = c.customer_id
    JOIN equipment e ON r.equipment_id = e.equipment_id
    LEFT JOIN inspections i ON r.rental_id = i.rental_id
    ORDER BY s.settled_at DESC
";
$settlements = $pdo->query($query)->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Settlements Report - GearRent Pro</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <nav>
        <h1>⚡ GearRent Pro</h1>
        <ul>
            <li><a href="index.php">New Rental</a></li>
            <li><a href="return.php">Return & Inspection</a></li>
            <li><a href="settlements.php" class="active">Settlements</a></li>
            <li><a href="manage.php">Manage Equipment</a></li>
        </ul>
    </nav>

    <div class="card">
        <h2>Deposit Settlements & Final Financial Report</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Equipment</th>
                    <th>Condition</th>
                    <th>Deposit (Rs.)</th>
                    <th>Rent Fee</th>
                    <th>Late Fee</th>
                    <th>Damage Fee</th>
                    <th>Refunded</th>
                    <th>Extra Due</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($settlements)): ?>
                    <tr><td colspan="10" style="text-align:center; color:#94a3b8;">No settlements recorded yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($settlements as $s): ?>
                        <tr>
                            <td>#<?= $s['settlement_id'] ?></td>
                            <td><?= htmlspecialchars($s['customer_name']) ?></td>
                            <td><?= htmlspecialchars($s['equipment_name']) ?></td>
                            <td>
                                <span class="badge <?= $s['condition_status'] === 'Good' ? 'badge-green' : 'badge-red' ?>">
                                    <?= htmlspecialchars($s['condition_status']) ?>
                                </span>
                            </td>
                            <td><?= number_format($s['deposit_held'], 2) ?></td>
                            <td><?= number_format($s['total_rental_fee'], 2) ?></td>
                            <td><?= number_format($s['late_fee'], 2) ?></td>
                            <td><?= number_format($s['damage_fee'], 2) ?></td>
                            <td style="color: #4ade80; font-weight: bold;"><?= number_format($s['deposit_refunded'], 2) ?></td>
                            <td style="color: #f87171; font-weight: bold;"><?= number_format($s['extra_amount_due'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>