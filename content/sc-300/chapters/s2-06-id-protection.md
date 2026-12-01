---
objectives:
- Explain what **Microsoft Entra ID Protection** detects and the **licensing** for each tier
- Distinguish **user risk** from **sign-in risk** and use the **risk reports**
- Configure **risk-based Conditional Access policies** and know self-remediation requirements
- **Investigate and remediate** risky users and sign-ins
- Handle **workload identity risk** and the **MFA registration policy**
sources:
- What is ID Protection | https://learn.microsoft.com/en-us/entra/id-protection/overview-identity-protection
- Configure risk policies | https://learn.microsoft.com/en-us/entra/id-protection/howto-identity-protection-configure-risk-policies
- Investigate risk | https://learn.microsoft.com/en-us/entra/id-protection/howto-identity-protection-investigate-risk
- Workload identity risk | https://learn.microsoft.com/en-us/entra/id-protection/concept-workload-identity-risk
- MFA registration policy | https://learn.microsoft.com/en-us/entra/id-protection/howto-identity-protection-configure-mfa-policy
---

## What ID Protection does

**Microsoft Entra ID Protection** helps you **detect, investigate and remediate** identity-based risks. Risk signals can feed **Conditional Access** or be exported to a **SIEM** (for example Microsoft Sentinel).

Detections include **anonymous IP address use, password spray, leaked credentials** and many more. Real-time detections during sign-in produce a **sign-in risk level**; the overall risk on an account is the **user risk**.

| Risk type | Question it answers |
|---|---|
| **Sign-in risk** | How likely is *this sign-in* not performed by the owner? |
| **User risk** | How likely is *this account* compromised? |

### Reports

- **Risk detections**: each detected risk
- **Risky sign-ins**: a sign-in with one or more risk detections
- **Risky users**: users with risky sign-ins or detections
- **Risky workload identities**: needs **Workload Identities Premium**

### Licensing

| License | What you get |
|---|---|
| **Entra ID P2** (or Entra Suite) | Full ID Protection: risk policies, full reports, alerts, weekly digest, Graph access |
| **P1** | Limited info (medium/high risky users only, no details drawer or risk history) |
| **Free / M365 Apps** | Limited users and sign-ins, no risk detections |

### Roles

| Role | Can do |
|---|---|
| **Global Reader** | Read-only; least privilege to **view** risk reports |
| **Security Reader** | View all reports; can't configure or remediate |
| **Security Operator** | View, plus **dismiss user risk, confirm safe, confirm compromised** |
| **Security Administrator** | Full access (can't reset passwords) |
| **Conditional Access Administrator** | Create CA policies that use user or sign-in risk |
| **User Administrator** | Reset passwords; no ID Protection access |

## Risk-based Conditional Access policies

Risk policies belong in **Conditional Access**. The legacy ID Protection risk policies are retired on **October 1, 2026**.

**User risk policy**

- All users (exclude break-glass), **All resources**, **user risk = High**
- Grant: **Require risk remediation** (selects *Require authentication strength*)
- Session: **Sign-in frequency = Every time** (applied automatically)
- Passwordless users get sessions revoked; password users must do a **secure password change** after MFA.

**Sign-in risk policy**

- All users (exclude break-glass), All resources, **sign-in risk = Medium and High**
- Grant: **Require authentication strength** (built-in **Multifactor authentication**; passwordless users can use Passwordless or Phishing-resistant)
- Session: **Sign-in frequency = Every time**

> [!EXAM] **Never combine** sign-in risk and user risk in the same policy.

**Self-remediation requirements**

- Users must be **registered for MFA beforehand**, otherwise they are **blocked** and need an admin.
- Hybrid users need **password writeback**.
- A password change done **outside the remediation flow** does not count.

**Exclusions**: emergency access accounts. Service accounts and service principals aren't blocked by user policies; use **Conditional Access for workload identities**.

> [!TIP] Start in **report-only**, then switch **On**. To migrate: create the CA policies in report-only, turn them on, then set **Enforce policy = Disabled** on the old ones.

## MFA registration policy

Requires users to **register authentication methods** (such as Authenticator) so they can respond to MFA prompts. Needs **P2**.

- Prompted at next interactive sign-in.
- Users have **14 days**; during that time they can skip if MFA isn't required.
- After 14 days they **must register** to sign in.
- Configure under **ID Protection > Dashboard > Multifactor authentication registration policy**; exclude break-glass accounts. Least-privilege role: **Security Administrator**.

## Investigating and remediating

1. **Triage**: dashboard, risk reports, **Impact analysis** workbook, sign-in logs.
2. **Prefer self-remediation**: SSPR or the CA remediation flow.
3. **Admin remediation** if needed: **reset password**, **require MFA re-registration**, **block user**, **revoke sessions**.
4. **Mark the outcome**: **Confirm compromised**, **Confirm safe**, or **Dismiss** risk.

Examples:

- **Atypical travel** not legitimate: confirm compromised, reset password; block if the attacker can reset or do MFA.
- **Leaked credentials**: always **high** risk; a cloud password reset through the CA policy **fully remediates**.
- **Password spray**: configure **smart lockout**.

Roles: **Global Reader** to view risk, **Reports Reader** for sign-in logs.

## Workload identity risk

Applies to **applications and service principals** (not managed identities). They can't do MFA, so you **block** them instead.

- Detections: **suspicious sign-ins**, **admin confirmed compromised**, **leaked credentials**, **threat intelligence**, **anomalous service principal activity**
- Needs **Workload Identities Premium** for full details and risk-based CA
- CA applies to **single-tenant** service principals in your tenant
- Remediate: review reports, **dismiss or confirm compromised**, **disable the service principal**, **rotate credentials** (x509 certificates recommended), and rotate Key Vault secrets it can access

## Putting it together

Alerts show a user with **high user risk** after leaked credentials. The user-risk CA policy requires authentication strength and a secure password change. The user is registered for MFA and password writeback is on, so they self-remediate. The risk is cleared. Another user never registered MFA, so they are **blocked**. A helpdesk admin must reset and re-register them.

## Key takeaways

- **Sign-in risk** = this sign-in; **user risk** = this account.
- Needs **P2** for full use; risk policies live in **Conditional Access**.
- Users must be **MFA registered** (and have **writeback** if hybrid) to self-remediate.
- Outcomes: **confirm compromised, confirm safe, dismiss**.
- Workload identities are **blocked**, then credentials **rotated**.
