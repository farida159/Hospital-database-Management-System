<?php
// admin.php
session_start();
require_once 'config.php';
require_once 'auth.php';
require_once 'appointments.php';
require_once 'helpers.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || getUserType() !== 'admin') {
    header('Location: login.php');
    exit();
}

$adminId = $_SESSION['user_id'];
$adminName = $_SESSION['user_name'];

// Handle form submissions
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_appointment_status'])) {
        $appointmentId = $_POST['appointment_id'];
        $status = $_POST['status'];
        
        if (updateAppointmentStatus($appointmentId, $status)) {
            $success = 'Appointment status updated successfully!';
            logActivity($adminId, 'appointment_status_update', "Updated appointment $appointmentId to $status");
        } else {
            $error = 'Failed to update appointment status';
        }
    } elseif (isset($_POST['add_doctor'])) {
        $result = addDoctor($_POST, $_FILES);
        if ($result === true) {
            $success = 'Doctor added successfully!';
        } else {
            $error = $result;
        }
    } elseif (isset($_POST['add_department'])) {
        $result = addDepartment($_POST);
        if ($result === true) {
            $success = 'Department added successfully!';
        } else {
            $error = $result;
        }
    } elseif (isset($_POST['add_test_service'])) {
        $result = addTestService($_POST);
        if ($result === true) {
            $success = 'Test/Service added successfully!';
        } else {
            $error = $result;
        }
    } elseif (isset($_POST['update_hospital_info'])) {
        $result = updateHospitalInfo($_POST);
        if ($result === true) {
            $success = 'Hospital information updated successfully!';
        } else {
            $error = $result;
        }
    }
}

// Handle AJAX actions
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    switch ($_GET['action']) {
        case 'approve_appointment':
            $appointmentId = $_GET['id'];
            if (updateAppointmentStatus($appointmentId, 'approved')) {
                echo json_encode(['success' => true, 'message' => 'Appointment approved']);
                logActivity($adminId, 'appointment_approval', "Approved appointment $appointmentId");
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to approve appointment']);
            }
            exit();
            
        case 'reject_appointment':
            $appointmentId = $_GET['id'];
            if (updateAppointmentStatus($appointmentId, 'rejected')) {
                echo json_encode(['success' => true, 'message' => 'Appointment rejected']);
                logActivity($adminId, 'appointment_rejection', "Rejected appointment $appointmentId");
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to reject appointment']);
            }
            exit();
            
        case 'get_appointment_details':
            $appointmentId = $_GET['id'];
            $appointment = getAppointmentDetails($appointmentId);
            echo json_encode($appointment);
            exit();
    }
}

// Get data for dashboard
$dashboardStats = getDashboardStats('admin');
$appointments = getAllAppointments();
$departments = getAllDepartments();
$doctors = getAllDoctors();
$patients = getAllPatients();
$testsServices = getAllTestsServices();
$payments = getAllPayments();
$staffUsers = getAllStaffUsers();

// Functions for Admin

function addDoctor($data, $files) {
    global $pdo;
    
    try {
        $pdo->beginTransaction();
        
        // First create user account
        $userSql = "INSERT INTO users (email, password, first_name, last_name, phone, date_of_birth, gender, user_type) 
                   VALUES (:email, :password, :first_name, :last_name, :phone, :date_of_birth, :gender, 'doctor')";
        
        $userStmt = $pdo->prepare($userSql);
        $hashedPassword = password_hash('doctor123', PASSWORD_DEFAULT); // Default password
        
        $userStmt->bindParam(':email', $data['email'], PDO::PARAM_STR);
        $userStmt->bindParam(':password', $hashedPassword, PDO::PARAM_STR);
        $userStmt->bindParam(':first_name', $data['first_name'], PDO::PARAM_STR);
        $userStmt->bindParam(':last_name', $data['last_name'], PDO::PARAM_STR);
        $userStmt->bindParam(':phone', $data['phone'], PDO::PARAM_STR);
        $userStmt->bindParam(':date_of_birth', $data['date_of_birth'], PDO::PARAM_STR);
        $userStmt->bindParam(':gender', $data['gender'], PDO::PARAM_STR);
        
        $userStmt->execute();
        $userId = $pdo->lastInsertId();
        
        // Then add doctor details
        $doctorSql = "INSERT INTO doctors (user_id, department_id, specialty, education, experience, bio, availability_days) 
                     VALUES (:user_id, :department_id, :specialty, :education, :experience, :bio, :availability_days)";
        
        $doctorStmt = $pdo->prepare($doctorSql);
        $availabilityDays = isset($data['availability']) ? implode(',', $data['availability']) : '';
        
        $doctorStmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $doctorStmt->bindParam(':department_id', $data['department_id'], PDO::PARAM_INT);
        $doctorStmt->bindParam(':specialty', $data['specialty'], PDO::PARAM_STR);
        $doctorStmt->bindParam(':education', $data['education'], PDO::PARAM_STR);
        $doctorStmt->bindParam(':experience', $data['experience'], PDO::PARAM_STR);
        $doctorStmt->bindParam(':bio', $data['bio'], PDO::PARAM_STR);
        $doctorStmt->bindParam(':availability_days', $availabilityDays, PDO::PARAM_STR);
        
        $doctorStmt->execute();
        
        // Handle profile photo upload
        if (isset($files['profile_photo']) && $files['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'uploads/doctors/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $fileName = 'doctor_' . $userId . '_' . time() . '_' . basename($files['profile_photo']['name']);
            $filePath = $uploadDir . $fileName;
            
            if (move_uploaded_file($files['profile_photo']['tmp_name'], $filePath)) {
                // Update doctor with photo path if needed
            }
        }
        
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        return "Failed to add doctor: " . $e->getMessage();
    }
}

function addDepartment($data) {
    global $pdo;
    
    try {
        $sql = "INSERT INTO departments (name, description, head_doctor_id) 
                VALUES (:name, :description, :head_doctor_id)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':name', $data['name'], PDO::PARAM_STR);
        $stmt->bindParam(':description', $data['description'], PDO::PARAM_STR);
        $headDoctorId = !empty($data['head_doctor_id']) ? $data['head_doctor_id'] : null;
        $stmt->bindParam(':head_doctor_id', $headDoctorId, PDO::PARAM_INT);
        
        $stmt->execute();
        return true;
    } catch (Exception $e) {
        return "Failed to add department: " . $e->getMessage();
    }
}

