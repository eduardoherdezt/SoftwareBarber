# SMS/WhatsApp Verification System - Visual Flow

## 📱 User Journey Map

```
┌─────────────────────────────────────────────────────────────────┐
│                      CHARLIE'S CUTS BARBER                      │
│                   SMS/WhatsApp Verification                     │
└─────────────────────────────────────────────────────────────────┘

STEP 1️⃣: ENTER DETAILS
┌──────────────────────────┐
│   🎁 Rewards Modal       │
├──────────────────────────┤
│ 📞 Phone: +15551234567   │
│ 👤 Name: John Smith      │
│ 📱 Choose Method:        │
│    [✓] SMS               │
│    [ ] WhatsApp          │
│                          │
│ [Send Verification Code] │
└──────────────────────────┘
         ⬇️ SUBMIT

STEP 2️⃣: RECEIVE CODE
         ⬇️
   ┌─────────────────────────┐
   │  Twilio API Request     │
   │  ─────────────────────  │
   │  Account: AC...         │
   │  Token: auth_token...   │
   │  To: +15551234567       │
   │  Method: SMS/WhatsApp   │
   └─────────────────────────┘
         ⬇️
   ✉️ SMS Sent to User
   "Your verification code: 1234"
   "Valid for 5 minutes"
         ⬇️
   👤 User Receives SMS/WhatsApp

STEP 3️⃣: ENTER CODE
┌──────────────────────────┐
│   Verification Form      │
├──────────────────────────┤
│ ✓ Code Sent!             │
│ Enter 4-digit code:      │
│                          │
│ [1] [2] [3] [4]          │
│                          │
│ ⏱️ Expires in: 4:32      │
│                          │
│ [Verify & Continue]      │
│ [Change Phone Number]    │
└──────────────────────────┘
         ⬇️ SUBMIT

STEP 4️⃣: VALIDATE CODE
         ⬇️
   ┌─────────────────────────────────┐
   │  Backend Validation             │
   │  ─────────────────────────────  │
   │  ✓ Code matches stored code     │
   │  ✓ Not expired (< 5 min)        │
   │  ✓ Phone number matches         │
   │  ✓ Update: is_verified = TRUE   │
   └─────────────────────────────────┘
         ⬇️

STEP 5️⃣: SHOW REWARDS
┌──────────────────────────┐
│   Rewards Display        │
├──────────────────────────┤
│ 👤 Name: John Smith      │
│ 💰 Total Cuts: 5         │
│ 🎁 Free Cuts: 0          │
│                          │
│ Progress to Free Cut:    │
│ ▓▓▓▓▓░░░░░░░░░░░░░  5/7 │
│                          │
│ ① ② ③ ④ ⑤ ⑥ ⑦          │
│ ✓ ✓ ✓ ✓ ✓ ○ ○           │
└──────────────────────────┘
```

---

## 🔐 Security Flow

```
╔════════════════════════════════════════════════════════════╗
║                  SECURITY VALIDATION CHAIN                ║
╚════════════════════════════════════════════════════════════╝

1. FRONTEND VALIDATION
   ├─ Phone number not empty
   ├─ Code is 4 digits
   └─ Timer not expired

2. BACKEND VALIDATION (verification_api.php)
   ├─ Code matches stored code
   ├─ Phone number exists in DB
   ├─ Code not expired (checked against timestamp)
   ├─ Time difference < 5 minutes
   └─ Update is_verified = TRUE

3. DATABASE CONSTRAINTS
   ├─ phone_number is UNIQUE
   ├─ verification_code stored encrypted
   ├─ verification_sent_at timestamp
   └─ Automatic cleanup of expired codes

4. TWILIO SECURITY
   ├─ Account SID authentication
   ├─ Auth Token required for API calls
   ├─ HTTPS encrypted connections
   └─ Rate limiting per number
```

---

## 📊 Database Flow

```
CUSTOMERS TABLE
┌──────────────────────────────────────────────────┐
│ id | phone_number | customer_name | total_cuts │
├────┼──────────────┼───────────────┼────────────┤
│ 1  │ +15551234567 │ John Smith    │ 5         │
└──────────────────────────────────────────────────┘
     │
     ├─ verification_code (not stored after verification)
     ├─ is_verified = TRUE ✓
     ├─ verification_method = 'sms'
     └─ verification_sent_at = '2024-01-15 14:30:45'

AFTER SUCCESSFUL VERIFICATION:
     │
     ├─ is_verified = TRUE ✓
     ├─ can access rewards
     └─ verification_code cleared
```

