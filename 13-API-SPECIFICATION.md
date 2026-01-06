# 13 - REST API SPECIFICATION (Phase 2)

## Complete API Documentation for Mobile Apps & Integrations

---

## OVERVIEW

This API enables external applications (mobile apps, integrations, third-party platforms) to interact with AttendanceApp.

**API Version**: 1.0  
**Authentication**: Bearer Token (Sanctum)  
**Base URL**: `https://api.attendanceapp.com/v1`  
**Content-Type**: `application/json`  
**Rate Limit**: 1000 requests per day (configurable per plan)

---

## AUTHENTICATION

### Get API Token

**Endpoint**: `POST /auth/token`

```http
POST /auth/token HTTP/1.1
Content-Type: application/json

{
  "email": "user@example.com",
  "password": "password123",
  "device_name": "iPhone 13"
}
```

**Response** (200):

```json
{
  "token": "7|HkDDsEHAzg1X7xY9pK3mQ2xL9bR5xZ3wC4yD2eF6gI8jH1kL0mN",
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com"
  },
  "organizations": [
    {
      "id": 1,
      "slug": "lincoln-high",
      "name": "Lincoln High School",
      "role": "admin"
    }
  ]
}
```

### Revoke Token

**Endpoint**: `POST /auth/revoke`

Requires authentication header.

```http
POST /auth/revoke HTTP/1.1
Authorization: Bearer {token}
```

**Response** (204): No content

---

## ORGANIZATIONS

### List User's Organizations

**Endpoint**: `GET /organizations`

```http
GET /organizations HTTP/1.1
Authorization: Bearer {token}
```

**Response** (200):

```json
{
  "data": [
    {
      "id": 1,
      "slug": "lincoln-high",
      "name": "Lincoln High School",
      "role": "admin",
      "timezone": "America/Chicago",
      "user_count": 45,
      "group_count": 8,
      "subscription_tier": "pro"
    }
  ]
}
```

### Get Organization Details

**Endpoint**: `GET /organizations/{slug}`

```http
GET /organizations/lincoln-high HTTP/1.1
Authorization: Bearer {token}
```

**Response** (200):

```json
{
  "id": 1,
  "slug": "lincoln-high",
  "name": "Lincoln High School",
  "description": "Public secondary school",
  "logo_url": "https://s3.amazonaws.com/...",
  "address": "123 Main St",
  "city": "Chicago",
  "state": "IL",
  "country": "USA",
  "timezone": "America/Chicago",
  "is_active": true,
  "user_count": 45,
  "group_count": 8,
  "subscription": {
    "plan": "pro",
    "expires_at": "2025-12-31"
  }
}
```

### Update Organization

**Endpoint**: `PATCH /organizations/{slug}`

**Required Permission**: Admin

```http
PATCH /organizations/lincoln-high HTTP/1.1
Authorization: Bearer {token}
Content-Type: application/json

{
  "name": "Updated School Name",
  "timezone": "America/New_York",
  "logo_url": "data:image/png;base64,..."
}
```

**Response** (200): Updated organization object

---

## GROUPS

### List Groups in Organization

**Endpoint**: `GET /organizations/{slug}/groups`

**Query Parameters**:
- `type` - Filter by group type (class, department, event, team)
- `active` - Filter by active status (true/false)
- `search` - Search by name

```http
GET /organizations/lincoln-high/groups?type=class&active=true HTTP/1.1
Authorization: Bearer {token}
```

**Response** (200):

```json
{
  "data": [
    {
      "id": 1,
      "name": "Class A",
      "description": "9th grade English",
      "group_type": "class",
      "color": "#3B82F6",
      "member_count": 28,
      "is_active": true,
      "created_at": "2025-01-10T10:30:00Z",
      "updated_at": "2025-01-15T14:20:00Z"
    }
  ],
  "meta": {
    "total": 1,
    "per_page": 15,
    "current_page": 1,
    "last_page": 1
  }
}
```

### Get Group Details

**Endpoint**: `GET /organizations/{slug}/groups/{id}`

```http
GET /organizations/lincoln-high/groups/1 HTTP/1.1
Authorization: Bearer {token}
```

**Response** (200):

