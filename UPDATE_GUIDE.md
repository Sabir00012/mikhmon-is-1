# Auto-Update System

## 📥 Auto-Update Feature from GitHub

The MikhMon Agent system is now equipped with an **Auto-Update** feature that makes it easy for you to get the latest version directly from the GitHub repository.

---

## 🚀 How to Use

### **Method 1: Via Browser (Recommended)**

1. **Login as Admin** in the MikhMon system
2. **Access URL**: `http://your-domain.com/update.php`
3. **Click the "Start Update" button**
4. **Wait for the process to complete** (automatic download, backup, and update)
5. **Done!** The system will redirect to the dashboard

### **Method 2: Via Command Line** *(Coming Soon)*

```bash
php update.php --auto
```

---

## 🛡️ Protected Files

The following files **WILL NOT BE UPDATED** (your configuration remains safe):

- ✅ `include/db_config.php` - Database configuration
- ✅ `update.php` - The update script itself
- ✅ `.git/` - Git folder (if any)
- ✅ `backups/` - Backup folder
- ✅ `logs/` - Log folder
- ✅ `cache/` - Cache folder

---

## 📦 What Happens During Update

### **Automatic Process:**

1. **📋 Automatic Backup**
   - All system files are backed up to the `backups/` folder
   - Format: `backup_YYYY-MM-DD_HH-MM-SS.zip`
   
2. **📥 Download from GitHub**
   - Download ZIP from repository: `alijayanet/mikhmon-agent`
   - Branch: `main`
   
3. **📦 Extract Files**
   - Extract ZIP file to temporary folder
   
4. **🔄 Update Files**
   - Copy all new files
   - **Skip** protected files
   
5. **🧹 Cleanup**
   - Delete temporary files
   - Delete downloaded ZIP

---

## ⚠️ Important Notes

### **Before Update:**

- ✅ Ensure no users are currently using the system
- ✅ Ensure stable internet connection
- ✅ Ensure sufficient disk space for backup

### **If Update Fails:**

1. **Backup saved in** `backups/backup_YYYY-MM-DD_HH-MM-SS.zip`
2. **Manual restore:**
   - Extract backup file
   - Copy to root folder
   - Overwrite all files
3. **Try updating again** or contact support

---

## 🔧 Configuration

Edit file `update.php` to change:

```php
// GitHub Repository
define('GITHUB_REPO', 'alijayanet/mikhmon-agent');

// Branch to use
define('GITHUB_BRANCH', 'main'); // or 'master'

// Excluded files
$excludedFiles = [
    'include/db_config.php',
    // add other files if needed
];
```

---

## 📊 Update Monitoring

### **Update Log:**

All update processes are displayed in real-time in the browser:

```
🚀 Starting update process...
💾 Creating backup...
✅ Backup created: backup_2025-12-15_13-25-00.zip (1234 files)
📥 Downloading from GitHub...
✅ Download complete
📦 Extracting files...
✅ Files extracted
🔄 Updating files...
⏭️ Skipped: include/db_config.php (protected)
✅ Update complete: 1230 files updated, 4 files skipped
🧹 Cleaning up...
✅ Cleanup complete
✅ UPDATE COMPLETED SUCCESSFULLY!
```

---

## 🆘 Troubleshooting

### **Error: "Failed to download update"**

**Causes:**
- Internet connection issues
- GitHub repository not accessible
- Firewall blocking

**Solutions:**
- Check internet connection
- Try again later
- Ensure firewall allows GitHub access

### **Error: "Failed to create backup ZIP"**

**Causes:**
- Disk space full
- Insufficient folder permissions

**Solutions:**
- Free up disk space
- Set `backups/` folder permission to 755

### **Error: "Permission denied"**

**Causes:**
- Insufficient file/folder permissions

**Solutions:**
```bash
chmod 755 -R /path/to/mikhmon-15
chown www-data:www-data -R /path/to/mikhmon-15
```

---

## 📱 Quick Access

### **Add Link in Admin Menu:**

Edit your admin sidebar/menu file:

```php
<a href="update.php">
    <i class="fa fa-cloud-download"></i> System Update
</a>
```

### **Or create a shortcut:**

```html
<a href="/update.php" class="btn btn-primary">
    <i class="fa fa-refresh"></i> Check for Updates
</a>
```

---

## 📝 Change Log

### **Version 1.0.0** (2025-12-15)

- ✅ Auto-download from GitHub
- ✅ Automatic backup before update
- ✅ Configuration file protection
- ✅ Real-time update progress
- ✅ Rollback support via backup

---

## 📞 Support

If you experience problems during update:

- **GitHub Issues**: https://github.com/alijayanet/mikhmon-agent/issues
- **Email Support**: (insert support email)
- **Telegram**: (insert channel/group)

---

## ⚖️ License

Same as MikhMon Agent main license.

---

**Developed with ❤️ by MikhMon Team**


