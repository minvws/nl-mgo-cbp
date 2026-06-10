<?php

declare(strict_types=1);

namespace Tests\Feature\Providers;

use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

use function config;

class AppServiceProviderTest extends TestCase
{
    #[DataProvider('autoLoginEnvironmentProvider')]
    public function testAutoLoginWhenInAllowedEnvironmentWithSkipAuthentication(string $environment): void
    {
        $email = config("app.skip_authentication_email");

        $user = User::factory()->create([
            'email' => $email,
        ]);

        $this->app->detectEnvironment(function () use ($environment) {
            return $environment;
        });

        $this->app->runningInConsole(function () {
            return false;
        });

        Config::set('app.skip_authentication', true);

        $provider = new AppServiceProvider($this->app);
        $provider->boot();

        $this->assertEquals($user->id, Auth::id());
    }

    public function testNoAutoLoginWhenNotDisallowedEnvironment(): void
    {
        $email = config("app.skip_authentication_email");

        User::factory()->create([
            'email' => $email,
        ]);

        $this->app->detectEnvironment(function () {
            return 'production';
        });
        Config::set('app.skip_authentication', true);

        $provider = new AppServiceProvider($this->app);
        $provider->boot();

        $this->assertNull(Auth::id());
    }

    #[DataProvider('autoLoginEnvironmentProvider')]
    public function testNoAutoLoginWhenSkipAuthenticationIsFalse(string $environment): void
    {
        User::factory()->create();

        $this->app->detectEnvironment(function () use ($environment) {
            return $environment;
        });
        Config::set('app.skip_authentication', false);

        $provider = new AppServiceProvider($this->app);
        $provider->boot();

        $this->assertNull(Auth::id());
    }

    #[DataProvider('autoLoginEnvironmentProvider')]
    public function testAutoLoginCatchBlock(string $environment): void
    {
        config(['app.skip_authentication' => true]);
        $this->app['env'] = 'local';
        User::truncate();

        $provider = new AppServiceProvider($this->app);
        $provider->boot();

        $this->assertFalse(Auth::check());
    }

    public static function autoLoginEnvironmentProvider(): array
    {
        return [
            'local environment' => ['local'],
            'testing environment' => ['testing'],
        ];
    }
}
