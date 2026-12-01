---
objectives:
- Explain the **application management lifecycle** and where **enterprise applications** fit
- Choose the right **single sign-on (SSO) method** for an app
- Publish on-premises apps with **Microsoft Entra application proxy**
- Configure **automatic provisioning** and understand its cycles and quarantine
sources:
- Application management overview | https://learn.microsoft.com/en-us/entra/identity/enterprise-apps/what-is-application-management
- Plan SSO deployment | https://learn.microsoft.com/en-us/entra/identity/enterprise-apps/plan-sso-deployment
- Application proxy overview | https://learn.microsoft.com/en-us/entra/identity/app-proxy/overview-what-is-app-proxy
- How provisioning works | https://learn.microsoft.com/en-us/entra/identity/app-provisioning/how-provisioning-works
---

## Application management lifecycle

Application management is creating, configuring, managing and monitoring apps. The stages:

1. **Develop, add or connect**: a pre-integrated **gallery** app, your own app, or an on-premises app
2. **Manage access**: SSO, assignments, consent, provisioning
3. **Configure properties**: sign-in requirements, how the app appears in portals
4. **Secure**: permissions, MFA, Conditional Access, tokens, certificates
5. **Govern and monitor**: entitlement management, reports
6. **Clean up**: remove access, disable sign-in or delete the app

Ways to add an app: pick it from the **gallery** (easiest), register your own in **App registrations** or use **Create your own application** under **Enterprise applications**, or connect on-prem apps through **application proxy**.

Users find apps in **My Apps** or the Microsoft 365 app launcher.

> [!TIP] Give every app **at least two owners** to avoid ownerless apps.

> [!REMEMBER] An **enterprise application** is the **service principal** in your tenant. An **app registration** is the **application object**. Enterprise apps are where you manage SSO, assignment, provisioning and consent.

## Single sign-on methods

| Method | Use when |
|---|---|
| **OpenID Connect / OAuth** | The app supports it |
| **SAML** | Existing apps that don't use OIDC/OAuth (use whenever possible) |
| **Password-based** | App has an **HTML sign-in page**; "password vaulting"; useful for **shared accounts** |
| **Linked** | App is configured for SSO in **another IdP**; adds a link in the portal only |
| **Header-based** | On-premises app that uses headers (via app proxy) |
| **Integrated Windows Authentication** | On-prem IWA / Kerberos constrained delegation (via app proxy) |
| **Disabled** | App isn't ready for SSO |

> [!EXAM] A **linked** sign-on doesn't provide sign-on with Entra credentials, it only adds a link. **Password-based** stores credentials for apps that can't federate.

## Application proxy

**Microsoft Entra application proxy** gives remote users secure access to **on-premises web apps** without a VPN.

- **Application proxy service** runs in the cloud.
- **Private network connector**: lightweight agent on **Windows Server** inside your network. It uses **outbound-only** connections over ports **80 and 443**: no inbound firewall ports.
- **Pre-authentication**: the service blocks traffic without a valid token, so only authenticated requests reach your network.
- SSO methods include **Kerberos constrained delegation (IWA)**, header-based (via **PingAccess**), password-based, SAML, WS-Federation and MSAL rich clients.
- It is designed for **remote** users, not internal ones. Entra Private Access uses the **same connector**.

## Automatic provisioning (SCIM)

The provisioning service connects to a **SCIM 2.0** endpoint to create, update and remove users (and for some apps, groups) over HTTPS.

**Initial cycle**: reads all in-scope users, matches them in the target, creates or updates, then saves a **watermark**.

**Incremental cycles**: only changes since the watermark:

- Removed from scope, unassigned, disabled or soft-deleted in source: **disabled** in the target.
- **Hard-deleted** in source (30 days after soft-delete in Entra): **deleted** in target.

A new initial cycle starts on **Restart provisioning** or when you change **attribute mappings or scoping filters**.

**Scoping**:

- **Assignment-based** (most common): **Sync only assigned users and groups**. **Nested groups aren't provisioned**.
- **Attribute-based filters**: rules in the attribute mappings.

**Quarantine**: when most calls consistently fail (for example invalid admin credentials). Incremental cycles drop to **once a day**; the job exits after errors are fixed; if it stays **more than four weeks** it is **disabled**.

**Attribute mappings** decide which attributes flow. **Match objects using this attribute** must uniquely identify users in both systems.

## Assignment

By default **all users can access enterprise apps** without assignment. To restrict, turn on **Assignment required** and assign users or groups (group assignment needs **P1/P2**; covered in the next chapter).

## Putting it together

Contoso adds a SaaS HR tool from the gallery, configures **SAML SSO**, sets **assignment required**, assigns the HR group, and turns on **provisioning** scoped to assigned users. An old intranet site is published through **application proxy** with Kerberos SSO.

## Key takeaways

- **Enterprise app = service principal** in your tenant.
- Prefer **OIDC/OAuth**, then **SAML**; password-based for non-federated web apps.
- **App proxy** = outbound-only connector, pre-authentication, remote users.
- Provisioning: **initial then incremental** cycles, **quarantine** for repeated failures.
