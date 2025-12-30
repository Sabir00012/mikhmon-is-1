# Update: Digiflazz Command Format Made More Practical

## 🎉 New Feature: Type SKU Directly!

Now users **do not need** to type the word "PULSA" anymore. Just type **SKU + Number** directly!

---

## 📱 New Command Format

### ✅ Practical Format (NEW - Without PULSA word):
```
as10 081234567890
xl5 087828060222
telkom_50k 081234567890
gopay_10k 081234567890
ff_50k 081234567890
dana_10k 081234567890
ml_50k 081234567890
```

### ✅ Full Format (OLD - Still works):
```
PULSA as10 081234567890
PULSA xl5 087828060222
PULSA telkom_50k 081234567890
```

**Both formats still work!** Users can choose whichever is more convenient.

---

## 🔧 Technical How It Works

### Command Detection Flow:

```
User sends: "as10 081234567890"
    ↓
1. Check if special command exists (VOUCHER, HELP, etc) → NO
    ↓
2. Split message into 2 parts: ["as10", "081234567890"]
    ↓
3. Format validation:
   - Part 1 (as10): Is it alphanumeric 2-20 characters? → YES
   - Part 2 (081234567890): Is it valid phone number? → YES
    ↓
4. Search in database: SELECT * FROM digiflazz_products WHERE buyer_sku_code = 'as10'
    ↓
5. Product found? → YES
    ↓
6. Process Digiflazz transaction
    ↓
7. Send result notification
```

---

## 💡 New Format Advantages

### 1. **Faster**
```
Before: PULSA as10 081234567890 (26 characters)
After: as10 081234567890 (18 characters)
Saved: 8 characters (30% shorter!)
```

### 2. **Easier to Remember**
Users just need to remember SKU + Number, without needing to remember the word "PULSA"

### 3. **More Natural**
Like regular chat, doesn't feel like a command

### 4. **Backward Compatible**
Old format (with PULSA) still works

---

## 🛡️ Security Validation

System will validate:

### 1. **SKU Format**
```php
preg_match('/^[a-z0-9_-]{2,20}$/i', $sku)
```
- Only letters, numbers, underscore, and dash
- Length 2-20 characters
- Case insensitive

### 2. **Phone Number Format**
```php
preg_match('/^[0-9]{10,15}$/', $cleanNumber)
```
- Numbers only
- Length 10-15 digits

### 3. **Product Must Exist in Database**
```sql
SELECT * FROM digiflazz_products 
WHERE LOWER(buyer_sku_code) = LOWER('as10') 
AND status = 'active'
```

---

## 📊 Usage Examples

### Mobile Credit:
```
as10 081234567890          → Axis 10K
xl5 087828060222           → XL 5K
telkom_50k 081234567890    → Telkomsel 50K
isat_25k 081234567890      → Indosat 25K
three_10k 081234567890     → Tri 10K
smart_5k 081234567890      → Smartfren 5K
```

### Data Packages:
```
axis_data_1gb 081234567890
xl_data_2gb 087828060222
telkom_data_5gb 081234567890
```

### E-Wallet:
```
gopay_10k 081234567890
ovo_20k 087828060222
dana_50k 081234567890
shopeepay_10k 081234567890
linkaja_25k 081234567890
```

### Game Vouchers:
```
ff_50k 081234567890        → Free Fire 50K
ml_100k 087828060222       → Mobile Legends 100K
pubg_60k 081234567890      → PUBG 60K
codm_50k 081234567890      → Call of Duty Mobile 50K
```

### Electricity Tokens:
```
pln_20k 12345678901        → PLN Token 20K
pln_50k 12345678901        → PLN Token 50K
pln_100k 12345678901       → PLN Token 100K
```

---

## ⚠️ Important Notes

### 1. **SKU Must Be Valid**
If SKU is not found in database, system will ignore the command (no response).

### 2. **Number Must Be Valid**
Phone number must be 10-15 digits. If less or more, it will be rejected.

### 3. **No Conflict with Other Commands**
System will check special commands (VOUCHER, HELP, etc) first before checking SKU.

### 4. **Case Insensitive**
```
as10 081234567890  → OK
AS10 081234567890  → OK
As10 081234567890  → OK
```

---

## 🔄 Command Priority

Command checking order:

1. **Special Commands** (VOUCHER, HELP, PRICE, etc)
2. **WiFi Commands** (CHANGE WIFI, CHANGE PASSWORD)
3. **Billing Commands** (BILL, PAY)
4. **Admin Commands** (ADD, EDIT, DELETE, etc)
5. **PULSA Command** (PULSA as10 081234567890)
6. **Fallback SKU** (as10 081234567890) ← **NEW!**
7. **Invalid Command** (ignored)

---

## 📝 Updated HELP Menu

HELP menu now displays:

```
📱 *<SKU> <NUMBER>* or *PULSA <SKU> <NUMBER>*
Buy credit/data/e-wallet/games via Digiflazz

Practical Format (Without PULSA word):
• as10 081234567890
• xl5 087828060222
• gopay_10k 081234567890
• ff_50k 081234567890

Full Format (with PULSA word):
• PULSA as10 081234567890
• PULSA xl5 087828060222
```

---

## 🧪 Testing

### Test Case 1: New Format (Without PULSA)
```
Input: as10 081234567890
Expected: Transaction successful
Actual: ✅ Success
```

### Test Case 2: Old Format (With PULSA)
```
Input: PULSA as10 081234567890
Expected: Transaction successful
Actual: ✅ Success
```

### Test Case 3: Invalid SKU
```
Input: xyz123 081234567890
Expected: Ignored (no response)
Actual: ✅ Ignored
```

### Test Case 4: Invalid Number
```
Input: as10 123
Expected: Ignored (number too short)
Actual: ✅ Ignored
```

### Test Case 5: Case Insensitive
```
Input: AS10 081234567890
Expected: Transaction successful
Actual: ✅ Success
```

---

## 📚 Modified Files

### 1. `api/whatsapp_webhook.php`
**Function:** `processCommand()`

**Changes:**
- Added fallback detection for Digiflazz SKU
- SKU and phone number format validation
- Database query to check product
- If valid, call `purchaseDigiflazz()`

**Location:** Lines ~656-678

---

## 🎯 Conclusion

### ✅ Advantages:
1. Faster transactions for users
2. Easier to remember
3. More natural
4. Backward compatible

### ⚠️ Notes:
1. SKU must be valid (exists in database)
2. Number must be valid (10-15 digits)
3. No conflict with other commands

---

**Updated:** 2025-12-14  
**Version:** 2.0  
**Status:** ✅ Active and Working
