---
objectives:
- Test policies with **report-only mode** and the **What If** tool
- Configure **session controls**: sign-in frequency, persistent browser, app enforced restrictions, App Control
- Explain **continuous access evaluation (CAE)**, its events and limits
- Use **authentication context** and **protected actions**
- **Troubleshoot** blocked sign-ins with sign-in logs and error codes
sources:
- Conditional Access session controls | https://learn.microsoft.com/en-us/entra/identity/conditional-access/concept-conditional-access-session
- Continuous access evaluation | https://learn.microsoft.com/en-us/entra/identity/conditional-access/concept-continuous-access-evaluation
- Conditional Access target resources (authentication context) | https://learn.microsoft.com/en-us/entra/identity/conditional-access/concept-conditional-access-cloud-apps
- Protected actions | https://learn.microsoft.com/en-us/entra/identity/role-based-access-control/protected-actions-overview
- What If tool | https://learn.microsoft.com/en-us/entra/identity/conditional-access/what-if-tool
- Troubleshoot Conditional Access | https://learn.microsoft.com/en-us/entra/identity/conditional-access/troubleshoot-conditional-access
---

## Testing before you enforce

| Tool | What it does |
|---|---|
| **Report-only mode** | Evaluates a real sign-in against the policy and **logs** what would have happened, without enforcing |
| **What If tool** | **Simulates** a sign-in for a user (or service principal) and shows which policies apply or not |

**What If** details:

- Required inputs: **identity, target resource, device platform, client app**. Other conditions default to *none*.
- For apps, supply the **App ID**. Groups like *Office 365* don't match.
- Output: **policies that apply** (with the grant/session controls) and **policies that don't apply**, with the **first condition not satisfied** as the reason.
- Only **enabled or report-only** policies are evaluated.
- It does **not** test service dependencies (testing Teams doesn't consider Exchange Online policies).

> [!EXAM] Use **report-only** to see real-world impact over time; use **What If** to test a specific scenario right now.

## Session controls

| Control | Purpose |
|---|---|
| **Use app enforced restrictions** | Entra passes device info to the app, which shows a **limited** or **full** experience. Works with **Exchange Online** and **SharePoint Online** |
| **Use Conditional Access App Control** | Reverse proxy through **Microsoft Defender for Cloud Apps** for real-time session policies |
| **Sign-in frequency** | How long before the user must sign in again: **hours, days, or every time** |
| **Persistent browser session** | Lets users stay signed in after closing the browser; **browser sessions only** |
| **Customize continuous access evaluation** | Disable CAE (strict conditions below) |
| **Disable resilience defaults** | Deny access when sessions expire during an outage |
| **Require token protection** | Binds tokens to the device to reduce token theft |

Notes:

- Sign-in frequency works with apps that use **OAuth 2.0 / OIDC**, including most Microsoft native apps, Office web apps, Exchange Online, SharePoint, Teams web and the Azure portal.
- **Resilience defaults**: during an Entra outage, existing sessions keep working while CA is still enforced. Disabling them denies access when those sessions expire.
- Disabling CAE only works if the policy targets **All resources**, has **no conditions**, and **Disable** is selected.

## Continuous access evaluation (CAE)

Normally a token stays valid until it expires. With **CAE**, the resource (Exchange, SharePoint, Teams) can **reject a still-valid token** and Entra can revoke access in near real time.

**Critical events** (no CA policy needed):

- User account **deleted or disabled**
- **Password changed or reset**
- **MFA enabled** for the user
- Admin **explicitly revokes all refresh tokens**
- **High user risk** detected by ID Protection

**Policy evaluation**: **IP-based named location** changes are enforced.

Key facts:

- Default access token lifetime is **1 hour**. CAE-aware sessions can last **up to 28 hours**.
- Clients must understand the **claim challenge** (401 + claims). Supported: latest Outlook, Teams, OneDrive, and Office apps (not Office web apps).
- Critical-event latency can be up to **15 minutes**; IP enforcement is **instant**.
- CAE enforces **IP-based named locations only**; not MFA trusted IPs or country/region conditions.
- **Guest users** aren't supported by CAE.
- **Sign-in frequency** is honored with or without CAE.
- **Strict location enforcement** removes the default exception that issues a one-hour token when Entra and the resource see different IPs.
- To apply a change immediately: **revoke sessions** (`Revoke-MgUserSignInSession` or *Revoke Session* in the user profile).

> [!WARNING] Split tunneling, proxies and shared egress IPs can cause *insufficient_claims* or *Instant IP Enforcement check failed* blocks. Don't add shared or non-enumerable IPs to trusted named locations.

## Authentication context

**Authentication context** protects **data and actions inside apps** (custom apps, SharePoint, Defender for Cloud Apps) and **PIM role activation**.

- Created in **Entra ID > Conditional Access > Authentication context**. Up to **99** (c1 to c99).
- Attributes: **display name, description, publish to apps, ID**.
- Applied to resources through **Purview sensitivity labels** (Teams, M365 groups, SharePoint sites), **Defender for Cloud Apps**, **custom apps**, or the **PIM** role setting *On activation, require Conditional Access authentication context*.
- A context must be **published** to be assignable and have **no policies** before it is deleted.

## Protected actions

**Protected actions** are specific **permissions** that require a Conditional Access policy to be satisfied **at the moment of the action**, not at sign-in. They use **authentication context**.

Examples: creating Conditional Access policies, cross-tenant access changes, **hard deleting** objects (`microsoft.directory/deletedItems/delete`), named location management.

Steps, in order: **check role** (Conditional Access Administrator or Security Administrator) > **create context and policy** > **add protected action to the context** > **test**.

> [!NOTE] Requires **Entra ID P1**. Exclude an emergency account. Azure PowerShell fails step-up; Entra admin center, Graph PowerShell and Graph Explorer work.

## Troubleshooting

Go to **Entra ID > Monitoring & health > Sign-in logs** (at least **Reports Reader**):

1. Filter by user, correlation ID, or **Conditional Access = failure**.
2. Open the event, select the **Conditional Access** tab to see which policy interrupted it.
3. Use **Troubleshooting and support** for the reason, then **Troubleshoot Event** or **What If** for more.

| Code | Meaning |
|---|---|
| 53000 | DeviceNotCompliant |
| 53001 | DeviceNotDomainJoined |
| 53002 | ApplicationUsedIsNotAnApprovedApp |
| 53003 | BlockedByConditionalAccess |
| 53004 | ProofUpBlockedDueToRisk |
| 53009 | App needs to enforce Intune protection policies |

Codes appear with an `AADSTS` prefix. **Locked out?** Another unblocked admin disables the policy, or you open a Microsoft support request.

## Putting it together

Fabrikam wants high-value SharePoint sites to require phishing-resistant MFA only when opened, and wants admins to use strong auth before deleting objects permanently.

- Create context **c1 "Sensitive data"**, publish it, and assign it to a **sensitivity label**. Create a CA policy targeting c1 with the **Phishing-resistant MFA** strength.
- Create context **c2**, add `deletedItems/delete` as a **protected action**, and bind a policy to c2.
- Test both in **report-only**, then enable.

## Key takeaways

- **Report-only** = real traffic, logs only. **What If** = simulation.
- **Sign-in frequency** controls reauthentication; **CAE** revokes sessions in near real time.
- CAE = **critical events + IP location changes**; tokens up to **28 hours**.
- **Authentication context** + **protected actions** = step-up at the action level.
- Troubleshoot with **sign-in logs > Conditional Access tab**; 53003 = blocked by CA.
