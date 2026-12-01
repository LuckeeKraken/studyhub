---
objectives:
- **Register an application** and choose supported account types
- Add **credentials**: certificates, secrets and federated credentials
- Configure **API permissions** and grant admin consent
- Define **app roles** and understand the `roles` claim
- Know the key **IDs** and who owns what
sources:
- Register an application | https://learn.microsoft.com/en-us/entra/identity-platform/quickstart-register-app
- Add credentials | https://learn.microsoft.com/en-us/entra/identity-platform/how-to-add-credentials
- Permissions and consent | https://learn.microsoft.com/en-us/entra/identity-platform/permissions-consent-overview
- Add app roles | https://learn.microsoft.com/en-us/entra/identity-platform/howto-add-app-roles-in-apps
- Application and service principal objects | https://learn.microsoft.com/en-us/entra/identity-platform/app-objects-and-service-principals
---

## Registering an app

Registration creates the **application object** (and a service principal in the home tenant). It sets up a trust where **your app trusts the Microsoft identity platform**. An application object **can't be moved between tenants** after creation.

Prerequisite role: at least **Application Developer**.

### Supported account types

| Option | Use |
|---|---|
| **Single tenant only** | Only users or guests in your tenant (**recommended for most apps**) |
| **Multiple Entra ID tenants** | Multitenant SaaS apps |
| **Any Entra ID tenant + personal Microsoft accounts** | Multitenant plus personal accounts |
| **Personal Microsoft accounts only** | Consumer-only apps |

Key facts:

- The **Application (client) ID** identifies the app and is used in code to validate tokens.
- The **name** can change later; duplicates are allowed.
- New registrations are **hidden from My Apps** by default. To show one, set **Visible to users? = Yes** on the **enterprise app** Properties page.

## Credentials

A **confidential client** proves its identity with a credential:

| Credential | Notes |
|---|---|
| **Certificate** | **Recommended** for production; use a certificate from a well-known CA with **Azure Key Vault** to manage access and lifetime. Record the **thumbprint** |
| **Client secret** | Simpler but weaker; must be rotated |
| **Federated credential** | Trust a **managed identity** or **external IdP**; no secret to store |

To add a certificate: **App registrations > your app > Certificates & secrets > Certificates > Upload certificate** (.cer, .pem or .crt).

> [!EXAM] Best credential order: **managed identity / federated credential** > **certificate** > **client secret**.

## API permissions and consent

On **API permissions** you request:

- **Delegated permissions** (scopes): act as the signed-in user.
- **Application permissions** (app roles): act as the app itself.

Facts:

- Application permissions are **static only** and need **admin consent**; delegated permissions support **static and dynamic** consent.
- Request only what the app needs.
- Select **Grant admin consent** to consent for the whole tenant.
- **Preauthorization** lets a resource owner grant permissions to client apps without a user prompt.
- Custom API scopes aren't high-privilege and don't require admin consent.

## App roles

App roles let an API or app define **its own roles**, such as `Survey.Create`.

| Field | Meaning |
|---|---|
| **Display name** | Shown in assignment and consent screens |
| **Allowed member types** | **Users/Groups**, **Applications**, or both. Application roles show up as **application permissions** |
| **Value** | The string in the **`roles` claim**; must match your code; **no spaces** |
| **Description** | Shown during assignment and consent |
| **Enabled** | Controls whether the role can be assigned and is included in tokens |

Assigning:

- **Users/groups**: **Enterprise apps > your app > Users and groups > Add user**. The user's token then has a **`roles` claim**.
- **Applications**: in the client's registration, **API permissions > Add a permission > My APIs**, pick the roles, then an admin selects **Grant admin consent**.
- The `roles` claim appears in the **ID token** (sign-in) and **access token** (API call).
- A disabled role can't be newly assigned but existing assignments still flow. **Disable and apply** before deleting.
- Limit: **700** permission definitions per app (shared with exposed delegated scopes).
- App roles are **removed with the registration**; groups are tenant-level and appear in the **`groups`** claim.
- Adding a service principal to a group and assigning an app role to the group **doesn't** produce a `roles` claim.

Required role to define roles: at least **Cloud Application Administrator**.

## Putting it together

A back-end API exposes `Orders.Read` (for applications) and `Orders.Approve` (for users). A daemon service requests `Orders.Read` as an application permission with an admin granting consent and authenticates with a **certificate stored in Key Vault**. Managers receive the `Orders.Approve` role by group assignment, and the API reads the **`roles` claim**.

## Key takeaways

- **App registration = application object**; **enterprise app = service principal**.
- Prefer **single tenant**; prefer **certificates or federation** over secrets.
- **Delegated** = user context; **application** = admin-consented, app-only.
- The **`roles` claim** carries app roles; groups use the **`groups`** claim.
