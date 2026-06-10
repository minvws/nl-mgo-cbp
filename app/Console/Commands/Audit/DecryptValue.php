<?php

declare(strict_types=1);

namespace App\Console\Commands\Audit;

use App\Support\Config;
use Illuminate\Console\Command;
use SodiumException;

use function base64_decode;
use function base64_encode;
use function is_string;
use function sodium_crypto_box_keypair_from_secretkey_and_publickey;
use function sodium_crypto_box_open;
use function strlen;
use function substr;

use const SODIUM_CRYPTO_BOX_NONCEBYTES;

class DecryptValue extends Command
{
    /** @var string */
    protected $signature = 'audit:decrypt-value {value : Base64 encoded audit log payload to decrypt}';

    /** @var string */
    protected $description = 'Debug command to decrypt an audit log value using the configured keys.';

    /**
     * @throws SodiumException
     */
    public function handle(): int
    {
        $privateKey = base64_decode(Config::string('logging.dblog_secret'), true);
        $publicKey = base64_decode(Config::string('logging.dblog_pubkey'), true);

        if ($privateKey === false || $publicKey === false) {
            $this->error('Invalid or missing audit log keys in configuration.');
            return self::FAILURE;
        }

        $value = $this->argument('value');

        if (!is_string($value)) {
            $this->error('The value to decrypt must be a string.');
            return self::FAILURE;
        }

        $raw = base64_decode($value, true);

        if ($raw === false) {
            $this->error('Value is not valid base64.');
            return self::FAILURE;
        }

        if (strlen($raw) <= SODIUM_CRYPTO_BOX_NONCEBYTES) {
            $this->error('Value is too short to contain a nonce and ciphertext.');
            return self::FAILURE;
        }

        $this->info('Key lengths:');
        $this->line('  Private: ' . strlen($privateKey));
        $this->line('  Public : ' . strlen($publicKey));
        $this->newLine();

        $nonce = substr($raw, 0, SODIUM_CRYPTO_BOX_NONCEBYTES);

        $ciphertext = substr($raw, SODIUM_CRYPTO_BOX_NONCEBYTES);

        $this->info('Extracted values:');
        $this->line('Raw: ' . base64_encode($raw));
        $this->line('Nonce: ' . base64_encode($nonce));
        $this->line('Ciphertext: ' . base64_encode($ciphertext));
        $this->newLine();

        $pair = sodium_crypto_box_keypair_from_secretkey_and_publickey($privateKey, $publicKey);
        $plaintext = sodium_crypto_box_open($ciphertext, $nonce, $pair);

        if ($plaintext === false) {
            $this->error('Decryption failed');
            return self::FAILURE;
        }

        $this->info('Decrypted value:');
        $this->line($plaintext);
        $this->newLine();

        return self::SUCCESS;
    }
}
