<?php
// Start output buffering
ob_start();

// Handle payment confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_payment'])) {
    $donation_id = $_POST['donation_id'];
    $admin_notes = $_POST['admin_notes'] ?? '';
    
    $conn = new mysqli("localhost", "root", "", "donations");
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    $stmt = $conn->prepare("UPDATE donations SET payment_status = 'Confirmed', confirmed_by_admin = 1, admin_notes = ?, confirmed_date = NOW() WHERE id = ?");
    $stmt->bind_param("si", $admin_notes, $donation_id);
    
    if ($stmt->execute()) {
        $success = "Payment confirmed successfully!";
    } else {
        $error = "Error confirming payment: " . $conn->error;
    }
    
    $stmt->close();
    $conn->close();
}

// Handle filter
$filter = $_GET['filter'] ?? 'all';

// Get donation statistics
$conn = new mysqli("localhost", "root", "", "donations");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Total statistics
$total_donations = $conn->query("SELECT COUNT(*) as count, COALESCE(SUM(amount), 0) as total FROM donations")->fetch_assoc();
$pending_donations = $conn->query("SELECT COUNT(*) as count FROM donations WHERE payment_status = 'Pending'")->fetch_assoc();
$confirmed_donations = $conn->query("SELECT COUNT(*) as count, COALESCE(SUM(amount), 0) as total FROM donations WHERE payment_status = 'Confirmed'")->fetch_assoc();

// Build query based on filter
$query = "SELECT * FROM donations";
if ($filter === 'pending') {
    $query .= " WHERE payment_status = 'Pending'";
} elseif ($filter === 'confirmed') {
    $query .= " WHERE payment_status = 'Confirmed'";
}
$query .= " ORDER BY payment_date DESC";

