<?php

namespace Tests\Feature;

use App\Mail\ApplicationStatusUpdated;
use App\Models\ApplicationHistory;
use App\Models\JobApplication;
use App\Models\PromptAi;
use App\Models\User;
use App\Models\Vacancy;
use App\Notifications\HrdLoginCode;
use App\Notifications\VerifyEmailCode;
use App\Support\EmailDomain;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\Markdown;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class RecruitmentPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');

        // No real DNS in tests: every domain has a mail server except one that is known not to exist.
        $this->app->instance(EmailDomain::class, new class extends EmailDomain
        {
            public function acceptsMail(string $domain): ?bool
            {
                return $domain !== 'domain-tidak-ada.co.id';
            }
        });
    }

    public function test_registration_only_accepts_a_real_email_address(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class); // more tries than the 6/min limit
        $register = fn (string $email) => $this->post(route('register.store'), [
            'name' => 'Sinta', 'email' => $email, 'password' => 'password-aman', 'password_confirmation' => 'password-aman',
        ]);

        $rejected = [
            'sinta' => 'Format email tidak valid',
            'sinta@' => 'Format email tidak valid',
            'sinta@gmail' => 'Format email tidak valid',
            'sinta@example.com' => 'Gunakan alamat email asli',
            'sinta@kampus.test' => 'Gunakan alamat email asli',
            'sinta@mailinator.com' => 'Email sementara',
            'sinta@gmial.com' => 'Maksud kamu sinta@gmail.com?',
            'sinta@yahoo.con' => 'Maksud kamu sinta@yahoo.com?',
            'sinta@domain-tidak-ada.co.id' => 'tidak ditemukan',
        ];
        foreach ($rejected as $email => $message) {
            $register($email)->assertSessionHasErrors('email');
            $this->assertStringContainsString($message, session('errors')->first('email'), $email);
            $this->assertGuest();
        }
        $this->assertDatabaseCount('pengguna', 0);

        Notification::fake();
        $register('  Sinta.Dewi@Gmail.com ')->assertRedirect(route('verification.notice'));
        $this->assertDatabaseHas('pengguna', ['email' => 'sinta.dewi@gmail.com']);

        $this->post(route('logout'));
        $register('sinta.dewi@gmail.com')->assertSessionHasErrors(['email' => 'Email ini sudah terdaftar. Silakan masuk, atau pakai "Lupa kata sandi?" di halaman login.']);
        $register('sinta@yahoo.co.id')->assertRedirect(route('verification.notice'));
    }

    public function test_real_dns_lookup_tells_real_and_fake_domains_apart(): void
    {
        $dns = new EmailDomain;
        $gmail = $dns->acceptsMail('gmail.com');
        if ($gmail === null) {
            $this->markTestSkipped('DNS tidak bisa dihubungi dari mesin ini.');
        }

        $this->assertTrue($gmail);
        $this->assertFalse($dns->acceptsMail('example.com'), 'example.com explicitly accepts no mail (null MX)');
        $this->assertFalse($dns->acceptsMail('domain-tidak-ada-'.bin2hex(random_bytes(4)).'.com'));
    }

    public function test_public_portal_lists_open_vacancies_and_shows_login_action(): void
    {
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $this->createVacancy('People Associate', 'People & Culture');
        $this->createVacancy('Closed Role', 'Engineering', false);

        $this->get(route('vacancies.index'))
            ->assertOk()
            ->assertSee('<option value="Frontend Engineer"', false)
            ->assertSee('<option value="People &amp; Culture"', false)
            ->assertDontSee('Closed Role');

        $this->get(route('vacancies.index', ['position' => 'Frontend Engineer']))
            ->assertOk()
            ->assertSee($vacancy->judul)
            ->assertDontSee('<h2>People Associate', false)
            ->assertDontSee('Closed Role');

        $this->get(route('vacancies.show', $vacancy))
            ->assertOk()
            ->assertSee('Masuk untuk melamar');
    }

    public function test_filters_answer_ajax_requests_with_only_the_result_fragments(): void
    {
        $this->createVacancy('Frontend Engineer', 'Engineering');
        $this->createVacancy('People Associate', 'People & Culture');
        $ajax = ['X-Requested-With' => 'XMLHttpRequest'];

        $this->get(route('vacancies.index', ['department' => 'Engineering']), $ajax)
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('data-ajax-region="vacancy-count"', false)
            ->assertSee('data-ajax-region="vacancy-results"', false)
            ->assertSee('1 posisi tersedia')
            ->assertSee('Frontend Engineer')
            ->assertDontSee('People Associate')
            ->assertDontSee('<html', false)
            ->assertDontSee('<select', false);

        // Without JavaScript the same URL is still a complete page.
        $this->get(route('vacancies.index', ['department' => 'Engineering']))
            ->assertOk()->assertSee('<html', false)->assertSee('data-ajax-filter', false);

        $this->makeJobApplication(Vacancy::where('judul', 'Frontend Engineer')->first(), $this->createApplicant());
        $this->actingAs(User::factory()->create(['peran' => 'hrd']));

        $this->get(route('hrd.applications.index', ['q' => 'Ayu']), $ajax)
            ->assertOk()
            ->assertSee('<strong>1 lamaran</strong> ditemukan', false)
            ->assertSee('Ayu Pratama')
            ->assertDontSee('<html', false);
        $this->get(route('hrd.applications.index', ['q' => 'tidak-ada']), $ajax)
            ->assertOk()
            ->assertSee('<strong>0 lamaran</strong> ditemukan', false)
            ->assertDontSee('Ayu Pratama');
    }

    public function test_applicant_registration_does_not_allow_role_escalation(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Ayu Pratama',
            'email' => 'ayu@gmail.com',
            'password' => 'password-123',
            'password_confirmation' => 'password-123',
            'role' => 'hrd',
        ])->assertRedirect(route('verification.notice'));

        $applicant = User::where('email', 'ayu@gmail.com')->firstOrFail();
        $this->assertSame('applicant', $applicant->peran);
        $this->assertTrue(Hash::check('password-123', $applicant->kata_sandi));
        $this->get(route('hrd.dashboard'))->assertForbidden();
    }

    public function test_applicant_login_returns_to_the_job_they_were_viewing(): void
    {
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $applicant = $this->createApplicant();

        $this->get(route('login', ['redirect' => route('vacancies.show', $vacancy)]))->assertOk();
        $this->post(route('login.store'), ['email' => $applicant->email, 'password' => 'password'])
            ->assertRedirect(route('vacancies.show', $vacancy));
    }

    public function test_hrd_routes_require_the_hrd_role_and_login_redirects_correctly(): void
    {
        $applicant = $this->createApplicant();
        $hrd = User::factory()->create(['peran' => 'hrd']);

        $this->actingAs($applicant)->get(route('hrd.dashboard'))->assertForbidden();
        $this->post(route('logout'));
        $this->get(route('hrd.dashboard'))->assertRedirect(route('hrd.login'));
        $this->get(route('hrd.login'))->assertOk()->assertSee('Masuk tim HRD');
        $this->loginHrdWithCode($hrd)->assertRedirect(route('hrd.dashboard'));
        $this->post(route('logout'))->assertRedirect(route('hrd.login'));
    }

    public function test_hrd_login_needs_the_code_sent_by_email(): void
    {
        Notification::fake();
        $hrd = User::factory()->create(['peran' => 'hrd', 'nama' => 'Rina', 'email' => 'rina.hrd@gmail.com']);

        // Wrong password: no code is sent.
        $this->post(route('hrd.login.store'), ['email' => $hrd->email, 'password' => 'salah'])->assertSessionHasErrors('email');
        Notification::assertNothingSent();

        // Right password: still logged out until the code is entered.
        $this->post(route('hrd.login.store'), ['email' => $hrd->email, 'password' => 'password'])->assertRedirect(route('hrd.two-factor'));
        $this->assertGuest();
        $this->get(route('hrd.dashboard'))->assertRedirect(route('hrd.login'));
        $this->get(route('hrd.two-factor'))->assertOk()->assertSee('ri••••••@gmail.com')->assertDontSee($hrd->email);

        $code = $this->sentHrdCode($hrd);
        $mail = (new HrdLoginCode($code, 10, '127.0.0.1'))->toMail($hrd);
        $this->assertSame('Kode verifikasi login HRD Space & Shapes', $mail->subject);
        $this->assertStringContainsString(substr($code, 0, 3).' '.substr($code, 3), (string) $mail->render());

        $wrong = $code === '000000' ? '111111' : '000000';
        $this->from(route('hrd.two-factor'))->post(route('hrd.two-factor.verify'), ['code' => $wrong])
            ->assertRedirect(route('hrd.two-factor'))->assertSessionHasErrors(['code' => 'Kode salah. Sisa percobaan: 4.']);
        $this->assertGuest();

        $this->post(route('hrd.two-factor.verify'), ['code' => substr($code, 0, 3).' '.substr($code, 3)])->assertRedirect(route('hrd.dashboard'));
        $this->assertAuthenticatedAs($hrd);

        // The code works only once.
        $this->post(route('logout'));
        $this->post(route('hrd.two-factor.verify'), ['code' => $code])->assertRedirect(route('hrd.login'));
        $this->assertGuest();
    }

    public function test_hrd_code_expires_and_is_locked_after_too_many_wrong_tries(): void
    {
        Notification::fake();
        $this->withoutMiddleware(ThrottleRequests::class);
        $hrd = User::factory()->create(['peran' => 'hrd']);

        $this->post(route('hrd.login.store'), ['email' => $hrd->email, 'password' => 'password']);
        $code = $this->sentHrdCode($hrd);
        $this->travel(11)->minutes();
        $this->post(route('hrd.two-factor.verify'), ['code' => $code])
            ->assertRedirect(route('hrd.login'))->assertSessionHasErrors(['email' => 'Kode sudah kedaluwarsa. Silakan masuk lagi untuk mendapatkan kode baru.']);
        $this->assertGuest();
        $this->travelBack();

        $this->post(route('hrd.login.store'), ['email' => $hrd->email, 'password' => 'password']);
        $code = $this->sentHrdCode($hrd);
        $wrong = $code === '000000' ? '111111' : '000000';
        foreach (range(1, 4) as $try) {
            $this->from(route('hrd.two-factor'))->post(route('hrd.two-factor.verify'), ['code' => $wrong])->assertRedirect(route('hrd.two-factor'));
        }
        $this->post(route('hrd.two-factor.verify'), ['code' => $wrong])->assertRedirect(route('hrd.login'));
        $this->post(route('hrd.two-factor.verify'), ['code' => $code])->assertRedirect(route('hrd.login')); // even the right code is void now
        $this->assertGuest();

        // A new code may only be requested after a short wait, and it replaces the old one.
        $this->post(route('hrd.login.store'), ['email' => $hrd->email, 'password' => 'password']);
        $first = $this->sentHrdCode($hrd);
        $this->from(route('hrd.two-factor'))->post(route('hrd.two-factor.resend'))->assertSessionHasErrors('code');
        $this->travel(61)->seconds();
        $this->from(route('hrd.two-factor'))->post(route('hrd.two-factor.resend'))->assertSessionHas('success');
        $second = $this->sentHrdCode($hrd);
        if ($first !== $second) {
            $this->post(route('hrd.two-factor.verify'), ['code' => $first])->assertSessionHasErrors('code');
        }
        $this->post(route('hrd.two-factor.verify'), ['code' => $second])->assertRedirect(route('hrd.dashboard'));
    }

    public function test_hrd_two_factor_can_be_switched_off_when_email_is_unavailable(): void
    {
        config(['app.hrd_two_factor' => false]);
        Notification::fake();
        $hrd = User::factory()->create(['peran' => 'hrd']);

        $this->post(route('hrd.login.store'), ['email' => $hrd->email, 'password' => 'password'])->assertRedirect(route('hrd.dashboard'));
        $this->assertAuthenticatedAs($hrd);
        Notification::assertNothingSent();
    }

    private function sentHrdCode(User $hrd): string
    {
        $code = null;
        Notification::assertSentTo($hrd, HrdLoginCode::class, function (HrdLoginCode $notification) use (&$code) {
            $code = $notification->code;

            return true;
        });

        return $code; // the most recently sent one
    }

    private function loginHrdWithCode(User $hrd): TestResponse
    {
        Notification::fake();
        $this->post(route('hrd.login.store'), ['email' => $hrd->email, 'password' => 'password'])->assertRedirect(route('hrd.two-factor'));

        return $this->post(route('hrd.two-factor.verify'), ['code' => $this->sentHrdCode($hrd)]);
    }

    public function test_hrd_dashboard_can_be_served_from_its_own_address(): void
    {
        config(['app.url' => 'http://127.0.0.1:8000', 'app.hrd_url' => 'http://localhost:8001']);
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');

        $this->get('http://127.0.0.1:8000/')->assertOk();
        $this->get('http://127.0.0.1:8000/hrd/login')->assertNotFound();
        $this->get('http://127.0.0.1:8000/hrd')->assertNotFound();

        $this->get('http://localhost:8001/')->assertRedirect('http://localhost:8001/hrd');
        $this->get('http://localhost:8001/hrd')->assertRedirect('http://localhost:8001/hrd/login');
        $this->get('http://localhost:8001/hrd/login')->assertOk()->assertSee('http://127.0.0.1:8000', false);
        $this->get('http://localhost:8001/login')->assertNotFound();
        $this->get('http://localhost:8001/lowongan/'.$vacancy->slug)->assertNotFound();
    }

    public function test_verification_email_is_branded_space_and_shapes_in_indonesian_and_has_no_links(): void
    {
        config(['app.name' => 'Space & Shapes', 'app.url' => 'https://contoh.trycloudflare.com']);
        $user = User::factory()->unverified()->create(['nama' => 'Budi']);

        $mail = (new VerifyEmailCode('482913', 30))->toMail($user);
        $html = (string) $mail->render();
        $text = (string) app(Markdown::class)->renderText($mail->markdown, $mail->data());

        $this->assertSame('Kode verifikasi email akun pelamar Space & Shapes', $mail->subject);
        foreach ([$html, $text] as $body) {
            $this->assertStringNotContainsStringIgnoringCase('laravel', $body);
            $this->assertStringContainsString('Halo Budi', $body);
            $this->assertStringContainsString('482 913', $body);
            $this->assertStringNotContainsString('trycloudflare', $body); // no links: friendlier to spam filters
        }
        $this->assertStringNotContainsString('href=', $html);
        $this->assertStringContainsString('Space &amp; Shapes', $html);
    }

    public function test_applicant_can_reset_a_forgotten_password_from_the_login_page(): void
    {
        Notification::fake();
        $applicant = $this->createApplicant();
        $applicant->forceFill(['email_terverifikasi_pada' => null])->save();

        $this->get(route('login'))->assertOk()->assertSee(route('password.request'), false);
        $this->get(route('password.request'))->assertOk()->assertSee('Atur ulang kata sandi');

        $this->post(route('password.email'), ['email' => $applicant->email])
            ->assertSessionHas('success');

        $token = null;
        Notification::assertSentTo($applicant, ResetPassword::class, function (ResetPassword $notification) use ($applicant, &$token) {
            $token = $notification->token;
            $mail = $notification->toMail($applicant);
            $html = (string) $mail->render();

            return $mail->subject === 'Atur ulang kata sandi akun Space & Shapes'
                && str_contains($mail->actionUrl, '/atur-ulang-kata-sandi/'.$token)
                && ! str_contains(strtolower($html), 'laravel');
        });

        $this->get(route('password.reset', ['token' => $token, 'email' => $applicant->email]))
            ->assertOk()->assertSee($applicant->email);

        $this->post(route('password.update'), [
            'token' => 'token-salah', 'email' => $applicant->email,
            'password' => 'sandi-baru-123', 'password_confirmation' => 'sandi-baru-123',
        ])->assertSessionHasErrors('email');

        $this->post(route('password.update'), [
            'token' => $token, 'email' => $applicant->email,
            'password' => 'sandi-baru-123', 'password_confirmation' => 'sandi-baru-123',
        ])->assertRedirect(route('login'));

        $applicant->refresh();
        $this->assertTrue(Hash::check('sandi-baru-123', $applicant->kata_sandi));
        $this->assertTrue($applicant->hasVerifiedEmail());
        $this->post(route('login.store'), ['email' => $applicant->email, 'password' => 'sandi-baru-123'])
            ->assertRedirect(route('applications.index'));
    }

    public function test_forgot_password_does_not_reveal_accounts_or_reset_hrd_accounts(): void
    {
        Notification::fake();
        $hrd = User::factory()->create(['peran' => 'hrd']);

        foreach ([$hrd->email, 'tidak-ada@example.com'] as $email) {
            $this->post(route('password.email'), ['email' => $email])->assertSessionHas('success');
        }

        Notification::assertNothingSent();
    }

    public function test_applicant_must_verify_email_before_applying(): void
    {
        Notification::fake();
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');

        $this->post(route('register.store'), [
            'name' => 'Budi',
            'email' => 'budi@gmail.com',
            'password' => 'password-aman',
            'password_confirmation' => 'password-aman',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'budi@gmail.com')->firstOrFail();
        $code = $this->sentVerificationCode($user);

        $this->from(route('vacancies.show', $vacancy))->post(route('applications.store', $vacancy), [
            'phone' => '08123456789',
            'resume' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
            'ai_consent' => '1',
        ])->assertRedirect(route('verification.notice'));
        $this->assertDatabaseCount('lamaran', 0);

        $this->get(route('verification.notice'))->assertOk()->assertSee('Kami mengirim kode 6 angka');
        $wrong = $code === '000000' ? '111111' : '000000';
        $this->from(route('verification.notice'))->post(route('verification.verify'), ['code' => $wrong])
            ->assertSessionHasErrors(['code' => 'Kode salah. Sisa percobaan: 4.']);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());

        // They tried to apply first, so they return to that job's page.
        $this->post(route('verification.verify'), ['code' => substr($code, 0, 3).' '.substr($code, 3)])
            ->assertRedirect(route('vacancies.show', $vacancy));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->get(route('vacancies.show', $vacancy))->assertOk();
    }

    public function test_verification_code_expires_is_locked_after_wrong_tries_and_can_be_resent(): void
    {
        Notification::fake();
        $this->withoutMiddleware(ThrottleRequests::class);
        $user = User::factory()->unverified()->create(['peran' => 'applicant']);
        $this->actingAs($user);

        $user->sendEmailVerificationNotification();
        $code = $this->sentVerificationCode($user);
        $this->travel(31)->minutes();
        $this->from(route('verification.notice'))->post(route('verification.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->travelBack();

        // Resend waits 60 seconds, and the new code replaces the old one.
        $this->from(route('verification.notice'))->post(route('verification.send'))->assertSessionHas('success');
        $first = $this->sentVerificationCode($user);
        $this->from(route('verification.notice'))->post(route('verification.send'))->assertSessionHasErrors('code');
        $this->travel(61)->seconds();
        $this->from(route('verification.notice'))->post(route('verification.send'))->assertSessionHas('success');
        $second = $this->sentVerificationCode($user);
        if ($first !== $second) {
            $this->from(route('verification.notice'))->post(route('verification.verify'), ['code' => $first])->assertSessionHasErrors('code');
        }

        // Five wrong tries void the code, even the right one afterwards.
        $wrong = $second === '000000' ? '111111' : '000000';
        foreach (range(1, 5) as $try) {
            $this->from(route('verification.notice'))->post(route('verification.verify'), ['code' => $wrong]);
        }
        $this->from(route('verification.notice'))->post(route('verification.verify'), ['code' => $second])->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());

        // A code is bound to its own account.
        $other = User::factory()->unverified()->create(['peran' => 'applicant']);
        $this->travel(61)->seconds();
        $other->sendEmailVerificationNotification();
        $this->from(route('verification.notice'))->post(route('verification.verify'), ['code' => $this->sentVerificationCode($other)])->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    private function sentVerificationCode(User $user): string
    {
        $code = null;
        Notification::assertSentTo($user, VerifyEmailCode::class, function (VerifyEmailCode $notification) use (&$code) {
            $code = $notification->code;

            return true;
        });

        return $code;
    }

    public function test_expired_login_form_returns_to_the_form_instead_of_419(): void
    {
        $this->app['env'] = 'production'; // tests normally skip the CSRF check

        $this->from(route('login'))->post(route('login.store'), [
            '_token' => 'token-lama',
            'email' => 'budi@example.com',
            'password' => 'rahasia',
        ])->assertRedirect(route('login'))->assertSessionHasErrors(['email' => 'Halaman sudah kedaluwarsa. Silakan coba lagi.'])->assertSessionHasInput('email', 'budi@example.com');

        $this->assertNull(session()->getOldInput('password'));
    }

    public function test_responses_carry_security_headers_and_ignore_forwarded_host(): void
    {
        $this->get('/', ['X-Forwarded-Host' => 'evil.example'])
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeaderMissing('X-Powered-By')
            ->assertDontSee('evil.example');

        $this->actingAs($this->createApplicant())->get(route('applications.index'))
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_hrd_account_can_be_updated_from_the_console(): void
    {
        $hrd = User::factory()->create(['peran' => 'hrd', 'nama' => 'Lama', 'email' => 'lama@hrd.test']);

        // The login code is emailed, so an address that cannot receive mail is refused.
        $this->artisan('hrd:update-user')
            ->expectsQuestion('Email HRD saat ini', 'lama@hrd.test')
            ->expectsQuestion('Nama baru (Enter = tetap)', 'Baru')
            ->expectsQuestion('Email baru, harus bisa menerima kode login (Enter = tetap)', 'baru@contoh.test')
            ->expectsQuestion('Kata sandi baru, minimal 8 karakter (kosongkan = tetap)', '')
            ->assertFailed();

        $this->artisan('hrd:update-user')
            ->expectsQuestion('Email HRD saat ini', 'lama@hrd.test')
            ->expectsQuestion('Nama baru (Enter = tetap)', 'Baru')
            ->expectsQuestion('Email baru, harus bisa menerima kode login (Enter = tetap)', ' Baru.HRD@Gmail.com ')
            ->expectsQuestion('Kata sandi baru, minimal 8 karakter (kosongkan = tetap)', 'sandi-baru-123')
            ->expectsQuestion('Ulangi kata sandi baru', 'sandi-baru-123')
            ->assertSuccessful();

        $hrd->refresh();
        $this->assertSame(['Baru', 'baru.hrd@gmail.com'], [$hrd->nama, $hrd->email]);
        $this->assertTrue(Hash::check('sandi-baru-123', $hrd->kata_sandi));
    }

    public function test_each_login_page_only_accepts_its_own_role(): void
    {
        $applicant = $this->createApplicant();
        $hrd = User::factory()->create(['peran' => 'hrd']);

        $this->post(route('login.store'), ['email' => $hrd->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('hrd.login.store'), ['email' => $applicant->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_hrd_can_view_dashboard_candidate_list_and_candidate_detail(): void
    {
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $application = $this->makeJobApplication($vacancy, $this->createApplicant());
        $hrd = User::factory()->create(['peran' => 'hrd']);

        $this->actingAs($hrd)->get(route('hrd.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard rekrutmen')
            ->assertSee('Frontend Engineer');
        $this->get(route('hrd.vacancies.index'))->assertOk()->assertSee('Frontend Engineer');
        $this->get(route('hrd.applications.index'))->assertOk()->assertSee('Ayu Pratama');
        $this->get(route('hrd.applications.show', $application))
            ->assertOk()
            ->assertSee('Profil kandidat')
            ->assertSee('Unduh CV');
    }

    public function test_authenticated_applicant_can_submit_and_track_an_application(): void
    {
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $applicant = $this->createApplicant();

        $this->actingAs($applicant)
            ->post(route('applications.store', $vacancy), [
                'phone' => '08123456789',
                'cover_letter' => 'Saya tertarik bergabung.',
                'resume' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
                'ai_consent' => '1',
            ])
            ->assertRedirect();

        $application = JobApplication::firstOrFail();
        $this->assertSame($applicant->id, $application->id_pengguna);
        $this->assertSame($applicant->nama, $application->nama_lengkap);
        $this->assertSame('new', $application->status);
        $this->assertDatabaseHas('riwayat_lamaran', [
            'id_lamaran' => $application->id,
            'jenis' => 'status',
            'status_baru' => 'new',
        ]);
        Storage::disk('local')->assertExists($application->file_cv);

        $this->get(route('applications.show', $application))
            ->assertOk()
            ->assertSee('Lamaran berhasil dikirim');
        $this->get(route('applications.resume', $application))->assertOk();
    }

    public function test_applicant_cannot_apply_twice_or_upload_unsupported_resume(): void
    {
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $applicant = $this->createApplicant();

        $this->actingAs($applicant)->post(route('applications.store', $vacancy), [
            'phone' => '08123456789',
            'resume' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
            'ai_consent' => '1',
        ])->assertSessionHasErrors('resume');

        $this->makeJobApplication($vacancy, $applicant);

        $this->get(route('vacancies.show', $vacancy))
            ->assertOk()
            ->assertSee('Kamu sudah melamar posisi ini.')
            ->assertDontSee('class="application-form"', false);

        $this->actingAs($applicant)->post(route('applications.store', $vacancy), [
            'phone' => '08123456789',
            'resume' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
            'ai_consent' => '1',
        ])->assertSessionHasErrors('resume');

        $this->assertDatabaseCount('lamaran', 1);
    }

    public function test_applicant_cannot_read_another_candidates_application_or_cv(): void
    {
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $owner = $this->createApplicant();
        $otherApplicant = User::factory()->create(['peran' => 'applicant']);
        $application = $this->makeJobApplication($vacancy, $owner);

        $this->actingAs($otherApplicant)
            ->get(route('applications.show', $application))
            ->assertNotFound();
        $this->get(route('applications.resume', $application))->assertNotFound();
    }

    public function test_hrd_can_update_selection_stage_and_email_the_candidate(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::fake();
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $applicant = $this->createApplicant();
        $application = $this->makeJobApplication($vacancy, $applicant);
        $hrd = User::factory()->create(['peran' => 'hrd']);

        $this->travelTo(now()->setDate(2026, 11, 20)->setTime(9, 0));

        // Interview without a schedule is refused.
        $this->actingAs($hrd)->put(route('hrd.applications.status', $application), ['status' => 'interview'])
            ->assertSessionHasErrors(['interview_date', 'interview_time', 'interview_location']);
        $this->assertSame('new', $application->fresh()->status);

        $this->actingAs($hrd)->put(route('hrd.applications.status', $application), [
            'status' => 'interview',
            'note' => 'Kami ingin mengundang Anda ke wawancara.',
            'interview_date' => '2026-11-24',
            'interview_time' => '10:00',
            'interview_location' => 'https://meet.google.com/abc-defg-hij',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('lamaran', ['id' => $application->id, 'status' => 'interview', 'lokasi_wawancara' => 'https://meet.google.com/abc-defg-hij']);
        $this->assertDatabaseHas('riwayat_lamaran', [
            'id_lamaran' => $application->id,
            'status_awal' => 'new',
            'status_baru' => 'interview',
            'id_pengguna' => $hrd->id,
        ]);
        Mail::assertSent(ApplicationStatusUpdated::class, function ($mail) use ($application) {
            $html = $mail->render();

            return str_contains($html, 'Selasa, 24 November 2026 pukul 10.00 WIB')
                && str_contains($html, 'Lihat status lamaran')
                && str_contains($html, rtrim(config('app.url'), '/').'/lamaran/'.$application->id);
        });
        $this->actingAs($applicant)->get(route('applications.show', $application))
            ->assertOk()
            ->assertSee('JADWAL WAWANCARA')
            ->assertSee('Selasa, 24 November 2026 pukul 10.00 WIB')
            ->assertSee('href="https://meet.google.com/abc-defg-hij"', false)
            ->assertSee('Kami ingin mengundang Anda ke wawancara.');

        // Moving the interview counts as a change and emails the new time.
        $this->actingAs($hrd)->put(route('hrd.applications.status', $application), [
            'status' => 'interview',
            'interview_date' => '2026-11-25',
            'interview_time' => '13:30',
            'interview_location' => 'https://meet.google.com/abc-defg-hij',
        ])->assertSessionHas('success', 'Jadwal wawancara diperbarui dan email pemberitahuan berhasil dikirim ke kandidat.');
        Mail::assertSent(ApplicationStatusUpdated::class, 2);

        $this->actingAs($hrd)->put(route('hrd.applications.status', $application), ['status' => 'accepted'])->assertSessionHas('success');
        $this->actingAs($applicant)->get(route('applications.show', $application))
            ->assertSee('Diterima')
            ->assertSee('Selamat! Kamu diterima untuk posisi Frontend Engineer')
            ->assertDontSee('JADWAL WAWANCARA');
    }

    public function test_hrd_can_change_the_status_of_several_candidates_at_once(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::fake();
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $first = $this->makeJobApplication($vacancy, User::factory()->create(['peran' => 'applicant']));
        $second = $this->makeJobApplication($vacancy, User::factory()->create(['peran' => 'applicant']));
        $untouched = $this->makeJobApplication($vacancy, User::factory()->create(['peran' => 'applicant']));
        $hrd = User::factory()->create(['peran' => 'hrd']);

        $this->actingAs($hrd)->get(route('hrd.applications.index'))
            ->assertOk()
            ->assertSee('Ubah status terpilih')
            ->assertSee('data-bulk-status', false);

        // Interview needs a personal schedule, so it cannot be set in bulk.
        $this->actingAs($hrd)->post(route('hrd.applications.bulk-status'), [
            'application_ids' => [$first->id], 'bulk_status' => 'interview',
        ])->assertSessionHasErrors('bulk_status');

        $this->actingAs($hrd)->post(route('hrd.applications.bulk-status'), [
            'application_ids' => [$first->id, $second->id],
            'bulk_status' => 'rejected',
            'bulk_note' => 'Terima kasih sudah melamar.',
        ])->assertSessionHas('success', 'Status 2 kandidat diubah menjadi Belum lolos. Email pemberitahuan sudah dikirim.');

        $this->assertSame('rejected', $first->fresh()->status);
        $this->assertSame('rejected', $second->fresh()->status);
        $this->assertSame('new', $untouched->fresh()->status);
        Mail::assertSent(ApplicationStatusUpdated::class, 2);
        $this->assertDatabaseHas('riwayat_lamaran', ['id_lamaran' => $first->id, 'status_baru' => 'rejected', 'keterangan' => 'Terima kasih sudah melamar.']);
    }

    public function test_candidate_history_does_not_expose_internal_ai_screening_details(): void
    {
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $applicant = $this->createApplicant();
        $application = $this->makeJobApplication($vacancy, $applicant);
        ApplicationHistory::create([
            'id_lamaran' => $application->id,
            'id_pengguna' => User::factory()->create(['peran' => 'hrd'])->id,
            'jenis' => 'screening',
            'judul' => 'Analisis CV internal',
            'keterangan' => 'Catatan internal khusus tim HRD.',
        ]);

        $this->actingAs($applicant)->get(route('applications.show', $application))
            ->assertOk()
            ->assertSee('Lamaran berhasil dikirim')
            ->assertDontSee('Catatan internal khusus tim HRD');
    }

    public function test_hrd_can_create_and_close_a_job_vacancy(): void
    {
        $hrd = User::factory()->create(['peran' => 'hrd']);

        $this->actingAs($hrd)->post(route('hrd.vacancies.store'), [
            'title' => 'Product Analyst',
            'department' => 'Product',
            'location' => 'Jakarta',
            'employment_type' => 'Full-time',
            'workplace' => 'Hybrid',
            'description' => 'Menganalisis penggunaan produk.',
            'criteria' => [
                ['name' => 'Analisis data', 'weight' => 5],
                ['name' => '  ', 'weight' => 3], // empty rows are ignored
                ['name' => 'Komunikasi', 'weight' => 2],
            ],
            'closes_at' => now()->addDays(20)->toDateString(),
            'is_active' => '1',
        ])->assertSessionHas('success');

        $vacancy = Vacancy::where('judul', 'Product Analyst')->firstOrFail();
        $this->assertSame(
            [['nama_kriteria' => 'Analisis data', 'bobot' => 5, 'urutan' => 1], ['nama_kriteria' => 'Komunikasi', 'bobot' => 2, 'urutan' => 2]],
            $vacancy->kriteriaSeleksi->map->only(['nama_kriteria', 'bobot', 'urutan'])->all(),
        );

        $this->put(route('hrd.vacancies.close', $vacancy))->assertRedirect(route('hrd.vacancies.index'));
        $this->assertDatabaseHas('lowongan', ['id' => $vacancy->id, 'aktif' => false]);
        $this->assertDatabaseHas('lowongan', ['id' => $vacancy->id]);
    }

    public function test_gemini_analysis_records_explainable_criteria_and_history(): void
    {
        config(['services.gemini.api_key' => 'test-key']);
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $applicant = $this->createApplicant();
        $application = $this->makeJobApplication($vacancy, $applicant);
        $hrd = User::factory()->create(['peran' => 'hrd']);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => json_encode([
                            'score' => 82,
                            'recommendation' => 'Cocok untuk ditinjau',
                            'summary' => 'Pengalaman JavaScript tercantum di dalam CV.',
                            'criteria' => [[
                                'requirement' => 'Memahami responsive design',
                                'evidence' => 'Pernah membuat aplikasi responsive.',
                                'matched' => true,
                                'score' => 82,
                            ]],
                            'strengths' => ['Pengalaman antarmuka web'],
                            'gaps' => ['Pengalaman tidak dirinci'],
                            'experience' => [
                                'total_years' => 4.5,
                                // More relevant than total is impossible, so it is capped.
                                'relevant_years' => 6,
                                'required_years' => 3,
                                'explanation' => 'Dua posisi frontend sejak 2022.',
                                'roles' => [
                                    ['title' => 'Frontend Developer', 'period' => '2022 - sekarang', 'years' => 4.5, 'relevant' => true],
                                ],
                            ],
                        ]),
                    ]]],
                ]],
            ]),
        ]);

        $this->actingAs($hrd)->post(route('hrd.applications.analyze', $application))
            ->assertSessionHas('success');

        $application->refresh();
        $this->assertSame(82, $application->skor_ai);
        $this->assertSame(true, $application->hasil_analisis_ai['criteria'][0]['matched']);
        $this->assertEquals(['total_years' => 4.5, 'relevant_years' => 4.5, 'required_years' => 3, 'meets_requirement' => true],
            array_intersect_key($application->hasil_analisis_ai['experience'], array_flip(['total_years', 'relevant_years', 'required_years', 'meets_requirement'])));
        $this->get(route('hrd.applications.show', $application))
            ->assertOk()
            ->assertSee('4,5 tahun')
            ->assertSee('Min. 3 tahun')
            ->assertSee('Pengalaman relevan memenuhi syarat minimal')
            ->assertSee('Frontend Developer');
        $this->get(route('hrd.applications.index'))->assertSee('4,5 tahun pengalaman relevan')->assertDontSee('@else');
        $this->assertDatabaseHas('riwayat_lamaran', [
            'id_lamaran' => $application->id,
            'jenis' => 'screening',
        ]);

        Http::assertSent(fn (ClientRequest $request): bool => $request->hasHeader('x-goog-api-key', 'test-key')
            && data_get($request->data(), 'contents.0.parts.1.inlineData.mimeType') === 'application/pdf');
    }

    public function test_experience_years_are_counted_from_dates_and_score_has_a_plain_label(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 19));
        config(['services.gemini.api_key' => 'test-key']);
        $vacancy = $this->createVacancy('Account Executive', 'Sales');
        $application = $this->makeJobApplication($vacancy, $this->createApplicant());
        $hrd = User::factory()->create(['peran' => 'hrd']);
        $longRecommendation = 'Tidak direkomendasikan untuk melanjutkan ke tahap wawancara karena kandidat tidak memiliki pengalaman sebagai Account Executive di agensi.';

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => json_encode([
                'score' => 45,
                'recommendation' => $longRecommendation,
                'summary' => 'Pengalaman didominasi penjualan ritel.',
                'criteria' => [['requirement' => 'Memahami responsive design', 'evidence' => 'Bukti tidak ditemukan.', 'matched' => false, 'score' => 0]],
                'strengths' => [],
                'gaps' => ['Belum pernah menjadi Account Executive'],
                'experience' => [
                    // The model's own arithmetic is wrong on purpose: May 2020 - Nov 2026 is 79 months.
                    'total_years' => 3.5,
                    'relevant_years' => 0,
                    'required_years' => 1,
                    'explanation' => 'Pengalaman SPG tidak relevan.',
                    'roles' => [
                        ['title' => 'SPG', 'period' => 'Mei 2020 - sekarang', 'start' => '2020-05', 'end' => 'sekarang', 'years' => 3.5, 'relevant' => false],
                        // Overlaps the first job, so it must not be counted twice in the total.
                        ['title' => 'Sales Freelance', 'period' => '2022', 'start' => '2022-01', 'end' => '2022-12', 'years' => 1, 'relevant' => true],
                    ],
                ],
            ])]]]]]]),
        ]);

        $this->actingAs($hrd)->post(route('hrd.applications.analyze', $application))->assertSessionHas('success');

        $experience = $application->refresh()->hasil_analisis_ai['experience'];
        $this->assertEquals([6.6, 1, true, true], [$experience['total_years'], $experience['relevant_years'], $experience['meets_requirement'], $experience['computed']]);
        $this->assertSame($longRecommendation, $application->hasil_analisis_ai['recommendation']);

        $this->get(route('hrd.applications.show', $application))
            ->assertOk()
            ->assertSee('Cukup cocok')
            ->assertSee('Cara membaca skor')
            ->assertSee('6,6 tahun')
            ->assertSee('dihitung otomatis oleh sistem')
            ->assertSee('data-confirm-status', false)
            ->assertDontSee('MAIL_MAILER');
    }

    public function test_hrd_can_sort_candidates_by_cv_score(): void
    {
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $hrd = User::factory()->create(['peran' => 'hrd']);
        [$low, $high, $pending] = collect(range(1, 3))->map(fn () => $this->makeJobApplication($vacancy, User::factory()->create(['peran' => 'applicant'])))->all();
        $low->update(['skor_ai' => 30, 'nama_lengkap' => 'Kandidat Rendah']);
        $high->update(['skor_ai' => 90, 'nama_lengkap' => 'Kandidat Tinggi']);
        $pending->update(['nama_lengkap' => 'Kandidat Belum']);

        $this->actingAs($hrd)->get(route('hrd.applications.index', ['sort' => 'skor-tertinggi']))
            ->assertOk()
            ->assertSeeInOrder(['Kandidat Tinggi', 'Kandidat Rendah', 'Kandidat Belum']);
        $this->get(route('hrd.applications.index', ['sort' => 'skor-terendah']))
            ->assertSeeInOrder(['Kandidat Rendah', 'Kandidat Tinggi', 'Kandidat Belum']);
        $this->get(route('hrd.applications.index', ['sort' => 'acak']))->assertSessionHasErrors('sort');
    }

    public function test_new_application_cv_is_analyzed_automatically_without_making_the_applicant_wait(): void
    {
        config(['services.gemini.api_key' => 'test-key']);
        $this->fakeGemini(74);
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $applicant = $this->createApplicant();

        // Submitting returns at once; the AI has not run yet (this server cannot finish a response early).
        $this->actingAs($applicant)
            ->post(route('applications.store', $vacancy), [
                'phone' => '08123456789',
                'resume' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
                'ai_consent' => '1',
            ])
            ->assertRedirect();
        $application = JobApplication::firstOrFail();
        $this->assertNull($application->skor_ai);
        Http::assertNothingSent();

        // The status page starts the analysis in the background.
        $analyzeUrl = route('applications.analyze', $application);
        $this->get(route('applications.show', $application))->assertOk()->assertSee('data-start-analysis="'.$analyzeUrl.'"', false);
        $this->post($analyzeUrl)->assertNoContent();

        $this->assertSame(74, $application->fresh()->skor_ai);
        $this->assertDatabaseHas('riwayat_lamaran', [
            'id_lamaran' => $application->id,
            'jenis' => 'screening',
            'id_pengguna' => null,
        ]);

        // Only once: the page no longer asks, and asking again does not call the AI again.
        $this->get(route('applications.show', $application))->assertDontSee('data-start-analysis', false);
        Http::swap(new Factory);
        Http::fake();
        $this->post($analyzeUrl)->assertNoContent();
        Http::assertNothingSent();

        // Another applicant cannot start it.
        $other = User::factory()->create(['peran' => 'applicant', 'email' => 'lain@gmail.com']);
        $this->actingAs($other)->post($analyzeUrl)->assertNotFound();
    }

    public function test_failed_login_suggests_resetting_the_password_and_errors_are_in_indonesian(): void
    {
        $applicant = $this->createApplicant();

        $this->from(route('login'))->post(route('login.store'), ['email' => $applicant->email, 'password' => 'salah-ketik'])
            ->assertRedirect(route('login'))->assertSessionHas('show_reset_hint');
        $this->get(route('login'))
            ->assertSee('Lupa kata sandi?')
            ->assertSee(route('password.request', ['email' => $applicant->email]), false);
        $this->get(route('password.request', ['email' => $applicant->email]))->assertSee('value="'.$applicant->email.'"', false);

        $this->post(route('register.store'), [
            'name' => 'Dewi', 'email' => 'dewi@gmail.com', 'password' => 'password-aman', 'password_confirmation' => 'beda',
        ])->assertSessionHasErrors(['password' => 'Konfirmasi kata sandi tidak sama.']);
        $this->post(route('register.store'), ['name' => '', 'email' => 'dewi@gmail.com', 'password' => 'pendek', 'password_confirmation' => 'pendek'])
            ->assertSessionHasErrors(['name' => 'Nama wajib diisi.', 'password' => 'Kata sandi minimal 8 karakter.']);
    }

    public function test_signing_up_from_a_job_page_returns_there_after_verification(): void
    {
        Notification::fake();
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $jobPage = route('vacancies.show', $vacancy);

        $this->get($jobPage)->assertSee(route('register', ['redirect' => $jobPage]), false);
        $this->get(route('register', ['redirect' => $jobPage]))->assertOk();
        $this->post(route('register.store'), [
            'name' => 'Budi', 'email' => 'budi@gmail.com', 'password' => 'password-aman', 'password_confirmation' => 'password-aman',
        ])->assertRedirect(route('verification.notice'));

        $code = $this->sentVerificationCode(User::where('email', 'budi@gmail.com')->firstOrFail());
        $this->post(route('verification.verify'), ['code' => $code])->assertRedirect($jobPage);

        // A link to another site is ignored.
        $this->post(route('logout'));
        $this->get(route('register', ['redirect' => 'https://situs-lain.com/lowongan/x']))->assertOk();
        $this->assertNull(session('url.intended'));
    }

    public function test_hrd_can_analyze_all_pending_cvs_and_failures_are_recorded(): void
    {
        config(['services.gemini.api_key' => 'test-key']);
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $pending = $this->makeJobApplication($vacancy, $this->createApplicant());
        $hrd = User::factory()->create(['peran' => 'hrd']);

        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([], 500)]);
        $this->actingAs($hrd)->post(route('hrd.applications.analyze-pending'))->assertSessionHas('success');
        $this->assertNull($pending->fresh()->skor_ai);
        $this->assertDatabaseHas('riwayat_lamaran', [
            'id_lamaran' => $pending->id,
            'judul' => 'Analisis AI otomatis gagal',
        ]);

        $this->fakeGemini(68);
        $this->post(route('hrd.applications.analyze-pending'))->assertSessionHas('success');
        $this->assertSame(68, $pending->fresh()->skor_ai);

        $this->post(route('hrd.applications.analyze-pending'))
            ->assertSessionHas('success', 'Semua CV kandidat sudah dianalisis.');
    }

    public function test_gemini_analysis_reports_missing_configuration_and_never_fakes_a_score(): void
    {
        config(['services.gemini.api_key' => null]);
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $application = $this->makeJobApplication($vacancy, $this->createApplicant());
        $hrd = User::factory()->create(['peran' => 'hrd']);

        $this->actingAs($hrd)->post(route('hrd.applications.analyze', $application))
            ->assertSessionHasErrors('analysis');

        $this->assertNull($application->fresh()->skor_ai);
    }

    public function test_analysis_uses_the_active_prompt_from_the_database_and_records_its_version(): void
    {
        config(['services.gemini.api_key' => 'test-key']);
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $application = $this->makeJobApplication($vacancy, $this->createApplicant());
        $hrd = User::factory()->create(['peran' => 'hrd']);

        // Versions 1 and 2 come from the migrations (2 is active and scores per criterion); a newer active version takes over.
        $this->assertDatabaseHas('prompt_ai', ['versi' => 1, 'aktif' => false]);
        $this->assertDatabaseHas('prompt_ai', ['versi' => 2, 'aktif' => true]);
        $this->assertStringContainsString('Jangan menghitung skor total', PromptAi::active()->isi_prompt);
        $prompt = PromptAi::create([
            'versi' => 3,
            'model_ai' => 'model-uji',
            'isi_prompt' => 'Nilai CV untuk {posisi_dan_kriteria}. Kriteria: {daftar_kriteria}. Hari ini {tanggal_hari_ini}.',
            'aktif' => true,
        ]);
        $this->fakeGemini(77);

        $this->actingAs($hrd)->post(route('hrd.applications.analyze', $application))->assertSessionHas('success');

        $application->refresh();
        $this->assertSame($prompt->id, $application->id_prompt_ai);
        $this->assertSame(['id' => $prompt->id, 'versi' => 3, 'model_ai' => 'model-uji'], $application->hasil_analisis_ai['prompt']);
        Http::assertSent(function (ClientRequest $request) {
            $text = data_get($request->data(), 'contents.0.parts.0.text');

            return str_contains($request->url(), '/models/model-uji:generateContent')
                && str_starts_with($text, 'Nilai CV untuk {"posisi":"Frontend Engineer"')
                && str_contains($text, 'Kriteria: ["Memahami responsive design"]')
                && str_contains($text, 'Hari ini '.now()->toDateString())
                && ! str_contains($text, '{tanggal_hari_ini}');
        });
        $this->get(route('hrd.applications.show', $application))->assertSee('Dianalisis dengan prompt AI versi 3 (model-uji).');
    }

    private function fakeGemini(int $score): void
    {
        // Http::fake() stacks, so start from a fresh factory to replace earlier fakes.
        Http::swap(new Factory);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => json_encode([
                            'score' => $score,
                            'recommendation' => 'Cocok untuk ditinjau',
                            'summary' => 'Pengalaman JavaScript tercantum di dalam CV.',
                            'criteria' => [[
                                'requirement' => 'Memahami responsive design',
                                'evidence' => 'Pernah membuat aplikasi responsive.',
                                'matched' => true,
                                'score' => $score,
                            ]],
                            'strengths' => ['Pengalaman antarmuka web'],
                            'gaps' => ['Pengalaman tidak dirinci'],
                        ]),
                    ]]],
                ]],
            ]),
        ]);
    }

    private function createApplicant(): User
    {
        return User::factory()->create([
            'nama' => 'Ayu Pratama',
            'email' => 'ayu@example.com',
            'kata_sandi' => 'password',
            'peran' => 'applicant',
        ]);
    }

    public function test_applicants_filter_by_any_employment_type_and_workplace(): void
    {
        $this->createVacancy('Frontend Engineer', 'Engineering')->update(['sistem_kerja' => 'WFH']);
        $this->createVacancy('Store Crew', 'Operations')->update(['jenis_pekerjaan' => 'Part-time', 'sistem_kerja' => 'WFO']);

        $this->get(route('vacancies.index'))
            ->assertOk()
            ->assertSeeInOrder(['<option value="WFO"', '<option value="WFH"'], false)
            ->assertSee('<option value="Part-time"', false)
            ->assertSee('<option value="Remote"', false)
            ->assertDontSee('<option value="Internship"', false);

        $this->get(route('vacancies.index', ['employment_type' => 'Part-time', 'workplace' => 'WFO']))
            ->assertOk()
            ->assertSee('/lowongan/store-crew-operations', false)
            ->assertDontSee('/lowongan/frontend-engineer-engineering', false);
    }

    public function test_hrd_can_only_save_listed_employment_types_and_workplaces(): void
    {
        $hrd = User::factory()->create(['peran' => 'hrd']);
        $vacancy = [
            'title' => 'Store Crew',
            'department' => 'Operations',
            'location' => 'Jakarta',
            'employment_type' => 'Part-time',
            'workplace' => 'WFH',
            'description' => 'Melayani pelanggan.',
            'criteria' => [['name' => 'Ramah', 'weight' => 3]],
        ];

        $this->actingAs($hrd)->post(route('hrd.vacancies.store'), $vacancy)->assertSessionHas('success');
        $this->assertDatabaseHas('lowongan', ['judul' => 'Store Crew', 'jenis_pekerjaan' => 'Part-time', 'sistem_kerja' => 'WFH']);

        $this->post(route('hrd.vacancies.store'), [...$vacancy, 'title' => 'Lain', 'workplace' => 'Kadang-kadang'])
            ->assertSessionHasErrors('workplace');
    }

    public function test_hrd_can_open_and_save_the_vacancy_edit_form(): void
    {
        $this->actingAs(User::factory()->create(['peran' => 'hrd']));
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');

        $this->get(route('hrd.vacancies.create'))->assertOk()->assertSee('<option value="WFH"', false);
        $this->get(route('hrd.vacancies.edit', $vacancy))
            ->assertOk()
            ->assertSee('value="Frontend Engineer"', false)
            ->assertSee('<option value="Part-time"', false);

        $this->put(route('hrd.vacancies.update', $vacancy), [
            'title' => 'Senior Frontend Engineer',
            'department' => 'Engineering',
            'location' => 'Bandung',
            'employment_type' => 'Part-time',
            'workplace' => 'WFH',
            'description' => 'Memimpin pengembangan antarmuka.',
            'criteria' => [['name' => 'React', 'weight' => 4], ['name' => 'TypeScript', 'weight' => 2]],
            'is_active' => '1',
        ])->assertRedirect(route('hrd.vacancies.edit', $vacancy))->assertSessionHas('success');

        $this->assertDatabaseHas('lowongan', ['id' => $vacancy->id, 'judul' => 'Senior Frontend Engineer', 'lokasi' => 'Bandung', 'jenis_pekerjaan' => 'Part-time', 'sistem_kerja' => 'WFH']);
        // The old criterion is replaced, not kept next to the new ones.
        $this->assertSame(['React', 'TypeScript'], $vacancy->kriteriaSeleksi()->pluck('nama_kriteria')->all());
        $this->assertDatabaseHas('kriteria_seleksi', ['id_lowongan' => $vacancy->id, 'nama_kriteria' => 'React', 'bobot' => 4, 'urutan' => 1]);

        $this->put(route('hrd.vacancies.update', $vacancy), [
            'title' => 'Senior Frontend Engineer', 'department' => 'Engineering', 'location' => 'Bandung',
            'employment_type' => 'Part-time', 'workplace' => 'WFH', 'description' => 'Memimpin pengembangan antarmuka.',
            'criteria' => [['name' => '', 'weight' => 3]],
        ])->assertSessionHasErrors('criteria');
        $this->assertSame(2, $vacancy->kriteriaSeleksi()->count());
    }

    public function test_cv_score_is_the_weighted_average_of_the_criterion_scores(): void
    {
        config(['services.gemini.api_key' => 'test-key']);
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $vacancy->saveKriteria([
            ['nama_kriteria' => 'JavaScript', 'bobot' => 5],
            ['nama_kriteria' => 'Responsive design', 'bobot' => 3],
            ['nama_kriteria' => 'Git', 'bobot' => 2],
        ]);
        $application = $this->makeJobApplication($vacancy, $this->createApplicant());
        $hrd = User::factory()->create(['peran' => 'hrd']);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => json_encode([
                // An overall score from the model is ignored: the system calculates it.
                'score' => 99,
                'recommendation' => 'Pertimbangkan untuk wawancara',
                'summary' => 'Kuat di JavaScript.',
                'criteria' => [
                    ['requirement' => 'JS', 'evidence' => 'Tiga tahun React.', 'score' => 100],
                    ['requirement' => 'Responsive', 'evidence' => 'Sebagian.', 'score' => 50],
                    ['requirement' => 'Git', 'evidence' => 'Bukti tidak ditemukan.', 'score' => 0],
                ],
                'strengths' => [],
                'gaps' => [],
            ])]]]]]]),
        ]);

        $this->actingAs($hrd)->post(route('hrd.applications.analyze', $application))->assertSessionHas('success');

        // (100×5 + 50×3 + 0×2) ÷ (5 + 3 + 2) = 650 ÷ 10 = 65
        $application->refresh();
        $this->assertSame(65, $application->skor_ai);
        $this->assertSame('weighted_average', $application->hasil_analisis_ai['score_method']);
        $this->assertSame(['JavaScript', 'Responsive design', 'Git'], array_column($application->hasil_analisis_ai['criteria'], 'requirement'));
        $this->assertSame([true, true, false], array_column($application->hasil_analisis_ai['criteria'], 'matched'));
        Http::assertSent(fn (ClientRequest $request): bool => ! array_key_exists('score', data_get($request->data(), 'generationConfig.responseSchema.properties')));

        $this->get(route('hrd.applications.show', $application))
            ->assertOk()
            ->assertSee('Cara skor 65 dihitung')
            ->assertSee('650 ÷ 10 = 65');
    }

    public function test_hrd_can_change_the_score_categories(): void
    {
        $hrd = User::factory()->create(['peran' => 'hrd']);
        $application = $this->makeJobApplication($this->createVacancy('Frontend Engineer', 'Engineering'), $this->createApplicant());
        $application->update(['skor_ai' => 70]);

        $this->actingAs($hrd)->get(route('hrd.selection.index'))
            ->assertOk()
            ->assertSee('Memahami responsive design')
            ->assertSee('Σ (skor kriteria × bobot) ÷ Σ bobot');
        $this->get(route('hrd.applications.index'))->assertSee('Cukup cocok');

        $categories = [
            ['name' => 'Sangat cocok', 'min' => 65, 'advice' => 'Undang wawancara'],
            ['name' => 'Perlu ditinjau', 'min' => 40, 'advice' => 'Baca CV lebih teliti'],
            ['name' => 'Tidak cocok', 'advice' => 'Belum sesuai'],
        ];
        $this->put(route('hrd.selection.categories'), ['categories' => $categories])->assertSessionHas('success');

        $this->assertDatabaseHas('kategori_skor', ['urutan' => 1, 'nama_kategori' => 'Sangat cocok', 'skor_minimum' => 65]);
        $this->assertDatabaseHas('kategori_skor', ['urutan' => 3, 'skor_minimum' => 0]);
        $this->get(route('hrd.applications.index'))->assertSee('Sangat cocok');

        // The higher category must start above the middle one.
        $categories[1]['min'] = 70;
        $this->put(route('hrd.selection.categories'), ['categories' => $categories])->assertSessionHasErrors('categories.0.min');
    }

    public function test_applicant_can_check_and_update_profile_and_password(): void
    {
        $applicant = $this->createApplicant();
        $applicant->update(['kata_sandi' => 'password-lama']);
        $this->makeJobApplication($this->createVacancy('Frontend Engineer', 'Engineering'), $applicant);

        $this->actingAs($applicant)->get(route('profile.show'))
            ->assertOk()
            ->assertSee($applicant->email)
            ->assertSee('1 terkirim · 1 masih diproses');

        $this->put(route('profile.update'), ['name' => 'Ayu P.', 'phone' => 'bukan nomor'])->assertSessionHasErrors('phone');

        $this->put(route('profile.update'), [
            'name' => 'Ayu P.',
            'phone' => '+62 812-3456-789',
            'city' => 'Bandung',
            'portfolio_url' => 'https://example.com/ayu',
        ])->assertRedirect(route('profile.show'));
        $this->assertDatabaseHas('pengguna', ['id' => $applicant->id, 'nama' => 'Ayu P.', 'no_telepon' => '+62 812-3456-789', 'domisili' => 'Bandung', 'email' => $applicant->email]);

        $this->put(route('profile.update'), ['name' => 'Ayu P.', 'portfolio_url' => 'javascript:alert(1)'])->assertSessionHasErrors('portfolio_url');

        $this->put(route('profile.password'), ['current_password' => 'salah', 'password' => 'password-baru', 'password_confirmation' => 'password-baru'])
            ->assertSessionHasErrorsIn('password', 'current_password');
        $this->put(route('profile.password'), ['current_password' => 'password-lama', 'password' => 'password-baru', 'password_confirmation' => 'password-baru'])
            ->assertRedirect(route('profile.show'));
        $this->assertTrue(Hash::check('password-baru', $applicant->fresh()->kata_sandi));
    }

    public function test_profile_is_private_to_the_logged_in_applicant(): void
    {
        $this->get(route('profile.show'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['peran' => 'hrd']))->get(route('profile.show'))->assertForbidden();
    }

    public function test_pdf_cv_opens_in_the_browser_and_can_still_be_downloaded(): void
    {
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $applicant = $this->createApplicant();
        $application = $this->makeJobApplication($vacancy, $applicant);
        Storage::disk('local')->put($application->file_cv, "%PDF-1.4\n%contoh CV\n");

        $this->actingAs(User::factory()->create(['peran' => 'hrd']));
        $this->get(route('hrd.applications.show', $application))
            ->assertOk()
            ->assertSee('<iframe class="cv-preview"', false)
            ->assertSee('Lihat CV');

        $this->get(route('hrd.applications.resume', $application))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Content-Disposition', 'inline; filename=CV-ayu-pratama.pdf');

        $this->assertStringStartsWith('attachment', $this->get(route('hrd.applications.resume', [$application, 'unduh' => 1]))->headers->get('Content-Disposition'));

        // Other pages still refuse to be framed.
        $this->get(route('hrd.applications.show', $application))->assertHeader('X-Frame-Options', 'DENY');

        $this->actingAs($applicant)->get(route('applications.resume', $application))
            ->assertHeader('Content-Disposition', 'inline; filename=CV-ayu-pratama.pdf');
    }

    public function test_file_that_is_not_really_a_pdf_is_only_downloaded(): void
    {
        $application = $this->makeJobApplication($this->createVacancy('Frontend Engineer', 'Engineering'), $this->createApplicant());
        Storage::disk('local')->put($application->file_cv, '<html><script>alert(1)</script></html>');

        $this->actingAs(User::factory()->create(['peran' => 'hrd']));
        $this->get(route('hrd.applications.show', $application))->assertOk()->assertDontSee('<iframe class="cv-preview"', false);

        $response = $this->get(route('hrd.applications.resume', $application))->assertOk();
        $this->assertStringStartsWith('attachment', $response->headers->get('Content-Disposition'));
        $response->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_hrd_can_delete_vacancy_with_its_applications_and_cv_files(): void
    {
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $other = $this->createVacancy('People Associate', 'People & Culture');
        $application = $this->makeJobApplication($vacancy, $this->createApplicant());
        Storage::disk('local')->assertExists($application->file_cv);

        $this->actingAs(User::factory()->create(['peran' => 'applicant']))->delete(route('hrd.vacancies.destroy', $vacancy))->assertForbidden();

        $this->actingAs(User::factory()->create(['peran' => 'hrd']))
            ->get(route('hrd.vacancies.index'))
            ->assertSee('1 lamaran beserta CV kandidatnya ikut terhapus dan tidak bisa dikembalikan');

        $this->delete(route('hrd.vacancies.destroy', $vacancy))
            ->assertRedirect(route('hrd.vacancies.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($vacancy);
        $this->assertModelMissing($application);
        $this->assertDatabaseMissing('riwayat_lamaran', ['id_lamaran' => $application->id]);
        Storage::disk('local')->assertMissing($application->file_cv);
        $this->assertModelExists($other);
    }

    public function test_application_needs_ai_consent_and_a_valid_phone_number(): void
    {
        $vacancy = $this->createVacancy('Frontend Engineer', 'Engineering');
        $this->actingAs($this->createApplicant());

        $this->from(route('vacancies.show', $vacancy))->post(route('applications.store', $vacancy), [
            'phone' => 'bukan nomor',
            'resume' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors(['ai_consent', 'phone']);
        $this->assertDatabaseCount('lamaran', 0);

        $this->post(route('applications.store', $vacancy), [
            'phone' => '+62 812-3456-789',
            'resume' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
            'ai_consent' => '1',
        ])->assertRedirect();
        $this->assertNotNull(JobApplication::firstOrFail()->persetujuan_ai_pada);

        $this->get(route('privacy'))->assertOk()->assertSee('Analisis CV dengan AI (Google Gemini)');
    }

    public function test_interview_criteria_are_not_scored_and_unmet_mandatory_criteria_flag_the_candidate(): void
    {
        config(['services.gemini.api_key' => 'test-key']);
        $vacancy = $this->createVacancy('Account Executive', 'Sales');
        $vacancy->saveKriteria([
            ['nama_kriteria' => 'Pengalaman Account Executive minimal 1 tahun', 'bobot' => 5, 'dinilai_dari' => 'cv', 'syarat_wajib' => true],
            ['nama_kriteria' => 'Pendidikan Komunikasi', 'bobot' => 3, 'dinilai_dari' => 'cv', 'syarat_wajib' => false],
            ['nama_kriteria' => 'Active personality', 'bobot' => 3, 'dinilai_dari' => 'wawancara', 'syarat_wajib' => false],
        ]);
        $application = $this->makeJobApplication($vacancy, $this->createApplicant());

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => json_encode([
                'recommendation' => 'Perlu ditinjau',
                'summary' => 'Pendidikan sesuai, pengalaman AE belum terlihat.',
                'criteria' => [
                    ['requirement' => 'Pengalaman Account Executive minimal 1 tahun', 'evidence' => 'Hanya magang 3 bulan.', 'score' => 25],
                    ['requirement' => 'Pendidikan Komunikasi', 'evidence' => 'S1 Ilmu Komunikasi.', 'score' => 100],
                ],
                'strengths' => [],
                'gaps' => [],
            ])]]]]]]),
        ]);

        $this->actingAs(User::factory()->create(['peran' => 'hrd']))
            ->post(route('hrd.applications.analyze', $application))->assertSessionHas('success');

        $application->refresh();
        // (25 × 5 + 100 × 3) ÷ 8 = 53,1 → 53; the interview criterion is not part of the score.
        $this->assertSame(53, $application->skor_ai);
        $this->assertSame(['Pengalaman Account Executive minimal 1 tahun'], $application->hasil_analisis_ai['mandatory_unmet']);
        Http::assertSent(fn (ClientRequest $request): bool => ! str_contains((string) data_get($request->data(), 'contents.0.parts.0.text'), 'Active personality'));

        $this->get(route('hrd.applications.show', $application))->assertOk()
            ->assertSee('Tidak memenuhi syarat wajib')
            ->assertSee('Dinilai saat wawancara');
        $this->get(route('hrd.applications.index'))->assertSee('Tidak memenuhi syarat wajib');
        $this->get(route('hrd.selection.index'))->assertOk()->assertSee('Tidak masuk skor CV');
    }

    public function test_evidence_label_follows_the_score_rule_also_for_older_analyses(): void
    {
        $application = $this->makeJobApplication($this->createVacancy('Account Executive', 'Sales'), $this->createApplicant());
        $application->update(['skor_ai' => 40, 'hasil_analisis_ai' => [
            'summary' => 'Analisis lama.',
            'criteria' => [['requirement' => 'Mampu berkomunikasi lintas tim', 'evidence' => 'Kerja tim di organisasi.', 'matched' => true, 'score' => 40]],
            'strengths' => [],
            'gaps' => [],
        ]]);

        $this->actingAs(User::factory()->create(['peran' => 'hrd']))
            ->get(route('hrd.applications.show', $application))->assertOk()
            ->assertSee('Bukti belum ditemukan')
            ->assertDontSee('Bukti kecocokan ditemukan');
    }

    public function test_hrd_can_keep_an_internal_note_that_the_candidate_never_sees(): void
    {
        $applicant = $this->createApplicant();
        $application = $this->makeJobApplication($this->createVacancy('Frontend Engineer', 'Engineering'), $applicant);

        $this->actingAs(User::factory()->create(['peran' => 'hrd']))
            ->put(route('hrd.applications.note', $application), ['internal_note' => 'Komunikasi baik, ekspektasi gaji sesuai.'])
            ->assertSessionHas('success');
        $this->assertSame('Komunikasi baik, ekspektasi gaji sesuai.', $application->fresh()->catatan_hrd);
        $this->get(route('hrd.dashboard'))->assertOk()->assertSee('Perlu ditinjau')->assertSee($application->nama_lengkap);

        $this->actingAs($applicant)->get(route('applications.show', $application))->assertOk()->assertDontSee('Komunikasi baik');
    }

    public function test_vacancy_cards_state_salary_and_closing_date_and_closed_vacancies_stay_readable(): void
    {
        $open = $this->createVacancy('Account Executive', 'Sales');
        $open->update(['tanggal_tutup' => today()->addDays(10)]);
        $closed = $this->createVacancy('Store Crew', 'Operations');
        $closed->update(['tanggal_tutup' => today()->subDay()]);

        $this->get(route('vacancies.index'))->assertOk()
            ->assertSee('Gaji dirahasiakan')
            ->assertSee('Tutup '.today()->addDays(10)->translatedFormat('j M Y'))
            ->assertDontSee('Store Crew');

        $this->get(route('vacancies.show', $open))->assertOk()
            ->assertSee('Batas lamaran')
            ->assertSee('Masuk untuk melamar')
            ->assertDontSee('Lengkapi data di bawah ini');

        $this->get(route('vacancies.show', $closed))->assertOk()
            ->assertSee('Lowongan sudah ditutup')
            ->assertDontSee('Masuk untuk melamar');

        $this->actingAs($this->createApplicant())->post(route('applications.store', $closed), [
            'phone' => '081234567890',
            'resume' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
            'ai_consent' => '1',
        ])->assertNotFound();
    }

    private function createVacancy(string $title, string $department, bool $isActive = true): Vacancy
    {
        $vacancy = Vacancy::create([
            'judul' => $title,
            'slug' => str($title)->slug().'-'.str($department)->slug(),
            'departemen' => $department,
            'lokasi' => 'Jakarta',
            'jenis_pekerjaan' => 'Full-time',
            'sistem_kerja' => 'Hybrid',
            'deskripsi' => 'Membangun pengalaman digital.',
            'aktif' => $isActive,
        ]);
        $vacancy->saveKriteria([['nama_kriteria' => 'Memahami responsive design', 'bobot' => 3]]);

        return $vacancy;
    }

    private function makeJobApplication(Vacancy $vacancy, User $applicant): JobApplication
    {
        $resumePath = UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf')->store('resumes');

        $application = JobApplication::create([
            'id_lowongan' => $vacancy->id,
            'id_pengguna' => $applicant->id,
            'nama_lengkap' => $applicant->nama,
            'email' => $applicant->email,
            'no_telepon' => '08123456789',
            'file_cv' => $resumePath,
            'status' => 'new',
        ]);

        ApplicationHistory::create([
            'id_lamaran' => $application->id,
            'jenis' => 'status',
            'status_baru' => 'new',
            'judul' => 'Lamaran berhasil dikirim',
        ]);

        return $application;
    }
}
