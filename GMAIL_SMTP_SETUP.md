# Gmail SMTP Setup Guide

This guide explains how to configure Gmail SMTP for sending notification emails to students.

## Prerequisites

- A Gmail account
- 2-Step Verification enabled on your Gmail account
- An App Password (not your regular Gmail password)

## Step 1: Enable 2-Step Verification on Gmail

1. Go to [myaccount.google.com](https://myaccount.google.com)
2. Click on **Security** in the left menu
3. Scroll to **How you sign in to Google**
4. Click on **2-Step Verification** and follow the setup process

## Step 2: Generate an App Password

1. After enabling 2-Step Verification, go back to [myaccount.google.com/security](https://myaccount.google.com/security)
2. Scroll to **How you sign in to Google**
3. Click on **App passwords** (this option only appears after 2-Step Verification is enabled)
4. Select **Mail** and **Windows Computer** (or your device)
5. Click **Generate**
6. Google will show you a 16-character password (example: `xdcd ddcc ddff zzcv`)
7. Copy this password

## Step 3: Update Configuration

Edit `includes/config.php` and update the Email settings:

```php
// ─── Email (Gmail SMTP) ───────────────────────────────────
define('SMTP_HOST',      'smtp.gmail.com');
define('SMTP_PORT',      587);
define('SMTP_USER',      'your-email@gmail.com');     // Your Gmail address
define('SMTP_PASS',      'xdcd ddcc ddff zzcv');      // Your App Password (16 chars with spaces)
define('SMTP_FROM',      'your-email@gmail.com');     // Your Gmail address
define('SMTP_FROM_NAME', 'BitPolyOffice');             // Display name
define('SMTP_ENABLED',   true);                        // Set to false to disable
```

### Configuration Details:

| Setting | Value | Notes |
|---------|-------|-------|
| `SMTP_HOST` | `smtp.gmail.com` | Gmail's SMTP server |
| `SMTP_PORT` | `587` | TLS port for Gmail |
| `SMTP_USER` | Your Gmail email | The account sending emails |
| `SMTP_PASS` | App Password | 16-character password with spaces (e.g., `xdcd ddcc ddff zzcv`) |
| `SMTP_FROM` | Your Gmail email | Return email address |
| `SMTP_FROM_NAME` | `BitPolyOffice` | Display name in emails |
| `SMTP_ENABLED` | `true` | Enable/disable email sending |

## Step 4: Test Email Configuration

### Manual Testing

Create a test file `test-email.php` in the root directory:

```php
<?php
require_once 'includes/auth.php';

$mailer = new Mailer();
$result = $mailer->send(
    'test@example.com',           // Change to your test email
    'BitPolyOffice Test Email',
    'This is a test email from BitPolyOffice SMTP setup.',
    false
);

if ($result) {
    echo "✓ Email sent successfully!";
} else {
    echo "✗ Email failed to send. Check SMTP settings and logs.";
}
?>
```

Then access: `http://localhost/BitPolyOffice/test-email.php`

### Check PHP Error Logs

If emails fail to send, check:
- `php_error_log` in your XAMPP logs folder
- The application's error messages

## How It Works

### When a Clerk Posts a Notice:

1. Clerk clicks "Post Notice" in the Clerk Dashboard
2. A checkbox appears: **"Send email to all active students"**
3. If checked, the system:
   - Fetches all active students with valid emails
   - Generates an HTML-formatted email
   - Sends email via Gmail SMTP to each student
   - Logs the action in audit_logs with success/failure count

### Email Features:

- **Rich HTML formatting** - Professional-looking emails
- **Personalized** - Each email addresses the student by name
- **SMTP Secure Connection** - Uses TLS encryption
- **Fallback Support** - Falls back to PHP mail() if SMTP fails
- **Bulk Sending** - Sends to multiple students efficiently
- **Audit Trail** - All email sending is logged

## Troubleshooting

### Issue: "SMTP Connection Failed"
- Verify Gmail address and App Password are correct
- Ensure 2-Step Verification is enabled
- Check if port 587 is not blocked by firewall
- Try disabling any antivirus that might block mail connections

### Issue: "Authentication Failed"
- Make sure you're using an **App Password** (16 characters), not your regular Gmail password
- App Password should have spaces: `xdcd ddcc ddff zzcv`
- Regenerate the App Password and try again

### Issue: "Emails not sending but no errors"
- Check `SMTP_ENABLED` is set to `true` in config.php
- Verify student email addresses are valid and not empty
- Check the audit_logs table to see send/fail counts
- Enable error logging to see detailed error messages

### Issue: "Less secure apps" error
- Google automatically enabled App Passwords when you set up 2-Step Verification
- You don't need to enable "Less secure app access" anymore
- Just use the App Password method

## Disable Email Sending (if needed)

If you want to temporarily disable email sending, edit `includes/config.php`:

```php
define('SMTP_ENABLED', false);  // Set to false to disable
```

## Security Best Practices

1. **Never commit config.php with real credentials to version control**
2. **Use environment variables** for production (optional enhancement):
   ```php
   define('SMTP_USER', getenv('GMAIL_USER') ?: 'your-email@gmail.com');
   define('SMTP_PASS', getenv('GMAIL_PASS') ?: 'xdcd ddcc ddff zzcv');
   ```

3. **Keep App Password private** - Only share with trusted administrators
4. **Regenerate App Password** if you suspect it's been compromised
5. **Monitor Gmail account** for unusual activity

## Additional Notes

- App Passwords can be revoked anytime from your Google Account settings
- Each revoked password immediately stops working
- You can create multiple App Passwords for different applications
- The 16-character App Password includes spaces but those are ignored when entered

---

**Need Help?**

If notifications aren't sending:
1. Check `includes/config.php` for correct SMTP settings
2. Review PHP error logs
3. Verify student email addresses in the database
4. Test with `test-email.php` file
