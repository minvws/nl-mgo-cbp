<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Audit\Stubs;

use App\Support\Audit\IsAudited;
use Illuminate\Database\Eloquent\Model;

class NotAuditableModel extends Model
{
    use IsAudited;
}