```json
{
  "id": 1,
  "name": "Class A",
  "description": "9th grade English",
  "group_type": "class",
  "color": "#3B82F6",
  "member_count": 28,
  "is_active": true,
  "members": [
    {
      "id": 10,
      "name": "Alice Smith",
      "email": "alice@school.edu",
      "enrolled_at": "2025-01-10T10:30:00Z"
    }
  ],
  "today_stats": {
    "present": 26,
    "absent": 2,
    "late": 0,
    "attendance_percentage": 92.86
  }
}
```

### Create Group

**Endpoint**: `POST /organizations/{slug}/groups`

**Required Permission**: Admin

```http
POST /organizations/lincoln-high/groups HTTP/1.1
Authorization: Bearer {token}
Content-Type: application/json

{
  "name": "Class B",
  "description": "9th grade Math",
  "group_type": "class",
  "color": "#10B981"
}
```

**Response** (201): Created group object

**Errors**:
- `422`: Validation error
- `403`: Insufficient permissions

### Update Group

**Endpoint**: `PATCH /organizations/{slug}/groups/{id}`

**Required Permission**: Admin

```http
PATCH /organizations/lincoln-high/groups/1 HTTP/1.1
Authorization: Bearer {token}
Content-Type: application/json

{
  "name": "Updated Class A",
  "color": "#F59E0B"
}
```

**Response** (200): Updated group object

### Delete Group

**Endpoint**: `DELETE /organizations/{slug}/groups/{id}`

**Required Permission**: Admin

```http
DELETE /organizations/lincoln-high/groups/1 HTTP/1.1
Authorization: Bearer {token}
```

**Response** (204): No content

---

## ATTENDANCE RULES

### List Attendance Rules

**Endpoint**: `GET /organizations/{slug}/rules`

```http
GET /organizations/lincoln-high/rules HTTP/1.1
Authorization: Bearer {token}
```

**Response** (200):

```json
{
  "data": [
    {
      "id": 1,
      "name": "Morning Session",
      "starts_at": "08:00:00",
      "ends_at": "12:00:00",
      "grace_period_minutes": 15,
      "allow_self_checkin": true,
      "is_active": true,
      "day_of_week": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday"]
    }
  ]
}
```

### Create Attendance Rule

**Endpoint**: `POST /organizations/{slug}/rules`

**Required Permission**: Admin

```http
POST /organizations/lincoln-high/rules HTTP/1.1
Authorization: Bearer {token}
Content-Type: application/json

{
  "name": "Afternoon Session",
  "starts_at": "13:00:00",
  "ends_at": "17:00:00",
  "grace_period_minutes": 10,
  "allow_self_checkin": true,
  "day_of_week": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday"]
}
```

**Response** (201): Created rule object

---

## ATTENDANCE

### Check In User

**Endpoint**: `POST /organizations/{slug}/attendance/checkin`

**Authentication**: Bearer Token (user or admin)

```http
POST /organizations/lincoln-high/attendance/checkin HTTP/1.1
Authorization: Bearer {token}
Content-Type: application/json

{
  "group_id": 1,
  "rule_id": 1
}
```

**Response** (201):

```json
{
  "id": 100,
  "status": "present",
  "checked_in_at": "2025-01-15T09:30:00Z",
  "marked_date": "2025-01-15",
  "message": "You are checked in as PRESENT"
}
```

**Errors**:
- `400`: Already checked in today
- `403`: User not in group
- `429`: Too many check-in attempts

### Get User's Attendance History

**Endpoint**: `GET /organizations/{slug}/attendance/history`

**Query Parameters**:
- `group_id` - Filter by group
- `start_date` - Start date (YYYY-MM-DD)
- `end_date` - End date (YYYY-MM-DD)
- `limit` - Records per page (default: 30)

```http
GET /organizations/lincoln-high/attendance/history?limit=50 HTTP/1.1
Authorization: Bearer {token}
```

**Response** (200):

```json
{
  "data": [
    {
      "id": 100,
      "group_id": 1,
      "group_name": "Class A",
      "status": "present",
      "marked_date": "2025-01-15",
      "checked_in_at": "2025-01-15T09:30:00Z",
      "check_in_type": "self"
    }
  ],
  "meta": {
    "total": 50,
    "per_page": 30,
    "current_page": 1
  }
}
```

### Get Group Attendance

