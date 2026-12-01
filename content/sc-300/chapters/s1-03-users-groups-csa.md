---
objectives:
- Create, configure, restore and manage **users** and understand member versus guest users
- Choose between **assigned** and **dynamic** group membership and the right group type
- Plan **group nesting** and **group-based** assignments correctly
- Define and assign **custom security attributes** and delegate them safely
sources:
- Learn about groups and group membership | https://learn.microsoft.com/en-us/entra/fundamentals/concept-learn-about-groups
- Role-assignable groups | https://learn.microsoft.com/en-us/entra/identity/role-based-access-control/groups-concept
- What are custom security attributes? | https://learn.microsoft.com/en-us/entra/fundamentals/custom-security-attributes-overview
- Default user permissions | https://learn.microsoft.com/en-us/entra/fundamentals/users-default-permissions
---

## Users: the basics

A **user** in Microsoft Entra ID is an identity object that can authenticate. Users arrive in four main ways: created in the cloud, **synced** from on-premises AD (chapter 1.8), **invited** as B2B guests (chapter 1.6), or **provisioned** automatically by HR-driven or cross-tenant processes.

### Member versus guest

- **Member:** an internal user. By default members can read most directory information, manage their own profile, register apps and create groups (unless you restrict it, see chapter 1.2).
- **Guest:** an external user with restricted defaults. They can read their own properties and see limited information about other users and groups.

`UserType` describes the **relationship** to your organization, not how the person signs in. Change it only when the relationship really changes.

### Things you do to users

- **Create** in the Entra admin center, with Graph PowerShell, or in bulk (chapter 1.4).
- **Edit** properties such as job title, department, manager and usage location. **Usage location** matters because a license can't be assigned without one.
- **Delete and restore:** deleted users go to a soft-delete state (a **30-day** recycle bin) from which you can restore them. After that they are permanently removed.
- **Block sign-in** to disable an account without deleting it.
- **Revoke sessions** to invalidate refresh tokens (chapter 2.3).

> [!TIP]
> If a question says "a user was deleted by mistake a week ago, restore them with all their group memberships and mailbox", the answer is restore from the **Deleted users** list. After 30 days it's too late.

## Groups

Groups assign access, licenses and policies to many identities at once.

| Group type | Purpose | Members | Notes |
|---|---|---|---|
| **Security** | Manage access to resources and apps | Users, **devices**, **service principals** | Can be nested in other security groups |
| **Microsoft 365** | Collaboration (mailbox, SharePoint, Teams) | **Users only** | External users can be members; can't be nested |

### Membership types

- **Assigned:** you add members yourself.
- **Dynamic user:** rules add and remove **users** automatically as their attributes change.
- **Dynamic device:** rules add and remove **devices** automatically.

A group can be dynamic for users **or** devices, never both. Device rules can reference only device attributes, not the attributes of the device's owner.

> [!NOTE]
> Dynamic membership rules need Entra ID **P1**. A typical rule: `user.department -eq "Sales" -and user.accountEnabled -eq true`. Because membership is rule-driven, you can't add or remove members manually.

### Nesting and group-based licensing

- **Security groups can be nested** in other security groups, but the documentation warns that only members of the *parent* group get access to shared resources, so test before relying on nesting.
- **Microsoft 365 groups can't be nested.**
- Many features **don't honor nested groups**. Group-based licensing, for example, assigns licenses only to users in the first-level group (chapter 1.4).

### Role-assignable groups, again

If a group will receive an Entra role, create it as role-assignable at creation time (assigned membership only, 500 per tenant, P1). Recap from chapter 1.1.

### Housekeeping

- Give each group **at least two owners**.
- Use **access reviews** (chapter 4.3), **expiration policies** (chapter 1.2) and **naming policies** to reduce stale groups.
- Some groups (on-premises synced, distribution lists, mail-enabled security groups) must be managed in their source system or in the Exchange or Microsoft 365 admin center.

## Custom security attributes

**Custom security attributes** are your own business-specific key-value pairs that you define and assign to Entra objects. They support filtering, categorizing and **fine-grained access control**, including conditions on **Azure role assignments (ABAC)**.

### The model

1. **Attribute set:** a grouping of related attributes. It's the unit you delegate permissions on.
2. **Attribute definition:** the schema: name, description, data type and any predefined values.
3. **Attribute assignment:** the actual value placed on an object.

Data types are **Boolean, Integer and String**. Attributes can be single- or multi-valued, and free-form or restricted to predefined values. Boolean attributes can't be multi-valued or predefined-only.

### Which objects?

Supported for **users** and **enterprise applications** (service principals). They can also be assigned to directory-synced users. **Not supported:** Microsoft Entra Domain Services, SAML token claims and JWT claims.

### The roles (very testable)

| Role | Can do |
|---|---|
| **Attribute Definition Administrator** | Manage attribute sets and definitions |
| **Attribute Assignment Administrator** | Read and assign attribute values on users and service principals |
| Attribute Definition Reader / Attribute Assignment Reader | Read only |
| Attribute Log Administrator / Reader | Audit logs for attributes |

> [!EXAM]
> **Global Administrator and the other admin roles do NOT have permission to read, define or assign custom security attributes by default.** You must explicitly assign one of the attribute roles. Roles can be assigned at tenant scope or scoped to a single attribute set, which is how you delegate "HR owns the HR attributes".

### Limits and lifecycle

- **500** attribute definitions (active) per tenant and **500** attribute sets per tenant.
- **100** predefined values per definition, **50** values per object.
- 64 characters per attribute value; names of sets and attributes up to 32 characters.
- Attributes and predefined values can be **deactivated**.
- The feature is **free** and available in all Entra ID editions.

### Typical use cases

- Add information to a user profile that only specific administrators can see (the docs' example is an hourly salary).
- Build a filterable **application inventory** by tagging enterprise apps (for example, with a "business owner" attribute).
- Authorize access to Azure resources, such as blobs in a storage account, with **ABAC conditions** that compare an attribute on the principal to a tag on the resource.

> [!REMEMBER]
> They are visible only to people holding the attribute roles. That's why they're suitable for sensitive tags that shouldn't live in normal profile fields like `department`.

## Putting it together

HR wants to tag employees with a project code and give a storage team access to blobs by project code, without making HR global admins.

1. Create an attribute set **Project**.
2. Assign **Attribute Definition Administrator** scoped to that set for the platform team.
3. Define `Project.Code` (string, predefined values).
4. Give HR **Attribute Assignment Administrator** scoped to the same set.
5. Write an Azure role assignment condition that compares the user's `Project.Code` to the blob index tag.

## Key takeaways

- Security groups hold users, devices and service principals and can nest; M365 groups hold users only and can't nest.
- Dynamic membership needs P1; a group is dynamic for users or devices, not both.
- Custom security attribute roles are **separate** from Global Administrator, which has no access by default.
- Attributes: Boolean/Integer/String; sets are the delegation boundary; 500 sets and 500 active definitions per tenant.
- Deleted users can be restored for 30 days.
