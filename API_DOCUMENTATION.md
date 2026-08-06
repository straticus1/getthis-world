#  GetThis.World API Documentation v2.0

## Overview

GetThis.World provides a comprehensive RESTful API for cross-platform integration, authentication, monetization, and business idea collaboration. This documentation covers all endpoints introduced in Phase 1.

## Base URL
```
Production: https://getthis.world/api/endpoints
Development: http://localhost:8000/api/endpoints
```

## Authentication

### JWT Bearer Token
Most endpoints require authentication via JWT token:
```http
Authorization: Bearer <your_jwt_token>
```

### API Key Authentication
Enterprise users can use API keys:
```http
X-API-Key: <your_api_key>
```

### Session Cookies
For web applications, authentication cookies are supported:
```
auth_token=<jwt_token>; session_id=<session_id>
```

---

#  Authentication API

## POST /auth.php?endpoint=login

Login with email and password.

### Request Body
```json
{
  "email": "user@example.com",
  "password": "password123"
}
```

### Response
```json
{
  "success": true,
  "user": {
    "id": 123,
    "name": "John Doe",
    "email": "user@example.com",
    "subscription_tier": "premium",
    "global_reputation_score": 850
  },
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
  "session_id": "abc123def456",
  "expires_at": "2025-01-12T10:30:00Z"
}
```

## POST /auth.php?endpoint=register

Register a new user account.

### Request Body
```json
{
  "email": "newuser@example.com",
  "name": "Jane Smith",
  "password": "securepassword",
  "country_id": 1,
  "bio": "Entrepreneur and innovator",
  "title": "Tech Startup Founder"
}
```

### Response
```json
{
  "success": true,
  "user_id": 124,
  "message": "Registration successful. Please check your email for verification."
}
```

## POST /auth.php?endpoint=oauth

Authenticate using OAuth2 provider.

### Request Body
```json
{
  "provider": "google",
  "code": "authorization_code_from_provider"
}
```

### Response
```json
{
  "success": true,
  "user": {
    "id": 125,
    "name": "OAuth User",
    "email": "oauth@example.com"
  },
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
  "session_id": "oauth123session"
}
```

## POST /auth.php?endpoint=validate

Validate a JWT token.

### Headers
```http
Authorization: Bearer <token>
```

### Response
```json
{
  "success": true,
  "user": {
    "id": 123,
    "name": "John Doe",
    "subscription_tier": "premium"
  },
  "token_data": {
    "sub": 123,
    "exp": 1705062600,
    "platform_permissions": {
      "getthis.world": ["read", "write", "collaborate"]
    }
  }
}
```

## POST /auth.php?endpoint=logout

Logout user and invalidate session.

### Request Body
```json
{
  "logout_all": false
}
```

### Response
```json
{
  "success": true,
  "message": "Logged out successfully"
}
```

## GET /auth.php?endpoint=profile

Get current user profile.

### Headers
```http
Authorization: Bearer <token>
```

### Response
```json
{
  "success": true,
  "user": {
    "id": 123,
    "name": "John Doe",
    "email": "user@example.com",
    "bio": "Tech entrepreneur",
    "country_name": "United States",
    "subscription_tier": "premium",
    "global_reputation_score": 850
  },
  "platform_activity": {
    "collaboration_requests": 15,
    "interests": 32,
    "last_activity": "2025-01-11T09:30:00Z"
  }
}
```

## PUT /auth.php?endpoint=profile

Update user profile.

### Headers
```http
Authorization: Bearer <token>
```

### Request Body
```json
{
  "name": "John Updated",
  "bio": "Updated bio",
  "title": "Senior Entrepreneur",
  "linkedin_url": "https://linkedin.com/in/johnupdated"
}
```

### Response
```json
{
  "success": true,
  "message": "Profile updated successfully"
}
```

---

#  Monetization API

## GET /monetization.php?endpoint=subscription

Get current subscription information.

### Headers
```http
Authorization: Bearer <token>
```

### Response
```json
{
  "success": true,
  "subscription": {
    "tier": "premium",
    "price": 9.99,
    "status": "active",
    "expires_at": "2025-02-11T10:30:00Z"
  },
  "limits": {
    "ideas_per_month": 100,
    "collaboration_requests": 50,
    "featured_ideas": 2,
    "api_requests_per_hour": 1000
  },
  "usage": {
    "collaboration_requests": 15,
    "api_requests_today": 245,
    "featured_ideas_active": 1
  }
}
```

## POST /monetization.php?endpoint=subscription

Create or upgrade subscription.

### Headers
```http
Authorization: Bearer <token>
```

### Request Body
```json
{
  "tier": "premium",
  "payment_method_id": "pm_1234567890"
}
```

