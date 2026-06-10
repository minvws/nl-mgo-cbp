<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Stubs\App\Models;

//Needed to test that abstract classes are skipped by the command that generates audit docs
abstract class AbstractAuditableModel extends BaseAuditableStub
{
}
