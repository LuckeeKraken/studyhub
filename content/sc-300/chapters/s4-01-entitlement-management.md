---
objectives:
- Explain **entitlement management**, **catalogs**, **resources** and **access packages**
- Create an **access package** and define who can request it
- Configure **single- and multi-stage approval**, fallback and alternate approvers
- Know the **roles** and **licensing**
sources:
- Entitlement management overview | https://learn.microsoft.com/en-us/entra/id-governance/entitlement-management-overview
- Create an access package | https://learn.microsoft.com/en-us/entra/id-governance/entitlement-management-access-package-create
- Approval settings in an access package policy | https://learn.microsoft.com/en-us/entra/id-governance/entitlement-management-access-package-approval-policy
---

## What entitlement management does

**Entitlement management** automates **access request workflows, assignments, reviews and expiration** for groups, applications and SharePoint Online sites, for both **internal** and **external** identities. It is an **identity governance** feature.

**License**: **Microsoft Entra ID Governance** or **Microsoft Entra Suite** (some capabilities may work with ID P2).

## Building blocks

| Term | Meaning |
|---|---|
| **Resource** | Something you can grant access to: **Entra security groups, Microsoft 365 groups and Teams, enterprise applications, SharePoint Online sites** |
| **Resource role** | A role defined by the resource (e.g., a group's member or owner role) |
| **Catalog** | **Container** of resources and access packages, used for **delegation** |
| **Access package** | **Bundle** of resource roles governed by policies; always in a catalog |
| **Policy** | Rules: who can request, who approves, how long access lasts |
| **Request** | A request for an access package (usually goes through approval) |
| **Assignment** | Gives an identity all the resource roles of a package, usually time-limited |
| **Connected organization** | External Entra directory or domain with a relationship to you |

Other resources can be controlled **indirectly** through groups (for example group-based licensing or Azure role assignments to groups).

### Roles

| Role | Can do |
|---|---|
| **Identity Governance Administrator** | Create catalogs and packages; the role the docs list for creating access packages |
| **Catalog creator** | Create catalogs; automatically becomes owner of the ones they create |
| **Catalog owner** | Add resources **they own**, add co-owners and access package managers |
| **Access package manager** | Added by catalog owner; can define policies |
| **Administrator** | Can add resources to **any** catalog (non-admins only their own resources) |

> [!EXAM] **Global Administrator** is needed only for **verified ID requirements**. Identity Governance Admins, catalog owners and access package managers can't add them.

## Creating an access package

Path: **ID Governance > Entitlement management > Access package > New access package**.

1. **Basics**: name, description, **catalog** (general catalog if none chosen). An access package **can't be moved** to another catalog later.
2. **Resource roles**: pick groups/Teams, apps, SharePoint sites, Entra roles (preview). Can be added later.
3. **Requests**: who can request, approval, verified ID.
4. **Requestor information**: questions (short text, multiple choice, long text; optionally required).
5. **Lifecycle**: expiration, extensions, access reviews.
6. **Review + create**. **Hidden = Yes** means only people with the direct link can request.

Every package needs **at least one policy**.

### Who can get access

- **For users, service principals and agents in your directory**: specific users/groups, **all members (excluding guests)**, **all users (including guests)**, etc.
- **For users not in your directory**: specific connected organizations, all connected organizations, or **all users** (any new external users; guests get created). With **All users**, anyone on the internet could request, so **configure approval**.
- **None (administrator direct assignments only)**: admins assign; users can't request.

## Approval

Settings: **Require approval**, **Require requestor justification**, **stages (1 to 3)**, **approver types**, **decision timeout**, **approver justification**.

| Concept | Rule |
|---|---|
| **Approver types** | **Manager**, **specific users/groups**, **internal/external sponsors** (external users) |
| **Single stage** | One of the selected approvers (or fallback) must approve |
| **Multi-stage** | **One approver per stage** must approve for the request to advance. A denial before an approval ends the request |
| **Self-approval** | Approvers **can't approve their own** requests |
| **Fallback approvers** | Receive the request if the **manager can't be found** (Manager attribute empty) |
| **Decision timeout** | If nobody decides in the given days, the request is **automatically denied**; the user must resubmit |
| **Alternate approvers** | Request forwarded after N days; **request duration must be at least 4 days**; primary approvers can still act |

> [!TIP] The docs' three-stage example: **manager** > **resource owner** > **security reviewer**.

## Putting it together

Contoso creates a catalog "Marketing" owned by the marketing lead and adds the Marketing Team and the HubSpot app. An access package "Campaign contractor" has a policy for **a connected organization** (the agency), requires **approval** from an **external sponsor** with a 14-day timeout, and a **fallback approver**. It's **hidden** and shared by direct link.

## Key takeaways

- **Catalog > access package > policy > assignment.**
- Needs **Entra ID Governance** license.
- Multi-stage approval needs **one approver per stage**; undecided requests are **denied**.
- **Fallback** approvers cover a missing manager; **alternates** cover slow approvers.
