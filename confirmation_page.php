<?php
// Start output buffering
ob_start();

// Check if donation_id is provided
if (!isset($_GET['donation_id'])) {
    header("Location: index.php");
    exit();
}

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

if (!$donation) {
    header("Location: index.php");
    exit();
}

// Determine currency symbol based on donor currency
$currency_symbol = "Ksh"; // Default to Kenyan Shilling
if (isset($donation['currency'])) {
    switch(strtoupper($donation['currency'])) {
        case 'EUR':
        case 'EURO':
            $currency_symbol = "€";
            break;
        case 'USD':
        case 'DOLLAR':
            $currency_symbol = "$";
            break;
        default:
            $currency_symbol = "Ksh";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Confirmation - Touch One Life CBO</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .confirmation-card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(106, 17, 203, 0.1);
            overflow: hidden;
            max-width: 600px;
            width: 100%;
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-bottom: none;
            padding: 2rem;
            text-align: center;
        }
        
        .success-icon {
            font-size: 4rem;
            color: #28a745;
            margin-bottom: 1rem;
        }
        
        .detail-item {
            padding: 0.75rem 0;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            justify-content: space-between;
        }
        
        .detail-item:last-child {
            border-bottom: none;
        }
        
        .amount-highlight {
            color: var(--primary-color);
            font-weight: 600;
            font-size: 1.2rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 50px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(106, 17, 203, 0.4);
            background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
        }
        
        .whatsnext {
            background-color: #f8f9fa;
            border-radius: 15px;
            padding: 1.5rem;
        }
        
        .step-number {
            width: 30px;
            height: 30px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 15px;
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
                        <a class="nav-link active" href="#"><i class="fas fa-check-circle me-1"></i> Confirmation</a>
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
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="confirmation-card card">
                        <div class="card-header">
                            <div class="success-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <h2 class="mb-0">Payment Confirmation Received!</h2>
                            <p class="mb-0">Thank you for your generosity</p>
                        </div>
                        <div class="card-body p-4">
                            <div class="text-center mb-4">
                                <h4 class="text-gradient">Your donation has been recorded</h4>
                                <p class="text-muted">We've received your transaction details and will process them shortly.</p>
                            </div>
                            
                            <div class="mb-4">
                                <h5 class="mb-3"><i class="fas fa-receipt me-2"></i>Donation Summary</h5>
                                <div class="detail-item">
                                    <span class="fw-bold">Donation ID:</span>
                                    <span>#<?php echo $donation['id']; ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="fw-bold">Donor Name:</span>
                                    <span><?php echo htmlspecialchars($donation['donor_name']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="fw-bold">Email:</span>
                                    <span><?php echo htmlspecialchars($donation['donor_email']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="fw-bold">Amount:</span>
                                    <span class="amount-highlight"><?php echo $currency_symbol . ' ' . number_format($donation['amount'], 2); ?></span>
                                </div>
                                <?php if (!empty($donation['transaction_reference'])): ?>
                                <div class="detail-item">
                                    <span class="fw-bold">Tracking Number:</span>
                                    <span class="text-success"><?php echo htmlspecialchars($donation['transaction_reference']); ?></span>
                                </div>
                                <?php endif; ?>
                                <div class="detail-item">
                                    <span class="fw-bold">Status:</span>
                                    <span class="badge bg-info">Pending Verification</span>
                                </div>
                                <div class="detail-item">
                                    <span class="fw-bold">Date Submitted:</span>
                                    <span><?php echo date('F j, Y, g:i a', strtotime($donation['payment_date'])); ?></span>
                                </div>
                            </div>
                            
                            <div class="whatsnext mb-4">
                                <h5 class="mb-3"><i class="fas fa-list-alt me-2"></i>What Happens Next?</h5>
                                <div class="d-flex align-items-center mb-2">
                                    <div class="step-number">1</div>
                                    <div>Our team will verify your payment with the bank</div>
                                </div>
                                <div class="d-flex align-items-center mb-2">
                                    <div class="step-number">2</div>
                                    <div>You'll receive a confirmation email once verified</div>
                                </div>
                                <div class="d-flex align-items-center">
                                    <div class="step-number">3</div>
                                    <div>Your donation will be put to work helping our community</div>
                                </div>
                            </div>
                            
                            <div class="alert alert-info">
                                <h6><i class="fas fa-info-circle me-2"></i>Important Information</h6>
                                <p class="mb-2">Bank transfers may take 1-2 business days to process. We'll notify you once your payment is verified.</p>
                                <p class="mb-0">Keep your tracking number (<strong><?php echo !empty($donation['transaction_reference']) ? htmlspecialchars($donation['transaction_reference']) : 'Not provided'; ?></strong>) for future reference.</p>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <a href="index.php" class="btn btn-primary">
                                    <i class="fas fa-home me-2"></i>Return to Homepage
                                </a>
                                <a href="contact_page.php" class="btn btn-outline-primary">
                                    <i class="fas fa-envelope me-2"></i>Contact Support
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center mt-4">
                        <p class="text-muted">
                            Need help? <a href="contact_page.php" class="text-decoration-none">Contact our support team</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="mt-5" style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); color: white; padding: 2.5rem 0;">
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
                        <a href="#" class="text-white"><i class="fab fa-facebook-f me-2"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-twitter me-2"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-instagram me-2"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-linkedin-in me-2"></i></a>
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