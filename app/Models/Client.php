<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\Auditable;
use App\Enums\EventToAudit;
use App\Enums\TokenEndpointAuthMethod;
use App\Observers\ClientObserver;
use App\Support\Audit\IsAudited;
use Database\Factories\ClientFactory;
use Eloquent;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @method static ClientFactory factory($count = null, $state = [])
 * @method static Builder<static>|Client where(string $column, mixed $operator = null, mixed $value = null, string $boolean = 'and')
 * @method static Builder<static>|Client select($columns = ['*'])
 * @method static Builder<static>|Client whereActive($value)
 * @method static Builder<static>|Client whereCreatedAt($value)
 * @method static Builder<static>|Client whereFqdn($value)
 * @method static Builder<static>|Client whereId($value)
 * @method static Builder<static>|Client whereOrganisationId($value)
 * @method static Builder<static>|Client whereRedirectUris($value)
 * @method static Builder<static>|Client whereUpdatedAt($value)
 * @property string $id
 * @property string $organisation_id
 * @property string $fqdn
 * @property list<string> $redirect_uris
 * @property string|null $client_secret
 * @property TokenEndpointAuthMethod $token_endpoint_auth_method
 * @property bool $active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @property-read Organisation $organisation
 * @mixin Eloquent
 */

#[ObservedBy([ClientObserver::class])]
class Client extends Model implements Auditable
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory;
    use HasUuids;
    use IsAudited;

    protected int $segment = 101;

    /** @var array<string> */
    protected array $audited = [
        'id',
        'organisation_id',
        'redirect_uris',
        'active',
    ];

    /** @var array<string> */
    protected array $auditedEncrypted = [
        'client_secret',
    ];

    /** @var array<EventToAudit> */
    protected array $eventsToAudit = [
        EventToAudit::CREATED,
        EventToAudit::UPDATED,
        EventToAudit::DELETED,
        EventToAudit::RETRIEVED,
    ];

    protected $fillable = [ //phpcs:ignore
        'id',
        'organisation_id',
        'redirect_uris',
        'client_secret',
        'token_endpoint_auth_method',
        'active',
        'created_at',
        'updated_at',
    ];

    /** @var array<string, string> */
    protected $casts = [ //phpcs:ignore 
        'redirect_uris' => 'json',
        'client_secret' => 'encrypted',
        'token_endpoint_auth_method' => TokenEndpointAuthMethod::class,
    ];

    /**
     * @return BelongsTo<Organisation, $this>
     */
    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }
}
