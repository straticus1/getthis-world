<?php
/**
 * Unified Authentication Manager
 * Author: Ryan Coleman <coleman.ryan@gmail.com>
 * 
 * Handles cross-platform authentication between GetThis.World and GetThis.Money
 * Supports JWT tokens, OAuth2, and session management
 */

require_once 'vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AuthManager {
    private $db;
    private $jwtSecret;
    private $jwtAlgorithm = 'HS256';
    private $tokenExpiry = 86400; // 24 hours
    
    // OAuth2 configuration
    private $oauthProviders = [
        'google' => [
            'client_id' => '',
            'client_secret' => '',
            'redirect_uri' => '',
            'scope' => 'openid profile email'
        ],
        'github' => [
            'client_id' => '',
            'client_secret' => '',
            'redirect_uri' => '',
            'scope' => 'user:email'
        ],
        'facebook' => [
            'client_id' => '',
            'client_secret' => '',
            'redirect_uri' => '',
            'scope' => 'email'
        ]
    ];
    
    public function __construct($database, $jwtSecret = null) {
        $this->db = $database;
        $this->jwtSecret = $jwtSecret ?: JWT_SECRET;
        
        // Load OAuth config from environment
        $this->loadOAuthConfig();
    }
    
    /**
     * Authenticate user with email/password
     */
    public function authenticate($email, $password) {
        try {
            $sql = "SELECT u.*, c.name as country_name, c.flag_emoji 
                   FROM users u 
                   LEFT JOIN countries c ON u.country_id = c.id 
                   WHERE u.email = ? AND u.status = 'active'";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if (!$user) {
                return ['success' => false, 'error' => 'User not found or inactive'];
            }
            
            if (!password_verify($password, $user['password_hash'])) {
                // Log failed login attempt
                $this->logLoginAttempt($email, false, 'Invalid password');
                return ['success' => false, 'error' => 'Invalid credentials'];
            }
            
            // Update last login
            $this->updateLastLogin($user['id']);
            
            // Generate JWT token
            $token = $this->generateJWT($user);
            
            // Create session
            $session = $this->createSession($user['id'], $token);
            
            // Log successful login
            $this->logLoginAttempt($email, true, 'Password authentication');
            
            return [
                'success' => true,
                'user' => $this->sanitizeUserData($user),
                'token' => $token,
                'session_id' => $session['session_id'],
                'expires_at' => $session['expires_at']
            ];
            
        } catch (Exception $e) {
            error_log("Authentication failed: " . $e->getMessage());
            return ['success' => false, 'error' => 'Authentication failed'];
        }
    }
    
    /**
     * Register new user
     */
    public function register($userData) {
        try {
            // Validate input
            $validation = $this->validateRegistrationData($userData);
            if (!$validation['valid']) {
                return ['success' => false, 'errors' => $validation['errors']];
            }
            
            // Check if user already exists
            if ($this->userExists($userData['email'])) {
                return ['success' => false, 'error' => 'User already exists'];
            }
            
            // Hash password
            $passwordHash = password_hash($userData['password'], PASSWORD_BCRYPT, ['cost' => 12]);
            
            // Create user
            $userId = $this->createUser([
                'email' => $userData['email'],
                'name' => $userData['name'],
                'password_hash' => $passwordHash,
                'country_id' => $userData['country_id'] ?? null,
                'bio' => $userData['bio'] ?? null,
                'title' => $userData['title'] ?? null,
                'subscription_tier' => 'free',
                'email_verification_token' => $this->generateVerificationToken()
            ]);
            
            // Send verification email
            $this->sendVerificationEmail($userData['email'], $userData['name']);
            
            return [
                'success' => true,
                'user_id' => $userId,
                'message' => 'Registration successful. Please check your email for verification.'
            ];
            
        } catch (Exception $e) {
            error_log("Registration failed: " . $e->getMessage());
            return ['success' => false, 'error' => 'Registration failed'];
        }
    }
    
    /**
     * OAuth2 authentication
     */
    public function authenticateOAuth($provider, $code) {
        try {
            if (!isset($this->oauthProviders[$provider])) {
                return ['success' => false, 'error' => 'Unsupported OAuth provider'];
            }
            
            // Exchange code for access token
            $tokenData = $this->exchangeOAuthCode($provider, $code);
            if (!$tokenData) {
                return ['success' => false, 'error' => 'Failed to obtain access token'];
            }
            
            // Get user data from provider
            $oauthUser = $this->getOAuthUserData($provider, $tokenData['access_token']);
            if (!$oauthUser) {
                return ['success' => false, 'error' => 'Failed to obtain user data'];
            }
            
            // Find or create user
            $user = $this->findOrCreateOAuthUser($provider, $oauthUser);
            
            // Generate JWT token
            $token = $this->generateJWT($user);
            
            // Create session
            $session = $this->createSession($user['id'], $token);
            
            // Log successful OAuth login
            $this->logLoginAttempt($user['email'], true, "OAuth ($provider)");
            
            return [
                'success' => true,
                'user' => $this->sanitizeUserData($user),
                'token' => $token,
                'session_id' => $session['session_id'],
                'expires_at' => $session['expires_at']
            ];
            
        } catch (Exception $e) {
            error_log("OAuth authentication failed: " . $e->getMessage());
            return ['success' => false, 'error' => 'OAuth authentication failed'];
        }
    }
    
    /**
     * Validate JWT token
     */
    public function validateToken($token) {
        try {
            $decoded = JWT::decode($token, new Key($this->jwtSecret, $this->jwtAlgorithm));
            
            // Check if user still exists and is active
            $sql = "SELECT u.*, c.name as country_name, c.flag_emoji 
                   FROM users u 
                   LEFT JOIN countries c ON u.country_id = c.id 
                   WHERE u.id = ? AND u.status = 'active'";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$decoded->sub]);
            $user = $stmt->fetch();
            
            if (!$user) {
                return ['success' => false, 'error' => 'User not found or inactive'];
            }
            
            return [
                'success' => true,
                'user' => $this->sanitizeUserData($user),
                'token_data' => $decoded
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => 'Invalid token'];
        }
    }
    
    /**
     * Generate JWT token
     */
    private function generateJWT($user) {
        $issuedAt = time();
        $expirationTime = $issuedAt + $this->tokenExpiry;
        
        $payload = [
            'iss' => 'getthis.world',
            'aud' => ['getthis.world', 'getthis.money'],
            'iat' => $issuedAt,
            'exp' => $expirationTime,
            'sub' => $user['id'],
            'email' => $user['email'],
            'name' => $user['name'],
            'subscription_tier' => $user['subscription_tier'],
            'platform_permissions' => [
                'getthis.world' => ['read', 'write', 'collaborate'],
                'getthis.money' => ['read', 'generate', 'sync']
            ]
        ];
        
        return JWT::encode($payload, $this->jwtSecret, $this->jwtAlgorithm);
    }
    
    /**
     * Create session record
     */
    private function createSession($userId, $token) {
        $sessionId = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + $this->tokenExpiry);
        
        $sql = "INSERT INTO user_sessions (
            user_id, session_id, token_hash, ip_address, user_agent, 
            expires_at, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $userId,
            $sessionId,
            hash('sha256', $token),
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null,
            $expiresAt
        ]);
        
        return [
            'session_id' => $sessionId,
            'expires_at' => $expiresAt
        ];
    }
    
    /**
     * Validate session
     */
    public function validateSession($sessionId, $token) {
        try {
            $sql = "SELECT s.*, u.* FROM user_sessions s 
                   JOIN users u ON s.user_id = u.id 
                   WHERE s.session_id = ? AND s.expires_at > NOW() 
                   AND s.is_active = TRUE AND u.status = 'active'";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$sessionId]);
            $session = $stmt->fetch();
            
            if (!$session) {
                return ['success' => false, 'error' => 'Invalid or expired session'];
            }
            
            // Verify token hash
            if (hash('sha256', $token) !== $session['token_hash']) {
                return ['success' => false, 'error' => 'Token mismatch'];
            }
            
            // Update last activity
            $this->updateSessionActivity($sessionId);
            
            return [
                'success' => true,
                'user' => $this->sanitizeUserData($session),
                'session' => [
                    'id' => $session['session_id'],
                    'expires_at' => $session['expires_at']
                ]
            ];
            
        } catch (Exception $e) {
            error_log("Session validation failed: " . $e->getMessage());
            return ['success' => false, 'error' => 'Session validation failed'];
        }
    }
    
    /**
     * Logout user
     */
    public function logout($sessionId = null, $logoutAll = false) {
        try {
            if ($logoutAll && isset($_SESSION['user_id'])) {
                // Logout from all sessions
                $sql = "UPDATE user_sessions SET is_active = FALSE 
                       WHERE user_id = ?";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([$_SESSION['user_id']]);
            } elseif ($sessionId) {
                // Logout from specific session
                $sql = "UPDATE user_sessions SET is_active = FALSE 
                       WHERE session_id = ?";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([$sessionId]);
            }
            
            // Clear PHP session
            session_destroy();
            
            return ['success' => true, 'message' => 'Logged out successfully'];
            
        } catch (Exception $e) {
            error_log("Logout failed: " . $e->getMessage());
            return ['success' => false, 'error' => 'Logout failed'];
        }
    }
    
    /**
     * Cross-platform user sync
     */
    public function syncUserWithGetThisMoney($userId, $getThisMoneyId = null) {
        try {
            $sql = "UPDATE users SET getthis_money_id = ?, 
                   cross_platform_synced = TRUE, 
                   updated_at = NOW() 
                   WHERE id = ?";
            
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([$getThisMoneyId, $userId]);
            
            if ($result) {
                // Log the sync
                $this->logUserSync($userId, $getThisMoneyId);
                
                return ['success' => true, 'message' => 'User synced successfully'];
            }
            
            return ['success' => false, 'error' => 'Sync failed'];
            
        } catch (Exception $e) {
            error_log("User sync failed: " . $e->getMessage());
            return ['success' => false, 'error' => 'User sync failed'];
        }
    }
    
    /**
     * Get user cross-platform data
     */
    public function getCrossPlatformUserData($userId) {
        try {
            $sql = "SELECT u.*, c.name as country_name, c.flag_emoji,
                   COUNT(cr.id) as collaboration_requests_count,
                   COUNT(ii.id) as interests_count,
                   us.last_activity
                   FROM users u
                   LEFT JOIN countries c ON u.country_id = c.id
                   LEFT JOIN collaboration_requests cr ON u.id = cr.requester_id
                   LEFT JOIN idea_interests ii ON u.id = ii.user_id
                   LEFT JOIN user_sessions us ON u.id = us.user_id AND us.is_active = TRUE
                   WHERE u.id = ? AND u.status = 'active'
                   GROUP BY u.id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            if (!$user) {
                return ['success' => false, 'error' => 'User not found'];
            }
            
            return [
                'success' => true,
                'user' => $this->sanitizeUserData($user),
                'platform_activity' => [
                    'collaboration_requests' => $user['collaboration_requests_count'],
                    'interests' => $user['interests_count'],
                    'last_activity' => $user['last_activity']
                ]
            ];
            
        } catch (Exception $e) {
            error_log("Failed to get cross-platform user data: " . $e->getMessage());
            return ['success' => false, 'error' => 'Failed to get user data'];
        }
    }
    
    /**
     * Helper methods
     */
    
    private function loadOAuthConfig() {
        $this->oauthProviders['google']['client_id'] = GOOGLE_CLIENT_ID ?? '';
        $this->oauthProviders['google']['client_secret'] = GOOGLE_CLIENT_SECRET ?? '';
        $this->oauthProviders['github']['client_id'] = GITHUB_CLIENT_ID ?? '';
        $this->oauthProviders['github']['client_secret'] = GITHUB_CLIENT_SECRET ?? '';
        $this->oauthProviders['facebook']['client_id'] = FACEBOOK_CLIENT_ID ?? '';
        $this->oauthProviders['facebook']['client_secret'] = FACEBOOK_CLIENT_SECRET ?? '';
    }
    
    private function validateRegistrationData($data) {
        $errors = [];
        
        if (!isset($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required';
        }
        
        if (!isset($data['name']) || strlen(trim($data['name'])) < 2) {
            $errors[] = 'Name must be at least 2 characters';
        }
        
        if (!isset($data['password']) || strlen($data['password']) < 8) {
            $errors[] = 'Password must be at least 8 characters';
        }
        
        return ['valid' => empty($errors), 'errors' => $errors];
    }
    
    private function userExists($email) {
        $sql = "SELECT id FROM users WHERE email = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$email]);
        return $stmt->fetch() !== false;
    }
    
    private function createUser($userData) {
        $sql = "INSERT INTO users (
            email, name, password_hash, country_id, bio, title,
            subscription_tier, email_verification_token, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $userData['email'],
            $userData['name'],
            $userData['password_hash'],
            $userData['country_id'],
            $userData['bio'],
            $userData['title'],
            $userData['subscription_tier'],
            $userData['email_verification_token']
        ]);
        
        return $this->db->lastInsertId();
    }
    
    private function generateVerificationToken() {
        return bin2hex(random_bytes(32));
    }
    
    private function sanitizeUserData($user) {
        unset($user['password_hash']);
        unset($user['email_verification_token']);
        unset($user['reset_password_token']);
        return $user;
    }
    
    private function updateLastLogin($userId) {
        $sql = "UPDATE users SET last_login = NOW() WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);
    }
    
    private function updateSessionActivity($sessionId) {
        $sql = "UPDATE user_sessions SET last_activity = NOW() WHERE session_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$sessionId]);
    }
    
    private function logLoginAttempt($email, $success, $method) {
        try {
            $sql = "INSERT INTO login_attempts (
                email, success, method, ip_address, user_agent, created_at
            ) VALUES (?, ?, ?, ?, ?, NOW())";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $email,
                $success ? 1 : 0,
                $method,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);
        } catch (Exception $e) {
            // Don't fail auth if logging fails
            error_log("Failed to log login attempt: " . $e->getMessage());
        }
    }
    
    private function logUserSync($userId, $getThisMoneyId) {
        try {
            $sql = "INSERT INTO user_sync_log (
                user_id, getthis_money_id, sync_type, created_at
            ) VALUES (?, ?, 'link', NOW())";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId, $getThisMoneyId]);
        } catch (Exception $e) {
            error_log("Failed to log user sync: " . $e->getMessage());
        }
    }
    
    private function sendVerificationEmail($email, $name) {
        // Email verification implementation
        // This would integrate with your email service
        return true;
    }
    
    // OAuth helper methods would be implemented here
    // exchangeOAuthCode(), getOAuthUserData(), findOrCreateOAuthUser()
    // These would integrate with specific OAuth providers
}
?>