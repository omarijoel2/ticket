---
name: M-Pesa B2C error code diagnosis
description: How to interpret Safaricom B2C payout errors to distinguish code/credential issues from portal config issues
---

# Safaricom M-Pesa B2C error progression

When debugging automatic B2C payouts (PromotionPayment to winners), the error you get tells you *where* the problem is. Diagnose by which stage fails:

- **Token fetch 400** → consumer key/secret wrong, or token URL malformed. Code/secret issue.
- **`400.002.02 Invalid SecurityCredential`** (synchronous response) → Safaricom cannot decrypt the SecurityCredential at all. The credential string is malformed, or was encrypted with the wrong/expired certificate. Fix the credential (encrypt the plain initiator password with the **current Safaricom production cert**, not the old in-code sandbox cert).
- **`ResultCode 21` "The initiator is not allowed to initiate this request"** (async callback to ResultURL) → credential decrypted fine and request reached Safaricom; this is a **Safaricom portal / account config issue, NOT code**. The API operator (InitiatorName = `SAFARICOM_B2C_USERNAME`) lacks the role/permission for this CommandID.

**Why this matters:** Moving from `400.002.02` to `ResultCode 21` is real progress — it proves the SecurityCredential is valid. Do NOT keep re-encrypting the credential at that point; it won't help and may break a working credential.

**How to apply ResultCode 21 fix (user must do on org.ke.safaricom.co.ke):**
- The exact role to assign the operator is **"ORG B2C API initiator"** ("B2C API Initiator/Caller"). NOT "BusinessPayToBulk ORG API Initiator" — that's a different product/endpoint.
- Assign that role to the *specific* API operator whose username equals the `InitiatorName` the code sends.
- After changing operator role/password on the portal, regenerate the SecurityCredential.

**Most common real cause (confirmed): `InitiatorName` mismatch.** The configured username secret did not match the portal operator's API username (off by characters/length). Even with the role assigned and credential valid, a wrong InitiatorName yields ResultCode 21, while the *synchronous* response stays clean. Diagnose by comparing the secret to the portal operator name via exact string + length check (never print the secret). Fix: set the username secret to the operator's exact API username. Confirmed signal it's fixed: synchronous response becomes `ResponseCode 0 "Accept the service request successfully."` (vs the earlier 400.002.02 / ResultCode 21).

**Visibility gotcha:** the b2cResponse controller and SafResponse job did not log the incoming async callback ResultCode — add a Log line in SafResponse's b2c branch so real payout outcomes (final ResultCode/ResultDesc/TransactionID) are visible in laravel.log.

**Cert note:** The cert hardcoded in `B2CPayments::securityCredential()` is the expired 2018 sandbox apigee cert. That method is unused in the current flow — the job uses the pre-encrypted `SAFARICOM_B2C_SECURITY_CREDENTIAL` env var directly. Production encryption must use Safaricom's current production cert.
