<?php
// helpers.php
require_once 'config.php';

function getAllDepartments() {
    global $pdo;
    
    $sql = "SELECT * FROM departments ORDER BY name";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getDashboardStats($userType, $userId = null) {
    global $pdo;
    $stats = [];
    
    if ($userType === 'admin') {
        // Admin dashboard stats
        $sql = "SELECT 
                (SELECT COUNT(*) FROM appointments WHERE DATE(appointment_date) = CURDATE()) as today_appointments,
                (SELECT COUNT(*) FROM appointments WHERE status = 'pending') as pending_appointments,
                (SELECT COUNT(*) FROM users WHERE user_type = 'patient') as total_patients,
                (SELECT COUNT(*) FROM users WHERE user_type = 'doctor') as total_doctors,
                (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE MONTH(payment_date) = MONTH(CURDATE()) AND status = 'paid') as monthly_revenue,
                (SELECT COUNT(*) FROM messages WHERE is_read = 0 AND receiver_id IN (SELECT id FROM users WHERE user_type = 'admin')) as unread_messages";
                
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    } elseif ($userType === 'patient') {
        // Patient dashboard stats
        $sql = "SELECT 
                (SELECT COUNT(*) FROM appointments WHERE patient_id = :patient_id1 AND DATE(appointment_date) >= CURDATE() AND status IN ('approved', 'pending')) as upcoming_appointments,
                (SELECT COUNT(*) FROM appointments WHERE patient_id = :patient_id2 AND status = 'pending') as pending_appointments,
                (SELECT COUNT(*) FROM messages WHERE receiver_id = :patient_id3 AND is_read = 0) as unread_messages,
                (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE patient_id = :patient_id4 AND status = 'pending') as outstanding_payments";
                
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':patient_id1' => $userId,
            ':patient_id2' => $userId,
            ':patient_id3' => $userId,
            ':patient_id4' => $userId,
        ]);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    return $stats;
}

function getPatientTests($patientId) {
    global $pdo;
    
    $sql = "SELECT pt.*, ts.name as test_name, ts.price,
                   CONCAT(u.first_name, ' ', u.last_name) as doctor_name
            FROM patient_tests pt
            JOIN tests_services ts ON pt.test_id = ts.id
            LEFT JOIN users u ON pt.doctor_id = u.id
            WHERE pt.patient_id = :patient_id
            ORDER BY pt.test_date DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':patient_id', $patientId, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getPatientPayments($patientId) {
    global $pdo;
    
    $sql = "SELECT p.*, a.id as appointment_id
            FROM payments p
            LEFT JOIN appointments a ON p.appointment_id = a.id
            WHERE p.patient_id = :patient_id
            ORDER BY p.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':patient_id', $patientId, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}




function getUpcomingAppointments($patientId, $limit = 5) {
    global $pdo;
    
    $sql = "SELECT a.*, d.name as department_name, 
                   CONCAT(u.first_name, ' ', u.last_name) as doctor_name
            FROM appointments a
            JOIN departments d ON a.department_id = d.id
            JOIN users u ON a.doctor_id = u.id
            WHERE a.patient_id = :patient_id 
            AND a.appointment_date >= CURDATE()
            AND a.status IN ('pending', 'approved')
            ORDER BY a.appointment_date ASC, a.appointment_time ASC
            LIMIT :limit";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':patient_id', $patientId, PDO::PARAM_INT);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getRecentPatientTests($patientId, $limit = 5) {
    global $pdo;
    
    $sql = "SELECT pt.*, ts.name as test_name, ts.price,
                   CONCAT(u.first_name, ' ', u.last_name) as doctor_name
            FROM patient_tests pt
            JOIN tests_services ts ON pt.test_id = ts.id
            LEFT JOIN users u ON pt.doctor_id = u.id
            WHERE pt.patient_id = :patient_id
            ORDER BY pt.test_date DESC
            LIMIT :limit";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':patient_id', $patientId, PDO::PARAM_INT);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getUnreadMessageCount($userId) {
    global $pdo;
    
    $sql = "SELECT COUNT(*) as count FROM messages 
            WHERE receiver_id = :user_id AND is_read = 0";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
    $stmt->execute();
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'];
}

function getRecentNotifications($userId, $limit = 10) {
    global $pdo;
    
    $sql = "SELECT * FROM notifications 
            WHERE user_id = :user_id 
            ORDER BY created_at DESC 
            LIMIT :limit";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getStatusBadgeColor($status) {
    switch($status) {
        case 'approved': return 'success';
        case 'pending': return 'warning';
        case 'rejected': return 'danger';
        case 'completed': return 'info';
        case 'cancelled': return 'secondary';
        default: return 'secondary';
    }
}

function getNotificationAlertType($type) {
    switch($type) {
        case 'appointment': return 'info';
        case 'prescription': return 'success';
        case 'test': return 'warning';
        case 'payment': return 'primary';
        default: return 'secondary';
    }
}

function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );
    
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}

// Payment related functions
function processPayment($paymentData) {
    global $pdo;
    
    try {
        $pdo->beginTransaction();
        
        // Update payment status
        $sql = "UPDATE payments SET status = 'paid', payment_date = NOW() 
                WHERE id = :payment_id AND patient_id = :patient_id";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':payment_id', $paymentData['payment_id'], PDO::PARAM_INT);
        $stmt->bindParam(':patient_id', $paymentData['patient_id'], PDO::PARAM_INT);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            // Create notification
            createNotification(
                $paymentData['patient_id'],
                'Payment Successful',
                'Your payment of ৳' . $paymentData['amount'] . ' has been processed successfully.',
                'payment',
                $paymentData['payment_id'],
                'payment'
            );
            
            // Log activity
            logActivity($paymentData['patient_id'], 'payment_success', 'Payment completed for ID: ' . $paymentData['payment_id']);
            
            $pdo->commit();
            return true;
        }
        
        $pdo->rollBack();
        return false;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}

function createNotification($userId, $title, $message, $type, $relatedId = null, $relatedType = null) {
    global $pdo;
    
    $sql = "INSERT INTO notifications (user_id, title, message, type, related_id, related_type) 
            VALUES (:user_id, :title, :message, :type, :related_id, :related_type)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindParam(':title', $title, PDO::PARAM_STR);
    $stmt->bindParam(':message', $message, PDO::PARAM_STR);
    $stmt->bindParam(':type', $type, PDO::PARAM_STR);
    $stmt->bindParam(':related_id', $relatedId, PDO::PARAM_INT);
    $stmt->bindParam(':related_type', $relatedType, PDO::PARAM_STR);
    
    return $stmt->execute();
}

?>
