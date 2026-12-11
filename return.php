<?php
require 'db.php';
$message = '';
$error = '';

// Handle equipment return and settlement via Stored Procedure
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rental_id = $_POST['rental_id'];
    $actual_return_date = $_POST['actual_return_date'];
    $condition_status = $_POST['condition_status'];
    $damage_fee = $_POST['damage_fee'] !== '' ? $_POST['damage_fee'] : 0.00;
    $notes = $_POST['notes'];

    try {
        // Call the Stored Procedure (handles Transaction, Late Fee, Inspection, Settlement & Trigger)
        $stmt = $pdo->prepare("CALL sp_process_return_and_settle(?, ?, ?, ?, ?)");
        $stmt->execute([$rental_id, $actual_return_date, $condition_status, $damage_fee, $notes]);
        
        $message = "Equipment returned and deposit settled successfully! Check the Settlements tab for details.";
    } catch (PDOException $e) {
        $error = "Settlement Error: " . $e->getMessage();
    }
}

// Fetch active rentals from the View
$active_rentals = $pdo->query("SELECT * FROM vw_active_rentals")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Return & Inspection - GearRent Pro</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <nav>
        <h1>⚡ GearRent Pro</h1>
        <ul>
            <li><a href="index.php">New Rental</a></li>
            <li><a href="return.php" class="active">Return & Inspection</a></li>
            <li><a href="settlements.php">Settlements</a></li>
            <li><a href="manage.php">Manage Equipment</a></li>
        </ul>
    </nav>

    <?php if ($message): ?>
        <div class="alert"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert" style="background: rgba(239, 68, 68, 0.15); border-color: #ef4444; color: #fca5a5;">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <!-- Return & Inspection Form -->
    <div class="card">
        <h2>Process Equipment Return & Inspection</h2>
        <form method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <label>Select Active Rental</label>
                    <select name="rental_id" required>
                        <option value="">-- Choose Active Rental --</option>
                        <?php foreach ($active_rentals as $ar): ?>
                            <option value="<?= $ar['rental_id'] ?>">
                                #<?= $ar['rental_id'] ?> - <?= htmlspecialchars($ar['equipment_name']) ?> (<?= htmlspecialchars($ar['customer_name']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Actual Return Date</label>
                    <input type="date" name="actual_return_date" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="form-group">
                    <label>Equipment Condition</label>
                    <select name="condition_status" id="conditionSelect" required onchange="toggleDamageFee()">
                        <option value="Good">Good (No Damage)</option>
                        <option value="Minor_Damage">Minor Damage</option>
                        <option value="Major_Damage">Major Damage</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Damage Fee (Rs.)</label>
                    <input type="number" step="0.01" name="damage_fee" id="damageFeeInput" value="0.00" readonly>
                </div>

                <div class="form-group" style="grid-column: 1 / -1;">
                    <label>Inspection Notes</label>
                    <input type="text" name="notes" placeholder="e.g., Returned in good working order / Scratch on body">
                </div>
            </div>
            <button type="submit">Complete Inspection & Settle Deposit</button>
        </form>
    </div>

    <!-- Active Rentals Table (From View) -->
    <div class="card">
        <h2>Currently Active Rentals (Live View)</h2>
        <table>
            <thead>
                <tr>
                    <th>Rental ID</th>
                    <th>Customer</th>
                    <th>Phone</th>
                    <th>Equipment</th>
                    <th>Start Date</th>
                    <th>Expected Return</th>
                    <th>Deposit Held (Rs.)</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($active_rentals)): ?>
                    <tr><td colspan="7" style="text-align:center; color:#94a3b8;">No active rentals at the moment.</td></tr>
                <?php else: ?>
                    <?php foreach ($active_rentals as $ar): ?>
                        <tr>
                            <td>#<?= $ar['rental_id'] ?></td>
                            <td><?= htmlspecialchars($ar['customer_name']) ?></td>
                            <td><?= htmlspecialchars($ar['customer_phone']) ?></td>
                            <td><?= htmlspecialchars($ar['equipment_name']) ?> (<?= htmlspecialchars($ar['serial_number']) ?>)</td>
                            <td><?= $ar['start_date'] ?></td>
                            <td><?= $ar['expected_return_date'] ?></td>
                            <td><?= number_format($ar['deposit_held'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Enable or lock Damage Fee input based on condition
function toggleDamageFee() {
    const condition = document.getElementById('conditionSelect').value;
    const feeInput = document.getElementById('damageFeeInput');
    if (condition === 'Good') {
        feeInput.value = '0.00';
        feeInput.readOnly = true;
    } else {
        feeInput.readOnly = false;
        feeInput.focus();
    }
}
</script>
</body>
</html>