**Endpoint**: `GET /organizations/{slug}/groups/{id}/attendance`

**Required Permission**: Admin or group member

**Query Parameters**:
- `date` - Specific date (YYYY-MM-DD) or "today"
- `status` - Filter by status (present, absent, late)

```http
GET /organizations/lincoln-high/groups/1/attendance?date=2025-01-15 HTTP/1.1
Authorization: Bearer {token}
```

**Response** (200):

```json
{
  "date": "2025-01-15",
  "group_id": 1,
  "group_name": "Class A",
  "records": [
    {
      "user_id": 10,
      "user_name": "Alice Smith",
      "status": "present",
      "checked_in_at": "2025-01-15T09:15:00Z"
    }
  ],
  "summary": {
    "total_members": 28,
    "present": 26,
    "absent": 2,
    "late": 0,
    "attendance_percentage": 92.86
  }
}
```

### Manual Check-In (Admin Only)

**Endpoint**: `POST /organizations/{slug}/attendance/manual`

**Required Permission**: Admin

```http
POST /organizations/lincoln-high/attendance/manual HTTP/1.1
Authorization: Bearer {token}
Content-Type: application/json

{
  "user_id": 10,
  "group_id": 1,
  "status": "excused",
  "marked_date": "2025-01-15",
  "notes": "Medical appointment"
}
```

**Response** (201): Created attendance record

---

## REPORTS

### Get Organization Dashboard Stats

**Endpoint**: `GET /organizations/{slug}/reports/dashboard`

**Query Parameters**:
- `date` - Specific date (YYYY-MM-DD) or "today"

```http
GET /organizations/lincoln-high/reports/dashboard?date=2025-01-15 HTTP/1.1
Authorization: Bearer {token}
```

**Response** (200):

```json
{
  "date": "2025-01-15",
  "total_groups": 8,
  "total_users": 45,
  "total_present": 38,
  "total_absent": 5,
  "total_late": 2,
  "attendance_percentage": 84.44,
  "top_absentees": [
    {
      "user_id": 5,
      "user_name": "Bob Johnson",
      "absences_last_30_days": 8
    }
  ]
}
```

### Get Attendance Report

**Endpoint**: `GET /organizations/{slug}/reports/attendance`

**Query Parameters**:
- `start_date` - Start date (YYYY-MM-DD)
- `end_date` - End date (YYYY-MM-DD)
- `group_id` - Filter by group
- `format` - Response format (json or csv)

```http
GET /organizations/lincoln-high/reports/attendance?start_date=2025-01-01&end_date=2025-01-31&format=csv HTTP/1.1
Authorization: Bearer {token}
```

**Response** (200 - JSON):

```json
{
  "data": [
    {
      "date": "2025-01-15",
      "user_name": "Alice Smith",
      "group_name": "Class A",
      "status": "present",
      "checked_in_at": "09:15:00"
    }
  ]
}
```

**Response** (200 - CSV):

```csv
Date,Name,Group,Status,Check-In Time
2025-01-15,Alice Smith,Class A,Present,09:15:00
2025-01-15,Bob Johnson,Class A,Absent,--
```

---

## USERS

### Get User Profile

**Endpoint**: `GET /me`

```http
GET /me HTTP/1.1
Authorization: Bearer {token}
```

**Response** (200):

```json
{
  "id": 1,
  "name": "John Doe",
  "email": "john@example.com",
  "email_verified_at": "2025-01-10T10:30:00Z",
  "organizations": [
    {
      "id": 1,
      "slug": "lincoln-high",
      "name": "Lincoln High School",
      "role": "admin"
    }
  ]
}
```

### Update User Profile

**Endpoint**: `PATCH /me`

```http
PATCH /me HTTP/1.1
Authorization: Bearer {token}
Content-Type: application/json

{
  "name": "John Updated Doe",
  "email": "newemail@example.com"
}
```

**Response** (200): Updated user object

### List Organization Users

**Endpoint**: `GET /organizations/{slug}/users`

**Required Permission**: Admin

**Query Parameters**:
- `role` - Filter by role (admin, member)
- `active` - Filter by active status

```http
GET /organizations/lincoln-high/users?role=member HTTP/1.1
Authorization: Bearer {token}
```

**Response** (200):

