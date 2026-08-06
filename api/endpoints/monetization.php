<?php
/**
 * Monetization API Endpoints
 * Author: Ryan Coleman <coleman.ryan@gmail.com>
 * 
 * Handles subscriptions, payments, featuring, and commission tracking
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
require_once '../classes/MonetizationManager.php';

// Helper function to authenticate user
function authenticateUser($authManager) {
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
        return null;
    }
    
    $validation = $authManager->validateToken($token);
    if (!$validation['success']) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Invalid token']);
        return null;
    }
    
    return $validation['user'];
}

try {
    $database = new Database();
    $db = $database->getConnection();
    $authManager = new AuthManager($db);
    $monetizationManager = new MonetizationManager($db);
    
    $method = $_SERVER['REQUEST_METHOD'];
    $endpoint = $_GET['endpoint'] ?? '';
    
    switch ($endpoint) {
        case 'subscription':
            $user = authenticateUser($authManager);
            if (!$user) break;
            
            if ($method === 'GET') {
                // Get current subscription info
                $result = $monetizationManager->getUserSubscriptionInfo($user['id']);
                
                if (!$result['success']) {
                    http_response_code(404);
                }
                
                echo json_encode($result);
                
            } elseif ($method === 'POST') {
                // Create new subscription
                $input = json_decode(file_get_contents('php://input'), true);
                
                if (!isset($input['tier'])) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Subscription tier required']);
                    break;
                }
                
                $tier = $input['tier'];
                $paymentMethodId = $input['payment_method_id'] ?? null;
                
                $result = $monetizationManager->createSubscription($user['id'], $tier, $paymentMethodId);
                
                if ($result['success']) {
                    http_response_code(201);
                } else {
                    http_response_code(400);
                }
                
                echo json_encode($result);
                
            } elseif ($method === 'DELETE') {
                // Cancel subscription
                $input = json_decode(file_get_contents('php://input'), true);
                $immediate = $input['immediate'] ?? false;
                
                $result = $monetizationManager->cancelSubscription($user['id'], $immediate);
                echo json_encode($result);
                
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
            }
            break;
            
        case 'feature':
            $user = authenticateUser($authManager);
            if (!$user) break;
            
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                break;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['idea_id'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Idea ID required']);
                break;
            }
            
            $ideaId = $input['idea_id'];
            $durationDays = $input['duration_days'] ?? 30;
            $paymentMethodId = $input['payment_method_id'] ?? null;
            
            // Check if user can feature more ideas
            if (!$monetizationManager->checkUserLimits($user['id'], 'feature_idea')) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Feature limit reached for your subscription tier']);
                break;
            }
            
            $result = $monetizationManager->featureIdea($user['id'], $ideaId, $durationDays, $paymentMethodId);
            
            if ($result['success']) {
                http_response_code(201);
            } else {
                http_response_code(400);
            }
            
            echo json_encode($result);
            break;
            
        case 'commission':
            $user = authenticateUser($authManager);
            if (!$user) break;
            
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                break;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['collaboration_request_id'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Collaboration request ID required']);
                break;
            }
            
            $collaborationId = $input['collaboration_request_id'];
            $partnershipValue = $input['partnership_value'] ?? null;
            
            $result = $monetizationManager->processCollaborationCommission($collaborationId, $partnershipValue);
            
            if ($result['success']) {
                http_response_code(201);
            } else {
                http_response_code(400);
            }
            
            echo json_encode($result);
            break;
            
        case 'api-key':
            $user = authenticateUser($authManager);
            if (!$user) break;
            
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                break;
            }
            
            $result = $monetizationManager->generateAPIKey($user['id']);
            
            if ($result['success']) {
                http_response_code(201);
            } else {
                http_response_code(400);
            }
            
            echo json_encode($result);
            break;
            
        case 'limits':
            $user = authenticateUser($authManager);
            if (!$user) break;
            
            if ($method !== 'GET') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                break;
            }
            
            $action = $_GET['action'] ?? null;
            
            if ($action) {
                $canPerform = $monetizationManager->checkUserLimits($user['id'], $action);
                echo json_encode([
                    'success' => true,
                    'can_perform' => $canPerform,
                    'action' => $action
                ]);
            } else {
                // Get all limits
                $subscriptionInfo = $monetizationManager->getUserSubscriptionInfo($user['id']);
                
                if ($subscriptionInfo['success']) {
                    echo json_encode([
                        'success' => true,
                        'limits' => $subscriptionInfo['limits'],
                        'usage' => $subscriptionInfo['usage']
                    ]);
                } else {
                    http_response_code(404);
                    echo json_encode($subscriptionInfo);
                }
            }
            break;
            
        case 'pricing':
            // Public endpoint - no authentication required
            if ($method !== 'GET') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                break;
            }
            
            // Get pricing information from system settings
            $pricingSql = "SELECT setting_key, setting_value 
                          FROM system_settings 
                          WHERE setting_key IN (
                              'premium_subscription_price',
                              'enterprise_subscription_price',
                              'featured_idea_price'
                          ) AND is_public = TRUE";
            
            $stmt = $db->prepare($pricingSql);
            $stmt->execute();
            $settings = $stmt->fetchAll();
            
            $pricing = [
                'success' => true,
                'tiers' => [
                    'free' => [
                        'name' => 'Free',
                        'price' => 0,
                        'features' => [
                            '10 ideas per month',
                            '5 collaboration requests',
                            'Basic analytics',
                            'Community support'
                        ]
                    ],
                    'premium' => [
                        'name' => 'Premium',
                        'price' => 9.99,
                        'features' => [
                            '100 ideas per month',
                            '50 collaboration requests',
                            '2 featured ideas',
                            'Advanced analytics',
                            'Priority support'
                        ]
                    ],
                    'enterprise' => [
                        'name' => 'Enterprise',
                        'price' => 199.99,
                        'features' => [
                            'Unlimited ideas',
                            'Unlimited collaboration requests',
                            '10 featured ideas',
                            'Full analytics suite',
                            'API access',
                            'White-label options',
                            'Dedicated support'
                        ]
                    ]
                ],
                'extras' => [
                    'featured_idea' => [
                        'name' => 'Feature Idea (30 days)',
                        'price' => 49.99
                    ]
                ]
            ];
            
            // Override with database values if available
            foreach ($settings as $setting) {
                switch ($setting['setting_key']) {
                    case 'premium_subscription_price':
                        $pricing['tiers']['premium']['price'] = floatval($setting['setting_value']);
                        break;
                    case 'enterprise_subscription_price':
                        $pricing['tiers']['enterprise']['price'] = floatval($setting['setting_value']);
                        break;
                    case 'featured_idea_price':
                        $pricing['extras']['featured_idea']['price'] = floatval($setting['setting_value']);
                        break;
                }
            }
            
            echo json_encode($pricing);
            break;
            
        case 'transactions':
            $user = authenticateUser($authManager);
            if (!$user) break;
            
            if ($method !== 'GET') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                break;
            }
            
            $limit = min(intval($_GET['limit'] ?? 20), 100);
            $offset = max(intval($_GET['offset'] ?? 0), 0);
            
            // Get user's payment transactions
            $sql = "SELECT transaction_type, amount, currency, status, 
                           description, processed_at, created_at
                   FROM payment_transactions
                   WHERE user_id = ?
                   ORDER BY created_at DESC
                   LIMIT ? OFFSET ?";
            
            $stmt = $db->prepare($sql);
            $stmt->execute([$user['id'], $limit, $offset]);
            $transactions = $stmt->fetchAll();
            
            // Get total count
            $countSql = "SELECT COUNT(*) as total FROM payment_transactions WHERE user_id = ?";
            $countStmt = $db->prepare($countSql);
            $countStmt->execute([$user['id']]);
            $totalCount = $countStmt->fetch()['total'];
            
            echo json_encode([
                'success' => true,
                'transactions' => $transactions,
                'pagination' => [
                    'total' => $totalCount,
                    'limit' => $limit,
                    'offset' => $offset,
                    'has_more' => ($offset + $limit) < $totalCount
                ]
            ]);
            break;
            
        case 'analytics':
            $user = authenticateUser($authManager);
            if (!$user) break;
            
            if ($method !== 'GET') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                break;
            }
            
            // Get user's monetization analytics
            $analytics = [];
            
            // Total revenue generated
            $revenueSql = "SELECT 
                          SUM(CASE WHEN transaction_type = 'subscription' THEN amount ELSE 0 END) as subscription_revenue,
                          SUM(CASE WHEN transaction_type = 'feature' THEN amount ELSE 0 END) as feature_revenue,
                          SUM(CASE WHEN transaction_type = 'collaboration' THEN amount ELSE 0 END) as collaboration_revenue,
                          COUNT(*) as total_transactions
                          FROM payment_transactions 
                          WHERE user_id = ? AND status = 'completed'";
            
            $stmt = $db->prepare($revenueSql);
            $stmt->execute([$user['id']]);
            $revenueData = $stmt->fetch();
            
            // Commission stats
            $commissionSql = "SELECT 
                             SUM(commission_due) as total_commission_due,
                             SUM(commission_paid) as total_commission_paid,
                             COUNT(*) as total_collaborations
                             FROM collaboration_commissions 
                             WHERE idea_creator_id = ?";
            
            $stmt = $db->prepare($commissionSql);
            $stmt->execute([$user['id']]);
            $commissionData = $stmt->fetch();
            
            // Active features
            $featuresSql = "SELECT COUNT(*) as active_features 
                           FROM featured_ideas 
                           WHERE user_id = ? AND status = 'active' AND expires_at > NOW()";
            
            $stmt = $db->prepare($featuresSql);
            $stmt->execute([$user['id']]);
            $featuresData = $stmt->fetch();
            
            $analytics = [
                'success' => true,
                'revenue' => [
                    'subscription' => floatval($revenueData['subscription_revenue'] ?? 0),
                    'features' => floatval($revenueData['feature_revenue'] ?? 0),
                    'collaborations' => floatval($revenueData['collaboration_revenue'] ?? 0),
                    'total' => floatval(
                        ($revenueData['subscription_revenue'] ?? 0) +
                        ($revenueData['feature_revenue'] ?? 0) +
                        ($revenueData['collaboration_revenue'] ?? 0)
                    )
                ],
                'commissions' => [
                    'due' => floatval($commissionData['total_commission_due'] ?? 0),
                    'paid' => floatval($commissionData['total_commission_paid'] ?? 0),
                    'collaborations' => intval($commissionData['total_collaborations'] ?? 0)
                ],
                'features' => [
                    'active' => intval($featuresData['active_features'] ?? 0)
                ],
                'transactions' => [
                    'total' => intval($revenueData['total_transactions'] ?? 0)
                ]
            ];
            
            echo json_encode($analytics);
            break;
            
        case 'webhook':
            // Stripe webhook endpoint
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                break;
            }
            
            // Verify Stripe signature
            $payload = @file_get_contents('php://input');
            $sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
            $endpoint_secret = STRIPE_WEBHOOK_SECRET ?? '';
            
            try {
                $event = \Stripe\Webhook::constructEvent($payload, $sig_header, $endpoint_secret);
                
                // Handle webhook events
                switch ($event['type']) {
                    case 'invoice.payment_succeeded':
                        // Handle successful subscription payment
                        $invoice = $event['data']['object'];
                        $customerId = $invoice['customer'];
                        
                        // Update subscription status
                        $sql = "UPDATE user_subscriptions SET status = 'active' 
                               WHERE stripe_customer_id = ?";
                        $stmt = $db->prepare($sql);
                        $stmt->execute([$customerId]);
                        break;
                        
                    case 'invoice.payment_failed':
                        // Handle failed payment
                        $invoice = $event['data']['object'];
                        $customerId = $invoice['customer'];
                        
                        // Update subscription status
                        $sql = "UPDATE user_subscriptions SET status = 'past_due' 
                               WHERE stripe_customer_id = ?";
                        $stmt = $db->prepare($sql);
                        $stmt->execute([$customerId]);
                        break;
                        
                    case 'customer.subscription.deleted':
                        // Handle subscription cancellation
                        $subscription = $event['data']['object'];
                        $subscriptionId = $subscription['id'];
                        
                        // Update subscription status
                        $sql = "UPDATE user_subscriptions SET status = 'canceled' 
                               WHERE stripe_subscription_id = ?";
                        $stmt = $db->prepare($sql);
                        $stmt->execute([$subscriptionId]);
                        break;
                }
                
                echo json_encode(['success' => true]);
                
            } catch (\Stripe\Exception\SignatureVerificationException $e) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid signature']);
            }
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Endpoint not found']);
            break;
    }
    
} catch (Exception $e) {
    error_log("Monetization API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Internal server error']);
}
?>