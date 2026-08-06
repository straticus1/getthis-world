<?php
// Get statistics for hero section
$stats = $ideaManager->getStatistics();
$featuredIdeas = $ideaManager->getFeaturedIdeas(6);
$trendingIdeas = $ideaManager->getTrendingIdeas(8);
$recentActivity = $userManager->getRecentActivity(5);
?>

<!-- Hero Section -->
<section class="relative min-h-screen flex items-center justify-center overflow-hidden">
    <div class="relative z-10 text-center px-4 max-w-6xl mx-auto">
        <div class="mb-8">
            <div class="inline-flex items-center px-4 py-2 rounded-lg border border-white/10 bg-white/5 text-blue-200 text-sm font-semibold mb-6">
                Companion library for GetThis.Money
            </div>
            <h1 class="text-5xl md:text-7xl font-bold text-white mb-6 leading-tight">
                Browse business<br>
                <span class="gradient-text">reports worth testing</span>
            </h1>
            <p class="text-xl md:text-2xl text-gray-300 max-w-3xl mx-auto mb-8">
                GetThis.World is the public layer: feasibility reports, validation signals,
                and collaborator interest from ideas created on GetThis.Money.
            </p>
        </div>

        <!-- Statistics -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-12">
            <div class="glass-effect rounded-lg p-6 text-center">
                <div class="text-3xl font-bold text-blue-400 mb-2"><?php echo number_format($stats['total_ideas']); ?></div>
                <div class="text-gray-300 text-sm">Reports</div>
            </div>
            <div class="glass-effect rounded-lg p-6 text-center">
                <div class="text-3xl font-bold text-green-400 mb-2"><?php echo number_format($stats['total_countries']); ?></div>
                <div class="text-gray-300 text-sm">Countries</div>
            </div>
            <div class="glass-effect rounded-lg p-6 text-center">
                <div class="text-3xl font-bold text-purple-400 mb-2"><?php echo number_format($stats['total_interests']); ?></div>
                <div class="text-gray-300 text-sm">Signals</div>
            </div>
            <div class="glass-effect rounded-lg p-6 text-center">
                <div class="text-3xl font-bold text-pink-400 mb-2"><?php echo number_format($stats['trending_count']); ?></div>
                <div class="text-gray-300 text-sm">Trending Now</div>
            </div>
        </div>

        <!-- CTA Buttons -->
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="?page=showcase" class="bg-gradient-to-r from-blue-500 to-purple-600 text-white py-4 px-8 rounded-lg font-semibold hover:from-blue-600 hover:to-purple-700 transition-all duration-200 transform hover:scale-105">
                Browse Reports
            </a>
            <a href="?page=collaborate" class="bg-gradient-to-r from-green-500 to-blue-500 text-white py-4 px-8 rounded-lg font-semibold hover:from-green-600 hover:to-blue-600 transition-all duration-200 transform hover:scale-105">
                Find Collaborators
            </a>
            <a href="https://getthis.money" target="_blank" class="border border-white/20 text-white py-4 px-8 rounded-lg font-semibold hover:bg-white/10 transition-all duration-200 transform hover:scale-105">
                Take the Quiz
            </a>
        </div>
    </div>

    <!-- Scroll Indicator -->
    <div class="absolute bottom-8 left-1/2 transform -translate-x-1/2 text-white animate-bounce">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path>
        </svg>
    </div>
</section>

