<?php

namespace Database\Seeders;

use App\Models\IdentityVerification;
use App\Models\User;
use App\Services\IdentityReviewService;
use App\Services\IdentityVerificationService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class VerificationDemoSeeder extends Seeder
{
    public const ACCOUNTS = [
        ['email' => 'f11.email.guest@example.test', 'name' => 'Demo Email Guest', 'role' => 'guest', 'state' => 'email'],
        ['email' => 'f11.email.host@example.test', 'name' => 'Demo Email Host', 'role' => 'host', 'state' => 'email'],
        ['email' => 'f11.ready@example.test', 'name' => 'Demo Ready Guest', 'role' => 'guest', 'state' => 'ready'],
        ['email' => 'f11.pending.guest@example.test', 'name' => 'Demo Pending Guest', 'role' => 'guest', 'state' => 'pending'],
        ['email' => 'f11.pending.host@example.test', 'name' => 'Demo Pending Host', 'role' => 'host', 'state' => 'pending'],
        ['email' => 'f11.rejected@example.test', 'name' => 'Demo Rejected Guest', 'role' => 'guest', 'state' => 'rejected'],
        ['email' => 'f11.approved.guest@example.test', 'name' => 'Demo Approved Guest', 'role' => 'guest', 'state' => 'approved'],
        ['email' => 'f11.approved.host@example.test', 'name' => 'Demo Approved Host', 'role' => 'host', 'state' => 'approved'],
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Verification demo data is only available in local/testing environments.');
        }
        if (! extension_loaded('gd')) {
            throw new RuntimeException('Enable the PHP GD extension to create labelled demo upload images.');
        }
        $this->call(IdentityReviewAdminSeeder::class);
        $admin = User::where('email', 'f11.admin@example.test')->sole();
        $disk = Storage::disk('identity_documents');
        $newFiles = [];

        try {
            DB::transaction(function () use ($admin, $disk, &$newFiles): void {
                // Reusable upload material for the course demo, never genuine ID images.
                foreach (['national-id-front', 'national-id-back', 'passport'] as $sample) {
                    $path = 'demo-upload-samples/'.$sample.'.png';
                    if (! $disk->exists($path)) {
                        $newFiles[] = $path;
                        if (! $disk->put($path, $this->sampleImage($sample))) {
                            throw new RuntimeException('Could not store demo upload images.');
                        }
                    }
                }

                foreach (self::ACCOUNTS as $index => $fixture) {
                    $user = User::firstOrCreate(['email' => $fixture['email']], [
                        'name' => $fixture['name'], 'role' => $fixture['role'], 'password' => 'RoostDemo123!',
                    ]);
                    if ($user->role !== $fixture['role']) {
                        throw new RuntimeException('A verification demo email has a conflicting role. No existing role was changed.');
                    }
                    // Do not reset an account, phone, submission, or admin decision on reruns.
                    if (! $user->wasRecentlyCreated) {
                        continue;
                    }
                    $user->forceFill(['email_verified_at' => now()])->save();
                    if ($fixture['state'] === 'email') {
                        continue;
                    }
                    $phone = '+88019'.(string) (92000000 + $index);
                    if (User::where('phone_number', $phone)->where('id', '<>', $user->id)->exists()) {
                        throw new RuntimeException('A demo phone number is already in use. Existing phone records were not changed.');
                    }
                    // These are explicitly synthetic fixture checks; no SMS is sent.
                    $user->forceFill(['phone_number' => $phone, 'phone_verified_at' => now()])->save();
                    if ($fixture['state'] === 'ready') {
                        continue;
                    }
                    $nationalId = $fixture['role'] === 'host';
                    $front = $nationalId ? 'national-id-front' : 'passport';
                    $data = [
                        'legal_name' => $fixture['name'],
                        'document_type' => $nationalId ? IdentityVerification::DOCUMENT_NATIONAL_ID : IdentityVerification::DOCUMENT_PASSPORT,
                        'document_front' => new UploadedFile($disk->path('demo-upload-samples/'.$front.'.png'), 'demo-front.png', 'image/png', null, true),
                    ];
                    if ($nationalId) {
                        $data['document_back'] = new UploadedFile($disk->path('demo-upload-samples/national-id-back.png'), 'demo-back.png', 'image/png', null, true);
                    }
                    $submission = app(IdentityVerificationService::class)->submit($user, $data);
                    $newFiles[] = $submission->document_front_path;
                    if ($submission->document_back_path) {
                        $newFiles[] = $submission->document_back_path;
                    }
                    if (in_array($fixture['state'], ['approved', 'rejected'], true)) {
                        app(IdentityReviewService::class)->decide($admin, $submission, $fixture['state'],
                            $fixture['state'] === 'rejected' ? 'Demo rejection: upload a clearer, complete sample image and resubmit.' : null);
                    }
                }
            });
        } catch (Throwable $exception) {
            // Remove only files allocated by this run if the database transaction rolls back.
            foreach (array_unique($newFiles) as $path) {
                $disk->delete($path);
            }
            throw $exception;
        }
    }

    private function sampleImage(string $label): string
    {
        $image = imagecreatetruecolor(1000, 500);
        $paper = imagecolorallocate($image, 245, 237, 223);
        $ink = imagecolorallocate($image, 41, 37, 29);
        $olive = imagecolorallocate($image, 53, 66, 45);
        imagefill($image, 0, 0, $paper);
        imagerectangle($image, 16, 16, 983, 483, $olive);
        imagestring($image, 5, 40, 55, 'ROOST COURSE PROJECT - UPLOAD TEST MATERIAL', $olive);
        imagestring($image, 5, 40, 135, 'DEMO ONLY - NOT A GOVERNMENT ID', $ink);
        imagestring($image, 5, 40, 205, strtoupper(str_replace('-', ' ', $label)).' SAMPLE', $ink);
        imagestring($image, 4, 40, 285, 'No real person, government number, portrait, or official security marks.', $ink);
        imagestring($image, 4, 40, 355, 'Seeded verification states are simulated for a local course demonstration.', $ink);
        ob_start();
        imagepng($image);

        return ob_get_clean();
    }
}
