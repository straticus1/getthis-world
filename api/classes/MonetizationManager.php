<?php
/**
 * Monetization Manager
 * Author: Ryan Coleman <coleman.ryan@gmail.com>
 * 
 * Handles subscriptions, payments, commissions, and premium features
 * Integrates with Stripe for payment processing
 */

require_once 'vendor/autoload.php';

class MonetizationManager {
    private $db;
    private $stripeSecretKey;
    private $defaultCommissionRate = 5.00;
    
    // Subscription tiers and pricing
    private $subscriptionTiers = [
        'free' => [
            'price' => 0,
            'ideas_per_month' => 10,
            'collaboration_requests' => 5,
            'api_requests_per_hour' => 100,
            'featured_ideas' => 0,
            'analytics' => 'basic',
            'support' => 'community'
        ],
        'premium' => [
            'price' => 9.99,
            'ideas_per_month' => 100,
            'collaboration_requests' => 50,
            'api_requests_per_hour' => 1000,
            'featured_ideas' => 2,
            'analytics' => 'advanced',
            'support' => 'priority'
        ],
        'enterprise' => [
            'price' => 199.99,
            'ideas_per_month' => -1, // unlimited
            'collaboration_requests' => -1, // unlimited
            'api_requests_per_hour' => 10000,
            'featured_ideas' => 10,
            'analytics' => 'full',
            'support' => 'dedicated',
            'api_access' => true,
            'white_label' => true
        ]
    ];
    
    public function __construct($database, $stripeSecretKey = null) {
        $this->db = $database;
        $this->stripeSecretKey = $stripeSecretKey ?: STRIPE_SECRET_KEY;
        
        // Initialize Stripe
        if ($this->stripeSecretKey) {
            \Stripe\Stripe::setApiKey($this->stripeSecretKey);
        }
        
        // Load commission rate from settings
        $this->loadCommissionRate();
    }
    
    /**
     * Create subscription for user
     */
    public function createSubscription($userId, $tier, $paymentMethodId = null) {
        try {
            if (!isset($this->subscriptionTiers[$tier])) {
                return ['success' => false, 'error' => 'Invalid subscription tier'];
            }
            
            $tierInfo = $this->subscriptionTiers[$tier];
            
            // Free tier doesn't require payment
            if ($tier === 'free') {
                return $this->activateSubscription($userId, $tier, null);
            }
            
            // Get or create Stripe customer
            $stripeCustomer = $this->getOrCreateStripeCustomer($userId);
            if (!$stripeCustomer) {
                return ['success' => false, 'error' => 'Failed to create customer'];
            }
            
            // Create Stripe subscription
            $subscription = \Stripe\Subscription::create([
                'customer' => $stripeCustomer->id,
                'items' => [[
                    'price_data' => [
                        'currency' => 'usd',
                        'product_data' => [
                            'name' => "GetThis.World {$tier} Subscription"
                        ],
                        'unit_amount' => $tierInfo['price'] * 100, // Stripe uses cents
                        'recurring' => ['interval' => 'month']
                    ]
                ]],
                'default_payment_method' => $paymentMethodId,
                'metadata' => [
                    'user_id' => $userId,
                    'tier' => $tier,
                    'platform' => 'getthis.world'
                ]
            ]);
            
            // Save subscription to database
            $result = $this->saveSubscription($userId, $tier, $subscription, $tierInfo['price']);
            
            if ($result['success']) {
                // Update user subscription tier
                $this->updateUserSubscriptionTier($userId, $tier);
                
                // Log the transaction
                $this->logPaymentTransaction($userId, 'subscription', $tierInfo['price'], 
                    $subscription->id, 'completed', "Subscription to {$tier} tier");
                
                return [
                    'success' => true,
                    'subscription_id' => $subscription->id,
                    'tier' => $tier,
                    'price' => $tierInfo['price']
                ];
            }
            
            return $result;
            
        } catch (\Stripe\Exception\CardException $e) {
            return ['success' => false, 'error' => 'Payment failed: ' . $e->getMessage()];
        } catch (Exception $e) {
            error_log("Subscription creation failed: " . $e->getMessage());
            return ['success' => false, 'error' => 'Subscription creation failed'];
        }
    }
    
