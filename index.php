<?php
/**
 * GetThis.World - Global Idea Showcase & Collaboration Platform
 * Author: Ryan Coleman <coleman.ryan@gmail.com>
 * License: MIT
 * 
 * Main entry point for the global business ideas platform
 */

session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include configuration
require_once 'api/config/config.php';
require_once 'api/classes/Database.php';
require_once 'api/classes/IdeaManager.php';
require_once 'api/classes/UserManager.php';

// Initialize database connection
try {
    $database = new Database();
    $db = $database->getConnection();
    $ideaManager = new IdeaManager($db);
    $userManager = new UserManager($db);
} catch (Exception $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("Unable to connect to database. Please try again later.");
}

// Get current page
$page = $_GET['page'] ?? 'home';
$action = $_GET['action'] ?? '';

// Handle AJAX requests
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    
    switch ($_GET['ajax']) {
        case 'get_ideas':
            $country = $_GET['country'] ?? '';
            $industry = $_GET['industry'] ?? '';
            $trending = $_GET['trending'] ?? false;
            $limit = min((int)($_GET['limit'] ?? 12), 50);
            $offset = max((int)($_GET['offset'] ?? 0), 0);
            
            $ideas = $ideaManager->getIdeas($country, $industry, $trending, $limit, $offset);
            echo json_encode(['success' => true, 'data' => $ideas]);
            exit;
            
        case 'get_countries':
            $countries = $ideaManager->getCountries();
            echo json_encode(['success' => true, 'data' => $countries]);
            exit;
            
        case 'get_industries':
            $industries = $ideaManager->getIndustries();
            echo json_encode(['success' => true, 'data' => $industries]);
            exit;
            
        case 'get_trending':
            $trending = $ideaManager->getTrendingIdeas(10);
            echo json_encode(['success' => true, 'data' => $trending]);
            exit;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Unknown action']);
            exit;
    }
}

