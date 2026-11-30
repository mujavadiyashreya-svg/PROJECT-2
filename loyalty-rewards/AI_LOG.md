# AI_LOG.md

A log of 7 key AI interactions during this project, including 2 mistakes
I caught and corrected.

---

## Interaction 1 — Initial Project Planning
**My Prompt:**
"I am building a Customer Loyalty Rewards System for a college project.
The client is a factory owner. Help me plan the tech stack, data model,
and anti-fraud system before we write any code."

**What AI Did:**
Suggested React + Node.js + PostgreSQL as the initial stack.

**What I Did:**
Redirected the AI to use PHP + MySQL + XAMPP to match my existing
knowledge and tools from Assignment 1. The AI adapted the full plan
to this stack. This was a good example of me directing the AI rather
than blindly following its first suggestion.

---

## Interaction 2 — Database Schema Design
**My Prompt:**
"Design the full MySQL schema for this system: customers, box codes,
rewards, redemptions, and admin users."

**What AI Did:**
Produced a clean schema with proper foreign keys and indexes.
Also suggested a 6th table `code_submission_log` for rate limiting,
which I had not thought of — a genuinely useful addition.

**What I Kept:** The separate log table for rate limiting.
**My Addition:** Confirmed `ON DELETE SET NULL` on `redeemed_by` FK
so deleting a customer does not break historical code records.

---

## Interaction 3 — ⚠️ AI Mistake #1: Non-Atomic Code Redemption
**My Prompt:**
"Write the PHP code for scan.php where a customer submits a box code."

**What AI First Produced:**
```php
// AI's original (flawed) approach:
$check = $pdo->prepare("SELECT * FROM box_codes WHERE code = ?");
$check->execute([$code]);
$row = $check->fetch();

if (!$row) {
    $error = "Invalid code.";
} elseif ($row['is_redeemed']) {
    $error = "Already used.";
} else {
    // UPDATE here — RACE CONDITION WINDOW
    $pdo->prepare("UPDATE box_codes SET is_redeemed = 1 ...")->execute(...);
}
```

**Why This Is Wrong:**
Between the SELECT and the UPDATE, two simultaneous requests could
both pass the `is_redeemed` check and both claim the same code.
This is a classic race condition (TOCTOU — Time Of Check To Time Of Use).

**What I Caught and Fixed:**
Replaced the two-step SELECT then UPDATE with a single atomic UPDATE:
```php
UPDATE box_codes
SET is_redeemed = 1, redeemed_by = ?, redeemed_at = NOW()
WHERE code = ? AND is_redeemed = 0
```
If `rowCount() === 0`, the code was already claimed. This is concurrency-safe
because the database handles the check and update as one indivisible operation.

---

## Interaction 4 — Rate Limiting Design
**My Prompt:**
"How should I implement rate limiting for code submissions to prevent fraud?"

**What AI Did:**
Suggested using the `code_submission_log` table and counting attempts
in the last 24 hours. Also correctly pointed out that failed attempts
should count toward the limit (not just successful ones) to prevent
brute-force probing of the code space.

**What I Kept:** Logging attempts before processing, not after.

---

## Interaction 5 — ⚠️ AI Mistake #2: Reward Redemption Without Transaction
**My Prompt:**
"Write the PHP code for redeem.php where customers spend points on a reward."

**What AI First Produced:**
```php
// AI's original (flawed) approach — no transaction:
$pdo->prepare("UPDATE customers SET total_points = total_points - ? WHERE id = ?")
    ->execute([$cost, $customerId]);

$pdo->prepare("INSERT INTO redemptions (...) VALUES (...)")
    ->execute([...]);

$pdo->prepare("UPDATE rewards SET stock = stock - 1 WHERE id = ?")
    ->execute([$rewardId]);
```

**Why This Is Wrong:**
If the server crashes or an error occurs between the first UPDATE
and the INSERT, the customer loses points but gets no redemption record.
Points and redemption records must always match — this requires a transaction.

**What I Caught and Fixed:**
Wrapped all three queries in a database transaction with:
- `$pdo->beginTransaction()`
- `$pdo->commit()` on success
- `$pdo->rollBack()` on any exception

Also added `FOR UPDATE` row locks inside the transaction to prevent
double-spending if the same customer clicks "Redeem" twice simultaneously.

---

## Interaction 6 — Admin Dashboard Stats
**My Prompt:**
"Build the admin dashboard showing total customers, codes generated vs redeemed,
points issued, rewards claimed, a 7-day chart, top customers, and fraud alerts."

**What AI Did:**
Generated all the SQL queries and the bar chart using pure CSS/HTML
(no external chart library needed). The fraud alert query correctly
uses `HAVING COUNT(*) >= 5` to identify customers at the rate limit.

**What I Verified:** Tested each query manually in phpMyAdmin to confirm
correct results before integrating.

---

## Interaction 7 — Documentation
**My Prompt:**
"Write all four required documentation files: README.md, ASSUMPTIONS.md,
AI_LOG.md, and ARCHITECTURE.md. Include genuine decisions I made and
real mistakes the AI made that I caught."

**What AI Did:**
Generated comprehensive documentation covering all required sections.

**What I Personalised:**
Updated the AI_LOG to reflect the actual mistakes encountered during
the build (the race condition and the missing transaction), and confirmed
that the ASSUMPTIONS reflect genuine gaps I filled during development.