# 📱 WhatsApp Webhook Commands - Complete Documentation

## 📋 Table of Contents

1. [Webhook for Customer/Public](#1-webhook-for-customerpublic)
2. [Webhook for Agent/Admin](#2-webhook-for-agentadmin)
3. [Response Format](#response-format)

---

## 1. Webhook for Customer/Public

**File:** `api/whatsapp_webhook.php`  
**Endpoint:** `http://your-domain/mikhmon/api/whatsapp_webhook.php`

### Available Commands

#### 1.1. BUY - Purchase Voucher

**Format:**
```
BUY <PROFILE_NAME>
```

**Example:**
```
BUY 1HOUR
BUY 3HOURS
BUY 1DAY
BUY 12HOURS
```

**Success Response:**
```
✅ *YOUR VOUCHER*

━━━━━━━━━━━━━━━━━━━━

Hotspot: [Hotspot Name]
Profile: 1HOUR
Username: 1hourabc123
Password: xyz789
Time Limit: 01:00:00
Validity: 1d

Login URL:
http://your-domain/login?username=1hourabc123&password=xyz789

━━━━━━━━━━━━━━━━━━━━

💳 *PAYMENT INFORMATION*
Please transfer to:
BCA: 1234567890
Account Name: Owner Name

Payment confirmation:
WA: 08123456789
```

**Error Response - Profile Not Found:**
```
Package *3HOURS* not found.
Type *PRICE* to see package list.
```

**Error Response - System Maintenance:**
```
System is under maintenance. Please try again later.
```

**Error Response - Connection Failed:**
```
Failed to connect to server. Please try again later.
```

---

#### 1.2. PRICE / PACKAGE / LIST - View Price List

**Format:**
```
PRICE
PACKAGE
LIST
```

**Response:**
```
📋 *WIFI PACKAGE LIST*
*Your Hotspot Name*
━━━━━━━━━━━━━━━━━━━━

*1HOUR*
Validity: 1d
Price: Rp 3,000

*3HOURS*
Validity: 1d
Price: Rp 5,000

*12HOURS*
Validity: 1d
Price: Rp 8,000

*1DAY*
Validity: 1d
Price: Rp 10,000

━━━━━━━━━━━━━━━━━━━━
How to order:
Type: *BUY <PACKAGE_NAME>*
Example: *BUY 1HOUR*
```

**Response Error - System Maintenance:**
```
System is under maintenance.
```

---

#### 1.3. HELP - Get Help

**Format:**
```
HELP
```

**Response:**
```
🤖 *VOUCHER BOT HELP*
━━━━━━━━━━━━━━━━━━━━

*Available commands:*

📋 *PRICE* or *PACKAGE*
View package and price list

🛒 *BUY <PACKAGE_NAME>*
Purchase voucher
Example: BUY 1HOUR

❓ *HELP*
Show this help message

━━━━━━━━━━━━━━━━━━━━
_Contact admin if you have any issues_
```

---

#### 1.4. Unrecognized Command

**Response:**
```
Command not recognized.
Type *HELP* for assistance.
```

---

## 2. Webhook for Agent/Admin

**File:** `api/whatsapp_agent_webhook.php`  
**Endpoint:** `http://your-domain/mikhmon/api/whatsapp_agent_webhook.php`

**Note:** Must be registered as an agent or admin to use these commands.

---

### Agent Commands

#### 2.1. GEN / GENERATE - Generate Voucher (Agent)

**Format:**
```
GEN <PROFILE> <QUANTITY>
GENERATE <PROFILE> <QUANTITY>
```

**Example:**
```
GEN 3HOURS 5
GENERATE 1DAY 10
GEN 12HOURS 1
```

**Success Response:**
```
✅ *VOUCHERS GENERATED SUCCESSFULLY*

Profile: 3HOURS
Quantity: 5 vouchers
Total: Rp 15,000

━━━━━━━━━━━━━━━━━━━━

*Voucher #1*
Username: `AG12AB34CD`
Password: `XY56ZW`

*Voucher #2*
Username: `AG98EF76GH`
Password: `MN12OP`

*Voucher #3*
Username: `AG45IJ89KL`
Password: `QR34ST`

*Voucher #4*
Username: `AG67MN01PQ`
Password: `UV56WX`

*Voucher #5*
Username: `AG23YZ45AB`
Password: `CD78EF`

━━━━━━━━━━━━━━━━━━━━
💰 Your Balance: Rp 85,000
```

**Error Response - Insufficient Balance:**
```
❌ *INSUFFICIENT BALANCE*

Your Balance: Rp 10,000
Required: Rp 15,000
Shortage: Rp 5,000

Please top up your balance first.
```

**Error Response - Price Not Set:**
```
❌ Price for profile *3HOURS* is not set yet.
Contact admin.
```

**Error Response - Agent Inactive:**
```
❌ Your agent account is inactive.
Contact admin for more information.
```

**Error Response - System Maintenance:**
```
❌ System is under maintenance. Please try again later.
```

---

#### 2.2. BALANCE / CHECK BALANCE - Check Balance

**Format:**
```
BALANCE
CHECK BALANCE
```

**Response:**
```
💰 *BALANCE INFORMATION*

Agent: John Doe
Code: AG0001
Level: Silver

━━━━━━━━━━━━━━━━━━━━

💵 Balance: *Rp 100,000*

📊 *Statistics:*
• Total Vouchers: 50
• Vouchers Used: 35
• Total Top-up: Rp 500,000
• Total Spending: Rp 400,000
```

---

#### 2.3. HISTORY - Transaction History

**Format:**
```
HISTORY
HISTORY <COUNT>
```

**Example:**
```
HISTORY
HISTORY 20
HISTORY 50
```

**Response:**
```
📋 *TRANSACTION HISTORY*
(Last 10 transactions)

━━━━━━━━━━━━━━━━━━━━

*01/11 14:30* | Generate
- Rp 3,000
Profile: 3HOURS
User: AG12AB34CD

*01/11 10:15* | Topup
+ Rp 50,000

*31/10 16:45* | Generate
- Rp 5,000
Profile: 1DAY
User: AG98EF76GH

*31/10 14:20* | Generate
- Rp 3,000
Profile: 3HOURS
User: AG45IJ89KL

*30/10 18:30* | Topup
+ Rp 100,000

━━━━━━━━━━━━━━━━━━━━
💰 Balance: Rp 85,000
```

**Response - No Transactions Yet:**
```
📋 No transactions yet.
```

---

#### 2.4. PRICE - Agent Price List

**Format:**
```
PRICE
PACKAGE
```

**Response:**
```
💵 *AGENT PRICE LIST*

Agent: John Doe
Code: AG0001

━━━━━━━━━━━━━━━━━━━━

*3HOURS*
Buy Price: Rp 3,000
Sell Price: Rp 5,000
Profit: Rp 2,000

*1DAY*
Buy Price: Rp 5,000
Sell Price: Rp 7,000
Profit: Rp 2,000

*12HOURS*
Buy Price: Rp 4,000
Sell Price: Rp 6,000
Profit: Rp 2,000

━━━━━━━━━━━━━━━━━━━━
How to generate:
*GEN <PROFILE> <QTY>*
Example: GEN 3HOURS 5
```

**Error Response - Price Not Set:**
```
❌ Price not set. Contact admin.
```

---

#### 2.5. TOPUP <AMOUNT> - Request Topup

**Format:**
```
TOPUP <AMOUNT>
```

**Example:**
```
TOPUP 100000
TOPUP 50000
```

**Success Response:**
```
✅ *TOPUP REQUEST SENT*

Amount: Rp 100,000

━━━━━━━━━━━━━━━━━━━━

Please transfer to:
BCA: 1234567890
Account Name: Owner Name

After transfer, send proof to admin.
Your request will be processed shortly.
```

**Error Response - Minimum Topup:**
```
❌ Minimum topup is Rp 10,000
```

---

#### 2.6. REPORT / SALES - Sales Report

**Format:**
```
REPORT
REPORT <PERIOD>
SALES
SALES <PERIOD>
```

**Period:** `today`, `week`, `month`

**Example:**
```
REPORT
REPORT WEEK
SALES MONTH
```

**Response:**
```
📊 *SALES REPORT*

Period: Today

━━━━━━━━━━━━━━━━━━━━

Total Vouchers: 15
Vouchers Sold: 12
Vouchers Remaining: 3

Total Sales: Rp 75,000
Total Cost: Rp 45,000
Total Profit: Rp 30,000

━━━━━━━━━━━━━━━━━━━━
💰 Balance: Rp 85,000
```

---

#### 2.7. BROADCAST <MESSAGE> - Broadcast Message

**Format:**
```
BROADCAST <MESSAGE>
```

**Example:**
```
BROADCAST Today's promo!
BROADCAST 50% discount on vouchers for today's purchase
```

**Success Response:**
```
✅ *BROADCAST SENT*

Total Customers: 150
Sent: 148
Failed: 2
```

**Error Response:**
```
❌ [Error message]
```

---

#### 2.8. HELP - Agent Help

**Format:**
```
HELP
?
```

**Response:**
```
🤖 *AGENT BOT HELP*

━━━━━━━━━━━━━━━━━━━━

*Available commands:*

🎫 *GEN <PROFILE> <QTY>*
Generate voucher
Example: GEN 3HOURS 5

💰 *BALANCE*
Check balance and statistics

📋 *HISTORY <COUNT>*
View transaction history
Example: HISTORY 20

💵 *PRICE*
View price list

💳 *TOPUP <AMOUNT>*
Request balance topup
Example: TOPUP 100000

📊 *REPORT <PERIOD>*
View sales report
Period: TODAY, WEEK, MONTH
Example: REPORT WEEK

📢 *BROADCAST <MESSAGE>*
Send message to all customers
Example: BROADCAST Today's promo!

❓ *HELP*
Show this help message

━━━━━━━━━━━━━━━━━━━━
_Contact admin if you have any issues_
```

---

### Admin Commands

#### 2.9. GEN / GENERATE - Generate Voucher (Admin)

**Format:**
```
GEN <PROFILE> <QUANTITY>
GENERATE <PROFILE> <QUANTITY>
```

**Note:** Admin generates **without balance deduction**.

**Response:**
```
✅ *ADMIN VOUCHER*

Profile: 3HOURS
Quantity: 5 vouchers

━━━━━━━━━━━━━━━━━━━━

*Voucher #1*
Username: `AG12AB34CD`
Password: `XY56ZW`

*Voucher #2*
Username: `AG98EF76GH`
Password: `MN12OP`

*Voucher #3*
Username: `AG45IJ89KL`
Password: `QR34ST`

*Voucher #4*
Username: `AG67MN01PQ`
Password: `UV56WX`

*Voucher #5*
Username: `AG23YZ45AB`
Password: `CD78EF`

━━━━━━━━━━━━━━━━━━━━
🔑 *ADMIN ACCESS* - No balance deduction
```

---

#### 2.10. BALANCE - Admin Access Info

**Format:**
```
BALANCE
```

**Response:**
```
👑 *ADMIN ACCESS*

Status: ✅ Active
Privilege: Unlimited

━━━━━━━━━━━━━━━━━━━━

You can generate unlimited vouchers.
No balance deduction.

Type *HELP* for commands.
```

---

#### 2.11. PRICE - Profile List (Admin)

**Format:**
```
PRICE
PACKAGE
```

**Response:**
```
📋 *PROFILE LIST*

• 3HOURS
• 1DAY
• 12HOURS
• 3DAYS
• 1WEEK
• 1MONTH

━━━━━━━━━━━━━━━━━━━━
How to generate:
*GEN <PROFILE> <QTY>*
```

---

#### 2.12. HELP - Admin Help

**Format:**
```
HELP
?
```

**Response:**
```
👑 *ADMIN BOT HELP*

━━━━━━━━━━━━━━━━━━━━

*Admin Commands:*

🎫 *GEN <PROFILE> <QTY>*
Generate voucher (no balance deduction)
Example: GEN 3HOURS 10

💰 *BALANCE*
Admin access info

💵 *PRICE*
View all profiles

❓ *HELP*
Show this help message

━━━━━━━━━━━━━━━━━━━━
🔑 *ADMIN ACCESS ACTIVE*
```

---

### Response for Unregistered Number

**Response:**
```
❌ Your number is not registered as an agent.

Please contact admin for registration.
```

---

### Response for Unrecognized Command

**Response:**
```
❌ Command not recognized.

Type *HELP* to see available commands.
```

---

## Response Format

### Emojis Used

- ✅ Success
- ❌ Error
- 📋 List
- 💰 Balance
- 💵 Price
- 🎫 Voucher
- 📊 Report
- 📢 Broadcast
- 🤖 Bot
- 👑 Admin
- 💳 Payment
- ❓ Help

### Message Format

- **Bold Text:** `*text*`
- **Code/Username:** `` `text` ``
- **Separator:** `━━━━━━━━━━━━━━━━━━━━`
- **Line Break:** `\n`

---

## Gateway Support

Webhook supports formats from various gateways:

### Fonnte
```json
{
  "sender": "628123456789",
  "message": "HELP"
}
```

### Wablas
```json
{
  "phone": "628123456789",
  "message": "HELP"
}
```

### WooWA
```json
{
  "from": "628123456789",
  "message": "HELP"
}
```

### Custom
```json
{
  "phone": "628123456789",
  "message": "HELP"
}
```

---

## Testing

### Test Customer Webhook

1. Send message to WhatsApp bot number:
   ```
   HELP
   ```
2. Should receive help response

3. Send:
   ```
   PRICE
   ```
4. Should receive price list

5. Send:
   ```
   BUY 1HOUR
   ```
6. Should receive voucher (if system is running)

### Test Agent Webhook

1. Make sure number is registered as agent
2. Send:
   ```
   HELP
   ```
3. Should receive agent help response

4. Send:
   ```
   BALANCE
   ```
5. Should receive balance info

6. Send:
   ```
   GEN 3HOURS 1
   ```
7. Should receive voucher (if balance is sufficient)

---

## Troubleshooting

### Command not recognized
- Check command format (case insensitive)
- Make sure there are no typos
- Check spaces in command

### Number not registered
- Agent: Register via admin panel
- Admin: Add to admin numbers via setup page

### Insufficient balance
- Top up balance via admin panel
- Or contact admin

### Voucher not generated
- Check connection to MikroTik
- Check agent balance
- Check if price is set
- Check error log

---

## Log Files

- Customer Webhook: `logs/webhook_log.txt`
- Agent Webhook: `logs/agent_webhook_log.txt`

---

**Version:** 1.0  
**Last Updated:** November 2024  
**Status:** ✅ Production Ready



