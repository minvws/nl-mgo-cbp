# Audit Logging

Audit logging tracks changes to models in the application, logging events like creation, updates, deletions by default and optionally retrievals and executions.

## Model specific audit log documentation can be generated using the following Artisan command:

```bash
php artisan audit:codes-list
```

This command generates a markdown file listing all relevant information about audited models. You can see this documentation in the `docs/audit-codes.md` file.
This command is also integrated into the CI pipeline to ensure audit code documentation is up to date and there are no overlapping audit code segments.


## How to Start Auditing

To start auditing an Eloquent model, follow these steps:

1. **Implement and add the trait**: Implement `App\Contracts\Auditable` and include `use App\Support\Audit\IsAudited;` in your Eloquent model.

2. **Define required properties**:
   - `$audited`: An array of field names to audit (e.g., `['id', 'created_at']`).
   - `$auditedEncrypted`: An array of field names to audit with encryption (e.g., `['email']`).
   - `$segment`: An integer representing the audit segment (e.g., `1`). Acts as a namespace for audit codes corresponding to an auditable model.

3. **Optional properties**:
   - `$eventsToAudit`: An array of events to audit. Defaults to `[EventToAudit::CREATED, EventToAudit::UPDATED, EventToAudit::DELETED]`. You can add `EventToAudit::RETRIEVED` (chattier) or `EventToAudit::EXECUTED` if needed.
   - `$prefix`: A string prefix for audit logs. Defaults to the lowercased model class name.

Example:

```php
<?php

namespace App\Models;

use App\Contracts\Auditable;
use App\Enums\EventToAudit;
use App\Support\Audit\IsAudited;
use Illuminate\Database\Eloquent\Model;

class User extends Model implements Auditable
{
    use IsAudited;

    protected array $audited = ['name', 'created_at'];
    protected array $auditedEncrypted = ['email'];
    protected int $segment = 1;
    protected array $eventsToAudit = [EventToAudit::CREATED, EventToAudit::UPDATED];
}
```

Notes:
- The trait throws a `LogicException` if the model is not an Eloquent model, does not implement `Auditable`, or if required fields (e.g., `$segment`, `$audited`, `$auditedEncrypted`) are missing/null. This is to prevent incorrect/partial configurations.
- Overlap between `$audited` and `$auditedEncrypted` is rejected with a `LogicException`.
- When authenticated, the actor is attached; the user must implement `MinVWS\AuditLogger\Contracts\LoggableUser`, which the default `App\Models\User` does.

Audited events will be logged automatically via the `AuditLogger` service.
