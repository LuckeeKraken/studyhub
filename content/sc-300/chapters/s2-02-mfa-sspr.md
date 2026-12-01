---
objectives:
- Configure **tenant-wide MFA settings** and know which are legacy versus Conditional Access features
- Configure **self-service password reset (SSPR)**: scope, methods required, registration and notifications
- Plan **password writeback** for hybrid users
- Recommend the right enforcement approach (Conditional Access over per-user MFA)
sources:
- Configure MFA settings | https://learn.microsoft.com/en-us/entra/identity/authentication/howto-mfa-mfasettings
- How SSPR works | https://learn.microsoft.com/en-us/entra/identity/authentication/concept-sspr-howitworks
- Password writeback | https://learn.microsoft.com/en-us/entra/identity/authentication/concept-sspr-writeback
- Authentication methods policy | https://learn.microsoft.com/en-us/entra/identity/authentication/concept-authentication-methods-manage
---

## How MFA is enforced

There are three ways a user ends up being asked for MFA:

1. **Conditional Access** (recommended): a policy says "require MFA" for certain users, apps or conditions.
2. **Security defaults**: a baseline set of protections for tenants without Conditional Access.
3. **Per-user MFA** (legacy): an admin enables MFA user by user.

For the exam, remember the direction of travel: **Conditional Access is the recommended way**, and the older per-user and service-level settings are legacy. Several "tenant-wide MFA settings" you may still see in the portal are legacy or retired.

## Tenant-wide MFA settings

### Report suspicious activity

Lets users report **unexpected MFA prompts** through Microsoft Authenticator or by phone. Reported users are marked **High user risk** (feeding ID Protection, chapter 2.6). Scope: all users or a group. It replaces the older **block/unblock users, fraud alert and notification** features, which were **removed on March 1, 2025**. Configured under **Authentication methods > Settings**; the role is **Authentication Policy Administrator**.

> [!NOTE]
> Passwordless sign-in doesn't flag a user as high risk when reporting.

### OATH tokens

Supports **OATH TOTP SHA-1** tokens that refresh every **30 or 60 seconds**. You upload them as a **CSV** (`upn,serial number,secret key,time interval,manufacturer,model`). Secret keys are **Base32**. A user can have up to **five** OATH tokens or authenticator apps. Uploading tokens needs **Global Administrator**.

### Phone call settings

You can set an **MFA caller ID** but only **US-based numbers**. Custom voice greetings are being retired (after February 28, 2026 voice calls use standard Microsoft recordings).

### Trusted IPs, app passwords and "remember MFA"

These **service settings** live in the legacy portal (**Entra ID > Multifactor authentication > Getting started > Configure > Additional cloud-based MFA settings**):

| Setting | What to know |
|---|---|
| **Trusted IPs** | Skip MFA from corporate IP ranges. Needs **P1**. Up to **50** IP ranges for managed tenants; only **public** ranges; federated tenants can trust **All Federated Users**. **Microsoft recommends Conditional Access location conditions instead** (IPv6 support, better control). |
| **App passwords** | For older rich clients that don't support modern auth, outside the corporate network. |
| **Remember MFA on trusted devices** | Skip MFA for a number of days on a browser after a successful sign-in. Microsoft recommends **90 days or fewer**. **Revoke sessions** to remove trust. **Not compatible with B2B users or the Conditional Access sign-in frequency control.** |

> [!EXAM]
> If the requirement is "do not prompt for MFA when users are in the corporate network", the modern answer is a **named location marked trusted + Conditional Access policy**, not the legacy trusted IPs feature.

## Self-service password reset (SSPR)

SSPR lets users **reset or unlock** their own account without the helpdesk. Fewer tickets, faster recovery.

### Configuration choices

- **Scope**: SSPR enabled for **None**, **Selected** group, or **All** users. (Piloting with a group is typical.)
- **Authentication methods** available for SSPR: Microsoft Authenticator (notification or code), software and hardware **OATH tokens**, **SMS**, **voice call** and **email OTP**. Security questions only in the legacy policy.
- **Number of methods required**: **1 or 2**. Microsoft recommends users register **two or more**. Authenticator, software OATH and hardware OATH **count as one method** and can't be combined to satisfy a two-method requirement.
- **Registration**: require users to register **when they sign in**, and set a **reconfirmation period** from **0 to 730 days** (0 = never reconfirm). Without enforced registration, users can register at `aka.ms/ssprsetup`.
- **Notifications**: notify users on resets (to primary and alternate email), and optionally notify **all Global Administrators** when other admins reset their passwords.
- **Admins** are *not* enabled for SSPR by default. When an administrator role is assigned, a **stronger two-gate password policy** applies, meaning administrators must complete two methods.

> [!WARNING]
> Changing the number of methods can lock users out. Raising the requirement from one to two blocks users who only have one registered method; lowering it never blocks anyone.

Users can combine their **MFA and SSPR registration** in the **combined security information** experience (`mysignins.microsoft.com/security-info`).

### Password writeback

**Password writeback** sends changes made in Entra ID back to **on-premises AD DS in real time** through Entra Connect or **Cloud Sync**. It's a **synchronous** operation, so users get immediate feedback if the password doesn't satisfy on-premises policy.

Requirements and behavior:

- A hybrid identity model (**PHS, PTA or AD FS**) plus **Entra Connect or Cloud Sync**.
- Needs **Entra ID P1** or higher for hybrid password reset scenarios.
- Communication is **outbound over port 443** through an Azure Service Bus relay, so no inbound firewall rules.
- On-premises policy (history, complexity, age, filters) is checked first.
- Supports user and admin **voluntary and forced changes**, **SSPR from the portal**, and **admin-initiated resets** from the admin center and Graph.
- **Not supported:** users in **protected AD groups**, resets through **PowerShell v1/v2**, admin resets from the **Microsoft 365 admin center**, and SSPR with writeback for a security group that is in **staged rollout**.
- A separate setting lets users **unlock** on-premises accounts without resetting.
- If writeback is down, the user sees an error that their password can't be reset right now.
- Users with **"Password never expires"** set in AD won't be prompted to change at next sign-in.

> [!TIP]
> "Users who sync from AD can reset in the cloud but the reset isn't taking effect on-premises" = **password writeback is not enabled**.

## Putting it together

Contoso wants fewer helpdesk calls for hybrid users.

1. Enable SSPR for **All** users with **two** methods required.
2. Require registration at sign-in with a **180-day** reconfirmation.
3. Enable **password writeback** with **Cloud Sync**, and allow account unlock.
4. Enforce MFA using **Conditional Access** with a **trusted named location**, not trusted IPs.
5. Enable **Report suspicious activity** for all users.

## Key takeaways

- Conditional Access is the recommended MFA enforcement; per-user MFA and service settings are legacy.
- Fraud alert and block/unblock were removed March 1, 2025; use **Report suspicious activity**.
- SSPR: None/Selected/All; 1 or 2 methods; reconfirmation 0-730 days.
- Authenticator + OATH count as a single method.
- Password writeback: hybrid users, P1+, outbound 443, not for protected AD groups.