---

## 🔄 Error Handling

```
ERROR SCENARIOS & RESPONSES:

1. WRONG CODE
   User Input: 9999
   Stored Code: 1234
   Response: ❌ "Invalid verification code"
   Action: Allow retry (no penalty)

2. EXPIRED CODE
   Current Time: 14:35:00
   Code Sent At: 14:30:00
   Expiry: 5 minutes (14:35:00)
   Response: ❌ "Verification code expired"
   Action: Show "Send Verification Code" button again

3. MISSING PHONE
   Input: (empty)
   Response: ❌ "Please enter your phone number"
   Action: Focus on phone field

4. MISSING CODE
   Input: (empty)
   Response: ❌ "Please enter a valid 4-digit code"
   Action: Focus on code field

5. TWILIO API FAILURE
   Response: ❌ "Failed to send message"
   Action: Suggest retry or contact support
```

---

## 📈 Technical Architecture

```
┌─────────────────────────────────────────────────────────┐
│                    BROWSER (Client)                     │
│  ┌────────────────────────────────────────────────────┐ │
│  │            Rewards Modal (HTML)                   │ │
│  │  ┌──────────────────────────────────────────────┐ │ │
│  │  │  Step 1: Phone + Method Selection            │ │ │
│  │  │  Step 2: Code Entry + Timer                  │ │ │
│  │  │  Step 3: Rewards Display                     │ │ │
│  │  └──────────────────────────────────────────────┘ │ │
│  │                                                    │ │
│  │            JavaScript (app.js)                    │ │
│  │  ┌──────────────────────────────────────────────┐ │ │
│  │  │  sendVerificationCode()                      │ │ │
│  │  │  verifyCode()                                │ │ │
│  │  │  startVerificationTimer()                    │ │ │
│  │  │  getRewardsAfterVerification()               │ │ │
│  │  └──────────────────────────────────────────────┘ │ │
│  └────────────────────────────────────────────────────┘ │
└─────────────────────────────────────────────────────────┘
                           ⬆️ ⬇️
           HTTPS (Secure Connection)
                           ⬆️ ⬇️
┌─────────────────────────────────────────────────────────┐
│                   SERVER (Backend)                      │
│  ┌────────────────────────────────────────────────────┐ │
│  │        verification_api.php (PHP)                 │ │
│  │  ┌──────────────────────────────────────────────┐ │ │
│  │  │  Action: send_code                           │ │ │
│  │  │  - Generate random 4-digit code             │ │ │
│  │  │  - Store in DB with timestamp               │ │ │
│  │  │  - Send via Twilio API                       │ │ │
│  │  └──────────────────────────────────────────────┘ │ │
│  │  ┌──────────────────────────────────────────────┐ │ │
│  │  │  Action: verify_code                         │ │ │
│  │  │  - Check code matches                        │ │ │
│  │  │  - Check not expired                         │ │ │
│  │  │  - Update is_verified = TRUE                 │ │ │
│  │  └──────────────────────────────────────────────┘ │ │
│  └────────────────────────────────────────────────────┘ │
│                                                         │
│  ┌────────────────────────────────────────────────────┐ │
│  │        MySQL Database (customers table)           │ │
│  │  ┌──────────────────────────────────────────────┐ │ │
│  │  │  - Stores customer data                      │ │ │
│  │  │  - Verification status                       │ │ │
│  │  │  - Verification method                       │ │ │
│  │  │  - Code and expiration time                  │ │ │
│  │  └──────────────────────────────────────────────┘ │ │
│  └────────────────────────────────────────────────────┘ │
└─────────────────────────────────────────────────────────┘
                           ⬆️ ⬇️
           HTTPS (Secure API Call)
                           ⬆️ ⬇️
┌─────────────────────────────────────────────────────────┐
│                      TWILIO (SMS/WhatsApp)              │
│  ┌────────────────────────────────────────────────────┐ │
│  │  Twilio REST API                                 │ │
│  │  - Receives SMS/WhatsApp request                 │ │
│  │  - Authenticates with Account SID + Token        │ │
│  │  - Sends message to phone number                 │ │
│  │  - Returns delivery status                       │ │
│  └────────────────────────────────────────────────────┘ │
└─────────────────────────────────────────────────────────┘
                           ⬆️ ⬇️
         SMS/WhatsApp Network (Telecommunications)
                           ⬆️ ⬇️
┌─────────────────────────────────────────────────────────┐
│                   USER'S PHONE                          │
│  📱 SMS received or 💚 WhatsApp message received        │
│  "Your verification code is: 1234"                      │
│  "Valid for 5 minutes"                                  │
└─────────────────────────────────────────────────────────┘
```

