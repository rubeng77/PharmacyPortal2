<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Low Stock — Student TODO | Pharmacy Portal 2.0</title>
</head>

<body>
    <header>
        <h1>Low Stock — Student TODO</h1>
        <nav><a href="index.php">Home</a> | <a href="index.php?action=addPrescription">Add Prescription</a> | <a
                href="index.php?action=viewPrescription">View Prescriptions</a> | <a
                href="index.php?action=viewInventory">Inventory</a></nav>
    </header>
    <main>
        <form method="get" action="index.php"><input type="hidden" name="action" value="lowStock">
            <label>Threshold <input type="number" name="threshold" min="0" value="10" required></label><button
                type="submit">Show</button>
        </form>
                <?php if (isset($error)): ?>
            <p style="color: red;"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <?php if (isset($lowStock)): ?>
            <?php if (count($lowStock) == 0): ?>
                <p>No medications are low on stock.</p>
            <?php else: ?>
                <table border="1" cellpadding="6">
                    <tr>
                        <th>Medication ID</th>
                        <th>Medication</th>
                        <th>Dosage</th>
                        <th>Quantity Available</th>
                    </tr>
                    <?php foreach ($lowStock as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['medicationId']) ?></td>
                            <td><?= htmlspecialchars($row['medicationName']) ?></td>
                            <td><?= htmlspecialchars($row['dosage']) ?></td>
                            <td><?= htmlspecialchars($row['quantityAvailable']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>

</html>