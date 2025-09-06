<?php
// Get collaboration data
$entrepreneurs = $userManager->getEntrepreneurs('', [], 12, 0);
$recentActivity = $userManager->getRecentActivity(10);
$collaborationStats = $userManager->getCollaborationStats();
$countries = $ideaManager->getCountries();
?>

<!-- Hero Section -->
<section class="py-20">
    <div class="container mx-auto px-4">
        <div class="text-center mb-16">
            <h1 class="text-4xl md:text-6xl font-bold text-white mb-6">
                🤝 Global <span class="gradient-text">Collaboration</span>
            </h1>
            <p class="text-xl md:text-2xl text-gray-300 max-w-3xl mx-auto">
                Connect with entrepreneurs worldwide. Find co-founders, partners, investors, 
                and advisors to bring your business ideas to life.
            </p>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-16">
            <div class="glass-effect rounded-lg p-6 text-center">
                <div class="text-3xl font-bold text-blue-400 mb-2"><?php echo number_format($collaborationStats['active_entrepreneurs'] ?? 0); ?></div>
                <div class="text-gray-300 text-sm">Active Entrepreneurs</div>
            </div>
            <div class="glass-effect rounded-lg p-6 text-center">
                <div class="text-3xl font-bold text-green-400 mb-2"><?php echo number_format($collaborationStats['total_requests'] ?? 0); ?></div>
                <div class="text-gray-300 text-sm">Collaboration Requests</div>
            </div>
            <div class="glass-effect rounded-lg p-6 text-center">
                <div class="text-3xl font-bold text-purple-400 mb-2"><?php echo number_format(count($countries)); ?></div>
                <div class="text-gray-300 text-sm">Countries</div>
            </div>
            <div class="glass-effect rounded-lg p-6 text-center">
                <div class="text-3xl font-bold text-pink-400 mb-2"><?php echo number_format($collaborationStats['accepted_requests'] ?? 0); ?></div>
                <div class="text-gray-300 text-sm">Successful Matches</div>
            </div>
        </div>
    </div>
</section>

<!-- Entrepreneurs Section -->
<section class="py-16 bg-black/20">
    <div class="container mx-auto px-4">
        <div class="text-center mb-12">
            <h2 class="text-3xl font-bold text-white mb-4">Meet Global Entrepreneurs</h2>
            <p class="text-xl text-gray-300 max-w-2xl mx-auto">
                Connect with talented entrepreneurs from around the world who are ready to collaborate
            </p>
        </div>

        <?php if (!empty($entrepreneurs)): ?>
            <div class="grid md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php foreach ($entrepreneurs as $entrepreneur): ?>
                    <div class="glass-effect rounded-lg p-6 text-center hover:bg-white/10 transition-all duration-300">
                        <div class="user-avatar mx-auto mb-4">
                            <?php if ($entrepreneur['avatar_url']): ?>
                                <img src="<?php echo htmlspecialchars($entrepreneur['avatar_url']); ?>" 
                                     alt="<?php echo htmlspecialchars($entrepreneur['name']); ?>">
                            <?php else: ?>
                                <?php echo strtoupper(substr($entrepreneur['name'], 0, 1)); ?>
                            <?php endif; ?>
                        </div>

                        <h3 class="text-lg font-semibold text-white mb-2">
                            <?php echo htmlspecialchars($entrepreneur['name']); ?>
                        </h3>

                        <?php if ($entrepreneur['title']): ?>
                            <p class="text-blue-400 text-sm mb-3">
                                <?php echo htmlspecialchars($entrepreneur['title']); ?>
                            </p>
                        <?php endif; ?>

                        <div class="flex items-center justify-center mb-3">
                            <?php if ($entrepreneur['flag_emoji']): ?>
                                <span class="text-lg mr-2"><?php echo $entrepreneur['flag_emoji']; ?></span>
                            <?php endif; ?>
                            <span class="text-gray-300 text-sm">
                                <?php echo htmlspecialchars($entrepreneur['country_name'] ?? 'Global'); ?>
                            </span>
                        </div>

                        <?php if ($entrepreneur['bio']): ?>
                            <p class="text-gray-300 text-sm mb-4 line-clamp-3">
                                <?php echo htmlspecialchars($entrepreneur['bio']); ?>
                            </p>
                        <?php endif; ?>

                        <?php if (!empty($entrepreneur['skills'])): ?>
                            <div class="flex flex-wrap gap-1 mb-4 justify-center">
                                <?php foreach (array_slice($entrepreneur['skills'], 0, 3) as $skill): ?>
                                    <span class="bg-blue-500/20 text-blue-300 px-2 py-1 rounded text-xs">
                                        <?php echo htmlspecialchars($skill); ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="text-xs text-gray-400 mb-4">
                            <?php echo $entrepreneur['successful_collaborations']; ?> successful collaborations
                        </div>

                        <button class="btn btn-primary w-full text-sm">
                            Connect
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="text-center mt-12">
                <a href="?page=collaborate&view=all" class="btn btn-secondary">
                    View All Entrepreneurs
                </a>
            </div>
        <?php else: ?>
            <div class="text-center py-16">
                <div class="text-6xl mb-4">🌍</div>
                <h3 class="text-2xl font-bold text-white mb-4">Be the First!</h3>
                <p class="text-gray-300 mb-8">
                    No entrepreneurs have joined yet. Be the first to create a profile and start connecting globally.
                </p>
                <button class="btn btn-primary">
                    Create Your Profile
                </button>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Recent Activity -->
