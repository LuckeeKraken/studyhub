---
objectives:
- Compare **Microsoft Entra Connect Sync** and **Microsoft Entra Cloud Sync** and pick one for a scenario
- Explain how **password hash synchronization (PHS)** works and what it does and doesn't sync
- Configure the settings that control password expiration and forced changes for synced users
- Plan around the roles, licensing and platform requirements
sources:
- What is Microsoft Entra Connect? | https://learn.microsoft.com/en-us/entra/identity/hybrid/connect/whatis-azure-ad-connect
- Microsoft Entra Connect V2 | https://learn.microsoft.com/en-us/entra/identity/hybrid/connect/whatis-azure-ad-connect-v2
- What is Microsoft Entra Cloud Sync? | https://learn.microsoft.com/en-us/entra/identity/hybrid/cloud-sync/what-is-cloud-sync
- How password hash synchronization works | https://learn.microsoft.com/en-us/entra/identity/hybrid/connect/how-to-connect-password-hash-synchronization
- Implement and manage hybrid identity (Learn module) | https://learn.microsoft.com/en-us/training/modules/implement-manage-hybrid-identity/8-implement-azure-active-directory-connect-health
---

## What "hybrid identity" means

Most organizations didn't start in the cloud. They have **Active Directory Domain Services (AD DS)** on-premises and want the same people, groups and passwords to work in Microsoft 365 and Azure. **Hybrid identity** is the set of tools that keep the on-premises directory and Entra ID aligned. There are two decisions to make:

1. **How are objects synchronized?** Connect Sync or Cloud Sync.
2. **How do users authenticate?** Password hash sync, pass-through authentication or federation (the next chapter covers the last two).

## Microsoft Entra Connect Sync

**Microsoft Entra Connect** is an on-premises application, installed on a Windows server, that creates users, groups and other objects in Entra ID and keeps them matching the on-premises directory. It can also configure **PHS**, **PTA** and **federation** sign-in. It includes **Microsoft Entra Connect Health** for monitoring (next chapter).

Platform facts from the current docs:

- **Connect Sync V2** is the supported version. **Azure AD Connect V1 was retired on August 31, 2022.**
- Requires **Windows Server 2016 or newer** (2019 recommended), **TLS 1.2** and **PowerShell 5.0**. Windows Server 2012 and 2012 R2 are no longer supported.
- Bundles SQL Server 2019 LocalDB; an external SQL Server database is also possible.
- Free and included with your Azure subscription.

Microsoft now describes **Cloud Sync** as the future direction and recommends considering it, because new sync-experience features appear there.

> [!NOTE]
> Operational concepts you should recognise from Connect Sync: a **scheduler** that runs delta syncs on a regular interval (30 minutes by default), a **staging mode** server that imports but doesn't export (used as a warm standby or for testing), and **filtering** by domain, OU or attribute to limit what is synced. The docs page for this chapter doesn't define these, so check the sync configuration articles before relying on exact numbers on test day.

## Microsoft Entra Cloud Sync

**Cloud Sync** moves the heavy lifting into the cloud. A **lightweight agent**, the **Microsoft Entra provisioning agent**, sits on-premises and bridges AD and Entra ID. It uses the same technology as Application Proxy and Pass-through Authentication, needs **only outbound connections** and **updates itself**. All provisioning is orchestrated in Microsoft Online Services, so you configure and monitor it in the cloud.

What it syncs: **users, groups and contacts**. With **device sync** enabled it can also sync AD computer objects so devices can become **hybrid joined**. It supports **cloud-to-AD group provisioning** for governing on-premises applications.

Highlights:

- **Multi-forest and disconnected forests** natively, with no need to consolidate forests or run multiple sync servers. Popular for **mergers and acquisitions**.
- **High availability**: run **multiple agents** on different servers; failover is automatic.
- Runs about **every two minutes**, scheduler-based.
- Scoping rules and attribute mappings are applied by the agent.
- Can run on domain controllers or dedicated servers with minimal resources.

### Which one?

| Choose **Cloud Sync** when… | Stay with **Connect Sync** when… |
|---|---|
| M&A or **disconnected forests** | Your requirements aren't met by Cloud Sync's feature set (check the comparison/decision guide) |
| You want fewer on-prem servers and no single point of failure | You use features that only Connect Sync offers |
| Cloud-first strategy | It's already working and migration isn't justified yet |

