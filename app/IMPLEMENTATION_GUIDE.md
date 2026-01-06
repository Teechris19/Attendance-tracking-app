# Multi-Tenant Attendance Management Platform - Implementation Guide

## 00. Project Setup & Architecture

### Database Schema
- Create migrations for core tables: `users`, `organizations`, `attendance_sessions`, `attendance_records`
- Use Laravel migrations for version control
- Add foreign key constraints and indexes for performance
- Include soft deletes for audit trails

### Authentication System
- Set up JWT token generation and validation
- Create auth middleware to verify tokens
- Implement role-based middleware (`CheckRole`, `CheckOrganization`)
- Use Laravel Sanctum or custom JWT package

### Directory Structure
```
app/
├── Models/ (User, Organization, AttendanceSession, AttendanceRecord)
├── Http/
│   ├── Controllers/ (Auth, Admin, User, Attendance)
│   └── Middleware/ (Authenticate, CheckRole, CheckOrganization)
├── Services/ (AuthService, OrganizationService, AttendanceService)
├── Requests/ (Form validation classes)
└── Resources/ (API response formatters)
```

---

## 01. User Authentication (Login/Logout)

### Backend Implementation
1. **Login Endpoint** (`POST /api/auth/login`)
   - Accept email and password
   - Validate credentials against hashed password in database
   - Generate JWT token with user role and organization_id
   - Return token, user data, and role

2. **Token Structure**
   ```json
   {
     "user_id": 1,
     "email": "admin@org.com",
     "role": "ORG_ADMIN",
     "organization_id": 1,
     "iat": 1234567890,
     "exp": 1234571490
   }
   ```

3. **Logout Endpoint** (`POST /api/auth/logout`)
   - Invalidate token (store in blacklist or Redis)
   - Clear session data

### Frontend Implementation
- Store JWT in HttpOnly cookie or secure localStorage
- Include token in all API requests via Authorization header
- Redirect unauthenticated users to login page
- Handle token expiration and refresh logic

---

## 02. Admin Registration Flow

### Backend Implementation
1. **Registration Endpoint** (`POST /api/auth/register`)
   - Accept: name, email, password
   - Validate email uniqueness
   - Hash password using bcrypt
   - Create user with:
     - `role = 'ORG_ADMIN'`
     - `status = 'ACTIVE'` (admin is immediately active)
     - `organization_id = NULL` (no org yet)
   - Return user data and redirect URL

2. **Redirect Logic**
   - After registration, redirect to `/create-organization` page
   - Pass user token to frontend

### Frontend Implementation
- Show registration form (name, email, password, confirm password)
- Validate password strength
- Submit to backend
- On success, redirect to organization creation page

---

## 03. Organization Creation

### Backend Implementation
1. **Create Organization Endpoint** (`POST /api/organizations`)
   - Accept: name, description, slug
   - Validate:
     - Slug is unique
     - Name is provided
   - Create organization record with `owner_id = auth()->user()->id`
   - Update user record: set `organization_id` to newly created org
   - Return organization data with redirect URL

2. **Slug Generation**
   - Auto-generate from name or accept custom slug
   - Ensure uniqueness with database constraint

### Frontend Implementation
- Show form for organization details
- Generate slug automatically from name
- Submit to backend
- On success, redirect to admin dashboard

---

## 04. User Registration Flow

### Backend Implementation
1. **Registration Endpoint** (`POST /api/auth/register`)
   - Accept: name, email, password, organization_id
   - Validate:
     - Email uniqueness
     - Organization exists
   - Create user with:
     - `role = 'USER'`
     - `status = 'PENDING'`
     - `organization_id` = provided org
   - Send notification to organization admin
   - Return success message

2. **Pending Status Handling**
   - Create middleware to block access for PENDING users
   - Return 403 Forbidden with message "Awaiting admin approval"

### Frontend Implementation
- Show registration form with organization selector
- Fetch available organizations (public list or via slug)
- Display pending approval message after registration

---

## 05. Admin Dashboard - Pending Requests

### Backend Implementation
1. **Fetch Pending Users Endpoint** (`GET /api/organizations/{org_id}/pending-users`)
   - Middleware: Check user is ORG_ADMIN and belongs to org_id
   - Query: `users WHERE organization_id = {org_id} AND status = 'PENDING'`
   - Return: List of pending user requests with registration date

2. **Authorization**
   - Ensure requesting user is admin of the organization
   - Use middleware: `CheckAdminOfOrganization`

### Frontend Implementation
- Display pending user requests in a table
- Show: name, email, registration date
- Action buttons: Approve, Reject
- Filter/search functionality

---

## 06. Approve User Request

### Backend Implementation
1. **Approve User Endpoint** (`POST /api/users/{user_id}/approve`)
   - Middleware: Check ORG_ADMIN of user's organization
   - Validate: User status is PENDING
   - Update user:
     - `status = 'ACTIVE'`
     - `role = 'USER'` (if not already set)
   - Send approval email notification
   - Return success response

2. **Email Notification**
   - Queue email job (Laravel Queue)
   - Include login link or temporary token
   - Friendly approval message

