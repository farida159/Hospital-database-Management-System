<?php
// doctor.php
session_start();
require_once 'config.php';
require_once 'auth.php';

if (!isLoggedIn() || getUserType() !== 'doctor') {
    header('Location: login.php');
    exit();
}

$doctorId = $_SESSION['user_id'];
$doctorName = $_SESSION['user_name'];

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$doctorDetails = getDoctorDetails($doctorId);
$today = date('Y-m-d');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = "Security token validation failed";
    } else {
        if (isset($_POST['update_availability'])) {
            $result = updateDoctorAvailability($doctorId, $_POST);
            if ($result === true) {
                $success = 'Availability updated successfully!';
            } else {
                $error = $result;
            }
        } elseif (isset($_POST['update_profile'])) {
            $result = updateDoctorProfile($doctorId, $_POST);
            if ($result === true) {
                $success = 'Profile updated successfully!';
                // Update session name if changed
                if (!empty($_POST['first_name']) && !empty($_POST['last_name'])) {
                    $_SESSION['user_name'] = $_POST['first_name'] . ' ' . $_POST['last_name'];
                    $doctorName = $_SESSION['user_name'];
                }
            } else {
                $error = $result;
            }
        } elseif (isset($_POST['add_prescription'])) {
            $result = addPrescription($_POST);
            if ($result === true) {
                $success = 'Prescription added successfully!';
            } else {
                $error = $result;
            }
        } elseif (isset($_POST['update_appointment_status'])) {
            $result = updateAppointmentStatus($_POST['appointment_id'], $_POST['status'], $_POST['notes'] ?? '');
            if ($result === true) {
                $success = 'Appointment status updated successfully!';
            } else {
                $error = $result;
            }
        }
    }
}

// Handle AJAX actions
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    switch ($_GET['action']) {
        case 'get_appointment_details':
            $appointmentId = $_GET['id'] ?? 0;
            if (!is_numeric($appointmentId)) {
                echo json_encode(['error' => 'Invalid appointment ID']);
                exit();
            }
            $appointment = getAppointmentDetails($appointmentId);
            echo json_encode($appointment);
            exit();
            
        case 'get_patient_history':
            $patientId = $_GET['patient_id'] ?? 0;
            if (!is_numeric($patientId)) {
                echo json_encode(['error' => 'Invalid patient ID']);
                exit();
            }
            $history = getPatientHistory($patientId);
            echo json_encode($history);
            exit();
            
        case 'get_appointments':
            $date = $_GET['date'] ?? date('Y-m-d');
            if (!isValidDate($date)) {
                echo json_encode(['error' => 'Invalid date format']);
                exit();
            }
            $appointments = getAppointmentsByDate($doctorId, $date);
            echo json_encode($appointments);
            exit();
    }
}

// Get data for dashboard
$dashboardStats = getDoctorDashboardStats($doctorId);
$todayAppointments = getDoctorAppointments($doctorId, $today);
$upcomingAppointments = getUpcomingAppointments($doctorId);
$recentPatients = getRecentPatients($doctorId);

// Functions for Doctor Dashboard

