# Gmail SMTP Setup - Quick Checklist

## ✅ What's Been Completed

### 1. **Configuration Updated** (`includes/config.php`)
   - Added Gmail SMTP settings
   - Set SMTP Host: `smtp.gmail.com`
   - Set SMTP Port: `587` (TLS)
   - Ready for Gmail credentials

### 2. **Email Mailer Created** (`includes/mailer.php`)
   - Full SMTP implementation with TLS support
   - HTML email formatting
   - Automatic fallback to PHP mail()
   - Bulk email sending capability
   - Error handling and logging

### 3. **Auth Updated** (`includes/auth.php`)
   - Mailer automatically loaded on every request

### 4. **Notices System Enhanced** (`clerk/notices.php`)
   - Checkbox to send emails: "Send email to all active students"
   - HTML-formatted professional emails
   - Tracks sent/failed count in audit logs
   - Personalized emails with student names

### 5. **Documentation Created** (`GMAIL_SMTP_SETUP.md`)
   - Complete setup guide
   - Step-by-step Gmail configuration
   - Troubleshooting guide
   - Testing instructions

---

## 📋 What You Need to Do

### Step 1: Prepare Gmail Account
- [ ] Ensure your Gmail has 2-Step Verification enabled
- [ ] Generate an App Password in Google Account settings
- [ ] Copy the 16-character App Password (e.g., `xdcd ddcc ddff zzcv`)

### Step 2: Update Configuration
Edit `includes/config.php` - Replace:
```
Line 19:  'your-email@gmail.com'  →  your actual Gmail address
Line 20:  'xdcd ddcc ddff zzcv'   →  your App Password (keep spaces)
Line 21:  'your-email@gmail.com'  →  your actual Gmail address
```

**Example:**
```php
define('SMTP_USER',      'student.office@gmail.com');
define('SMTP_PASS',      'xdcd ddcc ddff zzcv');
define('SMTP_FROM',      'student.office@gmail.com');
```

### Step 3: Test Configuration
1. Create `test-email.php` in root with test code (see GMAIL_SMTP_SETUP.md)
2. Visit: `http://localhost/BitPolyOffice/test-email.php`
3. Check if test email arrives
4. Delete `test-email.php` when done

### Step 4: Verify in Database
Make sure students have email addresses:
```sql
SELECT COUNT(*) as total_students FROM users 
WHERE role='student' AND is_active=1 AND email IS NOT NULL;
```

---

## 🚀 How to Use

### For Clerks:
1. Go to **Clerk Dashboard** → **Notice Board**
2. Click **"Post Notice"**
3. Fill in Title and Content
4. Check: ☑ **"Send email to all active students"**
5. Click **"Post Notice"**
6. System will send emails to all active students automatically

### Email Features:
- ✓ Professional HTML formatting
- ✓ Personalized with student names
- ✓ Includes notice title and content
- ✓ Shows who posted and when
- ✓ Secure TLS encryption

---

## 📊 Monitoring & Logs

### Check Email Logs
```sql
SELECT * FROM audit_logs 
WHERE ref_type='notice' AND action LIKE '%Email%' 
ORDER BY created_at DESC LIMIT 10;
```

### Check Notice History
```sql
SELECT * FROM notices 
WHERE email_sent=1 
ORDER BY created_at DESC;
```

---

## ⚠️ Common Issues & Solutions

| Issue | Solution |
|-------|----------|
| Connection fails | Check port 587 not blocked, verify Gmail 2FA enabled |
| Authentication error | Use 16-char App Password with spaces, not regular password |
| Emails not sending | Set `SMTP_ENABLED=true`, check student emails in database |
| Emails to spam | Gmail reputation warming period, check sender email legitimacy |

---

## 🔒 Security Reminders

- ✓ App Password is unique to this app only
- ✓ Can be revoked anytime from Google Account
- ✓ Use environment variables for production
- ✓ Never commit credentials to Git
- ✓ TLS encryption protects credentials in transit

---

## 📁 Files Modified/Created

| File | Action | Purpose |
|------|--------|---------|
| `includes/config.php` | Modified | Added SMTP configuration |
| `includes/mailer.php` | Created | Gmail SMTP implementation |
| `includes/auth.php` | Modified | Added mailer include |
| `clerk/notices.php` | Modified | Enhanced email sending |
| `GMAIL_SMTP_SETUP.md` | Created | Detailed setup guide |

---

## ✅ Ready to Use

Once you update `includes/config.php` with your Gmail credentials, the system is ready!

**Questions?** See `GMAIL_SMTP_SETUP.md` for detailed instructions and troubleshooting.
