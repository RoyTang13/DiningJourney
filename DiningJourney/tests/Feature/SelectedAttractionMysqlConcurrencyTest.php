<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;
use Tests\TestCase;

class SelectedAttractionMysqlConcurrencyTest extends TestCase
{
    public function test_mysql_user_lock_blocks_a_concurrent_selected_attraction_change(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('This concurrency check requires MySQL row locking.');
        }

        $user = User::factory()->create();
        $primaryConnection = DB::connection();
        $secondaryConnection = null;

        $primaryConnection->beginTransaction();

        try {
            $primaryConnection->table('users')->where('id', $user->id)->lockForUpdate()->first();
            $secondaryConnection = $this->newMysqlConnection();
            $secondaryConnection->exec('SET SESSION innodb_lock_wait_timeout = 1');
            $secondaryConnection->beginTransaction();

            $statement = $secondaryConnection->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
            $statement->execute([$user->id]);

            $this->fail('A concurrent selected-attraction change acquired the locked user row.');
        } catch (PDOException $exception) {
            $this->assertStringContainsString('Lock wait timeout', $exception->getMessage());
        } finally {
            if ($secondaryConnection?->inTransaction()) {
                $secondaryConnection->rollBack();
            }

            $primaryConnection->rollBack();
        }
    }

    private function newMysqlConnection(): PDO
    {
        /** @var array{database: string, host?: string, port?: string, username?: string, password?: string, unix_socket?: string, charset?: string} $config */
        $config = config('database.connections.mysql');
        $charset = $config['charset'] ?? 'utf8mb4';
        $dsn = filled($config['unix_socket'] ?? null)
            ? "mysql:unix_socket={$config['unix_socket']};dbname={$config['database']};charset={$charset}"
            : "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset={$charset}";

        return new PDO($dsn, $config['username'] ?? null, $config['password'] ?? null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
    }
}
