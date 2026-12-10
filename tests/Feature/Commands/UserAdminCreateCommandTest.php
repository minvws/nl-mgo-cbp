<?php

declare(strict_types=1);

namespace Tests\Feature\Commands;

use App\Enums\Role as RoleEnum;
use App\Models\User;
use App\Notifications\Auth\UserRegistered;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use MinVWS\Logging\Laravel\LogService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function sprintf;

class UserAdminCreateCommandTest extends TestCase
{
    #[Test]
    public function testSuccessfulCommand(): void
    {
        Notification::fake();
        $this->expectAuditLog();

        $email = $this->faker->email;
        $name = $this->faker->name;
        $output = sprintf("User admin %s created. Please share the following URL to let the user make his registration complete:", $email);

        $this->artisan('user:create-admin')
            ->expectsQuestion('What is the email?', $email)
            ->expectsQuestion('What is the name?', $name)
            ->expectsOutput($output)
            ->assertSuccessful();

        $this->assertDatabaseHas(User::class, [
            'name' => $name,
            'email' => $email,
        ]);

        $userId = User::where('email', $email)->firstOrFail()->id;
        $this->assertDatabaseHas('role_user', [
            'user_id' => $userId,
            'role_name' => RoleEnum::UserAdmin,
        ]);

        Notification::assertNothingSent();
    }

    #[Test]
    public function testSuccessfulCommandWithMail(): void
    {
        Notification::fake();
        $this->expectAuditLog();

        $email = $this->faker->email;
        $name = $this->faker->name;

        $this->artisan('user:create-admin --sendMail')
            ->expectsQuestion('What is the email?', $email)
            ->expectsQuestion('What is the name?', $name)
            ->assertSuccessful();

        $this->assertDatabaseHas(User::class, [
            'name' => $name,
            'email' => $email,
        ]);

        $user = User::where('email', $email)->firstOrFail();
        $this->assertDatabaseHas('role_user', [
            'user_id' => $user->id,
            'role_name' => RoleEnum::UserAdmin,
        ]);

        Notification::assertSentToTimes($user, UserRegistered::class, 1);
    }

    #[Test]
    public function testSuccessfulCommandWithRegisteredFlag(): void
    {
        Notification::fake();
        $this->expectAuditLog();

        $email = $this->faker->email;
        $name = $this->faker->name;
        $password = 'Sup3rS3cr3t!2026';

        $this->artisan('user:create-admin --registered --password=' . $password)
            ->expectsQuestion('What is the email?', $email)
            ->expectsQuestion('What is the name?', $name)
            ->expectsOutput(sprintf('User admin %s created and directly marked as registered (non-production use only).', $email))
            ->assertSuccessful();

        $this->assertDatabaseHas(User::class, [
            'name' => $name,
            'email' => $email,
            'registration_token' => null,
        ]);

        $user = User::where('email', $email)->firstOrFail();
        $this->assertNotNull($user->registered_at);
        $this->assertNotNull($user->two_factor_confirmed_at);
        $this->assertNotEmpty($user->two_factor_secret);
        $this->assertTrue(Hash::check($password, $user->password));

        Notification::assertNothingSent();
    }

    #[Test]
    public function testCommandWithRegisteredFlagAndWithoutGivingPasswordOptionWillPromptAndIsSuccessful(): void
    {
        Notification::fake();
        $this->expectAuditLog();

        $email = $this->faker->email;
        $name = $this->faker->name;
        $password = 'Sup3rS3cr3t!2026';

        $this->artisan('user:create-admin --registered')
            ->expectsQuestion('What is the email?', $email)
            ->expectsQuestion('What is the name?', $name)
            ->expectsQuestion('What is the password for this user?', $password)
            ->expectsOutput(sprintf('User admin %s created and directly marked as registered (non-production use only).', $email))
            ->assertSuccessful();

        $this->assertDatabaseHas(User::class, [
            'name' => $name,
            'email' => $email,
            'registration_token' => null,
        ]);

        $user = User::where('email', $email)->firstOrFail();
        $this->assertNotNull($user->registered_at);
        $this->assertNotNull($user->two_factor_confirmed_at);
        $this->assertNotEmpty($user->two_factor_secret);
        $this->assertTrue(Hash::check($password, $user->password));

        Notification::assertNothingSent();
    }

    #[Test]
    public function testRegisteredFlagRetriesUntilPasswordIsValid(): void
    {
        Notification::fake();
        $this->expectAuditLog();

        $email = $this->faker->email;
        $name = $this->faker->name;
        $password = 'Sup3rS3cr3t!2026';

        $this->artisan('user:create-admin --registered --password=tooshort')
            ->expectsQuestion('What is the email?', $email)
            ->expectsQuestion('What is the name?', $name)
            ->expectsOutputToContain('The password does not meet the requirements')
            ->expectsQuestion('Please provide a valid password:', $password)
            ->expectsOutput(sprintf('User admin %s created and directly marked as registered (non-production use only).', $email))
            ->assertSuccessful();

        $user = User::where('email', $email)->firstOrFail();
        $this->assertNotNull($user->registered_at);
        $this->assertNotNull($user->two_factor_confirmed_at);
        $this->assertNotEmpty($user->two_factor_secret);
        $this->assertTrue(Hash::check($password, $user->password));

        Notification::assertNothingSent();
    }

    #[Test]
    public function testRegisteredFlagFailsInProductionEnvironment(): void
    {
        Notification::fake();
        $this->expectAuditLog();

        $email = $this->faker->email;
        $name = $this->faker->name;

        $originalEnv = $this->app->env;
        $this->app->instance('env', 'production');

        try {
            // Pass arguments directly: with env=production, runningUnitTests() is false so prompts are non-interactive
            $this->artisan('user:create-admin', ['email' => $email, 'name' => $name, '--registered' => true])
                ->expectsOutput('The --registered option is only allowed in non-production environments.')
                ->assertFailed();
        } finally {
            $this->app->instance('env', $originalEnv);
        }

        $this->assertDatabaseMissing(User::class, [
            'email' => $email,
        ]);

        Notification::assertNothingSent();
    }

    private function expectAuditLog(int $times = 1): void
    {
        $logger = $this->createMock(LogService::class);
        $logger
            ->expects($this->exactly($times))
            ->method('log');

        $this->app->instance(LogService::class, $logger);
    }
}
