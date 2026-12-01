---
objectives:
- Explain the difference between built-in and custom Microsoft Entra roles, and when a custom role is needed
- Work out a user's **effective permissions** from role, scope and group membership
- Recommend and configure **administrative units** (AUs), including restricted management AUs
- Pick the least-privileged role for a task
sources:
- Overview of role-based access control in Microsoft Entra ID | https://learn.microsoft.com/en-us/entra/identity/role-based-access-control/custom-overview
- Administrative units in Microsoft Entra ID | https://learn.microsoft.com/en-us/entra/identity/role-based-access-control/administrative-units
- Restricted management administrative units | https://learn.microsoft.com/en-us/entra/identity/role-based-access-control/admin-units-restricted-management
- Microsoft Entra built-in roles reference | https://learn.microsoft.com/en-us/entra/identity/role-based-access-control/permissions-reference
- Role-assignable groups | https://learn.microsoft.com/en-us/entra/identity/role-based-access-control/groups-concept
---

## Why delegation matters

Every identity task in this exam (resetting a password, creating a Conditional Access policy, registering an app) is done by *someone*. If that someone is always a Global Administrator, one stolen credential gives an attacker the whole tenant. Microsoft Entra **role-based access control (RBAC)** lets you hand out just enough permission, to just enough people, over just enough of the directory. That is the **principle of least privilege**, and nearly every question in this chapter is a variation of it.

> [!REMEMBER]
> Two separate role systems exist. **Microsoft Entra roles** control Entra resources (users, groups, apps) through Microsoft Graph. **Azure roles** control Azure resources (VMs, storage) through Azure Resource Manager. Entra role permissions can't be used in an Azure custom role, and the reverse is also true.

## Built-in versus custom roles

| | Built-in roles | Custom roles |
|---|---|---|
| Created by | Microsoft | Your organization |
| Can you edit them? | No, permissions are fixed | Yes |
| Permissions come from | A fixed set | A preset list of permissions you pick from |
| License | Free | **Microsoft Entra ID P1** for every user who has a custom role assignment |

A custom role is made in two steps: **create the role definition** (a collection of permissions) and then **assign it**. Reach for a custom role only when no built-in role is narrow enough. For example, "can reset passwords but also manage app registration credentials" may not match any single built-in role.

### Built-in roles you must recognise

The exam rarely asks you to memorise every role, but it expects you to match a task to the *least* powerful role that can do it.

| Role | What it is for |
|---|---|
| Global Administrator | Everything in Entra ID and the Microsoft services that use Entra identities |
| Privileged Role Administrator | Manages role assignments and all aspects of Privileged Identity Management |
| Privileged Authentication Administrator | Views, sets and resets authentication methods for **any** user, including admins |
| Authentication Administrator | Same, but only for **non-admin** users |
| User Administrator | Manages users and groups, and can reset passwords for limited admins |
| Groups Administrator | Creates and manages groups and group settings such as naming and expiration policies |
| Helpdesk Administrator | Resets passwords for non-administrators and other Helpdesk Administrators |
| Application Administrator | Manages app registrations and enterprise apps |
| Cloud Application Administrator | Same as Application Administrator, **except Application Proxy** |
| Conditional Access Administrator | Manages Conditional Access |
| Security Administrator / Security Reader | Manage / read security information and reports |
| Global Reader | Reads everything a Global Administrator can, but can't change anything |
| Hybrid Identity Administrator | Manages AD-to-Entra provisioning, Entra Connect, PTA, PHS, seamless SSO and federation settings |
| External Identity Provider Administrator | Configures identity providers for direct federation |
| Domain Name Administrator | Manages domain names |
| License Administrator | Manages product licenses on users and groups |
| Identity Governance Administrator | Manages access for identity governance scenarios |
| Attribute Definition / Attribute Assignment Administrator | Define custom security attributes / assign them |

> [!EXAM]
> Spot the difference between **Authentication Administrator** (non-admin users only) and **Privileged Authentication Administrator** (any user, including admins). "Reset MFA for a Global Administrator" needs the privileged one.

## Role assignments: three ingredients

A role assignment ties together three things:

1. **Security principal**: a user, a role-assignable group, or a service principal.
2. **Role definition**: the permissions.
3. **Scope**: where those permissions apply.

You grant access by creating an assignment and revoke it by removing it. One role definition can be assigned many times at different scopes.

### Scopes

- **Tenant** (organization-wide).
- **Administrative unit** (a container for part of the organization).
- **A single Entra resource**: a group, an enterprise application, or an app registration.

There is a subtlety that is easy to miss: a role over a **container** (tenant or AU) gives permissions over the *objects inside*, not over the container itself, while a role over a **resource** applies to that resource only and **does not extend to its members**. A role scoped to a group doesn't give you rights over the group's members.

### Assignment options

- **Direct assignment** to a user (the default).
- **Role-assignable groups** (Entra ID P1): assign the role to a group, and membership changes update permissions automatically.
- **Privileged Identity Management** (Entra ID P2): *eligible*, time-limited, just-in-time activation (covered in chapter 4.4).

> [!NOTE]
> Entra role assignments can be managed in the admin center, Microsoft Graph PowerShell and the Graph API. The **Azure CLI is not supported** for Entra role assignments.

