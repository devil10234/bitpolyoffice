# 📋 BitPolyOffice v4 - Clean Edition

## ✅ **FIXES & ENHANCEMENTS**

### 1️⃣ **TC Printing** ✓ ALREADY WORKING
Your TC printing functionality is fully functional in `clerk/tc_requests.php`:
- Students upload clearance certificates when applying
- Clerk approves TC applications
- **"Print TC" button** generates PDF (ORIGINAL/DUPLICATE tracking)
- All working perfectly - no changes needed!

### 2️⃣ **Bonafide Session Printing** ✓ FIXED
**Issue:** Session years showed as blanks (20__-20__)  
**Fix:** Updated `includes/pdf_generator.php` to fetch active session from database  
**Result:** Now displays actual session (e.g., "2025-26") on certificates

### 3️⃣ **Enhanced Student Profile** ✓ NEW
Added all TC/Bonafide required fields to student creation:
- Father's Name, Mother's Name
- Date of Birth (date + in words)
- Enrollment No., Admission Reg. No.
- Caste, Religion, Nationality
- Place of Birth, Tahsil, District
- Admission Date

### 4️⃣ **Auto-Refresh Dashboard** ✓ NEW
Clerk dashboard now auto-updates every 10 seconds:
- Live statistics updates via AJAX
- No manual page refresh needed
- Shows last update timestamp
- Smooth animations

### 5️⃣ **Email Notifications** ✓ ENHANCED
Clerk can send automatic emails when posting notices:
- Checkbox: "Send email to all active students"
- Automatic email delivery to all students
- Email tracking and audit logging
- Success confirmation with email count

---

## 📦 **WHAT'S INCLUDED**

### Updated Files:
1. **clerk/add_student.php** - Rich form with all TC/Bonafide fields
2. **clerk/dashboard.php** - Auto-refresh every 10 seconds
3. **clerk/notices.php** - Email notification integration
4. **includes/pdf_generator.php** - Session printing fix for Bonafide

### New Files:
5. **migration_v4_clean.sql** - Database migration (TC fields + email tracking)
6. **README_CLEAN.md** - This documentation
7. **QUICKSTART_CLEAN.md** - 5-minute setup guide

---

## 🚀 **INSTALLATION**

### Step 1: Backup (CRITICAL!)
```bash
# Backup database
mysqldump -u root -p bitpolyoffice_db > backup_$(date +%Y%m%d).sql

# Backup files
cp -r BitPolyOffice BitPolyOffice_backup
```

### Step 2: Run Migration
```bash
mysql -u root -p bitpolyoffice_db < migration_v4_clean.sql
```

### Step 3: Replace Files
Extract and replace these files in your BitPolyOffice directory:
- `clerk/add_student.php`
- `clerk/dashboard.php`
- `clerk/notices.php`
- `includes/pdf_generator.php`

### Step 4: Test
1. Login as clerk
2. Check dashboard auto-refresh (watch the stats update)
3. Post a notice with email enabled
4. Add a new student with full details
5. Generate Bonafide and verify session prints correctly

---

## 📊 **FEATURES**

### ✅ Clerk Dashboard
- **Auto-refresh:** Stats update every 10 seconds
- **Live timestamp:** Shows when last refreshed
- **6 stat cards:** Bonafide Total/Pending, TC Total/Pending, Exam Total/Pending
- **Pending lists:** Quick view of applications needing action
- **No page reload:** Smooth AJAX updates

### ✅ Add Student (Enhanced)
**3 organized sections:**

**1. Login Credentials** (Required)
- Full Name
- Email
- Password
- Roll Number (auto-lowercase username)
- Branch
- Year

**2. Family & Identity** (Optional - for TC/Bonafide)
- Father's Name
- Mother's Name
- Nationality
- Caste
- Religion
- Date of Birth
- D.O.B. in Words

**3. Registration & Address** (Optional - for TC)
- Enrollment No.
- Admission Reg. No.
- Admission Date
- Place of Birth
- Tahsil
- District

### ✅ Notices with Email
- Post notices to students
- **Checkbox:** Send email to all active students
- Auto-sends to all students with valid emails
- Email count tracking
- Audit logging
- Success confirmation

### ✅ Bonafide Certificate
- Auto-fetches active session (2025-26)
- Prints all student details
- Professional format matching BIT template
- Waterproof certificate ID
- Print/Save as PDF

### ✅ TC Certificate
- ORIGINAL/DUPLICATE tracking
- All student fields auto-filled
- Clearance file requirement
- Professional format
- Print count tracking

---

## 🎯 **DAILY WORKFLOW**

### Morning Routine (5 minutes):
1. **Login** → Clerk Dashboard
2. **Check stats** (auto-refreshing)
3. **Review pending** applications
4. **Approve/Process** as needed

### Adding New Student (2 minutes):
1. Click "Add Student"
2. Fill **required fields** (Name, Email, Password, Roll, Branch, Year)
3. *(Optional)* Fill TC/Bonafide fields for pre-filled certificates
4. Click "Create Student"
5. Done! Student can login immediately

### Posting Notice with Email (1 minute):
1. Click "Post Notice"
2. Enter title and content
3. ✓ Check "Send email to all active students"
4. Click "Post"
5. Emails sent automatically! 📧

### Processing Bonafide (30 seconds):
1. Open application
2. Click "Approve"
3. Click "Generate PDF"
4. Certificate opens in new tab with correct session!

### Processing TC (30 seconds):
1. Check clearance file
2. Click "Approve"
3. Click "Print TC"
4. ORIGINAL printed (subsequent prints = DUPLICATE)

---

## ⚙️ **EMAIL CONFIGURATION**

For Gmail SMTP (recommended):

```sql
UPDATE settings SET setting_val='smtp.gmail.com' WHERE setting_key='smtp_host';
UPDATE settings SET setting_val='587' WHERE setting_key='smtp_port';
UPDATE settings SET setting_val='your-email@gmail.com' WHERE setting_key='smtp_username';
UPDATE settings SET setting_val='your-app-password' WHERE setting_key='smtp_password';
UPDATE settings SET setting_val='1' WHERE setting_key='email_notifications_enabled';
```

**Gmail App Password:**
1. Go to Google Account → Security
2. Enable 2-Step Verification
3. Generate "App Password"
4. Use that password in settings

---

## 🔧 **TROUBLESHOOTING**

### Auto-refresh not working?
- Check browser console for errors
- Verify `?ajax=refresh` endpoint returns JSON
- Clear browser cache (Ctrl+F5)

### Email not sending?
- Verify SMTP settings in database
- Check Gmail App Password (not regular password)
- Look in spam folder
- Test PHP mail: `php -r "mail('test@example.com','Test','Body');"`

### Bonafide session still blank?
- Verify migration ran successfully
- Check if sessions table exists
- Ensure there's an active session in database

### Student creation failing?
- Check all required fields filled
- Verify email/roll number not duplicate
- Check database connection

---

## 📞 **SUPPORT**

**Developer:** Devendra Thawari  
**Email:** devendrathawari4444@gmail.com  
**Institution:** Ballarpur Institute of Technology

---

## ✨ **WHAT'S NEW**

✅ TC fields auto-fill from student profile  
✅ Bonafide session prints correctly (2025-26)  
✅ Auto-refresh clerk dashboard (10 sec)  
✅ Email notifications for notices  
✅ Enhanced student creation form  
✅ Professional certificate templates  
✅ ORIGINAL/DUPLICATE TC tracking  

---

**Thank you for using BitPolyOffice! 🎉**
