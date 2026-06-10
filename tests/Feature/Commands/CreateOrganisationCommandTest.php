<?php

declare(strict_types=1);

namespace Tests\Feature\Commands;

use App\Models\Organisation;
use Illuminate\Database\UniqueConstraintViolationException;
use RuntimeException;
use Tests\TestCase;

use function fake;
use function sprintf;

class CreateOrganisationCommandTest extends TestCase
{
    public function testHandleCreatesOrganisation(): void
    {
        $name = fake()->company();
        $cocNumber = fake()->regexify('[0-9]{8}');
        $email = fake()->safeEmail();
        $contactName = fake()->name();

        $this->artisan($this->generateCommand($name, $cocNumber, $email, $contactName))
            ->expectsOutputToContain('Organisation created:')
            ->assertSuccessful();

        $this->assertDatabaseHas(Organisation::class, [
            'name' => $name,
            'coc_number' => $cocNumber,
        ]);
    }

    public function testHandleCreatesOrganisationWithGivenIdWhenProvided(): void
    {
        $id = fake()->uuid();
        $name = fake()->company();
        $cocNumber = fake()->regexify('[0-9]{8}');
        $email = fake()->safeEmail();
        $contactName = fake()->name();

        $this->artisan($this->generateCommand($name, $cocNumber, $email, $contactName, $id))
            ->expectsOutput(sprintf('Organisation created: %s', $id))
            ->assertSuccessful();

        $this->assertDatabaseHas(Organisation::class, [
            'id' => $id,
            'name' => $name,
            'coc_number' => $cocNumber,
        ]);
    }

    public function testHandleThrowsErrorWhenProvidedIdIsInvalid(): void
    {
        $name = fake()->company();
        $cocNumber = fake()->regexify('[0-9]{8}');
        $email = fake()->safeEmail();
        $contactName = fake()->name();

        $this->artisan($this->generateCommand($name, $cocNumber, $email, $contactName, fake()->word()))
            ->expectsOutput('Organisation ID must be a valid UUID')
            ->assertFailed();
    }

    public function testHandleThrowsErrorWhenProvidedIdIsNotUnique(): void
    {
        $existing = Organisation::factory()->createOne();
        $name = fake()->company();
        $cocNumber = fake()->regexify('[0-9]{8}');
        $email = fake()->safeEmail();
        $contactName = fake()->name();

        $this->expectException(UniqueConstraintViolationException::class);
        $this->artisan($this->generateCommand($name, $cocNumber, $email, $contactName, (string) $existing->id));
    }

    public function testHandleCreatesOrganisationWithNotes(): void
    {
        $name = fake()->company();
        $cocNumber = fake()->regexify('[0-9]{8}');
        $email = fake()->safeEmail();
        $contactName = fake()->name();
        $notes = fake()->sentence();

        $this->artisan($this->generateCommand($name, $cocNumber, $email, $contactName, null, $notes))
            ->expectsOutputToContain('Organisation created:')
            ->assertSuccessful();

        $this->assertDatabaseHas(Organisation::class, [
            'name' => $name,
            'notes' => $notes,
        ]);
    }

    public function testHandleFailsWhenRequiredArgumentsAreMissing(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Not enough arguments');
        $this->artisan('organisation:create');
    }

    private function generateCommand(
        string $name,
        string $cocNumber,
        string $mainContactEmail,
        string $mainContactName,
        ?string $id = null,
        ?string $notes = null,
    ): string {
        return sprintf(
            'organisation:create "%s" "%s" "%s" "%s"%s%s',
            $name,
            $cocNumber,
            $mainContactEmail,
            $mainContactName,
            $id !== null ? ' --id=' . $id : '',
            $notes !== null ? ' --notes="' . $notes . '"' : '',
        );
    }
}
