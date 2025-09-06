<?php
/**
 * GetThis.Money Integration Class
 * Author: Ryan Coleman <coleman.ryan@gmail.com>
 * 
 * Handles API integration with getthis.money for syncing business ideas
 */

class GetThisMoneyIntegration {
    private $apiUrl;
    private $apiKey;
    private $db;

    public function __construct($database, $apiUrl = null, $apiKey = null) {
        $this->db = $database;
        $this->apiUrl = $apiUrl ?: GETTHIS_MONEY_API_URL;
        $this->apiKey = $apiKey ?: GETTHIS_MONEY_API_KEY;
    }

    /**
     * Sync ideas from getthis.money API
     */
    public function syncIdeas($limit = 100) {
        try {
            $ideas = $this->fetchIdeasFromAPI($limit);
            $syncResult = [
                'total' => count($ideas),
                'imported' => 0,
                'updated' => 0,
                'errors' => []
            ];

            foreach ($ideas as $ideaData) {
                try {
                    $result = $this->importIdea($ideaData);
                    if ($result['action'] === 'imported') {
                        $syncResult['imported']++;
                    } elseif ($result['action'] === 'updated') {
                        $syncResult['updated']++;
                    }
                } catch (Exception $e) {
                    $syncResult['errors'][] = [
                        'idea_id' => $ideaData['id'] ?? 'unknown',
                        'error' => $e->getMessage()
                    ];
                }
            }

            // Log sync results
            error_log("GetThis.Money sync completed: " . json_encode($syncResult));
            
            return $syncResult;

        } catch (Exception $e) {
            error_log("GetThis.Money sync failed: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Fetch ideas from GetThis.Money API
     */
    private function fetchIdeasFromAPI($limit = 100) {
        $url = $this->apiUrl . '/api/business-ideas';
        $params = [
            'limit' => $limit,
            'status' => 'approved',
            'featured' => 'true' // Only sync featured/trending ideas
        ];

        $response = $this->makeAPIRequest($url, 'GET', $params);
        
        if (!$response || !isset($response['data'])) {
            throw new Exception('Invalid API response from getthis.money');
        }

        return $response['data'];
    }

    /**
     * Import a single idea into getthis.world
     */
    private function importIdea($ideaData) {
        // Check if idea already exists
        $existingIdea = $this->findExistingIdea($ideaData['id']);
        
        // Map industry
        $industryId = $this->mapIndustry($ideaData['industry'] ?? 'Technology');
        
        // Map country
        $countryId = $this->mapCountry($ideaData['country'] ?? 'USA');
        
        // Prepare idea data for our database
        $mappedData = [
            'external_id' => $ideaData['id'],
            'title' => $ideaData['title'],
            'description' => $ideaData['description'],
            'detailed_description' => $ideaData['detailed_description'] ?? null,
            'industry_id' => $industryId,
            'country_id' => $countryId,
            'revenue_daily' => $ideaData['revenue_projections']['daily'] ?? null,
            'revenue_weekly' => $ideaData['revenue_projections']['weekly'] ?? null,
            'revenue_monthly' => $ideaData['revenue_projections']['monthly'] ?? null,
            'revenue_yearly' => $ideaData['revenue_projections']['yearly'] ?? null,
            'startup_cost' => $ideaData['startup_cost'] ?? null,
            'difficulty_level' => strtolower($ideaData['difficulty_level'] ?? 'intermediate'),
            'time_to_market' => $ideaData['time_to_market'] ?? null,
            'tags' => $ideaData['tags'] ?? [],
            'target_market' => $ideaData['target_market'] ?? null,
            'business_model' => $ideaData['business_model'] ?? null,
            'source_url' => $ideaData['source_url'] ?? null,
            'image_url' => $ideaData['image_url'] ?? null,
            'status' => 'approved' // Auto-approve synced ideas
        ];

        if ($existingIdea) {
            // Update existing idea
            $this->updateIdea($existingIdea['id'], $mappedData);
            return ['action' => 'updated', 'id' => $existingIdea['id']];
        } else {
            // Create new idea
            $newId = $this->createIdea($mappedData);
            return ['action' => 'imported', 'id' => $newId];
        }
    }

    /**
     * Find existing idea by external ID
     */
    private function findExistingIdea($externalId) {
        $sql = "SELECT id, updated_at FROM business_ideas WHERE external_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$externalId]);
        return $stmt->fetch();
    }

    /**
     * Create new idea
     */
    private function createIdea($data) {
        $sql = "INSERT INTO business_ideas (
            external_id, title, description, detailed_description,
            industry_id, country_id, revenue_daily, revenue_weekly,
            revenue_monthly, revenue_yearly, startup_cost, difficulty_level,
            time_to_market, tags, target_market, business_model,
            source_url, image_url, status, created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $data['external_id'],
            $data['title'],
            $data['description'],
            $data['detailed_description'],
            $data['industry_id'],
            $data['country_id'],
            $data['revenue_daily'],
            $data['revenue_weekly'],
            $data['revenue_monthly'],
            $data['revenue_yearly'],
            $data['startup_cost'],
            $data['difficulty_level'],
            $data['time_to_market'],
            json_encode($data['tags']),
            $data['target_market'],
            $data['business_model'],
            $data['source_url'],
            $data['image_url'],
            $data['status']
        ]);

        return $this->db->lastInsertId();
    }

    /**
     * Update existing idea
     */
    private function updateIdea($id, $data) {
        $sql = "UPDATE business_ideas SET 
            title = ?, description = ?, detailed_description = ?,
            industry_id = ?, country_id = ?, revenue_daily = ?, revenue_weekly = ?,
            revenue_monthly = ?, revenue_yearly = ?, startup_cost = ?, difficulty_level = ?,
            time_to_market = ?, tags = ?, target_market = ?, business_model = ?,
            source_url = ?, image_url = ?, updated_at = NOW()
            WHERE id = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['title'],
            $data['description'],
            $data['detailed_description'],
            $data['industry_id'],
            $data['country_id'],
            $data['revenue_daily'],
            $data['revenue_weekly'],
            $data['revenue_monthly'],
            $data['revenue_yearly'],
            $data['startup_cost'],
            $data['difficulty_level'],
            $data['time_to_market'],
            json_encode($data['tags']),
            $data['target_market'],
            $data['business_model'],
            $data['source_url'],
            $data['image_url'],
            $id
        ]);
    }

    /**
     * Map industry name to industry ID
     */
    private function mapIndustry($industryName) {
        static $industryMap = null;
        
        if ($industryMap === null) {
            $sql = "SELECT id, name, slug FROM industries WHERE is_active = 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $industries = $stmt->fetchAll();
            
            $industryMap = [];
            foreach ($industries as $industry) {
                $industryMap[strtolower($industry['name'])] = $industry['id'];
                $industryMap[$industry['slug']] = $industry['id'];
            }
        }

        $key = strtolower($industryName);
        
        // Direct match
        if (isset($industryMap[$key])) {
            return $industryMap[$key];
        }
        
        // Fuzzy matching
        foreach ($industryMap as $name => $id) {
            if (strpos($name, $key) !== false || strpos($key, $name) !== false) {
                return $id;
            }
        }
        
        // Default to Technology if no match found
        return $industryMap['technology'] ?? 1;
    }

    /**
     * Map country name/code to country ID
     */
    private function mapCountry($countryIdentifier) {
        static $countryMap = null;
        
        if ($countryMap === null) {
            $sql = "SELECT id, name, code FROM countries";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $countries = $stmt->fetchAll();
            
            $countryMap = [];
            foreach ($countries as $country) {
                $countryMap[strtolower($country['name'])] = $country['id'];
                $countryMap[strtolower($country['code'])] = $country['id'];
            }
        }

        $key = strtolower($countryIdentifier);
        
        // Direct match
        if (isset($countryMap[$key])) {
            return $countryMap[$key];
        }
        
        // Default to USA if no match found
        return $countryMap['usa'] ?? 1;
    }

    /**
     * Make HTTP request to API
     */
    private function makeAPIRequest($url, $method = 'GET', $params = [], $data = null) {
        $curl = curl_init();
        
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'User-Agent: GetThis.World/1.0'
        ];
        
        if ($this->apiKey) {
            $headers[] = 'Authorization: Bearer ' . $this->apiKey;
        }
        
        if ($method === 'GET' && !empty($params)) {
            $url .= '?' . http_build_query($params);
        }
        
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ]);
        
        if ($data && in_array($method, ['POST', 'PUT', 'PATCH'])) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);
        
        if ($error) {
            throw new Exception('CURL error: ' . $error);
        }
        
        if ($httpCode >= 400) {
            throw new Exception('API request failed with HTTP ' . $httpCode . ': ' . $response);
        }
        
        $decoded = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid JSON response: ' . json_last_error_msg());
        }
        
        return $decoded;
    }

    /**
     * Send idea data back to getthis.money (for collaboration updates)
     */
    public function sendCollaborationData($ideaId, $collaborationData) {
        try {
            $idea = $this->getIdeaById($ideaId);
            if (!$idea || !$idea['external_id']) {
                return false;
            }

            $url = $this->apiUrl . '/api/business-ideas/' . $idea['external_id'] . '/collaboration';
            $response = $this->makeAPIRequest($url, 'POST', [], $collaborationData);
            
            return $response['success'] ?? false;

        } catch (Exception $e) {
            error_log('Failed to send collaboration data: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get idea by ID
     */
    private function getIdeaById($id) {
        $sql = "SELECT * FROM business_ideas WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Sync collaboration statistics back to getthis.money
     */
    public function syncCollaborationStats() {
        try {
            $sql = "SELECT external_id, collaboration_count, interest_count, view_count 
                   FROM business_ideas 
                   WHERE external_id IS NOT NULL 
                   AND (collaboration_count > 0 OR interest_count > 0)";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $ideas = $stmt->fetchAll();

            $syncCount = 0;
            foreach ($ideas as $idea) {
                try {
                    $url = $this->apiUrl . '/api/business-ideas/' . $idea['external_id'] . '/stats';
                    $data = [
                        'global_collaboration_count' => $idea['collaboration_count'],
                        'global_interest_count' => $idea['interest_count'],
                        'global_view_count' => $idea['view_count']
                    ];
                    
                    $this->makeAPIRequest($url, 'PUT', [], $data);
                    $syncCount++;
                    
                } catch (Exception $e) {
                    // Log but don't fail entire sync
                    error_log('Failed to sync stats for idea ' . $idea['external_id'] . ': ' . $e->getMessage());
                }
            }

            return $syncCount;

        } catch (Exception $e) {
            error_log('Failed to sync collaboration stats: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Test API connection
     */
    public function testConnection() {
        try {
            $url = $this->apiUrl . '/api/health';
            $response = $this->makeAPIRequest($url, 'GET');
            
            return [
                'success' => true,
                'status' => $response['status'] ?? 'unknown',
                'message' => $response['message'] ?? 'Connection successful'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get sync statistics
     */
    public function getSyncStats() {
        try {
            $stats = [];

            // Total synced ideas
            $sql = "SELECT COUNT(*) as total FROM business_ideas WHERE external_id IS NOT NULL";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $stats['total_synced'] = $stmt->fetch()['total'];

            // Ideas synced today
            $sql = "SELECT COUNT(*) as today FROM business_ideas 
                   WHERE external_id IS NOT NULL 
                   AND DATE(created_at) = CURDATE()";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $stats['synced_today'] = $stmt->fetch()['today'];

            // Last sync time
            $sql = "SELECT MAX(updated_at) as last_sync FROM business_ideas 
                   WHERE external_id IS NOT NULL";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $stats['last_sync'] = $stmt->fetch()['last_sync'];

            // Total collaboration count
            $sql = "SELECT SUM(collaboration_count) as total_collabs FROM business_ideas 
                   WHERE external_id IS NOT NULL";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $stats['total_collaborations'] = $stmt->fetch()['total_collabs'] ?? 0;

            return $stats;

        } catch (Exception $e) {
            error_log('Failed to get sync stats: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Schedule automatic sync (to be called by cron job)
     */
    public function scheduledSync() {
        try {
            // Only sync if it's been at least 1 hour since last sync
            $lastSync = $this->getLastSyncTime();
            $oneHourAgo = date('Y-m-d H:i:s', strtotime('-1 hour'));
            
            if ($lastSync && $lastSync > $oneHourAgo) {
                return ['message' => 'Sync skipped - too recent', 'last_sync' => $lastSync];
            }

            // Perform sync
            $result = $this->syncIdeas(50); // Limit for scheduled sync
            
            // Also sync collaboration stats
            $statsResult = $this->syncCollaborationStats();
            $result['stats_synced'] = $statsResult;

            // Update last sync time
            $this->updateLastSyncTime();

            return $result;

        } catch (Exception $e) {
            error_log('Scheduled sync failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get last sync time
     */
    private function getLastSyncTime() {
        $sql = "SELECT MAX(updated_at) as last_sync FROM business_ideas WHERE external_id IS NOT NULL";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch();
        return $result['last_sync'] ?? null;
    }

    /**
     * Update last sync time marker
     */
    private function updateLastSyncTime() {
        // This could be stored in a settings table or simple file
        // For now, we'll use the ideas table's updated_at as proxy
        return true;
    }
}
?>
