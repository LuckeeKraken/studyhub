---
objectives:
- Configure **external collaboration settings**: guest access level, who can invite, allow or block domains
- **Invite** external users one at a time or in bulk, and understand redemption
- Read and manage **guest user properties** (UserType, identities, invitation state)
- Choose the right delegated role, such as **Guest Inviter**
sources:
- Configure external collaboration settings | https://learn.microsoft.com/en-us/entra/external-id/external-collaboration-settings-configure
- Properties of a Microsoft Entra B2B collaboration user | https://learn.microsoft.com/en-us/entra/external-id/user-properties
- Default user permissions | https://learn.microsoft.com/en-us/entra/fundamentals/users-default-permissions
---

## B2B collaboration in one paragraph

With **B2B collaboration** you give people outside your organization access to your apps and resources **using their own credentials**. A **guest user object** is created in your directory, but the person authenticates at their own identity provider. You control what that guest can see and do, you can put them in groups, assign them to apps and review their access, and you can remove them when the collaboration ends.

## External collaboration settings

These tenant-wide settings (**Entra ID > External Identities > External collaboration settings**) decide who can come in, who can invite them and what they can see. You need a role that can update them, such as **Global Administrator** or **External Identity Provider Administrator**. Microsoft recommends least privilege, keeping Global Administrator for emergencies.

### 1. Guest user access restrictions

Three levels, from most to least permissive:

| Level | What guests can do |
|---|---|
| **Same access as members** (most inclusive) | Same directory access as member users |
| **Limited access to properties and memberships of directory objects** (**default**) | Can't enumerate users, groups or other directory resources; can see membership of non-hidden groups |
| **Restricted to their own directory objects** (most restrictive) | Only their own profile; can't see other users, groups or group membership |

### 2. Guest invite settings

| Option | Who can invite |
|---|---|
| Anyone in the organization, including guests and non-admins | Most inclusive |
| Member users and users assigned to specific admin roles | Members and admin-role holders |
| **Only users assigned to specific admin roles** | **User Administrator** and **Guest Inviter** |
| No one, including admins | Most restrictive |

**By default, all users in the organization, including B2B guests, can invite external users.**

> [!TIP]
> The **Guest Inviter** role lets selected people invite guests without being a User Administrator. They can invite even when the setting is "Only users assigned to specific admin roles."

### 3. Self-service sign-up

**Enable guest self-service sign-up via user flows**: if Yes, you can create user flows that let people sign up for apps themselves and create their own guest accounts.

### 4. Collaboration restrictions (allow or block domains)

Choose to **allow** invitations only to listed domains, or **deny** invitations to listed domains (one domain per line). You use either an allow list or a deny list, not both.

### 5. External user leave

Controls whether external users can remove themselves from your organization. It is available only if you've added privacy information to the tenant.

### 6. Email one-time passcode

Settings for email OTP now live on the **All identity providers** page. This is the fallback when the guest has no other supported identity.

> [!REMEMBER]
> Cross-tenant access settings (chapter 1.7) add *per-organization* control on top of these tenant-wide defaults.

## Inviting external users

### One at a time

1. **Entra ID > Users > New user > Invite external user** (needs permission to invite).
2. Enter the email, name and optional message. You can add them to groups and assign roles at the same time.
3. The user gets an **invitation email** with a **redemption link**. Until they redeem it, they show as **Pending acceptance**.

You can also invite programmatically with the Microsoft Graph **invitation API** (`New-MgInvitation`).

### In bulk

Use **Bulk invite users** in the admin center: download the CSV template (it needs the **email address** and a **redirection URL**), fill it in, upload, and review **Bulk operation results**. This sends invitation emails, unlike bulk *create* in chapter 1.4.

### Entitlement management

For ongoing partner access, **entitlement management** (chapter 4.1) handles invitation, access, review and removal together. Microsoft recommends it for cross-*organization* collaboration.

## Redemption and identity providers

When the invited person redeems, Entra works through a **redemption order** (configurable in cross-tenant access settings): their own Entra organization, a Microsoft account, or a configured federated provider such as SAML/WS-Fed or Google, with **email one-time passcode** as the fallback when nothing else fits. The **Identities** property on the guest shows which one was used.

## Guest user properties

| Property | Meaning |
|---|---|
| **UserType: Guest** | Default for B2B invitations; an external collaborator |
| **UserType: Member** | An employee or someone treated as part of the organization (such as a partner in a multitenant organization) |
| **UPN** | Looks like `john_contoso.com#EXT#@fabrikam.onmicrosoft.com` |
| **Identities** | `ExternalAzureAD`, `Microsoft account`, `google.com`, `mail` (email OTP), or an issuer URI for SAML/WS-Fed |
| **Invitation state** | `Pending acceptance` before redemption, and Identities updates after |
| **Directory synced** | Yes if from on-premises AD, No if cloud-only |

Important behaviors:

- `UserType` reflects the **relationship**, not how they sign in or their roles. Convert between Guest and Member only when the relationship really changes, and consider UPN, resource access and mailbox effects first.
- Guests have **restricted directory permissions** by default but **can be added to groups, assigned to apps and added to any role**.
- Guests are **hidden from the Global Address List** by default.
- **Phone sign-in isn't supported** for external users.
- If a guest changes their email address, the `mail` property doesn't update automatically; update it with Graph or Exchange.
- Guests aren't supported in Teams **shared channels**. Use **B2B direct connect** (chapter 1.7) for that.

## Managing guest accounts over time

- **Resend or reset the invitation**: if redemption is broken (for example after an IdP configuration change), **reset the redemption status** so the user can redeem again.
- **Disable or delete** guests who no longer need access.
- Use **access reviews** (chapter 4.3) to have owners or the guests themselves confirm they still need access.
- Use **entitlement management expiration** so access ends automatically (chapter 4.2).
- Filter guests with Graph: `$filter=userType eq 'Guest'`.

> [!EXAM]
> If the scenario is "allow only members and admins to invite, plus a small group of project leads", the answer is the **invite setting limited to specific admin roles** plus the **Guest Inviter** role for the project leads. If it is "make guests unable to see who else is in the directory", choose the most restrictive guest access level.

## Putting it together

Fabrikam works with ten vendors.

1. Set guest access to the **default limited** level.
2. Restrict invitations to **members and admin roles**, and give the procurement leads **Guest Inviter**.
3. Add an **allow list** with the vendors' domains.
4. Bulk invite vendor staff with the CSV.
5. Quarterly **access review** removes anyone who is no longer needed.

## Key takeaways

- Three guest access levels; default is **limited**. Most restrictive: only their own objects.
- Four invite options; by default everyone including guests can invite.
- Guest Inviter lets non-admins invite guests.
- Allow list *or* deny list for domains.
- Bulk invite sends emails; bulk create does not.
- Guest vs Member is about relationship, not authentication method.
