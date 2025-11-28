<?php
/**
 * User Management API
 */

require_once __DIR__ . '/../config/bootstrap.php';

use App\Models\User;

header('Content-Type: application/json; charset=utf-8');

try {
    $userModel = new User();
    $action = $_GET['action'] ?? $_POST['action'] ?? '';

    switch ($action) {
        case 'check_password':
            // Check if user needs password
            $userId = $_POST['user_id'] ?? '';
            
            if (empty($userId)) {
                throw new Exception('User ID cannot be empty');
            }
            
            $needsPassword = $userModel->needsPassword($userId);
            
            echo json_encode([
                'success' => true,
                'needs_password' => $needsPassword
            ]);
            break;

        case 'verify_password':
            // Verify password
            $userId = $_POST['user_id'] ?? '';
            $password = $_POST['password'] ?? '';
            
            if (empty($userId)) {
                throw new Exception('User ID cannot be empty');
            }
            
            $valid = $userModel->verifyPassword($userId, $password);
            
            if (!$valid) {
                throw new Exception('Incorrect password');
            }
            
            // If user not exists, create user record
            if (!$userModel->findByUserId($userId)) {
                $userModel->createOrUpdate($userId);
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Verification successful'
            ]);
            break;

        case 'set_password':
            // Set password
            $userId = $_POST['user_id'] ?? '';
            $password = $_POST['password'] ?? '';
            
            if (empty($userId)) {
                throw new Exception('User ID cannot be empty');
            }
            
            if (empty($password)) {
                throw new Exception('Password cannot be empty');
            }
            
            if (strlen($password) < 6) {
                throw new Exception('Password must be at least 6 characters');
            }
            
            if (!preg_match('/^[A-Za-z0-9]+$/', $password)) {
                throw new Exception('Password can only contain letters and numbers');
            }
            
            $success = $userModel->setPassword($userId, $password);
            
            if (!$success) {
                throw new Exception('Password set failed');
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Password set successfully'
            ]);
            break;

        case 'remove_password':
            // Remove password
            $userId = $_POST['user_id'] ?? '';
            
            if (empty($userId)) {
                throw new Exception('User ID cannot be empty');
            }
            
            $success = $userModel->removePassword($userId);
            
            if (!$success) {
                throw new Exception('Password removal failed');
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Password removed'
            ]);
            break;

        case 'has_password':
            // Check if has password
            $userId = $_POST['user_id'] ?? '';
            
            if (empty($userId)) {
                throw new Exception('User ID cannot be empty');
            }
            
            $hasPassword = $userModel->hasPassword($userId);
            
            echo json_encode([
                'success' => true,
                'has_password' => $hasPassword
            ]);
            break;

        case 'ensure_user':
            // Ensure user exists
            $userId = $_POST['user_id'] ?? '';
            
            if (empty($userId)) {
                throw new Exception('User ID cannot be empty');
            }
            
            // If user not exists, create user record (no password)
            if (!$userModel->findByUserId($userId)) {
                $userModel->createOrUpdate($userId);
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'User ensured to exist'
            ]);
            break;

        default:
            throw new Exception('Invalid operation');
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
