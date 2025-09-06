# 🚀 Installation Guide - GetThis.World

This guide will walk you through setting up GetThis.World on your local machine or deploying it to production.

## 📋 Prerequisites

### System Requirements
- **PHP**: 8.0 or higher
- **MySQL**: 8.0 or higher (or MariaDB 10.5+)
- **Web Server**: Apache 2.4+ or Nginx 1.18+
- **Memory**: Minimum 512MB RAM (2GB+ recommended)
- **Storage**: At least 1GB free space

### Required PHP Extensions
```bash
# Check if these extensions are installed
php -m | grep -E "(pdo|pdo_mysql|mysqli|curl|json|mbstring|openssl|zip|gd)"
```

Required extensions:
- `pdo`
- `pdo_mysql`
- `mysqli`
- `curl`
- `json`
- `mbstring`
- `openssl`
- `zip`
- `gd` (for image processing)

### Development Tools
- **Git**: For version control
- **Composer**: PHP dependency manager (optional but recommended)
- **Node.js**: For build tools (optional)
- **AWS CLI**: For AWS deployment

## 🛠️ Local Development Setup

### Step 1: Clone the Repository

```bash
# Clone from GitHub
git clone https://github.com/your-username/getthis-world.git
cd getthis-world

# Or if you downloaded the ZIP file
unzip getthis-world.zip
cd getthis-world
```

### Step 2: Set Up Environment Configuration

```bash
# Copy the example environment file
cp .env.example .env

# Edit the configuration file
nano .env
```

Update the following key settings in `.env`:

```env
# Database settings
DB_HOST=localhost
DB_NAME=getthis_world
DB_USER=your_mysql_username
DB_PASS=your_mysql_password

# Application URL
APP_URL=http://localhost:8000

# GetThis.Money API (if available)
GETTHIS_MONEY_API_URL=https://api.getthis.money
GETTHIS_MONEY_API_KEY=your_api_key
```

### Step 3: Set Up the Database

#### Option A: Using MySQL Command Line
```bash
# Log into MySQL
mysql -u root -p

# Create database and user
CREATE DATABASE getthis_world CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'getthisworld'@'localhost' IDENTIFIED BY 'your_secure_password';
GRANT ALL PRIVILEGES ON getthis_world.* TO 'getthisworld'@'localhost';
FLUSH PRIVILEGES;
EXIT;

# Import the database schema
mysql -u getthisworld -p getthis_world < sql/create_database.sql
```

#### Option B: Using phpMyAdmin
1. Open phpMyAdmin in your browser
2. Create a new database named `getthis_world`
3. Set charset to `utf8mb4` and collation to `utf8mb4_unicode_ci`
4. Import the file `sql/create_database.sql`

### Step 4: Set Up File Permissions

```bash
# Make sure web server can write to necessary directories
chmod 755 assets/
chmod 755 templates/
chmod +x deploy-aws.sh

# If using Apache, make sure .htaccess is readable
chmod 644 .htaccess
```

### Step 5: Start the Development Server

#### Option A: PHP Built-in Server (Recommended for development)
```bash
# Start server on port 8000
php -S localhost:8000

# Or on a different port
php -S localhost:3000
```

#### Option B: Using XAMPP/WAMP/MAMP
1. Copy the project folder to your web server directory
   - XAMPP: `C:\xampp\htdocs\getthis-world` (Windows) or `/Applications/XAMPP/htdocs/getthis-world` (Mac)
   - WAMP: `C:\wamp\www\getthis-world`
   - MAMP: `/Applications/MAMP/htdocs/getthis-world`
2. Access via `http://localhost/getthis-world`

#### Option C: Apache Virtual Host
```apache
# Add to Apache configuration
<VirtualHost *:80>
    ServerName getthis-world.local
    DocumentRoot /path/to/getthis-world
    <Directory /path/to/getthis-world>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Add to `/etc/hosts`:
```
127.0.0.1 getthis-world.local
```

### Step 6: Verify Installation

1. Open your browser and navigate to your local URL
2. You should see the GetThis.World homepage
3. Check that the database connection works by browsing ideas
4. Verify no PHP errors appear in the browser or server logs

## 🌐 Production Deployment

### Option 1: AWS Deployment (Automated)

The easiest way to deploy to production is using our AWS deployment script:

```bash
# Install and configure AWS CLI
curl "https://awscli.amazonaws.com/awscli-exe-linux-x86_64.zip" -o "awscliv2.zip"
unzip awscliv2.zip
sudo ./aws/install

