---
objectives:
- Distinguish **sign-in logs**, **audit logs** and **provisioning logs**
- Choose the right **log integration** destination for retention and analysis
- Use **workbooks** and **usage and insights** reports
- Alert on security-relevant events
sources:
- Sign-in logs | https://learn.microsoft.com/en-us/entra/identity/monitoring-health/concept-sign-ins
- Audit logs | https://learn.microsoft.com/en-us/entra/identity/monitoring-health/concept-audit-logs
- Log integration options | https://learn.microsoft.com/en-us/entra/identity/monitoring-health/concept-log-monitoring-integration-options-considerations
- Workbooks | https://learn.microsoft.com/en-us/entra/identity/monitoring-health/overview-workbooks
- Usage and insights | https://learn.microsoft.com/en-us/entra/identity/monitoring-health/concept-usage-insights-report
- Emergency access accounts (monitoring) | https://learn.microsoft.com/en-us/entra/identity/role-based-access-control/security-emergency-access
---

## The activity logs

| Log | What it answers |
|---|---|
| **Sign-in logs** | **Who** (user), **how** (application/client) and **what** (resource) |
| **Audit logs** | **What changed**: users, groups, apps, licenses, service principals |
| **Provisioning logs** | What the provisioning service did to target apps |

Both sign-in and audit logs are **system generated and can't be changed or deleted**.

### Sign-in logs

Four types:

1. **Interactive user** sign-ins
2. **Non-interactive user** sign-ins
3. **Service principal** sign-ins
4. **Managed identity** sign-ins

View at **Entra ID > Monitoring & health > Sign-in logs** with at least **Reports Reader**. Filter by user, app, status, Conditional Access result, and correlation ID. Each entry has tabs for Basic info, Location, Device info, Authentication details and **Conditional Access**.

### Audit logs

A complete record of events that change **applications, groups, users and licenses**. Example questions: how many passwords changed, who created a service principal, who changed a group's owner, what old and new values were. Entries show date/time, service, category, activity, status, **actor**, **target** and **old/new values**, plus a **correlation ID**.

> [!NOTE] Microsoft 365 workload logs (Exchange, SharePoint) are viewed in the Microsoft 365 admin center or via Office 365 Management APIs.

## Long-term retention and analysis

The only retention threshold the integration guidance gives is **30 days**: for troubleshooting inside 30 days use the admin center or Graph. Beyond that, use **diagnostic settings** to send logs to:

| Need | Destination |
|---|---|
| **Rarely queried**, compliance retention | **Azure storage account** |
| Non-Microsoft SIEM | **Event Hubs**, then the SIEM |
| No third-party SIEM | **Azure Monitor logs / Log Analytics workspace**, with workbooks and alerts |
| Near real-time detection and threat hunting | **Microsoft Sentinel** |

Logs available: **audit, sign-in, provisioning, risky users, risk detections**. Log Analytics, storage and Event Hubs **incur charges**; estimate by routing to the destination for a day or two. Microsoft suggests separate workspaces for **storage** and for **Log Analytics/workbooks**.

## Workbooks

**Microsoft Entra workbooks** are Azure Workbooks for identity: query, visualize and combine data into interactive reports. Public templates include:

- **Conditional Access gap analyzer**
- **Sign-ins using legacy authentication**
- **Multifactor authentication gaps**
- **Authentication prompts analysis**
- **Cross-tenant access activity**
- **Risk analysis**
- **Sensitive Operations Report**

Use them to find sign-in failures, track health trends, identify **legacy authentication** use, and see how **Conditional Access** affects users.

## Usage and insights

**Entra ID > Monitoring & health > Usage & insights** gives an **application-centric** view of sign-in data. Needs **P1 or P2** to view sign-in data; **Reports Reader** is the least privileged role (Security Reader and Security Administrator can too).

- **Application activity**: most used apps, failed sign-ins, success rate, last sign-in.
- **Authentication methods activity**: **Registration** tab (who registered what) and **Usage** tab (what is used), with links to **registration campaign** and **user registration details**.

## Alerting examples

- Alert on **any sign-in** by emergency access accounts (Azure Monitor alert rule).
- Send **risky users and risk detections** to Sentinel.
- Review **audit logs** for changes to Conditional Access policies and role assignments.

## Putting it together

Contoso routes **audit, sign-in and provisioning logs** to a **Log Analytics workspace** for 1 year of queries, forwards to **Sentinel**, uses the **legacy authentication workbook** to find apps still using basic protocols before turning on a block policy, and sets an **alert** for emergency-account sign-ins.

## Key takeaways

- **Sign-in** = who/how/what. **Audit** = what changed. **Provisioning** = app sync.
- Beyond **30 days**: diagnostic settings to **storage, Event Hubs or Log Analytics**.
- **Workbooks** need logs in **Log Analytics**.
- Least privilege to read sign-in logs: **Reports Reader**.
