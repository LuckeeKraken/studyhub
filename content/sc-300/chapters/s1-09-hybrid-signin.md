---
objectives:
- Compare **PHS, pass-through authentication (PTA) and federation** and choose a sign-in method
- Explain how **seamless SSO** works and its prerequisites
- Plan a **migration from AD FS** to cloud authentication using staged rollout
- Describe what **Microsoft Entra Connect Health** monitors and what it needs
sources:
- Pass-through authentication | https://learn.microsoft.com/en-us/entra/identity/hybrid/connect/how-to-connect-pta
- Seamless single sign-on | https://learn.microsoft.com/en-us/entra/identity/hybrid/connect/how-to-connect-sso
- Migrate from federation to cloud authentication | https://learn.microsoft.com/en-us/entra/identity/hybrid/connect/migrate-from-federation-to-cloud-authentication
- What is Microsoft Entra Connect (includes Connect Health) | https://learn.microsoft.com/en-us/entra/identity/hybrid/connect/whatis-azure-ad-connect
- Monitor Entra Connect Sync with Connect Health | https://learn.microsoft.com/en-us/entra/identity/hybrid/connect/how-to-connect-health-sync
- Implement Microsoft Entra Connect Health (Learn) | https://learn.microsoft.com/en-us/training/modules/implement-manage-hybrid-identity/8-implement-azure-active-directory-connect-health
---

## Three ways to authenticate hybrid users

| Method | Where is the password checked? | Extra infrastructure |
|---|---|---|
| **Password hash sync (PHS)** | In the cloud, against a synced derived hash | None beyond the sync tool |
| **Pass-through authentication (PTA)** | **On-premises AD**, by an agent, at sign-in time | Lightweight authentication agents |
| **Federation (AD FS)** | By your **AD FS** farm, which issues the token | AD FS servers, proxies, certificates, high availability |

Microsoft's migration guidance **recommends PHS** for cloud authentication, and PTA is a fully supported alternative. Federation is the heavyweight option kept mainly for requirements that cloud authentication can't meet.

## Pass-through authentication

PTA lets users sign in to cloud and on-premises apps with the **same password**, and Entra ID **validates it directly against on-premises AD**. It's aimed at organizations that want to enforce their **on-premises security and password policies** and that **don't want password hashes of any kind in the cloud**.

Key facts:

- A **lightweight agent** on-premises "listens for and responds to password validation requests". Agents make **only outbound connections**, so no DMZ install is needed.
- Agent-to-cloud communication uses **certificates** that are renewed automatically; agents update themselves.
- For **high availability**, install **additional agents** on multiple servers.
- Supports sign-in to **web browser apps and Office clients using modern authentication**. Sign-in can use the on-premises UPN or an **Alternate ID**.
- **Multi-forest** is supported if forest trusts and name-suffix routing are correct.
- Works with **Conditional Access and MFA**, and with **smart lockout** to filter brute-force attacks.
- Works with **seamless SSO**, and with **hybrid join** for Windows 10 or later.
- It is a **free** feature; no paid Entra ID edition is required.
- Integrates with cloud **SSPR with password writeback**.

> [!EXAM]
> "Passwords must be validated against on-premises AD at sign-in and no password hashes may be stored in the cloud": **PTA**. "Simplest, most resilient if on-premises is down": **PHS**. PTA depends on your on-premises agents being reachable.

> [!TIP]
> PHS can be enabled **in addition to PTA** as a backup, and the docs also describe it as a backup for AD FS. Several methods can coexist for resilience.

## Seamless single sign-on

**Seamless SSO** automatically signs users in when they are on **corporate devices connected to the corporate network**. Users usually don't need to type a username or password to reach Entra ID, and it needs **no additional on-premises components**.

- Works with **PHS or PTA**. It is **not applicable to AD FS**.
- Requires the device to be **domain joined** and on the corporate network.
- It is **opportunistic**: if it fails, users get the normal password prompt.
- On **Windows 10/11 Entra joined or hybrid joined** devices, users get SSO through the **Primary Refresh Token (PRT)** instead, which is recommended. Seamless SSO is recommended for **Windows 7 and 8.1**, and macOS/iOS use the **Microsoft Enterprise SSO plug-in** (needs MDM).
- Enabled in Entra Connect, which creates the **AZUREADSSOACC** computer account in your AD (domain admin credentials are used once and not stored). The migration guidance says to **roll over the Kerberos decryption key at least every 30 days**.
- Supported browsers include Edge, Chrome, Firefox (extra config) and, on macOS, Safari (extra config). Free; no paid license.

## Migrating from AD FS

