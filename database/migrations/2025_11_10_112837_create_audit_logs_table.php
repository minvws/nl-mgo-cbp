<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', static function (Blueprint $table): void {
            $table->uuid('user_id')->nullable();
            $table->json('request')->nullable();
            $table->text('pii_request')->nullable();
            $table->timestamp('created_at', 0)->nullable();
            $table->integer('event_code');
            $table->string('action_code', 3)->nullable();
            $table->string('source', 255)->nullable();
            $table->boolean('allowed_admin_view')->nullable();
            $table->boolean('failed')->nullable();
            $table->text('failed_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
