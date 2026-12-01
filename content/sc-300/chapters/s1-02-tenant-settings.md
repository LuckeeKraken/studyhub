---
objectives:
- Add, verify and manage **custom domains** in Microsoft Entra ID
- Configure **company branding** and know its licensing, size limits and behaviors
- Set **user, group and device settings** that control what ordinary users can do
- Configure a Microsoft 365 **group expiration policy**
sources:
- Add your custom domain name | https://learn.microsoft.com/en-us/entra/fundamentals/add-custom-domain
- Configure company branding | https://learn.microsoft.com/en-us/entra/fundamentals/how-to-customize-branding
- Default user permissions | https://learn.microsoft.com/en-us/entra/fundamentals/users-default-permissions
- Microsoft 365 group expiration policy | https://learn.microsoft.com/en-us/entra/identity/users/groups-lifecycle
- Manage device identities | https://learn.microsoft.com/en-us/entra/identity/devices/manage-device-identities
---

## Where tenant-wide settings live

The first objective area covers "tenant properties, user settings, group settings, and device settings", plus **domains** and **company branding**. All of them are tenant-wide switches. Learn what each one controls and, just as important, what role and license it needs.

## Custom domains

Every tenant starts with an **initial domain** such as `contoso.onmicrosoft.com`. **You can't change or delete the initial domain.** A **custom domain** (such as `contoso.com`) lets you create user names like `alain@contoso.com`.

### How to add one

1. Buy the domain from a registrar first.
2. Sign in with at least the **Domain Name Administrator** role.
3. In the Entra admin center go to **Entra ID > Domain names > Add custom domain**, and type the full name including the extension (`contoso.com`, not `contoso`).
4. The domain shows as **unverified** and the portal gives you DNS values.
5. At the registrar, create a **TXT or MX record** with those values and a **TTL of 3600 seconds**. Each domain gets its own record.
6. Return to the portal and select **Verify**.

Key facts:

- Password policy values are **inherited from the initial domain**.
- DNS can take anywhere from instant to a few days. If you make a mistake, you may need to wait for the 60-minute TTL before retrying.
- **A domain can be verified in only one directory** at a time. To move it, delete it from the old directory first.
- Unmanaged Power BI tenants created by self sign-up can block verification. The fix is to take over the unmanaged directory as an admin.
- If you plan to federate on-premises AD, you pick *"I plan to configure this domain for single sign-on with my local Active Directory"* in Entra Connect and use the same verified domain.

> [!EXAM]
> Domain verification proves **ownership** through DNS. A TXT (or MX) record that you add proves you control the domain; it doesn't change mail flow when you use TXT.

> [!TIP]
> If a domain won't verify: wait an hour, confirm the record matches the portal exactly, and check that the domain isn't already verified in another tenant.

## Company branding

Company branding customizes the sign-in experience users see when they go to Microsoft sign-in pages.

### What you can customize

Favicon, background image and color, header and header logo, **banner logo**, **square logos** (light and dark), username hint text, **sign-in page text** (up to 1,024 characters), SSPR link, footer links (Privacy and Terms of Use), and a full-screen or partial-screen layout.

| Element | Size | Max file size |
|---|---|---|
| Favicon | 32 × 32 px | 5 KB |
| Background image | 1920 × 1080 px | 300 KB |
| Header / Banner logo | 245 × 36 px | 10 KB / 50 KB |
| Square logo (light or dark) | 240 × 240 px | 50 KB |

PNG is preferred, JPG is accepted. Everything is optional; unchanged elements keep the Microsoft defaults.

### Licensing, roles and behaviors

- **License:** Entra ID **P1 or P2**, **Microsoft 365 Business Standard**, or **SharePoint (Plan 1)**.
- **Role:** at least **Organizational Branding Administrator**.
- The **default** sign-in experience applies to everyone and can't be deleted (you can clear its custom settings). You can add **browser-language-specific** branding that overrides the default for users whose browser uses that language.
- Branding **doesn't apply to personal Microsoft accounts**.
- B2B guests see their **home tenant's** branding.
- For Microsoft SaaS and multitenant apps, branding shows only after the user types an email and selects Next, unless you use a domain hint such as `?whr=contoso.com`.
- Sign-in page text is **public**, so never put sensitive information in it. URLs in it aren't clickable.
- Custom CSS is being **retired**; tenants created after January 5, 2026 don't have it.