## Evaluating effective permissions

When someone calls Microsoft Graph, Entra works out access like this: the caller presents a token, Entra looks at the role memberships (from the `wids` claim in the token, or by retrieving all assignments that apply directly or through group membership), checks whether the requested action is included at the requested scope, and **denies by default** if nothing grants it.

So a user's **effective permissions** are the **union** of every role assignment that applies to them, including those inherited through group membership, evaluated at the scope of the object they are acting on. There are no "deny" role assignments in Entra RBAC; you only add or remove grants.

> [!TIP]
> To answer "can X do Y to Z?" ask three questions. What roles does X hold (directly or via groups)? Do any of those roles include the action Y? Is the assignment scoped over Z (tenant-wide, or an AU that contains Z)?

### Role-assignable groups

Groups that will hold Entra roles must be created as **role-assignable** (`isAssignableToRole = true`). The rules are strict, which makes them popular exam material:

- It can only be set **when creating** the group and cannot be changed later.
- Membership type must be **Assigned**, never dynamic.
- Groups can't be nested into them.
- Maximum **500** role-assignable groups per tenant.
- Creating one requires at least **Privileged Role Administrator**. By default that role also manages membership, though you can delegate by adding group owners.
- Needs Entra ID **P1**. Using PIM to make the group *eligible* needs **P2**.

## Administrative units

An **administrative unit (AU)** is a container that can hold **users, groups or devices**. It lets you scope a role to part of the organization: for example, a Helpdesk Administrator who can only manage the users in the "Seattle" AU.

### When to recommend an AU

- A decentralised organization where each division has its own IT team (the doc's example: schools in a university).
- Geographic delegation, with admins who should only manage users in their region.
- Any time you want Helpdesk or User Administrators limited to a subset of users.

### Facts to know

- A role assigned to someone who is **not** scoped to an AU applies to the **whole tenant**.
- Membership can be **manual** or **dynamic (rule-based) for users and devices**. Dynamic membership for *groups* isn't supported.
- A user can belong to **more than one** AU.
- AUs **cannot be nested**.
- Licensing: creating AUs needs Entra ID Free; **each AU administrator** needs **Entra ID P1**; AU members need Free (P1 is needed per member when dynamic membership rules are used).
- Adding a **group** to an AU puts the *group object* in scope, **not its members**. A scoped User Administrator can manage the group's name and membership but not the member users' properties, passwords or authentication methods. To manage those users, add them to the AU directly.
- AUs scope **management**, not **visibility**. Scoped admins and members can still browse other users and groups using default permissions.
- Scoped admins can manage user properties, passwords, licenses, sign-in blocking and MFA credentials, create and manage groups, and enable, disable or delete devices (and read BitLocker keys). Managing devices in **Intune** is not supported through AU scope.

> [!WARNING]
> A common trap: "I added the Sales group to the AU, so the Helpdesk admin can reset passwords for everyone in Sales." They can't. The group is in the AU, but the **users** aren't.

### Restricted management administrative units

A **restricted management AU** protects sensitive objects from being changed by **anyone except** admins you explicitly assign at that AU's scope. It is how you keep, say, executive accounts out of reach of ordinary tenant-level Helpdesk or even Global Administrators.

- Members can be **users, devices and security groups**. Microsoft 365 groups, mail-enabled security groups and distribution groups can't be members.
- It must be chosen **when the AU is created** and can't be changed afterwards.
- A tenant-scoped **Global Administrator can't modify** objects inside unless they first assign themselves a role scoped to that AU (an auditable event). A Global Administrator *can* manage the AU itself: create or delete it, change membership and assign roles at its scope.
- Blocked for non-scoped admins: changing properties, deleting, resetting passwords, and changing group owners or members.
- Objects in a restricted AU **can't be managed by Entra ID Governance features** such as PIM, entitlement management, lifecycle workflows or access reviews.
- Maximum **100** restricted management AUs per tenant. AU administrators need P1.

## Putting it together: a worked example

Contoso has regional helpdesks. The Seattle helpdesk should reset passwords only for Seattle users, and the CEO's account must be untouchable by anyone but the security team.

1. Create an AU "Seattle" with dynamic membership on `city eq "Seattle"`.
2. Assign **Helpdesk Administrator** to the helpdesk group, **scoped to the Seattle AU**.
3. Create a **restricted management AU** called "Executives", add the CEO, and assign **User Administrator** scoped to that AU to the security team only.

Result: Seattle helpdesk staff can reset Seattle passwords but not London's. Nobody else, not even a tenant-wide Helpdesk Administrator or a Global Administrator who hasn't self-assigned, can change the CEO's account.

## Key takeaways

- Built-in roles are free and fixed; custom roles need P1 per assigned user.
- Role assignment = principal + role + scope; effective permission is the union of all assignments that apply.
- Container scope (tenant, AU) grants rights over the contents; resource scope applies to the resource only.
- Role-assignable groups: set at creation, assigned membership only, 500 per tenant.
- AUs scope management, not visibility; group in an AU does not bring its members.
- Restricted management AUs lock objects down even from Global Administrators, and must be set at creation.