function getDoctorDetails($doctorId) {
    global $pdo;
    
    $sql = "SELECT u.first_name, u.last_name, u.email, u.phone, u.date_of_birth, u.gender,
                   d.specialty, d.education, d.experience, d.bio, d.availability_days
            FROM users u
            JOIN doctors d ON u.id = d.user_id
            WHERE u.id = :doctor_id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':doctor_id', $doctorId, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getDoctorDashboardStats($doctorId) {
    global $pdo;
    
    $sql = "SELECT 
                (SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND DATE(appointment_date) = CURDATE()) as today_appointments,
                (SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND status = 'completed') as total_appointments,
                (SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND status = 'pending') as pending_appointments,
                (SELECT COUNT(DISTINCT patient_id) FROM appointments WHERE doctor_id = ?) as total_patients";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$doctorId, $doctorId, $doctorId, $doctorId]);
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}


function getDoctorAppointments($doctorId, $date = null) {
    global $pdo;
    
    $sql = "SELECT a.*, 
                   CONCAT(p.first_name, ' ', p.last_name) as patient_name,
                   p.phone as patient_phone,
                   p.date_of_birth as patient_dob,
                   d.name as department_name
            FROM appointments a
            JOIN users p ON a.patient_id = p.id
            JOIN departments d ON a.department_id = d.id
            WHERE a.doctor_id = :doctor_id";
    
    if ($date) {
        $sql .= " AND DATE(a.appointment_date) = :appointment_date";
    }
    
    $sql .= " ORDER BY a.appointment_date, a.appointment_time";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':doctor_id', $doctorId, PDO::PARAM_INT);
    
    if ($date) {
        $stmt->bindParam(':appointment_date', $date, PDO::PARAM_STR);
    }
    
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getAppointmentsByDate($doctorId, $date) {
    global $pdo;
    
    $sql = "SELECT a.*, 
                   CONCAT(p.first_name, ' ', p.last_name) as patient_name,
                   d.name as department_name
            FROM appointments a
            JOIN users p ON a.patient_id = p.id
            JOIN departments d ON a.department_id = d.id
            WHERE a.doctor_id = :doctor_id 
            AND DATE(a.appointment_date) = :appointment_date
            ORDER BY a.appointment_time";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':doctor_id', $doctorId, PDO::PARAM_INT);
    $stmt->bindParam(':appointment_date', $date, PDO::PARAM_STR);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getUpcomingAppointments($doctorId) {
    global $pdo;
    
    $sql = "SELECT a.*, 
                   CONCAT(p.first_name, ' ', p.last_name) as patient_name,
                   d.name as department_name
            FROM appointments a
            JOIN users p ON a.patient_id = p.id
            JOIN departments d ON a.department_id = d.id
            WHERE a.doctor_id = :doctor_id 
            AND a.appointment_date >= CURDATE()
            AND a.status IN ('approved', 'pending')
            ORDER BY a.appointment_date, a.appointment_time
            LIMIT 10";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':doctor_id', $doctorId, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getRecentPatients($doctorId) {
    global $pdo;
    
    $sql = "SELECT DISTINCT p.id, p.first_name, p.last_name, p.email, p.phone, p.date_of_birth,
                   MAX(a.appointment_date) as last_visit
            FROM users p
            JOIN appointments a ON p.id = a.patient_id
            WHERE a.doctor_id = :doctor_id
            GROUP BY p.id
            ORDER BY last_visit DESC
            LIMIT 10";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':doctor_id', $doctorId, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function updateDoctorAvailability($doctorId, $data) {
    global $pdo;
    
    try {
        $availabilityDays = isset($data['availability']) ? implode(',', $data['availability']) : '';
        
        $sql = "UPDATE doctors SET availability_days = :availability_days WHERE user_id = :doctor_id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':availability_days', $availabilityDays, PDO::PARAM_STR);
        $stmt->bindParam(':doctor_id', $doctorId, PDO::PARAM_INT);
        
        $stmt->execute();
        
        logActivity($doctorId, 'availability_update', 'Doctor updated availability schedule');
        
        return true;
    } catch (Exception $e) {
        return "Failed to update availability: " . $e->getMessage();
    }
}

function updateDoctorProfile($doctorId, $data) {
    global $pdo;
    
    try {
        $pdo->beginTransaction();
        
        // Validate required fields
        if (empty($data['first_name']) || empty($data['last_name']) || empty($data['email'])) {
            throw new Exception("Required fields are missing");
        }
        
        // Update users table
        $userSql = "UPDATE users SET first_name = :first_name, last_name = :last_name, 
                    email = :email, phone = :phone, date_of_birth = :date_of_birth, 
                    gender = :gender WHERE id = :doctor_id";
        
        $userStmt = $pdo->prepare($userSql);
        $userStmt->bindParam(':first_name', $data['first_name'], PDO::PARAM_STR);
        $userStmt->bindParam(':last_name', $data['last_name'], PDO::PARAM_STR);
        $userStmt->bindParam(':email', $data['email'], PDO::PARAM_STR);
        $userStmt->bindParam(':phone', $data['phone'], PDO::PARAM_STR);
        $userStmt->bindParam(':date_of_birth', $data['date_of_birth'], PDO::PARAM_STR);
        $userStmt->bindParam(':gender', $data['gender'], PDO::PARAM_STR);
        $userStmt->bindParam(':doctor_id', $doctorId, PDO::PARAM_INT);
        
        $userStmt->execute();
        
        // Update doctors table
        $doctorSql = "UPDATE doctors SET specialty = :specialty, education = :education, 
                      experience = :experience, bio = :bio WHERE user_id = :doctor_id";
        
        $doctorStmt = $pdo->prepare($doctorSql);
        $doctorStmt->bindParam(':specialty', $data['specialty'], PDO::PARAM_STR);
        $doctorStmt->bindParam(':education', $data['education'], PDO::PARAM_STR);
        $doctorStmt->bindParam(':experience', $data['experience'], PDO::PARAM_STR);
        $doctorStmt->bindParam(':bio', $data['bio'], PDO::PARAM_STR);
        $doctorStmt->bindParam(':doctor_id', $doctorId, PDO::PARAM_INT);
        
        $doctorStmt->execute();
        
        $pdo->commit();
        
        logActivity($doctorId, 'profile_update', 'Doctor updated profile information');
        
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        return "Profile update failed: " . $e->getMessage();
    }
}

function addPrescription($data) {
    global $pdo;

    $sql = "INSERT INTO prescriptions (doctor_id, patient_id, appointment_id, diagnosis, medications, advice)
            VALUES (:doctor_id, :patient_id, :appointment_id, :diagnosis, :medications, :advice)";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':doctor_id', $data['doctor_id'], PDO::PARAM_INT);
        $stmt->bindParam(':patient_id', $data['patient_id'], PDO::PARAM_INT);
        $stmt->bindParam(':appointment_id', $data['appointment_id'], PDO::PARAM_INT);
        $stmt->bindParam(':diagnosis', $data['diagnosis'], PDO::PARAM_STR);
        $stmt->bindParam(':medications', $data['medications'], PDO::PARAM_STR); // Needs to match table
        $stmt->bindParam(':advice', $data['advice'], PDO::PARAM_STR);

        $stmt->execute();
        return "Prescription added successfully.";
    } catch (PDOException $e) {
        return "Failed to add prescription: " . $e->getMessage();
    }
}


function updateAppointmentStatus($appointmentId, $status, $notes = '') {
    global $pdo;
    
    try {
        // Validate status
        $allowedStatuses = ['pending', 'approved', 'completed', 'cancelled', 'rejected'];
        if (!in_array($status, $allowedStatuses)) {
            throw new Exception("Invalid appointment status");
        }
        
        $sql = "UPDATE appointments SET status = :status, doctor_notes = :notes WHERE id = :appointment_id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':status', $status, PDO::PARAM_STR);
        $stmt->bindParam(':notes', $notes, PDO::PARAM_STR);
        $stmt->bindParam(':appointment_id', $appointmentId, PDO::PARAM_INT);
        
        $stmt->execute();
        
        // Get doctor ID for logging
        $appointment = getAppointmentDetails($appointmentId);
        if ($appointment) {
            logActivity($appointment['doctor_id'], 'appointment_status_update', "Updated appointment status to $status");
        }
        
        return true;
    } catch (Exception $e) {
        return "Failed to update appointment status: " . $e->getMessage();
    }
}

function getAppointmentDetails($appointmentId) {
    global $pdo;
    
    $sql = "SELECT a.*, 
                   CONCAT(p.first_name, ' ', p.last_name) as patient_name,
                   p.phone as patient_phone,
                   p.date_of_birth as patient_dob,
                   p.gender as patient_gender,
                   d.name as department_name,
                   doc.user_id as doctor_id
            FROM appointments a
            JOIN users p ON a.patient_id = p.id
            JOIN departments d ON a.department_id = d.id
            JOIN doctors doc ON a.doctor_id = doc.user_id
            WHERE a.id = :appointment_id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':appointment_id', $appointmentId, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getPatientHistory($patientId) {
    global $pdo;
    
    $sql = "SELECT a.*, 
                   CONCAT(d.first_name, ' ', d.last_name) as doctor_name,
                   dep.name as department_name
            FROM appointments a
            JOIN users d ON a.doctor_id = d.id
            JOIN departments dep ON a.department_id = dep.id
            WHERE a.patient_id = :patient_id
            ORDER BY a.appointment_date DESC
            LIMIT 10";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':patient_id', $patientId, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getPrescriptions($patientId, $doctorId = null) {
    global $pdo;
    
    $sql = "SELECT p.*, 
                   CONCAT(doc.first_name, ' ', doc.last_name) as doctor_name,
                   a.appointment_date
            FROM prescriptions p
            JOIN users doc ON p.doctor_id = doc.id
            JOIN appointments a ON p.appointment_id = a.id
            WHERE p.patient_id = :patient_id";
    
    if ($doctorId) {
        $sql .= " AND p.doctor_id = :doctor_id";
    }
    
    $sql .= " ORDER BY p.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':patient_id', $patientId, PDO::PARAM_INT);
    
    if ($doctorId) {
        $stmt->bindParam(':doctor_id', $doctorId, PDO::PARAM_INT);
    }
    
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function isValidDate($date) {
    return (bool)strtotime($date);
}

// Parse availability days
$availabilityDays = $doctorDetails['availability_days'] ? explode(',', $doctorDetails['availability_days']) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard | HealthPoint Hospital</title>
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
        
        .widget-content {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .widget-footer {
            font-size: 0.9rem;
            color: var(--gray);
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
        
        .status-cancelled {
            background-color: #f5f5f5;
            color: #757575;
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
        
        /* Appointment List */
        .appointment-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .appointment-card {
            background: white;
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-left: 4px solid var(--primary);
        }
        
        .appointment-info h3 {
            margin-bottom: 5px;
        }
        
        .appointment-meta {
            display: flex;
            gap: 15px;
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        /* Patient Card */
        .patient-card {
            background: white;
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            margin-bottom: 15px;
        }
        
        .patient-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }
        
        .patient-name {
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        .patient-meta {
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        /* Profile Styles */
        .profile-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background-color: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            font-weight: bold;
        }
        
        .profile-info h2 {
            margin-bottom: 5px;
        }
        
        .profile-info p {
            color: var(--gray);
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
        
        /* Prescription Styles */
        .prescription-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .prescription-form .form-group:last-child {
            grid-column: 1 / -1;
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
            
            .prescription-form {
                grid-template-columns: 1fr;
            }
            
            .appointment-card {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-user-md"></i>
            <h2>HealthPoint Doctor</h2>
        </div>
        <div class="sidebar-menu">
            <a href="#" class="menu-item active" data-section="dashboard">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            <a href="#" class="menu-item" data-section="appointments">
                <i class="fas fa-calendar-alt"></i>
                <span>My Appointments</span>
            </a>
            <a href="#" class="menu-item" data-section="patients">
                <i class="fas fa-user-injured"></i>
                <span>My Patients</span>
            </a>
            <a href="#" class="menu-item" data-section="prescriptions">
                <i class="fas fa-prescription"></i>
                <span>Prescriptions</span>
            </a>
            <a href="#" class="menu-item" data-section="availability">
                <i class="fas fa-clock"></i>
                <span>Availability</span>
            </a>
            <a href="#" class="menu-item" data-section="profile">
                <i class="fas fa-user"></i>
                <span>Profile Settings</span>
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
            <h2>HealthPoint Doctor</h2>
        </div>
        <div class="user-avatar"><?php echo substr($doctorName, 0, 2); ?></div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1 id="pageTitle">Doctor Dashboard</h1>
            <div class="user-info">
                <span>Dr. <?php echo htmlspecialchars($doctorName); ?></span>
                <div class="user-avatar"><?php echo substr($doctorName, 0, 2); ?></div>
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
                    <div class="widget-footer">Scheduled for today</div>
                </div>
                <div class="widget">
                    <div class="widget-header">
                        <div class="widget-title">Total Appointments</div>
                        <div class="widget-icon secondary">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                    </div>
                    <div class="widget-content"><?php echo $dashboardStats['total_appointments'] ?? 0; ?></div>
                    <div class="widget-footer">Completed appointments</div>
                </div>
                <div class="widget">
                    <div class="widget-header">
                        <div class="widget-title">Pending Appointments</div>
                        <div class="widget-icon warning">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                    <div class="widget-content"><?php echo $dashboardStats['pending_appointments'] ?? 0; ?></div>
                    <div class="widget-footer">Waiting for your action</div>
                </div>
                <div class="widget">
                    <div class="widget-header">
                        <div class="widget-title">Total Patients</div>
                        <div class="widget-icon danger">
                            <i class="fas fa-user-injured"></i>
                        </div>
                    </div>
                    <div class="widget-content"><?php echo $dashboardStats['total_patients'] ?? 0; ?></div>
                    <div class="widget-footer">Under your care</div>
                </div>
            </div>

            <div class="content-section">
                <div class="section-header">
                    <h2 class="section-title">Today's Schedule</h2>
                    <span><?php echo date('F j, Y'); ?></span>
                </div>
                <div class="appointment-list">
                    <?php if (empty($todayAppointments)): ?>
                        <div class="appointment-card">
                            <div class="appointment-info">
                                <h3>No appointments scheduled for today</h3>
                                <div class="appointment-meta">
                                    <span>Enjoy your day!</span>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($todayAppointments as $appointment): ?>
                            <div class="appointment-card">
                                <div class="appointment-info">
                                    <h3><?php echo htmlspecialchars($appointment['patient_name']); ?></h3>
                                    <div class="appointment-meta">
                                        <span><i class="fas fa-clock"></i> <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></span>
                                        <span><i class="fas fa-stethoscope"></i> <?php echo htmlspecialchars($appointment['department_name']); ?></span>
                                        <span class="status-badge status-<?php echo $appointment['status']; ?>">
                                            <?php echo ucfirst($appointment['status']); ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="appointment-actions">
                                    <button class="btn btn-primary btn-sm view-appointment" data-id="<?php echo $appointment['id']; ?>">
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="content-section">
                <div class="section-header">
                    <h2 class="section-title">Upcoming Appointments</h2>
                    <a href="#" class="btn btn-outline" data-section="appointments">View All</a>
                </div>
                <div class="appointment-list">
                    <?php if (empty($upcomingAppointments)): ?>
                        <div class="appointment-card">
                            <div class="appointment-info">
                                <h3>No upcoming appointments</h3>
                                <div class="appointment-meta">
                                    <span>Check back later for new appointments</span>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($upcomingAppointments as $appointment): ?>
                            <div class="appointment-card">
                                <div class="appointment-info">
                                    <h3><?php echo htmlspecialchars($appointment['patient_name']); ?></h3>
                                    <div class="appointment-meta">
                                        <span><i class="fas fa-calendar"></i> <?php echo date('M j, Y', strtotime($appointment['appointment_date'])); ?></span>
                                        <span><i class="fas fa-clock"></i> <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></span>
                                        <span class="status-badge status-<?php echo $appointment['status']; ?>">
                                            <?php echo ucfirst($appointment['status']); ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="appointment-actions">
                                    <button class="btn btn-primary btn-sm view-appointment" data-id="<?php echo $appointment['id']; ?>">
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Appointments Section -->
        <div class="content-section" id="appointments">
            <div class="section-header">
                <h2 class="section-title">My Appointments</h2>
                <div class="date-filter">
                    <input type="date" id="appointmentDate" class="form-control" value="<?php echo $today; ?>">
                </div>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Date & Time</th>
                            <th>Department</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="appointmentsTable">
                        <!-- Appointments will be loaded here -->
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Patients Section -->
        <div class="content-section" id="patients">
            <div class="section-header">
                <h2 class="section-title">My Patients</h2>
            </div>
            <div class="patient-list">
                <?php if (empty($recentPatients)): ?>
                    <div class="patient-card">
                        <div class="patient-header">
                            <div class="patient-name">No patients yet</div>
                        </div>
                        <div class="patient-meta">
                            <span>Patients will appear here after appointments</span>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($recentPatients as $patient): ?>
                        <div class="patient-card">
                            <div class="patient-header">
                                <div class="patient-name"><?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?></div>
                                <button class="btn btn-outline btn-sm view-patient-history" data-patient-id="<?php echo $patient['id']; ?>">
                                    View History
                                </button>
                            </div>
                            <div class="patient-meta">
                                <span><i class="fas fa-phone"></i> <?php echo htmlspecialchars($patient['phone']); ?></span>
                                <span><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($patient['email']); ?></span>
                                <span><i class="fas fa-birthday-cake"></i> <?php echo date('M j, Y', strtotime($patient['date_of_birth'])); ?></span>
                                <span><i class="fas fa-calendar"></i> Last visit: <?php echo date('M j, Y', strtotime($patient['last_visit'])); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Prescriptions Section -->
        <div class="content-section" id="prescriptions">
            <div class="section-header">
                <h2 class="section-title">Add Prescription</h2>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="add_prescription" value="1">
                <input type="hidden" name="doctor_id" value="<?php echo $doctorId; ?>">
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Appointment</label>
                        <select name="appointment_id" class="form-control" required id="appointmentSelect">
                            <option value="">Select Appointment</option>
                            <?php foreach ($upcomingAppointments as $appointment): ?>
                                <option value="<?php echo $appointment['id']; ?>" data-patient-id="<?php echo $appointment['patient_id']; ?>">
                                    <?php echo htmlspecialchars($appointment['patient_name'] . ' - ' . date('M j, Y', strtotime($appointment['appointment_date']))); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Patient</label>
                        <input type="hidden" name="patient_id" id="patientId">
                        <input type="text" class="form-control" id="patientName" readonly placeholder="Select appointment first">
                    </div>
                </div>
                
                <div class="prescription-form">
                    <div class="form-group">
                        <label class="form-label">Medication *</label>
                        <input type="text" name="medication" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Dosage *</label>
                        <input type="text" name="dosage" class="form-control" required placeholder="e.g., 500mg">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Frequency *</label>
                        <input type="text" name="frequency" class="form-control" required placeholder="e.g., Twice daily">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Duration *</label>
                        <input type="text" name="duration" class="form-control" required placeholder="e.g., 7 days">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Instructions</label>
                        <textarea name="instructions" class="form-control" rows="3" placeholder="Special instructions for the patient"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="Additional notes"></textarea>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">Add Prescription</button>
            </form>
        </div>

        <!-- Availability Section -->
        <div class="content-section" id="availability">
            <div class="section-header">
                <h2 class="section-title">Set Your Availability</h2>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="update_availability" value="1">
                
                <div class="form-group">
                    <label class="form-label">Available Days</label>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px;">
                        <?php
                        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
                        foreach ($days as $day): 
                        ?>
                            <label style="display: flex; align-items: center; gap: 8px;">
                                <input type="checkbox" name="availability[]" value="<?php echo $day; ?>" 
                                    <?php echo in_array($day, $availabilityDays) ? 'checked' : ''; ?>>
                                <?php echo ucfirst($day); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">Update Availability</button>
            </form>
        </div>

        <!-- Profile Section -->
        <div class="content-section" id="profile">
            <div class="profile-header">
                <div class="profile-avatar"><?php echo substr($doctorName, 0, 2); ?></div>
                <div class="profile-info">
                    <h2>Dr. <?php echo htmlspecialchars($doctorName); ?></h2>
                    <p><?php echo htmlspecialchars($doctorDetails['specialty'] ?? 'General Practitioner'); ?></p>
                </div>
            </div>
            
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="update_profile" value="1">
                
                <div class="section-header">
                    <h2 class="section-title">Personal Information</h2>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">First Name *</label>
                        <input type="text" name="first_name" class="form-control" value="<?php echo htmlspecialchars($doctorDetails['first_name'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Last Name *</label>
                        <input type="text" name="last_name" class="form-control" value="<?php echo htmlspecialchars($doctorDetails['last_name'] ?? ''); ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($doctorDetails['email'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone *</label>
                        <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($doctorDetails['phone'] ?? ''); ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Date of Birth</label>
                        <input type="date" name="date_of_birth" class="form-control" value="<?php echo htmlspecialchars($doctorDetails['date_of_birth'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Gender</label>
                        <select name="gender" class="form-control">
                            <option value="">Select Gender</option>
                            <option value="male" <?php echo ($doctorDetails['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
                            <option value="female" <?php echo ($doctorDetails['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
                            <option value="other" <?php echo ($doctorDetails['gender'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                </div>
                
                <div class="section-header">
                    <h2 class="section-title">Professional Information</h2>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Specialty *</label>
                        <input type="text" name="specialty" class="form-control" value="<?php echo htmlspecialchars($doctorDetails['specialty'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Years of Experience</label>
                        <input type="number" name="experience" class="form-control" value="<?php echo htmlspecialchars($doctorDetails['experience'] ?? ''); ?>" min="0" max="50">
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Education</label>
                    <textarea name="education" class="form-control" rows="3" placeholder="Medical degrees, certifications..."><?php echo htmlspecialchars($doctorDetails['education'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Bio</label>
                    <textarea name="bio" class="form-control" rows="4" placeholder="Tell patients about yourself and your approach to healthcare..."><?php echo htmlspecialchars($doctorDetails['bio'] ?? ''); ?></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">Update Profile</button>
            </form>
        </div>
    </div>

    <!-- Appointment Details Modal -->
    <div class="modal" id="appointmentModal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <div class="modal-header">
                <h2>Appointment Details</h2>
            </div>
            <div id="appointmentModalContent">
                <!-- Content loaded via AJAX -->
            </div>
        </div>
    </div>

    <!-- Patient History Modal -->
    <div class="modal" id="patientHistoryModal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <div class="modal-header">
                <h2>Patient History</h2>
            </div>
            <div id="patientHistoryContent">
                <!-- Content loaded via AJAX -->
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Navigation
        const menuItems = document.querySelectorAll('.menu-item');
        const contentSections = document.querySelectorAll('.content-section');
        const pageTitle = document.getElementById('pageTitle');
        
        menuItems.forEach(item => {
            item.addEventListener('click', function(e) {
                e.preventDefault();
                
                if (this.id === 'logoutBtn') {
                    if (confirm('Are you sure you want to logout?')) {
                        window.location.href = 'logout.php';
                    }
                    return;
                }
                
                const sectionId = this.getAttribute('data-section');
                
                // Update active states
                menuItems.forEach(mi => mi.classList.remove('active'));
                this.classList.add('active');
                
                contentSections.forEach(section => section.classList.remove('active'));
                document.getElementById(sectionId).classList.add('active');
                
                // Update page title
                const sectionName = this.querySelector('span').textContent;
                pageTitle.textContent = sectionName;
                
                // Close mobile sidebar
                sidebar.classList.remove('active');
            });
        });
        
        // Mobile menu toggle
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        
        menuToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
        });
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 992 && !sidebar.contains(e.target) && !menuToggle.contains(e.target)) {
                sidebar.classList.remove('active');
            }
        });
        
        // Appointment date filter
        const appointmentDate = document.getElementById('appointmentDate');
        if (appointmentDate) {
            appointmentDate.addEventListener('change', function() {
                loadAppointments(this.value);
            });
            
            // Load initial appointments
            loadAppointments(appointmentDate.value);
        }
        
        // Appointment selection for prescriptions
        const appointmentSelect = document.getElementById('appointmentSelect');
        const patientId = document.getElementById('patientId');
        const patientName = document.getElementById('patientName');
        
        if (appointmentSelect) {
            appointmentSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                const patientIdValue = selectedOption.getAttribute('data-patient-id');
                const patientNameValue = selectedOption.text.split(' - ')[0];
                
                patientId.value = patientIdValue || '';
                patientName.value = patientNameValue || '';
            });
        }
        
        // View appointment details
        document.addEventListener('click', function(e) {
            if (e.target.closest('.view-appointment')) {
                const button = e.target.closest('.view-appointment');
                const appointmentId = button.getAttribute('data-id');
                viewAppointmentDetails(appointmentId);
            }
            
            if (e.target.closest('.view-patient-history')) {
                const button = e.target.closest('.view-patient-history');
                const patientId = button.getAttribute('data-patient-id');
                viewPatientHistory(patientId);
            }
        });
        
        // Close modals
        document.querySelectorAll('.close-modal').forEach(closeBtn => {
            closeBtn.addEventListener('click', function() {
                this.closest('.modal').style.display = 'none';
            });
        });
        
        // Close modal when clicking outside
        window.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.style.display = 'none';
            }
        });
        
        // Functions
        function loadAppointments(date) {
            fetch(`doctor.php?action=get_appointments&date=${date}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(appointments => {
                    const table = document.getElementById('appointmentsTable');
                    table.innerHTML = '';
                    
                    if (appointments.length === 0) {
                        table.innerHTML = '<tr><td colspan="5" style="text-align: center;">No appointments found for this date</td></tr>';
                        return;
                    }
                    
                    appointments.forEach(appointment => {
                        const row = document.createElement('tr');
                        row.innerHTML = `
                            <td>${appointment.patient_name}</td>
                            <td>${appointment.appointment_date} at ${appointment.appointment_time}</td>
                            <td>${appointment.department_name}</td>
                            <td><span class="status-badge status-${appointment.status}">${appointment.status}</span></td>
                            <td>
                                <button class="btn btn-primary btn-sm view-appointment" data-id="${appointment.id}">
                                    <i class="fas fa-eye"></i> View
                                </button>
                            </td>
                        `;
                        table.appendChild(row);
                    });
                })
                .catch(error => {
                    console.error('Error loading appointments:', error);
                    const table = document.getElementById('appointmentsTable');
                    table.innerHTML = '<tr><td colspan="5" style="text-align: center; color: red;">Error loading appointments</td></tr>';
                });
        }
        
        function viewAppointmentDetails(appointmentId) {
            fetch(`doctor.php?action=get_appointment_details&id=${appointmentId}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(appointment => {
                    if (appointment.error) {
                        alert(appointment.error);
                        return;
                    }
                    
                    const modalContent = document.getElementById('appointmentModalContent');
                    modalContent.innerHTML = `
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Patient Name</label>
                                <input type="text" class="form-control" value="${appointment.patient_name || 'N/A'}" readonly>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Phone</label>
                                <input type="text" class="form-control" value="${appointment.patient_phone || 'N/A'}" readonly>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Date of Birth</label>
                                <input type="text" class="form-control" value="${appointment.patient_dob || 'N/A'}" readonly>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Gender</label>
                                <input type="text" class="form-control" value="${appointment.patient_gender || 'N/A'}" readonly>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Appointment Date</label>
                                <input type="text" class="form-control" value="${appointment.appointment_date || 'N/A'}" readonly>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Appointment Time</label>
                                <input type="text" class="form-control" value="${appointment.appointment_time || 'N/A'}" readonly>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Department</label>
                            <input type="text" class="form-control" value="${appointment.department_name || 'N/A'}" readonly>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Status</label>
                            <div>
                                <span class="status-badge status-${appointment.status || 'pending'}">${appointment.status || 'Pending'}</span>
                            </div>
                        </div>
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <input type="hidden" name="update_appointment_status" value="1">
                            <input type="hidden" name="appointment_id" value="${appointment.id}">
                            <div class="form-group">
                                <label class="form-label">Update Status</label>
                                <select name="status" class="form-control" required>
                                    <option value="pending" ${appointment.status === 'pending' ? 'selected' : ''}>Pending</option>
                                    <option value="approved" ${appointment.status === 'approved' ? 'selected' : ''}>Approved</option>
                                    <option value="completed" ${appointment.status === 'completed' ? 'selected' : ''}>Completed</option>
                                    <option value="cancelled" ${appointment.status === 'cancelled' ? 'selected' : ''}>Cancelled</option>
                                    <option value="rejected" ${appointment.status === 'rejected' ? 'selected' : ''}>Rejected</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Doctor Notes</label>
                                <textarea name="notes" class="form-control" rows="3" placeholder="Add notes about this appointment">${appointment.doctor_notes || ''}</textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Update Status</button>
                        </form>
                    `;
                    
                    document.getElementById('appointmentModal').style.display = 'flex';
                })
                .catch(error => {
                    console.error('Error loading appointment details:', error);
                    alert('Error loading appointment details');
                });
        }
        
        function viewPatientHistory(patientId) {
            fetch(`doctor.php?action=get_patient_history&patient_id=${patientId}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(history => {
                    if (history.error) {
                        alert(history.error);
                        return;
                    }
                    
                    const modalContent = document.getElementById('patientHistoryContent');
                    
                    if (history.length === 0) {
                        modalContent.innerHTML = '<p>No appointment history found for this patient.</p>';
                    } else {
                        let html = '<div class="appointment-list">';
                        history.forEach(appointment => {
                            html += `
                                <div class="appointment-card">
                                    <div class="appointment-info">
                                        <h3>Dr. ${appointment.doctor_name}</h3>
                                        <div class="appointment-meta">
                                            <span><i class="fas fa-calendar"></i> ${appointment.appointment_date}</span>
                                            <span><i class="fas fa-stethoscope"></i> ${appointment.department_name}</span>
                                            <span class="status-badge status-${appointment.status}">${appointment.status}</span>
                                        </div>
                                        ${appointment.doctor_notes ? `<p><strong>Notes:</strong> ${appointment.doctor_notes}</p>` : ''}
                                    </div>
                                </div>
                            `;
                        });
                        html += '</div>';
                        modalContent.innerHTML = html;
                    }
                    
                    document.getElementById('patientHistoryModal').style.display = 'flex';
                })
                .catch(error => {
                    console.error('Error loading patient history:', error);
                    alert('Error loading patient history');
                });
        }
    });
    </script>
</body>
</html>