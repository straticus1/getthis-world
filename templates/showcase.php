<?php
// Get parameters from URL
$selectedCountry = $_GET['country'] ?? '';
$selectedIndustry = $_GET['industry'] ?? '';
$showTrending = isset($_GET['trending']);
$searchQuery = $_GET['search'] ?? '';
$currentPage = max(1, (int)($_GET['p'] ?? 1));
$itemsPerPage = 12;
$offset = ($currentPage - 1) * $itemsPerPage;

// If showing a specific idea
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $idea = $ideaManager->getIdeaById($_GET['id']);
    if ($idea) {
        include 'showcase-detail.php';
        return;
    }
}

// Get filter options
$countries = $ideaManager->getCountries();
$industries = $ideaManager->getIndustries();

// Get ideas based on filters
$ideas = [];
if ($searchQuery) {
    $ideas = $ideaManager->searchIdeas($searchQuery, $itemsPerPage);
    $totalIdeas = count($ideas);
} else {
    $ideas = $ideaManager->getIdeas($selectedCountry, $selectedIndustry, $showTrending, $itemsPerPage, $offset);
    // For pagination, we'd need a count query - simplified for now
    $totalIdeas = count($ideas);
}

$collaborationStats = $userManager->getCollaborationStats();
?>

<!-- Hero Section -->
<section class="py-20">
    <div class="container mx-auto px-4">
        <div class="text-center mb-12">
            <h1 class="text-4xl md:text-6xl font-bold text-white mb-6">
                🌍 Global Idea <span class="gradient-text">Showcase</span>
            </h1>
            <p class="text-xl text-gray-300 max-w-3xl mx-auto">
                Discover trending business ideas from entrepreneurs around the world. 
                Filter by country, industry, or search for specific concepts.
            </p>
        </div>

        <!-- Search Bar -->
        <form class="search-container" data-search-form>
            <input type="search" name="search" class="search-input" 
                   placeholder="Search business ideas..." 
                   value="<?php echo htmlspecialchars($searchQuery); ?>">
            <div class="search-icon">🔍</div>
        </form>

        <!-- Stats Bar -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-12">
            <div class="glass-effect rounded-lg p-4 text-center">
                <div class="text-2xl font-bold text-blue-400"><?php echo number_format($totalIdeas); ?></div>
                <div class="text-gray-300 text-sm">Ideas Found</div>
            </div>
            <div class="glass-effect rounded-lg p-4 text-center">
                <div class="text-2xl font-bold text-green-400"><?php echo number_format(count($countries)); ?></div>
                <div class="text-gray-300 text-sm">Countries</div>
            </div>
            <div class="glass-effect rounded-lg p-4 text-center">
                <div class="text-2xl font-bold text-purple-400"><?php echo number_format($collaborationStats['active_entrepreneurs'] ?? 0); ?></div>
                <div class="text-gray-300 text-sm">Entrepreneurs</div>
            </div>
            <div class="glass-effect rounded-lg p-4 text-center">
                <div class="text-2xl font-bold text-pink-400"><?php echo number_format($collaborationStats['total_requests'] ?? 0); ?></div>
                <div class="text-gray-300 text-sm">Collaborations</div>
            </div>
        </div>
    </div>
</section>