$donations_result = $conn->query($query);
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donation Dashboard - Touch One Life CBO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #6a11cb;
            --secondary-color: #8a2be2;
        }
        body {
            background: linear-gradient(to right, #fdfbfb, #f5f0ff);
            font-family: 'Poppins', sans-serif;
        }
        .stat-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(106, 17, 203, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(106, 17, 203, 0.2);
        }
        .table-responsive {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(106, 17, 203, 0.1);
            overflow: hidden;
        }
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
            padding: 0.35rem 0.75rem;
            border-radius: 50px;
            font-size: 0.875rem;
            font-weight: 500;
        }
        .status-confirmed {
            background-color: #d4edda;
            color: #155724;
            padding: 0.35rem 0.75rem;
            border-radius: 50px;
            font-size: 0.875rem;
            font-weight: 500;
        }
        .status-completed {
            background-color: #d1ecf1;
            color: #0c5460;
            padding: 0.35rem 0.75rem;
            border-radius: 50px;
            font-size: 0.875rem;
            font-weight: 500;
        }
        .btn-confirm {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            border-radius: 50px;
            padding: 0.5rem 1.25rem;
            font-weight: 500;
            transition: all 0.3s ease;
            color: white;
        }
        .btn-confirm:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(106, 17, 203, 0.4);
            background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
            color: white;
        }
        .nav-tabs .nav-link {
            border: none;
            color: #6c757d;
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            margin: 0 0.25rem;
        }
        .nav-tabs .nav-link.active {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }
        .text-gradient {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#">
                <i class="fas fa-hand-holding-heart me-2"></i>Touch One Life CBO
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php"><i class="fas fa-home me-1"></i> Public Site</a>
                <a class="nav-link active" href="dashboard.php"><i class="fas fa-tachometer-alt me-1"></i> Dashboard</a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center">
                    <h1 class="display-4 fw-bold text-gradient">Donation Dashboard</h1>
                    <span class="text-muted"><?php echo date('F j, Y'); ?></span>
                </div>
                <p class="lead text-muted">Manage and confirm donation payments</p>
            </div>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="row mb-5">
            <div class="col-md-3 mb-4">
                <div class="stat-card card text-white bg-primary">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title mb-1">Total Donations</h6>
                                <h3 class="mb-0"><?php echo $total_donations['count']; ?></h3>
                                <small>Ksh <?php echo number_format($total_donations['total'], 2); ?></small>
                            </div>
                            <i class="fas fa-donate fa-2x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-4">
                <div class="stat-card card text-white bg-warning">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title mb-1">Pending Payments</h6>
                                <h3 class="mb-0"><?php echo $pending_donations['count']; ?></h3>
                            </div>
                            <i class="fas fa-clock fa-2x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-4">
                <div class="stat-card card text-white bg-success">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title mb-1">Confirmed Payments</h6>
                                <h3 class="mb-0"><?php echo $confirmed_donations['count']; ?></h3>
                                <small>Ksh <?php echo number_format($confirmed_donations['total'], 2); ?></small>
                            </div>
                            <i class="fas fa-check-circle fa-2x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-4">
                <div class="stat-card card text-white bg-info">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title mb-1">Conversion Rate</h6>
                                <h3 class="mb-0">
                                    <?php 
                                    $rate = $total_donations['count'] > 0 ? ($confirmed_donations['count'] / $total_donations['count']) * 100 : 0;
                                    echo number_format($rate, 1); 
                                    ?>%
                                </h3>
                            </div>
                            <i class="fas fa-chart-line fa-2x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Tabs -->
        <ul class="nav nav-tabs mb-4" id="donationTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <a href="?filter=all" class="nav-link <?php echo $filter === 'all' ? 'active' : ''; ?>">
                    <i class="fas fa-list me-2"></i>All Donations
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a href="?filter=pending" class="nav-link <?php echo $filter === 'pending' ? 'active' : ''; ?>">
                    <i class="fas fa-clock me-2"></i>Pending
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a href="?filter=confirmed" class="nav-link <?php echo $filter === 'confirmed' ? 'active' : ''; ?>">
                    <i class="fas fa-check-circle me-2"></i>Confirmed
                </a>
            </li>
        </ul>

        <!-- Donations Table -->
        <div class="card border-0">
            <div class="card-header bg-white border-0 py-3">
                <h5 class="mb-0"><i class="fas fa-table me-2"></i>Donations List</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Donor Name</th>
                                <th>Email</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Transaction Ref</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($donations_result->num_rows > 0): ?>
                                <?php while ($donation = $donations_result->fetch_assoc()): ?>
                                <tr>
                                    <td><strong>#<?php echo $donation['id']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($donation['donor_name']); ?></td>
                                    <td><?php echo htmlspecialchars($donation['donor_email']); ?></td>
                                    <td><strong>Ksh <?php echo number_format($donation['amount'], 2); ?></strong></td>
                                    <td>
                                        <span class="status-<?php echo strtolower($donation['payment_status']); ?>">
                                            <?php echo $donation['payment_status']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $donation['transaction_reference'] ?: 'N/A'; ?></td>
                                    <td><?php echo date('M j, Y H:i', strtotime($donation['payment_date'])); ?></td>
                                    <td>
                                        <?php if ($donation['payment_status'] === 'Pending'): ?>
                                        <button class="btn btn-confirm btn-sm" data-bs-toggle="modal" data-bs-target="#confirmModal<?php echo $donation['id']; ?>">
                                            <i class="fas fa-check me-1"></i> Confirm
                                        </button>
                                        <?php else: ?>
                                        <span class="text-muted"><i class="fas fa-check-circle text-success me-1"></i>Confirmed</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>

                                <!-- Confirmation Modal -->
                                <div class="modal fade" id="confirmModal<?php echo $donation['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Confirm Payment</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form method="post">
                                                <div class="modal-body">
                                                    <div class="alert alert-info">
                                                        <i class="fas fa-info-circle me-2"></i>
                                                        Confirm that you have received payment for this donation.
                                                    </div>
                                                    
                                                    <div class="mb-3">
                                                        <label class="form-label"><strong>Donation Details:</strong></label>
                                                        <div class="border rounded p-3">
                                                            <div class="row">
                                                                <div class="col-6">
                                                                    <small class="text-muted">Donor Name</small>
                                                                    <div><?php echo htmlspecialchars($donation['donor_name']); ?></div>
                                                                </div>
                                                                <div class="col-6">
                                                                    <small class="text-muted">Amount</small>
                                                                    <div class="fw-bold">Ksh <?php echo number_format($donation['amount'], 2); ?></div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    
                                                    <input type="hidden" name="donation_id" value="<?php echo $donation['id']; ?>">
                                                    <div class="mb-3">
                                                        <label for="admin_notes<?php echo $donation['id']; ?>" class="form-label">Notes (optional):</label>
                                                        <textarea class="form-control" id="admin_notes<?php echo $donation['id']; ?>" name="admin_notes" rows="3" placeholder="Add any notes about this payment confirmation..."></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" name="confirm_payment" class="btn btn-success">
                                                        <i class="fas fa-check me-1"></i> Confirm Payment
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5">
                                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">No donations found</h5>
                                        <p class="text-muted">No donations match your current filter.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mt-5">
            <div class="col-12">
                <div class="card border-0">
                    <div class="card-body text-center py-4">
                        <h5 class="card-title mb-3">Quick Actions</h5>
                        <div class="d-flex justify-content-center gap-3">
                            <a href="index.php" class="btn btn-outline-primary">
                                <i class="fas fa-plus me-2"></i>New Donation
                            </a>
                            <a href="dashboard.php?filter=pending" class="btn btn-outline-warning">
                                <i class="fas fa-clock me-2"></i>View Pending
                            </a>
                            <a href="dashboard.php?filter=confirmed" class="btn btn-outline-success">
                                <i class="fas fa-check-circle me-2"></i>View Confirmed
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white mt-5 py-4">
        <div class="container">
            <div class="text-center">
                <p class="mb-0">&copy; 2025 Touch One Life CBO. All rights reserved.</p>
                <small class="text-muted">Donation Management Dashboard</small>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-dismiss alerts after 5 seconds
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                new bootstrap.Alert(alert).close();
            });
        }, 5000);
    </script>
</body>
</html>
<?php ob_end_flush(); ?>