<?php if (!empty($recentActivity)): ?>
<section class="py-16">
    <div class="container mx-auto px-4">
        <div class="text-center mb-12">
            <h2 class="text-3xl font-bold text-white mb-4">🌐 Recent Global Activity</h2>
            <p class="text-xl text-gray-300 max-w-2xl mx-auto">
                See what's happening in the global entrepreneurship community
            </p>
        </div>

        <div class="max-w-4xl mx-auto space-y-4">
            <?php foreach ($recentActivity as $activity): ?>
                <div class="glass-effect rounded-lg p-6 flex items-center space-x-4">
                    <div class="user-avatar user-avatar-sm">
                        <?php if ($activity['requester_avatar']): ?>
                            <img src="<?php echo htmlspecialchars($activity['requester_avatar']); ?>" 
                                 alt="<?php echo htmlspecialchars($activity['requester_name']); ?>">
                        <?php else: ?>
                            <?php echo strtoupper(substr($activity['requester_name'], 0, 1)); ?>
                        <?php endif; ?>
                    </div>

                    <div class="flex-grow">
                        <div class="flex items-center space-x-2 mb-2">
                            <span class="font-semibold text-white">
                                <?php echo htmlspecialchars($activity['requester_name']); ?>
                            </span>
                            <span class="text-lg"><?php echo htmlspecialchars($activity['flag_emoji']); ?></span>
                            <span class="text-gray-400 text-sm">is looking for a</span>
                            <span class="collaboration-type">
                                <?php echo ucfirst($activity['collaboration_type']); ?>
                            </span>
                        </div>
                        
                        <div class="text-gray-300 text-sm">
                            for the idea: "<a href="?page=showcase&id=<?php echo $activity['idea_id']; ?>" 
                                            class="text-blue-400 hover:text-blue-300">
                                <?php echo htmlspecialchars($activity['idea_title']); ?>
                            </a>"
                        </div>
                        
                        <?php if ($activity['requester_title']): ?>
                            <div class="text-gray-400 text-xs mt-1">
                                <?php echo htmlspecialchars($activity['requester_title']); ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="flex-shrink-0 text-gray-400 text-xs">
                        <?php echo date('M j, Y', strtotime($activity['created_at'])); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- How It Works -->
