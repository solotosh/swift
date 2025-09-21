<?php
ob_start(); // Start output buffering at the very beginning

// Define available currencies with their symbols
$currencies = [
    'KES' => ['symbol' => 'Ksh', 'name' => 'Kenyan Shilling'],
    'USD' => ['symbol' => '$', 'name' => 'US Dollar'],
    'EUR' => ['symbol' => '€', 'name' => 'Euro'],
    'GBP' => ['symbol' => '£', 'name' => 'British Pound'],
];

// Handle form submission for donation page
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['transaction_reference'])) {
    // Database connection
    $conn = new mysqli("localhost", "root", "", "donations");

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Get form data
    $name = $conn->real_escape_string($_POST['name']);
    $email = $conn->real_escape_string($_POST['email']);
    $amount = $conn->real_escape_string($_POST['amount']);
    $currency = $conn->real_escape_string($_POST['currency']);

    // Insert donation details into the database
    $sql = "INSERT INTO donations (donor_name, donor_email, amount, currency) 
            VALUES ('$name', '$email', '$amount', '$currency')";

    if ($conn->query($sql) === TRUE) {
        // Get donation ID
        $donation_id = $conn->insert_id;
        // Close connection before redirect
        $conn->close();
        // Redirect to payment page
        header("Location: payment_page.php?donation_id=$donation_id");
        ob_end_flush();
        exit();
    } else {
        $error = $conn->error;
        $conn->close();
    }
}

// Handle payment confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['transaction_reference'])) {
    // Database connection
    $conn = new mysqli("localhost", "root", "", "donations");

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Get transaction details
    $donation_id = $conn->real_escape_string($_POST['donation_id']);
    $transaction_reference = $conn->real_escape_string($_POST['transaction_reference']);

    // Update the donation status in the database
    $sql = "UPDATE donations SET payment_status='Completed', transaction_reference='$transaction_reference' WHERE id='$donation_id'";

    if ($conn->query($sql) === TRUE) {
        $success_message = "Payment confirmed! Thank you for your donation.";
    } else {
        $error = $conn->error;
    }

    $conn->close();
}

// Check if we need to display payment page
$display_payment_page = false;
$donation = null;