### Frontend Implementation
- Confirmation dialog before approval
- Show success message
- Refresh pending users list
- Optional: Display notification history

---

## 07. Reject User Request

### Backend Implementation
1. **Reject User Endpoint** (`POST /api/users/{user_id}/reject`)
   - Middleware: Check ORG_ADMIN of user's organization
   - Validate: User status is PENDING
   - Update user:
     - `status = 'REJECTED'`
   - Send rejection email notification (optional reason)
   - Option: Delete user record or keep for audit trail

2. **Rejection Reason**
   - Accept optional reason in request
   - Store in audit log or separate rejection table

### Frontend Implementation
- Confirmation dialog with optional reason input
- Show success message
- Refresh pending users list

---

## 08. Admin Dashboard - User Management

### Backend Implementation
1. **List Organization Users Endpoint** (`GET /api/organizations/{org_id}/users`)
   - Middleware: Check ORG_ADMIN
   - Query: `users WHERE organization_id = {org_id} AND status = 'ACTIVE'`
   - Return: Paginated list with role, status, join date

2. **Update User Endpoint** (`PUT /api/users/{user_id}`)
   - Middleware: Check ORG_ADMIN of user's organization
   - Allow updates: name, email, role (if needed)
   - Prevent: changing organization_id or creating unauthorized admins

3. **Deactivate User Endpoint** (`POST /api/users/{user_id}/deactivate`)
   - Soft delete or status change to INACTIVE
   - Revoke all tokens

### Frontend Implementation
- Display active users in table
- Columns: name, email, role, joined date, actions
- Pagination and search
- Edit user details (modal or form)
- Deactivate button with confirmation

---

## 09. Attendance Session Management

### Backend Implementation
1. **Create Attendance Session Endpoint** (`POST /api/organizations/{org_id}/attendance-sessions`)
   - Middleware: Check ORG_ADMIN
   - Accept: date, description (optional)
   - Create record: `attendance_sessions`
   - Auto-create empty attendance records for all ACTIVE users in organization
   - Return: Session data with user list

2. **Attendance Record Creation**
   ```sql
   INSERT INTO attendance_records (session_id, user_id, status)
   SELECT {session_id}, user_id, 'ABSENT' (default)
   FROM users WHERE organization_id = {org_id} AND status = 'ACTIVE'
   ```

### Frontend Implementation
- Form to create new session (date picker, optional notes)
- Show confirmation before creating
- Display created sessions list

---

## 10. Mark Attendance Manually

### Backend Implementation
1. **Update Attendance Endpoint** (`PUT /api/attendance-records/{record_id}`)
   - Middleware: Check ORG_ADMIN
   - Accept: status (PRESENT, ABSENT, LATE)
   - Validate: Record exists and session belongs to user's organization
   - Update attendance_records
   - Return: Updated record

2. **Bulk Update Endpoint** (`POST /api/attendance-sessions/{session_id}/bulk-update`)
   - Accept: Array of `{user_id, status}`
   - Validate all records belong to session's organization
   - Update multiple records in single transaction

### Frontend Implementation
- Show session details with user list
- Dropdown/buttons to mark: Present, Absent, Late
- Bulk edit functionality (select multiple users)
- Real-time feedback on changes

---

## 11. Attendance Reports

### Backend Implementation
1. **Session Report Endpoint** (`GET /api/attendance-sessions/{session_id}/report`)
   - Middleware: Check ORG_ADMIN
   - Query: Join users with attendance_records
   - Return: Session details with all user statuses
   - Include: Summary (total present, absent, late)

2. **Organization Report Endpoint** (`GET /api/organizations/{org_id}/attendance-reports`)
   - Accept: date_from, date_to (optional)
   - Return: Summarized data (by date, user, or both)
   - Paginated or downloadable

3. **User Attendance History Endpoint** (`GET /api/users/{user_id}/attendance`)
   - Allow users to view own attendance only
   - Middleware: Check user owns the record or is admin
   - Return: List of attendance records with dates and statuses

### Frontend Implementation
- Display reports with filters (date range, user)
- Show charts/graphs (daily presence rate, user-wise summary)
- Export to CSV/PDF functionality
- User can view own attendance history

---

## 12. Multi-Tenant Security - Middleware Implementation

### Backend Implementation
1. **Authenticate Middleware**
   ```php
   // Verify JWT token validity
   // Extract user and organization data from token
   // Reject if token expired or invalid
   ```

2. **CheckRole Middleware**
   ```php
   // Verify user has required role
   // Example: CheckRole:ORG_ADMIN
   // Reject if unauthorized
   ```

3. **CheckOrganization Middleware**
   ```php
   // Verify user belongs to requested organization
   // Extract {org_id} from route and compare with user's organization_id
   // Reject if mismatch (403 Forbidden)
   ```

4. **Apply Globally or Per-Route**
   - Protect all `/api/organizations/{org_id}/*` routes
   - Ensure every query filters by user's organization_id

### Example Query Pattern
```php
// WRONG - exposes data from all organizations
$users = User::all();

// CORRECT - filters by authenticated user's organization
$users = User::where('organization_id', auth()->user()->organization_id)->get();
```

