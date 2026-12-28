<?php

namespace Tests\Feature;

use App\Models\User;
use App\Mail\RegistrationVerificationMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationBaselineTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in');
    }

    public function test_dashboard_requires_authentication(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    #[DataProvider('roles')]
    public function test_registration_and_dashboard_work(string $role): void
    {
        Mail::fake();
        $this->post(route('register.email.send'), ['email' => "{$role}@example.test"])
            ->assertRedirect(route('register'))->assertSessionHasNoErrors();
        $verificationCode = null;
        Mail::assertSent(RegistrationVerificationMail::class, function ($mail) use (&$verificationCode): bool {
            $verificationCode = $mail->verificationCode;

            return true;
        });
        $this->post(route('register.email.verify'), ['email_verification_code' => $verificationCode])->assertRedirect(route('register.details'));
        $this->post('/register', [
            'name' => 'Baseline User', 'email' => "{$role}@example.test", 'role' => $role,
            'password' => 'Baseline-password-123', 'password_confirmation' => 'Baseline-password-123',
        ])->assertSessionHasNoErrors()->assertRedirect(route('verification.index'));

        $user = User::where('email', "{$role}@example.test")->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('Baseline-password-123', $user->password));
        $this->assertNotNull($user->email_verified_at);
        $this->get(route('verification.index'))->assertOk()->assertSee('1 of 3 checks complete');
        $this->get('/dashboard')->assertOk();
    }

    public function test_existing_user_can_login_and_logout(): void
    {
        $user = User::create([
            'name' => 'Returning Guest', 'email' => 'returning@example.test',
            'role' => 'guest', 'password' => Hash::make('Baseline-password-123'),
        ]);

        $this->post('/login', ['email' => $user->email, 'password' => 'Baseline-password-123'])
            ->assertSessionHasNoErrors()->assertRedirect(route('verification.index'));
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_invalid_password_does_not_authenticate(): void
    {
        $this->post('/login', ['email' => 'missing@example.test', 'password' => 'incorrect'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public static function roles(): array
    {
        return [['host'], ['guest']];
    }
}