### Response
```json
{
  "success": true,
  "subscription_id": "sub_1234567890",
  "tier": "premium",
  "price": 9.99
}
```

## DELETE /monetization.php?endpoint=subscription

Cancel subscription.

### Headers
```http
Authorization: Bearer <token>
```

### Request Body
```json
{
  "immediate": false
}
```

### Response
```json
{
  "success": true,
  "message": "Subscription will cancel at period end"
}
```

## POST /monetization.php?endpoint=feature

Feature a business idea.

### Headers
```http
Authorization: Bearer <token>
```

### Request Body
```json
{
  "idea_id": 456,
  "duration_days": 30,
  "payment_method_id": "pm_1234567890"
}
```

### Response
```json
{
  "success": true,
  "feature_id": 789,
  "payment_intent_id": "pi_1234567890",
  "expires_at": "2025-02-10T10:30:00Z"
}
```

## GET /monetization.php?endpoint=pricing

Get pricing information (public endpoint).

### Response
```json
{
  "success": true,
  "tiers": {
    "free": {
      "name": "Free",
      "price": 0,
      "features": [
        "10 ideas per month",
        "5 collaboration requests",
        "Basic analytics"
      ]
    },
    "premium": {
      "name": "Premium",
      "price": 9.99,
      "features": [
        "100 ideas per month",
        "50 collaboration requests",
        "2 featured ideas",
        "Advanced analytics"
      ]
    },
    "enterprise": {
      "name": "Enterprise",
      "price": 199.99,
      "features": [
        "Unlimited ideas",
        "10 featured ideas",
        "API access",
        "White-label options"
      ]
    }
  },
  "extras": {
    "featured_idea": {
      "name": "Feature Idea (30 days)",
      "price": 49.99
    }
  }
}
```

## POST /monetization.php?endpoint=api-key

Generate API key for enterprise users.

### Headers
```http
Authorization: Bearer <token>
```

### Response
```json
{
  "success": true,
  "api_key": "gtw_1234567890abcdef...",
  "rate_limit": 10000
}
```

## GET /monetization.php?endpoint=limits

Check user subscription limits.

### Headers
```http
Authorization: Bearer <token>
```

### Query Parameters
- `action` (optional): Specific action to check (e.g., "collaboration_request", "feature_idea")

### Response
```json
{
  "success": true,
  "limits": {
    "collaboration_requests": 50,
    "featured_ideas": 2,
    "api_requests_per_hour": 1000
  },
  "usage": {
    "collaboration_requests": 15,
    "featured_ideas_active": 1,
    "api_requests_today": 245
  }
}
```

## GET /monetization.php?endpoint=transactions

Get payment transaction history.

### Headers
```http
Authorization: Bearer <token>
```

### Query Parameters
- `limit` (default: 20, max: 100): Number of transactions to return
- `offset` (default: 0): Pagination offset

### Response
```json
{
  "success": true,
  "transactions": [
    {
      "transaction_type": "subscription",
      "amount": 9.99,
      "currency": "USD",
      "status": "completed",
      "description": "Premium subscription",
      "processed_at": "2025-01-11T10:30:00Z"
    }
  ],
  "pagination": {
    "total": 25,
    "limit": 20,
    "offset": 0,
    "has_more": true
  }
}
```

---

#  Synchronization API

## POST /sync.php?endpoint=ideas

Sync business ideas from GetThis.Money.

### Headers
```http
Authorization: Bearer <token>
# or
X-API-Key: <api_key>
```

### Request Body
```json
{
  "limit": 100
}
```

### Response
```json
{
  "success": true,
  "sync_result": {
    "total": 50,
    "imported": 25,
    "updated": 20,
    "errors": []
  }
}
```

## GET /sync.php?endpoint=ideas

Get synchronization statistics.

### Headers
```http
Authorization: Bearer <token>
```

### Response
```json
{
  "success": true,
  "sync_stats": {
    "total_synced": 1250,
    "synced_today": 25,
    "last_sync": "2025-01-11T09:30:00Z",
    "total_collaborations": 150
  }
}
```

## PUT /sync.php?endpoint=collaboration

Send collaboration data to GetThis.Money.

### Headers
```http
Authorization: Bearer <token>
```

### Request Body
```json
{
  "idea_id": 456,
  "collaboration_data": {
    "status": "accepted",
    "partnership_type": "cofounder",
    "collaboration_count": 5
  }
}
```

### Response
```json
{
  "success": true,
  "message": "Collaboration data synced"
}
```

## POST /sync.php?endpoint=user-activity

Log cross-platform user activity.

### Headers
```http
Authorization: Bearer <token>
```

### Request Body
```json
{
  "user_id": 123,
  "platform": "getthis.money",
  "activity": {
    "event_type": "idea_generated",
    "idea_count": 5,
    "session_duration": 1800
  }
}
```

