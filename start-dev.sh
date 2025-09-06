#!/bin/bash

# 🌍 GetThis.World Development Server
# Author: Ryan Coleman <coleman.ryan@gmail.com>
# 
# Quick development server startup script

set -e

# Color codes for output
GREEN='\033[0;32m'
BLUE='\033[0;34m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m' # No Color

# Function to print colored output
print_status() {
    echo -e "${BLUE}[INFO]${NC} $1"
}

print_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

print_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# Check if we're in the right directory
if [[ ! -f "index.php" ]]; then
    print_error "Please run this script from the getthis.world project root directory"
    exit 1
fi

# Check if PHP is available
if ! command -v php >/dev/null 2>&1; then
    print_error "PHP not found. Please install PHP 8.0 or higher"
    exit 1
fi

# Get PHP version
PHP_VERSION=$(php -v | head -n1 | cut -d' ' -f2 | cut -d'.' -f1-2)

# Default port
PORT=${1:-8000}

# Check if port is in use
if lsof -Pi :$PORT -sTCP:LISTEN -t >/dev/null ; then
    print_warning "Port $PORT is already in use. Trying port $((PORT + 1))..."
    PORT=$((PORT + 1))
    
    if lsof -Pi :$PORT -sTCP:LISTEN -t >/dev/null ; then
        print_error "Port $PORT is also in use. Please specify a different port:"
        print_status "Usage: ./start-dev.sh [port]"
        print_status "Example: ./start-dev.sh 8080"
        exit 1
    fi
fi

echo "🌍 GetThis.World Development Server"
echo "=================================="
print_status "PHP Version: $PHP_VERSION"
print_status "Starting server on port $PORT..."
echo ""

print_success "🚀 Server starting!"
echo ""
echo "📱 Access your application:"
echo "  🏠 Main site:     http://localhost:$PORT"
echo "  🎨 Theme demo:    http://localhost:$PORT/theme-demo.html"
echo "  📊 Showcase:      http://localhost:$PORT?page=showcase"
echo "  🤝 Collaborate:   http://localhost:$PORT?page=collaborate"
echo ""
echo "🔧 Development tips:"
echo "  • Press Ctrl+C to stop the server"
echo "  • Changes to PHP files will be reflected immediately"
echo "  • CSS/JS changes may require a browser refresh (Ctrl+F5)"
echo "  • Check browser console for JavaScript errors"
echo ""
echo "📋 Quick actions:"
echo "  • Test theme switching with the floating button (bottom-right)"
echo "  • Use browser dev tools to inspect responsive design"
echo "  • Try different themes: setTheme('ocean'), setTheme('sunset'), etc."
echo ""

# Function to handle cleanup on exit
cleanup() {
    echo ""
    print_status "🛑 Stopping development server..."
    print_success "Server stopped. Thanks for developing GetThis.World! 🌍"
}

# Set up trap for cleanup
trap cleanup EXIT

# Start the PHP development server
print_status "Starting PHP built-in server..."
echo ""

# Run PHP server and capture its output
php -S localhost:$PORT -t . 2>&1 | while IFS= read -r line; do
    # Color code different types of output
    if [[ $line == *"Started"* ]]; then
        echo -e "${GREEN}$line${NC}"
    elif [[ $line == *"Accepted"* ]]; then
        echo -e "${BLUE}$line${NC}"
    elif [[ $line == *"404"* ]] || [[ $line == *"500"* ]]; then
        echo -e "${RED}$line${NC}"
    elif [[ $line == *"200"* ]]; then
        echo -e "${GREEN}$line${NC}"
    else
        echo "$line"
    fi
done
