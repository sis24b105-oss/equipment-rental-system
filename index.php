<?php
require 'db.php';
$message = '';
$error = '';

// Handle new rental form submission (supports both existing and new customers)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_type = $_POST['customer_type']; // 'existing' or 'new'
    $equipment_id = $_POST['equipment_id'];
    $start_date = $_POST['start_date'];
    $expected_return_date = $_POST['expected_return_date'];
    $deposit_held = $_POST['deposit_held'];

    try {
        $pdo->beginTransaction();

        if ($customer_type === 'new') {
            // Insert new customer details first
            $full_name = trim($_POST['full_name']);
            $nic_number = trim($_POST['nic_number']);
            $phone = trim($_POST['phone']);

            $custStmt = $pdo->prepare("INSERT INTO customers (full_name, nic_number, phone) VALUES (?, ?, ?)");
            $custStmt->execute([$full_name, $nic_number, $phone]);
            $customer_id = $pdo->lastInsertId();
        } else {
            // Use selected existing customer
            $customer_id = $_POST['customer_id'];
        }

        // Insert new rental (fires trg_after_rental_insert automatically)
        $stmt = $pdo->prepare("
            INSERT INTO rentals (customer_id, equipment_id, start_date, expected_return_date, deposit_held)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$customer_id, $equipment_id, $start_date, $expected_return_date, $deposit_held]);

        $pdo->commit();
        $message = "Rental recorded successfully! Customer saved & equipment status updated to 'Rented'.";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = "Error: " . $e->getMessage();
    }
}

// Fetch customers and available equipment (using View)
$customers = $pdo->query("SELECT customer_id, full_name, nic_number FROM customers ORDER BY customer_id DESC")->fetchAll();
$available_equipment = $pdo->query("SELECT * FROM vw_available_equipment")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>New Rental - GearRent Pro</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <nav>
        <h1>⚡ GearRent Pro</h1>
        <ul>
            <li><a href="index.php" class="active">New Rental</a></li>
            <li><a href="return.php">Return & Inspection</a></li>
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

    <!-- New Rental Form -->
    <div class="card">
        <h2>Issue New Equipment Rental</h2>
        <form method="POST">
            <div class="form-grid">
                <!-- Customer Type Selector -->
                <div class="form-group">
                    <label>Customer Type</label>
                    <select name="customer_type" id="customerType" onchange="toggleCustomerFields()">
                        <option value="existing">Existing Customer</option>
                        <option value="new">+ New Customer</option>
                    </select>
                </div>

                <!-- Existing Customer Dropdown -->
                <div class="form-group" id="existingCustomerGroup">
                    <label>Select Customer</label>
                    <select name="customer_id" id="existingCustomerSelect" required>
                        <option value="">-- Choose Customer --</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= $c['customer_id'] ?>">
                                <?= htmlspecialchars($c['full_name']) ?> (<?= htmlspecialchars($c['nic_number']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- New Customer Inputs (Hidden by default) -->
                <div class="form-group new-cust-field" style="display:none;">
                    <label>Customer Full Name</label>
                    <input type="text" name="full_name" id="newFullName" placeholder="e.g., Kasun Jayasuriya">
                </div>

                <div class="form-group new-cust-field" style="display:none;">
                    <label>NIC Number</label>
                    <input type="text" name="nic_number" id="newNic" placeholder="e.g., 200112345678">
                </div>

                <div class="form-group new-cust-field" style="display:none;">
                    <label>Phone Number</label>
                    <input type="text" name="phone" id="newPhone" placeholder="e.g., 0771234567">
                </div>

                <!-- Equipment & Rental Details -->
                <div class="form-group">
                    <label>Select Available Equipment</label>
                    <select name="equipment_id" id="equipmentSelect" required onchange="updateDeposit()">
                        <option value="" data-deposit="">-- Choose Equipment --</option>
                        <?php foreach ($available_equipment as $eq): ?>
                            <option value="<?= $eq['equipment_id'] ?>" data-deposit="<?= $eq['deposit_amount'] ?>">
                                <?= htmlspecialchars($eq['equipment_name']) ?> (Rs. <?= number_format($eq['daily_rate'], 2) ?>/day)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Start Date</label>
                    <input type="date" name="start_date" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="form-group">
                    <label>Expected Return Date</label>
                    <input type="date" name="expected_return_date" required>
                </div>

                <div class="form-group">
                    <label>Security Deposit Held (Rs.)</label>
                    <input type="number" step="0.01" name="deposit_held" id="depositInput" required>
                </div>
            </div>
            <button type="submit">Confirm Rental</button>
        </form>
    </div>

    <!-- Available Equipment Table (From View) -->
    <div class="card">
        <h2>Currently Available Equipment (Live View)</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Equipment Name</th>
                    <th>Serial Number</th>
                    <th>Daily Rate (Rs.)</th>
                    <th>Standard Deposit (Rs.)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($available_equipment as $eq): ?>
                    <tr>
                        <td>#<?= $eq['equipment_id'] ?></td>
                        <td><?= htmlspecialchars($eq['equipment_name']) ?></td>
                        <td><?= htmlspecialchars($eq['serial_number']) ?></td>
                        <td><?= number_format($eq['daily_rate'], 2) ?></td>
                        <td><?= number_format($eq['deposit_amount'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Toggle between Existing Customer dropdown and New Customer input fields
function toggleCustomerFields() {
    const type = document.getElementById('customerType').value;
    const existingGroup = document.getElementById('existingCustomerGroup');
    const existingSelect = document.getElementById('existingCustomerSelect');
    const newFields = document.querySelectorAll('.new-cust-field');
    
    const newName = document.getElementById('newFullName');
    const newNic = document.getElementById('newNic');
    const newPhone = document.getElementById('newPhone');

    if (type === 'new') {
        existingGroup.style.display = 'none';
        existingSelect.required = false;
        newFields.forEach(el => el.style.display = 'flex');
        newName.required = true;
        newNic.required = true;
        newPhone.required = true;
    } else {
        existingGroup.style.display = 'flex';
        existingSelect.required = true;
        newFields.forEach(el => el.style.display = 'none');
        newName.required = false;
        newNic.required = false;
        newPhone.required = false;
    }
}

// Auto-fill standard deposit when equipment is selected
function updateDeposit() {
    const select = document.getElementById('equipmentSelect');
    const selectedOption = select.options[select.selectedIndex];
    document.getElementById('depositInput').value = selectedOption.getAttribute('data-deposit') || '';
}
</script>
</body>
</html>