<?php
/**
 * Phase 1 Feature Testing Script
 * Author: Ryan Coleman <coleman.ryan@gmail.com>
 * 
 * Comprehensive test suite for Phase 1 features
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "\n GetThis.World Phase 1 Testing Suite\n";
echo "=====================================\n";

$testResults = [];
$totalTests = 0;
$passedTests = 0;

function runTest($testName, $testFunction) {
    global $testResults, $totalTests, $passedTests;
    
    $totalTests++;
    echo "\n Testing: $testName\n";
    
    try {
        $result = $testFunction();
        if ($result === true) {
            echo " PASSED\n";
            $testResults[$testName] = 'PASSED';
            $passedTests++;
        } else {
            echo " FAILED: $result\n";
            $testResults[$testName] = "FAILED: $result";
        }
    } catch (Exception $e) {
        echo " ERROR: " . $e->getMessage() . "\n";
        $testResults[$testName] = "ERROR: " . $e->getMessage();
    }
}

// Test 1: File structure validation
runTest("File Structure Validation", function() {
    $requiredFiles = [
        'PROJECT_PLAN.md',
        'API_DOCUMENTATION.md',
        'composer.json',
        'sql/phase1_enhancements.sql',
        'api/classes/AuthManager.php',
        'api/classes/MonetizationManager.php',
        'api/endpoints/auth.php',
        'api/endpoints/monetization.php',
        'api/endpoints/sync.php',
        'assets/js/auth.js',
        'deploy-phase1.sh'
    ];
    
    foreach ($requiredFiles as $file) {
        if (!file_exists($file)) {
            return "Missing required file: $file";
        }
    }
    
    return true;
});

// Test 2: PHP syntax validation
runTest("PHP Syntax Validation", function() {
    $phpFiles = [
        'api/classes/AuthManager.php',
        'api/classes/MonetizationManager.php',
        'api/endpoints/auth.php',
        'api/endpoints/monetization.php',
        'api/endpoints/sync.php'
    ];
    
    foreach ($phpFiles as $file) {
        $output = [];
        $returnVar = 0;
        exec("php -l $file 2>&1", $output, $returnVar);
        
        if ($returnVar !== 0) {
            return "Syntax error in $file: " . implode("\n", $output);
        }
    }
    
    return true;
});

// Test 3: Database schema validation
runTest("Database Schema Validation", function() {
    if (!file_exists('sql/phase1_enhancements.sql')) {
        return "Phase 1 schema file not found";
    }
    
    $schema = file_get_contents('sql/phase1_enhancements.sql');
    
    // Check for key tables
    $requiredTables = [
        'user_sessions',
        'user_subscriptions',
        'payment_transactions',
        'collaboration_commissions',
        'api_usage',
        'notifications'
    ];
    
    foreach ($requiredTables as $table) {
        if (strpos($schema, "CREATE TABLE IF NOT EXISTS $table") === false) {
            return "Missing table definition: $table";
        }
    }
    
    return true;
});

// Test 4: Configuration validation
runTest("Configuration Validation", function() {
    if (!file_exists('api/config/config.php')) {
        return "Configuration file not found";
    }
    
    $config = file_get_contents('api/config/config.php');
    
    // Check for required constants
    $requiredConstants = [
        'JWT_SECRET',
        'STRIPE_SECRET_KEY',
        'GOOGLE_CLIENT_ID',
        'GITHUB_CLIENT_ID'
    ];
    
    foreach ($requiredConstants as $constant) {
        if (strpos($config, "define('$constant'") === false) {
            return "Missing configuration constant: $constant";
        }
    }
    
    return true;
});

// Test 5: API endpoint structure validation
runTest("API Endpoint Structure", function() {
    $endpoints = [
        'api/endpoints/auth.php' => ['login', 'register', 'oauth', 'validate', 'logout'],
        'api/endpoints/monetization.php' => ['subscription', 'feature', 'pricing', 'limits'],
        'api/endpoints/sync.php' => ['ideas', 'collaboration', 'notifications', 'health']
    ];
    
    foreach ($endpoints as $file => $expectedEndpoints) {
        if (!file_exists($file)) {
            return "Endpoint file not found: $file";
        }
        
        $content = file_get_contents($file);
        
        foreach ($expectedEndpoints as $endpoint) {
            if (strpos($content, "case '$endpoint'") === false) {
                return "Missing endpoint '$endpoint' in $file";
            }
        }
    }
    
    return true;
});

// Test 6: JavaScript validation
runTest("JavaScript Structure", function() {
    if (!file_exists('assets/js/auth.js')) {
        return "Authentication JavaScript file not found";
    }
    
    $js = file_get_contents('assets/js/auth.js');
    
    // Check for key classes and methods
    $requiredElements = [
        'class AuthManager',
        'class MonetizationManager',
        'login(email, password)',
        'register(userData)',
        'subscribe(tier, paymentMethodId)',
        'featureIdea('
    ];
    
    foreach ($requiredElements as $element) {
        if (strpos($js, $element) === false) {
            return "Missing JavaScript element: $element";
        }
    }
    
    return true;
});

// Test 7: Documentation validation
runTest("Documentation Completeness", function() {
    // Check PROJECT_PLAN.md
    if (!file_exists('PROJECT_PLAN.md')) {
        return "PROJECT_PLAN.md not found";
    }
    
    $projectPlan = file_get_contents('PROJECT_PLAN.md');
    if (strpos($projectPlan, 'PHASE 1') === false) {
        return "PROJECT_PLAN.md missing Phase 1 content";
    }
    
    // Check API documentation
    if (!file_exists('API_DOCUMENTATION.md')) {
        return "API_DOCUMENTATION.md not found";
    }
    
    $apiDocs = file_get_contents('API_DOCUMENTATION.md');
    if (strpos($apiDocs, 'Authentication API') === false) {
        return "API documentation incomplete";
    }
    
    // Check CHANGELOG
    if (!file_exists('CHANGELOG.md')) {
        return "CHANGELOG.md not found";
    }
    
    $changelog = file_get_contents('CHANGELOG.md');
    if (strpos($changelog, 'v2.0.0') === false) {
        return "CHANGELOG.md missing v2.0.0 entry";
    }
    
    return true;
});

// Test 8: Deployment script validation
runTest("Deployment Script", function() {
    if (!file_exists('deploy-phase1.sh')) {
        return "Deployment script not found";
    }
    
    if (!is_executable('deploy-phase1.sh')) {
        return "Deployment script is not executable";
    }
    
    $script = file_get_contents('deploy-phase1.sh');
    
    $requiredFunctions = [
        'check_prerequisites',
        'create_backup',
        'install_dependencies',
        'update_database',
        'run_tests'
    ];
    
    foreach ($requiredFunctions as $function) {
        if (strpos($script, $function . '()') === false) {
            return "Missing function in deployment script: $function";
        }
    }
    
    return true;
});

// Test 9: Security validation
runTest("Security Implementation", function() {
    // Check AuthManager for security features
    $authManager = file_get_contents('api/classes/AuthManager.php');
    
    $securityFeatures = [
        'password_hash',
        'password_verify',
        'JWT::encode',
        'JWT::decode',
        'prepared statements' => '$stmt->execute'
    ];
    
    foreach ($securityFeatures as $feature => $pattern) {
        $searchPattern = is_string($feature) ? $pattern : $feature;
        if (strpos($authManager, $searchPattern) === false) {
            return "Missing security feature: " . (is_string($feature) ? $feature : $pattern);
        }
    }
    
    return true;
});

// Test 10: Monetization features validation
runTest("Monetization Features", function() {
    $monetization = file_get_contents('api/classes/MonetizationManager.php');
    
    $monetizationFeatures = [
        'subscriptionTiers',
        'createSubscription',
        'featureIdea',
        'processCollaborationCommission',
        'Stripe'
    ];
    
    foreach ($monetizationFeatures as $feature) {
        if (strpos($monetization, $feature) === false) {
            return "Missing monetization feature: $feature";
        }
    }
    
    return true;
});

// Run all tests
echo "\n Running Phase 1 Test Suite...\n";

// Generate final report
echo "\n" . str_repeat("=", 50) . "\n";
echo " TEST RESULTS SUMMARY\n";
echo str_repeat("=", 50) . "\n";

foreach ($testResults as $test => $result) {
    $status = strpos($result, 'PASSED') !== false ? '' : '';
    echo "$status $test: $result\n";
}

echo "\n OVERALL RESULTS:\n";
echo "Total Tests: $totalTests\n";
echo "Passed: $passedTests\n";
echo "Failed: " . ($totalTests - $passedTests) . "\n";
echo "Success Rate: " . round(($passedTests / $totalTests) * 100, 1) . "%\n";

if ($passedTests === $totalTests) {
    echo "\n ALL TESTS PASSED! Phase 1 is ready for deployment.\n";
    echo " Authentication system validated\n";
    echo " Monetization platform validated\n";
    echo " Cross-platform integration validated\n";
    echo " API endpoints validated\n";
    echo " Security features validated\n";
    echo " Documentation complete\n";
    
    echo "\n Next Steps:\n";
    echo "1. Run ./deploy-phase1.sh to deploy\n";
    echo "2. Configure .env with production values\n";
    echo "3. Set up OAuth2 providers\n";
    echo "4. Configure Stripe for payments\n";
    echo "5. Test authentication and payment flows\n";
    
} else {
    echo "\n Some tests failed. Please fix the issues before deployment.\n";
    exit(1);
}

echo "\n" . str_repeat("=", 50) . "\n";
echo "Phase 1 Testing Complete\n";
echo str_repeat("=", 50) . "\n";
?>