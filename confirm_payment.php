<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Database connection
    $conn = new mysqli("localhost", "root", "", "donations");

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Get transaction details
    $donation_id = $_POST['donation_id'];
    $transaction_reference = $_POST['transaction_reference'];

    // Update the donation status in the database
    $sql = "UPDATE donations SET payment_status='Completed', transaction_reference='$transaction_reference' WHERE id='$donation_id'";

    if ($conn->query($sql) === TRUE) {
        echo "Payment confirmed! Thank you for your donation.";
    } else {
        echo "Error: " . $conn->error;
    }

    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Confirm Payment</title>
</head>
<body>
    <h2>Confirm Payment</h2>
    <form method="post">
        <input type="hidden" name="donation_id" value="<?php echo $_GET['donation_id']; ?>">
        <input type="text" name="transaction_reference" placeholder="Transaction Reference Number" required><br><br>
        <button type="submit">Confirm Payment</button>
    </form>
</body>
</html>
