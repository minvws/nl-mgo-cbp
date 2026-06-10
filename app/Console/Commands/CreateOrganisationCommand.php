<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Organisation;
use Illuminate\Console\Command;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Console\Command\Command as SymfonyCommand;
use Webmozart\Assert\Assert;

use function sprintf;

class CreateOrganisationCommand extends Command
{
    protected $signature = 'organisation:create
        {name :                 The name of the organisation}
        {coc_number :           The Chamber of Commerce number}
        {main_contact_email :   The email address of the main contact}
        {main_contact_name :    The name of the main contact}
        {--id= :                Provide a specific UUID to use as primary key for this organisation}
        {--notes= :             Optional notes about the organisation}';

    protected $description = 'Creates a new organisation with the given attributes';

    public function handle(): int
    {
        $name = $this->argument('name');
        Assert::stringNotEmpty($name);

        $cocNumber = $this->argument('coc_number');
        Assert::stringNotEmpty($cocNumber);

        $mainContactEmail = $this->argument('main_contact_email');
        Assert::stringNotEmpty($mainContactEmail);

        $mainContactName = $this->argument('main_contact_name');
        Assert::stringNotEmpty($mainContactName);

        $id = $this->option('id');
        Assert::nullOrString($id);

        if ($id !== null && !Uuid::isValid($id)) {
            $this->error('Organisation ID must be a valid UUID');

            return SymfonyCommand::FAILURE;
        }

        $notes = $this->option('notes');
        Assert::nullOrString($notes);

        $attributes = [
            'name' => $name,
            'coc_number' => $cocNumber,
            'main_contact_email' => $mainContactEmail,
            'main_contact_name' => $mainContactName,
        ];

        if ($id !== null) {
            $attributes['id'] = $id;
        }

        if ($notes !== null) {
            $attributes['notes'] = $notes;
        }

        $organisation = Organisation::query()->create($attributes);

        $this->info(sprintf('Organisation created: %s', $organisation->id));

        return self::SUCCESS;
    }
}
