# ASSUMPTIONS.md

This file documents every gap in the project brief and the decision I made to fill it.

---

## 1. Code Format
**Gap:** The brief said "a code inside the box" but did not specify format.  
**Decision:** Used a 12-character alphanumeric code formatted as `XXX-XXX-XXXXXX`.  
**Why:** Dashes make it easier to read and type manually. 12 characters gives
~3.5 trillion combinations, making brute-force guessing practically impossible.
Ambiguous characters (O, 0, I, 1) were removed to avoid customer confusion.

---

## 2. Rate Limiting
**Gap:** The brief mentioned fraud prevention but gave no specific limit.  
**Decision:** Maximum 5 code submission attempts per customer per 24 hours.  
**Why:** Generous enough for legitimate customers buying multiple products,
but tight enough to block automated bulk guessing. Failed attempts also count
toward the limit to prevent brute-force probing.

---

## 3. Points Values
**Gap:** The brief did not define how many points each product is worth.  
**Decision:** Points are set by the admin per product when generating codes
(e.g. 50 pts for Box A, 100 pts for Box C).  
**Why:** Different products have different values, so the admin should control
this. Sample values of 50–100 were used for seeded test data.

---

## 4. Customer Identifier
**Gap:** The brief did not specify how customers are identified.  
**Decision:** Email address is the unique identifier for customer accounts.  
**Why:** Email is universally accessible, hard to fake in bulk, and
familiar to users. Phone number was considered but adds SMS complexity.

---

## 5. QR Code Generation
**Gap:** The brief did not specify how QR codes are produced.  
**Decision:** Used the free `api.qrserver.com` API to generate QR images.  
**Why:** No library installation required, works out of the box on XAMPP,
and the QR encodes a URL that pre-fills the code on `scan.php`.

---

## 6. Rewards Catalogue
**Gap:** The brief did not define what rewards exist.  
**Decision:** Admin manages rewards entirely through the admin panel.  
Sample rewards were seeded: Free Box (500 pts), Discount Coupon (200 pts),
T-Shirt (350 pts), Priority Support (150 pts), Double Points Week (300 pts).  
**Why:** The factory owner should control what rewards to offer.

---

## 7. No Email Verification
**Gap:** The brief did not mention email verification.  
**Decision:** Email verification was not implemented.  
**Why:** Adds SMTP complexity that is out of scope for a college project
running on XAMPP. Noted as a production improvement in ARCHITECTURE.md.

---

## 8. Admin Account Management
**Gap:** The brief did not explain how admin accounts are created.  
**Decision:** One default admin account is seeded in the SQL file.  
**Why:** A self-registration page for admins would be a security risk.
In production, new admin accounts would be created directly in the database.

---

## 9. Reward Fulfilment
**Gap:** The brief did not explain how rewards are physically delivered.  
**Decision:** Redemption status is set to "completed" immediately.
The admin can see all redemptions in the dashboard and fulfil them manually.  
**Why:** Physical delivery is outside the scope of this web system.

---

## 10. Stock = 999 Means Unlimited
**Gap:** Some rewards (like discount coupons) should have no stock limit.  
**Decision:** A stock value of 999 is treated as "unlimited" in the UI.  
**Why:** Simpler than adding a separate boolean column. Clearly displayed
to customers as "Unlimited stock."