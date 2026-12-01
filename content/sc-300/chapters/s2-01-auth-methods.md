---
objectives:
- Plan authentication using the **Authentication methods policy** and migrate off legacy policies
- Configure **Microsoft Authenticator**, **passkeys (FIDO2)**, **Temporary Access Pass** and **certificate-based authentication**
- Use **authentication strengths** to require phishing-resistant sign-in
- Pick the right method for a scenario
sources:
- Authentication methods policy | https://learn.microsoft.com/en-us/entra/identity/authentication/concept-authentication-methods-manage
- Passkeys (FIDO2) in Microsoft Entra ID | https://learn.microsoft.com/en-us/entra/identity/authentication/concept-authentication-passkeys-fido2
- Microsoft Authenticator | https://learn.microsoft.com/en-us/entra/identity/authentication/concept-authentication-authenticator-app
- Temporary Access Pass | https://learn.microsoft.com/en-us/entra/identity/authentication/howto-authentication-temporary-access-pass
- Certificate-based authentication | https://learn.microsoft.com/en-us/entra/identity/authentication/concept-certificate-based-authentication
- Conditional Access authentication strengths | https://learn.microsoft.com/en-us/entra/identity/authentication/concept-authentication-strengths
---

## Plan first: what are you protecting and from whom?

Passwords are the weakest link in most breaches. Microsoft Entra offers a ladder of methods, from **phishable** (SMS, voice, push without number matching) to **phishing-resistant** (passkeys, FIDO2 security keys, Windows Hello for Business, certificate-based authentication). Planning means choosing which methods to allow, **for whom**, and then pushing people up the ladder.

A good plan answers:

1. **Which users** need which strength (privileged admins and finance first)?
2. **Which devices and platforms** do they use (shared kiosks, BYOD phones, managed laptops)?
3. **How will they register**, and how do they **recover** if they lose a method?
4. **How will you enforce it**: the Authentication methods policy decides what's *allowed*; Conditional Access decides what's *required*.

## The Authentication methods policy

The **Authentication methods policy** is the recommended single place to manage authentication methods, including passwordless ones. You find it at **Entra ID > Authentication methods > Policies**. The role to edit it is **Authentication Policy Administrator**.

- Enable a method for **all users or specific groups** (individual-user targeting was removed).
- Methods enabled here are usually usable for both **sign-in and password reset**. Exceptions: **FIDO2 and Windows Hello for Business are authentication-only**, and **security questions are SSPR-only**.
- Many methods have settings (for example Authenticator can show the sign-in location and app name).
- Only the **converged registration experience** respects this policy.
- Tip from the docs: use **one group per authentication method**. Registration can fail if many groups are included, and the policy can't be saved if it exceeds about 20 KB.

### Migrating from legacy policies

The older **legacy MFA and SSPR policies** are deprecated; managing methods there stopped after **September 30, 2025**. Settings between the legacy and new policies aren't synchronized, and a method enabled in *any* policy can be used, so to block a method you must disable it everywhere.

| Migration state | Authentication methods policy used for | Legacy settings |
|---|---|---|
| Pre-migration | Authentication only | Respected |
| Migration in progress | Authentication and SSPR | Respected |
| Migration complete | Authentication and SSPR | Ignored |

You can move from Pre-migration to any state; from Migration in progress you can go to Complete but not back to Pre-migration. A wizard automates the migration. **Security questions** can only be enabled in the legacy SSPR policy.

## Microsoft Authenticator

An app for Android and iOS that supports:

- **Push notification MFA**: the user taps **Verify** or **Deny** (and today enters a **number** shown on the sign-in screen).
- **Passwordless phone sign-in**: after the username, the user enters the number shown in the app instead of a password.
- **Verification codes (OATH TOTP)** and **passkeys**. Authenticator passkeys are **free, device-bound**, and based on WebAuthn. With **attestation** enabled in the Passkey (FIDO2) policy, Entra verifies the passkey was created by the genuine app.
- A user can have up to **five** OATH hardware tokens or authenticator apps.
- OATH codes from Authenticator aren't supported for certificate-based authentication.

Anomalous sign-ins don't generate push notifications; users open the app and refresh to see them.

## Passkeys (FIDO2)

A **passkey** is a phishing-resistant credential built on **FIDO** standards (WebAuthn and CTAP) using **origin-bound public-key cryptography**: the authenticator releases the secret only to the relying party it was registered with, and each use requires a **biometric or PIN gesture**.

| Type | Where the private key lives | Examples | Attestation |
|---|---|---|---|
| **Device-bound** | One physical device; never leaves it | **Microsoft Authenticator passkey**, **FIDO2 security key** | Supported |
| **Synced** | Encrypted and synced via a cloud passkey provider | Apple iCloud Keychain, Google Password Manager | **Not supported** |

