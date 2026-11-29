<?php

namespace Tests\Feature;

use App\Models\Passkey;
use App\Models\User;
use App\Support\Passkeys;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use OpenSSLAsymmetricKey;
use Tests\TestCase;

/**
 * Passkeys: Das "Gerät" wird hier mit einem OpenSSL-Schlüsselpaar nachgestellt
 * – es baut authenticatorData und clientDataJSON so, wie ein Browser sie
 * liefert, und unterschreibt wie ein echter Authenticator (ES256).
 */
class PasskeyTest extends TestCase
{
    use RefreshDatabase;

    private const HERKUNFT = 'https://intranet.test';

    private OpenSSLAsymmetricKey $schluessel;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        config(['app.url' => self::HERKUNFT]);

        // Fester Testschlüssel (P-256): openssl_pkey_new() braucht unter
        // Windows eine openssl.cnf und scheitert sonst still.
        $this->schluessel = openssl_pkey_get_private(self::TESTSCHLUESSEL);
    }

    private const TESTSCHLUESSEL = <<<'PEM'
        -----BEGIN PRIVATE KEY-----
        MIGHAgEAMBMGByqGSM49AgEGCCqGSM49AwEHBG0wawIBAQQgrUwoeuGBqVZRUMLQ
        W88hCw/KX3WTfReBryZEn5OaP0uhRANCAAT29lsAGNccp6v8gvkTQSbHZL5FtxU+
        tCPwLhUJ0osqivfYsw//SNdbNAQu7nMtejSZTHWwwW4IkXP79Os8a1ur
        -----END PRIVATE KEY-----
        PEM;

    private static function b64(string $binaer): string
    {
        return rtrim(strtr(base64_encode($binaer), '+/', '-_'), '=');
    }

    private function pem(): string
    {
        return openssl_pkey_get_details($this->schluessel)['key'];
    }

    private function spki(): string
    {
        return base64_decode(preg_replace('/-----[^-]+-----|\s/', '', $this->pem()));
    }

    private function authData(int $flags = 0x05, int $zaehler = 0, ?string $credentialId = null): string
    {
        $daten = hash('sha256', 'intranet.test', true).chr($flags).pack('N', $zaehler);

        if ($credentialId !== null) {
            $daten .= str_repeat("\x11", 16).pack('n', strlen($credentialId)).$credentialId;
        }

        return $daten;
    }

    private function clientData(string $typ, string $challenge, string $herkunft = self::HERKUNFT): string
    {
        return json_encode(['type' => $typ, 'challenge' => $challenge, 'origin' => $herkunft]);
    }

    private function passkeyFuer(User $user, string $credentialId = 'geraet-1', int $zaehler = 0): Passkey
    {
        $passkey = new Passkey([
            'name' => 'Testgerät',
            'credential_id' => self::b64($credentialId),
            'public_key' => $this->pem(),
            'sign_count' => $zaehler,
        ]);
        $passkey->user()->associate($user);
        $passkey->save();

        return $passkey;
    }

    /** Eine Anmelde-Antwort bauen, wie navigator.credentials.get() sie liefert. */
    private function anmeldeAntwort(string $challenge, array $abweichend = []): array
    {
        $o = $abweichend + [
            'credentialId' => 'geraet-1',
            'flags' => 0x05,
            'zaehler' => 0,
            'herkunft' => self::HERKUNFT,
            'userHandle' => null,
        ];

        $authData = $this->authData($o['flags'], $o['zaehler']);
        $clientData = $this->clientData('webauthn.get', $challenge, $o['herkunft']);
        openssl_sign($authData.hash('sha256', $clientData, true), $signatur, $this->schluessel, OPENSSL_ALGO_SHA256);

        return [
            'id' => self::b64($o['credentialId']),
            'clientDataJSON' => self::b64($clientData),
            'authenticatorData' => self::b64($authData),
            'signature' => self::b64($signatur),
            'userHandle' => $o['userHandle'],
        ];
    }

    private function challengeHolen(): string
    {
        return $this->postJson('/auth/passkey/optionen')
            ->assertOk()
            ->assertJsonPath('rpId', 'intranet.test')
            ->json('challenge');
    }

    public function test_anmeldung_mit_passkey_ueberspringt_die_zwei_faktor_abfrage(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['two_factor_enabled' => true])->save();
        $this->passkeyFuer($user);

        $this->postJson('/auth/passkey', [
            'antwort' => $this->anmeldeAntwort($this->challengeHolen(), ['userHandle' => self::b64((string) $user->id)]),
        ])->assertOk()->assertJsonPath('weiter', url('/dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->get('/dashboard')->assertOk();
        $this->assertNotNull($user->passkeys()->first()->zuletzt_benutzt_am);
        $this->assertDatabaseHas('audit_log', ['aktion' => 'anmeldung', 'beschreibung' => 'Mit Passkey.']);
    }

    /** Cookies der Passkey-Anmeldung so mitgeben, wie der Browser sie zurückschickt. */
    private function mitCookies(\Illuminate\Testing\TestResponse $antwort): array
    {
        $namen = ['intranet_anmeldeweg', 'intranet_letzte_aktion', auth()->guard('web')->getRecallerName()];
        $cookies = [];

        foreach ($namen as $name) {
            $cookies[$name] = $antwort->getCookie($name)?->getValue();
        }

        return array_filter($cookies);
    }

    private function neueSitzung(): void
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();
    }

    public function test_passkey_anmeldung_haelt_bei_aktivitaet_und_endet_nach_24_stunden_leerlauf(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['two_factor_enabled' => true])->save();
        $this->passkeyFuer($user);

        $antwort = $this->postJson('/auth/passkey', [
            'antwort' => $this->anmeldeAntwort($this->challengeHolen(), ['userHandle' => self::b64((string) $user->id)]),
        ])->assertOk();
        $cookies = $this->mitCookies($antwort);
        $this->assertCount(3, $cookies); // immer angemeldet bleiben, auch ohne Haken

        // 23 h später, Sitzung längst abgelaufen: Rückkehr per Dauer-Cookie, ohne Code.
        $this->travel(23)->hours();
        $this->neueSitzung();
        $antwort = $this->withCookies($cookies)->get('/dashboard')->assertOk();
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull(session('auth.password_confirmed_at')); // sensible Bereiche fragen nicht
        $cookies = array_merge($cookies, $this->mitCookies($antwort));

        // Wieder 23 h: die Aktion von eben zählt, also weiter angemeldet.
        $this->travel(23)->hours();
        $this->neueSitzung();
        $this->withCookies($cookies)->get('/dashboard')->assertOk();

        // 25 h ohne Aktion: zurück zur Anmeldung.
        $this->travel(25)->hours();
        $this->neueSitzung();
        $this->withCookies($cookies)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_passkey_anmeldung_endet_spaetestens_nach_90_tagen(): void
    {
        $user = User::factory()->create();
        $this->passkeyFuer($user);

        $antwort = $this->postJson('/auth/passkey', [
            'antwort' => $this->anmeldeAntwort($this->challengeHolen(), ['userHandle' => self::b64((string) $user->id)]),
        ])->assertOk();
        $cookies = $this->mitCookies($antwort);

        for ($tag = 1; $tag <= 90; $tag++) {
            $this->travel(1)->days();
            $this->neueSitzung();
            $antwort = $this->withCookies($cookies)->get('/dashboard')->assertOk();
            $cookies = array_merge($cookies, $this->mitCookies($antwort));
        }

        $this->travel(2)->hours(); // kurz nach Tag 90, Leerlauf nur 2 h
        $this->neueSitzung();
        $this->withCookies($cookies)->get('/dashboard')->assertRedirect('/login');
    }

    public function test_geschuetzter_bereich_bietet_den_passkey_an(): void
    {
        $user = User::factory()->create();
        $this->passkeyFuer($user);

        $this->actingAs($user)->get('/confirm-password')->assertOk()
            ->assertSee('Mit Passkey bestätigen')->assertSee('Passwort eingeben');

        // Ohne Passkey bleibt es beim Passwort.
        $this->actingAs(User::factory()->create())->get('/confirm-password')->assertOk()
            ->assertDontSee('Mit Passkey bestätigen');
    }

    public function test_geschuetzter_bereich_laesst_sich_mit_passkey_bestaetigen(): void
    {
        $user = User::factory()->create();
        $this->passkeyFuer($user);
        $this->actingAs($user);

        $challenge = $this->postJson('/confirm-password/passkey/optionen')->assertOk()->json('challenge');

        $this->postJson('/confirm-password/passkey', ['antwort' => $this->anmeldeAntwort($challenge)])
            ->assertOk()->assertJsonStructure(['weiter']);

        $this->assertIsInt(session('auth.password_confirmed_at'));
    }

    public function test_fremder_passkey_bestaetigt_nichts(): void
    {
        $fremder = User::factory()->create();
        $this->passkeyFuer($fremder);
        $ich = User::factory()->create();
        $this->actingAs($ich);

        $challenge = $this->postJson('/confirm-password/passkey/optionen')->assertOk()->json('challenge');

        $this->postJson('/confirm-password/passkey', ['antwort' => $this->anmeldeAntwort($challenge)])
            ->assertStatus(422);

        $this->assertNull(session('auth.password_confirmed_at'));
    }

    public function test_falsche_unterschrift_wird_abgewiesen(): void
    {
        $this->passkeyFuer(User::factory()->create());

        $antwort = $this->anmeldeAntwort($this->challengeHolen());
        $antwort['signature'] = self::b64(str_repeat("\0", 70));

        $this->postJson('/auth/passkey', ['antwort' => $antwort])->assertStatus(422);
        $this->assertGuest();
    }

    public function test_challenge_gilt_nur_einmal(): void
    {
        $this->passkeyFuer(User::factory()->create());

        $antwort = $this->anmeldeAntwort($this->challengeHolen());

        $this->postJson('/auth/passkey', ['antwort' => $antwort])->assertOk();
        auth()->logout();

        $this->postJson('/auth/passkey', ['antwort' => $antwort])->assertStatus(422);
    }

    public function test_fremde_herkunft_wird_abgewiesen(): void
    {
        $this->passkeyFuer(User::factory()->create());

        $this->postJson('/auth/passkey', [
            'antwort' => $this->anmeldeAntwort($this->challengeHolen(), ['herkunft' => 'https://boese.example']),
        ])->assertStatus(422);

        $this->assertGuest();
    }

    public function test_ohne_gesicht_finger_oder_pin_wird_abgewiesen(): void
    {
        $this->passkeyFuer(User::factory()->create());

        $this->postJson('/auth/passkey', [
            'antwort' => $this->anmeldeAntwort($this->challengeHolen(), ['flags' => 0x01]),
        ])->assertStatus(422);

        $this->assertGuest();
    }

    public function test_zurueckspringender_zaehler_wird_abgewiesen(): void
    {
        $this->passkeyFuer(User::factory()->create(), zaehler: 10);

        $this->postJson('/auth/passkey', [
            'antwort' => $this->anmeldeAntwort($this->challengeHolen(), ['zaehler' => 10]),
        ])->assertStatus(422);

        $this->postJson('/auth/passkey', [
            'antwort' => $this->anmeldeAntwort($this->challengeHolen(), ['zaehler' => 11]),
        ])->assertOk();
    }

    public function test_gesperrtes_konto_kommt_auch_mit_passkey_nicht_herein(): void
    {
        $user = User::factory()->create();
        $user->sperren('Test');
        $this->passkeyFuer($user);

        $this->postJson('/auth/passkey', [
            'antwort' => $this->anmeldeAntwort($this->challengeHolen()),
        ])->assertStatus(422)->assertJsonPath('meldung', trans('auth.gesperrt'));

        $this->assertGuest();
    }

    public function test_passkey_anlegen_verlangt_das_passwort(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/profile/passkeys/optionen', ['password' => 'falsch'])
            ->assertStatus(422)->assertJsonPath('meldung', 'Das Passwort stimmt nicht.');
    }

    public function test_passkey_anlegen_und_danach_damit_anmelden(): void
    {
        $user = User::factory()->create();

        $optionen = $this->actingAs($user)
            ->postJson('/profile/passkeys/optionen', ['password' => 'password'])
            ->assertOk()
            ->assertJsonPath('rp.id', 'intranet.test')
            ->assertJsonPath('authenticatorSelection.userVerification', 'required')
            ->json();

        $credentialId = random_bytes(16);

        $this->postJson('/profile/passkeys', [
            'name' => 'iPhone',
            'antwort' => [
                'id' => self::b64($credentialId),
                'clientDataJSON' => self::b64($this->clientData('webauthn.create', $optionen['challenge'])),
                'authenticatorData' => self::b64($this->authData(0x45, 0, $credentialId)),
                'publicKey' => self::b64($this->spki()),
                'publicKeyAlgorithm' => -7,
            ],
        ])->assertOk();

        $passkey = $user->passkeys()->sole();
        $this->assertSame('iPhone', $passkey->name);
        $this->assertSame(self::b64($credentialId), $passkey->credential_id);
        $this->assertDatabaseHas('audit_log', ['aktion' => 'passkey.angelegt']);

        // Derselbe Schlüssel taugt jetzt zur Anmeldung.
        auth()->logout();
        $this->postJson('/auth/passkey', [
            'antwort' => $this->anmeldeAntwort($this->challengeHolen(), ['credentialId' => $credentialId]),
        ])->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_fremden_passkey_kann_niemand_entfernen(): void
    {
        $passkey = $this->passkeyFuer(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->delete('/profile/passkeys/'.$passkey->id)
            ->assertNotFound();

        $this->assertModelExists($passkey);
    }

    public function test_eigenen_passkey_entfernen(): void
    {
        $user = User::factory()->create();
        $passkey = $this->passkeyFuer($user);

        $this->actingAs($user)->delete('/profile/passkeys/'.$passkey->id)
            ->assertRedirect(route('profile.edit').'#passkeys');

        $this->assertModelMissing($passkey);
    }

    public function test_nach_passwort_anmeldung_wird_einmal_nachgefragt(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/dashboard');

        $this->get('/dashboard')->assertSee('Auf diesem Gerät ohne Passwort anmelden?');
        $this->get('/dashboard')->assertDontSee('Auf diesem Gerät ohne Passwort anmelden?');
    }

    public function test_direkt_nach_der_anmeldung_ist_kein_zweites_passwort_noetig(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->postJson('/profile/passkeys/optionen')->assertOk();

        $this->travel(20)->minutes();
        $this->postJson('/profile/passkeys/optionen')->assertStatus(422);
    }

    public function test_nicht_mehr_fragen_blendet_das_angebot_dauerhaft_aus(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->postJson('/profile/passkeys/angebot-aus')->assertOk();
        $this->assertNotNull($user->fresh()->passkey_angebot_aus_am);

        auth()->logout();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/dashboard')->assertDontSee('Auf diesem Gerät ohne Passwort anmelden?');

        // Im Profil geht es weiterhin.
        $this->get('/profile')->assertSee('Passkey auf diesem Gerät anlegen');
    }

    public function test_auch_mit_passkey_auf_anderem_geraet_wird_gefragt(): void
    {
        $user = User::factory()->create();
        $this->passkeyFuer($user);

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/dashboard')->assertSee('Auf diesem Gerät ohne Passwort anmelden?');
    }

    public function test_spaeter_laesst_eine_woche_in_ruhe(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->postJson('/profile/passkeys/angebot-spaeter')->assertOk();

        auth()->logout();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/dashboard')->assertDontSee('Auf diesem Gerät ohne Passwort anmelden?');

        auth()->logout();
        $this->travel(8)->days();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/dashboard')->assertSee('Auf diesem Gerät ohne Passwort anmelden?');
    }

    public function test_passkey_anmeldung_merkt_das_geraet(): void
    {
        $user = User::factory()->create();
        $this->passkeyFuer($user);

        $this->postJson('/auth/passkey', ['antwort' => $this->anmeldeAntwort($this->challengeHolen())])
            ->assertOk()
            ->assertCookie(Passkeys::COOKIE, $user->email);
    }

    public function test_bekanntes_geraet_bietet_passkey_direkt_an_und_fragt_nicht(): void
    {
        $user = User::factory()->create();
        $this->passkeyFuer($user);

        $this->withCookie(Passkeys::COOKIE, $user->email)->get('/login')
            ->assertSee('passkey-gemerkt-knopf', false)
            ->assertSee($user->email)
            ->assertSee('Mit E-Mail und Passwort anmelden');

        $this->withCookie(Passkeys::COOKIE, $user->email)
            ->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->withCookie(Passkeys::COOKIE, $user->email)
            ->get('/dashboard')->assertDontSee('Auf diesem Gerät ohne Passwort anmelden?');
    }

    public function test_unpassender_passkey_fuehrt_zum_ersatz_angebot(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['passkey_angebot_aus_am' => now()])->save();
        $this->passkeyFuer($user, 'alt');

        // Gerät bietet einen Passkey an, den es hier nicht (mehr) gibt.
        $this->postJson('/auth/passkey', [
            'antwort' => $this->anmeldeAntwort($this->challengeHolen(), ['credentialId' => 'geloescht']),
        ])->assertStatus(422)->assertJsonPath('passt_nicht', true);

        // Trotz "Nicht mehr fragen": Er wollte ja einen Passkey nutzen.
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/dashboard')
            ->assertSee('Neuen Passkey für dieses Gerät anlegen?')
            ->assertSee('Ersetzen');
    }

    public function test_ersetzen_entfernt_die_alten_passkeys(): void
    {
        $user = User::factory()->create();
        $this->passkeyFuer($user, 'alt');

        $optionen = $this->actingAs($user)
            ->postJson('/profile/passkeys/optionen', ['password' => 'password'])->json();
        $credentialId = random_bytes(16);

        $this->postJson('/profile/passkeys', [
            'ersetzen' => true,
            'antwort' => [
                'id' => self::b64($credentialId),
                'clientDataJSON' => self::b64($this->clientData('webauthn.create', $optionen['challenge'])),
                'authenticatorData' => self::b64($this->authData(0x45, 0, $credentialId)),
                'publicKey' => self::b64($this->spki()),
                'publicKeyAlgorithm' => -7,
            ],
        ])->assertOk()->assertCookie(Passkeys::COOKIE, $user->email);

        $this->assertSame([self::b64($credentialId)], $user->passkeys()->pluck('credential_id')->all());
    }

    public function test_pruefen_meldet_nur_adressen_mit_passkey(): void
    {
        $mit = User::factory()->create(['email' => 'Mit@Example.test']);
        $this->passkeyFuer($mit);
        $ohne = User::factory()->create();
        $gesperrt = User::factory()->create();
        $gesperrt->sperren('Test');
        $this->passkeyFuer($gesperrt, 'geraet-2');

        $this->postJson('/auth/passkey/pruefen', ['email' => 'mit@example.test'])->assertJsonPath('passkey', true);
        $this->postJson('/auth/passkey/pruefen', ['email' => $ohne->email])->assertJsonPath('passkey', false);
        $this->postJson('/auth/passkey/pruefen', ['email' => $gesperrt->email])->assertJsonPath('passkey', false);
        $this->postJson('/auth/passkey/pruefen', ['email' => 'gibts@nicht.test'])->assertJsonPath('passkey', false);
    }

    public function test_mit_adresse_nur_deren_passkeys(): void
    {
        $anna = User::factory()->create();
        $this->passkeyFuer($anna, 'anna');
        $bernd = User::factory()->create();
        $this->passkeyFuer($bernd, 'bernd');

        $challenge = $this->postJson('/auth/passkey/optionen', ['email' => $anna->email])
            ->assertOk()
            ->assertJsonPath('allowCredentials.0.id', self::b64('anna'))
            ->assertJsonCount(1, 'allowCredentials')
            ->json('challenge');

        // Berndts Passkey passt nicht zur eingegebenen Adresse von Anna.
        $this->postJson('/auth/passkey', [
            'antwort' => $this->anmeldeAntwort($challenge, ['credentialId' => 'bernd']),
        ])->assertStatus(422);
        $this->assertGuest();

        $this->postJson('/auth/passkey/optionen', ['email' => 'niemand@nicht.test'])->assertStatus(422);
    }

    public function test_anmeldeseite_und_profil_zeigen_passkeys(): void
    {
        $this->get('/login')->assertOk()->assertSee('Mit Passkey anmelden')->assertSee('username webauthn', false);

        $this->actingAs(User::factory()->create())->get('/profile')->assertOk()->assertSee('Passkey auf diesem Gerät anlegen');
    }
}