# Configure AWS credentials
aws configure
# Enter your AWS Access Key ID, Secret, Region (us-east-1), and output format (json)

# Run deployment script
./deploy-aws.sh
```

This will automatically:
- Create an S3 bucket for static assets
- Set up an RDS MySQL database
- Launch an EC2 instance with Apache/PHP
- Configure CloudFront CDN
- Set up security groups

### Option 2: Manual Server Setup

#### On Ubuntu/Debian:

```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install LAMP stack
sudo apt install apache2 mysql-server php8.1 php8.1-mysql php8.1-curl php8.1-gd php8.1-mbstring php8.1-zip php8.1-xml -y

# Enable Apache modules
sudo a2enmod rewrite
sudo systemctl restart apache2

# Secure MySQL
sudo mysql_secure_installation

# Create virtual host
sudo nano /etc/apache2/sites-available/getthis-world.conf
```

Virtual host configuration:
```apache
<VirtualHost *:80>
    ServerName your-domain.com
    DocumentRoot /var/www/getthis-world
    
    <Directory /var/www/getthis-world>
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/getthis-world_error.log
    CustomLog ${APACHE_LOG_DIR}/getthis-world_access.log combined
</VirtualHost>
```

```bash
# Enable site and restart Apache
sudo a2ensite getthis-world.conf
sudo systemctl restart apache2

# Deploy code
cd /var/www
sudo git clone https://github.com/your-username/getthis-world.git
sudo chown -R www-data:www-data getthis-world
sudo chmod -R 755 getthis-world
```

#### On CentOS/RHEL:

```bash
# Install EPEL repository
sudo yum install epel-release -y

# Install packages
sudo yum install httpd mysql-server php php-mysql php-curl php-gd php-mbstring php-zip php-xml -y

# Start services
sudo systemctl start httpd mysql
sudo systemctl enable httpd mysql

# Configure SELinux (if enabled)
sudo setsebool -P httpd_can_network_connect 1
sudo setsebool -P httpd_can_network_connect_db 1
```

### SSL Certificate Setup

#### Using Let's Encrypt (Recommended):
```bash
# Install Certbot
sudo apt install certbot python3-certbot-apache -y

# Get certificate
sudo certbot --apache -d your-domain.com

# Auto-renewal (should be set up automatically)
sudo crontab -l | grep certbot
```

#### Using Cloudflare (Alternative):
1. Set up your domain in Cloudflare
2. Enable "Full (strict)" SSL mode
3. Use Cloudflare's origin certificates

## 🔧 Configuration

### Production Environment Variables

Update your production `.env` file:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

# Use strong, random secrets in production
JWT_SECRET=your_very_long_random_string_here
SESSION_SECRET=another_very_long_random_string

# Production database
DB_HOST=your-rds-endpoint.amazonaws.com
DB_NAME=getthis_world
DB_USER=your_db_user
DB_PASS=your_secure_password

# Email configuration
SMTP_HOST=your-smtp-server.com
SMTP_PORT=587
SMTP_USER=your-email@domain.com
SMTP_PASS=your-email-password
FROM_EMAIL=hello@your-domain.com

# Analytics
GOOGLE_ANALYTICS_ID=GA-XXXXXXXXX-X
```

### Performance Optimization

#### Enable PHP OPCache:
```ini
; Add to php.ini
opcache.enable=1
opcache.memory_consumption=128
opcache.interned_strings_buffer=8
opcache.max_accelerated_files=4000
opcache.revalidate_freq=2
opcache.fast_shutdown=1
opcache.enable_cli=1
```

