---
objectives:
- Define **workload identities**: applications, service principals and managed identities
- Compare **system-assigned** and **user-assigned** managed identities
- Explain **application objects vs service principals** and the three service principal types
- Use **workload identity federation** to remove secrets
- Secure workload identities with **Conditional Access** and **ID Protection**
sources:
- Workload identities overview | https://learn.microsoft.com/en-us/entra/workload-id/workload-identities-overview
- Managed identities overview | https://learn.microsoft.com/en-us/entra/identity/managed-identities-azure-resources/overview
- Application and service principal objects | https://learn.microsoft.com/en-us/entra/identity-platform/app-objects-and-service-principals
- Workload identity federation | https://learn.microsoft.com/en-us/entra/workload-id/workload-identity-federation
- Conditional Access for workload identities | https://learn.microsoft.com/en-us/entra/identity/conditional-access/workload-identity
- Workload identity risk | https://learn.microsoft.com/en-us/entra/id-protection/concept-workload-identity-risk
---

## What is a workload identity?

A **workload identity** is an identity given to a software workload (an app, service, script or container) so it can authenticate to and access other resources. In Entra these are:

| Type | What it is |
|---|---|
| **Application** | The global template, defined by the **application object** |
| **Service principal** | The **local instance** of an app in one tenant |
| **Managed identity** | A special service principal where **Azure manages the credentials** |

Workloads can't do MFA and often have no lifecycle process, which is why they need their own controls.

## Application object vs service principal

- The **application object** lives in the app's **home tenant** (where it was registered). It is like a **class**: it defines how tokens are issued, which resources the app needs and what it can do.
- A **service principal** is created in **each tenant** where the app is used. It defines what the app can do **in that tenant**, who can access it and which resources it can reach.
- One application object has a **one-to-many** relationship with its service principals.
- **Single-tenant** apps have one service principal (in the home tenant). **Multitenant** apps get a service principal in each tenant where someone **consented**.
- Registering an app in the portal creates **both** objects. With Microsoft Graph, creating the service principal is a **separate step**.
- Deleting the application object also deletes the home-tenant service principal.

### Three kinds of service principal

| Kind | Notes |
|---|---|
| **Application** | Local instance of an app object |
| **Managed identity** | No app object; can be granted access but can't be edited directly |
| **Legacy** | Created before app registrations existed; no app registration; used only in its own tenant |

## Managed identities

Managed identities remove the need to manage secrets, certificates and keys. Your code asks Entra for a token and the credentials are **never accessible to you**. They cost **nothing extra**.

| | **System-assigned** | **User-assigned** |
|---|---|---|
| Created | Enabled on an Azure resource | Standalone Azure resource |
| Lifecycle | **Deleted with the resource** | Independent; must be deleted explicitly |
| Sharing | **One resource only** | **Shared** across many resources |
| Best for | Workload in a single resource | Many resources sharing one identity, pre-authorization, frequently recycled resources |

Using one: **create** it, **authorize** it (RBAC on the target), then **use** it from code (Azure.Identity SDK or MSAL). Sign-ins appear in the Entra **sign-in logs**.

> [!EXAM] "Resource gets deleted and the identity should disappear too" = **system-assigned**. "Several VMs need the same identity" = **user-assigned**.

## Workload identity federation

Apps outside Azure (or in Azure using app registrations) normally need a secret or certificate that must be stored, rotated and can expire. **Workload identity federation** lets an **app registration or user-assigned managed identity trust tokens from an external identity provider** instead.

Scenarios: **GitHub Actions**, **Kubernetes** (AKS, EKS, GKE, on-prem), **Google Cloud**, **AWS**, **Azure Pipelines**, SPIFFE/SPIRE, and other platforms.

Token exchange:

1. Workload gets a token from the **external IdP**.
2. It sends it to the **Microsoft identity platform** asking for an access token.
3. Entra checks the **federated identity credential (FIC)** and validates the token against the IdP's **OIDC issuer URL**.
4. Entra issues an **access token** for Entra-protected resources.

The FIC's **issuer, subject and audience** must **match the external token case-sensitively**. Tokens issued by Entra ID itself can't be used for federation.

## Securing workload identities

- **Conditional Access for workload identities** (needs **Workload Identities Premium**): applies to **single-tenant service principals** in your tenant. Conditions: **location** and **service principal risk**. **Block** is the only grant control. Not for managed identities or multitenant SaaS apps. Assign the service principal **directly** (groups aren't enforced).
- **ID Protection** detects leaked credentials and anomalous behavior for service principals (see chapter 2.6).
- **Access reviews** can review service principals assigned to privileged roles and managed identities.
- Prefer **managed identities** and **federation** over secrets; if you must use credentials, prefer **certificates**.

## Putting it together

A GitHub Actions workflow deploys to Azure. Instead of storing a client secret in GitHub:

1. Register an app (or create a user-assigned managed identity).
2. Add a **federated credential** that trusts the GitHub issuer and repo subject.
3. The workflow exchanges its GitHub token for an Entra access token, with **no stored secret** to leak or expire.

## Key takeaways

- **Application** = global template; **service principal** = per-tenant instance.
- **System-assigned** = tied to a resource; **user-assigned** = shareable.
- **Federation** replaces secrets with trust in an external IdP.
- CA for workload identities = **block by location or risk**; needs **Workload Identities Premium**.
