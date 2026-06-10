<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Console\Commands\GenerateBoxKeypair;
use Illuminate\Support\Facades\Artisan;
use Mockery;
use Tests\TestCase;

use function extension_loaded;

class GenerateBoxKeypairTest extends TestCase
{
    public function testCommandGeneratesKeysForDblogByDefault(): void
    {
        if (!extension_loaded('sodium')) {
            $this->markTestSkipped('Sodium extension not loaded');
        }

        $exitCode = Artisan::call('audit:box-keypair');

        $this->assertEquals(0, $exitCode);

        $output = Artisan::output();

        $this->assertStringContainsString('Add the following to your .env file:', $output);
        $this->assertStringContainsString('AUDIT_DBLOG_THEIR_PUB_KEY=', $output);
        $this->assertStringContainsString('AUDIT_DBLOG_OUR_PRIV_KEY=', $output);
    }

    public function testCommandGeneratesKeysForSyslog(): void
    {
        if (!extension_loaded('sodium')) {
            $this->markTestSkipped('Sodium extension not loaded');
        }

        $exitCode = Artisan::call('audit:box-keypair --for=syslog');

        $this->assertEquals(0, $exitCode);

        $output = Artisan::output();

        $this->assertStringContainsString('Add the following to your .env file:', $output);
        $this->assertStringContainsString('AUDIT_SYSLOG_THEIR_PUB_KEY=', $output);
        $this->assertStringContainsString('AUDIT_SYSLOG_OUR_PRIV_KEY=', $output);
    }

    public function testCommandFailsWithInvalidLogger(): void
    {
        $exitCode = Artisan::call('audit:box-keypair --for=invalid');

        $this->assertEquals(1, $exitCode);

        $output = Artisan::output();

        $this->assertStringContainsString("Invalid logger 'invalid'. Supported loggers: dblog, syslog", $output);
    }

    public function testCommandFailsWithoutSodiumExtension(): void
    {
        $command = Mockery::mock(GenerateBoxKeypair::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $command->shouldReceive('isSodiumLoaded')->andReturn(false);
        $command->shouldReceive('option')->with('for')->andReturn('dblog');
        $command->shouldReceive('error')->andReturn(null); // Suppress output for test

        $exitCode = $command->handle();

        $this->assertEquals(1, $exitCode);
    }
}
