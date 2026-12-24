<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;
use Tests\Support\TestDatabaseGuard;

abstract class TestCase extends BaseTestCase
{
    /** Existing business-feature tests require pre-verified actors after F11. */
    protected function verifiedUser(array $attributes): \App\Models\User
    {
        return $this->verifyUserFixture(\App\Models\User::create($attributes));
    }

    protected function verifyUserFixture(\App\Models\User $user): \App\Models\User
    {
        if (! app()->environment('testing')) {
            throw new RuntimeException('Synthetic verification fixtures are only allowed in the isolated test environment.');
        }
        if (! in_array($user->role, ['guest', 'host'], true) || $user->isFullyVerified()) {
            return $user;
        }
        $admin = \App\Models\User::firstOrCreate(['email' => 'verified-fixture-admin@example.test'], [
            'name' => 'Verification Fixture Admin', 'role' => 'admin', 'password' => 'Fixture-password-123',
        ]);
        $user->forceFill([
            'email_verified_at' => now(), 'phone_number' => '+88017'.str_pad((string) $user->id, 8, '0', STR_PAD_LEFT),
            'phone_verified_at' => now(),
        ])->save();
        $user->identityVerifications()->create([
            'legal_name' => $user->name, 'document_type' => 'passport',
            'document_front_path' => 'testing/fixtures/no-real-document-'.$user->id.'.jpg', 'submitted_at' => now(),
        ])->forceFill(['status' => 'approved', 'reviewed_by' => $admin->id, 'reviewed_at' => now()])->save();

        return $user->fresh();
    }

    public function createApplication()
    {
        $app = parent::createApplication();

        // Runs before Laravel sets up RefreshDatabase or any other test trait.
        $name = $app['config']->get('database.default');
        $config = $app['config']->get("database.connections.{$name}", []);
        TestDatabaseGuard::assertSafe($app->environment(), $name, $config);

        $connection = $app['db']->connection($name);
        TestDatabaseGuard::assertSafe($app->environment(), $name, $connection->getConfig());
        $identity = $connection->selectOne('SELECT DATABASE() AS database_name, CURRENT_USER() AS account');

        if ($identity->database_name !== 'roost_testing' || $identity->account !== 'roost_test@localhost') {
            throw new RuntimeException('Unexpected test database/account; refusing database resets.');
        }

        return $app;
    }
}
