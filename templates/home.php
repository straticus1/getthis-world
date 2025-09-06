<?php
// Get statistics for hero section
$stats = $ideaManager->getStatistics();
$featuredIdeas = $ideaManager->getFeaturedIdeas(6);
$trendingIdeas = $ideaManager->getTrendingIdeas(8);
$recentActivity = $userManager->getRecentActivity(5);
?>

<!-- Hero Section -->
<section class="relative min-h-screen flex items-center justify-center overflow-hidden">
    <!-- Animated Background -->
    <div class="absolute inset-0 opacity-20">
        <div class="absolute top-20 left-10 w-72 h-72 bg-blue-500 rounded-full mix-blend-multiply filter blur-xl opacity-70 animate-blob"></div>
        <div class="absolute top-40 right-10 w-72 h-72 bg-purple-500 rounded-full mix-blend-multiply filter blur-xl opacity-70 animate-blob animation-delay-2000"></div>
        <div class="absolute -bottom-8 left-20 w-72 h-72 bg-pink-500 rounded-full mix-blend-multiply filter blur-xl opacity-70 animate-blob animation-delay-4000"></div>
    </div>

    <div class="relative z-10 text-center px-4 max-w-6xl mx-auto">
        <div class="mb-8">
            <h1 class="text-5xl md:text-7xl font-bold text-white mb-6 leading-tight">
                Discover Ideas<br>
                <span class="gradient-text">From Around the</span><br>
                <span class="text-6xl md:text-8xl">🌍</span>
            </h1>
            <p class="text-xl md:text-2xl text-gray-300 max-w-3xl mx-auto mb-8">
                Explore trending business ideas from global entrepreneurs. 
                Connect with co-founders worldwide and build the future together.
            </p>
        </div>

        <!-- Statistics -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-12">
            <div class="glass-effect rounded-lg p-6 text-center">
                <div class="text-3xl font-bold text-blue-400 mb-2"><?php echo number_format($stats['total_ideas']); ?></div>
                <div class="text-gray-300 text-sm">Global Ideas</div>
            </div>
            <div class="glass-effect rounded-lg p-6 text-center">
                <div class="text-3xl font-bold text-green-400 mb-2"><?php echo number_format($stats['total_countries']); ?></div>
                <div class="text-gray-300 text-sm">Countries</div>
            </div>
            <div class="glass-effect rounded-lg p-6 text-center">
                <div class="text-3xl font-bold text-purple-400 mb-2"><?php echo number_format($stats['total_interests']); ?></div>
                <div class="text-gray-300 text-sm">Interests</div>
            </div>
            <div class="glass-effect rounded-lg p-6 text-center">
                <div class="text-3xl font-bold text-pink-400 mb-2"><?php echo number_format($stats['trending_count']); ?></div>
                <div class="text-gray-300 text-sm">Trending Now</div>
            </div>
        </div>

        <!-- CTA Buttons -->
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="?page=showcase" class="bg-gradient-to-r from-blue-500 to-purple-600 text-white py-4 px-8 rounded-lg font-semibold hover:from-blue-600 hover:to-purple-700 transition-all duration-200 transform hover:scale-105">
                Explore Ideas
            </a>
            <a href="?page=collaborate" class="bg-gradient-to-r from-green-500 to-blue-500 text-white py-4 px-8 rounded-lg font-semibold hover:from-green-600 hover:to-blue-600 transition-all duration-200 transform hover:scale-105">
                Find Co-founders
            </a>
            <a href="https://getthis.money" target="_blank" class="border border-white/20 text-white py-4 px-8 rounded-lg font-semibold hover:bg-white/10 transition-all duration-200 transform hover:scale-105">
                Generate New Ideas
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
            <h2 class="text-4xl font-bold text-white mb-4">🌟 Featured Global Ideas</h2>
            <p class="text-xl text-gray-300 max-w-2xl mx-auto">
                Hand-picked business opportunities from around the world that are making waves
            </p>
        </div>

        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php foreach ($featuredIdeas as $idea): ?>
            <div class="glass-effect rounded-xl p-6 hover:bg-white/10 transition-all duration-300 transform hover:scale-105">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center space-x-3">
                        <span class="text-2xl"><?php echo htmlspecialchars($idea['flag_emoji']); ?></span>
                        <div>
                            <div class="text-sm text-gray-300"><?php echo htmlspecialchars($idea['country_name']); ?></div>
                            <div class="text-xs text-gray-400"><?php echo htmlspecialchars($idea['industry_name']); ?></div>
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-semibold text-green-400"><?php echo $idea['revenue_yearly_formatted']; ?>/year</div>
                        <div class="text-xs text-gray-400"><?php echo $idea['trending_score']; ?> trending</div>
                    </div>
                </div>

                <h3 class="text-xl font-semibold text-white mb-3"><?php echo htmlspecialchars($idea['title']); ?></h3>
                <p class="text-gray-300 mb-4 line-clamp-3"><?php echo htmlspecialchars($idea['description']); ?></p>

                <div class="flex items-center justify-between text-sm text-gray-400">
                    <div class="flex items-center space-x-4">
                        <span>👀 <?php echo number_format($idea['view_count']); ?></span>
                        <span>❤️ <?php echo number_format($idea['interest_count']); ?></span>
                        <span>🤝 <?php echo number_format($idea['collaboration_count']); ?></span>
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
                View All Ideas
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
            <h2 class="text-4xl font-bold text-white mb-4">🔥 Trending Worldwide</h2>
            <p class="text-xl text-gray-300 max-w-2xl mx-auto">
                Ideas that are capturing global attention and attracting collaborators
            </p>
        </div>

        <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php foreach ($trendingIdeas as $idea): ?>
            <div class="glass-effect rounded-lg p-6 hover:bg-white/10 transition-all duration-300">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-lg"><?php echo htmlspecialchars($idea['flag_emoji']); ?></span>
                    <div class="bg-red-500/20 text-red-300 px-2 py-1 rounded text-xs font-semibold">
                        🔥 <?php echo $idea['trending_score']; ?>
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
                        <span>👀 <?php echo number_format($idea['view_count']); ?></span>
                        <span>❤️ <?php echo number_format($idea['interest_count']); ?></span>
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
            <h2 class="text-4xl font-bold text-white mb-4">🤝 Global Collaboration</h2>
            <p class="text-xl text-gray-300 max-w-2xl mx-auto">
                Recent collaboration requests from entrepreneurs around the world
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
                        <span class="text-gray-300"><?php echo htmlspecialchars($activity['flag_emoji']); ?></span>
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
                Start Collaborating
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
                Connecting global entrepreneurs in three simple steps
            </p>
        </div>

        <div class="grid md:grid-cols-3 gap-8 max-w-5xl mx-auto">
            <div class="text-center">
                <div class="w-20 h-20 mx-auto mb-6 bg-gradient-to-r from-blue-500 to-purple-500 rounded-full flex items-center justify-center text-3xl">
                    🔍
                </div>
                <h3 class="text-xl font-semibold text-white mb-4">1. Discover Ideas</h3>
                <p class="text-gray-300">
                    Browse trending business ideas from entrepreneurs worldwide. Filter by country, industry, or trending status.
                </p>
            </div>

            <div class="text-center">
                <div class="w-20 h-20 mx-auto mb-6 bg-gradient-to-r from-green-500 to-blue-500 rounded-full flex items-center justify-center text-3xl">
                    🤝
                </div>
                <h3 class="text-xl font-semibold text-white mb-4">2. Connect Globally</h3>
                <p class="text-gray-300">
                    Find potential co-founders, partners, or collaborators from around the world who share your vision.
                </p>
            </div>

            <div class="text-center">
                <div class="w-20 h-20 mx-auto mb-6 bg-gradient-to-r from-purple-500 to-pink-500 rounded-full flex items-center justify-center text-3xl">
                    🚀
                </div>
                <h3 class="text-xl font-semibold text-white mb-4">3. Build Together</h3>
                <p class="text-gray-300">
                    Collaborate across borders to turn great ideas into successful businesses with global reach.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-20 bg-gradient-to-r from-blue-600/20 to-purple-600/20">
    <div class="container mx-auto px-4 text-center">
        <h2 class="text-4xl font-bold text-white mb-4">Ready to Go Global?</h2>
        <p class="text-xl text-gray-300 max-w-2xl mx-auto mb-8">
            Join thousands of entrepreneurs building the future together. Your next co-founder might be on the other side of the world.
        </p>
        
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="https://getthis.money" target="_blank" class="bg-gradient-to-r from-blue-500 to-purple-600 text-white py-4 px-8 rounded-lg font-semibold hover:from-blue-600 hover:to-purple-700 transition-all duration-200 transform hover:scale-105">
                Generate Your Idea
            </a>
            <a href="?page=showcase" class="border border-white/20 text-white py-4 px-8 rounded-lg font-semibold hover:bg-white/10 transition-all duration-200 transform hover:scale-105">
                Browse Ideas
            </a>
        </div>
    </div>
</section>