The migration path in the docs: review the **decision guide**, then use the **guided migration tool** if prerequisites are met, otherwise a documented manual procedure, otherwise stay on Connect Sync.

> [!EXAM]
> Keyword matching: "**multiple disconnected AD forests**, minimal on-premises footprint" points to **Cloud Sync**. "Existing server with advanced customized sync rules" points to **Connect Sync**. And "cloud-to-AD group provisioning" is a Cloud Sync capability.

## Password hash synchronization (PHS)

**PHS** lets users sign in to Microsoft 365 and other Entra-integrated services with the same password they use on-premises. It extends directory sync and reduces passwords to one, which can lower helpdesk costs.

### What is actually synchronized

**Not the password, and not the raw AD hash.** The agent requests the MD4 hash from `unicodePwd` from a domain controller (replication traffic is encrypted), expands it, adds a **per-user 10-byte salt**, and runs **PBKDF2 with 1,000 iterations of HMAC-SHA256**. The 32-byte result, the salt and the iteration count go to Entra ID over **TLS**. The hash is processed in memory and never stored in SQL. This means the value stored in the cloud **can't be used in an on-premises pass-the-hash attack**.

### Behaviors

- Runs **every 2 minutes** and the interval can't be changed. A synced password **overwrites** the cloud password. Failed attempts retry automatically and are logged.
- Changing a password on-premises takes effect in the cloud on the next sync. It **doesn't end existing cloud sessions** immediately.
- **Expired AD accounts** (`accountExpires`) are *not* synced: the cloud account stays active. The docs suggest a scheduled script to disable synced accounts when AD accounts expire.
- **On-premises complexity rules** override cloud rules for synced users.
- Only the `user` object type is supported for PHS, not `iNetOrgPerson`.

### Password expiration for synced users

By default a synced user's cloud password is set to **never expire**: Connect adds `DisablePasswordExpiration` to the `PasswordPolicies` attribute on each sync. Users can sign in with a password that has expired on-premises until they next change it.

To enforce Entra's own expiration and lockout policies for synced users, enable the feature **`CloudPasswordPolicyForPasswordSyncedUsersEnabled`**. Enable it *before* the first sync so `DisablePasswordExpiration` isn't added. You can set the cloud policy per domain with `Update-MgDomain -PasswordValidityPeriodInDays`. Service accounts can be exempted by setting `DisablePasswordExpiration` manually on them.

### Temporary passwords

If an admin resets a password on-premises with *User must change password at next logon*, you must enable **`UserForcePasswordChangeOnLogonEnabled`** for the forced change to carry into the cloud. The docs recommend this only when **SSPR and password writeback** are enabled so changes made through SSPR flow back to AD. Without the feature, the temporary password isn't synced and sign-in fails until a permanent password syncs.

### Other benefits and notes

- **Leaked credential detection**: Microsoft compares public leaked username/password pairs against hashes in your tenant; matches are flagged as **high risk** (see ID Protection, chapter 2.6). Only new leaks found after PHS is enabled are processed.
- PHS is also an excellent **backup** for AD FS federation.
- **Microsoft Entra Domain Services**, if enabled, receives a separate set of NTLM and Kerberos hashes, encrypted end to end.

## Putting it together

Wingtip Toys has two disconnected forests after buying a competitor, no appetite for more servers, and wants users to keep a single password and detect leaked credentials.

- Deploy **Cloud Sync** with agents on two servers per forest for HA.
- Enable **password hash synchronization** and set **`CloudPasswordPolicyForPasswordSyncedUsersEnabled`**.
- Turn on **SSPR with password writeback**, then enable **`UserForcePasswordChangeOnLogonEnabled`**.

## Key takeaways

- Connect Sync V2: Windows Server 2016+, TLS 1.2, PowerShell 5; V1 retired August 31, 2022.
- Cloud Sync: lightweight agent, cloud-managed, multi-forest, HA with multiple agents, about every 2 minutes.
- PHS syncs a derived hash (PBKDF2, HMAC-SHA256, 1,000 iterations), every 2 minutes, not changeable.
- Synced passwords never expire in the cloud unless you enable the cloud password policy feature.
- Expired AD accounts are not disabled in Entra automatically.
