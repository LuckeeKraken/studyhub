---
objectives:
- Tell **registered**, **joined** and **hybrid joined** devices apart and match them to scenarios
- Configure device settings and know which roles manage devices
- Describe what **disabling** and **deleting** a device does
- Explain why device identity matters for Conditional Access and Intune
sources:
- What is a device identity? | https://learn.microsoft.com/en-us/entra/identity/devices/overview
- Manage device identities | https://learn.microsoft.com/en-us/entra/identity/devices/manage-device-identities
---

## Why devices have identities

A **device identity** is an object in Entra ID, like users, groups and applications. It gives administrators the information they need to make access and configuration decisions. Device identities are a **prerequisite for device-based Conditional Access** (require a compliant or hybrid-joined device) and for **Intune-based MDM**. Registering or joining also gives users **single sign-on** to cloud resources; joined devices additionally get SSO to on-premises resources.

## The three states

All three can coexist in one organization, and devices can be provisioned self-service or through an admin-controlled process (for example Windows Autopilot).

| | **Microsoft Entra registered** | **Microsoft Entra joined** | **Microsoft Entra hybrid joined** |
|---|---|---|---|
| Scenario | **Bring your own device** (BYOD), phones and tablets | **Organization-owned** devices; also Azure Windows Server VMs | Organization-owned Windows devices that are also joined to on-premises AD; seen as an interim step toward Entra join |
| Platforms | Windows 10 or later, iOS, Android, macOS | Windows 11 and Windows 10 (and Windows Server 2019+ Azure VMs) | Windows |
| Signs in with | The user's local or personal account | An organizational Entra account | The on-premises AD account |
| `Join type` shown as | `Workplace` | `AzureAD` | `ServerAD` |

> [!REMEMBER]
> Registered = personal device. Joined = company device, cloud identity. Hybrid joined = company device that still needs on-premises AD (group policy, Kerberos, legacy apps).

### Which should I choose?

- Users on **personal** phones, laptops: **register** (optionally enroll in Intune for app protection).
- A cloud-first company with Windows 11 laptops: **Entra join** with Autopilot and Intune.
- A company with domain-joined machines and AD-dependent apps: **hybrid join** now, plan to move to Entra join later.

### How hybrid join gets its devices

Hybrid joined devices are discovered when Microsoft Entra Connect Sync (or Cloud Sync with device sync enabled) synchronizes the AD computer objects. They show as **Pending** until the client finishes registering with Entra ID.

## Device settings (recap and detail)

Found under **Devices > Device settings**. Reading and changing requires **Cloud Device Administrator** (read/modify), while **Intune Administrator** and **Windows 365 Administrator** can read.

- **Users may join devices to Microsoft Entra ID**: default **All**. Applies to Windows 10+, macOS and Linux, not to hybrid join or Autopilot self-deployment.
- **Users may register their devices**: choosing **None** blocks registration and, because Intune or MDM enrollment for Microsoft 365 requires registration, blocks that too.
- **Require multifactor authentication to register or join devices**: default **No**. Microsoft recommends using the **Register or join devices** *user action* in a Conditional Access policy and leaving this toggle on **No** when you do.
- **Maximum number of devices per user**: default **50**, maximum **100** (or Unlimited). Doesn't apply to hybrid joined.
- **Additional local administrators on Entra joined devices**: assigns the tenant-wide **Microsoft Entra Joined Device Local Administrator** role.
- **Registering user is added as local administrator during join**: puts the user in the device's local Administrators group (not a directory role).
- **Local Administrator Password Solution (LAPS)**: manages and rotates local admin passwords.
- **Restrict non-admin users from recovering BitLocker keys**: changing it needs at least Privileged Role Administrator.
- **Enterprise State Roaming**.

> [!EXAM]
> If a scenario says "require MFA when users join a device", the modern answer is a **Conditional Access policy** using the **Register or join devices** user action, not the legacy toggle.

## Who can do what

| Task | Roles |
|---|---|
| Enable or disable a device | Intune Administrator, Cloud Device Administrator |
| Delete a device | Cloud Device Administrator, Intune Administrator, Windows 365 Administrator |
| View or copy BitLocker keys | Device owner, Cloud Device Administrator, Helpdesk Administrator, Intune Administrator, Security Administrator, Security Reader |
| Read or modify device settings | Cloud Device Administrator (modify); Intune/Windows 365 Administrator (read) |

Viewing a BitLocker key creates an audit entry in the `KeyManagement` category.

## Managing individual devices

- **Disable** a device: it can no longer authenticate through Entra ID, can't reach device-protected Conditional Access resources, and loses **Windows Hello for Business** credentials. It also **revokes the Primary Refresh Token and refresh tokens** on the device. Use it when a device is lost or suspected compromised.
- **Delete** a device: **nonrecoverable**, and it removes data such as BitLocker keys. Printers must be deleted from Universal Print first and **Autopilot** devices from Intune first. Retire or wipe Intune-managed devices before deleting.
- **Download devices** exports a filtered CSV.
- Audit events are under **Devices > Activity > Audit logs**.

> [!WARNING]
> Deleting a device removes its BitLocker recovery keys permanently. Prefer **disable** first for stale or suspicious devices, and delete later after confirming nothing depends on them.

### Device states you'll see

Enabled/disabled, **compliant/noncompliant** (used in Conditional Access), **managed/unmanaged** (MDM), join type, **Pending** (hybrid joined waiting to finish registration) and **Stale** (counted on the overview). Plan a periodic cleanup so stale objects don't accumulate.

## Putting it together

A retail chain issues shared Windows 11 laptops and also lets staff use personal phones for email.

- Laptops: **Entra join** using Autopilot, enrolled in Intune, with a Conditional Access policy requiring a **compliant device** for apps.
- Phones: **registered**, with app protection through Intune; block registration of anything else by limiting **Users may register their devices**.
- Prevent anyone from joining devices without MFA: Conditional Access, **Register or join devices** action, **Require MFA**.

## Key takeaways

- Registered (BYOD), joined (org-owned, cloud), hybrid joined (org-owned, also in AD).
- Device settings are managed by Cloud Device Administrator; default max devices is 50.
- Use Conditional Access, not the legacy toggle, to require MFA for join/registration.
- Disabling a device revokes tokens and WHfB credentials; deleting is permanent and removes BitLocker keys.
- Device identity enables compliant/hybrid-joined Conditional Access grants and Intune.