## User settings

The **default user permissions** decide what ordinary members and guests can do without any admin role. The settings in the **User settings** area let you tighten those defaults.

| Setting | What it controls |
|---|---|
| Users can register applications | If **No**, members can't create app registrations. Add selected users to the **Application Developer** role to allow it again. |
| Restrict non-admin users from creating tenants | If **Yes**, only users with the **Tenant Creator** role can create tenants. |
| Users can create security groups / Microsoft 365 groups | Set **No** (or **Some** for M365 groups) to limit creation. Users with at least User Administrator can still create groups. |
| Restrict access to the Microsoft Entra admin center | **Not a security control.** It hides admin center pages but doesn't block PowerShell, Graph or deep links. Use a Conditional Access policy for real enforcement. |
| LinkedIn account connections | Allow or block connecting work accounts to LinkedIn. |
| Restrict BitLocker key recovery | Stops users self-recovering keys for owned devices. |

> [!WARNING]
> "Restrict access to Microsoft Entra admin center" is a favorite trick answer. It is a convenience setting, not security. The exam wants a **Conditional Access policy** when the requirement is to actually block access.

### Guest access and guest invites

Guests have restricted directory permissions by default. They can read their own properties and see limited information about others, but can't enumerate all users and groups. External collaboration settings (chapter 1.6) refine this.

### Ownership

Whoever creates an app registration, enterprise application or group becomes its **owner** and can manage that object only. Owners of **dynamic** groups need Groups Administrator, Intune Administrator or User Administrator to edit membership rules.

## Group settings: expiration policy

A **Microsoft 365 group expiration policy** automatically retires unused groups.

- It applies **only to Microsoft 365 groups**, not security groups, and you can have **one** policy per tenant.
- Lifetime is set in days and must be **30 days or more**.
- Scope: **All** M365 groups, **Selected** groups (up to 500), or **None**.
- Needs Entra ID P1 or P2 licenses for the members of the groups the policy covers.
- Groups with activity (SharePoint, Outlook, Teams and Viva Engage activity) are **renewed automatically** and owners aren't emailed.
- Otherwise owners get notices **30, 15 and 1 day** before expiry. Groups without owners notify the alternate email you set in the policy.
- An expired group is deleted one day after expiry and can be **restored within 30 days** (not customizable).
- **Groups Administrator** or **User Administrator** can manage the policy and renew any group.

## Device settings

Under **Devices > Device settings** (Cloud Device Administrator to modify; Intune Administrator and Windows 365 Administrator read-only):

- **Users may join devices to Microsoft Entra ID:** default **All**.
- **Users may register their devices:** blocking this also blocks MDM enrollment that depends on registration.
- **Require multifactor authentication to register or join devices:** default **No**. Microsoft recommends using the **Register or join devices** user action in Conditional Access instead.
- **Maximum number of devices per user:** default **50**, up to **100** or Unlimited.
- **Additional local administrators on joined devices**, and whether the **registering user** becomes a local admin.
- **Local Administrator Password Solution (LAPS)** and **BitLocker self-service** restrictions.

Chapter 1.5 goes deeper on join and registration. For now remember where the switches are.

## Key takeaways

- The `.onmicrosoft.com` initial domain can't be removed; verify custom domains with a **TXT or MX** record (TTL 3600) and Domain Name Administrator.
- A domain can be verified in only one tenant.
- Company branding needs P1/P2 (or M365 Business Standard / SharePoint Plan 1) and the Organizational Branding Administrator role.
- "Restrict access to admin center" isn't a security boundary; use Conditional Access.
- Group expiration: M365 groups only, 30+ days, 30/15/1-day notices, 30-day restore.
- Maximum devices per user defaults to 50.
