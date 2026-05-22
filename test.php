<?php
// ─── test.php — run this in browser to diagnose ───────────────
require_once 'config.php';
$conn = getConnection();

echo "<h2>1. Connection</h2><p style='color:green'>OK</p>";

echo "<h2>2. Tables</h2><pre>";
$r = $conn->query("SHOW TABLES");
while($row = $r->fetch_row()) echo $row[0]."\n";
echo "</pre>";

echo "<h2>3. dentists table structure</h2><pre>";
$r = $conn->query("DESCRIBE dentists");
while($row = $r->fetch_assoc()) print_r($row);
echo "</pre>";

echo "<h2>4. Try INSERT directly</h2>";
$stmt = $conn->prepare("INSERT INTO dentists (dentist_name, clinic_name, contact_number, address) VALUES (?, ?, ?, ?)");
if (!$stmt) {
    echo "<p style='color:red'>Prepare failed: ".$conn->error."</p>";
} else {
    $name = 'Test Dentist'; $clinic = 'Test Clinic'; $contact = '09123456789'; $address = 'Tagum City';
    $stmt->bind_param("ssss", $name, $clinic, $contact, $address);
    if ($stmt->execute()) {
        echo "<p style='color:green'>INSERT OK — ID: ".$conn->insert_id."</p>";
        // Clean up
        $conn->query("DELETE FROM dentists WHERE dentist_name = 'Test Dentist'");
    } else {
        echo "<p style='color:red'>INSERT failed: ".$stmt->error."</p>";
    }
    $stmt->close();
}

echo "<h2>5. POST simulation (add_dentist action)</h2>";
$_POST['action'] = 'add_dentist';
$_POST['dentist_name'] = 'Test Dr.';
$_POST['clinic_name'] = '';
$_POST['contact'] = '';
$_POST['address'] = '';
ob_start();
include 'insert.php';
$output = ob_get_clean();
echo "<pre>".htmlspecialchars($output)."</pre>";

$conn->close();
?>
