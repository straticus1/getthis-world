<?php
/**
 * Authentication API Endpoints
 * Author: Ryan Coleman <coleman.ryan@gmail.com>
 * 
 * Handles authentication, registration, OAuth, and session management
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/config.php';
require_once '../classes/Database.php';
require_once '../classes/AuthManager.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    $authManager = new AuthManager($db);
    
    $method = $_SERVER['REQUEST_METHOD'];
    $endpoint = $_GET['endpoint'] ?? '';
    
    switch ($endpoint) {
        case 'login':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                break;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['email']) || !isset($input['password'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Email and password required']);
                break;
            }
            
            $result = $authManager->authenticate($input['email'], $input['password']);
            
            if ($result['success']) {
                http_response_code(200);
                
                // Set secure session cookie
                $cookieOptions = [
                    'expires' => time() + 86400, // 24 hours
                    'path' => '/',
                    'domain' => $_SERVER['HTTP_HOST'],
                    'secure' => isset($_SERVER['HTTPS']),
                    'httponly' => true,
                    'samesite' => 'Strict'
                ];
                
                setcookie('auth_token', $result['token'], $cookieOptions);
                setcookie('session_id', $result['session_id'], $cookieOptions);
            } else {
                http_response_code(401);
            }
            
            echo json_encode($result);
            break;
            
        case 'register':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                break;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            $requiredFields = ['email', 'name', 'password'];
            foreach ($requiredFields as $field) {
                if (!isset($input[$field]) || empty($input[$field])) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => "{$field} is required"]);
                    exit;
                }
            }
            
            $result = $authManager->register($input);
            
            if ($result['success']) {
                http_response_code(201);
            } else {
                http_response_code(400);
            }
            
            echo json_encode($result);
            break;
            
        case 'oauth':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                break;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['provider']) || !isset($input['code'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Provider and code required']);
                break;
            }
            
            $result = $authManager->authenticateOAuth($input['provider'], $input['code']);
            
            if ($result['success']) {
                http_response_code(200);
                
                // Set secure session cookie
                $cookieOptions = [
                    'expires' => time() + 86400, // 24 hours
                    'path' => '/',
                    'domain' => $_SERVER['HTTP_HOST'],
                    'secure' => isset($_SERVER['HTTPS']),
                    'httponly' => true,
                    'samesite' => 'Strict'
                ];
                
                setcookie('auth_token', $result['token'], $cookieOptions);
                setcookie('session_id', $result['session_id'], $cookieOptions);
            } else {
                http_response_code(401);
            }
            
            echo json_encode($result);
            break;
            
        case 'validate':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                break;
            }
            
            // Get token from header or cookie
            $token = null;
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
            
            if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
                $token = $matches[1];
            } elseif (isset($_COOKIE['auth_token'])) {
                $token = $_COOKIE['auth_token'];
            }
            
            if (!$token) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'No token provided']);
                break;
            }
            
            $result = $authManager->validateToken($token);
            
            if (!$result['success']) {
                http_response_code(401);
            }
            
            echo json_encode($result);
            break;
            
        case 'logout':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                break;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $sessionId = $_COOKIE['session_id'] ?? $input['session_id'] ?? null;
            $logoutAll = $input['logout_all'] ?? false;
            
            $result = $authManager->logout($sessionId, $logoutAll);
            
            // Clear cookies
            if (isset($_COOKIE['auth_token'])) {
                setcookie('auth_token', '', time() - 3600, '/');
            }
            if (isset($_COOKIE['session_id'])) {
                setcookie('session_id', '', time() - 3600, '/');
            }
            
            echo json_encode($result);
            break;
            
        case 'profile':
            if ($method === 'GET') {
                // Get user profile
                $token = null;
                $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
                
                if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
                    $token = $matches[1];
                } elseif (isset($_COOKIE['auth_token'])) {
                    $token = $_COOKIE['auth_token'];
                }
                
                if (!$token) {
                    http_response_code(401);
                    echo json_encode(['success' => false, 'error' => 'Authentication required']);
                    break;
                }
                
                $validation = $authManager->validateToken($token);
                if (!$validation['success']) {
                    http_response_code(401);
                    echo json_encode(['success' => false, 'error' => 'Invalid token']);
                    break;
                }
                
                $userId = $validation['user']['id'];
                $result = $authManager->getCrossPlatformUserData($userId);
                
                if (!$result['success']) {
                    http_response_code(404);
                }
                
                echo json_encode($result);
                
            } elseif ($method === 'PUT') {
                // Update user profile
                $token = null;
                $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
                
                if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
                    $token = $matches[1];
                } elseif (isset($_COOKIE['auth_token'])) {
                    $token = $_COOKIE['auth_token'];
                }
                
                if (!$token) {
                    http_response_code(401);
                    echo json_encode(['success' => false, 'error' => 'Authentication required']);
                    break;
                }
                
                $validation = $authManager->validateToken($token);
                if (!$validation['success']) {
                    http_response_code(401);
                    echo json_encode(['success' => false, 'error' => 'Invalid token']);
                    break;
                }
                
                $userId = $validation['user']['id'];
                $input = json_decode(file_get_contents('php://input'), true);
                
                // Update user profile fields
                $allowedFields = ['name', 'bio', 'title', 'linkedin_url', 'twitter_handle', 'website_url', 'country_id'];
                $updateFields = [];
                $updateValues = [];
                
                foreach ($allowedFields as $field) {
                    if (isset($input[$field])) {
                        $updateFields[] = "{$field} = ?";
                        $updateValues[] = $input[$field];
                    }
                }
                
                if (empty($updateFields)) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'No valid fields to update']);
                    break;
                }
                
                $updateValues[] = $userId;
                $sql = "UPDATE users SET " . implode(', ', $updateFields) . ", updated_at = NOW() WHERE id = ?";
                
                $stmt = $db->prepare($sql);
                $success = $stmt->execute($updateValues);
                
                if ($success) {
                    echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
                } else {
                    http_response_code(500);
                    echo json_encode(['success' => false, 'error' => 'Failed to update profile']);
                }
                
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
            }
            break;
            
        case 'sync':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                break;
            }
            
            $token = null;
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
            
            if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
                $token = $matches[1];
            } elseif (isset($_COOKIE['auth_token'])) {
                $token = $_COOKIE['auth_token'];
            }
            
            if (!$token) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                break;
            }
            
            $validation = $authManager->validateToken($token);
            if (!$validation['success']) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Invalid token']);
                break;
            }
            
            $userId = $validation['user']['id'];
            $input = json_decode(file_get_contents('php://input'), true);
            $getThisMoneyId = $input['getthis_money_id'] ?? null;
            
            $result = $authManager->syncUserWithGetThisMoney($userId, $getThisMoneyId);
            echo json_encode($result);
            break;
            
        case 'sessions':
            if ($method !== 'GET') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                break;
            }
            
            $token = null;
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
            
            if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
                $token = $matches[1];
            } elseif (isset($_COOKIE['auth_token'])) {
                $token = $_COOKIE['auth_token'];
            }
            
            if (!$token) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                break;
            }
            
            $validation = $authManager->validateToken($token);
            if (!$validation['success']) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Invalid token']);
                break;
            }
            
            $userId = $validation['user']['id'];
            
            // Get all active sessions for user
            $sql = "SELECT session_id, ip_address, user_agent, platform, 
                           last_activity, created_at, expires_at
                   FROM user_sessions 
                   WHERE user_id = ? AND is_active = TRUE AND expires_at > NOW()
                   ORDER BY last_activity DESC";
            
            $stmt = $db->prepare($sql);
            $stmt->execute([$userId]);
            $sessions = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'sessions' => $sessions
            ]);
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Endpoint not found']);
            break;
    }
    
} catch (Exception $e) {
    error_log("Auth API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Internal server error']);
}
?>