- **Attestation** (verifying the authenticity of the provider or device at registration) is enforced at the **passkey profile** level. When enabled, **only device-bound** passkeys are allowed.
- **Security keys and Authenticator passkeys** are recommended for highly regulated industries and **privileged users**. Synced passkeys suit most users outside those environments.
- Passkeys can sign users in to Entra ID and to **Entra hybrid joined Windows 11** devices with SSO to on-premises resources (see chapter 2.3).

> [!EXAM]
> "Users need phishing-resistant MFA and you must verify the hardware model" means **FIDO2 security keys with attestation enforced** (device-bound only). "Low cost, convenient, not highly regulated" points to **synced passkeys**.

## Temporary Access Pass (TAP)

A **TAP** is a **time-limited passcode** used to **onboard** passwordless methods (passkeys, Windows Hello, Authenticator) or **recover** when a user loses their strong methods. It doesn't replace the password.

| Setting | Default | Range |
|---|---|---|
| Minimum lifetime | 1 hour | 10 minutes to 30 days |
| Maximum lifetime | 8 hours | 10 minutes to 30 days |
| Default lifetime | 1 hour | within min/max |
| One-time use | **False** (multi-use) | |
| Length | 8 characters | 8–48 |

- **One-time** passes work once; if the policy enforces one-time use, **all** passes in the tenant are one-time. A one-time TAP user must register a passwordless method within **10 minutes**.
- Who can create: **Privileged Authentication Administrator** (admins and members, not themselves) and **Authentication Administrator** (members only). **Authentication Policy Administrator** enables the method but can't create passes.
- The TAP value is shown **only once** when created.
- A user can have only **one** TAP; creating a new one overrides it.
- Doesn't work with the **NPS extension or AD FS adapter**. **External guests** can't be issued one (internal guests can).
- Expiry doesn't end existing sessions; limit exposure with Conditional Access **sign-in frequency**.

## Certificate-based authentication (CBA)

**Entra CBA** lets users sign in directly to Entra ID with **X.509 certificates** from **your own PKI**, with **no AD FS** required. It's free and supports **phishing-resistant** authentication.

- You configure trusted **certificate authorities** and provision certificates yourself.
- **Username binding** maps certificate fields (such as SAN `PrincipalName` or `RFC822Name`, `SubjectKeyIdentifier`) to user attributes (such as `userPrincipalName` or `certificateUserIds`).
- The **authentication binding policy** decides, by issuer, subject or policy OID, whether a certificate counts as **single-factor or multifactor**.
- Only **one CRL distribution point per CA**, and it must be **HTTP**. No OCSP or LDAP.
- Not supported at the Windows lock screen web sign-in. Password sign-in can't be turned off.

## Authentication strengths

An **authentication strength** is a Conditional Access control saying *which combinations* of methods satisfy access. You apply it with the **Require authentication strength** grant control.

| Built-in strength | Includes (examples) |
|---|---|
| **Multifactor authentication** | Everything below plus TAP, password + something you have, federated MFA |
| **Passwordless MFA** | FIDO2 key, Windows Hello for Business, multifactor CBA, **Authenticator phone sign-in** |
| **Phishing-resistant MFA** | **FIDO2 key, Windows Hello for Business, multifactor CBA** |

Notes:

- Built-ins can't be modified; you can create **custom** strengths.
- **Require MFA** and **Require authentication strength** can't be used **together** in one policy.
- Initial authentication isn't restricted. Conditional Access is evaluated *after* first-factor sign-in.
- The strength is **based on** the Authentication methods policy: the policy says what methods exist for the user; the strength narrows what's accepted for a given resource.
- Needs Entra ID P1.

> [!TIP]
> To protect admin roles, make a Conditional Access policy targeting those roles with **Require authentication strength: Phishing-resistant MFA**. Exclude your emergency access accounts.

## Putting it together

1. Enable **Authenticator** and **passkeys (FIDO2)** for everyone; enable **TAP** for the helpdesk to onboard new hires.
2. Require **Phishing-resistant MFA** (authentication strength) for the Global Administrators group.
3. Retire SMS for admins by excluding them from the SMS method target group.
4. Complete the **migration** to the Authentication methods policy.

## Key takeaways

- Authentication methods policy = what's *allowed*; authentication strengths in Conditional Access = what's *required*.
- FIDO2 and Windows Hello for Business are authentication-only; security questions are SSPR-only.
- Device-bound passkeys support attestation; synced passkeys don't.
- TAP: default 1h lifetime, 8h max, multi-use by default, shown once, one per user.
- CBA: your PKI, one HTTP CRL per CA, no AD FS; binding rules decide single vs multifactor.
