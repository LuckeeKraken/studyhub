---
objectives:
- Explain **Privileged Identity Management (PIM)** and its capabilities
- Differentiate **eligible vs active** and **permanent vs time-bound** assignments
- Configure **role settings**: activation duration, MFA, justification, approval, authentication context
- Know required **roles** and **safeguards**
sources:
- What is PIM | https://learn.microsoft.com/en-us/entra/id-governance/privileged-identity-management/pim-configure
- Configure Microsoft Entra role settings | https://learn.microsoft.com/en-us/entra/id-governance/privileged-identity-management/pim-how-to-change-default-settings
- Assign Microsoft Entra roles in PIM | https://learn.microsoft.com/en-us/entra/id-governance/privileged-identity-management/pim-how-to-add-role-to-user
- PIM deployment plan | https://learn.microsoft.com/en-us/entra/id-governance/privileged-identity-management/pim-deployment-plan
---

## What PIM provides

**Privileged Identity Management (PIM)** manages, controls and monitors access to important resources in Entra ID, Azure and other Microsoft Online Services (Microsoft 365, Intune).

- **Just-in-time** privileged access
- **Time-bound** access with start and end dates
- **Approval** to activate privileged roles
- **MFA** enforced on activation
- **Justification** captured on activation
- **Notifications** when roles are activated
- **Access reviews** of role holders
- **Audit history** you can download
- Prevents removing the **last active Global Administrator** and **Privileged Role Administrator**

PIM covers **Microsoft Entra roles**, **Azure resource roles**, **PIM for Groups** (next chapter) and (preview) app roles.

## Eligible vs active

| | **Eligible** | **Active** |
|---|---|---|
| Needs action to use? | Yes: MFA, justification, approval | No |
| Privileges | Only after activation | **Always** |

Each can be **permanent** or **time-bound** giving four combinations. Microsoft recommends **zero permanent active assignments** apart from emergency access accounts, and **least privilege**.

> [!EXAM] There's **no difference in access** between eligible-after-activation and permanent active; the difference is the access isn't needed all the time.

## Assigning roles

Path: **ID Governance > Privileged Identity Management > Microsoft Entra roles > Roles > Add assignments**. Choose role, member (users, groups or agent identities), **Eligible** or **Active**, dates. Needs at least **Privileged Role Administrator**.

Safeguards:

- An assignment can't be **shorter than 5 minutes** or removed within 5 minutes.
- The **last active Global Administrator** can't be removed.
- **Time-bound** last Global Administrator assignments aren't removed at expiry.
- Assigning a built-in role to a **guest** gives them member-level permissions of that role.
- Both **built-in and custom** roles are supported.

Who manages PIM: **Privileged Role Administrator** or **Global Administrator**. Global Admins, Security Admins, Global Readers and Security Readers can **view**.

## Role settings

Settings are **per role**; each role is independent. Path: **Roles > select role > Role settings > Edit**. You need at least **Privileged Role Administrator**.

### Activation settings

| Setting | Notes |
|---|---|
| **Activation maximum duration** | **1 to 24 hours** |
| **Require MFA on activation** | Users might not be prompted if they already did strong auth in the session |
| **Require Conditional Access authentication context** | e.g., an **authentication strength**, compliant device, terms of use |
| **Require justification** | Business reason |
| **Require ticket information** | Informational only; **not validated** |
| **Require approval** | Approver needs **no role**; pick at least one, recommended **two**; if none chosen, active **Privileged Role Administrators or Global Administrators** approve |

Authentication context notes:

- **Create and enable the CA policy first**. Target all or eligible users, not the context **and** a directory role together.
- If **no policy targets the context**, PIM **falls back to MFA** (not when the policy is off, report-only or excludes the user).
- Use **sign-in frequency = Every time** to force reauthentication; one reauth gives a **10-minute window** across Entra roles, Azure roles and PIM for Groups.
- Activation **doesn't restrict later use**; add a second CA policy that targets directory roles.

> [!WARNING] You can be **locked out** if all Global/Privileged Role Administrators are eligible, approval is required and no approvers are set. Configure emergency access accounts and specific approvers.

### Assignment settings

| Setting | Meaning |
|---|---|
| **Allow permanent eligible assignment** | Permanent eligible allowed |
| **Expire eligible assignments after** | Requires an end date |
| **Allow permanent active assignment** | Permanent active allowed |
| **Expire active assignments after** | Requires an end date |
| **Require MFA on active assignment** | MFA when an admin creates an active assignment (**can't enforce MFA at later use**) |
| **Require justification on active assignment** | Reason when creating |

**Notifications** can be turned off, limited, or sent to extra recipients; one event notifies up to **1,000** recipients. Role settings are called **rules** in Graph (`unifiedRoleManagementPolicy`).

## Deployment guidance

- Bring **Global Administrator and Security Administrator** under PIM first, then other roles marked **Privileged**.
- For Azure, protect **Subscription Owner** and **User Access Administrator**.
- Require **approval** for the highest roles (Global Administrator).
- Configure **alerts** and **access reviews**.
- Review audit history of the last **30 days**; weekly review and monthly export recommended.
- Pilot first; roll back by changing eligible to active with **Make active**.

## Putting it together

Contoso makes all admins **eligible**. Global Administrator requires **approval** by two other admins, **MFA**, **justification** and a **4-hour** maximum activation. Security Administrator requires MFA and an **authentication context** with a **phishing-resistant** strength. Two emergency accounts keep **permanent active** Global Administrator.

## Key takeaways

- **Eligible** = must activate; **Active** = always on.
- Activation length **1–24 hours**; approvers need **no role**.
- No CA policy for the context = **MFA fallback**.
- PIM can't enforce MFA on **later use** of an active assignment.