<section class="py-20 bg-black/20">
    <div class="container mx-auto px-4">
        <div class="text-center mb-16">
            <h2 class="text-4xl font-bold text-white mb-4">How Global Collaboration Works</h2>
            <p class="text-xl text-gray-300 max-w-2xl mx-auto">
                Connect with entrepreneurs in three simple steps
            </p>
        </div>

        <div class="grid md:grid-cols-3 gap-8 max-w-5xl mx-auto">
            <div class="text-center">
                <div class="w-20 h-20 mx-auto mb-6 bg-gradient-to-r from-blue-500 to-purple-500 rounded-full flex items-center justify-center text-3xl">
                    👤
                </div>
                <h3 class="text-xl font-semibold text-white mb-4">1. Create Your Profile</h3>
                <p class="text-gray-300">
                    Showcase your skills, experience, and interests. Let other entrepreneurs know what you bring to the table.
                </p>
            </div>

            <div class="text-center">
                <div class="w-20 h-20 mx-auto mb-6 bg-gradient-to-r from-green-500 to-blue-500 rounded-full flex items-center justify-center text-3xl">
                    🔍
                </div>
                <h3 class="text-xl font-semibold text-white mb-4">2. Find Your Match</h3>
                <p class="text-gray-300">
                    Browse business ideas and entrepreneur profiles. Send collaboration requests for projects that excite you.
                </p>
            </div>

            <div class="text-center">
                <div class="w-20 h-20 mx-auto mb-6 bg-gradient-to-r from-purple-500 to-pink-500 rounded-full flex items-center justify-center text-3xl">
                    🚀
                </div>
                <h3 class="text-xl font-semibold text-white mb-4">3. Build Together</h3>
                <p class="text-gray-300">
                    Connect directly with matched entrepreneurs and start building your business idea together, across borders.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Collaboration Types -->
<section class="py-16">
    <div class="container mx-auto px-4">
        <div class="text-center mb-12">
            <h2 class="text-3xl font-bold text-white mb-4">Types of Collaboration</h2>
            <p class="text-xl text-gray-300 max-w-2xl mx-auto">
                Different ways to collaborate and build together
            </p>
        </div>

        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6 max-w-5xl mx-auto">
            <div class="glass-effect rounded-lg p-6 text-center">
                <div class="text-3xl mb-4">👑</div>
                <h3 class="text-lg font-semibold text-white mb-3">Co-founder</h3>
                <p class="text-gray-300 text-sm">
                    Partner with equal ownership and shared responsibility for building the business from the ground up.
                </p>
            </div>

            <div class="glass-effect rounded-lg p-6 text-center">
                <div class="text-3xl mb-4">🤝</div>
                <h3 class="text-lg font-semibold text-white mb-3">Business Partner</h3>
                <p class="text-gray-300 text-sm">
                    Collaborate as strategic partners with complementary skills or resources.
                </p>
            </div>

            <div class="glass-effect rounded-lg p-6 text-center">
                <div class="text-3xl mb-4">💰</div>
                <h3 class="text-lg font-semibold text-white mb-3">Investor</h3>
                <p class="text-gray-300 text-sm">
                    Provide funding and expertise to help promising ideas reach their potential.
                </p>
            </div>

            <div class="glass-effect rounded-lg p-6 text-center">
                <div class="text-3xl mb-4">🧠</div>
                <h3 class="text-lg font-semibold text-white mb-3">Advisor</h3>
                <p class="text-gray-300 text-sm">
                    Share your expertise and guide entrepreneurs with industry knowledge and connections.
                </p>
            </div>

            <div class="glass-effect rounded-lg p-6 text-center">
                <div class="text-3xl mb-4">👨‍💼</div>
                <h3 class="text-lg font-semibold text-white mb-3">Team Member</h3>
                <p class="text-gray-300 text-sm">
                    Join as an employee or key team member to help execute the business vision.
                </p>
            </div>

            <div class="glass-effect rounded-lg p-6 text-center">
                <div class="text-3xl mb-4">🛠️</div>
                <h3 class="text-lg font-semibold text-white mb-3">Freelancer</h3>
                <p class="text-gray-300 text-sm">
                    Contribute specific skills or services on a project basis to help ideas come to life.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-20 bg-gradient-to-r from-green-600/20 to-blue-600/20">
    <div class="container mx-auto px-4 text-center">
        <h2 class="text-4xl font-bold text-white mb-4">Ready to Go Global?</h2>
        <p class="text-xl text-gray-300 max-w-2xl mx-auto mb-8">
            Join our global community of entrepreneurs. Whether you're looking for co-founders, 
            partners, or just want to connect with like-minded people worldwide.
        </p>
        
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <button class="btn btn-primary">
                🌍 Create Profile
            </button>
            <a href="?page=showcase" class="btn btn-secondary">
                💡 Browse Ideas
            </a>
        </div>
    </div>
</section>
