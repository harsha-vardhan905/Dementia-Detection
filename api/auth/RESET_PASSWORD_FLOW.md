# Reset Password Flow - API Documentation

## Overview
The reset password flow matches the UI shown in the app:
1. User enters email → OTP is sent
2. User sees "Reset Password" screen with OTP and new password fields
3. User submits OTP + new password → Password is reset

## API Endpoints

### 1. Forgot Password (Send OTP)
**Endpoint:** `POST /api/auth/forgot_password.php`

**Request:**
```json
{
  "email": "user@example.com"
}
```

**Response (Success):**
```json
{
  "message": "OTP sent successfully to your registered email",
  "success": true
}
```

**Response (Error - Email not found):**
```json
{
  "message": "Email not registered"
}
```

**Status Codes:**
- `200` - OTP sent successfully
- `400` - Email is required
- `404` - Email not registered
- `422` - Invalid email format
- `500` - Failed to send OTP

---

### 2. Reset Password (Verify OTP + Update Password)
**Endpoint:** `POST /api/auth/reset_password.php`

**Request:**
```json
{
  "email": "user@example.com",
  "otp": "123456",
  "new_password": "newpassword123"
}
```

**Response (Success):**
```json
{
  "message": "Password reset successfully",
  "success": true
}
```

**Response (Error - Invalid OTP):**
```json
{
  "message": "Invalid OTP. Please check the code and try again."
}
```

**Response (Error - OTP Expired):**
```json
{
  "message": "OTP expired. Please request a new OTP."
}
```

**Status Codes:**
- `200` - Password reset successfully
- `400` - Missing fields or password too short (min 8 characters)
- `401` - Invalid OTP or expired
- `403` - OTP was not sent for password reset
- `404` - User not found
- `422` - Invalid email format
- `500` - Failed to reset password

---

## Complete Flow Example

### Step 1: User requests password reset
```bash
POST http://localhost/dementia_early_check/api/auth/forgot_password.php
Content-Type: application/json

{
  "email": "user@example.com"
}
```

**Result:** OTP is sent to email and stored in session

### Step 2: User enters OTP and new password
```bash
POST http://localhost/dementia_early_check/api/auth/reset_password.php
Content-Type: application/json

{
  "email": "user@example.com",
  "otp": "123456",
  "new_password": "newpassword123"
}
```

**Result:** Password is updated if OTP is valid

---

## Alternative: Using send_otp.php

You can also use `send_otp.php` with `purpose: "password_reset"`:

**Request:**
```json
{
  "email": "user@example.com",
  "purpose": "password_reset"
}
```

This works the same as `forgot_password.php`.

---

## Session Management

- OTP is stored in PHP session (`$_SESSION`)
- OTP expires after 5 minutes
- Session is cleared after successful password reset
- OTP can only be used once

## Security Features

1. ✅ Email validation
2. ✅ OTP expiration (5 minutes)
3. ✅ OTP purpose validation (must be 'password_reset')
4. ✅ Password strength (minimum 8 characters)
5. ✅ Password hashing (bcrypt)
6. ✅ Email existence check before sending OTP
7. ✅ Session-based OTP (more secure than database)

---

## Postman Collection

### Forgot Password
```
POST http://localhost/dementia_early_check/api/auth/forgot_password.php
Headers:
  Content-Type: application/json
Body:
{
  "email": "user@example.com"
}
```

### Reset Password
```
POST http://localhost/dementia_early_check/api/auth/reset_password.php
Headers:
  Content-Type: application/json
Body:
{
  "email": "user@example.com",
  "otp": "123456",
  "new_password": "newpassword123"
}
```

---

## Testing Checklist

- [ ] Send OTP to registered email → Should receive email
- [ ] Send OTP to unregistered email → Should get 404 error
- [ ] Reset password with correct OTP → Should succeed
- [ ] Reset password with wrong OTP → Should get 401 error
- [ ] Reset password with expired OTP → Should get 401 error
- [ ] Reset password without requesting OTP first → Should get 401 error
- [ ] Password less than 8 characters → Should get 400 error

