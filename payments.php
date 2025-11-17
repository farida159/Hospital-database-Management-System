<?php
// payments.php
session_start();
require_once 'auth.php';
require_once 'helpers.php';

if (!isLoggedIn() || getUserType() !== 'patient') {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];
$payments = getPatientPayments($userId);

// Handle payment processing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_id'])) {
    $result = processPayment([
        'payment_id' => $_POST['payment_id'],
        'patient_id' => $userId,
        'amount' => $_POST['amount']
    ]);
    
    if ($result) {
        $_SESSION['success_message'] = 'Payment processed successfully!';
        header('Location: payments.php');
        exit();
    } else {
        $error_message = 'Payment failed. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments & Billing</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h2>Payments & Billing</h2>
        
        <?php if(isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div>
        <?php endif; ?>
        
        <?php if(isset($error_message)): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Payment History</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Description</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($payments as $payment): ?>
                                <tr>
                                    <td><?php echo date('M j, Y', strtotime($payment['created_at'])); ?></td>
                                    <td><?php echo htmlspecialchars($payment['description']); ?></td>
                                    <td>৳<?php echo number_format($payment['amount'], 2); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $payment['status'] == 'paid' ? 'success' : ($payment['status'] == 'pending' ? 'warning' : 'danger'); ?>">
                                            <?php echo ucfirst($payment['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if($payment['status'] == 'pending'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="payment_id" value="<?php echo $payment['id']; ?>">
                                                <input type="hidden" name="amount" value="<?php echo $payment['amount']; ?>">
                                                <button type="submit" class="btn btn-primary btn-sm" 
                                                        onclick="return confirm('Pay ৳<?php echo number_format($payment['amount'], 2); ?>?')">
                                                    Pay Now
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <?php if($payment['status'] == 'paid'): ?>
                                            <button class="btn btn-outline-secondary btn-sm" 
                                                    onclick="downloadReceipt(<?php echo $payment['id']; ?>)">
                                                Receipt
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Payment Summary -->
        <div class="row mt-4">
            <div class="col-md-4">
                <div class="card text-white bg-primary">
                    <div class="card-body">
                        <h5>Total Paid</h5>
                        <h3>৳<?php echo number_format(calculateTotalPaid($payments), 2); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-warning">
                    <div class="card-body">
                        <h5>Pending Payments</h5>
                        <h3>৳<?php echo number_format(calculatePendingPayments($payments), 2); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-success">
                    <div class="card-body">
                        <h5>Completed</h5>
                        <h3><?php echo countCompletedPayments($payments); ?> Payments</h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function downloadReceipt(paymentId) {
            // Implement receipt download functionality
            alert('Receipt download for payment ID: ' + paymentId);
            // window.location.href = 'download_receipt.php?payment_id=' + paymentId;
        }
    </script>
</body>
</html>

<?php
function calculateTotalPaid($payments) {
    $total = 0;
    foreach($payments as $payment) {
        if($payment['status'] == 'paid') {
            $total += $payment['amount'];
        }
    }
    return $total;
}

function calculatePendingPayments($payments) {
    $total = 0;
    foreach($payments as $payment) {
        if($payment['status'] == 'pending') {
            $total += $payment['amount'];
        }
    }
    return $total;
}

function countCompletedPayments($payments) {
    $count = 0;
    foreach($payments as $payment) {
        if($payment['status'] == 'paid') {
            $count++;
        }
    }
    return $count;
}
?>