# Architecture and database

## Request flow

1. A page, action or API file loads `includes/init.php`, which sets security headers, starts the session and loads the helpers.
2. `require_login(...roles)` stops anyone without the right role. Actions use `action(...roles)`, which also requires POST and a valid CSRF token.
3. `Input` validates each field. All queries go through `q()`, which uses PDO prepared statements.
4. `ok()` and `fail()` answer with JSON for AJAX, or a redirect with a message for ordinary forms.

## Roles

| Ability | User | Organization | Moderator | Admin |
|---|:-:|:-:|:-:|:-:|
| Report, join, comment, log recycling | ✓ | ✓ | ✓ | ✓ |
| Create campaigns and record attendance | | own, after approval | ✓ | ✓ |
| Update a report's status | | assigned only | ✓ | ✓ |
| Verify centers, claims and comments; manage articles | | | ✓ | ✓ |
| Manage users, categories, materials, messages and settings | | | | ✓ |

Nobody can review their own report, recycling claim or attendance.

## Report workflow

```
Pending → Under Review → Assigned → In Progress → Resolved
   └──────────┴── Rejected ──→ Under Review
```

Moving a report to Assigned verifies it and awards 20 points. Rejecting it, or sending it back to review, removes the verification and the points.

## Relationships

```mermaid
erDiagram
  users ||--o{ environmental_reports : submits
  users ||--o{ environmental_reports : "is assigned"
  environmental_categories ||--o{ environmental_reports : groups
  environmental_reports ||--o{ report_images : has
  environmental_reports ||--o{ report_status_history : records
  users ||--o{ campaigns : creates
  campaigns ||--o{ campaign_participants : has
  users ||--o{ campaign_participants : joins
  recycling_centers ||--o{ recycling_center_materials : accepts
  recycling_materials ||--o{ recycling_center_materials : "is accepted"
  users ||--o{ recycling_contributions : logs
  recycling_centers ||--o{ recycling_contributions : receives
  recycling_materials ||--o{ recycling_contributions : of
  users ||--o{ articles : writes
  articles ||--o{ comments : has
  users ||--o{ comments : writes
  users ||--o{ notifications : receives
  users ||--|| user_points : has
  users ||--o{ point_transactions : earns
  users ||--o| volunteers : registers
  users ||--o{ password_resets : requests
```

## Places

`locations` holds the provinces, regions and cities of Pakistan with approximate city centers. Users, reports, campaigns and centers store country, province and city as text, so towns that are not in the list can still be typed. A province is required for Pakistan and left empty elsewhere. Times are stored and shown in Pakistan time.

Standalone tables: `locations`, `contact_messages`, `newsletter_subscribers`, `rate_limits`, `settings`.

## Rules enforced by the database

- `campaign_participants (campaign_id, user_id)` is unique, so nobody joins twice. Joining also locks the campaign row, so the limit holds when several people join at once.
- `point_transactions (user_id, activity, reference_id)` is unique, so an activity earns points once.
- `recycling_contributions (user_id, center_id, material_id, contributed_on)` is unique.
- A category used by reports cannot be deleted. Deleting a user keeps their reports without a name.
