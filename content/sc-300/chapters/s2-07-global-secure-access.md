---
objectives:
- Describe **Global Secure Access** as Microsoft's Security Service Edge (SSE) solution
- Distinguish **Entra Internet Access** from **Entra Private Access**
- Name the **traffic forwarding profiles** and how traffic is acquired (client or remote network)
- Use the **compliant network check** in Conditional Access
- Identify the **licensing** needed
sources:
- What is Global Secure Access | https://learn.microsoft.com/en-us/entra/global-secure-access/overview-what-is-global-secure-access
- Conditional Access session controls (Global Secure Access security profile) | https://learn.microsoft.com/en-us/entra/identity/conditional-access/concept-conditional-access-session
- Conditional Access target resources | https://learn.microsoft.com/en-us/entra/identity/conditional-access/concept-conditional-access-cloud-apps
---

## What Global Secure Access is

**Global Secure Access** is Microsoft's **Security Service Edge (SSE)** solution. It brings **Microsoft Entra Internet Access** and **Microsoft Entra Private Access** together in one place in the Entra admin center, built on **Zero Trust**: least privilege, verify explicitly, assume breach.

The idea: put **identity-aware network controls** in front of internet, SaaS and private resources, so Conditional Access can use **network context** too.

## The two services

| Service | What it does |
|---|---|
| **Microsoft Entra Internet Access** | Identity-based **Secure Web Gateway (SWG)** for internet and SaaS apps; **web content filtering** by category or FQDN; **universal Conditional Access** for internet destinations, even ones not federated with Entra |
| **Microsoft Entra Private Access** | Secure access to **private corporate resources without a legacy VPN**, for in-office and remote users; any resource, port and protocol; **per-app access** for TCP/UDP; **Quick Access** (IP ranges and/or FQDNs) |
| **Internet Access for Microsoft services** | Direct connectivity to supported Microsoft services; includes **Universal Tenant Restrictions** and **source IP restoration** in Entra sign-in logs |

## How traffic gets in

Traffic is acquired from:

- The **Global Secure Access client** (Windows, macOS, iOS, Android)
- A **remote network**: connect a **branch office** to Global Secure Access without a client on each device

Traffic is steered by **traffic forwarding profiles**:

- **Microsoft traffic profile**: direct connectivity to Microsoft services
- **Internet Access profile**: user-aware internet traffic
- **Private Access profile**: private resources

> [!NOTE] Remote network enablement needs a combined total of at least **50 licenses** of Entra ID P1 and Entra Internet Access.

## Conditional Access integration

- **Compliant network check**: require that the user is connecting through your organization's compliant network, for any Entra-integrated app. It removes the need to maintain long IP lists.
- Target resources set to **All resources** also covers **Global Secure Access traffic forwarding profiles**.
- Session control **Use Global Secure Access security profile** combines identity controls with Entra Internet Access security profiles.

> [!EXAM] A **compliant network** check is configured in **Conditional Access** (a network condition), not in Intune compliance policies.

## Licensing

- **Entra ID P1 or P2** is required for Private Access and Internet Access; Internet Access for Microsoft services is included in P1/P2.
- **Microsoft Entra Suite** includes both Internet and Private Access.
- Most services use a **per-user** license model.

## Putting it together

Northwind wants to stop employees using stolen tokens from outside the company network, and to retire its VPN.

1. Deploy the **Global Secure Access client** and enable the **Microsoft traffic profile**.
2. Add a CA policy for Exchange and SharePoint that requires a **compliant network**.
3. Publish internal apps with **Private Access** (per-app, or Quick Access) so users reach them without VPN.
4. Test in **report-only** first.

## Key takeaways

- GSA = **SSE**: **Internet Access** (SWG) + **Private Access** (VPN replacement).
- Traffic comes from the **client** or a **remote network**, steered by **forwarding profiles**.
- **Compliant network check** is a Conditional Access feature.
- Needs **Entra ID P1/P2** (or Entra Suite).
