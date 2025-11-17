<?php
// ajax.php
session_start();
require_once 'auth.php';
require_once 'appointments.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'get_doctors':
        $departmentId = $_GET['department_id'] ?? 0;
        $doctors = getDoctorsByDepartment($departmentId);
        echo json_encode($doctors);
        break;
        
    case 'cancel_appointment':
        if (getUserType() === 'patient') {
            $appointmentId = $_POST['appointment_id'] ?? 0;
            $result = updateAppointmentStatus($appointmentId, 'cancelled');
            if ($result) {
                logActivity($_SESSION['user_id'], 'appointment_cancellation', 'Patient cancelled appointment ID: ' . $appointmentId);
            }
            echo json_encode(['success' => $result, 'message' => $result ? 'Appointment cancelled' : 'Failed to cancel appointment']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>