<?php
include("db.php");

echo "<h3>Fixing commission types...</h3>";

$countUpdated = 0;

// Fetch all commissions
$result = $con->query("SELECT id, level, amount, type FROM commissions");

while ($row = $result->fetch_assoc()) {
    $id = (int)$row['id'];
    $level = (int)$row['level'];
    $amount = (float)$row['amount'];  // convert to float safely
    $currentType = $row['type'];

    // Decide new type
    $newType = 'commission';

    // Bonus if level = 0 and amount is exactly 500.00 or 250.00
    if ($level === 0 && (abs($amount - 500.00) < 0.01 || abs($amount - 250.00) < 0.01)) {
        $newType = 'bonus';
    }

    if ($currentType !== $newType) {
        $stmt = $con->prepare("UPDATE commissions SET type = ? WHERE id = ?");
        $stmt->bind_param("si", $newType, $id);
        if ($stmt->execute()) {
            echo "<p style='color:green;'>✅ Updated ID $id: $currentType → $newType</p>";
            $countUpdated++;
        } else {
            echo "<p style='color:red;'>❌ Error updating ID $id: " . $stmt->error . "</p>";
        }
    }
}

echo "<hr><strong>🔁 Total commission types updated: $countUpdated</strong>";
?>
