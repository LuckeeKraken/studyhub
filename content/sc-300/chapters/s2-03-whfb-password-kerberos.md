---
objectives:
- Explain **Windows Hello for Business** and why it is phishing-resistant
- Deploy **Microsoft Entra Password Protection** in the cloud and on-premises
- Enable **Microsoft Entra Kerberos** for hybrid identities and passwordless security key sign-in
- **Disable accounts and revoke sessions** correctly after a compromise
sources:
- Windows Hello for Business overview | https://learn.microsoft.com/en-us/windows/security/identity-protection/hello-for-business/
- Microsoft Entra Password Protection | https://learn.microsoft.com/en-us/entra/identity/authentication/concept-password-ban-bad
- On-premises Password Protection | https://learn.microsoft.com/en-us/entra/identity/authentication/concept-password-ban-bad-on-premises
- Passwordless security key sign-in to on-premises resources | https://learn.microsoft.com/en-us/entra/identity/authentication/howto-authentication-passwordless-security-key-on-premises
- Revoke user access | https://learn.microsoft.com/en-us/entra/identity/users/users-revoke-access
---

## Windows Hello for Business (WHfB)

**Windows Hello for Business** replaces passwords on Windows devices with a **key or certificate plus a PIN or biometric**, mapped to a user account in AD or Entra ID. It is **two-factor** by design:

- **Something you have**: a private key protected by the device's security module (the **TPM**).
- **Something you know or are**: a **PIN** or a **biometric** (face, fingerprint). Biometric data stays **on the device**, never roams and is never sent to a server.

Why it is **phishing-resistant**: the credentials are **asymmetric**, so there is no shared secret (password) to steal from a server or trick a user into typing. The PIN never leaves the device and is protected by built-in brute-force protection, so a PIN is not the same as a weak password.

Facts to remember:

- Available on Windows Pro, Enterprise and Education editions.
- Doesn't work with **Microsoft Entra Domain Services**.
- For **hybrid** environments the recommended and simplest model is **cloud Kerberos trust** (no PKI needed, uses Entra Kerberos below). Key trust and certificate trust are older hybrid models.
- WHfB satisfies the **Require multifactor authentication** grant control and is included in the **Phishing-resistant MFA** authentication strength.
- WHfB is **authentication-only** in the Authentication methods policy (not for SSPR).
- Disabling a device removes its WHfB credentials (chapter 1.5).
- Typically deployed with **Intune** or Group Policy.

## Microsoft Entra Password Protection

Even with MFA, weak passwords invite **password spray** attacks. **Password Protection** blocks known weak passwords and your own banned terms **when users change or reset** passwords.

### Two lists

| | Global banned list | Custom banned list |
|---|---|---|
| Source | Microsoft, from Entra security telemetry | You |
| Configuration | Applied automatically; **can't be disabled** | Up to **1,000 terms** (base terms, not variants) |
| Licensing | Free (cloud-only users); P1/P2 for synced users | **P1 or P2** |

### How a password is evaluated

1. **Normalization**: uppercase to lowercase and common substitutions (`0→o`, `1→l`, `$→s`, `@→a`).
2. **Matching**: **fuzzy match with edit distance of 1** and **substring** checks (first/last name and tenant name, only terms **4+ characters**).
3. **Scoring**: each banned word found = 1 point, each remaining character = 1 point. The password needs **at least 5 points** to pass.

So a password containing a banned word can still be accepted if enough other characters remain. For example `contosoblankf9!` scores 5 and passes, whereas `contosoblank12` scores 4 and fails.

### On-premises

To protect AD DS passwords you install:

- **DC agent** on **every** domain controller. A password filter DLL forwards requests to the DC agent service, which validates them against a locally cached policy.
- **Proxy service** on any domain-joined server in the forest. It forwards policy download requests from DCs to Entra ID. The proxy is **stateless** and never caches policies. **DCs never talk to the internet directly.**

Other facts:

- The **forest and each proxy must be registered to the same tenant.**
- The DC agent requests the policy at startup and checks **hourly**, storing it in the **SYSVOL** share.
- **No schema changes** needed, and it doesn't depend on password hash sync.
- If no policy is available locally, the password is **accepted** and a warning is logged.
- Enforcement isn't real-time; there may be a delay across DCs.
- It **supplements** AD policy: every validation component, including third-party filters, must accept the password.

