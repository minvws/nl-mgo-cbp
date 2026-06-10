<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Audit\Stubs;

use App\Support\Audit\IsAudited;

class NotAModel
{
    use IsAudited;
}
