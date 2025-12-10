# User API Guide

## Base URL
`/api/users.php`

## Endpoints

### 1. Register a New User (POST)

**URL:** `/api/users.php`  
**Method:** `POST`  
**Content-Type:** `application/json`

**Request Body:**
```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "securepassword123",
  "role": "editor",
  "banned": false
}
```

**Fields:**
- `name` (required): User's full name
- `email` (required): Valid email address (must be unique)
- `password` (required): Password (minimum 6 characters)
- `role` (optional): One of `admin`, `editor`, or `viewer` (default: `editor`)
- `banned` (optional): Boolean, default `false`

**Success Response (201):**
```json
{
  "data": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "role": "editor",
    "banned": 0,
    "created_at": "2024-01-15 10:30:00",
    "updated_at": "2024-01-15 10:30:00"
  }
}
```

**Error Response (422):**
```json
{
  "error": "Validation error",
  "details": {
    "email": "Email already exists",
    "password": "Password must be at least 6 characters"
  }
}
```

---

### 2. Get All Users (GET)

**URL:** `/api/users.php`  
**Method:** `GET`

**Success Response (200):**
```json
{
  "data": [
    {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "role": "editor",
      "banned": 0,
      "created_at": "2024-01-15 10:30:00",
      "updated_at": "2024-01-15 10:30:00"
    }
  ]
}
```

---

### 3. Get Single User (GET)

**URL:** `/api/users.php?id=1`  
**Method:** `GET`

**Success Response (200):**
```json
{
  "data": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "role": "editor",
    "banned": 0,
    "created_at": "2024-01-15 10:30:00",
    "updated_at": "2024-01-15 10:30:00"
  }
}
```

**Error Response (404):**
```json
{
  "error": "User not found"
}
```

---

### 4. Update User (PATCH/PUT)

**URL:** `/api/users.php?id=1`  
**Method:** `PATCH` or `PUT`  
**Content-Type:** `application/json`

**Request Body (all fields optional):**
```json
{
  "name": "Jane Doe",
  "email": "jane@example.com",
  "password": "newpassword123",
  "role": "admin",
  "banned": false
}
```

**Note:** To update password, include it in the body. To keep current password, omit the field.

**Success Response (200):**
```json
{
  "data": {
    "id": 1,
    "name": "Jane Doe",
    "email": "jane@example.com",
    "role": "admin",
    "banned": 0,
    "created_at": "2024-01-15 10:30:00",
    "updated_at": "2024-01-15 10:35:00"
  }
}
```

---

### 5. Delete User (DELETE)

**URL:** `/api/users.php?id=1`  
**Method:** `DELETE`

**Success Response (200):**
```json
{
  "status": "deleted"
}
```

---

## Postman Examples

### Register User
1. Method: `POST`
2. URL: `http://your-domain.com/api/users.php`
3. Headers:
   - `Content-Type: application/json`
4. Body (raw JSON):
```json
{
  "name": "Admin User",
  "email": "admin@rcs.edu.eg",
  "password": "admin123",
  "role": "admin",
  "banned": false
}
```

### Get All Users
1. Method: `GET`
2. URL: `http://your-domain.com/api/users.php`

### Update User
1. Method: `PATCH`
2. URL: `http://your-domain.com/api/users.php?id=1`
3. Headers:
   - `Content-Type: application/json`
4. Body (raw JSON):
```json
{
  "role": "admin",
  "banned": false
}
```

### Delete User
1. Method: `DELETE`
2. URL: `http://your-domain.com/api/users.php?id=1`

---

## Notes

- Passwords are automatically hashed using PHP's `password_hash()` function
- Email addresses must be unique
- Roles must be one of: `admin`, `editor`, `viewer`
- The `banned` field accepts boolean values (true/false) or integers (1/0)
- Password field is never returned in responses for security

