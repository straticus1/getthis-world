#!/bin/bash

# GetThis.World AWS Deployment Script
# Author: Ryan Coleman <coleman.ryan@gmail.com>

set -e

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Configuration
PROJECT_NAME="getthis-world"
AWS_REGION="us-east-1"
S3_BUCKET="${PROJECT_NAME}-static"
CLOUDFRONT_DISTRIBUTION=""
EC2_INSTANCE_TYPE="t3.micro"
RDS_INSTANCE_CLASS="db.t3.micro"

# Functions
log_info() {
    echo -e "${BLUE}[INFO]${NC} $1"
}

log_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
}

log_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

log_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

check_dependencies() {
    log_info "Checking dependencies..."
    
    # Check if AWS CLI is installed
    if ! command -v aws &> /dev/null; then
        log_error "AWS CLI is not installed. Please install it first."
        exit 1
    fi
    
    # Check if AWS credentials are configured
    if ! aws sts get-caller-identity &> /dev/null; then
        log_error "AWS credentials not configured. Please run 'aws configure' first."
        exit 1
    fi
    
    # Check if PHP is available
    if ! command -v php &> /dev/null; then
        log_error "PHP is not installed."
        exit 1
    fi
    
    log_success "All dependencies are available"
}

create_s3_bucket() {
    log_info "Creating S3 bucket for static assets..."
    
    # Check if bucket already exists
    if aws s3api head-bucket --bucket "$S3_BUCKET" 2>/dev/null; then
        log_warning "S3 bucket $S3_BUCKET already exists"
    else
        # Create bucket
        if [ "$AWS_REGION" = "us-east-1" ]; then
            aws s3api create-bucket --bucket "$S3_BUCKET"
        else
            aws s3api create-bucket --bucket "$S3_BUCKET" --region "$AWS_REGION" \
                --create-bucket-configuration LocationConstraint="$AWS_REGION"
        fi
        
        # Enable static website hosting
        aws s3 website s3://"$S3_BUCKET" --index-document index.php --error-document error.html
        
        # Set bucket policy for public read access
        cat > bucket-policy.json << EOF
{
    "Version": "2012-10-17",
    "Statement": [
        {
            "Sid": "PublicReadGetObject",
            "Effect": "Allow",
            "Principal": "*",
            "Action": "s3:GetObject",
            "Resource": "arn:aws:s3:::$S3_BUCKET/assets/*"
        }
    ]
}
EOF
        
        aws s3api put-bucket-policy --bucket "$S3_BUCKET" --policy file://bucket-policy.json
        rm bucket-policy.json
        
        log_success "S3 bucket created and configured"
    fi
}

upload_static_assets() {
    log_info "Uploading static assets to S3..."
    
    # Upload CSS files
    if [ -d "assets/css" ]; then
        aws s3 cp assets/css/ s3://"$S3_BUCKET"/assets/css/ --recursive \
            --content-type "text/css" \
            --cache-control "max-age=31536000"
    fi
    
    # Upload JavaScript files
    if [ -d "assets/js" ]; then
        aws s3 cp assets/js/ s3://"$S3_BUCKET"/assets/js/ --recursive \
            --content-type "application/javascript" \
            --cache-control "max-age=31536000"
    fi
    
    # Upload images
    if [ -d "assets/images" ]; then
        aws s3 cp assets/images/ s3://"$S3_BUCKET"/assets/images/ --recursive \
            --cache-control "max-age=31536000"
    fi
    
    log_success "Static assets uploaded"
}

