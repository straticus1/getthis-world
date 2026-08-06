-- Phase 1 Database Enhancements
-- Enhanced authentication, cross-platform integration, and monetization support
-- Author: Ryan Coleman <coleman.ryan@gmail.com>

USE getthis_world;

-- Enhanced users table for cross-platform integration
ALTER TABLE users ADD COLUMN IF NOT EXISTS (
    getthis_money_id VARCHAR(100) DEFAULT NULL COMMENT 'ID from getthis.money platform',
    global_reputation_score INT DEFAULT 0 COMMENT 'Cross-platform reputation',
    subscription_tier ENUM('free', 'premium', 'enterprise') DEFAULT 'free',
    subscription_expires TIMESTAMP NULL DEFAULT NULL,
    platform_preferences JSON DEFAULT NULL COMMENT 'User preferences across platforms',
    cross_platform_activity JSON DEFAULT NULL COMMENT 'Activity tracking',
    cross_platform_synced BOOLEAN DEFAULT FALSE,
    oauth_providers JSON DEFAULT NULL COMMENT 'Connected OAuth providers',
    api_key VARCHAR(100) DEFAULT NULL COMMENT 'API access key',
    api_requests_count INT DEFAULT 0 COMMENT 'Monthly API request count',
    api_requests_reset DATE DEFAULT NULL COMMENT 'API requests reset date'
);

-- Add indexes for new user fields
CREATE INDEX IF NOT EXISTS idx_getthis_money_id ON users(getthis_money_id);
CREATE INDEX IF NOT EXISTS idx_subscription_tier ON users(subscription_tier);
CREATE INDEX IF NOT EXISTS idx_global_reputation ON users(global_reputation_score DESC);
CREATE INDEX IF NOT EXISTS idx_api_key ON users(api_key);

-- User sessions table for JWT and session management
CREATE TABLE IF NOT EXISTS user_sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    session_id VARCHAR(100) NOT NULL UNIQUE,
    token_hash VARCHAR(64) NOT NULL COMMENT 'SHA256 hash of JWT token',
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent VARCHAR(500) DEFAULT NULL,
    platform VARCHAR(50) DEFAULT 'getthis.world' COMMENT 'Platform used for login',
    is_active BOOLEAN DEFAULT TRUE,
    expires_at TIMESTAMP NOT NULL,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_session_id (session_id),
    INDEX idx_expires_at (expires_at),
    INDEX idx_active (is_active),
    INDEX idx_platform (platform)
) ENGINE=InnoDB;

-- Login attempts tracking
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) NOT NULL,
    success BOOLEAN DEFAULT FALSE,
    method VARCHAR(50) DEFAULT 'password' COMMENT 'password, oauth, etc.',
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent VARCHAR(500) DEFAULT NULL,
    failure_reason VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_email (email),
    INDEX idx_ip (ip_address),
    INDEX idx_created_at (created_at),
    INDEX idx_success (success)
) ENGINE=InnoDB;

-- User sync log for cross-platform tracking
CREATE TABLE IF NOT EXISTS user_sync_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    getthis_money_id VARCHAR(100) DEFAULT NULL,
    sync_type ENUM('link', 'unlink', 'update', 'activity') NOT NULL,
    sync_data JSON DEFAULT NULL COMMENT 'Additional sync information',
    success BOOLEAN DEFAULT TRUE,
    error_message TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_getthis_money_id (getthis_money_id),
    INDEX idx_sync_type (sync_type),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

-- Subscription management
CREATE TABLE IF NOT EXISTS user_subscriptions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    subscription_tier ENUM('free', 'premium', 'enterprise') NOT NULL,
    price_paid DECIMAL(10,2) DEFAULT NULL,
    currency VARCHAR(3) DEFAULT 'USD',
    payment_method VARCHAR(50) DEFAULT NULL,
    stripe_subscription_id VARCHAR(100) DEFAULT NULL,
    stripe_customer_id VARCHAR(100) DEFAULT NULL,
    status ENUM('active', 'canceled', 'past_due', 'unpaid') DEFAULT 'active',
    starts_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP DEFAULT NULL,
    canceled_at TIMESTAMP DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_stripe_subscription_id (stripe_subscription_id),
    INDEX idx_status (status),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB;