```json
{
  "data": [
    {
      "id": 10,
      "name": "Alice Smith",
      "email": "alice@school.edu",
      "role": "member",
      "is_active": true,
      "groups": ["Class A", "Choir"]
    }
  ]
}
```

### Add User to Organization

**Endpoint**: `POST /organizations/{slug}/users`

**Required Permission**: Admin

```http
POST /organizations/lincoln-high/users HTTP/1.1
Authorization: Bearer {token}
Content-Type: application/json

{
  "email": "newuser@school.edu",
  "name": "New User",
  "role": "member"
}
```

**Response** (201): Created user/org relationship

### Remove User from Organization

**Endpoint**: `DELETE /organizations/{slug}/users/{user_id}`

**Required Permission**: Admin

```http
DELETE /organizations/lincoln-high/users/10 HTTP/1.1
Authorization: Bearer {token}
```

**Response** (204): No content

---

## ERROR RESPONSES

### Standard Error Format

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": ["The email field is required."],
    "password": ["The password must be at least 8 characters."]
  }
}
```

### HTTP Status Codes

| Code | Meaning |
|------|---------|
| 200 | OK |
| 201 | Created |
| 204 | No Content |
| 400 | Bad Request |
| 401 | Unauthorized |
| 403 | Forbidden |
| 404 | Not Found |
| 422 | Unprocessable Entity (Validation Error) |
| 429 | Too Many Requests (Rate Limited) |
| 500 | Internal Server Error |

---

## RATE LIMITING

Each API key has rate limits based on subscription plan:

- **Free**: 100 requests/day
- **Pro**: 1,000 requests/day
- **Enterprise**: Unlimited

**Headers** (in response):

```http
X-RateLimit-Limit: 1000
X-RateLimit-Remaining: 999
X-RateLimit-Reset: 1642286400
```

---

## PAGINATION

List endpoints support pagination:

**Query Parameters**:
- `page` - Page number (default: 1)
- `per_page` - Records per page (default: 15, max: 100)

**Response**:

```json
{
  "data": [...],
  "meta": {
    "total": 100,
    "per_page": 15,
    "current_page": 1,
    "last_page": 7
  },
  "links": {
    "first": "https://api.../v1/resource?page=1",
    "last": "https://api.../v1/resource?page=7",
    "prev": null,
    "next": "https://api.../v1/resource?page=2"
  }
}
```

---

## WEBHOOK SUPPORT (Phase 2+)

Future support for webhooks:

```
Events:
- attendance.created
- attendance.updated
- user.added_to_org
- group.created
- report.generated
```

---

## SDK EXAMPLES

### JavaScript/Node.js

```javascript
const axios = require('axios');

const client = axios.create({
  baseURL: 'https://api.attendanceapp.com/v1',
  headers: {
    'Authorization': `Bearer ${token}`,
    'Content-Type': 'application/json'
  }
});

// Check in
const checkin = await client.post('/organizations/lincoln-high/attendance/checkin', {
  group_id: 1,
  rule_id: 1
});

// Get attendance history
const history = await client.get('/organizations/lincoln-high/attendance/history', {
  params: {
    limit: 50
  }
});
```

### Python

```python
import requests

client = requests.Session()
client.headers.update({
    'Authorization': f'Bearer {token}',
    'Content-Type': 'application/json'
})

# Check in
response = client.post(
    'https://api.attendanceapp.com/v1/organizations/lincoln-high/attendance/checkin',
    json={'group_id': 1, 'rule_id': 1}
)

# Get attendance
response = client.get(
    'https://api.attendanceapp.com/v1/organizations/lincoln-high/attendance/history',
    params={'limit': 50}
)
```

---

## TESTING API

Use Postman collection or curl:

```bash
# Get token
curl -X POST https://api.attendanceapp.com/v1/auth/token \
  -H "Content-Type: application/json" \
  -d '{
    "email": "user@example.com",
    "password": "password123",
    "device_name": "Testing Device"
  }'

# Check in
curl -X POST https://api.attendanceapp.com/v1/organizations/lincoln-high/attendance/checkin \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "group_id": 1,
    "rule_id": 1
  }'
```

---

**API Documentation Version**: 1.0  
**Last Updated**: Dec 23, 2025  
**Status**: Planned for Phase 2

Postman collection available at: `https://postman.collection.attendanceapp.com`