create_rds_database() {
    log_info "Setting up RDS MySQL database..."
    
    DB_NAME="${PROJECT_NAME//-/}"
    DB_USERNAME="admin"
    DB_PASSWORD=$(openssl rand -base64 32 | tr -d "=+/" | cut -c1-25)
    
    # Create DB subnet group
    SUBNET_IDS=$(aws ec2 describe-subnets --filters "Name=default-for-az,Values=true" \
        --query 'Subnets[?State==`available`].SubnetId' --output text | tr '\t' ' ')
    
    aws rds create-db-subnet-group \
        --db-subnet-group-name "$PROJECT_NAME-subnet-group" \
        --db-subnet-group-description "Subnet group for $PROJECT_NAME" \
        --subnet-ids $SUBNET_IDS 2>/dev/null || log_warning "DB subnet group already exists"
    
    # Create security group for RDS
    VPC_ID=$(aws ec2 describe-vpcs --filters "Name=is-default,Values=true" --query 'Vpcs[0].VpcId' --output text)
    
    RDS_SG_ID=$(aws ec2 create-security-group \
        --group-name "$PROJECT_NAME-rds-sg" \
        --description "Security group for $PROJECT_NAME RDS" \
        --vpc-id "$VPC_ID" \
        --query 'GroupId' --output text 2>/dev/null || \
        aws ec2 describe-security-groups --filters "Name=group-name,Values=$PROJECT_NAME-rds-sg" \
        --query 'SecurityGroups[0].GroupId' --output text)
    
    # Allow MySQL access
    aws ec2 authorize-security-group-ingress \
        --group-id "$RDS_SG_ID" \
        --protocol tcp \
        --port 3306 \
        --source-group "$RDS_SG_ID" 2>/dev/null || true
    
    # Create RDS instance
    aws rds create-db-instance \
        --db-instance-identifier "$PROJECT_NAME-db" \
        --db-instance-class "$RDS_INSTANCE_CLASS" \
        --engine mysql \
        --engine-version 8.0 \
        --master-username "$DB_USERNAME" \
        --master-user-password "$DB_PASSWORD" \
        --allocated-storage 20 \
        --db-name "$DB_NAME" \
        --vpc-security-group-ids "$RDS_SG_ID" \
        --db-subnet-group-name "$PROJECT_NAME-subnet-group" \
        --backup-retention-period 7 \
        --storage-encrypted \
        --deletion-protection 2>/dev/null || log_warning "RDS instance may already exist"
    
    # Save database credentials
    cat > .env.production << EOF
DB_HOST=\$(aws rds describe-db-instances --db-instance-identifier $PROJECT_NAME-db --query 'DBInstances[0].Endpoint.Address' --output text)
DB_NAME=$DB_NAME
DB_USER=$DB_USERNAME
DB_PASS=$DB_PASSWORD
EOF
    
    log_success "RDS database setup initiated (may take several minutes to be ready)"
    log_info "Database credentials saved to .env.production"
}

create_ec2_instance() {
    log_info "Creating EC2 instance..."
    
    # Get the latest Amazon Linux 2 AMI ID
    AMI_ID=$(aws ec2 describe-images \
        --owners amazon \
        --filters "Name=name,Values=amzn2-ami-hvm-*-x86_64-gp2" "Name=state,Values=available" \
        --query 'Images | sort_by(@, &CreationDate) | [-1].ImageId' \
        --output text)
    
    # Create security group for EC2
    EC2_SG_ID=$(aws ec2 create-security-group \
        --group-name "$PROJECT_NAME-ec2-sg" \
        --description "Security group for $PROJECT_NAME EC2" \
        --vpc-id "$VPC_ID" \
        --query 'GroupId' --output text 2>/dev/null || \
        aws ec2 describe-security-groups --filters "Name=group-name,Values=$PROJECT_NAME-ec2-sg" \
        --query 'SecurityGroups[0].GroupId' --output text)
    
    # Allow HTTP, HTTPS, and SSH
    aws ec2 authorize-security-group-ingress --group-id "$EC2_SG_ID" --protocol tcp --port 80 --cidr 0.0.0.0/0 2>/dev/null || true
    aws ec2 authorize-security-group-ingress --group-id "$EC2_SG_ID" --protocol tcp --port 443 --cidr 0.0.0.0/0 2>/dev/null || true
    aws ec2 authorize-security-group-ingress --group-id "$EC2_SG_ID" --protocol tcp --port 22 --cidr 0.0.0.0/0 2>/dev/null || true
    
    # Create user data script
    cat > user-data.sh << 'EOF'
#!/bin/bash
yum update -y
yum install -y httpd php php-mysqlnd git

# Start and enable Apache
systemctl start httpd
systemctl enable httpd

# Configure PHP
sed -i 's/;date.timezone =/date.timezone = UTC/' /etc/php.ini

# Set up application directory
cd /var/www/html
git clone https://github.com/your-username/getthis-world.git .
chown -R apache:apache /var/www/html
chmod -R 755 /var/www/html

# Restart Apache
systemctl restart httpd
EOF
    
    # Launch EC2 instance
    INSTANCE_ID=$(aws ec2 run-instances \
        --image-id "$AMI_ID" \
        --count 1 \
        --instance-type "$EC2_INSTANCE_TYPE" \
        --security-group-ids "$EC2_SG_ID" \
        --user-data file://user-data.sh \
        --tag-specifications "ResourceType=instance,Tags=[{Key=Name,Value=$PROJECT_NAME-web}]" \
        --query 'Instances[0].InstanceId' \
        --output text)
    
    rm user-data.sh
    
    log_success "EC2 instance created: $INSTANCE_ID"
    log_info "Waiting for instance to be running..."
    
    aws ec2 wait instance-running --instance-ids "$INSTANCE_ID"
    
    # Get public IP
    PUBLIC_IP=$(aws ec2 describe-instances \
        --instance-ids "$INSTANCE_ID" \
        --query 'Reservations[0].Instances[0].PublicIpAddress' \
        --output text)
    
    log_success "Instance is running at: http://$PUBLIC_IP"
    
    echo "INSTANCE_ID=$INSTANCE_ID" >> .env.production
    echo "PUBLIC_IP=$PUBLIC_IP" >> .env.production
}

