---
objectives:
- Use **PIM for Groups** to give just-in-time membership or ownership
- Explain **role-assignable groups** and their protections
- Design **emergency access (break-glass) accounts** correctly
- Apply PIM best practices to avoid lockout
sources:
- PIM for Groups | https://learn.microsoft.com/en-us/entra/id-governance/privileged-identity-management/concept-pim-for-groups
- Emergency access accounts | https://learn.microsoft.com/en-us/entra/identity/role-based-access-control/security-emergency-access
- PIM deployment plan | https://learn.microsoft.com/en-us/entra/id-governance/privileged-identity-management/pim-deployment-plan
- Configure Microsoft Entra role settings | https://learn.microsoft.com/en-us/entra/id-governance/privileged-identity-management/pim-how-to-change-default-settings
---

## PIM for Groups

**PIM for Groups** lets users activate **just-in-time membership or ownership** of a Microsoft Entra **security group** or **Microsoft 365 group**. Those groups can control access to Entra roles, Azure roles, Azure SQL, Key Vault, Intune and other apps. It was called **Privileged Access Groups** until January 2023.

- Policies are like PIM for roles: **approval, MFA, justification, maximum activation time**.
- **Each group has two policies**: one for **membership** activation and one for **ownership** activation.
- It lets you grant a group access to **many roles at once** so users activate once instead of once per role.

> [!TIP] When a group elevates users into Entra roles, **require approval** for eligible member assignments. Otherwise a lower-privileged admin who can reset a user's credentials could activate it.

### Role-assignable groups

- Only groups **created as role-assignable** can be assigned an **Entra role**.
- For role-assignable groups, only **Global Administrator, Privileged Role Administrator or the group Owner** can manage the group. Nobody else can change credentials of members and owners (including eligible ones). To change credentials you need at least **Privileged Authentication Administrator**.
- A group does **not** have to be role-assignable to be enabled in PIM.
- Even for non-role groups that guard sensitive resources, Microsoft recommends considering role-assignable creation for the extra protection.

### Requirements and limits

- Any **security group** or **Microsoft 365 group** can be enabled, **except dynamic-membership groups and groups synchronized from on-premises**.
- More than 500 groups can be enabled in PIM, but only **500** can be **role-assignable**.
- A role-assignable group can't have other groups as **active** members, but a group can be an **eligible** member.
- Entra won't remove the **last active owner**; PIM retries deactivation for up to **30 days**.
- For **SharePoint, Exchange and Purview** roles, prefer **PIM for Entra roles** to avoid long activation delays.
- If the group is used for **app provisioning (SCIM)**, activations normally provision in **2–10 minutes**; throttling applies (**5 requests per 10 seconds** per enterprise app), and the sync cycle is **40 minutes**.

> [!NOTE] Onboarding is done with **Bring groups into PIM** under PIM > Groups, then you assign eligibility, activate and approve.

## Emergency access accounts

Emergency access (break-glass) accounts prevent being **locked out** of your tenant. Use them only when absolutely necessary.

**Why you need them**

- Federation or the identity provider is down.
- Admins can't complete MFA (devices or the service unavailable).
- The last Global Administrator leaves.
- All Global/Privileged Role Administrators are eligible, approval is required, and **no active approvers remain**.

**How to set them up**

| Item | Guidance |
|---|---|
| **Number** | **Two or more** |
| **Type** | **Cloud-only**, on `*.onmicrosoft.com`, not federated or synced |
| **Role** | **Global Administrator**, **active permanent** (not eligible) in PIM |
| **Authentication** | **Phishing-resistant**, different from normal admins: **passkeys (FIDO2)** or **certificate-based** authentication |
| **Credentials** | Shouldn't expire or be cleaned up automatically; not tied to one person or personal phones |
| **Workstation** | Use a designated secure workstation (e.g., Privileged Access Workstation) |
| **Federation** | Keep on-prem and cloud emergency access separate |
| **Storage** | Known only to authorized individuals; secure, fireproof safes in **separate locations** |

**Conditional Access**: **exclude** the accounts from any policy that blocks or restricts sign-in (a dedicated group such as *EmergencyAccess* helps). **Report-only** policies don't need exclusion.

**Monitoring**: send **sign-in logs to Azure Monitor** and create an **alert on any sign-in** by the accounts (use object IDs or UPNs; severity 0/critical, email or SMS). If it fires, **preserve logs** and run a post-mortem (drill, real emergency, or misuse).

**Validation**: drill **at least every 90 days** and after staff or subscription changes; confirm sign-in works, the authorized list is current, monitoring fires, and **MFA/SSPR isn't registered to any individual's device**.

> [!EXAM] Emergency account = **cloud-only, `*.onmicrosoft.com`, permanent active Global Administrator, phishing-resistant method, excluded from CA, monitored with an alert**.

## Putting it together

The security team creates two accounts `bg1@contoso.onmicrosoft.com` and `bg2@...` with FIDO2 keys stored in separate safes, permanent active Global Administrator, added to the *EmergencyAccess* group excluded from all blocking Conditional Access policies. An Azure Monitor alert emails the CISO on any sign-in. A **PIM for Groups** policy gives the cloud-ops team just-in-time ownership of a role-assignable group that holds the Exchange Administrator role, with **approval required**.

## Key takeaways

- PIM for Groups: **two policies per group** (member and owner).
- Only **role-assignable** groups can hold Entra roles; **no dynamic or on-prem synced** groups in PIM.
- Emergency accounts: **two+, cloud-only, permanent GA, phishing-resistant, excluded from CA, alerted and drilled at least every 90 days**.
