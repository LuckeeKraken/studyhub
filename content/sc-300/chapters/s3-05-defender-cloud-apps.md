---
objectives:
- Explain what **Microsoft Defender for Cloud Apps** does as a CASB/SaaS security product
- Use **Cloud Discovery** to find shadow IT and tag apps sanctioned or unsanctioned
- Describe **Conditional Access App Control** (access and session policies)
- Describe **app governance** for OAuth apps
sources:
- What is Defender for Cloud Apps | https://learn.microsoft.com/en-us/defender-cloud-apps/what-is-defender-for-cloud-apps
- Discover and manage shadow IT | https://learn.microsoft.com/en-us/defender-cloud-apps/tutorial-shadow-it
- Conditional Access App Control | https://learn.microsoft.com/en-us/defender-cloud-apps/proxy-intro-aad
- App governance | https://learn.microsoft.com/en-us/defender-cloud-apps/app-governance-manage-app-governance
- Conditional Access session controls | https://learn.microsoft.com/en-us/entra/identity/conditional-access/concept-conditional-access-session
---

## What it is

**Microsoft Defender for Cloud Apps** is a **SaaS security** product that goes beyond a traditional **cloud access security broker (CASB)**. It covers four areas:

1. **Fundamental CASB**: shadow IT discovery, visibility into cloud app use, protection against app-based threats, information protection and compliance assessment
2. **SaaS Security Posture Management (SSPM)**: finds misconfigurations in connected apps; data feeds **Microsoft Secure Score**
3. **Advanced threat protection**: part of Microsoft **XDR**, correlating signals across the attack kill chain
4. **App-to-app protection**: extends threat protection to **OAuth apps** through **app governance**

It also supports **information protection**: scan connected SaaS apps for sensitive files, apply **sensitivity labels**, block downloads to unmanaged devices, remove external collaborators from confidential files.

## Cloud Discovery (shadow IT)

**Cloud Discovery** identifies cloud apps used in your organization from network traffic data and a **cloud app catalog** of **over 31,000 apps** assessed against **more than 90 risk factors**. Each app gets a **risk score**.

Three stages: **Identify** (usage on and off the network), **Assess** (risk indicators), **Manage** (policies and alerts on anomalies).

How data arrives:

- **Defender for Endpoint integration**: quick collection across **Windows 10/11 devices**, on and off your network
- **Log collector** deployed on firewalls and proxies for all network devices
- **Proxy integrations** such as **Zscaler**

Managing discovered apps:

- Find them in the Defender portal under **Cloud Apps > Cloud Discovery > Discovered apps**; filter by risk factors; the **Info** tab shows an app's security and compliance factors.
- **App tags** classify apps by business status. Tag an app **unsanctioned** so your firewall, proxy or secure web gateway can block it.
- Tags can be used in policies (for example, high traffic to apps tagged risky cloud storage).

> [!NOTE] The learning page doesn't describe manual log upload steps, so don't rely on that detail from this guide.

## Conditional Access App Control

**Conditional Access App Control** uses an Entra **Conditional Access policy** to **route sessions through Defender for Cloud Apps**, where **access policies** and **session policies** are applied in real time. It works with any IdP for browser-based sessions.

| | Access policy | Session policy |
|---|---|---|
| Controls | **Whether** access is allowed | **What users can do** during a session |
| Examples | Block Salesforce for **unmanaged devices** | Block **downloads** of sensitive files from OneDrive to unmanaged devices; block malware uploads to SharePoint |

How it works:

- The CA policy session control **Use Conditional Access App Control** sends matching users to Defender for Cloud Apps.
- **Microsoft Edge** gets in-browser protection with no redirect (lock icon). **Other browsers** use a **reverse proxy**; URLs get an `*.mcas.ms` suffix.
- **No software** is needed on the device, so it suits **unmanaged and partner devices**.
- **Supported apps**: SAML 2.0 apps, plus Entra apps using OIDC and on-prem apps through app proxy. Entra apps onboard automatically; **non-Entra IdPs need manual onboarding**.
- Session controls apply only to **interactive, browser-based** access. **Native clients** need an access policy to block them (otherwise users bypass). The **Teams desktop app** isn't supported for session controls.
- Requires **TLS 1.2 or later**.
- Policies apply at **app level**, not per file.

What you can do: block download/cut/copy/print, **require authentication context** (step-up when a sensitive action occurs), **protect on download** (require labeled and encrypted files), block upload of unlabeled files, **block malware**, monitor sessions.

> [!EXAM] "Block downloads to unmanaged devices but allow viewing" = **Conditional Access policy with session control Use Conditional Access App Control** + a Defender for Cloud Apps **session policy**.

## App governance

**App governance** gives security teams visibility and control over **OAuth-enabled apps** registered on **Entra ID, Google and Salesforce**.

- A dashboard of **non-Microsoft apps** and their activities.
- Shows **permissions**, which apps can reach Microsoft 365/Google/Salesforce data and **which users granted access**.
- **Policies** (proactive or reactive) and **alerts** on anomalies or risky apps; alerts show *App Governance* as the detection source in Defender.
- Remediation controls exist; the overview page doesn't name specific actions.
- Admin role needed to view data; setup is in a separate article.

## Putting it together

Security finds an unknown file-sharing app in **Cloud Discovery** with a low risk score and tags it **unsanctioned**; the proxy blocks it. For a sanctioned app, they create a **CA policy** that routes unmanaged-device sessions to Defender for Cloud Apps with a **session policy** blocking download of labeled files. **App governance** flags an OAuth app with over-broad permissions for review.

## Key takeaways

- Defender for Cloud Apps = **CASB + SSPM + threat protection + app governance**.
- **Cloud Discovery** finds shadow IT; **tag unsanctioned** to block.
- **CA App Control** = CA policy to **reverse proxy** with **access and session policies**.
- Session controls are **browser-only**; block native clients to avoid bypass.