    /**
     * Cancel subscription
     */
    public function cancelSubscription($userId, $immediate = false) {
        try {
            // Get current subscription
            $sql = "SELECT * FROM user_subscriptions 
                   WHERE user_id = ? AND status = 'active' 
                   ORDER BY created_at DESC LIMIT 1";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId]);
            $subscription = $stmt->fetch();
            
            if (!$subscription) {
                return ['success' => false, 'error' => 'No active subscription found'];
            }
            
            // Cancel Stripe subscription
            if ($subscription['stripe_subscription_id']) {
                $stripeSubscription = \Stripe\Subscription::retrieve($subscription['stripe_subscription_id']);
                
                if ($immediate) {
                    $stripeSubscription->cancel();
                } else {
                    $stripeSubscription->cancel_at_period_end = true;
                    $stripeSubscription->save();
                }
            }
            
            // Update database
            $canceledAt = $immediate ? 'NOW()' : $subscription['expires_at'];
            $sql = "UPDATE user_subscriptions 
                   SET status = 'canceled', canceled_at = {$canceledAt} 
                   WHERE id = ?";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$subscription['id']]);
            
            // If immediate cancellation, downgrade to free
            if ($immediate) {
                $this->updateUserSubscriptionTier($userId, 'free');
            }
            
            return [
                'success' => true,
                'message' => $immediate ? 
                    'Subscription canceled immediately' : 
                    'Subscription will cancel at period end'
            ];
            
        } catch (Exception $e) {
            error_log("Subscription cancellation failed: " . $e->getMessage());
            return ['success' => false, 'error' => 'Cancellation failed'];
        }
    }
    
    /**
     * Feature an idea (paid promotion)
     */
    public function featureIdea($userId, $ideaId, $durationDays = 30, $paymentMethodId = null) {
        try {
            // Get feature pricing from settings
            $price = $this->getFeaturingPrice($durationDays);
            
            // Verify user can feature this idea
            if (!$this->canUserFeatureIdea($userId, $ideaId)) {
                return ['success' => false, 'error' => 'Not authorized to feature this idea'];
            }
            
            // Check if idea is already featured
            if ($this->isIdeaFeatured($ideaId)) {
                return ['success' => false, 'error' => 'Idea is already featured'];
            }
            
            // Create Stripe payment intent
            $paymentIntent = \Stripe\PaymentIntent::create([
                'amount' => $price * 100, // Stripe uses cents
                'currency' => 'usd',
                'payment_method' => $paymentMethodId,
                'confirmation_method' => 'manual',
                'confirm' => true,
                'metadata' => [
                    'user_id' => $userId,
                    'idea_id' => $ideaId,
                    'duration_days' => $durationDays,
                    'type' => 'feature_idea'
                ]
            ]);
            
            if ($paymentIntent->status === 'succeeded') {
                // Create featured idea record
                $featureId = $this->createFeatureRecord($userId, $ideaId, $price, $durationDays);
                
                // Update business idea
                $this->updateIdeaFeaturedStatus($ideaId, true, $userId, $price);
                
                // Log transaction
                $this->logPaymentTransaction($userId, 'feature', $price, 
                    $paymentIntent->id, 'completed', "Featured idea #{$ideaId} for {$durationDays} days");
                
                return [
                    'success' => true,
                    'feature_id' => $featureId,
                    'payment_intent_id' => $paymentIntent->id,
                    'expires_at' => date('Y-m-d H:i:s', strtotime("+{$durationDays} days"))
                ];
            }
            
            return ['success' => false, 'error' => 'Payment failed'];
            
        } catch (Exception $e) {
            error_log("Feature idea failed: " . $e->getMessage());
            return ['success' => false, 'error' => 'Failed to feature idea'];
        }
    }
    
