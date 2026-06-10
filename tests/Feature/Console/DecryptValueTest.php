<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

use function base64_encode;
use function config;
use function random_bytes;
use function sodium_crypto_box;
use function sodium_crypto_box_keypair;
use function sodium_crypto_box_keypair_from_secretkey_and_publickey;
use function sodium_crypto_box_publickey;
use function sodium_crypto_box_secretkey;
use function str_repeat;

use const SODIUM_CRYPTO_BOX_NONCEBYTES;

class DecryptValueTest extends TestCase
{
    public function testCommandDecryptsValue(): void
    {
        [$senderSecret, $senderPublic] = $this->makeKeypair();
        [$receiverSecret, $receiverPublic] = $this->makeKeypair();

        $this->configureKeys($receiverSecret, $senderPublic);

        $nonce = random_bytes(SODIUM_CRYPTO_BOX_NONCEBYTES);
        $encryptPair = sodium_crypto_box_keypair_from_secretkey_and_publickey($senderSecret, $receiverPublic);
        $plaintext = 'plain-text-to-decrypt';
        $ciphertext = sodium_crypto_box($plaintext, $nonce, $encryptPair);
        $value = base64_encode($nonce . $ciphertext);

        $exitCode = Artisan::call('audit:decrypt-value', ['value' => $value]);
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('Decrypted value:', $output);
        $this->assertStringContainsString($plaintext, $output);
    }

    public function testCommandFailsWithInvalidConfiguredKeys(): void
    {
        config([
            'logging.dblog_secret' => '###',
            'logging.dblog_pubkey' => '###',
        ]);

        $exitCode = Artisan::call('audit:decrypt-value', ['value' => base64_encode('payload')]);
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Invalid or missing audit log keys in configuration.', $output);
    }

    public function testCommandFailsWhenValueIsNotString(): void
    {
        [$secret, $public] = $this->makeKeypair();

        $this->configureKeys($secret, $public);

        $exitCode = Artisan::call('audit:decrypt-value', ['value' => null]);
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('The value to decrypt must be a string.', $output);
    }

    public function testCommandFailsWithInvalidBase64Payload(): void
    {
        [$secret, $public] = $this->makeKeypair();

        $this->configureKeys($secret, $public);

        $exitCode = Artisan::call('audit:decrypt-value', ['value' => '***not-base64***']);
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Value is not valid base64.', $output);
    }

    public function testCommandFailsWhenPayloadIsTooShort(): void
    {
        [$secret, $public] = $this->makeKeypair();

        $this->configureKeys($secret, $public);

        $exitCode = Artisan::call(
            'audit:decrypt-value',
            ['value' => base64_encode(str_repeat('A', SODIUM_CRYPTO_BOX_NONCEBYTES))],
        );
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Value is too short to contain a nonce and ciphertext.', $output);
    }

    public function testCommandFailsWhenDecryptionFails(): void
    {
        [$senderSecret, $senderPublic] = $this->makeKeypair(); # phpcs:ignore
        [$receiverSecret, $receiverPublic] = $this->makeKeypair();

        $this->configureKeys($receiverSecret, $senderPublic);

        [$otherSenderSecret] = $this->makeKeypair();
        $nonce = random_bytes(SODIUM_CRYPTO_BOX_NONCEBYTES);
        $encryptPair = sodium_crypto_box_keypair_from_secretkey_and_publickey($otherSenderSecret, $receiverPublic);
        $ciphertext = sodium_crypto_box('irrelevant', $nonce, $encryptPair);
        $value = base64_encode($nonce . $ciphertext);

        $exitCode = Artisan::call('audit:decrypt-value', ['value' => $value]);
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Decryption failed', $output);
    }

    /**
     * @return array{string, string}
     */
    private function makeKeypair(): array
    {
        $keypair = sodium_crypto_box_keypair();

        return [sodium_crypto_box_secretkey($keypair), sodium_crypto_box_publickey($keypair)];
    }

    private function configureKeys(string $secret, string $public): void
    {
        config([
            'logging.dblog_secret' => base64_encode($secret),
            'logging.dblog_pubkey' => base64_encode($public),
        ]);
    }
}
