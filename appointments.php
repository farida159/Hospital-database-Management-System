<?php
// appointments.php
require_once 'config.php';

function bookAppointment($appointmentData) {
    global $pdo;
    
    try {
        $sql = "INSERT INTO appointments (patient_id, doctor_id, department_id, appointment_date, appointment_time, notes) 
                VALUES (:patient_id, :doctor_id, :department_id, :appointment_date, :appointment_time, :notes)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':patient_id', $appointmentData['patient_id'], PDO::PARAM_INT);
        $stmt->bindParam(':doctor_id', $appointmentData['doctor_id'], PDO::PARAM_INT);
        $stmt->bindParam(':department_id', $appointmentData['department_id'], PDO::PARAM_INT);
        $stmt->bindParam(':appointment_date', $appointmentData['appointment_date'], PDO::PARAM_STR);
        $stmt->bindParam(':appointment_time', $appointmentData['appointment_time'], PDO::PARAM_STR);
        $stmt->bindParam(':notes', $appointmentData['notes'], PDO::PARAM_STR);
        
        $stmt->execute();
        $appointmentId = $pdo->lastInsertId();
        
        // Log activity
        logActivity($appointmentData['patient_id'], 'appointment_booking', 'Appointment booked with ID: ' . $appointmentId);
        
        return $appointmentId;
    } catch (Exception $e) {
        return "Appointment booking failed: " . $e->getMessage();
    }
}

function getPatientAppointments($patientId) {
    global $pdo;
    
    $sql = "SELECT a.*, d.name as department_name, 
                   CONCAT(u.first_name, ' ', u.last_name) as doctor_name
            FROM appointments a
            JOIN departments d ON a.department_id = d.id
            JOIN users u ON a.doctor_id = u.id
            WHERE a.patient_id = :patient_id
            ORDER BY a.appointment_date DESC, a.appointment_time DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':patient_id', $patientId, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getAllAppointments($filters = []) {
    global $pdo;
    
    $sql = "SELECT a.*, d.name as department_name, 
                   CONCAT(du.first_name, ' ', du.last_name) as doctor_name,
                   CONCAT(pu.first_name, ' ', pu.last_name) as patient_name
            FROM appointments a
            JOIN departments d ON a.department_id = d.id
            JOIN users du ON a.doctor_id = du.id
            JOIN users pu ON a.patient_id = pu.id
            WHERE 1=1";
    
    $params = [];
    
    if (!empty($filters['status'])) {
        $sql .= " AND a.status = :status";
        $params[':status'] = $filters['status'];
    }
    
    if (!empty($filters['doctor_id'])) {
        $sql .= " AND a.doctor_id = :doctor_id";
        $params[':doctor_id'] = $filters['doctor_id'];
    }
    
    if (!empty($filters['date_from'])) {
        $sql .= " AND a.appointment_date >= :date_from";
        $params[':date_from'] = $filters['date_from'];
    }
    
    if (!empty($filters['date_to'])) {
        $sql .= " AND a.appointment_date <= :date_to";
        $params[':date_to'] = $filters['date_to'];
    }
    
    $sql .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function updateAppointmentStatus($appointmentId, $status) {
    global $pdo;
    
    $sql = "UPDATE appointments SET status = :status WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':status', $status, PDO::PARAM_STR);
    $stmt->bindParam(':id', $appointmentId, PDO::PARAM_INT);
    
    return $stmt->execute();
}

function getDoctorsByDepartment($departmentId) {
    global $pdo;
    
    $sql = "SELECT u.id, CONCAT(u.first_name, ' ', u.last_name) as name, d.specialty
            FROM users u
            JOIN doctors d ON u.id = d.user_id
            WHERE d.department_id = :department_id AND u.is_active = 1";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':department_id', $departmentId, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>