    /**
     * Process collaboration commission
     */
    public function processCollaborationCommission($collaborationRequestId, $partnershipValue = null) {
        try {
            // Get collaboration details
            $sql = "SELECT cr.*, bi.id as idea_id, bi.collaboration_fee_percentage,
                           u1.id as requester_id, u2.id as recipient_id
                   FROM collaboration_requests cr
                   JOIN business_ideas bi ON cr.business_idea_id = bi.id
                   JOIN users u1 ON cr.requester_id = u1.id
                   LEFT JOIN users u2 ON cr.recipient_id = u2.id
                   WHERE cr.id = ? AND cr.status = 'accepted'";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$collaborationRequestId]);
            $collaboration = $stmt->fetch();
            
            if (!$collaboration) {
                return ['success' => false, 'error' => 'Collaboration not found or not accepted'];
            }
            
            // Calculate commission
            $commissionRate = $collaboration['commission_percentage'] ?? 
                            $collaboration['collaboration_fee_percentage'] ?? 
                            $this->defaultCommissionRate;
            
            $commissionDue = 0;
            if ($partnershipValue && $partnershipValue > 0) {
                $commissionDue = ($partnershipValue * $commissionRate) / 100;
            }
            
            // Create commission record
            $sql = "INSERT INTO collaboration_commissions (
                collaboration_request_id, business_idea_id, idea_creator_id,
                platform_fee, fee_percentage, partnership_value, commission_due,
                payment_due_date, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 DAY), NOW())";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $collaborationRequestId,
                $collaboration['idea_id'],
                $collaboration['recipient_id'] ?? null,
                $commissionDue,
                $commissionRate,
                $partnershipValue,
                $commissionDue
            ]);
            
            $commissionId = $this->db->lastInsertId();
            
            // Send notification to parties
            $this->sendCommissionNotification($collaboration, $commissionDue, $commissionRate);
            
            return [
                'success' => true,
                'commission_id' => $commissionId,
                'commission_due' => $commissionDue,
                'commission_rate' => $commissionRate
            ];
            
        } catch (Exception $e) {
            error_log("Commission processing failed: " . $e->getMessage());
            return ['success' => false, 'error' => 'Commission processing failed'];
        }
    }
    
    /**
     * Check user subscription limits
     */
    public function checkUserLimits($userId, $action) {
        try {
            // Get user subscription tier
            $userTier = $this->getUserSubscriptionTier($userId);
            $limits = $this->subscriptionTiers[$userTier];
            
            switch ($action) {
                case 'collaboration_request':
                    if ($limits['collaboration_requests'] == -1) return true;
                    
                    $sql = "SELECT COUNT(*) as count FROM collaboration_requests 
                           WHERE requester_id = ? 
                           AND created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
                    break;
                    
                case 'api_request':
                    if ($limits['api_requests_per_hour'] == -1) return true;
                    
                    $sql = "SELECT COUNT(*) as count FROM api_usage 
                           WHERE user_id = ? 
                           AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)";
                    break;
                    
                case 'feature_idea':
                    if ($limits['featured_ideas'] == -1) return true;
                    
                    $sql = "SELECT COUNT(*) as count FROM featured_ideas 
                           WHERE user_id = ? AND status = 'active'";
                    break;
                    
                default:
                    return true;
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            
            $currentUsage = $result['count'];
            $limit = $limits[str_replace('_request', '_requests', $action)] ?? 
                    $limits[$action] ?? 
                    $limits['featured_ideas'];
            
            return $currentUsage < $limit;
            
        } catch (Exception $e) {
            error_log("Failed to check user limits: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get user subscription info
     */
    public function getUserSubscriptionInfo($userId) {
        try {
            $sql = "SELECT u.subscription_tier, us.*, pt.amount as last_payment
                   FROM users u
                   LEFT JOIN user_subscriptions us ON u.id = us.user_id AND us.status = 'active'
                   LEFT JOIN payment_transactions pt ON u.id = pt.user_id 
                       AND pt.transaction_type = 'subscription' 
                       AND pt.status = 'completed'
                   WHERE u.id = ?
                   ORDER BY us.created_at DESC, pt.created_at DESC
                   LIMIT 1";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId]);
            $subscription = $stmt->fetch();
            
            if (!$subscription) {
                return ['success' => false, 'error' => 'User not found'];
            }
            
            $tier = $subscription['subscription_tier'];
            $tierInfo = $this->subscriptionTiers[$tier];
            
            // Get usage statistics
            $usage = $this->getUserUsageStats($userId);
            
            return [
                'success' => true,
                'subscription' => [
                    'tier' => $tier,
                    'price' => $tierInfo['price'],
                    'status' => $subscription['status'] ?? 'free',
                    'expires_at' => $subscription['expires_at'],
                    'stripe_subscription_id' => $subscription['stripe_subscription_id']
                ],
                'limits' => $tierInfo,
                'usage' => $usage
            ];
            
        } catch (Exception $e) {
            error_log("Failed to get subscription info: " . $e->getMessage());
            return ['success' => false, 'error' => 'Failed to get subscription info'];
        }
    }
    
    /**
     * Generate API key for user
     */
    public function generateAPIKey($userId) {
        try {
            // Check if user has API access
            $userTier = $this->getUserSubscriptionTier($userId);
            if ($userTier !== 'enterprise' && $userTier !== 'premium') {
                return ['success' => false, 'error' => 'API access requires premium or enterprise subscription'];
            }
            
            // Generate API key
            $apiKey = 'gtw_' . bin2hex(random_bytes(32));
            
            // Update user record
            $sql = "UPDATE users SET 
                   api_key = ?, 
                   api_requests_reset = CURDATE(),
                   api_requests_count = 0
                   WHERE id = ?";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$apiKey, $userId]);
            
            return [
                'success' => true,
                'api_key' => $apiKey,
                'rate_limit' => $this->subscriptionTiers[$userTier]['api_requests_per_hour']
            ];
            
        } catch (Exception $e) {
            error_log("API key generation failed: " . $e->getMessage());
            return ['success' => false, 'error' => 'API key generation failed'];
        }
    }
    
    /**
     * Helper methods
     */
    
    private function loadCommissionRate() {
        try {
            $sql = "SELECT setting_value FROM system_settings WHERE setting_key = 'platform_commission_rate'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $result = $stmt->fetch();
            
            if ($result) {
                $this->defaultCommissionRate = (float)$result['setting_value'];
            }
        } catch (Exception $e) {
            error_log("Failed to load commission rate: " . $e->getMessage());
        }
    }
    
    private function getOrCreateStripeCustomer($userId) {
        try {
            // Get user data
            $sql = "SELECT * FROM users WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            if (!$user) return null;
            
            // Check if user already has Stripe customer ID
            $sql = "SELECT stripe_customer_id FROM user_subscriptions WHERE user_id = ? LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            
            if ($result && $result['stripe_customer_id']) {
                return \Stripe\Customer::retrieve($result['stripe_customer_id']);
            }
            
            // Create new Stripe customer
            $customer = \Stripe\Customer::create([
                'email' => $user['email'],
                'name' => $user['name'],
                'metadata' => [
                    'user_id' => $userId,
                    'platform' => 'getthis.world'
                ]
            ]);
            
            return $customer;
            
        } catch (Exception $e) {
            error_log("Failed to create Stripe customer: " . $e->getMessage());
            return null;
        }
    }
    
    private function saveSubscription($userId, $tier, $stripeSubscription, $price) {
        try {
            $sql = "INSERT INTO user_subscriptions (
                user_id, subscription_tier, price_paid, stripe_subscription_id,
                stripe_customer_id, status, expires_at, created_at
            ) VALUES (?, ?, ?, ?, ?, 'active', ?, NOW())";
            
            $expiresAt = date('Y-m-d H:i:s', $stripeSubscription->current_period_end);
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $userId,
                $tier,
                $price,
                $stripeSubscription->id,
                $stripeSubscription->customer,
                $expiresAt
            ]);
            
            return ['success' => true, 'subscription_id' => $this->db->lastInsertId()];
            
        } catch (Exception $e) {
            error_log("Failed to save subscription: " . $e->getMessage());
            return ['success' => false, 'error' => 'Failed to save subscription'];
        }
    }
    
    private function updateUserSubscriptionTier($userId, $tier) {
        $sql = "UPDATE users SET subscription_tier = ? WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$tier, $userId]);
    }
    
    private function getUserSubscriptionTier($userId) {
        $sql = "SELECT subscription_tier FROM users WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);
        $result = $stmt->fetch();
        return $result ? $result['subscription_tier'] : 'free';
    }
    
    private function logPaymentTransaction($userId, $type, $amount, $stripeId, $status, $description) {
        try {
            $sql = "INSERT INTO payment_transactions (
                user_id, transaction_type, amount, stripe_transaction_id,
                status, description, processed_at, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId, $type, $amount, $stripeId, $status, $description]);
        } catch (Exception $e) {
            error_log("Failed to log payment transaction: " . $e->getMessage());
        }
    }
    
    private function getFeaturingPrice($durationDays) {
        // Base price is for 30 days, scale accordingly
        $basePrice = 49.99;
        return ($basePrice / 30) * $durationDays;
    }
    
    private function canUserFeatureIdea($userId, $ideaId) {
        // User can feature their own ideas or if they have permission
        $sql = "SELECT 1 FROM business_ideas 
               WHERE id = ? AND (featured_by_user_id = ? OR featured_by_user_id IS NULL)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$ideaId, $userId]);
        return $stmt->fetch() !== false;
    }
    
    private function isIdeaFeatured($ideaId) {
        $sql = "SELECT 1 FROM featured_ideas 
               WHERE business_idea_id = ? AND status = 'active' AND expires_at > NOW()";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$ideaId]);
        return $stmt->fetch() !== false;
    }
    
    private function createFeatureRecord($userId, $ideaId, $price, $durationDays) {
        $sql = "INSERT INTO featured_ideas (
            business_idea_id, user_id, price_paid, duration_days,
            expires_at, created_at
        ) VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? DAY), NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$ideaId, $userId, $price, $durationDays, $durationDays]);
        return $this->db->lastInsertId();
    }
    
    private function updateIdeaFeaturedStatus($ideaId, $featured, $userId, $price) {
        $sql = "UPDATE business_ideas SET 
               is_featured = ?, 
               featured_by_user_id = ?, 
               featured_price = ?,
               featured_until = DATE_ADD(NOW(), INTERVAL 30 DAY)
               WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$featured ? 1 : 0, $userId, $price, $ideaId]);
    }
    
    private function getUserUsageStats($userId) {
        // Get current month usage statistics
        $stats = [
            'collaboration_requests' => 0,
            'api_requests_today' => 0,
            'featured_ideas_active' => 0
        ];
        
        try {
            // Collaboration requests this month
            $sql = "SELECT COUNT(*) as count FROM collaboration_requests 
                   WHERE requester_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            $stats['collaboration_requests'] = $result['count'];
            
            // API requests today
            $sql = "SELECT COUNT(*) as count FROM api_usage 
                   WHERE user_id = ? AND DATE(created_at) = CURDATE()";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            $stats['api_requests_today'] = $result['count'];
            
            // Active featured ideas
            $sql = "SELECT COUNT(*) as count FROM featured_ideas 
                   WHERE user_id = ? AND status = 'active' AND expires_at > NOW()";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            $stats['featured_ideas_active'] = $result['count'];
            
        } catch (Exception $e) {
            error_log("Failed to get usage stats: " . $e->getMessage());
        }
        
        return $stats;
    }
    
    private function sendCommissionNotification($collaboration, $commissionDue, $commissionRate) {
        // Implementation would send notifications to all parties about commission
        // This could integrate with email service or in-app notifications
        return true;
    }
    
    private function activateSubscription($userId, $tier, $stripeSubscription) {
        try {
            $this->updateUserSubscriptionTier($userId, $tier);
            
            if ($tier === 'free') {
                return [
                    'success' => true,
                    'tier' => $tier,
                    'price' => 0,
                    'message' => 'Free tier activated'
                ];
            }
            
            return ['success' => true, 'tier' => $tier];
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => 'Failed to activate subscription'];
        }
    }
}
?>