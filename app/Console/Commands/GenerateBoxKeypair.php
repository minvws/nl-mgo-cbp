<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use SodiumException;
use Webmozart\Assert\Assert;

use function base64_encode;
use function extension_loaded;
use function in_array;
use function sodium_crypto_box_keypair;
use function sodium_crypto_box_publickey;
use function sodium_crypto_box_secretkey;
use function sprintf;

class GenerateBoxKeypair extends Command
{
    /** @var string */
    protected $signature = 'audit:box-keypair {--for=dblog : The logger to generate keys for (dblog, syslog)}';

    protected function isSodiumLoaded(): bool
    {
        return extension_loaded('sodium');
    }

    /**
     * @throws SodiumException
     */
    public function handle(): int
    {
        $for = $this->option('for');
        Assert::string($for);

        if (!in_array($for, ['dblog', 'syslog'], true)) {
            $this->error(sprintf("Invalid logger '%s'. Supported loggers: dblog, syslog", $for));

            return self::FAILURE;
        }

        if (!$this->isSodiumLoaded()) {
            $this->error('The sodium extension is not installed.');

            return self::FAILURE;
        }

        $keypair = sodium_crypto_box_keypair();
        $public = base64_encode(sodium_crypto_box_publickey($keypair));
        $private = base64_encode(sodium_crypto_box_secretkey($keypair));

        $this->newLine();
        $this->info('Add the following to your .env file:');
        $this->newLine();

        if ($for === 'dblog') {
            $this->line(sprintf("AUDIT_DBLOG_THEIR_PUB_KEY=%s", $public));
            $this->line(sprintf("AUDIT_DBLOG_OUR_PRIV_KEY=%s", $private));
        } elseif ($for === 'syslog') {
            $this->line(sprintf("AUDIT_SYSLOG_THEIR_PUB_KEY=%s", $public));
            $this->line(sprintf("AUDIT_SYSLOG_OUR_PRIV_KEY=%s", $private));
        }

        return self::SUCCESS;
    }
}
