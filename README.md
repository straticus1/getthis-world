# 🌍 GetThis.World - Global Business Ideas Platform

A companion platform to GetThis.Money that showcases trending business ideas from around the world and facilitates global collaboration between entrepreneurs.

## 🌟 Features

### 🔍 Global Idea Showcase
- **Public Gallery**: Browse business ideas from entrepreneurs worldwide
- **Smart Filtering**: Filter by country, industry, trending status, and more
- **Search Functionality**: Find specific ideas with full-text search
- **Social Proof**: View trending scores, interest counts, and collaboration metrics

### 🤝 Global Collaboration Platform
- **Entrepreneur Profiles**: Connect with like-minded entrepreneurs globally
- **Collaboration Requests**: Send and receive partnership requests
- **Multiple Collaboration Types**: Co-founder, partner, investor, advisor, employee, freelancer
- **Real-time Activity Feed**: See recent collaboration activity

### 📊 Advanced Features
- **Trending Algorithm**: Smart scoring system based on views, interests, and collaborations
- **Cross-border Insights**: See which ideas are trending in different countries
- **Revenue Projections**: Display potential earnings for each business idea
- **Mobile-First Design**: Fully responsive across all devices

### 🎨 Dynamic Theme System
- **7 Built-in Themes**: Multiple color schemes including Ocean, Sunset, Forest, Purple Rain, Midnight, and Neon
- **Live Theme Switching**: Instant theme changes with smooth transitions
- **Persistent Preferences**: Automatic theme preference saving in localStorage
- **System Theme Detection**: Auto-switches based on user's system dark/light mode preference
- **Developer API**: Programmatic theme switching and custom theme creation
- **Mobile Optimized**: Touch-friendly theme switcher with responsive design

## 🏗️ Architecture

### Frontend
- **HTML5/CSS3**: Modern semantic markup with CSS Grid and Flexbox
- **Vanilla JavaScript**: ES6+ with modular architecture, no frameworks
- **Glassmorphism UI**: Modern design with backdrop blur effects
- **Progressive Web App**: Service worker ready, offline capabilities

### Backend
- **PHP 8+**: Object-oriented architecture with PDO for database access
- **MySQL 8.0**: Optimized schema with proper indexing
- **RESTful API**: JSON endpoints for dynamic content
- **Caching**: Built-in caching system for performance

### Infrastructure
- **AWS EC2**: Scalable compute instances
- **AWS RDS**: Managed MySQL database
- **AWS S3**: Static asset storage and backup
- **AWS CloudFront**: Global CDN for fast content delivery

## 🚀 Quick Start

### Prerequisites
- PHP 8.0+
- MySQL 8.0+
- Composer (for dependencies)
- Node.js (for build tools)
- AWS CLI (for deployment)

### Local Development

1. **Clone the repository**
```bash
git clone https://github.com/your-username/getthis-world.git
cd getthis-world
```

2. **Set up the database**
```bash
# Import the database schema
mysql -u root -p < sql/create_database.sql
```

3. **Configure environment**
```bash
# Copy environment file
cp .env.example .env

# Edit with your local settings
nano .env
```

4. **Start local server**
```bash
# Using PHP built-in server
php -S localhost:8000

# Or using Apache/Nginx
# Point document root to the project directory
```

5. **Access the site**
Open `http://localhost:8000` in your browser

6. **Try the theme switcher demo**
Open `http://localhost:8000/theme-demo.html` to see the interactive theme system

### Environment Configuration

Create a `.env` file with the following variables:

```env
# Database Configuration
DB_HOST=localhost
DB_NAME=getthis_world
DB_USER=your_username
DB_PASS=your_password

# GetThis.Money API Integration
GETTHIS_MONEY_API_URL=https://api.getthis.money
GETTHIS_MONEY_API_KEY=your_api_key

# Application Settings
APP_ENV=development
APP_URL=http://localhost:8000
APP_TIMEZONE=UTC

# Email Configuration (optional)
SMTP_HOST=
SMTP_PORT=587
SMTP_USER=
SMTP_PASS=
FROM_EMAIL=hello@getthis.world

# Analytics (optional)
GOOGLE_ANALYTICS_ID=
```