<!-- Featured Ideas Section -->
<?php if (!empty($featuredIdeas)): ?>
<section class="py-20 bg-black/20">
    <div class="container mx-auto px-4">
        <div class="text-center mb-16">
            <h2 class="text-4xl font-bold text-white mb-4">Featured Feasibility Reports</h2>
            <p class="text-xl text-gray-300 max-w-2xl mx-auto">
                Practical opportunities with buyer, budget, and validation context attached
            </p>
        </div>

        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php foreach ($featuredIdeas as $idea): ?>
            <div class="glass-effect rounded-xl p-6 hover:bg-white/10 transition-all duration-300 transform hover:scale-105">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center space-x-3">
                        <div>
                            <div class="text-sm text-gray-300"><?php echo htmlspecialchars($idea['country_name']); ?></div>
                            <div class="text-xs text-gray-400"><?php echo htmlspecialchars($idea['industry_name']); ?></div>
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-semibold text-green-400"><?php echo $idea['revenue_yearly_formatted']; ?>/yr range</div>
                        <div class="text-xs text-gray-400"><?php echo $idea['trending_score']; ?> trending</div>
                    </div>
                </div>

                <h3 class="text-xl font-semibold text-white mb-3"><?php echo htmlspecialchars($idea['title']); ?></h3>
                <p class="text-gray-300 mb-4 line-clamp-3"><?php echo htmlspecialchars($idea['description']); ?></p>

                <div class="flex items-center justify-between text-sm text-gray-400">
                    <div class="flex items-center space-x-4">
                        <span>Views <?php echo number_format($idea['view_count']); ?></span>
                        <span>Interest <?php echo number_format($idea['interest_count']); ?></span>
                        <span>Collabs <?php echo number_format($idea['collaboration_count']); ?></span>
                    </div>
                    <a href="?page=showcase&id=<?php echo $idea['id']; ?>" class="text-blue-400 hover:text-blue-300 font-medium">
                        Learn More →
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center mt-12">
            <a href="?page=showcase" class="bg-gradient-to-r from-purple-500 to-pink-600 text-white py-3 px-8 rounded-lg font-semibold hover:from-purple-600 hover:to-pink-700 transition-all duration-200 transform hover:scale-105">
                View All Reports
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Trending Section -->
<?php if (!empty($trendingIdeas)): ?>
<section class="py-20">
    <div class="container mx-auto px-4">
        <div class="text-center mb-16">
            <h2 class="text-4xl font-bold text-white mb-4">Trending Signals</h2>
            <p class="text-xl text-gray-300 max-w-2xl mx-auto">
                Reports attracting views, interest, and collaboration requests
            </p>
        </div>

        <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php foreach ($trendingIdeas as $idea): ?>
            <div class="glass-effect rounded-lg p-6 hover:bg-white/10 transition-all duration-300">
                <div class="flex items-center justify-between mb-3">
                    <div class="bg-red-500/20 text-red-300 px-2 py-1 rounded text-xs font-semibold">
                        Signal <?php echo $idea['trending_score']; ?>
                    </div>
                </div>

                <h3 class="text-lg font-semibold text-white mb-2"><?php echo htmlspecialchars($idea['title']); ?></h3>
                <p class="text-gray-300 text-sm mb-3 line-clamp-2"><?php echo htmlspecialchars($idea['description']); ?></p>

                <div class="flex items-center justify-between text-xs text-gray-400">
                    <span><?php echo htmlspecialchars($idea['industry_name']); ?></span>
                    <span><?php echo $idea['revenue_yearly_formatted']; ?></span>
                </div>

                <div class="mt-3 pt-3 border-t border-white/10 flex items-center justify-between text-xs text-gray-400">
                    <div class="flex space-x-2">
                        <span>Views <?php echo number_format($idea['view_count']); ?></span>
                        <span>Interest <?php echo number_format($idea['interest_count']); ?></span>
                    </div>
                    <a href="?page=showcase&id=<?php echo $idea['id']; ?>" class="text-blue-400 hover:text-blue-300">
                        View →
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Collaboration Activity -->
<?php if (!empty($recentActivity)): ?>
<section class="py-20 bg-black/20">
    <div class="container mx-auto px-4">
        <div class="text-center mb-16">
            <h2 class="text-4xl font-bold text-white mb-4">Collaboration Activity</h2>
            <p class="text-xl text-gray-300 max-w-2xl mx-auto">
                Recent requests around reports people want to validate or build
            </p>
        </div>

        <div class="max-w-4xl mx-auto space-y-4">
            <?php foreach ($recentActivity as $activity): ?>
            <div class="glass-effect rounded-lg p-4 flex items-center space-x-4">
                <div class="flex-shrink-0">
                    <?php if ($activity['requester_avatar']): ?>
                        <img src="<?php echo htmlspecialchars($activity['requester_avatar']); ?>" alt="" class="w-12 h-12 rounded-full">
                    <?php else: ?>
                        <div class="w-12 h-12 rounded-full bg-gradient-to-r from-blue-500 to-purple-500 flex items-center justify-center text-white font-semibold">
                            <?php echo strtoupper(substr($activity['requester_name'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="flex-grow">
                    <div class="flex items-center space-x-2 mb-1">
                        <span class="font-semibold text-white"><?php echo htmlspecialchars($activity['requester_name']); ?></span>
                        <span class="text-gray-400 text-sm">looking for</span>
                        <span class="bg-blue-500/20 text-blue-300 px-2 py-1 rounded text-xs font-semibold">
                            <?php echo ucfirst($activity['collaboration_type']); ?>
                        </span>
                    </div>
                    <div class="text-gray-300 text-sm">
                        for "<a href="?page=showcase&id=<?php echo $activity['idea_id']; ?>" class="text-blue-400 hover:text-blue-300"><?php echo htmlspecialchars($activity['idea_title']); ?></a>"
                    </div>
                </div>
                <div class="flex-shrink-0 text-gray-400 text-xs">
                    <?php echo date('M j', strtotime($activity['created_at'])); ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center mt-12">
            <a href="?page=collaborate" class="bg-gradient-to-r from-green-500 to-blue-500 text-white py-3 px-8 rounded-lg font-semibold hover:from-green-600 hover:to-blue-600 transition-all duration-200 transform hover:scale-105">
                View Collaboration Requests
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- How It Works -->
<section class="py-20">
    <div class="container mx-auto px-4">
        <div class="text-center mb-16">
            <h2 class="text-4xl font-bold text-white mb-4">How It Works</h2>
            <p class="text-xl text-gray-300 max-w-2xl mx-auto">
                From quiz result to public signal in three steps
            </p>
        </div>

        <div class="grid md:grid-cols-3 gap-8 max-w-5xl mx-auto">
            <div class="text-center">
                <div class="w-20 h-20 mx-auto mb-6 border border-blue-400/40 bg-blue-400/10 flex items-center justify-center text-xl font-bold text-blue-200">
                    1
                </div>
                <h3 class="text-xl font-semibold text-white mb-4">1. Browse Reports</h3>
                <p class="text-gray-300">
                    Review feasibility reports by country, industry, buyer type, and validation activity.
                </p>
            </div>

            <div class="text-center">
                <div class="w-20 h-20 mx-auto mb-6 border border-green-400/40 bg-green-400/10 flex items-center justify-center text-xl font-bold text-green-200">
                    2
                </div>
                <h3 class="text-xl font-semibold text-white mb-4">2. Compare Signals</h3>
                <p class="text-gray-300">
                    Look at views, interest, collaboration requests, and the assumptions each report still needs to prove.
                </p>
            </div>

            <div class="text-center">
                <div class="w-20 h-20 mx-auto mb-6 border border-purple-400/40 bg-purple-400/10 flex items-center justify-center text-xl font-bold text-purple-200">
                    3
                </div>
                <h3 class="text-xl font-semibold text-white mb-4">3. Validate Together</h3>
                <p class="text-gray-300">
                    Contact operators, advisors, or collaborators when a report has a concrete next test.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-20 bg-gradient-to-r from-blue-600/20 to-purple-600/20">
    <div class="container mx-auto px-4 text-center">
        <h2 class="text-4xl font-bold text-white mb-4">Need a report of your own?</h2>
        <p class="text-xl text-gray-300 max-w-2xl mx-auto mb-8">
            Take the short quiz on GetThis.Money, then use GetThis.World to compare signals and find collaborators.
        </p>
        
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="https://getthis.money" target="_blank" class="bg-gradient-to-r from-blue-500 to-purple-600 text-white py-4 px-8 rounded-lg font-semibold hover:from-blue-600 hover:to-purple-700 transition-all duration-200 transform hover:scale-105">
                Take the Quiz
            </a>
            <a href="?page=showcase" class="border border-white/20 text-white py-4 px-8 rounded-lg font-semibold hover:bg-white/10 transition-all duration-200 transform hover:scale-105">
                Browse Reports
            </a>
        </div>
    </div>
</section>
