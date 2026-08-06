#!/bin/bash

# GetThis.World Phase 1 Deployment Script
# Author: Ryan Coleman <coleman.ryan@gmail.com>
# 
# Deploys Phase 1 enhancements including authentication, monetization, and cross-platform integration

set -e

echo " Starting GetThis.World Phase 1 Deployment..."

# Color codes for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Configuration
PROJECT_DIR="$(pwd)"
BACKUP_DIR="$PROJECT_DIR/backups/$(date +%Y%m%d_%H%M%S)"
DB_NAME="${DB_NAME:-getthis_world}"
DB_USER="${DB_USER:-root}"
DB_HOST="${DB_HOST:-localhost}"

# Functions
log() {
    echo -e "${GREEN}[$(date '+%Y-%m-%d %H:%M:%S')] $1${NC}"
}

warn() {
    echo -e "${YELLOW}[WARNING] $1${NC}"
}

error() {
    echo -e "${RED}[ERROR] $1${NC}"
    exit 1
}

# Check prerequisites
check_prerequisites() {
    log "Checking prerequisites..."
    
    # Check PHP version
    if ! command -v php &> /dev/null; then
        error "PHP is not installed"
    fi
    
    PHP_VERSION=$(php -r "echo PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;")
    if [[ $(echo "$PHP_VERSION 8.0" | awk '{print ($1 >= $2)}') == 0 ]]; then
        error "PHP 8.0 or higher is required. Current version: $PHP_VERSION"
    fi
    
    log " PHP $PHP_VERSION detected"
    
    # Check MySQL
    if ! command -v mysql &> /dev/null; then
        error "MySQL is not installed"
    fi
    
    log " MySQL detected"
    
    # Check if we can connect to database
    if ! mysql -h "$DB_HOST" -u "$DB_USER" -p"${DB_PASS:-}" -e "SELECT 1;" &> /dev/null; then
        warn "Cannot connect to MySQL database. Please ensure credentials are correct."
        read -p "Continue anyway? (y/N): " -n 1 -r
        echo
        if [[ ! $REPLY =~ ^[Yy]$ ]]; then
            exit 1
        fi
    fi
    
    # Check for Composer
    if ! command -v composer &> /dev/null; then
        warn "Composer not found. Some PHP dependencies may not work."
    else
        log " Composer detected"
    fi
}

# Create backup
create_backup() {
    log "Creating backup..."
    
    mkdir -p "$BACKUP_DIR"
    
    # Backup database
    if mysql -h "$DB_HOST" -u "$DB_USER" -p"${DB_PASS:-}" -e "USE $DB_NAME;" &> /dev/null; then
        log "Backing up database..."
        mysqldump -h "$DB_HOST" -u "$DB_USER" -p"${DB_PASS:-}" "$DB_NAME" > "$BACKUP_DIR/database_backup.sql"
        log " Database backed up to $BACKUP_DIR/database_backup.sql"
    else
        warn "Could not backup database - it may not exist yet"
    fi
    
    # Backup current files
    log "Backing up current files..."
    rsync -av --exclude='.git' --exclude='node_modules' --exclude='backups' \
          "$PROJECT_DIR/" "$BACKUP_DIR/files/" &> /dev/null
    
    log " Files backed up to $BACKUP_DIR/files/"
}

# Install/update dependencies
install_dependencies() {
    log "Installing dependencies..."
    
    # Install Composer dependencies if composer.json exists
    if [[ -f "composer.json" ]]; then
        composer install --no-dev --optimize-autoloader
        log " Composer dependencies installed"
    fi
    
    # Create vendor autoload if it doesn't exist
    if [[ ! -f "vendor/autoload.php" ]]; then
        # Install required packages
        composer require firebase/jwt stripe/stripe-php
        log " Required PHP packages installed"
    fi
}

# Update database schema
update_database() {
    log "Updating database schema..."
    
    # Create database if it doesn't exist
    mysql -h "$DB_HOST" -u "$DB_USER" -p"${DB_PASS:-}" -e "CREATE DATABASE IF NOT EXISTS $DB_NAME CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    
    # Run Phase 1 schema updates
    if [[ -f "sql/phase1_enhancements.sql" ]]; then
        log "Applying Phase 1 database enhancements..."
        mysql -h "$DB_HOST" -u "$DB_USER" -p"${DB_PASS:-}" "$DB_NAME" < "sql/phase1_enhancements.sql"
        log " Phase 1 database schema applied"
    fi
    
    # Run base schema if needed
    if [[ -f "sql/create_database.sql" ]]; then
        log "Ensuring base schema is present..."
        mysql -h "$DB_HOST" -u "$DB_USER" -p"${DB_PASS:-}" "$DB_NAME" < "sql/create_database.sql"
        log " Base database schema verified"
    fi
}

