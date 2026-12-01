---
objectives:
- Explain what **access reviews** cover and who can review
- **Create** an access review with the right scope, reviewers, duration and recurrence
- Choose **upon-completion** settings and decision helpers
- Know the **licensing and roles**
sources:
- Access reviews overview | https://learn.microsoft.com/en-us/entra/id-governance/access-reviews-overview
- Create an access review | https://learn.microsoft.com/en-us/entra/id-governance/create-access-review
- Review recommendations | https://learn.microsoft.com/en-us/entra/id-governance/review-recommendations-access-reviews
---

## What access reviews do

**Access reviews** let organizations regularly confirm that **only the right people keep access** to groups, apps and roles.

| What you review | Created in |
|---|---|
| **Security and Microsoft 365 group** members | Access reviews (Entra groups) |
| Users assigned to an **enterprise application** | Access reviews (Entra enterprise apps) |
| **Microsoft Entra roles** | **PIM** |
| **Azure resource roles** | **PIM** |
| **Access package** assignments | **Entitlement management** |

Common uses: recertify privileged roles, confirm **guests** still need access, review groups before a new purpose, meet compliance for key apps.

**Recurrence**: weekly, monthly, quarterly, annually (or one-time). Reviewers are notified at the start.

**Who reviews**: **specified reviewers**, **group owners** (group reviews), **group members** (access package reviews), **managers of users**, or **self-review**.

## Licensing and roles

- Requires **Microsoft Entra ID Governance** or **Entra Suite** (some capabilities may work with P2).
- Creating **inactive-user reviews**, **user-to-group affiliation** recommendations, or multi-resource catalog reviews specifically needs ID Governance.
- Minimum role to create a review: **Identity Governance Administrator**.
- **Group owners** can create reviews for their groups only if an Identity Governance Administrator sets **Group owners can create and manage access reviews for groups they own = Yes** (default **No**).

## Creating a review

Choose **scope**:

- **Teams + Groups**: all Microsoft 365 groups with guests (excludes dynamic and role-assignable groups), or selected groups
- **Applications**
- **Users scope**: **Guest users only** or **Everyone**; for groups you can scope to **inactive users** (up to **730** days inactive)
- Multiple groups or apps create a **separate review for each**

**Reviewers**: group owners, selected users or groups, **users review their own access**, or **managers**. For managers or owners you can set **fallback reviewers** (for no manager or no owner). Only owners **when the review starts** count.

**Duration and recurrence**: duration in days; start date; end **never**, by date, or after N occurrences.

### Upon completion

| Setting | Behavior |
|---|---|
| **Auto apply results to resource** | If on, denied users are **removed automatically** at the end; if off, apply manually |
| **If reviewers don't respond** | **No change**, **Remove access**, **Approve access**, **Take recommendations** |
| **Action on denied guests** | Remove membership, or **block sign-in for 30 days then remove from tenant** |
| **Send notification to** | Others who should receive completion updates |

> [!WARNING] **Auto apply = on** with **Remove access** or **Take recommendations** for non-responders can **revoke access** from people nobody reviewed.

### Decision helpers

- **No sign-in within 30 days**: recommends **deny** for users who didn't sign in during the last 30 days. For **app assignment** reviews it checks activity **in the app**.
- **User-to-group affiliation**: recommendations from reporting-structure distance. Needs ID Governance, **doesn't support groups over 600 users**, and needs users to have a **manager attribute**.

**Advanced settings**: **justification required**, email notifications (reviewers at start, admins at finish), **reminder at the midpoint** of the review, custom text in the email.

## Putting it together

Contoso reviews its "Finance Admins" group **quarterly**. Reviewers are the **group owners** with a **fallback reviewer** (the CISO). **Justification required**, **auto apply** on, and **no response = no change** to avoid accidental removals. For guests in Microsoft 365 groups, a separate review scopes to **guest users only**, with denied guests **blocked for 30 days then removed**.

## Key takeaways

- Entra roles and Azure roles are reviewed in **PIM**; packages in **entitlement management**.
- Non-response options: **No change / Remove / Approve / Take recommendations**.
- **Auto apply** acts on results automatically.
- 30 days of inactivity drives the **deny recommendation**.