### Response
```json
{
  "success": true,
  "message": "Activity logged"
}
```

## GET /sync.php?endpoint=notifications

Get user notifications.

### Headers
```http
Authorization: Bearer <token>
```

### Query Parameters
- `unread_only` (default: false): Show only unread notifications
- `limit` (default: 20): Number of notifications to return
- `offset` (default: 0): Pagination offset

### Response
```json
{
  "success": true,
  "notifications": [
    {
      "id": 789,
      "type": "collaboration",
      "title": "New Collaboration Request",
      "message": "Someone wants to collaborate on your idea",
      "platform": "getthis.world",
      "read_at": null,
      "created_at": "2025-01-11T10:00:00Z"
    }
  ],
  "unread_count": 5,
  "pagination": {
    "limit": 20,
    "offset": 0,
    "has_more": false
  }
}
```

## PUT /sync.php?endpoint=notifications

Mark notification as read.

### Headers
```http
Authorization: Bearer <token>
```

### Request Body
```json
{
  "notification_id": 789
}
```

### Response
```json
{
  "success": true,
  "message": "Notification marked as read"
}
```

## GET /sync.php?endpoint=health

Health check endpoint (no authentication required).

### Response
```json
{
  "success": true,
  "status": "healthy",
  "database": "connected",
  "getthis_money": {
    "success": true,
    "status": "connected"
  },
  "timestamp": "2025-01-11T10:30:00Z"
}
```

---

#  Rate Limiting

API requests are limited based on subscription tier:

| Tier | Requests/Hour | Burst Limit |
|------|---------------|-------------|
| Free | 100 | 20 |
| Premium | 1,000 | 100 |
| Enterprise | 10,000 | 500 |

Rate limit headers are included in responses:
```http
X-RateLimit-Limit: 1000
X-RateLimit-Remaining: 999
X-RateLimit-Reset: 1705062600
```

#  Error Handling

All endpoints return consistent error format:

```json
{
  "success": false,
  "error": "Error message",
  "error_code": "VALIDATION_ERROR",
  "details": {
    "field": "email",
    "message": "Invalid email format"
  }
}
```

## Common HTTP Status Codes

- `200` - Success
- `201` - Created
- `400` - Bad Request
- `401` - Unauthorized
- `403` - Forbidden (rate limit exceeded)
- `404` - Not Found
- `429` - Too Many Requests
- `500` - Internal Server Error

#  Security

## CORS Configuration

Allowed origins:
- `https://getthis.world`
- `https://getthis.money`
- Development: `http://localhost:3000`, `http://localhost:8000`

## Authentication Security

- JWT tokens expire after 24 hours
- Secure session cookies with HttpOnly flag
- Password hashing using bcrypt with cost 12
- OAuth2 state parameter validation

## API Security

- SQL injection protection via prepared statements
- XSS prevention with output encoding
- CSRF protection for web forms
- Request signing for sensitive operations

#  Testing

## cURL Examples

### Login
```bash
curl -X POST https://getthis.world/api/endpoints/auth.php?endpoint=login \
  -H "Content-Type: application/json" \
  -d '{"email":"user@example.com","password":"password123"}'
```

### Get Subscription Info
```bash
curl -X GET https://getthis.world/api/endpoints/monetization.php?endpoint=subscription \
  -H "Authorization: Bearer <token>"
```

### Feature an Idea
```bash
curl -X POST https://getthis.world/api/endpoints/monetization.php?endpoint=feature \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -d '{"idea_id":456,"duration_days":30,"payment_method_id":"pm_123"}'
```

## JavaScript Examples

### Using the AuthManager
```javascript
// Login
const result = await authManager.login('user@example.com', 'password123');
if (result.success) {
    console.log('Logged in:', result.user);
}

// Get profile
const profile = await authManager.getProfile();
console.log('User profile:', profile);

// OAuth login
await authManager.oauthLogin('google');
```

### Using the MonetizationManager
```javascript
// Subscribe to premium
const subscription = await monetizationManager.subscribe('premium', paymentMethodId);

// Feature an idea
const feature = await monetizationManager.featureIdea(456, 30, paymentMethodId);

// Check limits
const limits = await monetizationManager.checkLimits('collaboration_request');
```

#  Support

For API support and questions:

- **Documentation**: [https://getthis.world/docs](https://getthis.world/docs)
- **Email**: [api@getthis.world](mailto:api@getthis.world)
- **GitHub Issues**: [GitHub Repository Issues](https://github.com/your-username/getthis-world/issues)

#  Changelog

See [CHANGELOG.md](CHANGELOG.md) for version history and updates.

---

**© 2025 GetThis.World - Global Business Ideas Platform**