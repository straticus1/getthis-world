-- GetThis.World Database Schema
-- Author: Ryan Coleman <coleman.ryan@gmail.com>
-- Database for global business ideas showcase and collaboration

-- Create database
CREATE DATABASE IF NOT EXISTS getthis_world CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE getthis_world;

-- Countries table
CREATE TABLE countries (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(3) NOT NULL UNIQUE COMMENT 'ISO 3166-1 alpha-3 country code',
    name VARCHAR(100) NOT NULL,
    flag_emoji VARCHAR(10) DEFAULT NULL,
    continent VARCHAR(50) NOT NULL,
    timezone VARCHAR(50) DEFAULT NULL,
    currency_code VARCHAR(3) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_code (code),
    INDEX idx_continent (continent)
) ENGINE=InnoDB;

-- Industries table
CREATE TABLE industries (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    icon VARCHAR(50) DEFAULT NULL COMMENT 'CSS class for icon',
    color VARCHAR(7) DEFAULT NULL COMMENT 'Hex color code',
    parent_id INT DEFAULT NULL COMMENT 'For sub-industries',
    is_active BOOLEAN DEFAULT TRUE,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES industries(id) ON DELETE SET NULL,
    INDEX idx_slug (slug),
    INDEX idx_parent (parent_id),
    INDEX idx_active (is_active)
) ENGINE=InnoDB;

-- Business ideas from getthis.money
CREATE TABLE business_ideas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    external_id VARCHAR(100) DEFAULT NULL COMMENT 'ID from getthis.money',
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    detailed_description LONGTEXT,
    industry_id INT NOT NULL,
    country_id INT NOT NULL,
    
    -- Revenue projections
    revenue_daily DECIMAL(12,2) DEFAULT NULL,
    revenue_weekly DECIMAL(12,2) DEFAULT NULL,
    revenue_monthly DECIMAL(12,2) DEFAULT NULL,
    revenue_yearly DECIMAL(12,2) DEFAULT NULL,
    
    -- Business metrics
    startup_cost DECIMAL(12,2) DEFAULT NULL,
    difficulty_level ENUM('beginner', 'intermediate', 'advanced') DEFAULT 'intermediate',
    time_to_market VARCHAR(50) DEFAULT NULL COMMENT 'e.g., "3-6 months"',
    
    -- Trend and social proof data
    trending_score INT DEFAULT 0 COMMENT '0-100 trending score',
    view_count INT DEFAULT 0,
    interest_count INT DEFAULT 0 COMMENT 'Number of people interested',
    collaboration_count INT DEFAULT 0 COMMENT 'Number of collaboration requests',
    
    -- Tags and categorization
    tags JSON DEFAULT NULL COMMENT 'Array of tags',
    target_market VARCHAR(100) DEFAULT NULL,
    business_model VARCHAR(100) DEFAULT NULL,
    
    -- Status and moderation
    status ENUM('pending', 'approved', 'featured', 'hidden') DEFAULT 'pending',
    is_trending BOOLEAN DEFAULT FALSE,
    is_featured BOOLEAN DEFAULT FALSE,
    featured_until TIMESTAMP NULL DEFAULT NULL,
    
    -- Metadata
    source_url VARCHAR(500) DEFAULT NULL,
    image_url VARCHAR(500) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    approved_at TIMESTAMP NULL DEFAULT NULL,
    
    FOREIGN KEY (industry_id) REFERENCES industries(id),
    FOREIGN KEY (country_id) REFERENCES countries(id),
    INDEX idx_external_id (external_id),
    INDEX idx_industry (industry_id),
    INDEX idx_country (country_id),
    INDEX idx_status (status),
    INDEX idx_trending (is_trending),
    INDEX idx_featured (is_featured),
    INDEX idx_trending_score (trending_score DESC),
    INDEX idx_created_at (created_at DESC),
    FULLTEXT KEY idx_search (title, description)
) ENGINE=InnoDB;