-- Payment transactions log
CREATE TABLE IF NOT EXISTS payment_transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    transaction_type ENUM('subscription', 'feature', 'collaboration', 'refund') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'USD',
    stripe_transaction_id VARCHAR(100) DEFAULT NULL,
    status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    description TEXT DEFAULT NULL,
    metadata JSON DEFAULT NULL COMMENT 'Additional transaction data',
    processed_at TIMESTAMP DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_transaction_type (transaction_type),
    INDEX idx_status (status),
    INDEX idx_stripe_transaction_id (stripe_transaction_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

-- Enhanced business ideas for monetization features
ALTER TABLE business_ideas ADD COLUMN IF NOT EXISTS (
    is_premium BOOLEAN DEFAULT FALSE COMMENT 'Premium idea requiring subscription',
    featured_price DECIMAL(10,2) DEFAULT NULL COMMENT 'Price paid for featuring',
    featured_by_user_id INT DEFAULT NULL COMMENT 'User who paid for featuring',
    collaboration_fee_percentage DECIMAL(5,2) DEFAULT 5.00 COMMENT 'Commission percentage',
    monetization_enabled BOOLEAN DEFAULT TRUE COMMENT 'Can be monetized',
    premium_features JSON DEFAULT NULL COMMENT 'Premium features data'
);

-- Add indexes for monetization features
CREATE INDEX IF NOT EXISTS idx_is_premium ON business_ideas(is_premium);
CREATE INDEX IF NOT EXISTS idx_featured_by_user ON business_ideas(featured_by_user_id);

-- Featured ideas tracking
CREATE TABLE IF NOT EXISTS featured_ideas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    business_idea_id INT NOT NULL,
    user_id INT NOT NULL COMMENT 'User who paid for featuring',
    price_paid DECIMAL(10,2) NOT NULL,
    duration_days INT DEFAULT 30,
    starts_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL,
    payment_transaction_id INT DEFAULT NULL,
    status ENUM('active', 'expired', 'canceled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (business_idea_id) REFERENCES business_ideas(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (payment_transaction_id) REFERENCES payment_transactions(id) ON DELETE SET NULL,
    INDEX idx_business_idea (business_idea_id),
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB;

-- Collaboration commission tracking
CREATE TABLE IF NOT EXISTS collaboration_commissions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    collaboration_request_id INT NOT NULL,
    business_idea_id INT NOT NULL,
    idea_creator_id INT DEFAULT NULL COMMENT 'Original idea creator',
    platform_fee DECIMAL(10,2) DEFAULT 0.00,
    fee_percentage DECIMAL(5,2) DEFAULT 5.00,
    partnership_value DECIMAL(12,2) DEFAULT NULL COMMENT 'Declared partnership value',
    commission_due DECIMAL(10,2) DEFAULT 0.00,
    commission_paid DECIMAL(10,2) DEFAULT 0.00,
    payment_status ENUM('pending', 'partial', 'paid', 'waived') DEFAULT 'pending',
    payment_due_date DATE DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (collaboration_request_id) REFERENCES collaboration_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (business_idea_id) REFERENCES business_ideas(id) ON DELETE CASCADE,
    FOREIGN KEY (idea_creator_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_collaboration_request (collaboration_request_id),
    INDEX idx_business_idea (business_idea_id),
    INDEX idx_payment_status (payment_status),
    INDEX idx_payment_due_date (payment_due_date)
) ENGINE=InnoDB;

-- API usage tracking for enterprise features
CREATE TABLE IF NOT EXISTS api_usage (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT DEFAULT NULL,
    api_key VARCHAR(100) DEFAULT NULL,
    endpoint VARCHAR(100) NOT NULL,
    method VARCHAR(10) NOT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent VARCHAR(500) DEFAULT NULL,
    response_status INT DEFAULT NULL,
    response_time_ms INT DEFAULT NULL,
    request_size INT DEFAULT NULL,
    response_size INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_api_key (api_key),
    INDEX idx_endpoint (endpoint),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

-- Cross-platform analytics
CREATE TABLE IF NOT EXISTS cross_platform_analytics (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT DEFAULT NULL,
    platform VARCHAR(50) NOT NULL,
    event_type VARCHAR(100) NOT NULL,
    event_data JSON DEFAULT NULL,
    session_id VARCHAR(100) DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent VARCHAR(500) DEFAULT NULL,
    referrer VARCHAR(500) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_platform (platform),
    INDEX idx_event_type (event_type),
    INDEX idx_session_id (session_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

-- Premium features access log
CREATE TABLE IF NOT EXISTS premium_feature_access (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    feature_name VARCHAR(100) NOT NULL,
    access_granted BOOLEAN DEFAULT FALSE,
    reason VARCHAR(255) DEFAULT NULL COMMENT 'Why access was granted/denied',
    subscription_tier_required VARCHAR(50) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_feature_name (feature_name),
    INDEX idx_access_granted (access_granted),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

-- System settings for configuration
CREATE TABLE IF NOT EXISTS system_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT DEFAULT NULL,
    setting_type ENUM('string', 'integer', 'decimal', 'boolean', 'json') DEFAULT 'string',
    description TEXT DEFAULT NULL,
    is_public BOOLEAN DEFAULT FALSE COMMENT 'Can be accessed without authentication',
    updated_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_setting_key (setting_key),
    INDEX idx_is_public (is_public)
) ENGINE=InnoDB;

-- Insert default system settings
INSERT IGNORE INTO system_settings (setting_key, setting_value, setting_type, description, is_public) VALUES
('platform_commission_rate', '5.00', 'decimal', 'Default commission rate for collaborations', false),
('premium_subscription_price', '9.99', 'decimal', 'Monthly premium subscription price', true),
('enterprise_subscription_price', '199.99', 'decimal', 'Monthly enterprise subscription price', true),
('featured_idea_price', '49.99', 'decimal', 'Price to feature an idea for 30 days', true),
('api_rate_limit_free', '100', 'integer', 'API requests per hour for free users', false),
('api_rate_limit_premium', '1000', 'integer', 'API requests per hour for premium users', false),
('api_rate_limit_enterprise', '10000', 'integer', 'API requests per hour for enterprise users', false),
('max_collaboration_requests_free', '5', 'integer', 'Max collaboration requests per month for free users', false),
('max_collaboration_requests_premium', '50', 'integer', 'Max collaboration requests per month for premium users', false),
('jwt_secret', 'your-super-secret-jwt-key-change-this-in-production', 'string', 'JWT token signing secret', false),
('oauth_google_enabled', '1', 'boolean', 'Enable Google OAuth login', true),
('oauth_github_enabled', '1', 'boolean', 'Enable GitHub OAuth login', true),
('oauth_facebook_enabled', '1', 'boolean', 'Enable Facebook OAuth login', true),
('cross_platform_sync_enabled', '1', 'boolean', 'Enable cross-platform user synchronization', false),
('monetization_enabled', '1', 'boolean', 'Enable monetization features', false);

-- Update existing collaboration_requests table
ALTER TABLE collaboration_requests ADD COLUMN IF NOT EXISTS (
    commission_agreed BOOLEAN DEFAULT FALSE COMMENT 'Both parties agreed to commission',
    estimated_partnership_value DECIMAL(12,2) DEFAULT NULL COMMENT 'Estimated value of partnership',
    commission_percentage DECIMAL(5,2) DEFAULT NULL COMMENT 'Agreed commission percentage',
    success_metrics JSON DEFAULT NULL COMMENT 'Success tracking metrics',
    payment_terms TEXT DEFAULT NULL COMMENT 'Payment terms agreed upon'
);

-- Notification system for cross-platform updates
CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL COMMENT 'collaboration, payment, system, etc.',
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    data JSON DEFAULT NULL COMMENT 'Additional notification data',
    read_at TIMESTAMP NULL DEFAULT NULL,
    action_url VARCHAR(500) DEFAULT NULL COMMENT 'URL for notification action',
    platform VARCHAR(50) DEFAULT 'getthis.world' COMMENT 'Originating platform',
    priority ENUM('low', 'normal', 'high', 'urgent') DEFAULT 'normal',
    expires_at TIMESTAMP DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_type (type),
    INDEX idx_read_at (read_at),
    INDEX idx_platform (platform),
    INDEX idx_priority (priority),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

-- Create some indexes to improve performance
CREATE INDEX IF NOT EXISTS idx_business_ideas_comprehensive ON business_ideas(status, is_featured, trending_score DESC, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_users_subscription ON users(subscription_tier, status, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_collaboration_requests_comprehensive ON collaboration_requests(status, business_idea_id, created_at DESC);

-- Create a view for user dashboard data
CREATE OR REPLACE VIEW user_dashboard AS
SELECT 
    u.id,
    u.name,
    u.email,
    u.subscription_tier,
    u.global_reputation_score,
    u.created_at,
    COUNT(DISTINCT cr.id) as collaboration_requests_sent,
    COUNT(DISTINCT cr2.id) as collaboration_requests_received,
    COUNT(DISTINCT ii.id) as ideas_interested_in,
    COUNT(DISTINCT bi.id) as ideas_created,
    COALESCE(SUM(pt.amount), 0) as total_spent,
    COALESCE(SUM(cc.commission_paid), 0) as total_commissions_paid
FROM users u
LEFT JOIN collaboration_requests cr ON u.id = cr.requester_id
LEFT JOIN collaboration_requests cr2 ON u.id = cr2.recipient_id
LEFT JOIN idea_interests ii ON u.id = ii.user_id
LEFT JOIN business_ideas bi ON u.id = bi.featured_by_user_id
LEFT JOIN payment_transactions pt ON u.id = pt.user_id AND pt.status = 'completed'
LEFT JOIN collaboration_commissions cc ON u.id = cc.idea_creator_id
WHERE u.status = 'active'
GROUP BY u.id;

COMMIT;