setup_cloudfront() {
    log_info "Setting up CloudFront distribution..."
    
    # Create CloudFront distribution config
    cat > cloudfront-config.json << EOF
{
    "CallerReference": "$PROJECT_NAME-$(date +%s)",
    "Comment": "CloudFront distribution for $PROJECT_NAME",
    "DefaultCacheBehavior": {
        "TargetOriginId": "$PROJECT_NAME-origin",
        "ViewerProtocolPolicy": "redirect-to-https",
        "TrustedSigners": {
            "Enabled": false,
            "Quantity": 0
        },
        "ForwardedValues": {
            "QueryString": true,
            "Cookies": {
                "Forward": "none"
            }
        },
        "MinTTL": 0
    },
    "Origins": {
        "Quantity": 1,
        "Items": [
            {
                "Id": "$PROJECT_NAME-origin",
                "DomainName": "$PUBLIC_IP",
                "CustomOriginConfig": {
                    "HTTPPort": 80,
                    "HTTPSPort": 443,
                    "OriginProtocolPolicy": "http-only"
                }
            }
        ]
    },
    "Enabled": true,
    "PriceClass": "PriceClass_100"
}
EOF
    
    DISTRIBUTION_ID=$(aws cloudfront create-distribution \
        --distribution-config file://cloudfront-config.json \
        --query 'Distribution.Id' \
        --output text)
    
    rm cloudfront-config.json
    
    log_success "CloudFront distribution created: $DISTRIBUTION_ID"
    echo "CLOUDFRONT_DISTRIBUTION_ID=$DISTRIBUTION_ID" >> .env.production
}

deploy_application() {
    log_info "Deploying application code..."
    
    # Create deployment package
    zip -r app.zip . -x "*.git*" "*.env*" "node_modules/*" "*.DS_Store*" "deploy-aws.sh"
    
    # Upload to S3 for deployment
    aws s3 cp app.zip s3://"$S3_BUCKET"/deployments/app-$(date +%Y%m%d-%H%M%S).zip
    
    rm app.zip
    
    log_success "Application deployed"
}

setup_database_tables() {
    log_info "Setting up database tables..."
    
    # Wait for RDS to be available
    log_info "Waiting for RDS instance to be available (this may take several minutes)..."
    aws rds wait db-instance-available --db-instance-identifier "$PROJECT_NAME-db"
    
    # Get RDS endpoint
    DB_ENDPOINT=$(aws rds describe-db-instances \
        --db-instance-identifier "$PROJECT_NAME-db" \
        --query 'DBInstances[0].Endpoint.Address' \
        --output text)
    
    log_info "RDS endpoint: $DB_ENDPOINT"
    log_info "Please manually run the SQL scripts from sql/create_database.sql on the RDS instance"
    log_info "Connection details are in .env.production"
}

cleanup_on_error() {
    log_error "Deployment failed. Cleaning up..."
    # Add cleanup logic here if needed
    exit 1
}

main() {
    log_info "Starting deployment of GetThis.World to AWS..."
    
    # Set error handling
    trap cleanup_on_error ERR
    
    check_dependencies
    create_s3_bucket
    upload_static_assets
    create_rds_database
    create_ec2_instance
    setup_cloudfront
    deploy_application
    setup_database_tables
    
    log_success "Deployment completed successfully!"
    log_info "Your application should be accessible at:"
    log_info "- EC2 Direct: http://$PUBLIC_IP"
    log_info "- CloudFront: Check AWS Console for the CloudFront domain"
    log_info ""
    log_info "Next steps:"
    log_info "1. Set up your domain name with Route 53 (optional)"
    log_info "2. Configure SSL certificate with ACM (recommended)"
    log_info "3. Set up the database using the SQL scripts"
    log_info "4. Configure environment variables in .env.production"
    log_warning "Remember to secure your RDS instance and update security groups as needed"
}

# Check if this script is being run directly
if [[ "${BASH_SOURCE[0]}" == "${0}" ]]; then
    main "$@"
fi