function addTestService($data) {
    global $pdo;
    
    try {
        $sql = "INSERT INTO tests_services (name, description, price, category) 
                VALUES (:name, :description, :price, :category)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':name', $data['name'], PDO::PARAM_STR);
        $stmt->bindParam(':description', $data['description'], PDO::PARAM_STR);
        $stmt->bindParam(':price', $data['price'], PDO::PARAM_STR);
        $stmt->bindParam(':category', $data['category'], PDO::PARAM_STR);
        
        $stmt->execute();
        return true;
    } catch (Exception $e) {
        return "Failed to add test/service: " . $e->getMessage();
    }
}

function getAllDoctors() {
    global $pdo;
    
    $sql = "SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.is_active,
                   d.specialty, dep.name as department_name
            FROM users u
            JOIN doctors d ON u.id = d.user_id
            JOIN departments dep ON d.department_id = dep.id
            WHERE u.user_type = 'doctor'";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getAllPatients() {
    global $pdo;
    
    $sql = "SELECT id, first_name, last_name, email, phone, date_of_birth, gender, created_at
            FROM users 
            WHERE user_type = 'patient'
            ORDER BY created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getAllTestsServices() {
    global $pdo;
    
    $sql = "SELECT * FROM tests_services ORDER BY name";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getAllPayments() {
    global $pdo;
    
    $sql = "SELECT p.*, u.first_name, u.last_name, a.id as appointment_id
            FROM payments p
            JOIN users u ON p.patient_id = u.id
            LEFT JOIN appointments a ON p.appointment_id = a.id
            ORDER BY p.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getAllStaffUsers() {
    global $pdo;
    
    $sql = "SELECT id, first_name, last_name, email, user_type, is_active, last_login
            FROM users 
            WHERE user_type IN ('admin', 'receptionist', 'lab_staff', 'accountant')
            ORDER BY user_type, first_name";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getAppointmentDetails($appointmentId) {
    global $pdo;
    
    $sql = "SELECT a.*, 
                   CONCAT(pu.first_name, ' ', pu.last_name) as patient_name,
                   CONCAT(du.first_name, ' ', du.last_name) as doctor_name,
                   d.name as department_name
            FROM appointments a
            JOIN users pu ON a.patient_id = pu.id
            JOIN users du ON a.doctor_id = du.id
            JOIN departments d ON a.department_id = d.id
            WHERE a.id = :appointment_id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':appointment_id', $appointmentId, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function updateHospitalInfo($data) {
    // In a real application, this would update settings in a database table
    // For now, we'll just return success
    return true;
}

// Get today's date for filters
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | HealthPoint Hospital</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #1a73e8;
            --primary-dark: #0d47a1;
            --secondary: #34a853;
            --accent: #fbbc05;
            --warning: #f9a825;
            --danger: #ea4335;
            --light: #f8f9fa;
            --dark: #202124;
            --gray: #5f6368;
            --light-gray: #dadce0;
            --sidebar-width: 250px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            color: var(--dark);
            line-height: 1.6;
            background-color: #f5f7fa;
            display: flex;
            min-height: 100vh;
        }
        
        /* Notification Styles */
        .notification {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .notification.success {
            background-color: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
        }
        
        .notification.error {
            background-color: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
        }
        
        /* Sidebar Styles */
        .sidebar {
            width: var(--sidebar-width);
            background: white;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 100;
            transition: all 0.3s;
        }
        
        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid var(--light-gray);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .sidebar-header i {
            font-size: 1.8rem;
            color: var(--primary);
        }
        
        .sidebar-header h2 {
            font-size: 1.3rem;
            color: var(--primary);
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .menu-item {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: var(--dark);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
            cursor: pointer;
        }
        
        .menu-item i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .menu-item:hover, .menu-item.active {
            background-color: rgba(26, 115, 232, 0.1);
            color: var(--primary);
            border-left-color: var(--primary);
        }
        
        .menu-item.active {
            font-weight: 600;
        }
        
        .menu-section {
            padding: 15px 20px 5px;
            font-size: 0.9rem;
            color: var(--gray);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        /* Main Content Styles */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 20px;
            transition: all 0.3s;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--light-gray);
        }
        
        .header h1 {
            color: var(--primary);
            font-size: 1.8rem;
        }
        
        .header-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        
        /* Dashboard Widgets */
        .dashboard-widgets {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .widget {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s;
        }
        
        .widget:hover {
            transform: translateY(-5px);
        }
        
        .widget-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .widget-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark);
        }
        
        .widget-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        
        .widget-icon.primary {
            background-color: var(--primary);
        }
        
        .widget-icon.secondary {
            background-color: var(--secondary);
        }
        
        .widget-icon.warning {
            background-color: var(--warning);
        }
        
        .widget-icon.danger {
            background-color: var(--danger);
        }
        
        .widget-icon.accent {
            background-color: var(--accent);
        }
        
        .widget-content {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .widget-footer {
            font-size: 0.9rem;
            color: var(--gray);
            display: flex;
            justify-content: space-between;
        }
        
        .widget-link {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }
        
        /* Content Sections */
        .content-section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
            display: none;
        }
        
        .content-section.active {
            display: block;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--light-gray);
        }
        
        .section-title {
            font-size: 1.4rem;
            color: var(--primary);
        }
        
        .section-actions {
            display: flex;
            gap: 10px;
        }
        
        /* Table Styles */
        .table-responsive {
            overflow-x: auto;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table th, .data-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--light-gray);
        }
        
        .data-table th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: var(--gray);
        }
        
        .data-table tr:hover {
            background-color: #f8f9fa;
        }
        
        /* Status Badges */
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .status-pending {
            background-color: #fff8e1;
            color: #f57f17;
        }
        
        .status-approved {
            background-color: #e8f5e9;
            color: #2e7d32;
        }
        
        .status-rejected {
            background-color: #ffebee;
            color: #c62828;
        }
        
        .status-completed {
            background-color: #e3f2fd;
            color: #1565c0;
        }
        
        .status-active {
            background-color: #e8f5e9;
            color: #2e7d32;
        }
        
        .status-inactive {
            background-color: #ffebee;
            color: #c62828;
        }
        
        /* Button Styles */
        .btn {
            padding: 8px 15px;
            border-radius: 5px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            border: none;
            font-size: 0.9rem;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
        }
        
        .btn-secondary {
            background-color: var(--secondary);
            color: white;
        }
        
        .btn-secondary:hover {
            background-color: #2d8c47;
        }
        
        .btn-outline {
            background-color: transparent;
            color: var(--primary);
            border: 1px solid var(--primary);
        }
        
        .btn-outline:hover {
            background-color: var(--primary);
            color: white;
        }
        
        .btn-success {
            background-color: var(--secondary);
            color: white;
        }
        
        .btn-danger {
            background-color: var(--danger);
            color: white;
        }
        
        .btn-warning {
            background-color: var(--warning);
            color: white;
        }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 0.8rem;
        }
        
        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--light-gray);
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        /* Filter Bar */
        .filter-bar {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background-color: white;
            border-radius: 10px;
            width: 90%;
            max-width: 800px;
            max-height: 90vh;
            overflow-y: auto;
            padding: 30px;
            position: relative;
        }
        
        .close-modal {
            position: absolute;
            top: 15px;
            right: 15px;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--gray);
        }
        
        .close-modal:hover {
            color: var(--dark);
        }
        
        .modal-header {
            margin-bottom: 20px;
        }
        
        .modal-header h2 {
            color: var(--primary);
        }
        
        /* Doctor Card */
        .doctors-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .doctor-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s;
        }
        
        .doctor-card:hover {
            transform: translateY(-5px);
        }
        
        .doctor-header {
            display: flex;
            padding: 20px;
            gap: 15px;
            align-items: flex-start;
        }
        
        .doctor-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background-color: #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        
        .doctor-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .doctor-info {
            flex: 1;
        }
        
        .doctor-name {
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .doctor-specialty {
            color: var(--primary);
            font-weight: 500;
            margin-bottom: 5px;
        }
        
        .doctor-meta {
            font-size: 0.9rem;
            color: var(--gray);
        }
        
        .doctor-actions {
            padding: 15px 20px;
            border-top: 1px solid var(--light-gray);
            display: flex;
            gap: 10px;
        }
        
        /* Stats Cards */
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            text-align: center;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        /* Tabs */
        .tabs {
            display: flex;
            border-bottom: 1px solid var(--light-gray);
            margin-bottom: 20px;
        }
        
        .tab {
            padding: 10px 20px;
            cursor: pointer;
            font-weight: 500;
            border-bottom: 2px solid transparent;
        }
        
        .tab.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        /* Mobile Responsive */
        .mobile-header {
            display: none;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background: white;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        
        .menu-toggle {
            font-size: 1.5rem;
            cursor: pointer;
        }
        
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .mobile-header {
                display: flex;
            }
        }
        
        @media (max-width: 768px) {
            .dashboard-widgets {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .section-actions {
                flex-direction: column;
                width: 100%;
            }
            
            .section-actions .btn {
                width: 100%;
                margin-bottom: 10px;
            }
            
            .filter-bar {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-hospital"></i>
            <h2>HealthPoint Admin</h2>
        </div>
        <div class="sidebar-menu">
            <a href="#" class="menu-item active" data-section="dashboard">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            
            <div class="menu-section">Management</div>
            <a href="#" class="menu-item" data-section="appointments">
                <i class="fas fa-calendar-alt"></i>
                <span>Appointments</span>
            </a>
            <a href="#" class="menu-item" data-section="doctors">
                <i class="fas fa-user-md"></i>
                <span>Doctors</span>
            </a>
            <a href="#" class="menu-item" data-section="departments">
                <i class="fas fa-building"></i>
                <span>Departments</span>
            </a>
            <a href="#" class="menu-item" data-section="tests">
                <i class="fas fa-flask"></i>
                <span>Tests & Services</span>
            </a>
            <a href="#" class="menu-item" data-section="patients">
                <i class="fas fa-users"></i>
                <span>Patients</span>
            </a>
            
            <div class="menu-section">Financial</div>
            <a href="#" class="menu-item" data-section="payments">
                <i class="fas fa-credit-card"></i>
                <span>Payments</span>
            </a>
            <a href="#" class="menu-item" data-section="reports">
                <i class="fas fa-chart-bar"></i>
                <span>Reports</span>
            </a>
            
            <div class="menu-section">Settings</div>
            <a href="#" class="menu-item" data-section="website">
                <i class="fas fa-cog"></i>
                <span>Website Settings</span>
            </a>
            <a href="#" class="menu-item" data-section="staff">
                <i class="fas fa-user-shield"></i>
                <span>Staff Users</span>
            </a>
            
            <a href="#" class="menu-item" id="logoutBtn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>

    <!-- Mobile Header -->
    <div class="mobile-header">
        <div class="menu-toggle" id="menuToggle">
            <i class="fas fa-bars"></i>
        </div>
        <div class="logo">
            <h2>HealthPoint Admin</h2>
        </div>
        <div class="user-avatar"><?php echo substr($adminName, 0, 2); ?></div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1 id="pageTitle">Admin Dashboard</h1>
            <div class="header-actions">
                <div class="user-info">
                    <span><?php echo htmlspecialchars($adminName); ?></span>
                    <div class="user-avatar"><?php echo substr($adminName, 0, 2); ?></div>
                </div>
            </div>
        </div>

        <!-- Notifications -->
        <?php if ($error): ?>
            <div class="notification error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="notification success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <!-- Dashboard Section -->
        <div class="content-section active" id="dashboard">
            <div class="dashboard-widgets">
                <div class="widget">
                    <div class="widget-header">
                        <div class="widget-title">Today's Appointments</div>
                        <div class="widget-icon primary">
                            <i class="fas fa-calendar-day"></i>
                        </div>
                    </div>
                    <div class="widget-content"><?php echo $dashboardStats['today_appointments'] ?? 0; ?></div>
                    <div class="widget-footer">
                        <span><?php echo $dashboardStats['pending_appointments'] ?? 0; ?> pending approval</span>
                        <a href="#" class="widget-link view-appointments">View All</a>
                    </div>
                </div>
                <div class="widget">
                    <div class="widget-header">
                        <div class="widget-title">Pending Appointments</div>
                        <div class="widget-icon warning">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                    <div class="widget-content"><?php echo $dashboardStats['pending_appointments'] ?? 0; ?></div>
                    <div class="widget-footer">
                        <span>Need approval</span>
                        <a href="#" class="widget-link view-pending">Approve/Reject</a>
                    </div>
                </div>
                <div class="widget">
                    <div class="widget-header">
                        <div class="widget-title">Total Patients</div>
                        <div class="widget-icon secondary">
                            <i class="fas fa-user-injured"></i>
                        </div>
                    </div>
                    <div class="widget-content"><?php echo $dashboardStats['total_patients'] ?? 0; ?></div>
                    <div class="widget-footer">
                        <span>+24 this month</span>
                        <a href="#" class="widget-link view-patients">View All</a>
                    </div>
                </div>
                <div class="widget">
                    <div class="widget-header">
                        <div class="widget-title">Total Doctors</div>
                        <div class="widget-icon accent">
                            <i class="fas fa-user-md"></i>
                        </div>
                    </div>
                    <div class="widget-content"><?php echo $dashboardStats['total_doctors'] ?? 0; ?></div>
                    <div class="widget-footer">
                        <span>8 specialists</span>
                        <a href="#" class="widget-link view-doctors">Manage</a>
                    </div>
                </div>
                <div class="widget">
                    <div class="widget-header">
                        <div class="widget-title">Revenue This Month</div>
                        <div class="widget-icon secondary">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                    </div>
                    <div class="widget-content">$<?php echo number_format($dashboardStats['monthly_revenue'] ?? 0, 0); ?></div>
                    <div class="widget-footer">
                        <span>+12% from last month</span>
                        <a href="#" class="widget-link view-revenue">Details</a>
                    </div>
                </div>
                <div class="widget">
                    <div class="widget-header">
                        <div class="widget-title">Unread Messages</div>
                        <div class="widget-icon danger">
                            <i class="fas fa-envelope"></i>
                        </div>
                    </div>
                    <div class="widget-content"><?php echo $dashboardStats['unread_messages'] ?? 0; ?></div>
                    <div class="widget-footer">
                        <span>From patients</span>
                        <a href="#" class="widget-link view-messages">Reply</a>
                    </div>
                </div>
            </div>

            <div class="content-section">
                <div class="section-header">
                    <h2 class="section-title">Recent Appointments</h2>
                    <a href="#" class="btn btn-outline view-all-appointments">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Doctor</th>
                                <th>Date & Time</th>
                                <th>Department</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($appointments)): ?>
                                <tr>
                                    <td colspan="6" style="text-align: center;">No appointments found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach (array_slice($appointments, 0, 4) as $appointment): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($appointment['patient_name']); ?></td>
                                        <td><?php echo htmlspecialchars($appointment['doctor_name']); ?></td>
                                        <td><?php echo date('M j, Y g:i A', strtotime($appointment['appointment_date'] . ' ' . $appointment['appointment_time'])); ?></td>
                                        <td><?php echo htmlspecialchars($appointment['department_name']); ?></td>
                                        <td><span class="status-badge status-<?php echo $appointment['status']; ?>"><?php echo ucfirst($appointment['status']); ?></span></td>
                                        <td>
                                            <button class="btn btn-outline btn-sm view-details" data-id="<?php echo $appointment['id']; ?>">View</button>
                                            <?php if ($appointment['status'] === 'pending'): ?>
                                                <button class="btn btn-success btn-sm approve-btn" data-id="<?php echo $appointment['id']; ?>">Approve</button>
                                                <button class="btn btn-danger btn-sm reject-btn" data-id="<?php echo $appointment['id']; ?>">Reject</button>
                                            <?php else: ?>
                                                <button class="btn btn-primary btn-sm update-status" data-id="<?php echo $appointment['id']; ?>">Update</button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Appointments Management Section -->
        <div class="content-section" id="appointments">
            <div class="section-header">
                <h2 class="section-title">Appointments Management</h2>
                <div class="section-actions">
                    <button class="btn btn-primary" id="addAppointmentBtn">Add Appointment</button>
                </div>
            </div>
            
            <div class="filter-bar">
                <div class="filter-group">
                    <label>Status</label>
                    <select class="form-control" id="statusFilter">
                        <option value="">All Statuses</option>
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Date From</label>
                    <input type="date" class="form-control" id="dateFrom" value="<?php echo $today; ?>">
                </div>
                <div class="filter-group">
                    <label>Date To</label>
                    <input type="date" class="form-control" id="dateTo" value="<?php echo $today; ?>">
                </div>
                <div class="filter-group">
                    <label>Doctor</label>
                    <select class="form-control" id="doctorFilter">
                        <option value="">All Doctors</option>
                        <?php foreach ($doctors as $doctor): ?>
                            <option value="<?php echo $doctor['id']; ?>">Dr. <?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>&nbsp;</label>
                    <button class="btn btn-primary" id="applyFilters">Apply Filters</button>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Patient</th>
                            <th>Doctor</th>
                            <th>Department</th>
                            <th>Date & Time</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($appointments)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center;">No appointments found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($appointments as $appointment): ?>
                                <tr>
                                    <td>APT-<?php echo $appointment['id']; ?></td>
                                    <td><?php echo htmlspecialchars($appointment['patient_name']); ?></td>
                                    <td><?php echo htmlspecialchars($appointment['doctor_name']); ?></td>
                                    <td><?php echo htmlspecialchars($appointment['department_name']); ?></td>
                                    <td><?php echo date('M j, Y - g:i A', strtotime($appointment['appointment_date'] . ' ' . $appointment['appointment_time'])); ?></td>
                                    <td><span class="status-badge status-<?php echo $appointment['status']; ?>"><?php echo ucfirst($appointment['status']); ?></span></td>
                                    <td>
                                        <button class="btn btn-outline btn-sm view-details" data-id="<?php echo $appointment['id']; ?>">View</button>
                                        <?php if ($appointment['status'] === 'pending'): ?>
                                            <button class="btn btn-success btn-sm approve-btn" data-id="<?php echo $appointment['id']; ?>">Approve</button>
                                            <button class="btn btn-danger btn-sm reject-btn" data-id="<?php echo $appointment['id']; ?>">Reject</button>
                                        <?php else: ?>
                                            <button class="btn btn-primary btn-sm update-status" data-id="<?php echo $appointment['id']; ?>">Update</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Doctors Management Section -->
        <div class="content-section" id="doctors">
            <div class="section-header">
                <h2 class="section-title">Doctors Management</h2>
                <div class="section-actions">
                    <button class="btn btn-primary" id="addDoctorBtn">Add Doctor</button>
                </div>
            </div>
            
            <div class="doctors-grid">
                <?php if (empty($doctors)): ?>
                    <div class="doctor-card">
                        <div class="doctor-header">
                            <div class="doctor-avatar">
                                <i class="fas fa-user-md" style="font-size: 2.5rem; color: #666;"></i>
                            </div>
                            <div class="doctor-info">
                                <div class="doctor-name">No doctors found</div>
                                <div class="doctor-specialty">Add doctors to get started</div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($doctors as $doctor): ?>
                        <div class="doctor-card">
                            <div class="doctor-header">
                                <div class="doctor-avatar">
                                    <i class="fas fa-user-md" style="font-size: 2.5rem; color: #666;"></i>
                                </div>
                                <div class="doctor-info">
                                    <div class="doctor-name">Dr. <?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?></div>
                                    <div class="doctor-specialty"><?php echo htmlspecialchars($doctor['specialty']); ?></div>
                                    <div class="doctor-meta"><?php echo htmlspecialchars($doctor['department_name']); ?></div>
                                    <div class="doctor-meta"><?php echo htmlspecialchars($doctor['email']); ?></div>
                                </div>
                            </div>
                            <div class="doctor-actions">
                                <button class="btn btn-outline btn-sm view-doctor">View Profile</button>
                                <button class="btn btn-primary btn-sm edit-doctor">Edit</button>
                                <span class="status-badge <?php echo $doctor['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                    <?php echo $doctor['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Departments Management Section -->
        <div class="content-section" id="departments">
            <div class="section-header">
                <h2 class="section-title">Departments Management</h2>
                <div class="section-actions">
                    <button class="btn btn-primary" id="addDepartmentBtn">Add Department</button>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Department Name</th>
                            <th>Description</th>
                            <th>Head of Department</th>
                            <th>Number of Doctors</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($departments)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center;">No departments found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($departments as $department): ?>
                                <tr>
                                    <td>DEPT-<?php echo $department['id']; ?></td>
                                    <td><?php echo htmlspecialchars($department['name']); ?></td>
                                    <td><?php echo htmlspecialchars($department['description']); ?></td>
                                    <td>
                                        <?php if ($department['head_doctor_id']): ?>
                                            <?php 
                                                $headDoctor = array_filter($doctors, function($doc) use ($department) {
                                                    return $doc['id'] == $department['head_doctor_id'];
                                                });
                                                $headDoctor = reset($headDoctor);
                                                echo $headDoctor ? 'Dr. ' . htmlspecialchars($headDoctor['first_name'] . ' ' . $headDoctor['last_name']) : 'Not assigned';
                                            ?>
                                        <?php else: ?>
                                            Not assigned
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                            $doctorCount = count(array_filter($doctors, function($doc) use ($department) {
                                                return $doc['department_name'] === $department['name'];
                                            }));
                                            echo $doctorCount;
                                        ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-outline btn-sm view-department">View</button>
                                        <button class="btn btn-primary btn-sm edit-department">Edit</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tests & Services Section -->
        <div class="content-section" id="tests">
            <div class="section-header">
                <h2 class="section-title">Tests & Services Management</h2>
                <div class="section-actions">
                    <button class="btn btn-primary" id="addTestBtn">Add Test/Service</button>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Test/Service Name</th>
                            <th>Description</th>
                            <th>Price</th>
                            <th>Category</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($testsServices)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center;">No tests/services found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($testsServices as $test): ?>
                                <tr>
                                    <td>TEST-<?php echo $test['id']; ?></td>
                                    <td><?php echo htmlspecialchars($test['name']); ?></td>
                                    <td><?php echo htmlspecialchars($test['description']); ?></td>
                                    <td>$<?php echo number_format($test['price'], 2); ?></td>
                                    <td><?php echo ucfirst($test['category']); ?></td>
                                    <td>
                                        <button class="btn btn-outline btn-sm view-test">View</button>
                                        <button class="btn btn-primary btn-sm edit-test">Edit</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Patients Management Section -->
        <div class="content-section" id="patients">
            <div class="section-header">
                <h2 class="section-title">Patients Management</h2>
                <div class="section-actions">
                    <button class="btn btn-primary" id="addPatientBtn">Add Patient</button>
                </div>
            </div>
            
            <div class="filter-bar">
                <div class="filter-group">
                    <label>Search</label>
                    <input type="text" class="form-control" placeholder="Search by name, email, or phone">
                </div>
                <div class="filter-group">
                    <label>Status</label>
                    <select class="form-control">
                        <option value="">All Patients</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>&nbsp;</label>
                    <button class="btn btn-primary">Search</button>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Patient Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Date of Birth</th>
                            <th>Last Visit</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($patients)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center;">No patients found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($patients as $patient): ?>
                                <tr>
                                    <td>PAT-<?php echo $patient['id']; ?></td>
                                    <td><?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($patient['email']); ?></td>
                                    <td><?php echo htmlspecialchars($patient['phone']); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($patient['date_of_birth'])); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($patient['created_at'])); ?></td>
                                    <td>
                                        <button class="btn btn-outline btn-sm view-patient">View Profile</button>
                                        <button class="btn btn-primary btn-sm edit-patient">Edit</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Payments Section -->
        <div class="content-section" id="payments">
            <div class="section-header">
                <h2 class="section-title">Payments & Receipts</h2>
                <div class="section-actions">
                    <button class="btn btn-primary" id="addPaymentBtn">Add Manual Payment</button>
                </div>
            </div>
            
            <div class="filter-bar">
                <div class="filter-group">
                    <label>Date From</label>
                    <input type="date" class="form-control" id="paymentDateFrom" value="<?php echo $today; ?>">
                </div>
                <div class="filter-group">
                    <label>Date To</label>
                    <input type="date" class="form-control" id="paymentDateTo" value="<?php echo $today; ?>">
                </div>
                <div class="filter-group">
                    <label>Patient</label>
                    <select class="form-control" id="patientFilter">
                        <option value="">All Patients</option>
                        <?php foreach ($patients as $patient): ?>
                            <option value="<?php echo $patient['id']; ?>"><?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Status</label>
                    <select class="form-control" id="paymentStatusFilter">
                        <option value="">All Statuses</option>
                        <option value="paid">Paid</option>
                        <option value="pending">Pending</option>
                        <option value="failed">Failed</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>&nbsp;</label>
                    <button class="btn btn-primary">Apply Filters</button>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Payment ID</th>
                            <th>Patient</th>
                            <th>Description</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Appointment ID</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center;">No payments found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td>PAY-<?php echo $payment['id']; ?></td>
                                    <td><?php echo htmlspecialchars($payment['first_name'] . ' ' . $payment['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($payment['description']); ?></td>
                                    <td>$<?php echo number_format($payment['amount'], 2); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($payment['created_at'])); ?></td>
                                    <td><?php echo $payment['appointment_id'] ? 'APT-' . $payment['appointment_id'] : 'N/A'; ?></td>
                                    <td><span class="status-badge status-<?php echo $payment['status']; ?>"><?php echo ucfirst($payment['status']); ?></span></td>
                                    <td>
                                        <button class="btn btn-outline btn-sm view-payment">View</button>
                                        <?php if ($payment['status'] === 'paid'): ?>
                                            <button class="btn btn-primary btn-sm download-receipt">Receipt</button>
                                        <?php else: ?>
                                            <button class="btn btn-warning btn-sm remind-payment">Remind</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Reports Section -->
        <div class="content-section" id="reports">
            <div class="section-header">
                <h2 class="section-title">Reports & Analytics</h2>
                <div class="section-actions">
                    <button class="btn btn-primary" id="generateReportBtn">Generate Report</button>
                    <button class="btn btn-outline" id="exportReportBtn">Export Data</button>
                </div>
            </div>
            
            <div class="stats-cards">
                <div class="stat-card">
                    <div class="stat-value"><?php echo count($appointments); ?></div>
                    <div class="stat-label">Total Appointments</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">$<?php echo number_format(array_sum(array_column($payments, 'amount')), 0); ?></div>
                    <div class="stat-label">Total Revenue</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo count($patients); ?></div>
                    <div class="stat-label">Total Patients</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo count($doctors); ?></div>
                    <div class="stat-label">Active Doctors</div>
                </div>
            </div>
            
            <div class="tabs">
                <div class="tab active" data-tab="appointments">Appointments</div>
                <div class="tab" data-tab="revenue">Revenue</div>
                <div class="tab" data-tab="patients">Patients</div>
                <div class="tab" data-tab="doctors">Doctors</div>
            </div>
            
            <div class="tab-content active" id="appointments-tab">
                <h3>Appointments Report</h3>
                <p>Total appointments: <?php echo count($appointments); ?></p>
                <p>Pending appointments: <?php echo count(array_filter($appointments, function($a) { return $a['status'] === 'pending'; })); ?></p>
                <p>Approved appointments: <?php echo count(array_filter($appointments, function($a) { return $a['status'] === 'approved'; })); ?></p>
                <p>Completed appointments: <?php echo count(array_filter($appointments, function($a) { return $a['status'] === 'completed'; })); ?></p>
            </div>
            
            <div class="tab-content" id="revenue-tab">
                <h3>Revenue Report</h3>
                <p>Total revenue: $<?php echo number_format(array_sum(array_column($payments, 'amount')), 2); ?></p>
                <p>Paid payments: <?php echo count(array_filter($payments, function($p) { return $p['status'] === 'paid'; })); ?></p>
                <p>Pending payments: <?php echo count(array_filter($payments, function($p) { return $p['status'] === 'pending'; })); ?></p>
            </div>
            
            <div class="tab-content" id="patients-tab">
                <h3>Patients Report</h3>
                <p>Total patients: <?php echo count($patients); ?></p>
                <p>New patients this month: <?php echo count(array_filter($patients, function($p) { 
                    return date('Y-m', strtotime($p['created_at'])) === date('Y-m'); 
                })); ?></p>
            </div>
            
            <div class="tab-content" id="doctors-tab">
                <h3>Doctors Performance</h3>
                <p>Total doctors: <?php echo count($doctors); ?></p>
                <p>Active doctors: <?php echo count(array_filter($doctors, function($d) { return $d['is_active']; })); ?></p>
                <p>Departments: <?php echo count($departments); ?></p>
            </div>
        </div>

        <!-- Website Settings Section -->
        <div class="content-section" id="website">
            <div class="section-header">
                <h2 class="section-title">Website Settings</h2>
            </div>
            
            <div class="tabs">
                <div class="tab active" data-tab="hospital-info">Hospital Info</div>
                <div class="tab" data-tab="facilities">Facilities</div>
                <div class="tab" data-tab="contact">Contact Info</div>
            </div>
            
            <div class="tab-content active" id="hospital-info-tab">
                <form id="hospitalInfoForm" method="POST">
                    <input type="hidden" name="update_hospital_info" value="1">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="hospitalName" class="form-label">Hospital Name</label>
                            <input type="text" id="hospitalName" name="hospital_name" class="form-control" value="HealthPoint Hospital">
                        </div>
                        <div class="form-group">
                            <label for="hospitalTagline" class="form-label">Tagline</label>
                            <input type="text" id="hospitalTagline" name="hospital_tagline" class="form-control" value="Trusted Health Care for Your Family">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="hospitalDescription" class="form-label">Description</label>
                        <textarea id="hospitalDescription" name="hospital_description" class="form-control" rows="4">Providing comprehensive medical services with compassion and excellence for over 30 years.</textarea>
                    </div>
                    <div class="form-group">
                        <label for="hospitalLogo" class="form-label">Hospital Logo</label>
                        <input type="file" id="hospitalLogo" name="hospital_logo" class="form-control" accept="image/*">
                    </div>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
            </div>
            
            <div class="tab-content" id="facilities-tab">
                <h3>Facilities Management</h3>
                <p>Manage the facilities and services displayed on the website.</p>
                <div class="form-group">
                    <label class="form-label">Available Facilities</label>
                    <div>
                        <label><input type="checkbox" checked> Emergency Care</label><br>
                        <label><input type="checkbox" checked> Laboratory Services</label><br>
                        <label><input type="checkbox" checked> Radiology</label><br>
                        <label><input type="checkbox" checked> Pharmacy</label><br>
                        <label><input type="checkbox" checked> Ambulance Service</label>
                    </div>
                </div>
                <button class="btn btn-primary">Update Facilities</button>
            </div>
            
            <div class="tab-content" id="contact-tab">
                <h3>Contact Information</h3>
                <p>Update contact details displayed on the website.</p>
                <form>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Address</label>
                            <input type="text" class="form-control" value="123 Medical Center Drive">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phone</label>
                            <input type="text" class="form-control" value="(555) 123-4567">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" value="info@healthpoint.com">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Emergency Hotline</label>
                            <input type="text" class="form-control" value="(555) 911-HELP">
                        </div>
                    </div>
                    <button class="btn btn-primary">Update Contact Info</button>
                </form>
            </div>
        </div>

        <!-- Staff Users Section -->
        <div class="content-section" id="staff">
            <div class="section-header">
                <h2 class="section-title">Staff Users Management</h2>
                <div class="section-actions">
                    <button class="btn btn-primary" id="addStaffBtn">Add Staff User</button>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Last Login</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($staffUsers)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center;">No staff users found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($staffUsers as $staff): ?>
                                <tr>
                                    <td>STF-<?php echo $staff['id']; ?></td>
                                    <td><?php echo htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($staff['email']); ?></td>
                                    <td><?php echo ucfirst($staff['user_type']); ?></td>
                                    <td><?php echo $staff['last_login'] ? date('M j, Y g:i A', strtotime($staff['last_login'])) : 'Never'; ?></td>
                                    <td><span class="status-badge <?php echo $staff['is_active'] ? 'status-active' : 'status-inactive'; ?>"><?php echo $staff['is_active'] ? 'Active' : 'Inactive'; ?></span></td>
                                    <td>
                                        <button class="btn btn-outline btn-sm view-staff">View</button>
                                        <button class="btn btn-primary btn-sm edit-staff">Edit</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add Doctor Modal -->
    <div class="modal" id="addDoctorModal">
        <div class="modal-content">
            <span class="close-modal" id="closeDoctorModal">&times;</span>
            <div class="modal-header">
                <h2>Add New Doctor</h2>
            </div>
            <form id="doctorForm" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="add_doctor" value="1">
                <div class="form-row">
                    <div class="form-group">
                        <label for="doctorFirstName" class="form-label">First Name</label>
                        <input type="text" id="doctorFirstName" name="first_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="doctorLastName" class="form-label">Last Name</label>
                        <input type="text" id="doctorLastName" name="last_name" class="form-control" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="doctorEmail" class="form-label">Email</label>
                        <input type="email" id="doctorEmail" name="email" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="doctorPhone" class="form-label">Phone</label>
                        <input type="tel" id="doctorPhone" name="phone" class="form-control" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="doctorSpecialty" class="form-label">Specialty</label>
                        <input type="text" id="doctorSpecialty" name="specialty" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="doctorDepartment" class="form-label">Department</label>
                        <select id="doctorDepartment" name="department_id" class="form-control" required>
                            <option value="">Select Department</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="doctorEducation" class="form-label">Education</label>
                        <input type="text" id="doctorEducation" name="education" class="form-control" placeholder="MD, Harvard Medical School">
                    </div>
                    <div class="form-group">
                        <label for="doctorExperience" class="form-label">Experience</label>
                        <input type="text" id="doctorExperience" name="experience" class="form-control" placeholder="15+ years experience">
                    </div>
                </div>
                <div class="form-group">
                    <label for="doctorBio" class="form-label">Bio</label>
                    <textarea id="doctorBio" name="bio" class="form-control" rows="4" placeholder="Brief professional biography"></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="doctorDob" class="form-label">Date of Birth</label>
                        <input type="date" id="doctorDob" name="date_of_birth" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="doctorGender" class="form-label">Gender</label>
                        <select id="doctorGender" name="gender" class="form-control" required>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Availability Days</label>
                    <div>
                        <label><input type="checkbox" name="availability[]" value="monday"> Monday</label>
                        <label><input type="checkbox" name="availability[]" value="tuesday"> Tuesday</label>
                        <label><input type="checkbox" name="availability[]" value="wednesday"> Wednesday</label>
                        <label><input type="checkbox" name="availability[]" value="thursday"> Thursday</label>
                        <label><input type="checkbox" name="availability[]" value="friday"> Friday</label>
                        <label><input type="checkbox" name="availability[]" value="saturday"> Saturday</label>
                    </div>
                </div>
                <div class="form-group">
                    <label for="doctorPhoto" class="form-label">Profile Photo</label>
                    <input type="file" id="doctorPhoto" name="profile_photo" class="form-control" accept="image/*">
                </div>
                <button type="submit" class="btn btn-primary">Add Doctor</button>
            </form>
        </div>
    </div>

    <script>
        // DOM Elements
        const sidebar = document.getElementById('sidebar');
        const menuToggle = document.getElementById('menuToggle');
        const menuItems = document.querySelectorAll('.menu-item');
        const contentSections = document.querySelectorAll('.content-section');
        const pageTitle = document.getElementById('pageTitle');
        const tabs = document.querySelectorAll('.tab');
        const tabContents = document.querySelectorAll('.tab-content');
        const addDoctorModal = document.getElementById('addDoctorModal');
        const closeDoctorModal = document.getElementById('closeDoctorModal');
        const addDoctorBtn = document.getElementById('addDoctorBtn');
        
        // Toggle mobile menu
        menuToggle.addEventListener('click', () => {
            sidebar.classList.toggle('active');
        });
        
        // Navigation between sections
        menuItems.forEach(item => {
            item.addEventListener('click', (e) => {
                e.preventDefault();
                
                // Handle logout separately
                if (item.id === 'logoutBtn') {
                    if (confirm('Are you sure you want to logout?')) {
                        window.location.href = 'logout.php';
                    }
                    return;
                }
                
                // Update active menu item
                menuItems.forEach(i => i.classList.remove('active'));
                item.classList.add('active');
                
                // Show corresponding section
                const sectionId = item.getAttribute('data-section');
                contentSections.forEach(section => {
                    section.classList.remove('active');
                    if (section.id === sectionId) {
                        section.classList.add('active');
                    }
                });
                
                // Update page title
                const sectionTitle = item.querySelector('span').textContent;
                pageTitle.textContent = sectionTitle;
                
                // Close mobile menu after selection
                if (window.innerWidth <= 992) {
                    sidebar.classList.remove('active');
                }
            });
        });
        
        // Tab functionality
        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                const tabId = tab.getAttribute('data-tab');
                
                // Update active tab
                tabs.forEach(t => t.classList.remove('active'));
                tab.classList.add('active');
                
                // Show active tab content
                tabContents.forEach(content => {
                    content.classList.remove('active');
                    if (content.id === `${tabId}-tab`) {
                        content.classList.add('active');
                    }
                });
            });
        });
        
        // Modal functionality
        addDoctorBtn.addEventListener('click', () => {
            addDoctorModal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        });
        
        closeDoctorModal.addEventListener('click', () => {
            addDoctorModal.style.display = 'none';
            document.body.style.overflow = 'auto';
        });
        
        // Close modal when clicking outside
        window.addEventListener('click', (e) => {
            if (e.target === addDoctorModal) {
                addDoctorModal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        });
        
        // Appointment actions
        document.querySelectorAll('.approve-btn').forEach(button => {
            button.addEventListener('click', function() {
                const appointmentId = this.getAttribute('data-id');
                if (confirm('Are you sure you want to approve this appointment?')) {
                    fetch(`admin.php?action=approve_appointment&id=${appointmentId}`)
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                alert('Appointment approved successfully!');
                                location.reload();
                            } else {
                                alert('Error: ' + data.message);
                            }
                        })
                        .catch(error => {
                            alert('Error: ' + error);
                        });
                }
            });
        });
        
        document.querySelectorAll('.reject-btn').forEach(button => {
            button.addEventListener('click', function() {
                const appointmentId = this.getAttribute('data-id');
                if (confirm('Are you sure you want to reject this appointment?')) {
                    fetch(`admin.php?action=reject_appointment&id=${appointmentId}`)
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                alert('Appointment rejected!');
                                location.reload();
                            } else {
                                alert('Error: ' + data.message);
                            }
                        })
                        .catch(error => {
                            alert('Error: ' + error);
                        });
                }
            });
        });
        
        // Widget links
        document.querySelectorAll('.widget-link').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const target = link.classList.contains('view-appointments') ? 'appointments' :
                              link.classList.contains('view-pending') ? 'appointments' :
                              link.classList.contains('view-patients') ? 'patients' :
                              link.classList.contains('view-doctors') ? 'doctors' :
                              link.classList.contains('view-revenue') ? 'reports' :
                              link.classList.contains('view-messages') ? 'messages' : 'dashboard';
                
                // Navigate to the target section
                menuItems.forEach(i => i.classList.remove('active'));
                document.querySelector(`[data-section="${target}"]`).classList.add('active');
                
                contentSections.forEach(section => {
                    section.classList.remove('active');
                    if (section.id === target) {
                        section.classList.add('active');
                    }
                });
                
                pageTitle.textContent = document.querySelector(`[data-section="${target}"] span`).textContent;
            });
        });
        
        // Close mobile menu when clicking outside
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 992 && 
                !sidebar.contains(e.target) && 
                !menuToggle.contains(e.target) && 
                sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
            }
        });
        
        // Auto-hide notifications after 5 seconds
        setTimeout(() => {
            const notifications = document.querySelectorAll('.notification');
            notifications.forEach(notification => {
                notification.style.opacity = '0';
                setTimeout(() => {
                    notification.style.display = 'none';
                }, 500);
            });
        }, 5000);
        
        // Set minimum date for doctor date of birth
        const doctorDob = document.getElementById('doctorDob');
        if (doctorDob) {
            const today = new Date();
            const minDate = new Date(today.getFullYear() - 70, today.getMonth(), today.getDate());
            const maxDate = new Date(today.getFullYear() - 25, today.getMonth(), today.getDate());
            
            doctorDob.setAttribute('min', minDate.toISOString().split('T')[0]);
            doctorDob.setAttribute('max', maxDate.toISOString().split('T')[0]);
            
            // Set default to 40 years ago
            const defaultDob = new Date(today.getFullYear() - 40, today.getMonth(), today.getDate());
            doctorDob.value = defaultDob.toISOString().split('T')[0];
        }
    </script>
</body>
</html>