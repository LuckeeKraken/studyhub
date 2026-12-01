---
objectives:
- Describe a **Conditional Access (CA) policy** as an if-then statement and name its required parts
- Choose the right **assignments** (users, target resources, conditions) and **grant controls**
- Explain **"Require all" vs "Require one"** and the grant-control validation order
- Plan a safe rollout: **emergency accounts, report-only mode, naming, phased deployment**
sources:
- Conditional Access policies | https://learn.microsoft.com/en-us/entra/identity/conditional-access/concept-conditional-access-policies
- Conditional Access grant controls | https://learn.microsoft.com/en-us/entra/identity/conditional-access/concept-conditional-access-grant
- Conditional Access target resources | https://learn.microsoft.com/en-us/entra/identity/conditional-access/concept-conditional-access-cloud-apps
- Require MFA for all users | https://learn.microsoft.com/en-us/entra/identity/conditional-access/policy-all-users-mfa-strength
- Troubleshoot Conditional Access | https://learn.microsoft.com/en-us/entra/identity/conditional-access/troubleshoot-conditional-access
---

## What Conditional Access is

**Conditional Access** is the Microsoft Entra **policy engine** that makes access decisions from signals. Every policy is an **if-then statement**: *if* a user from a certain place on a certain device wants a certain app, *then* require something (or block).

A policy needs at minimum:

- a **name**
- at least one **user or group** assignment
- at least one **target resource**
- at least one **access control**: **Block**, or **Grant** with one or more requirements

Policies are evaluated **after first-factor authentication**. CA is not a first line of defence against denial-of-service; it uses signals to decide.

> [!REMEMBER] **Licensing:** Conditional Access needs **Microsoft Entra ID P1**. Policies that use **user risk or sign-in risk** need **P2**.

## Assignments: who, what, where

| Block | What you pick |
|---|---|
| **Users** | Include and exclude users, groups, **directory roles**, **guest/external users**, or **workload identities** |
| **Target resources** | Cloud apps, **user actions**, or **authentication context** |
| **Network** | Named locations, trusted IPs, and Global Secure Access compliant network |
| **Conditions** | Sign-in risk, device platform, client apps, filter for devices (and others) |

A policy applies **only when all configured conditions are satisfied**. A condition that is not configured is not evaluated.

### Target resources in detail

- **All resources** (formerly *All cloud apps*): applies to all token requests. Microsoft recommends a **baseline MFA policy for all users and all resources with no exclusions**.
- **Office 365** app group: targets the Microsoft 365 suite (Exchange, SharePoint, Teams…) together. Use the group rather than individual apps to avoid **service dependency** problems.
- **Windows Azure Service Management API**: covers Azure portal and Azure Resource Manager. Azure CLI and Azure PowerShell can be affected indirectly.
- **User actions**: *Register security information* and *Register or join devices*.

> [!EXAM] **Service dependencies:** if an app calls another resource that a policy blocks (for example the Azure portal calling Azure Resource Manager), the sign-in fails. Include **both** in the policy.

## Access controls

### Block access

The strongest control. It overrides any other setting. Be careful with **Block** on *all users + all resources*: it can lock out the whole organization.

> [!WARNING] Never combine **Block** or **Require compliant device** with **all users and all resources** without excluding **emergency access accounts**.

### Grant controls

| Control | Meaning |
|---|---|
| **Require multifactor authentication** | User must complete MFA |
| **Require authentication strength** | A specific set of allowed methods (for example phishing-resistant) |
| **Require device to be marked as compliant** | Intune compliance |
| **Require Microsoft Entra hybrid joined device** | Device joined to on-prem AD and registered in Entra |
| **Require approved client app** | Being retired; use app protection policy instead |
| **Require app protection policy** | Intune MAM policy on the mobile app |
| **Require password change** | Used with **user risk** conditions |
| **Require terms of use** | User must accept a ToU |

When you select several controls, choose how to combine them:

- **Require all the selected controls** (**AND**, the default)
- **Require one of the selected controls** (**OR**)

> [!EXAM] Validation order for grant controls: **MFA first, then device state, then terms of use.**
> **Require password change** needs **All resources** plus a **user risk** condition and **cannot be combined with other controls**.

### Session controls (covered next chapter)

Sign-in frequency, persistent browser session, app enforced restrictions, Conditional Access App Control, CAE customization.

## Planning a safe rollout

1. **Exclude emergency access (break-glass) accounts** from every policy that could lock people out.
2. Start in **report-only mode** and review results. Run it for **at least a week** so you capture normal business cycles.
3. Use the **What If** tool to simulate sign-ins before enabling.
4. Follow a **naming convention** (for example `CA001 - Require MFA - All users - All apps`).
5. Roll out in **phases**: block legacy authentication and protect administrators first, then all users, then add risk-based policies.
6. Use **policy templates** as a starting point. Templates are created in **report-only** by default.

Facts worth remembering:

- A tenant can have up to **240** Conditional Access policies.
- If **no policy applies**, an access token is issued. To deny something you need an explicit **block** policy.
- **Deleted** policies can be restored within **30 days**.
- Least-privilege role for managing policies: **Conditional Access Administrator**. **Security Reader** is the minimum to view them.

## Putting it together

Contoso wants every sign-in to use MFA, with admins using phishing-resistant methods.

1. Policy 1: **All users**, exclude two break-glass accounts, **All resources**, grant **Require authentication strength: Multifactor authentication**.
2. Policy 2: **Directory roles** (Global Administrator, etc.), **All resources**, grant **Phishing-resistant MFA** strength.
3. Both start in **report-only**. After a week of checking the sign-in logs they are switched **On**.

## Key takeaways

- A policy = **assignments + conditions + controls**, evaluated after first-factor sign-in.
- Multiple grant controls combine with **AND** by default.
- **Always** exclude emergency accounts and start in **report-only**.
- No matching policy means **access allowed**; use block policies for denials.
- CA requires **P1**; risk conditions require **P2**.
