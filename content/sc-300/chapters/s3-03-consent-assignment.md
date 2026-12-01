---
objectives:
- Distinguish **delegated** and **application permissions**
- Configure **user consent** settings and permission classifications
- Set up the **admin consent workflow**
- Control access with **assignment required** and group assignment
- Understand **publisher verification**
sources:
- User and admin consent overview | https://learn.microsoft.com/en-us/entra/identity/enterprise-apps/user-admin-consent-overview
- Configure user consent | https://learn.microsoft.com/en-us/entra/identity/enterprise-apps/configure-user-consent
- Admin consent workflow | https://learn.microsoft.com/en-us/entra/identity/enterprise-apps/configure-admin-consent-workflow
- Assign users and groups to an app | https://learn.microsoft.com/en-us/entra/identity/enterprise-apps/assign-user-or-group-access-portal
- Permissions and consent overview | https://learn.microsoft.com/en-us/entra/identity-platform/permissions-consent-overview
- Publisher verification | https://learn.microsoft.com/en-us/entra/identity-platform/publisher-verification-overview
---

## Permission types

| | **Delegated** | **Application** (app roles) |
|---|---|---|
| Context | A **signed-in user**; app acts on their behalf | **No signed-in user**; app-only |
| Reach | Can't exceed what the user could access | Any data the permission covers |
| Also called | Scopes | App roles |
| Consent | User or admin (admin for high-privilege) | **Admin only** |
| Consent method | Static or dynamic | **Static only** |

> [!EXAM] `Files.Read.All` **delegated** = files the user can read. `Files.Read.All` **application** = **any file in the tenant**. Application permissions always need **admin consent**.

## User consent

Consent is requested at sign-in when no record of consent exists. Nonadministrators can consent only if the tenant policy allows it for that app and those permissions.

| Option | Behavior |
|---|---|
| **Disable user consent** | Users can't grant permissions (existing grants remain) |
| **Allow for verified publishers or your org's apps, selected permissions** (`microsoft-user-default-low`) | Only **low impact** classified permissions; only verified publisher or tenant-registered apps |
| **Allow user consent for apps** (`microsoft-user-default-legacy`) | Any permission that doesn't require admin consent, any app |

Notes:

- **Default** is that all users can consent to permissions that don't require admin consent. Microsoft recommends allowing it **only for verified publishers**.
- You must **classify permissions as low impact** first for the "selected permissions" option.
- Roles: **Privileged Role Administrator** to configure; **Global Administrator** if using the Entra admin center per Microsoft's docs.
- Path: **Entra ID > Enterprise apps > Consent and permissions > User consent settings**.
- Changes affect **future** consent only; **existing grants remain**.
- Custom **app consent policies** are available for advanced needs.

## Admin consent and the workflow

A privileged admin can grant consent for the **whole organization** (or one user). After tenant-wide consent users generally aren't prompted. Granting is sensitive: such apps may reach role management, full mailbox access or user impersonation.

**Admin consent workflow**: lets users who can't consent **request** approval.

- Only a **Global Administrator** can turn it on (up to an hour to take effect).
- Path: **Enterprise apps > Consent and permissions > Admin consent settings**, set *Users can request admin consent to apps they are unable to consent to* to **Yes**.
- **Reviewers**: users, groups or roles. They can view, block or deny, but **only Global Administrators can approve** requests for apps that request **Microsoft Graph application permissions**. Being a reviewer doesn't raise privileges.
- Settings: email notifications, **expiration reminders**, and **request expiration (days)**.
- Only the first of several duplicate requests reaches the admin.
- New reviewers aren't assigned to requests created before they were added.

## Assigning users and groups

- **Assignment required** restricts the app to assigned users or groups. Apps requiring assignment need **admin consent** even if user consent would otherwise be allowed.
- Roles that can assign: **Cloud Application Administrator, Application Administrator, User Administrator**, or **owner of the service principal**.
- **Group-based assignment needs P1 or P2.** Only **direct members** get access; **nested groups aren't supported**.
- If the app exposes **app roles** you assign a role; otherwise the role is **Default Access**.
- Tenant-wide admin consent plus assignment required still limits who can sign in.

## Publisher verification

**Publisher verification** shows a blue badge that Microsoft has verified the publisher. Benefits: clearer consent prompts, and admins can use it as a **consent policy criterion**. Requirements: a verified **Microsoft Cloud Partner Program (formerly MPN)** account, app registered in a work/school tenant with a **publisher domain** (not `*.onmicrosoft.com`), and a verifying user who is **Application Administrator or Cloud Application Administrator**, signed in with **MFA**. It is **free**.

## Putting it together

Fabrikam sets user consent to **verified publishers, low-impact permissions only**, classifies `User.Read` and `openid` as low impact, enables the **admin consent workflow** with the Security team as reviewers, and requires **assignment** on the finance app.

## Key takeaways

- **Application permissions = admin consent only.**
- Safest user consent: **verified publishers + low-impact permissions**.
- Only a **Global Administrator** can enable the workflow and approve Graph app-role requests.
- Group assignment needs **P1/P2** and is **not nested**.