<!-- Filters Section -->
<section class="py-8 bg-black/20">
    <div class="container mx-auto px-4">
        <form class="filter-container" data-filter-form method="GET">
            <input type="hidden" name="page" value="showcase">
            <?php if ($searchQuery): ?>
                <input type="hidden" name="search" value="<?php echo htmlspecialchars($searchQuery); ?>">
            <?php endif; ?>

            <div class="filter-group">
                <label class="filter-label">Country</label>
                <select name="country" class="filter-select">
                    <option value="">All Countries</option>
                    <?php foreach ($countries as $country): ?>
                        <option value="<?php echo htmlspecialchars($country['code']); ?>" 
                                <?php echo $selectedCountry === $country['code'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($country['flag_emoji'] . ' ' . $country['name']); ?>
                            (<?php echo $country['idea_count']; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label class="filter-label">Industry</label>
                <select name="industry" class="filter-select">
                    <option value="">All Industries</option>
                    <?php foreach ($industries as $industry): ?>
                        <option value="<?php echo htmlspecialchars($industry['slug']); ?>" 
                                <?php echo $selectedIndustry === $industry['slug'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($industry['name']); ?>
                            (<?php echo $industry['idea_count']; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label class="filter-label">Type</label>
                <select name="trending" class="filter-select">
                    <option value="">All Ideas</option>
                    <option value="1" <?php echo $showTrending ? 'selected' : ''; ?>>🔥 Trending Only</option>
                </select>
            </div>

            <div class="filter-group">
                <label class="filter-label">&nbsp;</label>
                <button type="submit" class="btn btn-primary">
                    Apply Filters
                </button>
            </div>
        </form>

        <?php if ($selectedCountry || $selectedIndustry || $showTrending || $searchQuery): ?>
        <div class="mt-4 flex flex-wrap gap-2">
            <span class="text-gray-300 text-sm">Active filters:</span>
            <?php if ($selectedCountry): ?>
                <span class="bg-blue-500/20 text-blue-300 px-3 py-1 rounded-full text-xs">
                    Country: <?php echo htmlspecialchars($selectedCountry); ?>
                </span>
            <?php endif; ?>
            <?php if ($selectedIndustry): ?>
                <span class="bg-purple-500/20 text-purple-300 px-3 py-1 rounded-full text-xs">
                    Industry: <?php echo htmlspecialchars($selectedIndustry); ?>
                </span>
            <?php endif; ?>
            <?php if ($showTrending): ?>
                <span class="bg-red-500/20 text-red-300 px-3 py-1 rounded-full text-xs">
                    🔥 Trending
                </span>
            <?php endif; ?>
            <?php if ($searchQuery): ?>
                <span class="bg-green-500/20 text-green-300 px-3 py-1 rounded-full text-xs">
                    Search: "<?php echo htmlspecialchars($searchQuery); ?>"
                </span>
            <?php endif; ?>
            <a href="?page=showcase" class="bg-gray-500/20 text-gray-300 px-3 py-1 rounded-full text-xs hover:bg-gray-500/30">
                Clear all
            </a>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Ideas Grid -->
<section class="py-16">
    <div class="container mx-auto px-4">
        <?php if (empty($ideas)): ?>
            <div class="text-center py-16">
                <div class="text-6xl mb-4">🌍</div>
                <h3 class="text-2xl font-bold text-white mb-4">No Ideas Found</h3>
                <p class="text-gray-300 mb-8">
                    <?php if ($searchQuery): ?>
                        No ideas match your search for "<?php echo htmlspecialchars($searchQuery); ?>". 
                        Try adjusting your search terms.
                    <?php else: ?>
                        No ideas match your current filters. Try adjusting your filters or browse all ideas.
                    <?php endif; ?>
                </p>
                <a href="?page=showcase" class="btn btn-primary">
                    Browse All Ideas
                </a>
            </div>
        <?php else: ?>
            <div class="grid md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
                <?php foreach ($ideas as $idea): ?>
                    <div class="idea-card <?php echo $idea['is_featured'] ? 'idea-card-featured' : ''; ?>" 
                         data-idea-card data-idea-id="<?php echo $idea['id']; ?>">
                        
                        <!-- Header with country and trending badge -->
                        <div class="flex items-center justify-between mb-4">
                            <div class="country-flag">
                                <span class="flag"><?php echo htmlspecialchars($idea['flag_emoji']); ?></span>
                                <div>
                                    <div class="text-sm font-medium text-white"><?php echo htmlspecialchars($idea['country_name']); ?></div>
                                    <div class="text-xs text-gray-400"><?php echo htmlspecialchars($idea['country_code']); ?></div>
                                </div>
                            </div>
                            <?php if ($idea['is_trending']): ?>
                                <div class="trending-badge"><?php echo $idea['trending_score']; ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Industry Tag -->
                        <div class="mb-4">
                            <div class="industry-tag" style="background-color: <?php echo htmlspecialchars($idea['industry_color']); ?>20; border-color: <?php echo htmlspecialchars($idea['industry_color']); ?>40;">
                                <i class="<?php echo htmlspecialchars($idea['industry_icon']); ?>"></i>
                                <?php echo htmlspecialchars($idea['industry_name']); ?>
                            </div>
                        </div>

                        <!-- Title and Description -->
                        <h3 class="text-lg font-semibold text-white mb-3 line-clamp-2">
                            <?php echo htmlspecialchars($idea['title']); ?>
                        </h3>
                        <p class="text-gray-300 text-sm mb-4 line-clamp-3">
                            <?php echo htmlspecialchars($idea['description']); ?>
                        </p>

                        <!-- Revenue Display -->
                        <?php if ($idea['revenue_yearly_formatted']): ?>
                            <div class="revenue-display mb-4">
                                <div class="revenue-main"><?php echo $idea['revenue_yearly_formatted']; ?></div>
                                <div class="revenue-period">Annual Revenue</div>
                            </div>
                        <?php endif; ?>

                        <!-- Tags -->
                        <?php if (!empty($idea['tags'])): ?>
                            <div class="flex flex-wrap gap-2 mb-4">
                                <?php foreach (array_slice($idea['tags'], 0, 3) as $tag): ?>
                                    <span class="bg-white/10 text-white px-2 py-1 rounded text-xs">
                                        <?php echo htmlspecialchars($tag); ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Metrics Bar -->
                        <div class="metrics-bar mb-4">
                            <div class="metric-item">
                                <span class="icon">👀</span>
                                <span><?php echo number_format($idea['view_count']); ?></span>
                            </div>
                            <div class="metric-item">
                                <span class="icon">❤️</span>
                                <span class="interest-count"><?php echo number_format($idea['interest_count']); ?></span>
                            </div>
                            <div class="metric-item">
                                <span class="icon">🤝</span>
                                <span><?php echo number_format($idea['collaboration_count']); ?></span>
                            </div>
                            <div class="metric-item">
                                <span class="icon">📅</span>
                                <span><?php echo date('M j', strtotime($idea['created_at'])); ?></span>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex gap-2">
                            <button class="btn btn-primary flex-1 text-sm" 
                                    data-interest-btn data-idea-id="<?php echo $idea['id']; ?>">
                                ❤️ Interest
                            </button>
                            <button class="btn btn-secondary flex-1 text-sm" 
                                    data-collaborate-btn data-idea-id="<?php echo $idea['id']; ?>">
                                🤝 Collaborate
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Load More Button (simplified pagination) -->
            <?php if (count($ideas) === $itemsPerPage): ?>
                <div class="text-center mt-12">
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['p' => $currentPage + 1])); ?>" 
                       class="btn btn-secondary">
                        Load More Ideas
                    </a>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<!-- Call to Action -->
<section class="py-20 bg-gradient-to-r from-purple-600/20 to-blue-600/20">
    <div class="container mx-auto px-4 text-center">
        <h2 class="text-3xl font-bold text-white mb-4">Don't See Your Perfect Idea?</h2>
        <p class="text-xl text-gray-300 max-w-2xl mx-auto mb-8">
            Generate a custom business idea tailored to your preferences and location using our AI-powered idea generator.
        </p>
        
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="https://getthis.money" target="_blank" class="btn btn-primary">
                🚀 Generate Custom Idea
            </a>
            <a href="?page=collaborate" class="btn btn-secondary">
                🤝 Find Collaborators
            </a>
        </div>
    </div>
</section>

<style>
/* Additional styles for showcase page */
.idea-card {
    cursor: pointer;
}

.idea-card:hover {
    cursor: pointer;
}

.idea-card button {
    cursor: pointer;
    pointer-events: auto;
}

.loading {
    opacity: 0.7;
    pointer-events: none;
}

.interested {
    background-color: #22c55e !important;
}

.search-input:focus + .search-icon {
    color: #3b82f6;
}
</style>