#### Configure Apache:
```apache
# Add to .htaccess or virtual host
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType text/css "access plus 1 month"
    ExpiresByType application/javascript "access plus 1 month"
    ExpiresByType image/png "access plus 1 year"
    ExpiresByType image/jpg "access plus 1 year"
    ExpiresByType image/jpeg "access plus 1 year"
</IfModule>

<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/plain
    AddOutputFilterByType DEFLATE text/html
    AddOutputFilterByType DEFLATE text/xml
    AddOutputFilterByType DEFLATE text/css
    AddOutputFilterByType DEFLATE application/xml
    AddOutputFilterByType DEFLATE application/xhtml+xml
    AddOutputFilterByType DEFLATE application/rss+xml
    AddOutputFilterByType DEFLATE application/javascript
    AddOutputFilterByType DEFLATE application/x-javascript
</IfModule>
```

## 🔍 Troubleshooting

### Common Issues

#### "Database connection failed"
- Check database credentials in `.env`
- Verify MySQL service is running: `sudo systemctl status mysql`
- Test connection: `mysql -h DB_HOST -u DB_USER -p`

#### "Permission denied" errors
```bash
# Fix file permissions
sudo chown -R www-data:www-data /var/www/getthis-world
sudo chmod -R 755 /var/www/getthis-world
```

#### PHP errors not showing
```bash
# Check error logs
sudo tail -f /var/log/apache2/error.log
# or
sudo tail -f /var/log/nginx/error.log
```

#### "Class not found" errors
- Ensure all files are uploaded correctly
- Check file permissions
- Verify PHP version compatibility

### Health Check

Create a simple health check script:

```bash
# Test database connection
php -r "
try {
    \$pdo = new PDO('mysql:host=localhost;dbname=getthis_world', 'user', 'pass');
    echo 'Database: OK\n';
} catch (Exception \$e) {
    echo 'Database: FAILED - ' . \$e->getMessage() . '\n';
}
"

# Test web server
curl -I http://localhost:8000
```

### Performance Testing

```bash
# Install Apache Bench
sudo apt install apache2-utils -y

# Test performance
ab -n 100 -c 10 http://your-domain.com/

# Test specific endpoints
ab -n 50 -c 5 http://your-domain.com/?page=showcase
```

## 🔄 Updates and Maintenance

### Updating the Application

```bash
# Backup database first
mysqldump -u username -p getthis_world > backup_$(date +%Y%m%d).sql

# Pull latest changes
git pull origin main

# Run any database migrations
mysql -u username -p getthis_world < sql/migrations/latest.sql

# Clear caches if needed
rm -rf cache/*
```

### Backup Strategy

```bash
# Create backup script
#!/bin/bash
DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/backups"

# Database backup
mysqldump -u username -p getthis_world > $BACKUP_DIR/db_backup_$DATE.sql

# Files backup
tar -czf $BACKUP_DIR/files_backup_$DATE.tar.gz /var/www/getthis-world

# Upload to S3 (optional)
aws s3 cp $BACKUP_DIR/db_backup_$DATE.sql s3://your-backup-bucket/
aws s3 cp $BACKUP_DIR/files_backup_$DATE.tar.gz s3://your-backup-bucket/
```

### Monitoring

Set up basic monitoring:

```bash
# Check disk space
df -h

# Check memory usage
free -m

# Check MySQL processes
mysqladmin processlist

# Check Apache status
sudo systemctl status apache2
```

## 📞 Support

If you encounter issues during installation:

1. **Check the logs**: Most issues are logged in error files
2. **Verify prerequisites**: Ensure all requirements are met
3. **Test step by step**: Isolate the problem to a specific component
4. **Search documentation**: Check the main README.md for additional info
5. **Contact support**: Email [hello@getthis.world](mailto:hello@getthis.world)

## 🎉 Next Steps

After successful installation:

1. **Customize branding**: Update logos and colors in the CSS
2. **Configure integrations**: Set up GetThis.Money API sync
3. **Add content**: Import or create initial business ideas
4. **Set up monitoring**: Implement error tracking and analytics
5. **Scale as needed**: Add load balancers, CDNs, and caching layers

Congratulations! Your GetThis.World installation should now be running successfully. 🌍✨
