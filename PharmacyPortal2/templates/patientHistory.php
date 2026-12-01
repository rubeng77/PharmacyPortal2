<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Patient History — Student TODO | Pharmacy Portal 2.0</title>
</head>

<body>
    <header>
        <h1>Patient History — Student TODO</h1>
        <nav><a href="index.php">Home</a> | <a href="index.php?action=addPrescription">Add Prescription</a> | <a
                href="index.php?action=viewPrescription">View Prescriptions</a> | <a
                href="index.php?action=viewInventory">Inventory</a></nav>
    </header>
    <main>
        <form method="get" action="index.php"><input type="hidden" name="action" value="patientHistory">
            <label>Patient ID <input type="number" name="patient_id" min="1" required></label><button
                type="submit">Search</button>
        </form>
                <?php if (isset($error)): ?>
            <p style="color: red;"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <?php if (isset($history)): ?>
            <?php if (count($history) == 0): ?>
                <p>No prescriptions found for this patient.</p>
            <?php else: ?>
                <h2>Prescriptions for <?= htmlspecialchars($history[0]['userName']) ?></h2>
                <table border="1" cellpadding="6">
                    <tr>
                        <th>Prescription ID</th>
                        <th>Medication</th>
                        <th>Dosage</th>
                        <th>Date</th>
                        <th>Instructions</th>
                        <th>Quantity</th>
                        <th>Refills</th>
                    </tr>
                    <?php foreach ($history as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['prescriptionId']) ?></td>
                            <td><?= htmlspecialchars($row['medicationName']) ?></td>
                            <td><?= htmlspecialchars($row['dosage']) ?></td>
                            <td><?= htmlspecialchars($row['prescribedDate']) ?></td>
                            <td><?= htmlspecialchars($row['dosageInstructions']) ?></td>
                            <td><?= htmlspecialchars($row['quantity']) ?></td>
                            <td><?= htmlspecialchars($row['refillCount']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>

</html>