// Set page title based on current page
$pageTitle = 'GetThis.World - Global Business Ideas & Collaboration';
switch ($page) {
    case 'showcase':
        $pageTitle = 'Global Idea Showcase - GetThis.World';
        break;
    case 'collaborate':
        $pageTitle = 'Global Collaboration - GetThis.World';
        break;
    case 'about':
        $pageTitle = 'About Us - GetThis.World';
        break;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="Discover trending business ideas from around the world and connect with global entrepreneurs for collaboration opportunities.">
    <meta name="keywords" content="global business ideas, international collaboration, trending startups, worldwide entrepreneurs, cross-border business">
    <meta name="author" content="Ryan Coleman">
    
    <!-- Open Graph Tags -->
    <meta property="og:title" content="<?php echo htmlspecialchars($pageTitle); ?>">
    <meta property="og:description" content="Discover trending business ideas from around the world and connect with global entrepreneurs.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://getthis.world<?php echo $_SERVER['REQUEST_URI']; ?>">
    <meta property="og:image" content="https://getthis.world/assets/images/og-image.jpg">
    
    <!-- Twitter Card Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($pageTitle); ?>">
    <meta name="twitter:description" content="Discover trending business ideas from around the world and connect with global entrepreneurs.">
    <meta name="twitter:image" content="https://getthis.world/assets/images/twitter-image.jpg">
    
    <!-- Stylesheets -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/themes.css?v=<?php echo filemtime('assets/css/themes.css'); ?>">
    <link rel="stylesheet" href="assets/css/main.css?v=<?php echo filemtime('assets/css/main.css'); ?>">
    <link rel="stylesheet" href="assets/css/components.css?v=<?php echo filemtime('assets/css/components.css'); ?>">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="/assets/images/favicon.ico">
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/images/apple-touch-icon.png">
    
    <!-- Structured Data -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "WebSite",
        "name": "GetThis.World",
        "url": "https://getthis.world",
        "description": "Global platform for discovering trending business ideas and connecting entrepreneurs worldwide",
        "publisher": {
            "@type": "Organization",
            "name": "GetThis.World"
        }
    }
    </script>
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-900 via-indigo-900 to-purple-900">
    <!-- Navigation -->
    <nav class="fixed top-0 w-full z-50 bg-black/20 backdrop-blur-md border-b border-white/10">
        <div class="container mx-auto px-4">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center space-x-4">
                    <a href="/" class="text-2xl font-bold text-white">
                        🌍 GetThis.<span class="text-blue-400">World</span>
                    </a>
                </div>
                
                <div class="hidden md:flex items-center space-x-8">
                    <a href="/" class="text-gray-300 hover:text-white transition-colors">Home</a>
                    <a href="?page=showcase" class="text-gray-300 hover:text-white transition-colors">Showcase</a>
                    <a href="?page=collaborate" class="text-gray-300 hover:text-white transition-colors">Collaborate</a>
                    <a href="https://getthis.money" target="_blank" class="text-gray-300 hover:text-blue-400 transition-colors">Generate Ideas</a>
                </div>
                
                <div class="md:hidden">
                    <button id="mobile-menu-button" class="text-white">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Mobile Menu -->
        <div id="mobile-menu" class="md:hidden hidden bg-black/30 backdrop-blur-md">
            <div class="px-4 pt-2 pb-4 space-y-2">
                <a href="/" class="block text-gray-300 hover:text-white py-2">Home</a>
                <a href="?page=showcase" class="block text-gray-300 hover:text-white py-2">Showcase</a>
                <a href="?page=collaborate" class="block text-gray-300 hover:text-white py-2">Collaborate</a>
                <a href="https://getthis.money" target="_blank" class="block text-gray-300 hover:text-blue-400 py-2">Generate Ideas</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="pt-16">
        <?php
        // Route to appropriate page
        switch ($page) {
            case 'showcase':
                include 'templates/showcase.php';
                break;
            case 'collaborate':
                include 'templates/collaborate.php';
                break;
            case 'about':
                include 'templates/about.php';
                break;
            default:
                include 'templates/home.php';
                break;
        }
        ?>
    </main>

    <!-- Footer -->
    <footer class="bg-black/20 border-t border-white/10 mt-20">
        <div class="container mx-auto px-4 py-12">
            <div class="grid md:grid-cols-4 gap-8">
                <div class="col-span-2">
                    <h3 class="text-2xl font-bold text-white mb-4">🌍 GetThis.<span class="text-blue-400">World</span></h3>
                    <p class="text-gray-300 mb-4">
                        Connecting global entrepreneurs with trending business ideas from around the world. 
                        Collaborate, innovate, and build the future together.
                    </p>
                    <div class="flex space-x-4">
                        <a href="https://getthis.money" target="_blank" class="text-blue-400 hover:text-blue-300 transition-colors">
                            Generate Ideas →
                        </a>
                    </div>
                </div>
                
                <div>
                    <h4 class="font-semibold text-white mb-4">Platform</h4>
                    <ul class="space-y-2 text-gray-300">
                        <li><a href="/" class="hover:text-white transition-colors">Home</a></li>
                        <li><a href="?page=showcase" class="hover:text-white transition-colors">Global Showcase</a></li>
                        <li><a href="?page=collaborate" class="hover:text-white transition-colors">Collaboration</a></li>
                        <li><a href="?page=about" class="hover:text-white transition-colors">About</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="font-semibold text-white mb-4">Connect</h4>
                    <ul class="space-y-2 text-gray-300">
                        <li><a href="https://getthis.money" target="_blank" class="hover:text-white transition-colors">GetThis.Money</a></li>
                        <li><a href="mailto:hello@getthis.world" class="hover:text-white transition-colors">Contact</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="border-t border-white/10 mt-8 pt-8 text-center">
                <p class="text-gray-400 text-sm">
                    © <?php echo date('Y'); ?> GetThis.World - Global Business Ideas Platform. 
                    Built with ❤️ for global entrepreneurs.
                </p>
            </div>
        </div>
    </footer>

    <!-- JavaScript -->
    <script src="assets/js/main.js?v=<?php echo filemtime('assets/js/main.js'); ?>"></script>
    <script src="assets/js/showcase.js?v=<?php echo filemtime('assets/js/showcase.js'); ?>"></script>
    <script src="assets/js/theme-switcher.js?v=<?php echo filemtime('assets/js/theme-switcher.js'); ?>"></script>
    
    <!-- Analytics (Production Only) -->
    <?php if ($_SERVER['HTTP_HOST'] !== 'localhost' && !in_array($_SERVER['HTTP_HOST'], ['127.0.0.1', '::1'])): ?>
    <script>
        // Analytics code can be added here
        console.log('GetThis.World loaded successfully');
    </script>
    <?php endif; ?>
</body>
</html>
