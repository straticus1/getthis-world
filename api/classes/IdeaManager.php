<?php
/**
 * IdeaManager Class - Manages business ideas and related operations
 * Author: Ryan Coleman <coleman.ryan@gmail.com>
 */

class IdeaManager {
    private $db;

    public function __construct($database) {
        $this->db = $database;
    }

    /**
     * Get ideas with filters and pagination
     */
    public function getIdeas($country = '', $industry = '', $trending = false, $limit = 12, $offset = 0) {
        try {
            $sql = "SELECT 
                        bi.id,
                        bi.title,
                        bi.description,
                        bi.revenue_yearly,
                        bi.revenue_monthly,
                        bi.difficulty_level,
                        bi.trending_score,
                        bi.view_count,
                        bi.interest_count,
                        bi.collaboration_count,
                        bi.tags,
                        bi.is_trending,
                        bi.is_featured,
                        bi.created_at,
                        c.name as country_name,
                        c.flag_emoji,
                        c.code as country_code,
                        i.name as industry_name,
                        i.color as industry_color,
                        i.icon as industry_icon
                    FROM business_ideas bi
                    JOIN countries c ON bi.country_id = c.id
                    JOIN industries i ON bi.industry_id = i.id
                    WHERE bi.status = 'approved'";

            $params = [];

            // Filter by country
            if (!empty($country)) {
                $sql .= " AND (c.code = ? OR c.name LIKE ?)";
                $params[] = $country;
                $params[] = '%' . $country . '%';
            }

            // Filter by industry
            if (!empty($industry)) {
                $sql .= " AND (i.slug = ? OR i.name LIKE ?)";
                $params[] = $industry;
                $params[] = '%' . $industry . '%';
            }

            // Filter by trending
            if ($trending) {
                $sql .= " AND bi.is_trending = 1";
            }

            // Order by trending score and creation date
            $sql .= " ORDER BY bi.is_featured DESC, bi.trending_score DESC, bi.created_at DESC";
            
            // Add pagination
            $sql .= " LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $ideas = $stmt->fetchAll();

            // Process tags JSON
            foreach ($ideas as &$idea) {
                $idea['tags'] = json_decode($idea['tags'], true) ?: [];
                $idea['revenue_yearly_formatted'] = $this->formatCurrency($idea['revenue_yearly']);
                $idea['revenue_monthly_formatted'] = $this->formatCurrency($idea['revenue_monthly']);
            }

            return $ideas;

        } catch (Exception $e) {
            error_log("Error in getIdeas: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get trending ideas
     */
    public function getTrendingIdeas($limit = 10) {
        return $this->getIdeas('', '', true, $limit, 0);
    }

    /**
     * Get featured ideas
     */
    public function getFeaturedIdeas($limit = 6) {
        try {
            $sql = "SELECT 
                        bi.id,
                        bi.title,
                        bi.description,
                        bi.revenue_yearly,
                        bi.trending_score,
                        bi.view_count,
                        bi.interest_count,
                        bi.collaboration_count,
                        c.name as country_name,
                        c.flag_emoji,
                        i.name as industry_name,
                        i.color as industry_color,
                        i.icon as industry_icon
                    FROM business_ideas bi
                    JOIN countries c ON bi.country_id = c.id
                    JOIN industries i ON bi.industry_id = i.id
                    WHERE bi.status = 'approved' AND bi.is_featured = 1
                    AND (bi.featured_until IS NULL OR bi.featured_until > NOW())
                    ORDER BY bi.trending_score DESC, bi.created_at DESC
                    LIMIT ?";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([$limit]);
            $ideas = $stmt->fetchAll();

            foreach ($ideas as &$idea) {
                $idea['revenue_yearly_formatted'] = $this->formatCurrency($idea['revenue_yearly']);
            }

            return $ideas;

        } catch (Exception $e) {
            error_log("Error in getFeaturedIdeas: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get single idea by ID
     */
    public function getIdeaById($id) {
        try {
            $sql = "SELECT 
                        bi.*,
                        c.name as country_name,
                        c.flag_emoji,
                        c.code as country_code,
                        c.currency_code,
                        i.name as industry_name,
                        i.color as industry_color,
                        i.icon as industry_icon,
                        i.description as industry_description
                    FROM business_ideas bi
                    JOIN countries c ON bi.country_id = c.id
                    JOIN industries i ON bi.industry_id = i.id
                    WHERE bi.id = ? AND bi.status = 'approved'";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);
            $idea = $stmt->fetch();

            if ($idea) {
                $idea['tags'] = json_decode($idea['tags'], true) ?: [];
                $idea['revenue_daily_formatted'] = $this->formatCurrency($idea['revenue_daily']);
                $idea['revenue_weekly_formatted'] = $this->formatCurrency($idea['revenue_weekly']);
                $idea['revenue_monthly_formatted'] = $this->formatCurrency($idea['revenue_monthly']);
                $idea['revenue_yearly_formatted'] = $this->formatCurrency($idea['revenue_yearly']);
                $idea['startup_cost_formatted'] = $this->formatCurrency($idea['startup_cost']);

                // Increment view count
                $this->incrementViewCount($id);
            }

            return $idea;

        } catch (Exception $e) {
            error_log("Error in getIdeaById: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get countries with idea counts
     */
    public function getCountries() {
        try {
            $sql = "SELECT 
                        c.id,
                        c.code,
                        c.name,
                        c.flag_emoji,
                        c.continent,
                        COUNT(bi.id) as idea_count
                    FROM countries c
                    LEFT JOIN business_ideas bi ON c.id = bi.country_id AND bi.status = 'approved'
                    GROUP BY c.id, c.code, c.name, c.flag_emoji, c.continent
                    HAVING idea_count > 0
                    ORDER BY idea_count DESC, c.name ASC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll();

        } catch (Exception $e) {
            error_log("Error in getCountries: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get industries with idea counts
     */
    public function getIndustries() {
        try {
            $sql = "SELECT 
                        i.id,
                        i.name,
                        i.slug,
                        i.icon,
                        i.color,
                        i.description,
                        COUNT(bi.id) as idea_count
                    FROM industries i
                    LEFT JOIN business_ideas bi ON i.id = bi.industry_id AND bi.status = 'approved'
                    WHERE i.is_active = 1
                    GROUP BY i.id, i.name, i.slug, i.icon, i.color, i.description
                    HAVING idea_count > 0
                    ORDER BY idea_count DESC, i.sort_order ASC, i.name ASC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll();

        } catch (Exception $e) {
            error_log("Error in getIndustries: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Record interest in an idea
     */
    public function recordInterest($ideaId, $userId = null, $ipAddress = null) {
        try {
            // Check if already interested
            if ($userId) {
                $checkSql = "SELECT id FROM idea_interests WHERE business_idea_id = ? AND user_id = ?";
                $stmt = $this->db->prepare($checkSql);
                $stmt->execute([$ideaId, $userId]);
                if ($stmt->fetch()) {
                    return false; // Already interested
                }
            } elseif ($ipAddress) {
                $checkSql = "SELECT id FROM idea_interests WHERE business_idea_id = ? AND ip_address = ? AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)";
                $stmt = $this->db->prepare($checkSql);
                $stmt->execute([$ideaId, $ipAddress]);
                if ($stmt->fetch()) {
                    return false; // Already interested within 24 hours
                }
            }

            // Record interest
            $insertSql = "INSERT INTO idea_interests (business_idea_id, user_id, ip_address, user_agent, created_at) 
                         VALUES (?, ?, ?, ?, NOW())";
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            $stmt = $this->db->prepare($insertSql);
            $stmt->execute([$ideaId, $userId, $ipAddress, $userAgent]);

            // Update interest count
            $updateSql = "UPDATE business_ideas SET interest_count = interest_count + 1 WHERE id = ?";
            $stmt = $this->db->prepare($updateSql);
            $stmt->execute([$ideaId]);

            return true;

        } catch (Exception $e) {
            error_log("Error in recordInterest: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Increment view count
     */
    private function incrementViewCount($ideaId) {
        try {
            $sql = "UPDATE business_ideas SET view_count = view_count + 1 WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$ideaId]);
        } catch (Exception $e) {
            error_log("Error incrementing view count: " . $e->getMessage());
        }
    }

    /**
     * Update trending scores (run periodically)
     */
    public function updateTrendingScores() {
        try {
            $sql = "UPDATE business_ideas 
                    SET trending_score = LEAST(100, 
                        (view_count * 0.3) + 
                        (interest_count * 2.0) + 
                        (collaboration_count * 5.0) +
                        (CASE 
                            WHEN created_at > DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 20 
                            WHEN created_at > DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 10 
                            ELSE 0 
                        END)
                    )
                    WHERE status = 'approved'";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute();

            // Update trending status
            $trendingSql = "UPDATE business_ideas 
                           SET is_trending = (trending_score >= 50)
                           WHERE status = 'approved'";
            $stmt = $this->db->prepare($trendingSql);
            $stmt->execute();

            // Record trending history
            $historySql = "INSERT INTO trending_history (business_idea_id, trending_score, view_count, interest_count, collaboration_count)
                          SELECT id, trending_score, view_count, interest_count, collaboration_count
                          FROM business_ideas 
                          WHERE status = 'approved' AND trending_score > 0";
            $stmt = $this->db->prepare($historySql);
            $stmt->execute();

            return true;

        } catch (Exception $e) {
            error_log("Error in updateTrendingScores: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Search ideas
     */
    public function searchIdeas($query, $limit = 20) {
        try {
            $sql = "SELECT 
                        bi.id,
                        bi.title,
                        bi.description,
                        bi.revenue_yearly,
                        bi.trending_score,
                        bi.interest_count,
                        c.name as country_name,
                        c.flag_emoji,
                        i.name as industry_name,
                        i.color as industry_color,
                        MATCH(bi.title, bi.description) AGAINST(? IN NATURAL LANGUAGE MODE) as relevance
                    FROM business_ideas bi
                    JOIN countries c ON bi.country_id = c.id
                    JOIN industries i ON bi.industry_id = i.id
                    WHERE bi.status = 'approved'
                    AND MATCH(bi.title, bi.description) AGAINST(? IN NATURAL LANGUAGE MODE)
                    ORDER BY relevance DESC, bi.trending_score DESC
                    LIMIT ?";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([$query, $query, $limit]);
            $results = $stmt->fetchAll();

            foreach ($results as &$result) {
                $result['revenue_yearly_formatted'] = $this->formatCurrency($result['revenue_yearly']);
            }

            return $results;

        } catch (Exception $e) {
            error_log("Error in searchIdeas: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get statistics
     */
    public function getStatistics() {
        try {
            $stats = [];

            // Total ideas
            $sql = "SELECT COUNT(*) as total FROM business_ideas WHERE status = 'approved'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $stats['total_ideas'] = $stmt->fetch()['total'];

            // Total countries
            $sql = "SELECT COUNT(DISTINCT country_id) as total FROM business_ideas WHERE status = 'approved'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $stats['total_countries'] = $stmt->fetch()['total'];

            // Total industries
            $sql = "SELECT COUNT(DISTINCT industry_id) as total FROM business_ideas WHERE status = 'approved'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $stats['total_industries'] = $stmt->fetch()['total'];

            // Total interests
            $sql = "SELECT SUM(interest_count) as total FROM business_ideas WHERE status = 'approved'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $stats['total_interests'] = $stmt->fetch()['total'] ?: 0;

            // Trending ideas count
            $sql = "SELECT COUNT(*) as total FROM business_ideas WHERE status = 'approved' AND is_trending = 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $stats['trending_count'] = $stmt->fetch()['total'];

            return $stats;

        } catch (Exception $e) {
            error_log("Error in getStatistics: " . $e->getMessage());
            return [
                'total_ideas' => 0,
                'total_countries' => 0,
                'total_industries' => 0,
                'total_interests' => 0,
                'trending_count' => 0
            ];
        }
    }

    /**
     * Format currency for display
     */
    private function formatCurrency($amount, $currency = 'USD') {
        if ($amount === null || $amount == 0) {
            return null;
        }

        $formatted = number_format($amount, 0);
        
        if ($amount >= 1000000000) {
            return '$' . number_format($amount / 1000000000, 1) . 'B';
        } elseif ($amount >= 1000000) {
            return '$' . number_format($amount / 1000000, 1) . 'M';
        } elseif ($amount >= 1000) {
            return '$' . number_format($amount / 1000, 0) . 'K';
        } else {
            return '$' . $formatted;
        }
    }

    /**
     * Add a new business idea (for API integration)
     */
    public function addIdea($data) {
        try {
            $sql = "INSERT INTO business_ideas (
                        external_id, title, description, detailed_description,
                        industry_id, country_id, revenue_daily, revenue_weekly,
                        revenue_monthly, revenue_yearly, startup_cost, difficulty_level,
                        time_to_market, tags, target_market, business_model,
                        source_url, image_url, status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([
                $data['external_id'] ?? null,
                $data['title'],
                $data['description'],
                $data['detailed_description'] ?? null,
                $data['industry_id'],
                $data['country_id'],
                $data['revenue_daily'] ?? null,
                $data['revenue_weekly'] ?? null,
                $data['revenue_monthly'] ?? null,
                $data['revenue_yearly'] ?? null,
                $data['startup_cost'] ?? null,
                $data['difficulty_level'] ?? 'intermediate',
                $data['time_to_market'] ?? null,
                json_encode($data['tags'] ?? []),
                $data['target_market'] ?? null,
                $data['business_model'] ?? null,
                $data['source_url'] ?? null,
                $data['image_url'] ?? null,
                $data['status'] ?? 'pending'
            ]);

            return $result ? $this->db->lastInsertId() : false;

        } catch (Exception $e) {
            error_log("Error in addIdea: " . $e->getMessage());
            return false;
        }
    }
}
?>
