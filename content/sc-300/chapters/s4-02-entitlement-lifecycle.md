---
objectives:
- Set **expiration and extension** rules for access package assignments
- Manage **external users** with **connected organizations** and understand guest cleanup
- Configure environment settings so **guests can use access packages**
- Describe **lifecycle workflows** (joiner, mover, leaver)
sources:
- Create an access package (lifecycle) | https://learn.microsoft.com/en-us/entra/id-governance/entitlement-management-access-package-create
- Entitlement management and external users | https://learn.microsoft.com/en-us/entra/id-governance/entitlement-management-external-users
- Entitlement management overview | https://learn.microsoft.com/en-us/entra/id-governance/entitlement-management-overview
- Lifecycle workflows | https://learn.microsoft.com/en-us/entra/id-governance/what-are-lifecycle-workflows
---

## Expiration and extensions

On the **Lifecycle** tab of a policy:

| Setting | Options |
|---|---|
| **Assignments expire** | On a date, **number of days (0 to 3660)**, number of hours, or **never** |
| **Users can request a specific timeline** | Users pick start and end dates |
| **Allow users to extend access** | Users get emails **14 days and 1 day** before expiry |
| **Require approval to grant extension** | Uses the approval settings from the Requests tab |
| **Require an access review** | Periodically verify the user still needs access |

Details:

- Extension requests must happen while the user is **still in policy scope**.
- If the policy has an **explicit end date**, extensions can't go past it.
- When an assignment expires without extension, the **access is removed**.

## External users

Entitlement management uses **Microsoft Entra B2B**. External users authenticate in **their home directory** and get a **guest representation** in yours.

### Connected organizations

A **connected organization** is an external **Entra directory or domain** (or a social identity provider) you collaborate with. A policy can allow requests from:

- **Specific** connected organizations
- **All** connected organizations
- **All users**, including people from no connected organization (requires **email one-time passcode** to be enabled; a connected org is auto-created when they request)

Requirements and tips:

- The **catalog's "Enabled for external users"** setting must be **Yes**.
- Mark the package **hidden** so it doesn't appear in My Access for everyone; share the **My Access request link**.
- **Require approval**; make partner contacts **sponsors/approvers**.
- B2B **allow/blocklists take precedence**: a blocked domain isn't invited.
- When an approved user isn't in your directory, a **guest is created** (Entra doesn't email them at that moment); once access is delivered, they receive an email.

### When the last assignment ends

Default behavior:

1. The guest is **blocked from signing in**.
2. After **30 days**, the **guest account is removed**.

Configure under **ID Governance > Entitlement management > Control configurations > Lifecycle of external users**:

- **Remove external user**
- **Block external user from signing in** (blocked users **can't re-request** access)
- **Days before removal** (0 = remove immediately)

Changes affect only users who later lose their last assignment. These settings apply only to guests **invited through entitlement management** (or converted to governed lifecycle). Guests are told when access **expires**, not when the account is **removed**.

### Other settings to verify

- **B2B collaboration**: set **Guests can invite = No** so invitations happen only through governed processes.
- **Cross-tenant access settings**: inbound B2B collaboration must allow the partner tenants.
- **Conditional Access**: **exclude the Entitlement Management app** from policies that would block guests (device, location, MFA).
- **SharePoint Online**: org-level external sharing set to **Anyone** or **New and existing guests**; **Existing guests** limits access to people invited via entitlement management.
- **Microsoft 365 groups**: *Let users add new guests* **On**.
- **Teams**: *Allow guest access* **On**.

## Lifecycle workflows

**Lifecycle workflows** (Entra ID Governance) automate the **joiner, mover, leaver** process through **tasks** and **execution conditions**.

| Phase | Example |
|---|---|
| **Joiner** | New employee: send manager an email, generate a temporary password, add to groups, assign access packages |
| **Mover** | Marketing to sales: change group memberships and access |
| **Leaver** | Retirement or termination: disable and remove accounts, remove access |

- Triggers are **based on user attributes**, such as sending an email **seven days before `employeeHireDate`**. Both **scheduled** and **on-demand** runs exist.
- Tasks include sending email, generating temporary passwords, disabling/removing accounts, **assigning/removing access packages**, group membership, and **Logic Apps/custom task extensions** (up to 100).
- Limit: **100 workflows**. Needs **Entra ID Governance** or **Entra Suite**.
- **Workflow history and audit logs** help troubleshooting.

## Putting it together

Partner agency staff request the "Campaign contractor" package. The policy sets **180-day** expiration with extension requests allowed and a **quarterly access review**. When a contractor's last assignment ends, the guest is **blocked**, and **30 days later removed**. A lifecycle workflow disables employee accounts on the last working day.

## Key takeaways

- Assignments expire and users can **extend** (reminders at **14 days and 1 day**).
- **Connected organizations** let you pre-approve partner tenants.
- Last assignment gone: **block sign-in, delete after 30 days** (configurable).
- **Exclude the Entitlement Management app** from CA policies that block guests.
- **Lifecycle workflows** handle joiner/mover/leaver tasks.