---

## 13. API Response Format Standardization

### Backend Implementation
1. **Response Wrapper Class**
   ```php
   return response()->json([
       'success' => true,
       'message' => 'Operation successful',
       'data' => $data,
       'errors' => null
   ], 200);
   ```

2. **Error Response Format**
   ```php
   return response()->json([
       'success' => false,
       'message' => 'Validation failed',
       'data' => null,
       'errors' => ['email' => 'Already exists']
   ], 422);
   ```

3. **Exception Handler**
   - Catch all exceptions globally
   - Return consistent error format
   - Log errors for debugging

### Frontend Implementation
- Create HTTP service wrapper
- Normalize all responses
- Handle error messages consistently

---

## 14. Frontend Authentication Flow

### Components Needed
1. **Login Page** - Email & password form
2. **Admin Registration** - Name, email, password
3. **User Registration** - Name, email, password, organization selector
4. **Organization Creation** - Name, description, slug
5. **Protected Routes** - Redirect to login if no token
6. **Role-Based Navigation** - Show different menus for admin vs user

### State Management
- Store user data and token in global state (Vuex, Redux, Context API)
- Persist token in secure storage
- Clear on logout
- Handle token refresh automatically

---

## 15. Database Migrations

### Tables Schema
```sql
-- users table
CREATE TABLE users (
  id INT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(255),
  email VARCHAR(255) UNIQUE,
  password_hash VARCHAR(255),
  role ENUM('ORG_ADMIN', 'USER') DEFAULT 'USER',
  status ENUM('PENDING', 'ACTIVE', 'REJECTED') DEFAULT 'PENDING',
  organization_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP,
  FOREIGN KEY (organization_id) REFERENCES organizations(id)
);

-- organizations table
CREATE TABLE organizations (
  id INT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(255),
  slug VARCHAR(255) UNIQUE,
  description TEXT,
  owner_id INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP,
  FOREIGN KEY (owner_id) REFERENCES users(id)
);

-- attendance_sessions table
CREATE TABLE attendance_sessions (
  id INT PRIMARY KEY AUTO_INCREMENT,
  organization_id INT,
  session_date DATE,
  description TEXT,
  created_by INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP,
  FOREIGN KEY (organization_id) REFERENCES organizations(id),
  FOREIGN KEY (created_by) REFERENCES users(id)
);

-- attendance_records table
CREATE TABLE attendance_records (
  id INT PRIMARY KEY AUTO_INCREMENT,
  session_id INT,
  user_id INT,
  status ENUM('PRESENT', 'ABSENT', 'LATE') DEFAULT 'ABSENT',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP,
  FOREIGN KEY (session_id) REFERENCES attendance_sessions(id),
  FOREIGN KEY (user_id) REFERENCES users(id),
  UNIQUE KEY unique_session_user (session_id, user_id)
);

-- Add indexes for performance
CREATE INDEX idx_users_org ON users(organization_id);
CREATE INDEX idx_sessions_org ON attendance_sessions(organization_id);
CREATE INDEX idx_records_session ON attendance_records(session_id);
CREATE INDEX idx_records_user ON attendance_records(user_id);
```

---

## 16. Testing & Deployment

### Backend Testing
1. **Unit Tests**
   - Test auth service (login, registration)
   - Test approval workflow
   - Test attendance marking logic

2. **Integration Tests**
   - Test full registration flow
   - Test multi-tenant data isolation
   - Test API endpoints with auth

3. **Security Tests**
   - Test cross-organization access (should fail)
   - Test token expiration
   - Test role-based access

### Frontend Testing
- Component tests (forms, buttons)
- E2E tests (complete user flows)
- Test on multiple browsers

### Deployment Checklist
- Environment variables configured (.env)
- Database migrations run
- JWT secret key set
- CORS configured properly
- HTTPS enabled
- Rate limiting enabled
- Error logging configured

---

## Summary Flow Diagram

```
User Registration
  └─> User marked as PENDING
      └─> Admin Reviews Dashboard
          ├─> APPROVE → User status → ACTIVE (can login)
          └─> REJECT → User status → REJECTED (access denied)

Admin Registration
  └─> Admin marked as ACTIVE
      └─> Create Organization
          └─> Redirect to Admin Dashboard
              └─> Can now manage users and attendance
```

---

## Scalability Considerations

1. **Database Optimization**
   - Add indexes on frequently queried columns
   - Partition attendance tables by date or organization
   - Archive old attendance records

2. **Caching**
   - Cache organization data (Redis)
   - Cache user roles and permissions
   - Invalidate on changes

3. **Background Jobs**
   - Queue email notifications
   - Schedule nightly report generation
   - Cleanup expired tokens

4. **API Performance**
   - Implement pagination for large datasets
   - Use select() to fetch only needed columns
   - Add request rate limiting

5. **Future Multi-Tenancy**
   - Add SUPER_ADMIN role for platform admins
   - Implement cross-organization reporting (for super admins only)
   - Add organization-level feature toggles
