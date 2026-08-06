<?php
/**
 * Cross-Platform Synchronization API
 * Author: Ryan Coleman <coleman.ryan@gmail.com>
 * 
 * Handles real-time sync between GetThis.World and GetThis.Money
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-API-Key');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/config.php';
require_once '../classes/Database.php';
require_once '../classes/AuthManager.php';
require_once '../classes/GetThisMoneyIntegration.php';

// Helper function to authenticate API key or user token
function authenticate($db, $authManager) {
    // Check for API key first
    $apiKey = $_SERVER['HTTP_X_API_KEY'] ?? $_GET['api_key'] ?? null;
    
    if ($apiKey) {
        // Validate API key
        $sql = "SELECT u.*, us.subscription_tier 
               FROM users u
               LEFT JOIN user_subscriptions us ON u.id = us.user_id
               WHERE u.api_key = ? AND u.status = 'active'";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$apiKey]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Log API usage
            $logSql = "INSERT INTO api_usage (
                user_id, api_key, endpoint, method, ip_address, user_agent, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, NOW())";
            
            $logStmt = $db->prepare($logSql);
            $logStmt->execute([
                $user['id'],
                $apiKey,
                $_SERVER['REQUEST_URI'],
                $_SERVER['REQUEST_METHOD'],
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);
            
            return ['type' => 'api_key', 'user' => $user];
        }
    }
    
    // Check for JWT token
    $token = null;
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    
    if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
        $token = $matches[1];
    } elseif (isset($_COOKIE['auth_token'])) {
        $token = $_COOKIE['auth_token'];
    }
    
    if ($token) {
        $validation = $authManager->validateToken($token);
        if ($validation['success']) {
            return ['type' => 'token', 'user' => $validation['user']];
        }
    }
    
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Authentication required']);
    return null;
}

try {
    $database = new Database();
    $db = $database->getConnection();
    $authManager = new AuthManager($db);
    $integration = new GetThisMoneyIntegration($db);
    
    $method = $_SERVER['REQUEST_METHOD'];
    $endpoint = $_GET['endpoint'] ?? '';
    
    switch ($endpoint) {
        case 'ideas':
            if ($method === 'POST') {
                // Sync ideas from GetThis.Money
                $auth = authenticate($db, $authManager);
                if (!$auth) break;
                
                $input = json_decode(file_get_contents('php://input'), true);
                $limit = min(intval($input['limit'] ?? 100), 1000);
                
                $result = $integration->syncIdeas($limit);
                
                if ($result) {
                    http_response_code(200);
                    echo json_encode([
                        'success' => true,
                        'sync_result' => $result
                    ]);
                } else {
                    http_response_code(500);
                    echo json_encode(['success' => false, 'error' => 'Sync failed']);
                }
                
            } elseif ($method === 'GET') {
                // Get sync status and statistics
                $auth = authenticate($db, $authManager);
                if (!$auth) break;
                
                $stats = $integration->getSyncStats();
                
                echo json_encode([
                    'success' => true,
                    'sync_stats' => $stats
                ]);
                
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
            }
            break;
            
        case 'collaboration':
            if ($method !== 'PUT') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                break;
            }
            
            $auth = authenticate($db, $authManager);
            if (!$auth) break;
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['idea_id']) || !isset($input['collaboration_data'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Idea ID and collaboration data required']);
                break;
            }
            
            $ideaId = $input['idea_id'];
            $collaborationData = $input['collaboration_data'];
            
            $result = $integration->sendCollaborationData($ideaId, $collaborationData);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Collaboration data synced']);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to sync collaboration data']);
            }
            break;
            
        case 'stats':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                break;
            }
            
            $auth = authenticate($db, $authManager);
            if (!$auth) break;
            
            // Sync collaboration statistics back to GetThis.Money
            $result = $integration->syncCollaborationStats();
            
            if ($result !== false) {
                echo json_encode([
                    'success' => true,
                    'synced_ideas' => $result
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Stats sync failed']);
            }
            break;
            
        case 'user-activity':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                break;
            }
            
            $auth = authenticate($db, $authManager);
            if (!$auth) break;
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['user_id']) || !isset($input['activity'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'User ID and activity data required']);
                break;
            }
            
            $userId = $input['user_id'];
            $activity = $input['activity'];
            $platform = $input['platform'] ?? 'getthis.money';
            
            // Store cross-platform activity
            $sql = "INSERT INTO cross_platform_analytics (
                user_id, platform, event_type, event_data, 
                session_id, ip_address, user_agent, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $stmt = $db->prepare($sql);
            $success = $stmt->execute([
                $userId,
                $platform,
                $activity['event_type'] ?? 'general',
                json_encode($activity),
                $input['session_id'] ?? null,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);
            
            if ($success) {
                echo json_encode(['success' => true, 'message' => 'Activity logged']);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to log activity']);
            }
            break;
            
        case 'notifications':
            if ($method === 'POST') {
                // Create cross-platform notification
                $auth = authenticate($db, $authManager);
                if (!$auth) break;
                
                $input = json_decode(file_get_contents('php://input'), true);
                
                $requiredFields = ['user_id', 'type', 'title', 'message'];
                foreach ($requiredFields as $field) {
                    if (!isset($input[$field])) {
                        http_response_code(400);
                        echo json_encode(['success' => false, 'error' => "{$field} is required"]);
                        exit;
                    }
                }
                
                $sql = "INSERT INTO notifications (
                    user_id, type, title, message, data, action_url,
                    platform, priority, expires_at, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                
                $stmt = $db->prepare($sql);
                $success = $stmt->execute([
                    $input['user_id'],
                    $input['type'],
                    $input['title'],
                    $input['message'],
                    json_encode($input['data'] ?? null),
                    $input['action_url'] ?? null,
                    $input['platform'] ?? 'getthis.money',
                    $input['priority'] ?? 'normal',
                    $input['expires_at'] ?? null
                ]);
                
                if ($success) {
                    $notificationId = $db->lastInsertId();
                    echo json_encode([
                        'success' => true,
                        'notification_id' => $notificationId
                    ]);
                } else {
                    http_response_code(500);
                    echo json_encode(['success' => false, 'error' => 'Failed to create notification']);
                }
                
            } elseif ($method === 'GET') {
                // Get user notifications
                $auth = authenticate($db, $authManager);
                if (!$auth) break;
                
                $userId = $_GET['user_id'] ?? $auth['user']['id'];
                $limit = min(intval($_GET['limit'] ?? 20), 100);
                $offset = max(intval($_GET['offset'] ?? 0), 0);
                $unreadOnly = $_GET['unread_only'] ?? false;
                
                $whereClauses = ['user_id = ?'];
                $params = [$userId];
                
                if ($unreadOnly) {
                    $whereClauses[] = 'read_at IS NULL';
                }
                
                $whereClauses[] = '(expires_at IS NULL OR expires_at > NOW())';
                
                $sql = "SELECT id, type, title, message, data, action_url, 
                              platform, priority, read_at, created_at
                       FROM notifications 
                       WHERE " . implode(' AND ', $whereClauses) . "
                       ORDER BY created_at DESC
                       LIMIT ? OFFSET ?";
                
                $params[] = $limit;
                $params[] = $offset;
                
                $stmt = $db->prepare($sql);
                $stmt->execute($params);
                $notifications = $stmt->fetchAll();
                
                // Get unread count
                $countSql = "SELECT COUNT(*) as unread_count FROM notifications 
                            WHERE user_id = ? AND read_at IS NULL 
                            AND (expires_at IS NULL OR expires_at > NOW())";
                $countStmt = $db->prepare($countSql);
                $countStmt->execute([$userId]);
                $unreadCount = $countStmt->fetch()['unread_count'];
                
                echo json_encode([
                    'success' => true,
                    'notifications' => $notifications,
                    'unread_count' => $unreadCount,
                    'pagination' => [
                        'limit' => $limit,
                        'offset' => $offset,
                        'has_more' => count($notifications) == $limit
                    ]
                ]);
                
            } elseif ($method === 'PUT') {
                // Mark notification as read
                $auth = authenticate($db, $authManager);
                if (!$auth) break;
                
                $input = json_decode(file_get_contents('php://input'), true);
                $notificationId = $input['notification_id'] ?? $_GET['notification_id'];
                
                if (!$notificationId) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Notification ID required']);
                    break;
                }
                
                $sql = "UPDATE notifications SET read_at = NOW() 
                       WHERE id = ? AND user_id = ?";
                
                $stmt = $db->prepare($sql);
                $success = $stmt->execute([$notificationId, $auth['user']['id']]);
                
                if ($success) {
                    echo json_encode(['success' => true, 'message' => 'Notification marked as read']);
                } else {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'error' => 'Notification not found']);
                }
                
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
            }
            break;
            
        case 'health':
            // Health check endpoint
            if ($method !== 'GET') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                break;
            }
            
            // Test database connection
            try {
                $stmt = $db->prepare("SELECT 1");
                $stmt->execute();
                
                // Test GetThis.Money connection
                $connectionTest = $integration->testConnection();
                
                echo json_encode([
                    'success' => true,
                    'status' => 'healthy',
                    'database' => 'connected',
                    'getthis_money' => $connectionTest,
                    'timestamp' => date('c')
                ]);
                
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode([
                    'success' => false,
                    'status' => 'unhealthy',
                    'error' => 'Database connection failed'
                ]);
            }
            break;
            
        case 'analytics':
            if ($method !== 'GET') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                break;
            }
            
            $auth = authenticate($db, $authManager);
            if (!$auth) break;
            
            $timeframe = $_GET['timeframe'] ?? '7d'; // 7d, 30d, 90d
            $userId = $_GET['user_id'] ?? null;
            
            // Build time condition
            switch ($timeframe) {
                case '24h':
                    $timeCondition = "created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)";
                    break;
                case '7d':
                    $timeCondition = "created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                    break;
                case '30d':
                    $timeCondition = "created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                    break;
                case '90d':
                    $timeCondition = "created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)";
                    break;
                default:
                    $timeCondition = "created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            }
            
            // Cross-platform activity analytics
            $activitySql = "SELECT platform, event_type, COUNT(*) as count,
                                  DATE(created_at) as date
                           FROM cross_platform_analytics 
                           WHERE {$timeCondition}";
            
            if ($userId) {
                $activitySql .= " AND user_id = " . intval($userId);
            }
            
            $activitySql .= " GROUP BY platform, event_type, DATE(created_at)
                             ORDER BY date DESC";
            
            $stmt = $db->prepare($activitySql);
            $stmt->execute();
            $activity = $stmt->fetchAll();
            
            // Sync statistics
            $syncStats = $integration->getSyncStats();
            
            // API usage statistics
            $apiSql = "SELECT DATE(created_at) as date, COUNT(*) as requests,
                             COUNT(DISTINCT user_id) as unique_users
                      FROM api_usage 
                      WHERE {$timeCondition}
                      GROUP BY DATE(created_at)
                      ORDER BY date DESC";
            
            $stmt = $db->prepare($apiSql);
            $stmt->execute();
            $apiUsage = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'timeframe' => $timeframe,
                'analytics' => [
                    'cross_platform_activity' => $activity,
                    'sync_stats' => $syncStats,
                    'api_usage' => $apiUsage
                ]
            ]);
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Endpoint not found']);
            break;
    }
    
} catch (Exception $e) {
    error_log("Sync API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Internal server error']);
}
?>