> [!EXAM]
> Cloud-only tenant needs a custom banned list? **P1**. On-premises DC protection means **DC agents + proxy**, and **partial DC deployment is insecure** (only for testing).

## Microsoft Entra Kerberos for hybrid identities

Users who sign in with **FIDO2 security keys** or **WHfB cloud Kerberos trust** still need to reach on-premises resources that speak **Kerberos**. **Microsoft Entra Kerberos** solves this.

### How it works

1. You create a **Microsoft Entra Kerberos server object** in on-premises AD. It isn't a real server. It holds a key that lets Entra ID issue Kerberos tickets for your domain, and it appears as a **KerberosDomain** object in Entra (one per AD domain). A disabled `krbtgt_AzureAD` account holds its key.
2. When a user signs in with a key, Entra returns a **partial TGT** (containing only the user's SID) plus the **PRT**.
3. The Windows client exchanges the partial TGT with an on-premises **domain controller** for a **full TGT**. Authorization is still decided by your DCs.

### Requirements

- Devices running **Windows 10 version 2004 or later**, **Entra joined or hybrid joined**.
- DCs on **Windows Server 2016 or later** with the required patches. If you restrict Kerberos encryption types, **AES256_HMAC_SHA1** must be allowed.
- The attributes `onPremisesSamAccountName`, `onPremisesDomainName` and `onPremisesSecurityIdentifier` must sync.
- Use the `AzureADHybridAuthenticationManagement` module, run `Set-AzureADKerberosServer` in **each domain and forest** that contains Entra users. Needs a **Hybrid Identity Administrator** (cloud) and **Domain Admin + Enterprise Admin** (on-premises).
- **Rotate the key** with `Set-AzureADKerberosServer -RotateServerKey`, on the same schedule you use for your other `krbtgt` keys, and always use the module's tools so both sides update.

### Limitations

- Users with **expired passwords** can't use FIDO sign-in until they reset.
- Not supported: AD-only (non-Entra) devices, **RDP/VDI** with a security key, S/MIME, "Run as", and logging in to a **server** with a key.
- Supports up to **1,010 groups** per token.

## Disabling accounts and revoking sessions

When an account is **compromised** or someone **leaves**, you must do more than reset a password, because **tokens already issued** keep working.

### Token facts

- **Access tokens** last **1 hour** by default; refresh tokens let apps silently get new ones, and Entra re-evaluates authorization on each refresh.
- **Session cookies** issued by an *application* can't be revoked directly by Entra; the app has to revoke them.
- **Continuous access evaluation (CAE)** (chapter 2.5) shortens the gap for CAE-capable apps.

### Steps for an Entra-only account

1. **Disable the account**: clear **Account enabled** (needs **User Administrator** for non-admins, **Privileged Authentication Administrator** for admin accounts).
2. **Revoke sessions**: **Revoke sessions** on the user's overview, or `Revoke-MgUserSignInSession -UserId`.
3. **Disable the user's devices**: `Update-MgDevice -AccountEnabled:$false` (Cloud Device Administrator at minimum).
4. Optionally use **Intune** to wipe devices or corporate app data.

### Hybrid accounts

Also **disable the AD account** and **reset the password twice** (random passwords) to mitigate **pass-the-hash**, especially when replication is delayed.

> [!WARNING]
> Revoking sessions invalidates **refresh tokens**, but an access token already issued may remain valid until it expires (about an hour) unless the app supports CAE.

## Putting it together

A finance director's account is phished.

1. Disable the account and **Revoke sessions** immediately.
2. Reset the on-premises password twice; disable their registered devices.
3. Review sign-in logs, then issue a **TAP** and re-register **phishing-resistant** methods (WHfB or a passkey).
4. Add organization terms to the **custom banned password list**.

## Key takeaways

- WHfB: asymmetric key + PIN/biometric on the device; phishing-resistant; cloud Kerberos trust recommended for hybrid.
- Password protection: global list always on; custom list 1,000 terms needs P1; score must be 5+; DC agent on all DCs, proxy anywhere in forest.
- Entra Kerberos server object gives a partial TGT; DCs complete the ticket.
- After compromise: disable, revoke sessions, disable devices, reset on-prem password twice.
