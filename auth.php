<?php
// auth.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config.php';

function loginUser($email, $password) {
    global $pdo;
    
    $sql = "SELECT id, email, password, first_name, last_name, user_type FROM users WHERE email = :email AND is_active = 1";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':email', $email, PDO::PARAM_STR);
    $stmt->execute();
    
    if ($stmt->rowCount() == 1) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['user_type'] = $user['user_type'];
            
            // Log activity
            logActivity($user['id'], 'login', 'User logged in');
            
            return true;
        }
    }
    return false;
}

function registerPatient($userData) {
    global $pdo;
    
    try {
        $pdo->beginTransaction();
        
        // Check if email already exists
        $checkSql = "SELECT id FROM users WHERE email = :email";
        $checkStmt = $pdo->prepare($checkSql);
        $checkStmt->bindParam(':email', $userData['email'], PDO::PARAM_STR);
        $checkStmt->execute();
        
        if ($checkStmt->rowCount() > 0) {
            return "Email already exists";
        }
        
        // Insert user
        $sql = "INSERT INTO users (email, password, first_name, last_name, phone, date_of_birth, gender, address, user_type) 
                VALUES (:email, :password, :first_name, :last_name, :phone, :date_of_birth, :gender, :address, 'patient')";
        
        $stmt = $pdo->prepare($sql);
        $hashedPassword = password_hash($userData['password'], PASSWORD_DEFAULT);
        
        $stmt->bindParam(':email', $userData['email'], PDO::PARAM_STR);
        $stmt->bindParam(':password', $hashedPassword, PDO::PARAM_STR);
        $stmt->bindParam(':first_name', $userData['first_name'], PDO::PARAM_STR);
        $stmt->bindParam(':last_name', $userData['last_name'], PDO::PARAM_STR);
        $stmt->bindParam(':phone', $userData['phone'], PDO::PARAM_STR);
        $stmt->bindParam(':date_of_birth', $userData['date_of_birth'], PDO::PARAM_STR);
        $stmt->bindParam(':gender', $userData['gender'], PDO::PARAM_STR);
        $stmt->bindParam(':address', $userData['address'], PDO::PARAM_STR);
        
        $stmt->execute();
        $userId = $pdo->lastInsertId();
        
        // Log activity
        logActivity($userId, 'registration', 'New patient registered');
        
        $pdo->commit();
        return $userId;
    } catch (Exception $e) {
        $pdo->rollBack();
        return "Registration failed: " . $e->getMessage();
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getUserType() {
    return $_SESSION['user_type'] ?? null;
}

function logout() {
    if (isset($_SESSION['user_id'])) {
        logActivity($_SESSION['user_id'], 'logout', 'User logged out');
    }
    
    session_unset();
    session_destroy();
}

function logActivity($userId, $activityType, $description) {
    global $pdo;
    
    $sql = "INSERT INTO activity_logs (user_id, activity_type, description, ip_address) 
            VALUES (:user_id, :activity_type, :description, :ip_address)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindParam(':activity_type', $activityType, PDO::PARAM_STR);
    $stmt->bindParam(':description', $description, PDO::PARAM_STR);
    $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR'], PDO::PARAM_STR);
    
    $stmt->execute();
}

?>
<?php
$action = $_POST['action'] ?? '';

switch ($action) {

    case 'process_payment':
        if (getUserType() === 'patient') {
            $paymentId = $_POST['payment_id'] ?? 0;
            $patientId = $_SESSION['user_id'];
            
            // Get payment details
            $payment = getPaymentDetails($paymentId, $patientId);
            
            if ($payment && $payment['status'] === 'pending') {
                $paymentData = [
                    'payment_id' => $paymentId,
                    'patient_id' => $patientId,
                    'amount' => $payment['amount']
                ];
                
                $result = processPayment($paymentData);
                echo json_encode([
                    'success' => $result, 
                    'message' => $result ? 'Payment processed successfully' : 'Payment failed'
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid payment']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;

    case 'update_profile':
        if (isLoggedIn()) {
            $userId = $_SESSION['user_id'];
            $result = updateUserProfile($userId, $_POST);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
        }
        break;

    case 'upload_prescription':
        if (getUserType() === 'patient') {
            $result = handlePrescriptionUpload($_FILES['prescription'], $_SESSION['user_id']);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>

