<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Fortify\PasswordValidationRules;
use App\Enums\Role;
use App\Events\Logging\CreateUserEvent;
use App\Models\User;
use App\Notifications\Auth\UserRegistered;
use App\Services\UserService;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\PromptsForMissingInput;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use MinVWS\Logging\Laravel\LogService;
use Webmozart\Assert\Assert;

use function app;
use function array_filter;
use function array_values;
use function is_string;
use function sprintf;

class UserAdminCreate extends Command implements PromptsForMissingInput
{
    use PasswordValidationRules;

    /**
     * The name and signature of the console command.
     *
     * @var string
     *
     * @phpcsSuppress SlevomatCodingStandard.TypeHints.PropertyTypeHint.MissingNativeTypeHint
     */
    protected $signature = 'user:create-admin {email} {name} {--sendMail} {--registered} {--password=}'; // NOSONAR - CLI option name is intentional and not a hardcoded credential.

    /**
     * The console command description.
     *
     * @var string
     *
     * @phpcsSuppress SlevomatCodingStandard.TypeHints.PropertyTypeHint.MissingNativeTypeHint
     */
    protected $description = 'Create the initial admin user';

    /**
     * Execute the console command.
     */
    public function handle(
        UserService $userService,
        LogService $logger,
    ): int {
        $skipRegistrationFlow = (bool) $this->option('registered');
        $sendMail = (bool) $this->option('sendMail');

        if ($skipRegistrationFlow && app()->isProduction()) {
            $this->blockRegisteredFlagInProduction($logger, $sendMail);

            return self::FAILURE;
        }

        $password = $skipRegistrationFlow ? $this->resolvePassword() : null;

        DB::transaction(function () use ($userService, $logger, $skipRegistrationFlow, $sendMail, $password): void {
            $user = $this->createAdminUser($userService);

            if ($skipRegistrationFlow) {
                Assert::string($password);
                $this->markUserAsRegisteredDirectly($user, $password);
                $this->logCommandUsage($logger, $user, $sendMail, $skipRegistrationFlow);

                return;
            }

            $registerUrl = $userService->generateRegistrationUrl($this->getRegistrationToken());

            if ($sendMail) {
                $this->sendRegistrationMail($user, $registerUrl);
                $this->logCommandUsage($logger, $user, $sendMail, $skipRegistrationFlow);

                return;
            }

            $this->printRegistrationUrl($user, $registerUrl);
            $this->logCommandUsage($logger, $user, $sendMail, $skipRegistrationFlow);
        });

        return self::SUCCESS;
    }

    private function blockRegisteredFlagInProduction(LogService $logger, bool $sendMail): void
    {
        $environment = app()->environment();
        Assert::string($environment);

        $logger->log((new CreateUserEvent())
            ->withData([
                'source' => 'user:create-admin',
                'sendMail' => $sendMail,
                'skipRegistrationFlow' => true,
                'environment' => $environment,
                'blockedInProduction' => true,
            ]));

        $this->error('The --registered option is only allowed in non-production environments.');
    }

    private function createAdminUser(UserService $userService): User
    {
        $name = $this->argument('name');
        Assert::string($name);
        $email = $this->argument('email');
        Assert::string($email);

        return $userService->createUserWithoutRegistrationNotification(
            $name,
            $email,
            [Role::UserAdmin],
            $this->getRegistrationToken(),
        );
    }

    private function resolvePassword(): string
    {
        $password = $this->option('password');

        if (!is_string($password) || $password === '') {
            $password = $this->promptSecretString('What is the password for this user?');
        }

        $rules = $this->passwordRules();

        // Remove 'confirmed' — no confirmation prompt in a command context
        $rules = array_filter($rules, static fn($rule) => $rule !== 'confirmed');

        $validator = Validator::make(
            ['password' => $password],
            ['password' => array_values($rules)],
        );

        while ($validator->fails()) {
            $this->error('The password does not meet the requirements:');

            foreach ($validator->errors()->get('password') as $message) {
                $this->line('  - ' . $message);
            }

            $password = $this->promptSecretString('Please provide a valid password:');
            $validator->setData(['password' => $password]);
        }

        return $password;
    }

    private function promptSecretString(string $question): string
    {
        $secret = $this->secret($question);
        Assert::string($secret);

        return $secret;
    }

    private function markUserAsRegisteredDirectly(User $user, string $password): void
    {
        $user->password = $password;
        $user->markAsRegistered();

        $this->info(sprintf(
            'User admin %s created and directly marked as registered (non-production use only).',
            $user->email,
        ));
        $this->newLine();
    }

    private function sendRegistrationMail(User $user, string $registerUrl): void
    {
        $user->notify(new UserRegistered($registerUrl));

        $this->info('User admin created and email sent.');
        $this->newLine();
    }

    private function printRegistrationUrl(User $user, string $registerUrl): void
    {
        // phpcs:ignore
        $this->info(sprintf("User admin %s created. Please share the following URL to let the user make his registration complete:", $user->email));
        $this->info($registerUrl);
        $this->newLine();
    }

    private function getRegistrationToken(): string
    {
        static $token = null;
        $token ??= Str::random(32);

        Assert::string($token);

        return $token;
    }

    private function logCommandUsage(LogService $logger, User $user, bool $sendMail, bool $skipRegistrationFlow): void
    {
        $environment = app()->environment();
        Assert::string($environment);

        $logger->log((new CreateUserEvent())
            ->withActor($user)
            ->withData([
                'userId' => $user->id,
                'source' => 'user:create-admin',
                'sendMail' => $sendMail,
                'skipRegistrationFlow' => $skipRegistrationFlow,
                'environment' => $environment,
                'blockedInProduction' => false,
            ]));
    }
}
