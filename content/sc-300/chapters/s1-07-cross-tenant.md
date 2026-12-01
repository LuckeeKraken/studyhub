---
objectives:
- Configure **cross-tenant access settings**: inbound, outbound, default and organizational
- Explain **trust settings**, **automatic redemption**, and B2B direct connect
- Plan and implement **cross-tenant synchronization** between a source and a target tenant
- Configure **external identity providers** including SAML and WS-Fed federation
sources:
- Cross-tenant access settings overview | https://learn.microsoft.com/en-us/entra/external-id/cross-tenant-access-overview
- Cross-tenant synchronization overview | https://learn.microsoft.com/en-us/entra/identity/multi-tenant-organizations/cross-tenant-synchronization-overview
- Federation with SAML/WS-Fed identity providers for guest users | https://learn.microsoft.com/en-us/entra/external-id/direct-federation
---

## Cross-tenant access settings

Chapter 1.6 gave you tenant-wide guest controls. **Cross-tenant access settings** let you be much more specific, **per partner organization**, and in **both directions**.

- **Outbound**: whether *your* users can access resources in an external organization.
- **Inbound**: whether users from *external* Microsoft Entra organizations can access resources in *your* organization.

Each direction can apply to everyone or to specific users, groups and applications.

### Default versus organizational settings

- **Default settings** apply to all external Entra organizations that don't have a custom entry.
- **Organizational settings** are per-partner and **take precedence** over the defaults.

Initial defaults worth memorising:

| Capability | Initial default |
|---|---|
| **B2B collaboration** | Enabled for all internal users. MFA and device claims from other organizations are **not trusted**. |
| **B2B direct connect** | **Not established**: all inbound and outbound direct connect is blocked. |
| **Organizational settings** | None added, so every external organization is enabled for B2B collaboration. |
| **Cross-tenant sync** | No users synchronized in. |

### Three related features

- **B2B collaboration**: invite external users as guests; inbound and outbound control.
- **B2B direct connect**: a **mutual trust** relationship between two organizations, set up through inbound **and** outbound settings on **both sides**. It supports scenarios such as **Teams shared channels**. It isn't supported across different Microsoft clouds.
- **Tenant restrictions**: control which *external accounts* your own users can use on your managed devices. It's independent of cross-tenant access settings, and the doc suggests B2B collaboration as the preferred approach.

### Trust settings (inbound)

You can choose to **trust** these claims from an external organization:

- **MFA** already completed in the home tenant,
- **compliant device** status,
- **Microsoft Entra hybrid joined device** status.

Your MFA policies still apply to external users, but those who've already satisfied MFA in their home tenant don't have to do it again. If you trust MFA, **exclude external users from the Entra ID Protection MFA registration policy** (chapter 2.6), because if both apply, external users can't satisfy the requirements.

### Automatic redemption

An inbound-and-outbound trust setting that **suppresses the invitation email and consent prompt**. It takes effect only when it's selected on **both** the source (outbound) and the target (inbound) side. It's **required** for cross-tenant synchronization and optional for B2B collaboration and direct connect.

### Licensing and roles

- At least **Security Administrator** (or a custom role) to configure in the portal.
- **Entra ID P1** is needed on the tenant to set trust settings, change the default redemption order, or target specific users, groups or apps. B2B direct connect needs P1 in **both** tenants.

> [!EXAM]
> Words to match: "**trust** MFA/compliant device claims from a partner" = cross-tenant access **trust settings**; "no consent prompt for synced users" = **automatic redemption on both sides**; "Teams shared channel with a partner" = **B2B direct connect**.

## Cross-tenant synchronization

**Cross-tenant synchronization** automates creating, updating and deleting B2B collaboration users (and security groups) across tenants **inside a multitenant organization**. Think of a company with several tenants after mergers that wants people to appear as users in each other's tenants without invitation emails.

### The shape of it