AD FS is complex to run and a high-value attack target, so many organizations **move to cloud authentication**. The recommended approach:

1. **Prerequisites:** install or upgrade Microsoft Entra Connect.
2. **Document** current federation settings: `Get-MgDomainFederationConfiguration -DomainID contoso.com`, noting `PreferredAuthenticationProtocol`, `federatedIdpMfaBehavior`, `SupportsMfa` and `PromptLoginBehavior`.
3. **Back up** the AD FS configuration (AD FS Rapid Restore Tool) and export the Microsoft 365 relying party trust.
4. **Plan** communications and a maintenance window. Modern-auth clients use refresh tokens and aren't affected by the conversion, but plan an off-hours cutover.
5. **Staged rollout** first, then **convert domains**.
6. **Validate**: users should sign in directly at the Entra page, not be redirected to AD FS.
7. **Decommission** after confirming (with Connect Health) that no new authentication requests arrive at AD FS.

### Staged rollout

**Staged rollout** lets you test PHS or PTA with selected groups **before** converting a whole domain. Required role: **Hybrid Identity Administrator**. Use **cloud-only security groups** (or Microsoft 365 groups); **nested and dynamic groups aren't supported**. After cutover, switch the features **off**.

### Converting a domain

```powershell
Connect-MgGraph -Scopes "Domain.ReadWrite.All","Directory.AccessAsUser.All"
Update-MgDomain -DomainId contoso.com -AuthenticationType "Managed"
Get-MgDomain -DomainId contoso.com   # AuthenticationType should be Managed
```

The change can take **up to 60 minutes** to take effect. To roll back, convert the domain back to federated with `New-MgDomainFederationConfiguration`.

### MFA behaviour for federated domains

The `federatedIdpMfaBehavior` setting has three values:

| Value | Meaning |
|---|---|
| `acceptIfMfaDoneByFederatedIdp` | Accept MFA done by the IdP; Entra does MFA if the IdP didn't |
| `enforceMfaByFederatedIdp` | Accept MFA done by the IdP; otherwise redirect the user back to the IdP to do it |
| `rejectMfaByFederatedIdp` | Entra **always** performs MFA and ignores IdP MFA |

Microsoft strongly recommends enforcing Entra MFA every time unless you use a third-party MFA provider. Replace AD FS access control rules with **Conditional Access** (and Exchange Online client access rules), and add a policy that **blocks legacy authentication**.

## Microsoft Entra Connect Health

**Connect Health** monitors your on-premises identity infrastructure and gives one place to see alerts, performance, usage analytics and sync errors.

- It monitors **Entra Connect Sync**, **AD FS** (including web application proxy servers) and **AD DS**.
- It needs a **Health Agent installed on each server** you want to monitor. Don't install the AD FS agent on the sync server; keep those on their respective servers.
- Requires **Microsoft Entra ID P1** licenses.
- **Connect Health for Sync requires Connect Sync V2**.
- Connect Health for AD FS supports Windows Server 2012 R2, 2016, 2019, 2022 and 2025. The Sync agent is supported on Windows Server 2016, 2019, 2022 and 2025.
- Sync monitoring brings together server health, alerts, **synchronization errors** and data freshness.
- In the migration it tells you when AD FS has seen **no new authentication requests**, a safe signal to remove the relying party trust.

> [!NOTE]
> The Hybrid Identity Administrator role manages Connect, PTA, PHS, seamless SSO and federation settings, but the role description explicitly **doesn't cover Entra Connect Health**.

## Putting it together

Contoso runs AD FS with two servers and wants out.

1. Upgrade Entra Connect, enable **PHS** and **seamless SSO** (with a key-rollover reminder every 30 days).
2. Create a cloud security group of pilot users and enable **staged rollout** for PHS.
3. Replace AD FS access rules with **Conditional Access**, including a legacy-auth block.
4. Convert domains to **Managed** during a weekend window, validate, then watch **Connect Health** until AD FS traffic stops.
5. Remove the relying party trust and decommission AD FS.

## Key takeaways

- PHS: hash in the cloud. PTA: validate on-premises via outbound-only agents. Federation: AD FS issues tokens.
- Seamless SSO works with PHS or PTA, not AD FS; PRT is used on Entra/hybrid joined Windows 10+.
- Roll the Kerberos decryption key at least every 30 days.
- Staged rollout needs Hybrid Identity Administrator and cloud-only, non-nested, non-dynamic groups.
- Domain conversion to Managed: up to 60 minutes.
- Connect Health needs P1, an agent per server, and monitors Sync, AD FS and AD DS.