-- Users table for collaboration
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    avatar_url VARCHAR(500) DEFAULT NULL,
    bio TEXT DEFAULT NULL,
    country_id INT DEFAULT NULL,
    
    -- Professional info
    title VARCHAR(100) DEFAULT NULL COMMENT 'Job title or expertise',
    linkedin_url VARCHAR(500) DEFAULT NULL,
    twitter_handle VARCHAR(50) DEFAULT NULL,
    website_url VARCHAR(500) DEFAULT NULL,
    
    -- Skills and interests
    skills JSON DEFAULT NULL COMMENT 'Array of skills',
    interests JSON DEFAULT NULL COMMENT 'Array of interested industries/tags',
    
    -- Activity metrics
    collaboration_requests_sent INT DEFAULT 0,
    collaboration_requests_received INT DEFAULT 0,
    successful_collaborations INT DEFAULT 0,
    
    -- Settings
    is_available_for_collaboration BOOLEAN DEFAULT TRUE,
    notification_preferences JSON DEFAULT NULL,
    privacy_level ENUM('public', 'members_only', 'private') DEFAULT 'public',
    
    -- Authentication
    password_hash VARCHAR(255) DEFAULT NULL,
    email_verified BOOLEAN DEFAULT FALSE,
    email_verification_token VARCHAR(100) DEFAULT NULL,
    reset_password_token VARCHAR(100) DEFAULT NULL,
    reset_password_expires TIMESTAMP NULL DEFAULT NULL,
    
    -- Status
    status ENUM('active', 'inactive', 'banned') DEFAULT 'active',
    last_login TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (country_id) REFERENCES countries(id) ON DELETE SET NULL,
    INDEX idx_email (email),
    INDEX idx_country (country_id),
    INDEX idx_status (status),
    INDEX idx_available (is_available_for_collaboration),
    FULLTEXT KEY idx_search (name, bio)
) ENGINE=InnoDB;

-- Collaboration requests
CREATE TABLE collaboration_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    business_idea_id INT NOT NULL,
    requester_id INT NOT NULL,
    recipient_id INT DEFAULT NULL COMMENT 'NULL for open collaboration requests',
    
    -- Request details
    message TEXT NOT NULL,
    collaboration_type ENUM('cofounder', 'partner', 'investor', 'advisor', 'employee', 'freelancer') NOT NULL,
    equity_offered VARCHAR(50) DEFAULT NULL COMMENT 'e.g., "5-10%"',
    compensation_offered VARCHAR(100) DEFAULT NULL,
    time_commitment VARCHAR(50) DEFAULT NULL COMMENT 'e.g., "part-time", "full-time"',
    location_preference ENUM('remote', 'local', 'hybrid', 'any') DEFAULT 'any',
    
    -- Response
    response_message TEXT DEFAULT NULL,
    status ENUM('pending', 'accepted', 'declined', 'withdrawn') DEFAULT 'pending',
    responded_at TIMESTAMP NULL DEFAULT NULL,
    
    -- Metadata
    expires_at TIMESTAMP DEFAULT (CURRENT_TIMESTAMP + INTERVAL 30 DAY),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (business_idea_id) REFERENCES business_ideas(id) ON DELETE CASCADE,
    FOREIGN KEY (requester_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_business_idea (business_idea_id),
    INDEX idx_requester (requester_id),
    INDEX idx_recipient (recipient_id),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at DESC)
) ENGINE=InnoDB;

-- Interest tracking (lightweight way to track interest)
CREATE TABLE idea_interests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    business_idea_id INT NOT NULL,
    user_id INT DEFAULT NULL COMMENT 'NULL for anonymous interests',
    ip_address VARCHAR(45) DEFAULT NULL COMMENT 'For anonymous tracking',
    user_agent VARCHAR(500) DEFAULT NULL,
    referrer VARCHAR(500) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (business_idea_id) REFERENCES business_ideas(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_business_idea (business_idea_id),
    INDEX idx_user (user_id),
    INDEX idx_ip (ip_address),
    INDEX idx_created_at (created_at DESC),
    
    -- Prevent duplicate interests from same user/IP
    UNIQUE KEY unique_user_idea (business_idea_id, user_id),
    UNIQUE KEY unique_ip_idea (business_idea_id, ip_address, created_at)
) ENGINE=InnoDB;

-- Comments on business ideas
CREATE TABLE idea_comments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    business_idea_id INT NOT NULL,
    user_id INT NOT NULL,
    parent_id INT DEFAULT NULL COMMENT 'For threaded comments',
    
    content TEXT NOT NULL,
    is_public BOOLEAN DEFAULT TRUE,
    status ENUM('active', 'hidden', 'deleted') DEFAULT 'active',
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (business_idea_id) REFERENCES business_ideas(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES idea_comments(id) ON DELETE CASCADE,
    INDEX idx_business_idea (business_idea_id),
    INDEX idx_user (user_id),
    INDEX idx_parent (parent_id),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at DESC)
) ENGINE=InnoDB;

-- Trending tracking
CREATE TABLE trending_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    business_idea_id INT NOT NULL,
    trending_score INT NOT NULL,
    view_count INT NOT NULL,
    interest_count INT NOT NULL,
    collaboration_count INT NOT NULL,
    calculated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (business_idea_id) REFERENCES business_ideas(id) ON DELETE CASCADE,
    INDEX idx_business_idea (business_idea_id),
    INDEX idx_calculated_at (calculated_at DESC),
    INDEX idx_trending_score (trending_score DESC)
) ENGINE=InnoDB;

