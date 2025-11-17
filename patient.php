<?php
// patient_dashboard.php
session_start();
require_once 'auth.php';
require_once 'helpers.php';

if (!isLoggedIn() || getUserType() !== 'patient') {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];
$stats = getDashboardStats('patient', $userId);
$upcomingAppointments = getUpcomingAppointments($userId);
$recentTests = getRecentPatientTests($userId);
$unreadMessages = getUnreadMessageCount($userId);
$notifications = getRecentNotifications($userId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Dashboard - Hospital Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .dashboard-card {
            transition: transform 0.3s;
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .dashboard-card:hover {
            transform: translateY(-5px);
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .quick-action {
            background: #f8f9fa;
            border-left: 4px solid #007bff;
        }
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-hospital"></i> Hospital Management System
            </a>
            <div class="navbar-nav ms-auto">
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle text-white" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle"></i> <?php echo $_SESSION['user_name']; ?>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
                        <li><a class="dropdown-item" href="messages.php">
                            <i class="fas fa-envelope"></i> Messages 
                            <?php if($unreadMessages > 0): ?>
                                <span class="badge bg-danger"><?php echo $unreadMessages; ?></span>
                            <?php endif; ?>
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3">
                <div class="list-group">
                    <a href="patient_dashboard.php" class="list-group-item list-group-item-action active">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a href="appointments.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-calendar-check"></i> Appointments
                    </a>
                    <a href="prescriptions.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-file-prescription"></i> Prescriptions
                    </a>
                    <a href="medical_records.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-notes-medical"></i> Medical Records
                    </a>
                    <a href="lab_tests.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-flask"></i> Lab Tests
                    </a>
                    <a href="payments.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-credit-card"></i> Payments
                    </a>
                    <a href="messages.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-envelope"></i> Messages
                        <?php if($unreadMessages > 0): ?>
                            <span class="badge bg-danger float-end"><?php echo $unreadMessages; ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="profile.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-cog"></i> Settings
                    </a>
                </div>

                <!-- Quick Actions -->
                <div class="card mt-4 quick-action">
                    <div class="card-body">
                        <h6 class="card-title"><i class="fas fa-bolt"></i> Quick Actions</h6>
                        <div class="d-grid gap-2">
                            <a href="book_appointment.php" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus"></i> New Appointment
                            </a>
                            <a href="book_test.php" class="btn btn-success btn-sm">
                                <i class="fas fa-flask"></i> Book Lab Test
                            </a>
                            <a href="upload_prescription.php" class="btn btn-info btn-sm">
                                <i class="fas fa-upload"></i> Upload Prescription
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9">
                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card dashboard-card stat-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4><?php echo $stats['upcoming_appointments'] ?? 0; ?></h4>
                                        <p class="mb-0">Upcoming Appointments</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-calendar-alt fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card dashboard-card stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4><?php echo $stats['pending_appointments'] ?? 0; ?></h4>
                                        <p class="mb-0">Pending Appointments</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-clock fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card dashboard-card stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4><?php echo $stats['unread_messages'] ?? 0; ?></h4>
                                        <p class="mb-0">Unread Messages</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-envelope fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card dashboard-card stat-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4>৳<?php echo number_format($stats['outstanding_payments'] ?? 0, 2); ?></h4>
                                        <p class="mb-0">Outstanding Payments</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-credit-card fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Content Row -->
                <div class="row">
                    <!-- Upcoming Appointments -->
                    <div class="col-md-6">
                        <div class="card dashboard-card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-calendar-day text-primary"></i> Upcoming Appointments
                                </h5>
                                <a href="appointments.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <?php if(!empty($upcomingAppointments)): ?>
                                    <?php foreach($upcomingAppointments as $appointment): ?>
                                        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
                                            <div>
                                                <h6 class="mb-1">Dr. <?php echo $appointment['doctor_name']; ?></h6>
                                                <small class="text-muted">
                                                    <?php echo date('M j, Y', strtotime($appointment['appointment_date'])); ?> 
                                                    at <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?>
                                                </small>
                                                <span class="badge bg-<?php echo getStatusBadgeColor($appointment['status']); ?>">
                                                    <?php echo ucfirst($appointment['status']); ?>
                                                </span>
                                            </div>
                                            <div>
                                                <?php if($appointment['status'] == 'pending'): ?>
                                                    <button class="btn btn-sm btn-outline-danger cancel-appointment" 
                                                            data-id="<?php echo $appointment['id']; ?>">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted text-center">No upcoming appointments</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Lab Tests -->
                    <div class="col-md-6">
                        <div class="card dashboard-card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-flask text-success"></i> Recent Lab Tests
                                </h5>
                                <a href="lab_tests.php" class="btn btn-sm btn-outline-success">View All</a>
                            </div>
                            <div class="card-body">
                                <?php if(!empty($recentTests)): ?>
                                    <?php foreach($recentTests as $test): ?>
                                        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
                                            <div>
                                                <h6 class="mb-1"><?php echo $test['test_name']; ?></h6>
                                                <small class="text-muted">
                                                    <?php echo date('M j, Y', strtotime($test['test_date'])); ?>
                                                </small>
                                                <span class="badge bg-<?php echo $test['status'] == 'completed' ? 'success' : 'warning'; ?>">
                                                    <?php echo ucfirst($test['status']); ?>
                                                </span>
                                            </div>
                                            <div>
                                                <?php if($test['status'] == 'completed' && !empty($test['result_file_path'])): ?>
                                                    <a href="<?php echo $test['result_file_path']; ?>" 
                                                       class="btn btn-sm btn-outline-primary" download>
                                                        <i class="fas fa-download"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted text-center">No recent lab tests</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notifications -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-bell text-warning"></i> Recent Notifications
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php if(!empty($notifications)): ?>
                                    <?php foreach($notifications as $notification): ?>
                                        <div class="alert alert-<?php echo getNotificationAlertType($notification['type']); ?> alert-dismissible fade show">
                                            <strong><?php echo $notification['title']; ?></strong>
                                            <p class="mb-0"><?php echo $notification['message']; ?></p>
                                            <small class="text-muted">
                                                <?php echo time_elapsed_string($notification['created_at']); ?>
                                            </small>
                                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted text-center">No new notifications</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Cancel appointment functionality
        $('.cancel-appointment').click(function() {
            const appointmentId = $(this).data('id');
            if(confirm('Are you sure you want to cancel this appointment?')) {
                $.post('ajax.php', {
                    action: 'cancel_appointment',
                    appointment_id: appointmentId
                }, function(response) {
                    if(response.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + response.message);
                    }
                });
            }
        });

        // Mark notification as read
        $('.alert .btn-close').click(function() {
            const alert = $(this).closest('.alert');
            alert.fadeOut();
        });
    </script>
</body>
</html>