---
objectives:
- Run **bulk operations** in the Entra admin center and know their CSV rules
- Choose between the admin center, **Microsoft Graph PowerShell** and Graph for automation
- Assign licenses **directly or through groups**, and diagnose license errors
- Report on license usage and fix problems with **reprocess**
sources:
- Bulk create users | https://learn.microsoft.com/en-us/entra/identity/users/users-bulk-add
- Group-based licensing | https://learn.microsoft.com/en-us/entra/fundamentals/concept-group-based-licensing
- Bulk operations service limitations | https://learn.microsoft.com/en-us/entra/fundamentals/bulk-operations-service-limitations
---

## Why automate?

Creating one user by hand is fine. Onboarding 400 students on Monday is not. The exam objective is "automate bulk operations by using the Microsoft Entra admin center and PowerShell", and "assign, modify and report on licenses". This chapter covers both halves.

## Bulk operations in the admin center

Required role: at least **User Administrator**. Available operations: **bulk create**, **bulk invite** (B2B guests), **bulk delete**, **bulk restore** and **download users**.

### Bulk create

1. **Entra ID > Users > Bulk create > Download** the CSV template.
2. Add **one user per row** and keep the column headers exactly as downloaded.
3. Upload and **Submit**. Validation runs first; fix any errors and resubmit to start the import.
4. Check **Bulk operation results** and download the results file to see per-row errors.

**Required columns (only these three):**

| Column | Purpose |
|---|---|
| `Name [displayName] Required` | Display name |
| `User name [userPrincipalName] Required` | UPN |
| `Initial password [passwordProfile] Required` | Initial password, must satisfy password policy |

Everything else is optional. Don't add new columns (they're ignored), watch for stray whitespace in the UPN (it causes failures), and re-download the template periodically.

> [!EXAM]
> **Bulk create makes internal *member* accounts and does NOT send invitation emails.** You must give users their credentials yourself. To invite external *guests* with email invitations, use **bulk invite**, which has its own CSV template (email address and redirection URL).

### Timing and limits

There is no stated user-count limit on the page, but operations that don't finish within the hour can cause problems. Split large files into smaller batches. Exports can be filtered by group type or user name to reduce the result set.

## PowerShell and Graph

Automation uses **Microsoft Graph PowerShell** (the `Microsoft.Graph` module). Connect with the scopes you need, then run cmdlets. A few you should recognise:

```powershell
Connect-MgGraph -Scopes "User.ReadWrite.All","Organization.Read.All"

# list internal members
Get-MgUser -Filter "UserType eq 'Member'"

# create a user
New-MgUser -DisplayName "Chris Green" -UserPrincipalName "chris@contoso.com" `
  -MailNickname "chris" -AccountEnabled `
  -PasswordProfile @{ Password = "Example-Password-Only!1"; ForceChangePasswordNextSignIn = $true } `
  -UsageLocation "US"

# change a property
Update-MgUser -UserId "chris@contoso.com" -Department "Finance"
```

> [!NOTE]
> Older modules (AzureAD and MSOnline) are deprecated. Prefer Microsoft Graph PowerShell or the Graph REST API in exam scenarios. Remember that **delegated permissions** are used when you sign in interactively, while **application permissions** are used by unattended scripts, and an admin must consent to them.

A typical bulk pattern is "read a CSV, loop, call `New-MgUser`", often paired with `Set-MgUserLicense` to license each person.

## Licensing

Users need **licenses** to use paid services. Licenses come as **products (SKUs)** that include **service plans** (for example Exchange Online, Teams). You can disable individual service plans inside a product.

### Usage location comes first

Some services aren't available everywhere, so a user's **usage location** must be set before a license can be assigned. For group-based licensing, users with no location inherit the tenant's location. Best practice: set the location **when you create the user**.

### Two ways to assign

| | Direct | Group-based |
|---|---|---|
| How | Assign to each user | Assign to a group; members inherit |
| Best for | One-off exceptions | Anything that scales |
| Admin roles | License Administrator, User Administrator | **Groups Administrator, License Administrator or User Administrator** |

**Group-based licensing** facts:

- Works with **security groups, mail-enabled groups and Microsoft 365 groups**.
- You can assign licenses to **up to 20 groups at a time** in a single operation, and the **Reprocess** action handles up to **20 users** at a time.
- It does **not** support nested groups. If you assign a license to a group that contains groups, only the first-level users get it.
- Pair it with **dynamic membership groups** so the right people get licenses automatically.
- You can use `Set-MgGroupLicense` in PowerShell.
- Very large groups (the docs mention 100,000 users) can take a long time to process.

> [!TIP]
> Moving someone between licensed groups? **Add them to the new group first**, confirm the new license applies, **then** remove them from the old one. Doing it the other way round can cause a brief loss of access.

### Diagnosing license errors

Errors are recorded on the user object. Find them under **Billing > Licenses > (product) > Errors & issues**.

| Error | Meaning | Typical fix |
|---|---|---|
| **Not enough licenses** | More members than available seats | Buy more, or free licenses from other users or groups |
| **Conflicting service plans** | Two products contain overlapping plans (for example Exchange Online Plan 1 and Plan 2) | Disable one plan, remove a redundant direct license, or change the group assignment |
| **Dependent products** | Removing a license that another service depends on | Remove or reassign the dependent service first |
| **Usage location not allowed** | Missing or unsupported location | Set a valid usage location or remove the user from the group |
| **Add-on without prerequisite** | An add-on needs a base plan | Assign prerequisite and add-on to the same group |

After fixing the cause, select the affected group or user and choose **Reprocess**.

> [!WARNING]
> Before you delete a licensed group, **remove all of its licenses**. And if a user has a direct license that depends on a plan inherited from that group, deleting the group can convert the inherited license into a direct assignment so the dependent service keeps working.

### Reporting

- **Billing > Licenses** shows products, assigned versus available counts and the Errors & issues tab.
- Use PowerShell for custom reports, for example listing users with a given SKU.
- Combine with **access reviews** (chapter 4.3) to find unused licenses.

## Putting it together

Contoso hires 200 seasonal staff.

1. Build a CSV with the 3 required columns plus `Usage location`.
2. **Bulk create** the users (in batches if the file is large).
3. A **dynamic group** `user.jobTitle -eq "Seasonal"` keeps membership current.
4. Assign **Microsoft 365 E3** to that group (group-based licensing).
5. Check **Errors & issues**, fix "not enough licenses", and **Reprocess**.

## Key takeaways

- Bulk create: User Administrator minimum; three required columns; member accounts; **no invitation emails**.
- Bulk invite is the separate guest process and *does* send invitations.
- Use Microsoft Graph PowerShell (`New-MgUser`, `Update-MgUser`, `Set-MgUserLicense`, `Set-MgGroupLicense`).
- Usage location is required before licensing.
- Group-based licensing: no nested groups, 20-group and 20-user operation limits, errors found under Billing > Licenses > Errors & issues, fix then Reprocess.
