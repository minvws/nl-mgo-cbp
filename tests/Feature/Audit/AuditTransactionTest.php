<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Organisation;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuditTransactionTest extends TestCase
{
    public function testAuditLogsAreNotPersistedWhenTransactionRollsBack(): void
    {
        $toUpdate = Organisation::factory()->createQuietly();
        $toDelete = Organisation::factory()->createQuietly();
        $this->assertDatabaseCount('audit_logs', 0);
        $duplicateId = Str::uuid()->toString();
        $originalName = $toUpdate->name;

        try {
            DB::transaction(function () use ($toUpdate, $toDelete, $duplicateId): void {
                $toUpdate->update(['name' => 'Updated name']);
                $toDelete->delete();

                Organisation::factory()->create(['id' => $duplicateId]);
                Organisation::factory()->create(['id' => $duplicateId]); // Duplicate to force rollback
            });
            $this->fail('Expected QueryException was not thrown.');
        } catch (QueryException) {
            $this->assertTrue(true); // Exception was thrown as expected
        }

        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertDatabaseCount('organisations', 2);

        $this->assertDatabaseHas('organisations', [
            'id' => $toUpdate->id,
            'name' => $originalName,
        ]);

        $this->assertDatabaseHas('organisations', [
            'id' => $toDelete->id,
            'name' => $toDelete->name,
        ]);
    }
}