## 🌐 AWS Deployment

Deploy to AWS using the included deployment script:

```bash
# Make sure AWS CLI is configured
aws configure

# Run deployment script
./deploy-aws.sh
```

The deployment script will:
- Create S3 bucket for static assets
- Set up RDS MySQL database
- Launch EC2 instance with Apache/PHP
- Configure CloudFront distribution
- Set up security groups and networking

## 📁 Project Structure

```
getthis.world/
├── index.php              # Main entry point
├── api/                   # Backend API
│   ├── classes/          # PHP classes
│   │   ├── Database.php  # Database connection
│   │   ├── IdeaManager.php # Business logic for ideas
│   │   ├── UserManager.php # User and collaboration logic
│   │   └── GetThisMoneyIntegration.php # API sync
│   ├── config/           # Configuration files
│   └── endpoints/        # API endpoints
├── assets/               # Static assets
│   ├── css/             # Stylesheets
│   │   ├── main.css     # Main styles with glassmorphism
│   │   ├── components.css # UI component styles
│   │   └── themes.css   # Dynamic theme system
│   ├── js/              # JavaScript files
│   │   ├── main.js      # Core functionality
│   │   ├── showcase.js  # Showcase page logic
│   │   └── theme-switcher.js # Dynamic theme switching
│   └── images/          # Images and media
├── templates/            # PHP templates
│   ├── home.php         # Homepage
│   ├── showcase.php     # Ideas showcase
│   └── collaborate.php  # Collaboration platform
├── sql/                 # Database scripts
├── public/              # Public files
├── theme-demo.html      # Interactive theme switcher demo
└── deploy-aws.sh        # AWS deployment script
```

## 🔌 API Endpoints

### Ideas API
- `GET /?ajax=get_ideas&country=&industry=&trending=&limit=12&offset=0`
- `GET /?ajax=get_countries`
- `GET /?ajax=get_industries`
- `GET /?ajax=get_trending`
- `POST /?ajax=record_interest&idea_id=123`

### Collaboration API
- `GET /?ajax=get_collaboration_requests&idea_id=123`
- `POST /api/collaboration/request` - Submit collaboration request
- `GET /api/collaboration/stats` - Get collaboration statistics

### Sync API (Internal)
- `POST /api/sync/ideas` - Sync from GetThis.Money
- `POST /api/sync/stats` - Sync collaboration stats back

### Theme Switcher API (JavaScript)
```javascript
// Switch to a theme
setTheme('ocean');

// Get current theme
const currentTheme = getCurrentTheme();

// Add custom theme
addCustomTheme('myBrand', {
    name: 'My Brand',
    icon: '🚀',
    primary: '#ff0080',
    secondary: '#00ff80',
    accent: '#8000ff'
});

// Listen for theme changes
document.addEventListener('themeChanged', (e) => {
    console.log('Theme changed:', e.detail.theme);
});
```

## 🎨 Design System

### Dynamic Theme System
The platform features a comprehensive theme system with 7 built-in themes:

#### Default Theme
- **Primary Blue**: `#3B82F6`
- **Secondary Purple**: `#8B5CF6`
- **Accent Pink**: `#EC4899`

#### Available Themes
- **Ocean Breeze** 🌊: Blues and teals for a calm, professional look
- **Sunset Glow** 🌅: Warm oranges and pinks for energy and creativity
- **Forest Green** 🌲: Natural greens for eco-friendly and sustainable vibes
- **Purple Rain** 🟣: Rich purples for luxury and sophistication
- **Midnight Sky** 🌙: Dark blues for night mode and focus
- **Neon Cyber** ⚡: Bright neon colors for tech and gaming aesthetics

#### System Colors
- **Success Green**: `#22C55E`
- **Warning Orange**: `#F59E0B`
- **Error Red**: `#EF4444`

### Typography
- **Font Family**: Inter (Google Fonts)
- **Headings**: 700-800 weight
- **Body**: 400-500 weight
- **Captions**: 300 weight

