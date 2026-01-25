# Script Profile ISOLIR - Auto Delete Scheduler

## Description
This script is used on the ISOLIR profile to delete the auto-expiry scheduler that was previously created when a user logs in using the isolir profile.

## How It Works
1. When a user logs in using the ISOLIR profile, this script will be executed
2. The script will search for a scheduler with the name "exp-username"
3. If a scheduler is found, it will be automatically deleted
4. Activity logs will be recorded in the system log

## Usage Instructions

### 1. Create ISOLIR Profile
- Open **PPP → Profiles → Add**
- Create a new profile with the name "ISOLIR" (or another name)
- Set a very low rate limit (e.g., 64k/64k)
- **DO NOT** check "Enable Auto Isolir" on this profile

### 2. Add Script
Copy the following script to the **Script (On-Up)** field:

```
:local pengguna $"user"; :local date [/system clock get date]; :local time [/system clock get time]; :log warning "User $pengguna login menggunakan profile ISOLIR pada $time tanggal $date"; :local schedulerName "$pengguna"; :local schedulerID [/system scheduler find name=$schedulerName]; :if ($schedulerID != "") do={ /system scheduler remove $schedulerID; :log info "Scheduler '$schedulerName' berhasil dihapus karena user $pengguna menggunakan profile isolir"; } else={ :log info "Tidak ada scheduler '$schedulerName' yang perlu dihapus untuk user $pengguna"; }
```

### 3. Use ISOLIR Profile
- This profile will be used by the Auto Isolir system
- When users are isolated, they will be moved to this profile
- The script will automatically delete existing schedulers

## Complete Workflow

1. **Normal User Login** → Normal profile with Auto Isolir → Scheduler created
2. **Time Expired** → User moved to ISOLIR Profile → Scheduler automatically deleted
3. **User Logs In Again** → Stays on ISOLIR Profile → No new scheduler

## Generated Logs

### When User Logs In with ISOLIR Profile:
```
warning User john_doe login using ISOLIR profile at 14:30:25 date dec/09/2025
info Scheduler 'john_doe' successfully deleted because user john_doe is using isolir profile
info User john_doe comment updated: scheduler deleted
```

### If No Scheduler Exists:
```
warning User john_doe login using ISOLIR profile at 14:30:25 date dec/09/2025
info No scheduler 'john_doe' needs to be deleted for user john_doe
info User john_doe comment updated: isolir login without scheduler
```

## Generated User Comments

### When Auto Isolir Scheduler is Created:
```
Comment: AUTO-ISOLIR: Scheduler created on dec/09/2025 14:30:25, expire 30d
```

### When Scheduler is Deleted (Login with ISOLIR Profile):
```
Comment: ISOLIR: Scheduler deleted on dec/09/2025 15:45:10
```

### When ISOLIR Login Without Scheduler:
```
Comment: ISOLIR: Login with isolir profile on dec/09/2025 15:45:10
```

## Benefits
- ✅ Prevents scheduler conflicts
- ✅ Cleans up unused schedulers
- ✅ Clear activity logs
- ✅ Automatic without manual intervention
- ✅ **Tracking via user comments** - Auto-isolir status is recorded in user comments
- ✅ **Easy monitoring** - Admins can see user status from comments

## Important Notes
- This script is ONLY for ISOLIR profile
- DO NOT use on normal profiles that have Auto Isolir
- Ensure scheduler name follows the format "username" (without prefix)