- **One-way push** from the **source** tenant to the **target** tenant. One sync configuration per source-target pair, but a source can sync to many targets and a target can receive from many sources.
- Only **internal users** of the source are synced (preventing write-back loops).
- Sync runs on a fixed **40-minute** cycle. The first cycle is longer.
- Target admins can **stop** a sync at any time.

| Tenant | What you configure |
|---|---|
| **Source** | The sync job (users in scope, attribute mappings), and **outbound** automatic redemption |
| **Target** | **Inbound** cross-tenant access: *Allow user synchronization into this tenant* (and group sync if used), plus **inbound** automatic redemption |

### What syncs, and what doesn't

- **Syncs:** internal member users (including those federated through AD FS), security groups (static and dynamic; created as static in the target), common attributes such as `displayName`, `userPrincipalName` and extension attributes, and `manager`.
- **Doesn't sync:** devices, contacts, **external users**, photos, **custom security attributes**. Microsoft 365 groups are read but not created. **Group nesting is not supported.**
- Synced users arrive as **external members** by default (or guests, if you map it). An existing guest is matched and updated rather than duplicated.

### Scoping and deprovisioning

- Scope by assigning users or groups to the sync app, or with attribute-based scoping filters. When group sync is on, use **Sync only assigned users and groups**.
- If a user falls out of scope, is deleted or unassigned, they're **soft-deleted** in the target and **hard-deleted after 30 days** unless restored. Setting `accountEnabled = false` blocks sign-in instead.

### Licensing

- **Source tenant:** each synced user needs **Entra ID P1**. Syncing **groups** requires **Entra ID Governance** or **Entra Suite** per synced user.
- **Target tenant:** no license needed for sync itself.

> [!WARNING]
> Cross-tenant sync is **not a migration tool**. Synced users still authenticate in the source tenant. It's meant for use within one organization; for cross-organization partners Microsoft recommends **entitlement management** instead.

## External identity providers

For guests who don't have Entra or Microsoft accounts, you can add other identity providers: **email one-time passcode**, **Google** and (for SAML/WS-Fed) **direct federation**.

### SAML 2.0 and WS-Fed federation

You can federate directly with an organization's own IdP so their users sign in with IdP-managed accounts when redeeming an invite or signing up. Needs at least **External Identity Provider Administrator**.

- **Protocols:** **SAML 2.0** and **WS-Fed**. The docs say only **AD FS** and **Shibboleth** have been tested for WS-Fed compatibility.
- **Issuer URI** must be a valid RFC 3986 URI (not a single word like `testdev`).
- **Passive authentication endpoint** must be **HTTPS**.
- You provide the **signing certificate** (Base64 public part).
- SAML needs AssertionConsumerService, Audience and Issuer plus a persistent NameID and an email claim. WS-Fed needs PassiveRequestorEndpoint, Audience, Issuer plus ImmutableID and email claims.
- Only **one wildcard (domainless)** IdP per tenant.
- Changes can take **5-10 minutes** to take effect.
- If you remove the federation configuration, guests who already redeemed can no longer sign in until you **reset their redemption status**.
- Providing a **metadata URL** lets Entra renew the signing certificate automatically when it expires; otherwise you update it manually.

## Putting it together

Contoso and its newly acquired subsidiary Fabrikam each have a tenant.

1. In Fabrikam (target): inbound settings for Contoso with **Allow user synchronization** and **automatic redemption**.
2. In Contoso (source): outbound **automatic redemption**; create the **cross-tenant sync** job scoped to an "All-Fabrikam-Access" group.
3. Trust Contoso's **MFA and compliant-device** claims in Fabrikam so users aren't prompted twice.
4. For a separate partner using its own SAML IdP, add **SAML federation** with the metadata URL.

## Key takeaways

- Cross-tenant access: inbound/outbound, default/organizational, trust settings, automatic redemption.
- B2B direct connect needs mutual configuration and P1 in both tenants.
- Cross-tenant sync: source pushes to target, 40-minute cycle, P1 per synced user, automatic redemption required on both sides.
- Direct federation: SAML 2.0 or WS-Fed, HTTPS endpoint, issuer must be a URI, External Identity Provider Administrator.