### Glassmorphism Effects
- **Background**: `rgba(255, 255, 255, 0.05)`
- **Backdrop Filter**: `blur(20px)`
- **Border**: `1px solid rgba(255, 255, 255, 0.1)`

## 🔧 Configuration

### Database Schema
The application uses a MySQL database with the following key tables:
- `business_ideas` - Core business ideas data
- `countries` - Country information with flags and metadata
- `industries` - Industry categories with icons and colors
- `users` - User profiles for collaboration
- `collaboration_requests` - Partnership requests
- `idea_interests` - Interest tracking

### Caching Strategy
- **Database Queries**: Query result caching with 1-hour TTL
- **Static Assets**: Long-term browser caching with version hashing
- **API Responses**: Response caching for expensive operations

### Performance Optimizations
- **Lazy Loading**: Images and content load on demand
- **Intersection Observer**: Scroll-based animations
- **Debounced Search**: Prevents excessive API calls
- **Minified Assets**: Compressed CSS and JavaScript

## 🤝 Integration with GetThis.Money

The platform integrates with GetThis.Money through:

1. **API Synchronization**: Fetches approved/featured ideas
2. **Real-time Stats**: Syncs collaboration metrics back
3. **Cross-platform Analytics**: Unified tracking across both sites
4. **Shared User Experience**: Consistent branding and flows

## 🔒 Security Features

- **SQL Injection Protection**: Prepared statements throughout
- **XSS Prevention**: Input sanitization and output encoding
- **CSRF Protection**: Token-based request validation
- **Rate Limiting**: API endpoint throttling
- **Input Validation**: Server-side validation for all forms
- **Secure Headers**: CSP, HSTS, and security headers

## 📱 Mobile Experience

- **Responsive Design**: Optimized for all screen sizes
- **Touch-Friendly**: Large tap targets and swipe gestures
- **Fast Loading**: Optimized images and minimal JavaScript
- **Offline Support**: Service worker for cached content

## 🌍 Internationalization

Ready for global expansion with:
- **Multi-language Support**: Template structure supports i18n
- **Currency Formatting**: Localized revenue displays
- **Date/Time Formatting**: Timezone-aware timestamps
- **RTL Support**: CSS structure supports right-to-left languages

## 📈 Analytics and Tracking

- **User Engagement**: Idea views, interests, and collaborations
- **Geographic Insights**: Popular ideas by country/region
- **Conversion Tracking**: From interest to collaboration
- **Performance Monitoring**: Page load times and API response times

## 🛠️ Development Tools

### Available Scripts
```bash
# Start development server
php -S localhost:8000

# Run database migrations
mysql -u root -p < sql/create_database.sql

# Deploy to AWS
./deploy-aws.sh

# Sync from GetThis.Money (manual)
php -f api/sync/manual-sync.php
```

### Code Quality
- **PHP_CodeSniffer**: PSR-12 coding standards
- **ESLint**: JavaScript linting
- **Prettier**: Code formatting
- **EditorConfig**: Consistent editor settings

## 🚀 Deployment

### Production Checklist
- [ ] Environment variables configured
- [ ] Database credentials secured
- [ ] SSL certificate installed
- [ ] CDN configured
- [ ] Monitoring set up
- [ ] Backup system enabled
- [ ] Error logging configured

### Monitoring
- **Error Tracking**: PHP error logs and monitoring
- **Performance**: Database query performance tracking
- **Uptime**: Health check endpoints
- **Usage Analytics**: User behavior tracking

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 👨‍💻 Author

**Ryan Coleman** - [coleman.ryan@gmail.com](mailto:coleman.ryan@gmail.com)

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add some amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## 📞 Support

For support and questions:
- Email: [hello@getthis.world](mailto:hello@getthis.world)
- Issues: [GitHub Issues](https://github.com/your-username/getthis-world/issues)
- Documentation: [Project Wiki](https://github.com/your-username/getthis-world/wiki)

---

**🌍 Connecting entrepreneurs globally, one idea at a time.**
