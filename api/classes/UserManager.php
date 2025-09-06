<?php
/**
 * UserManager Class - Manages users and collaboration features
 * Author: Ryan Coleman <coleman.ryan@gmail.com>
 */

class UserManager {
    private $db;

    public function __construct($database) {
        $this->db = $database;
    }

    /**
     * Get collaboration requests for an idea
     */
    public function getCollaborationRequests($ideaId, $limit = 10) {
        try {
            $sql = "SELECT 
                        cr.*,
                        u.name as requester_name,
                        u.avatar_url as requester_avatar,
                        u.title as requester_title,
                        u.bio as requester_bio,
                        c.name as requester_country,
                        c.flag_emoji as requester_flag
                    FROM collaboration_requests cr
                    JOIN users u ON cr.requester_id = u.id
                    LEFT JOIN countries c ON u.country_id = c.id
                    WHERE cr.business_idea_id = ? 
                    AND cr.status = 'pending'
                    AND cr.expires_at > NOW()
                    ORDER BY cr.created_at DESC
                    LIMIT ?";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([$ideaId, $limit]);
            $requests = $stmt->fetchAll();

            // Process skills and interests
            foreach ($requests as &$request) {
                // Get user skills from user record
                $userSql = "SELECT skills, interests FROM users WHERE id = ?";
                $userStmt = $this->db->prepare($userSql);
                $userStmt->execute([$request['requester_id']]);
                $userData = $userStmt->fetch();
                
                if ($userData) {
                    $request['requester_skills'] = json_decode($userData['skills'], true) ?: [];
                    $request['requester_interests'] = json_decode($userData['interests'], true) ?: [];
                }
            }

            return $requests;

        } catch (Exception $e) {
            error_log("Error in getCollaborationRequests: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Submit a collaboration request
     */
    public function submitCollaborationRequest($data) {
        try {
            // Validate required fields
            $required = ['business_idea_id', 'requester_id', 'message', 'collaboration_type'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    return ['success' => false, 'error' => "Missing required field: {$field}"];
                }
            }

            // Check if user exists and is active
            $userSql = "SELECT id FROM users WHERE id = ? AND status = 'active'";
            $stmt = $this->db->prepare($userSql);
            $stmt->execute([$data['requester_id']]);
            if (!$stmt->fetch()) {
                return ['success' => false, 'error' => 'Invalid user'];
            }

            // Check if idea exists and is approved
            $ideaSql = "SELECT id FROM business_ideas WHERE id = ? AND status = 'approved'";
            $stmt = $this->db->prepare($ideaSql);
            $stmt->execute([$data['business_idea_id']]);
            if (!$stmt->fetch()) {
                return ['success' => false, 'error' => 'Invalid business idea'];
            }

            // Check for duplicate requests (within 7 days)
            $duplicateSql = "SELECT id FROM collaboration_requests 
                            WHERE business_idea_id = ? AND requester_id = ? 
                            AND created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
                            AND status IN ('pending', 'accepted')";
            $stmt = $this->db->prepare($duplicateSql);
            $stmt->execute([$data['business_idea_id'], $data['requester_id']]);
            if ($stmt->fetch()) {
                return ['success' => false, 'error' => 'You already have a pending or accepted request for this idea'];
            }

            // Insert collaboration request
            $insertSql = "INSERT INTO collaboration_requests (
                            business_idea_id, requester_id, recipient_id, message,
                            collaboration_type, equity_offered, compensation_offered,
                            time_commitment, location_preference
                         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $this->db->prepare($insertSql);
            $result = $stmt->execute([
                $data['business_idea_id'],
                $data['requester_id'],
                $data['recipient_id'] ?? null,
                $data['message'],
                $data['collaboration_type'],
                $data['equity_offered'] ?? null,
                $data['compensation_offered'] ?? null,
                $data['time_commitment'] ?? null,
                $data['location_preference'] ?? 'any'
            ]);

            if ($result) {
                // Update collaboration count on the idea
                $updateSql = "UPDATE business_ideas SET collaboration_count = collaboration_count + 1 WHERE id = ?";
                $stmt = $this->db->prepare($updateSql);
                $stmt->execute([$data['business_idea_id']]);

                return ['success' => true, 'id' => $this->db->lastInsertId()];
            } else {
                return ['success' => false, 'error' => 'Failed to submit request'];
            }

        } catch (Exception $e) {
            error_log("Error in submitCollaborationRequest: " . $e->getMessage());
            return ['success' => false, 'error' => 'Database error occurred'];
        }
    }

    /**
     * Get entrepreneurs available for collaboration
     */
    public function getEntrepreneurs($country = '', $skills = [], $limit = 12, $offset = 0) {
        try {
            $sql = "SELECT 
                        u.id,
                        u.name,
                        u.title,
                        u.bio,
                        u.avatar_url,
                        u.skills,
                        u.interests,
                        u.successful_collaborations,
                        u.created_at,
                        c.name as country_name,
                        c.flag_emoji,
                        c.code as country_code
                    FROM users u
                    LEFT JOIN countries c ON u.country_id = c.id
                    WHERE u.status = 'active' 
                    AND u.is_available_for_collaboration = 1
                    AND u.privacy_level IN ('public', 'members_only')";

            $params = [];

            // Filter by country
            if (!empty($country)) {
                $sql .= " AND (c.code = ? OR c.name LIKE ?)";
                $params[] = $country;
                $params[] = '%' . $country . '%';
            }

            // Filter by skills (if provided)
            if (!empty($skills) && is_array($skills)) {
                $skillConditions = [];
                foreach ($skills as $skill) {
                    $skillConditions[] = "JSON_SEARCH(u.skills, 'one', ?) IS NOT NULL";
                    $params[] = $skill;
                }
                if (!empty($skillConditions)) {
                    $sql .= " AND (" . implode(" OR ", $skillConditions) . ")";
                }
            }

            $sql .= " ORDER BY u.successful_collaborations DESC, u.created_at DESC LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $entrepreneurs = $stmt->fetchAll();

            // Process JSON fields
            foreach ($entrepreneurs as &$entrepreneur) {
                $entrepreneur['skills'] = json_decode($entrepreneur['skills'], true) ?: [];
                $entrepreneur['interests'] = json_decode($entrepreneur['interests'], true) ?: [];
            }

            return $entrepreneurs;

        } catch (Exception $e) {
            error_log("Error in getEntrepreneurs: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Search entrepreneurs
     */
    public function searchEntrepreneurs($query, $limit = 20) {
        try {
            $sql = "SELECT 
                        u.id,
                        u.name,
                        u.title,
                        u.bio,
                        u.avatar_url,
                        u.skills,
                        u.successful_collaborations,
                        c.name as country_name,
                        c.flag_emoji,
                        MATCH(u.name, u.bio) AGAINST(? IN NATURAL LANGUAGE MODE) as relevance
                    FROM users u
                    LEFT JOIN countries c ON u.country_id = c.id
                    WHERE u.status = 'active' 
                    AND u.is_available_for_collaboration = 1
                    AND u.privacy_level = 'public'
                    AND MATCH(u.name, u.bio) AGAINST(? IN NATURAL LANGUAGE MODE)
                    ORDER BY relevance DESC, u.successful_collaborations DESC
                    LIMIT ?";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([$query, $query, $limit]);
            $results = $stmt->fetchAll();

            foreach ($results as &$result) {
                $result['skills'] = json_decode($result['skills'], true) ?: [];
            }

            return $results;

        } catch (Exception $e) {
            error_log("Error in searchEntrepreneurs: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get user profile by ID
     */
    public function getUserProfile($userId) {
        try {
            $sql = "SELECT 
                        u.*,
                        c.name as country_name,
                        c.flag_emoji,
                        c.code as country_code
                    FROM users u
                    LEFT JOIN countries c ON u.country_id = c.id
                    WHERE u.id = ? AND u.status = 'active'";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            if ($user) {
                $user['skills'] = json_decode($user['skills'], true) ?: [];
                $user['interests'] = json_decode($user['interests'], true) ?: [];
                $user['notification_preferences'] = json_decode($user['notification_preferences'], true) ?: [];

                // Remove sensitive information
                unset($user['password_hash']);
                unset($user['email_verification_token']);
                unset($user['reset_password_token']);
            }

            return $user;

        } catch (Exception $e) {
            error_log("Error in getUserProfile: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create or update user profile
     */
    public function saveUserProfile($data) {
        try {
            if (isset($data['id']) && !empty($data['id'])) {
                // Update existing user
                $sql = "UPDATE users SET 
                        name = ?, title = ?, bio = ?, avatar_url = ?, country_id = ?,
                        linkedin_url = ?, twitter_handle = ?, website_url = ?,
                        skills = ?, interests = ?, is_available_for_collaboration = ?,
                        notification_preferences = ?, privacy_level = ?
                        WHERE id = ? AND status = 'active'";

                $stmt = $this->db->prepare($sql);
                $result = $stmt->execute([
                    $data['name'],
                    $data['title'] ?? null,
                    $data['bio'] ?? null,
                    $data['avatar_url'] ?? null,
                    $data['country_id'] ?? null,
                    $data['linkedin_url'] ?? null,
                    $data['twitter_handle'] ?? null,
                    $data['website_url'] ?? null,
                    json_encode($data['skills'] ?? []),
                    json_encode($data['interests'] ?? []),
                    isset($data['is_available_for_collaboration']) ? (int)$data['is_available_for_collaboration'] : 1,
                    json_encode($data['notification_preferences'] ?? []),
                    $data['privacy_level'] ?? 'public',
                    $data['id']
                ]);

                return $result ? $data['id'] : false;

            } else {
                // Create new user
                $sql = "INSERT INTO users (
                        email, name, title, bio, avatar_url, country_id,
                        linkedin_url, twitter_handle, website_url,
                        skills, interests, is_available_for_collaboration,
                        notification_preferences, privacy_level, email_verified
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

                $stmt = $this->db->prepare($sql);
                $result = $stmt->execute([
                    $data['email'],
                    $data['name'],
                    $data['title'] ?? null,
                    $data['bio'] ?? null,
                    $data['avatar_url'] ?? null,
                    $data['country_id'] ?? null,
                    $data['linkedin_url'] ?? null,
                    $data['twitter_handle'] ?? null,
                    $data['website_url'] ?? null,
                    json_encode($data['skills'] ?? []),
                    json_encode($data['interests'] ?? []),
                    isset($data['is_available_for_collaboration']) ? (int)$data['is_available_for_collaboration'] : 1,
                    json_encode($data['notification_preferences'] ?? []),
                    $data['privacy_level'] ?? 'public',
                    isset($data['email_verified']) ? (int)$data['email_verified'] : 0
                ]);

                return $result ? $this->db->lastInsertId() : false;
            }

        } catch (Exception $e) {
            error_log("Error in saveUserProfile: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get collaboration statistics
     */
    public function getCollaborationStats($ideaId = null) {
        try {
            $stats = [];

            if ($ideaId) {
                // Stats for specific idea
                $sql = "SELECT 
                        COUNT(*) as total_requests,
                        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_requests,
                        COUNT(CASE WHEN status = 'accepted' THEN 1 END) as accepted_requests,
                        COUNT(DISTINCT requester_id) as unique_collaborators
                        FROM collaboration_requests 
                        WHERE business_idea_id = ?";
                        
                $stmt = $this->db->prepare($sql);
                $stmt->execute([$ideaId]);
                $stats = $stmt->fetch();

                // Get collaboration types breakdown
                $typeSql = "SELECT 
                            collaboration_type,
                            COUNT(*) as count
                            FROM collaboration_requests 
                            WHERE business_idea_id = ?
                            GROUP BY collaboration_type
                            ORDER BY count DESC";
                            
                $stmt = $this->db->prepare($typeSql);
                $stmt->execute([$ideaId]);
                $stats['collaboration_types'] = $stmt->fetchAll();

            } else {
                // Global stats
                $sql = "SELECT 
                        COUNT(*) as total_requests,
                        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_requests,
                        COUNT(CASE WHEN status = 'accepted' THEN 1 END) as accepted_requests,
                        COUNT(DISTINCT requester_id) as total_users,
                        COUNT(DISTINCT business_idea_id) as ideas_with_requests
                        FROM collaboration_requests";
                        
                $stmt = $this->db->prepare($sql);
                $stmt->execute();
                $stats = $stmt->fetch();

                // Active entrepreneurs count
                $userSql = "SELECT COUNT(*) as active_entrepreneurs FROM users 
                           WHERE status = 'active' AND is_available_for_collaboration = 1";
                $stmt = $this->db->prepare($userSql);
                $stmt->execute();
                $userStats = $stmt->fetch();
                $stats['active_entrepreneurs'] = $userStats['active_entrepreneurs'];
            }

            return $stats;

        } catch (Exception $e) {
            error_log("Error in getCollaborationStats: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get recent collaboration activity
     */
    public function getRecentActivity($limit = 10) {
        try {
            $sql = "SELECT 
                        cr.created_at,
                        cr.collaboration_type,
                        u.name as requester_name,
                        u.avatar_url as requester_avatar,
                        u.title as requester_title,
                        bi.title as idea_title,
                        bi.id as idea_id,
                        c.name as country_name,
                        c.flag_emoji
                    FROM collaboration_requests cr
                    JOIN users u ON cr.requester_id = u.id
                    JOIN business_ideas bi ON cr.business_idea_id = bi.id
                    LEFT JOIN countries c ON u.country_id = c.id
                    WHERE cr.status = 'pending'
                    AND u.privacy_level = 'public'
                    ORDER BY cr.created_at DESC
                    LIMIT ?";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([$limit]);
            return $stmt->fetchAll();

        } catch (Exception $e) {
            error_log("Error in getRecentActivity: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Validate collaboration request data
     */
    private function validateCollaborationData($data) {
        $errors = [];

        // Required fields
        $required = ['business_idea_id', 'requester_id', 'message', 'collaboration_type'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                $errors[] = "Missing required field: {$field}";
            }
        }

        // Validate collaboration type
        $validTypes = ['cofounder', 'partner', 'investor', 'advisor', 'employee', 'freelancer'];
        if (!empty($data['collaboration_type']) && !in_array($data['collaboration_type'], $validTypes)) {
            $errors[] = "Invalid collaboration type";
        }

        // Validate location preference
        $validLocations = ['remote', 'local', 'hybrid', 'any'];
        if (!empty($data['location_preference']) && !in_array($data['location_preference'], $validLocations)) {
            $errors[] = "Invalid location preference";
        }

        // Message length
        if (!empty($data['message']) && strlen($data['message']) > 1000) {
            $errors[] = "Message too long (max 1000 characters)";
        }

        return $errors;
    }
}
?>