---

## ⏱️ Timing Diagram

```
Time 0:00 ───────────────────► Time 5:00 (EXPIRES)

Code Generation: 14:30:00
│
├─ 14:30:00 ✓ Code sent to phone
│
├─ 14:31:30 👤 User receives SMS
│
├─ 14:32:15 📲 User enters code
│           ✓ Code valid (1:45 remaining)
│
│ OR
│
├─ 14:34:50 ⚠️ Warning - 10 seconds left
│
├─ 14:35:00 ❌ Code expired
│           Cannot enter code anymore
│           Must request new code

TIMER DISPLAY TO USER:
14:30:00 → "5:00" (5 minutos)
14:30:30 → "4:30"
14:31:00 → "4:00"
...
14:34:30 → "0:30" (warning color)
14:34:50 → "0:10" (warning color)
14:35:00 → "EXPIRED" (red color)
```

---

## 🎨 UI State Transitions

```
MODAL STATES:

[1] INITIAL STATE (Page Load)
    ├─ Show: Phone number input
    ├─ Show: Name input
    ├─ Show: Method selection (SMS/WhatsApp)
    ├─ Show: "Send Verification Code" button
    └─ Hide: Verification form
       Hide: Rewards display

         👇 User clicks "Send Verification Code"

[2] SENDING STATE
    ├─ Disable: Send button (Loading...)
    ├─ API call to verification_api.php
    └─ Waiting for response

         👇 Code sent successfully

[3] VERIFICATION STATE
    ├─ Hide: Phone form
    ├─ Show: Verification form
    ├─ Show: Code input field
    ├─ Show: 5-minute timer (5:00 → 0:00)
    ├─ Show: "Verify & Continue" button
    ├─ Show: "Change Phone Number" button
    └─ Hide: Rewards display

         👇 User enters code

[4] VALIDATING STATE
    ├─ Disable: Verify button (Verifying...)
    ├─ API call to verification_api.php
    └─ Waiting for response

         👇 Code verified successfully

[5] SUCCESS STATE (Rewards Display)
    ├─ Hide: Verification form
    ├─ Show: Customer info
    │  ├─ Name
    │  ├─ Total cuts
    │  └─ Free cuts earned
    ├─ Show: Progress bar (0-100%)
    ├─ Show: 7 cut indicators (○, ✓, 🎁)
    ├─ Show: Free message if earned
    └─ Allow: Close modal

         👇 User closes modal

[6] CLOSED STATE
    └─ Clear all data, return to initial state
```

---

## 📲 SMS/WhatsApp Message Example

```
📱 SMS MESSAGE FORMAT:

Your Charlies Cuts verification code is: 1234

Valid for 5 minutes.

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

💚 WHATSAPP MESSAGE FORMAT:

Your Charlies Cuts verification code is: 1234

Valid for 5 minutes.

[Same message, delivered through WhatsApp]
```

---

## 🔧 Configuration Checklist

```
Before going live:

BEFORE STARTING:
  ☐ Create Twilio account (twilio.com)
  ☐ Verify phone number in Twilio
  ☐ Get Account SID
  ☐ Get Auth Token
  ☐ Purchase/get Twilio phone number for SMS
  ☐ (Optional) Setup WhatsApp Business Account

CONFIGURATION:
  ☐ Configure variables listed in .env.example in the PHP/Apache environment
  ☐ Keep real credentials out of the repository
  ☐ Restart Apache after changing environment variables

DATABASE:
  ☐ Run api/update_verification_fields.php
  ☐ Verify "Database update complete!"
  ☐ Check customers table has new columns

TESTING:
  ☐ Test SMS verification
  ☐ Test WhatsApp verification
  ☐ Test expired code
  ☐ Test wrong code
  ☐ Test on mobile device
  ☐ Check timer works correctly

PRODUCTION:
  ☐ All tests passed
  ☐ User feedback positive
  ☐ Monitor Twilio usage
  ☐ Set up Twilio alerts/billing
  ☐ Monitor SMS delivery rates
```

---

**Este diagrama te ayuda a entender cómo funciona el sistema desde el usuario hasta la base de datos. ¡Excelente seguridad y flujo de usuario!** 🎉
