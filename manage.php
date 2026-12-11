<?php
require 'db.php';
$message = '';

// Add new equipment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_equipment'])) {
    $name = trim($_POST['equipment_name']);
    $serial = trim($_POST['serial_number']);
    $rate = $_POST['daily_rate'];
    $deposit = $_POST['deposit_amount'];

    $stmt = $pdo->prepare("INSERT INTO equipment (equipment_name, serial_number, daily_rate, deposit_amount) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $serial, $rate, $deposit]);
    $message = "New equipment added successfully!";
}

// Mark damaged equipment as Available after repair
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['repair_id'])) {
    $stmt = $pdo->prepare("UPDATE equipment SET status = 'Available' WHERE equipment_id = ?");
    $stmt->execute([$_POST['repair_id']]);
    $message = "Equipment status updated to 'Available'!";
}

$all_equipment = $pdo->query("SELECT * FROM equipment ORDER BY equipment_id DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Equipment - GearRent Pro</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <nav>
        <h1>⚡ GearRent Pro</h1>
        <ul>
            <li><a href="index.php">New Rental</a></li>
            <li><a href="return.php">Return & Inspection</a></li>
            <li><a href="settlements.php">Settlements</a></li>
            <li><a href="manage.php" class="active">Manage Equipment</a></li>
        </ul>
    </nav>

    <?php if ($message): ?>
        <div class="alert"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div class="card">
        <h2>Add New Equipment</h2>
        <form method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <label>Equipment Name</label>
                    <input type="text" name="equipment_name" placeholder="e.g., GoPro Hero 12" required>
                </div>
                <div class="form-group">
                    <label>Serial Number</label>
                    <input type="text" name="serial_number" placeholder="e.g., SN-GPRO-005" required>
                </div>
                <div class="form-group">
                    <label>Daily Rate (Rs.)</label>
                    <input type="number" step="0.01" name="daily_rate" required>
                </div>
                <div class="form-group">
                    <label>Standard Deposit (Rs.)</label>
                    <input type="number" step="0.01" name="deposit_amount" required>
                </div>
            </div>
            <button type="submit" name="add_equipment">Add Equipment</button>
        </form>
    </div>

    <div class="card">
        <h2>All Equipment Inventory</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Serial</th>
                    <th>Daily Rate</th>
                    <th>Deposit</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($all_equipment as $eq): ?>
                    <tr>
                        <td>#<?= $eq['equipment_id'] ?></td>
                        <td><?= htmlspecialchars($eq['equipment_name']) ?></td>
                        <td><?= htmlspecialchars($eq['serial_number']) ?></td>
                        <td><?= number_format($eq['daily_rate'], 2) ?></td>
                        <td><?= number_format($eq['deposit_amount'], 2) ?></td>
                        <td>
                            <span class="badge <?= $eq['status'] === 'Available' ? 'badge-green' : 'badge-red' ?>">
                                <?= $eq['status'] ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($eq['status'] === 'Damaged'): ?>
                                <form method="POST" style="margin:0;">
                                    <input type="hidden" name="repair_id" value="<?= $eq['equipment_id'] ?>">
                                    <button type="submit" style="margin:0; padding:6px 12px; font-size:0.8rem;">Mark Repaired</button>
                                </form>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>