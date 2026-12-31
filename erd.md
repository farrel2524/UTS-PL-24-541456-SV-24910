# ERD: Speedrun Run Verification

## Entity-Relationship Diagram

```mermaid
erDiagram
    users ||--o{ run_verifications : "submits"
    spddatas ||--o{ run_verifications : "receives"

    users {
        bigint id PK
        string name
        string email UK
        string password
        timestamp created_at
        timestamp updated_at
    }

    spddatas {
        bigint id PK
        string Username
        string Time
        string Difficulty
    }

    run_verifications {
        bigint id PK
        bigint spddata_id FK "NOT NULL, CASCADE"
        bigint user_id FK "NOT NULL, CASCADE"
        string status "NOT NULL (verified|rejected)"
        text notes "NULLABLE"
        timestamp created_at
        timestamp updated_at
    }
```

## Tables, Columns, and Database-Level Constraints

### `run_verifications`
| Column | Type | Nullable | Constraints / Rules |
|---|---|---|---|
| `id` | `bigint unsigned` | No | `PRIMARY KEY`, `AUTO_INCREMENT` |
| `spddata_id` | `bigint unsigned` | No | `FOREIGN KEY` references `spddatas(id)` `ON DELETE CASCADE` |
| `user_id` | `bigint unsigned` | No | `FOREIGN KEY` references `users(id)` `ON DELETE CASCADE` |
| `status` | `varchar(20)` | No | Allowed values: `'verified'`, `'rejected'` |
| `notes` | `text` | **Yes (`NULLABLE`)** | Optional when `status = 'verified'`; required in API when `status = 'rejected'` |
| `created_at` | `timestamp` | Yes | Laravel timestamp |
| `updated_at` | `timestamp` | Yes | Laravel timestamp |

### Composite & Database-Level Rules
- **Unique Constraint**: `UNIQUE(spddata_id, user_id)` — enforces at the database level that a user can verify a given speedrun at most once.
- **Foreign Keys**: `spddata_id -> spddatas.id` and `user_id -> users.id` with `ON DELETE CASCADE` — prevents orphaned verifications.
- **Nullability**: `spddata_id`, `user_id`, and `status` are `NOT NULL`; `notes` is `NULLABLE`.

## Relations
- `User` `hasMany` `RunVerification` (`users.id -> run_verifications.user_id`)
- `Spddata` `hasMany` `RunVerification` (`spddatas.id -> run_verifications.spddata_id`)
- `RunVerification` `belongsTo` `Spddata` and `belongsTo` `User`