if (isset($_GET['donation_id']) && !isset($_POST['transaction_reference'])) {
    $donation_id = $_GET['donation_id'];
    
    // Database connection
    $conn = new mysqli("localhost", "root", "", "donations");

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Fetch donation details
    $sql = "SELECT * FROM donations WHERE id = '$donation_id'";
    $result = $conn->query($sql);
    if ($result) {
        $donation = $result->fetch_assoc();
        $display_payment_page = true;
    }
    
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Touch One Life CBO - Donation System</title>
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
        
        .btn-donate {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            font-weight: 500;
            transition: all 0.3s ease;
            color: white;
        }
        
        .btn-donate:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(106, 17, 203, 0.4);
            background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
            color: white;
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
        
        .form-control:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 0.25rem rgba(106, 17, 203, 0.25);
        }
        
        .currency-selector {
            border-radius: 8px;
            padding: 0.5rem;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }
        
        .currency-selector:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 0.25rem rgba(106, 17, 203, 0.25);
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
                        <a class="nav-link active" href="index.php"><i class="fas fa-home me-1"></i> Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#"><i class="fas fa-credit-card me-1"></i> Payment</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact_page.php"><i class="fas fa-envelope me-1"></i> Contact</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content Container -->
    <div class="main-container py-5">
        <div class="container">
            <?php
            // Display error messages if any
            if (isset($error)) {
                echo '<div class="alert alert-danger">Error: ' . htmlspecialchars($error) . '</div>';
            }
            
            // Display success message if payment was confirmed
            if (isset($success_message)) {
                echo '<div class="alert alert-success text-center">' . htmlspecialchars($success_message) . '</div>';
            }
            
            if ($display_payment_page && $donation) {
                // Display payment page
                $currency_symbol = $currencies[$donation['currency']]['symbol'] ?? 'Ksh';
                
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
                                            <div class="amount-highlight">' . $currency_symbol . ' ' . number_format($donation['amount'], 2) . ' (' . $donation['currency'] . ')</div>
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
                                        <p class="mb-0">After making the transfer, come back to confirm with your transaction reference.</p>
                                        <form method="post" class="mt-3">
                                            <input type="hidden" name="donation_id" value="' . htmlspecialchars($donation['id']) . '">
                                            <div class="input-group">
                                                <input type="text" class="form-control" name="transaction_reference" placeholder="Enter transaction reference" required>
                                                <button class="btn btn-donate" type="submit">Confirm</button>
                                            </div>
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
                                                <div>P. Box 475, Migori, Kenya</div>
                                            </div>
                                            <div class="detail-item">
                                                <div class="fw-bold text-muted mb-1">Currency</div>
                                                <div class="fs-5">Kenyan Shillings (KES) only</div>
                                            </div>
                                        </div>
                                        
                                        <div class="alert alert-info">
                                            <h5><i class="fas fa-info-circle me-2"></i>Important Notice</h5>
                                            <p class="mb-2">Please transfer the amount in Kenyan Shillings (KES) only.</p>
                                            <p class="mb-2">Once you have made the transfer, please keep your transaction reference number for verification.</p>
                                            <p class="mb-0">If you encounter any issues, please <a href="contact_page.php" class="alert-link">contact us</a> for assistance.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>';
            } elseif ($display_payment_page && !$donation) {
                // Donation not found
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
                                <a href="index.php" class="btn btn-donate">Return to Homepage</a>
                            </div>
                        </div>
                    </div>
                </div>';
            } else {
                // Display donation form if no donation_id is set
                echo '
                <div class="row justify-content-center">
                    <div class="col-lg-6">
                        <div class="donation-card card">
                            <div class="card-header text-center py-4">
                                <h2 class="card-title mb-0"><i class="fas fa-donate me-2"></i>Make a Donation</h2>
                                <p class="mb-0 mt-2">Your support makes a difference</p>
                            </div>
                            <div class="card-body p-4">
                                <form method="post">
                                    <div class="mb-3">
                                        <label for="name" class="form-label">Full Name</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                                            <input type="text" class="form-control" id="name" name="name" placeholder="Your Name" required>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email Address</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                            <input type="email" class="form-control" id="email" name="email" placeholder="Your Email" required>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="currency" class="form-label">Currency</label>
                                            <select class="form-select currency-selector" id="currency" name="currency" required>
                                                <option value="">Select Currency</option>';
                                                foreach ($currencies as $code => $currency) {
                                                    echo '<option value="' . $code . '">' . $currency['name'] . ' (' . $currency['symbol'] . ')</option>';
                                                }
                                                echo '
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-4">
                                            <label for="amount" class="form-label">Donation Amount</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-money-bill-wave"></i></span>
                                                <input type="number" class="form-control" id="amount" name="amount" placeholder="Amount" min="1" step="0.01" required>
                                                <span class="input-group-text" id="currency-symbol">--</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-donate btn-lg py-3">
                                            <i class="fas fa-hand-holding-heart me-2"></i>Donate Now
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>';
            }
            ?>
        </div>
    </div>

    <!-- Footer -->
    <footer>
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
    
    <script>
        // Currency selection functionality
        const currencies = <?php echo json_encode($currencies); ?>;
        const currencySelect = document.getElementById('currency');
        const currencySymbol = document.getElementById('currency-symbol');

        currencySelect.addEventListener('change', function() {
            const selectedCurrency = this.value;
            if (selectedCurrency && currencies[selectedCurrency]) {
                const currency = currencies[selectedCurrency];
                currencySymbol.textContent = currency.symbol;
            } else {
                currencySymbol.textContent = '--';
            }
        });
    </script>
</body>
</html>
<?php ob_end_flush(); ?>