-- API rate limiting
CREATE TABLE api_rate_limits (
    id INT PRIMARY KEY AUTO_INCREMENT,
    ip_address VARCHAR(45) NOT NULL,
    endpoint VARCHAR(100) NOT NULL,
    request_count INT DEFAULT 1,
    window_start TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_ip_endpoint (ip_address, endpoint),
    INDEX idx_window_start (window_start)
) ENGINE=InnoDB;

-- Insert default data
INSERT INTO countries (code, name, flag_emoji, continent, timezone, currency_code) VALUES
('USA', 'United States', NULL, 'North America', 'America/New_York', 'USD'),
('CAN', 'Canada', NULL, 'North America', 'America/Toronto', 'CAD'),
('GBR', 'United Kingdom', NULL, 'Europe', 'Europe/London', 'GBP'),
('DEU', 'Germany', NULL, 'Europe', 'Europe/Berlin', 'EUR'),
('FRA', 'France', NULL, 'Europe', 'Europe/Paris', 'EUR'),
('JPN', 'Japan', NULL, 'Asia', 'Asia/Tokyo', 'JPY'),
('CHN', 'China', NULL, 'Asia', 'Asia/Shanghai', 'CNY'),
('IND', 'India', NULL, 'Asia', 'Asia/Kolkata', 'INR'),
('AUS', 'Australia', NULL, 'Oceania', 'Australia/Sydney', 'AUD'),
('BRA', 'Brazil', NULL, 'South America', 'America/Sao_Paulo', 'BRL'),
('MEX', 'Mexico', NULL, 'North America', 'America/Mexico_City', 'MXN'),
('RUS', 'Russia', NULL, 'Europe', 'Europe/Moscow', 'RUB'),
('KOR', 'South Korea', NULL, 'Asia', 'Asia/Seoul', 'KRW'),
('ITA', 'Italy', NULL, 'Europe', 'Europe/Rome', 'EUR'),
('ESP', 'Spain', NULL, 'Europe', 'Europe/Madrid', 'EUR'),
('NLD', 'Netherlands', NULL, 'Europe', 'Europe/Amsterdam', 'EUR'),
('SWE', 'Sweden', NULL, 'Europe', 'Europe/Stockholm', 'SEK'),
('SGP', 'Singapore', NULL, 'Asia', 'Asia/Singapore', 'SGD'),
('CHE', 'Switzerland', NULL, 'Europe', 'Europe/Zurich', 'CHF'),
('NOR', 'Norway', NULL, 'Europe', 'Europe/Oslo', 'NOK');

INSERT INTO industries (name, slug, description, icon, color) VALUES
('Technology', 'technology', 'Software, hardware, and tech innovations', 'fas fa-laptop-code', '#3B82F6'),
('Healthcare', 'healthcare', 'Medical devices, digital health, biotechnology', 'fas fa-heartbeat', '#EF4444'),
('Finance', 'finance', 'Fintech, banking, insurance, investments', 'fas fa-coins', '#10B981'),
('E-commerce', 'ecommerce', 'Online retail, marketplaces, dropshipping', 'fas fa-shopping-cart', '#F59E0B'),
('Education', 'education', 'EdTech, online learning, training platforms', 'fas fa-graduation-cap', '#8B5CF6'),
('Food & Beverage', 'food-beverage', 'Restaurants, food delivery, agriculture', 'fas fa-utensils', '#F97316'),
('Real Estate', 'real-estate', 'PropTech, property management, construction', 'fas fa-home', '#06B6D4'),
('Entertainment', 'entertainment', 'Gaming, streaming, media, events', 'fas fa-gamepad', '#EC4899'),
('Transportation', 'transportation', 'Mobility, logistics, automotive', 'fas fa-car', '#6366F1'),
('Energy', 'energy', 'Renewable energy, cleantech, sustainability', 'fas fa-bolt', '#84CC16'),
('Fashion', 'fashion', 'Apparel, accessories, beauty', 'fas fa-tshirt', '#F472B6'),
('Travel', 'travel', 'Tourism, hospitality, booking platforms', 'fas fa-plane', '#0EA5E9'),
('Marketing', 'marketing', 'AdTech, social media, content creation', 'fas fa-bullhorn', '#DC2626'),
('Manufacturing', 'manufacturing', 'Industrial automation, 3D printing, IoT', 'fas fa-industry', '#9CA3AF'),
('Agriculture', 'agriculture', 'AgTech, farming, food production', 'fas fa-seedling', '#22C55E');
