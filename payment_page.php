<?php
// Start output buffering at the very beginning
ob_start();

// Check if form was submitted to confirm payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['transaction_reference'])) {
    $donation_id = $_POST['donation_id'];
    $transaction_reference = $_POST['transaction_reference'];
    
    // Database connection
    $conn = new mysqli("localhost", "root", "", "donations");
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    // Check if transaction_reference column exists, if not, add it
    $column_check = $conn->query("SHOW COLUMNS FROM donations LIKE 'transaction_reference'");
    if ($column_check->num_rows === 0) {
        $conn->query("ALTER TABLE donations ADD COLUMN transaction_reference VARCHAR(100) NULL AFTER amount");
    }
    
    // Update the donation with transaction reference
    $stmt = $conn->prepare("UPDATE donations SET transaction_reference = ? WHERE id = ?");
    $stmt->bind_param("si", $transaction_reference, $donation_id);
    
    if ($stmt->execute()) {
        // Redirect to success page
        header("Location: confirmation_page.php?donation_id=" . $donation_id);
        exit();
    } else {
        $error = "Error saving transaction reference: " . $conn->error;
    }
    
    $stmt->close();
    $conn->close();
}

// Check if donation_id is provided in URL
if (isset($_GET['donation_id'])) {
    $donation_id = $_GET['donation_id'];

    // Database connection
    $conn = new mysqli("localhost", "root", "", "donations");

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Fetch donation details
    $sql = "SELECT * FROM donations WHERE id = '$donation_id'";
    $result = $conn->query($sql);
    $donation = $result->fetch_assoc();

    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Details - Touch One Life CBO</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #6a11cb;
            --secondary-color: #8a2be2;
            --accent-color: #9370db;
            --light-bg: #f8f9fa;
            --dark-text: #2d3748;
            --purple-light: #e6e6fa;
            --purple-dark: #4b0082;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(to right, #fdfbfb, #f5f0ff);
            color: var(--dark-text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .navbar {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        .main-container {
            flex: 1;
        }
        
        .donation-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(106, 17, 203, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            overflow: hidden;
        }
        
        .donation-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(106, 17, 203, 0.2);
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-bottom: none;
            padding: 1.5rem;
        }
        
        .bank-details {
            background-color: var(--purple-light);
            border-left: 4px solid var(--accent-color);
            border-radius: 8px;
            padding: 1.5rem;
        }
        
        .detail-item {
            padding: 0.75rem 0;
            border-bottom: 1px solid #d8bfd8;
        }
        
        .detail-item:last-child {
            border-bottom: none;
        }
        
        .amount-highlight {
            color: var(--purple-dark);
            font-weight: 600;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(106, 17, 203, 0.4);
            background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
        }
        
        .step-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-weight: bold;
        }
        
        .step-card {
            border-left: 3px solid var(--accent-color);
            transition: all 0.3s ease;
        }
        
        .step-card:hover {
            background-color: #f5f0ff;
        }
        
        footer {
            background: linear-gradient(135deg, var(--purple-dark), var(--primary-color));
            color: white;
            padding: 2.5rem 0;
            margin-top: auto;
        }
        
        .social-links a {
            color: white;
            font-size: 1.25rem;
            margin-right: 15px;
            transition: color 0.3s ease;
        }
        
        .social-links a:hover {
            color: var(--accent-color);
        }
        
        .text-gradient {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        @media (max-width: 768px) {
            .display-4 {
                font-size: 2rem;
            }
            
            .bank-details {
                padding: 1rem;
            }
            
            .step-card {
                border-left: none;
                border-top: 3px solid var(--accent-color);
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#">
                <i class="fas fa-hand-holding-heart me-2"></i>Touch One Life CBO
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php"><i class="fas fa-home me-1"></i> Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="#"><i class="fas fa-credit-card me-1"></i> Payment</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact_page.php"><i class="fas fa-envelope me-1"></i> Contact</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-container py-5">
        <div class="container">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php
            if (isset($donation) && $donation) {
                echo '
                <div class="row justify-content-center">
                    <div class="col-lg-10">
                        <div class="text-center mb-5">
                            <h1 class="display-4 fw-bold text-gradient">Complete Your Donation</h1>
                            <p class="lead">Thank you for your generosity! Please use the banking details below to complete your transfer.</p>
                        </div>
                        
                        <div class="row">
                            <div class="col-lg-6">
                                <div class="donation-card card mb-4">
                                    <div class="card-header">
                                        <h3 class="mb-0"><i class="fas fa-receipt me-2"></i>Donation Details</h3>
                                    </div>
                                    <div class="card-body">
                                        <div class="detail-item d-flex">
                                            <div class="fw-bold me-3">Donor Name:</div>
                                            <div>' . htmlspecialchars($donation['donor_name']) . '</div>
                                        </div>
                                        <div class="detail-item d-flex">
                                            <div class="fw-bold me-3">Email:</div>
                                            <div>' . htmlspecialchars($donation['donor_email']) . '</div>
                                        </div>
                                        <div class="detail-item d-flex">
                                            <div class="fw-bold me-3">Amount:</div>
                                            <div class="amount-highlight">Ksh ' . number_format($donation['amount'], 2) . '</div>
                                        </div>
                                        <div class="detail-item d-flex">
                                            <div class="fw-bold me-3">Status:</div>
                                            <div><span class="badge bg-warning">Pending Payment</span></div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="card step-card mb-4">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="step-icon">1</div>
                                            <h5 class="mb-0">Make the Transfer</h5>
                                        </div>
                                        <p class="mb-0">Use the banking details provided to transfer your donation amount.</p>
                                    </div>
                                </div>
                                
                                <div class="card step-card">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="step-icon">2</div>
                                            <h5 class="mb-0">Confirm Payment</h5>
                                        </div>
                                        <p class="mb-0">After making the transfer, enter your tracking number below to confirm your payment.</p>
                                        <form method="post" class="mt-3">
                                            <input type="hidden" name="donation_id" value="' . $donation_id . '">
                                            <div class="mb-3">
                                                <label for="transaction_reference" class="form-label">Tracking Number / Transaction Reference</label>
                                                <input type="text" class="form-control" id="transaction_reference" name="transaction_reference" placeholder="Enter your tracking number" required>
                                                <div class="form-text">This is the reference number from your bank transaction</div>
                                            </div>
                                            <button class="btn btn-primary w-100" type="submit">
                                                <i class="fas fa-check-circle me-2"></i>Confirm Payment
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-lg-6">
                                <div class="donation-card card">
                                    <div class="card-header">
                                        <h3 class="mb-0"><i class="fas fa-university me-2"></i>Bank Transfer Details</h3>
                                    </div>
                                    <div class="card-body">
                                        <div class="bank-details mb-4">
                                            <div class="detail-item">
                                                <div class="fw-bold text-muted mb-1">Beneficiary Name</div>
                                                <div class="fs-5">Touch One Life CBO</div>
                                            </div>
                                            <div class="detail-item">
                                                <div class="fw-bold text-muted mb-1">Account Number</div>
                                                <div class="fs-5">1160180544754</div>
                                            </div>
                                            <div class="detail-item">
                                                <div class="fw-bold text-muted mb-1">Bank Name</div>
                                                <div class="fs-5">Equity Bank (KENYA) Ltd</div>
                                            </div>
                                            <div class="detail-item">
                                                <div class="fw-bold text-muted mb-1">SWIFT Code</div>
                                                <div class="fs-5">EQBLKENA</div>
                                            </div>
                                            <div class="detail-item">
                                                <div class="fw-bold text-muted mb-1">Bank Code</div>
                                                <div>68</div>
                                            </div>
                                            <div class="detail-item">
                                                <div class="fw-bold text-muted mb-1">Branch Code</div>
                                                <div>116</div>
                                            </div>
                                            <div class="detail-item">
                                                <div class="fw-bold text-muted mb-1">Bank Address</div>
                                                <div>P.O. Box 475, Migori, Kenya</div>
                                            </div>
                                            <div class="detail-item">
                                                <div class="fw-bold text-muted mb-1">Amount to Transfer</div>
                                                <div class="fs-4 amount-highlight">Ksh ' . number_format($donation['amount'], 2) . '</div>
                                            </div>
                                        </div>
                                        
                                        <div class="alert alert-info">
                                            <h5><i class="fas fa-info-circle me-2"></i>Important Notice</h5>
                                            <p class="mb-2">Once you have made the transfer, please keep your transaction reference number for verification.</p>
                                            <p class="mb-0">If you encounter any issues, please <a href="contact_page.php" class="alert-link">contact us</a> for assistance.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>';
            } elseif (isset($_GET['donation_id'])) {
                echo '
                <div class="row justify-content-center">
                    <div class="col-lg-6">
                        <div class="card donation-card">
                            <div class="card-header">
                                <h3 class="mb-0">Donation Not Found</h3>
                            </div>
                            <div class="card-body text-center py-5">
                                <i class="fas fa-exclamation-circle fa-3x text-danger mb-3"></i>
                                <p class="lead">The donation you are looking for could not be found.</p>
                                <a href="index.php" class="btn btn-primary">Return to Homepage</a>
                            </div>
                        </div>
                    </div>
                </div>';
            } else {
                echo '
                <div class="row justify-content-center">
                    <div class="col-lg-6">
                        <div class="card donation-card">
                            <div class="card-header">
                                <h3 class="mb-0">Invalid Request</h3>
                            </div>
                            <div class="card-body text-center py-5">
                                <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                                <p class="lead">No donation ID provided. Please return to the donation page.</p>
                                <a href="index.php" class="btn btn-primary">Return to Donation Page</a>
                            </div>
                        </div>
                    </div>
                </div>';
            }
            ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="mt-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4 mb-lg-0">
                    <h5>About Touch One Life CBO</h5>
                    <p>We are dedicated to making a positive impact in our community through your generous donations. Every contribution helps us make a difference.</p>
                </div>
                <div class="col-lg-4 mb-4 mb-lg-0">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-white">Home</a></li>
                        <li><a href="#" class="text-white">How It Works</a></li>
                        <li><a href="contact_page.php" class="text-white">Contact Us</a></li>
                        <li><a href="#" class="text-white">Privacy Policy</a></li>
                    </ul>
                </div>
                <div class="col-lg-4">
                    <h5>Connect With Us</h5>
                    <div class="social-links mb-3">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                    <p>
                        <i class="fas fa-envelope me-2"></i> info@touchonelife.org<br>
                        <i class="fas fa-phone me-2"></i> +254 700 000 000
                    </p>
                </div>
            </div>
            <hr class="my-4 bg-light">
            <div class="text-center">
                <p class="mb-0">&copy; 2025 Touch One Life CBO. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php ob_end_flush(); ?>