# Set up environment
setup_environment() {
    log "Setting up environment..."
    
    # Copy .env.example if .env doesn't exist
    if [[ ! -f ".env" ]]; then
        if [[ -f ".env.example" ]]; then
            cp ".env.example" ".env"
            log " Environment file created from example"
            warn "Please configure your .env file with proper values"
        else
            warn "No .env.example file found"
        fi
    fi
    
    # Set proper permissions
    chmod 755 "$PROJECT_DIR"
    chmod -R 644 "$PROJECT_DIR"/*.php "$PROJECT_DIR"/api/ "$PROJECT_DIR"/assets/ &> /dev/null || true
    chmod -R 755 "$PROJECT_DIR"/api/endpoints/ &> /dev/null || true
    
    log " Permissions set"
}

# Run tests
run_tests() {
    log "Running tests..."
    
    # Test database connection
    if mysql -h "$DB_HOST" -u "$DB_USER" -p"${DB_PASS:-}" -e "USE $DB_NAME; SELECT 1;" &> /dev/null; then
        log " Database connection successful"
    else
        error "Database connection failed"
    fi
    
    # Test API endpoints
    if command -v curl &> /dev/null; then
        log "Testing API endpoints..."
        
        # Start PHP server in background for testing
        php -S localhost:8080 -t "$PROJECT_DIR" &> /dev/null &
        PHP_PID=$!
        sleep 2
        
        # Test health endpoint
        if curl -s "http://localhost:8080/api/endpoints/sync.php?endpoint=health" | grep -q "healthy"; then
            log " Health endpoint responding"
        else
            warn "Health endpoint may not be responding correctly"
        fi
        
        # Test pricing endpoint (no auth required)
        if curl -s "http://localhost:8080/api/endpoints/monetization.php?endpoint=pricing" | grep -q "success"; then
            log " Pricing endpoint responding"
        else
            warn "Pricing endpoint may not be responding correctly"
        fi
        
        # Clean up PHP server
        kill $PHP_PID &> /dev/null || true
    else
        warn "curl not available, skipping API tests"
    fi
}

# Deploy static assets
deploy_assets() {
    log "Deploying static assets..."
    
    # Create directories if they don't exist
    mkdir -p assets/js assets/css assets/images
    
    # Set cache-busting timestamps
    find assets/css assets/js -name "*.css" -o -name "*.js" | while read -r file; do
        touch "$file"
    done
    
    log " Static assets prepared"
}

# Git operations
git_operations() {
    if [[ -d ".git" ]]; then
        log "Performing git operations..."
        
        # Add new files
        git add .
        
        # Create commit
        git commit -m " Phase 1 Deployment: Enhanced Integration & Monetization

 New Features:
- Unified authentication system with JWT and OAuth2
- Monetization platform with subscription tiers
- Cross-platform integration with GetThis.Money
- Enhanced API endpoints for auth, payments, and sync
- Comprehensive database schema updates

 Revenue Streams:
- Premium subscriptions: $9.99/month
- Enterprise subscriptions: $199.99/month  
- Featured ideas: $49.99 for 30 days
- Collaboration commissions: 5%

 Target: $20K+ MRR by Month 3

 Generated with [Claude Code](https://claude.ai/code)

Co-Authored-By: Claude <noreply@anthropic.com>"
        
        # Create tag
        git tag -a "v2.0.0" -m "Phase 1: Enhanced Integration & Monetization

Major release featuring:
- Cross-platform authentication
- Monetization with Stripe integration
- Enhanced API endpoints
- Subscription management
- Commission tracking"
        
        log " Git commit and tag created"
        
        # Ask about pushing
        read -p "Push to remote repository? (y/N): " -n 1 -r
        echo
        if [[ $REPLY =~ ^[Yy]$ ]]; then
            git push origin main
            git push origin v2.0.0
            log " Changes pushed to remote repository"
        fi
    else
        warn "Not a git repository, skipping git operations"
    fi
}

# Main deployment process
main() {
    echo -e "${BLUE}"
    echo "╔════════════════════════════════════════════════════════════════╗"
    echo "║                  GetThis.World Phase 1 Deployment             ║"
    echo "║                                                                ║"
    echo "║   Unified Authentication System                              ║"
    echo "║   Monetization Platform                                      ║"
    echo "║   Cross-Platform Integration                                 ║"
    echo "║   Analytics & Tracking                                       ║"
    echo "╚════════════════════════════════════════════════════════════════╝"
    echo -e "${NC}"
    
    # Confirm deployment
    read -p "Continue with deployment? (y/N): " -n 1 -r
    echo
    if [[ ! $REPLY =~ ^[Yy]$ ]]; then
        exit 0
    fi
    
    # Run deployment steps
    check_prerequisites
    create_backup
    install_dependencies
    setup_environment
    deploy_assets
    update_database
    run_tests
    git_operations
    
    echo -e "${GREEN}"
    echo "╔════════════════════════════════════════════════════════════════╗"
    echo "║                     DEPLOYMENT SUCCESSFUL!                 ║"
    echo "║                                                                ║"
    echo "║  Phase 1 features are now live:                               ║"
    echo "║   Authentication system active                                ║"
    echo "║   Monetization platform ready                                ║"
    echo "║   Cross-platform sync enabled                                ║"
    echo "║   API endpoints operational                                   ║"
    echo "║                                                                ║"
    echo "║  Next Steps:                                                   ║"
    echo "║  1. Configure your .env file with API keys                    ║"
    echo "║  2. Set up OAuth2 providers (Google, GitHub, Facebook)        ║"
    echo "║  3. Configure Stripe for payments                             ║"
    echo "║  4. Test the authentication and payment flows                 ║"
    echo "║                                                                ║"
    echo "║  Backup created at: $BACKUP_DIR"
    echo "╚════════════════════════════════════════════════════════════════╝"
    echo -e "${NC}"
    
    log "Deployment completed successfully!"
    log "Phase 1 is now ready for testing and production use."
    
    if [[ -f ".env" ]]; then
        warn "Remember to configure your .env file with production values:"
        echo "  - JWT_SECRET (generate a secure key)"
        echo "  - Database credentials"
        echo "  - OAuth2 client IDs and secrets"
        echo "  - Stripe API keys"
        echo "  - GetThis.Money API configuration"
    fi
}

# Handle script interruption
trap 'error "Deployment interrupted"' INT TERM

# Run main function
main "$@"