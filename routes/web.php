<?php

use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\EinladungController;
use App\Http\Controllers\Admin\FooterController;
use App\Http\Controllers\Admin\LogController;
use App\Http\Controllers\Admin\MailAbsenderController;
use App\Http\Controllers\Admin\MailKontoController;
use App\Http\Controllers\Admin\MailOutboxController;
use App\Http\Controllers\Admin\MailVorlageController;
use App\Http\Controllers\Admin\MicrosoftSsoController;
use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SeoController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\PasskeyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SeiteController;
use App\Http\Controllers\TwoFactorController;
use Illuminate\Support\Facades\Route;

// The intranet has no public landing page: send visitors straight to the
// dashboard (which redirects to the login screen when not signed in).
Route::get('/', fn () => redirect()->route('dashboard'));

// Eigene Seiten aus dem Footer (Impressum, Datenschutz …) – ohne Anmeldung erreichbar.
Route::get('/seite/{slug}', [SeiteController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('seiten.show');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    // Zwei-Faktor-Abfrage nach dem Passwort-Login.
    Route::get('/two-factor', [TwoFactorChallengeController::class, 'show'])->name('two-factor.challenge');
    Route::post('/two-factor', [TwoFactorChallengeController::class, 'verify'])
        ->middleware('throttle:10,1')->name('two-factor.verify');
    Route::post('/two-factor/resend', [TwoFactorChallengeController::class, 'resend'])
        ->middleware('throttle:5,1')->name('two-factor.resend');
    Route::post('/two-factor/per-mail', [TwoFactorChallengeController::class, 'perMail'])->name('two-factor.per-mail');
    Route::post('/two-factor/per-app', [TwoFactorChallengeController::class, 'perApp'])->name('two-factor.per-app');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::patch('/profile/darstellung', [ProfileController::class, 'darstellung'])->name('profile.darstellung');
    Route::post('/profile/bild', [ProfileController::class, 'profilbild'])->name('profile.profilbild');
    Route::get('/profile/email/bestaetigen/{token}', [ProfileController::class, 'emailBestaetigen'])
        ->middleware('throttle:10,1')->name('profile.email.bestaetigen');
    Route::delete('/profile/email', [ProfileController::class, 'emailAbbrechen'])->name('profile.email.abbrechen');
    Route::get('/profilbild/{user}', [ProfileController::class, 'profilbildZeigen'])->name('profilbild');

    // 2FA-Verwaltung im eigenen Profil (Opt-in + TOTP).
    Route::post('/profile/two-factor/enable', [TwoFactorController::class, 'enable'])->name('profile.two-factor.enable');
    Route::delete('/profile/two-factor', [TwoFactorController::class, 'disable'])->name('profile.two-factor.disable');
    Route::post('/profile/two-factor', [TwoFactorController::class, 'setup'])->name('profile.two-factor.setup');
    Route::post('/profile/two-factor/confirm', [TwoFactorController::class, 'confirm'])->name('profile.two-factor.confirm');
    Route::patch('/profile/two-factor/app', [TwoFactorController::class, 'updateApp'])->name('profile.two-factor.app');
    Route::get('/profile/two-factor/cancel', [TwoFactorController::class, 'cancel'])->name('profile.two-factor.cancel');
    Route::delete('/profile/two-factor/totp', [TwoFactorController::class, 'removeTotp'])->name('profile.two-factor.remove-totp');

    // Passkeys (Face ID, Windows Hello, Sicherheitsschlüssel) im eigenen Profil.
    Route::post('/profile/passkeys/optionen', [PasskeyController::class, 'optionen'])
        ->middleware('throttle:10,1')->name('profile.passkeys.optionen');
    Route::post('/profile/passkeys', [PasskeyController::class, 'speichern'])->name('profile.passkeys.speichern');
    Route::post('/profile/passkeys/angebot-spaeter', [PasskeyController::class, 'angebotSpaeter'])->name('profile.passkeys.angebot-spaeter');
    Route::post('/profile/passkeys/angebot-aus',[PasskeyController::class, 'angebotAus'])->name('profile.passkeys.angebot-aus');
    Route::delete('/profile/passkeys/{passkey}', [PasskeyController::class, 'entfernen'])->name('profile.passkeys.entfernen');

    // Admin panel: arrange the module navigation.
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        // Systemeinstellungen: Erscheinungsbild (erster Reiter) und Mailversand (Stundenlimit).
        Route::get('einstellungen', [SettingController::class, 'index'])->name('settings.index');
        Route::put('einstellungen', [SettingController::class, 'update'])->name('settings.update');
        Route::get('einstellungen/mailversand', [SettingController::class, 'mailversand'])->name('settings.mailversand');
        Route::put('einstellungen/mailversand', [SettingController::class, 'mailversandSpeichern'])->name('settings.mailversand.update');
        // Footer: Links (extern oder eigene Seite mit HTML-Inhalt).
        Route::resource('footer', FooterController::class)->except('show');
        Route::post('footer/{footer}/verschieben', [FooterController::class, 'verschieben'])->name('footer.verschieben');

        // Systemlog im Browser (Fehlersuche ohne SSH ins Logfile).
        Route::get('logs', [LogController::class, 'index'])->name('logs.index');

        // Audit-Log: wer hat wann was getan (Anmeldungen, Verwaltungsaktionen, Module).
        Route::get('audit', [AuditController::class, 'index'])->name('audit.index');

        // Anmeldung mit dem Microsoft-Konto: Zustand, Einrichtungshilfe und
        // das Protokoll aller Anmeldeversuche.
        Route::get('microsoft-sso', [MicrosoftSsoController::class, 'index'])->name('microsoft.index');

        Route::get('/modules', [ModuleController::class, 'index'])->name('modules.index');
        Route::post('/modules/reorder', [ModuleController::class, 'reorder'])->name('modules.reorder');
        Route::post('/modules/{module}/toggle', [ModuleController::class, 'toggle'])->name('modules.toggle');
        Route::post('/modules/{module}/menu/reorder', [ModuleController::class, 'reorderItems'])->name('modules.menu.reorder');
        Route::put('/modules/{module}/visibility', [ModuleController::class, 'visibility'])->name('modules.visibility');
        Route::delete('/modules/{module}', [ModuleController::class, 'destroy'])->name('modules.destroy');

        // Rollen-Verwaltung (CRUD). {role} bindet automatisch über role_id.
        Route::resource('roles', RoleController::class)->except(['show']);
        Route::post('roles/{role}/detach-all', [RoleController::class, 'detachAll'])->name('roles.detach-all');
        Route::get('roles/{role}/mitglieder', [RoleController::class, 'mitglieder'])->name('roles.mitglieder');
        Route::post('roles/{role}/mitglieder', [RoleController::class, 'mitgliederHinzufuegen'])->name('roles.mitglieder.store');
        Route::delete('roles/{role}/mitglieder/{user}', [RoleController::class, 'mitgliedEntfernen'])->name('roles.mitglieder.destroy');
        Route::get('roles/{role}/sichtbarkeit', [RoleController::class, 'sichtbarkeit'])->name('roles.sichtbarkeit');
        Route::put('roles/{role}/sichtbarkeit', [RoleController::class, 'sichtbarkeitSpeichern'])->name('roles.sichtbarkeit.update');

        // Benutzer-Verwaltung (CRUD) + Passwort-Reset-Link.
        Route::resource('users', UserController::class)->except(['show']);
        Route::post('users/{user}/reset', [UserController::class, 'sendReset'])->name('users.reset');
        Route::post('users/{user}/passwort', [UserController::class, 'passwortSetzen'])->name('users.passwort');
        Route::post('users/{user}/reset-totp', [UserController::class, 'resetTotp'])->name('users.reset-totp');
        Route::post('users/{user}/sperre', [UserController::class, 'sperreUmschalten'])->name('users.sperre');
        Route::post('users/{user}/anmeldeweg', [UserController::class, 'anmeldewegUmschalten'])->name('users.anmeldeweg');

        // Mailvorlagen: Betreff/HTML/Text jeder Mail bearbeiten.
        Route::get('mailvorlagen', [MailVorlageController::class, 'index'])->name('mailvorlagen.index');
        Route::get('mailvorlagen/{schluessel}', [MailVorlageController::class, 'edit'])->name('mailvorlagen.edit');
        Route::put('mailvorlagen/{schluessel}', [MailVorlageController::class, 'update'])->name('mailvorlagen.update');
        Route::post('mailvorlagen/{schluessel}/reset', [MailVorlageController::class, 'reset'])->name('mailvorlagen.reset');
        Route::post('mailvorlagen/{schluessel}/vorschau', [MailVorlageController::class, 'vorschau'])->name('mailvorlagen.vorschau');
        Route::post('mailvorlagen/{schluessel}/testmail', [MailVorlageController::class, 'testmail'])->name('mailvorlagen.testmail');

        // Einladungs-Puffer: vorgemerkte Zugangslinks freigeben oder verwerfen.
        Route::get('einladungen', [EinladungController::class, 'index'])->name('einladungen.index');
        Route::post('einladungen/alle', [EinladungController::class, 'alleFreigeben'])->name('einladungen.alle');
        Route::post('einladungen/{einladung}', [EinladungController::class, 'freigeben'])->name('einladungen.freigeben');
        Route::delete('einladungen/{einladung}', [EinladungController::class, 'verwerfen'])->name('einladungen.verwerfen');

        // Sprechende Adressen und feste Titel je Seite.
        Route::get('seo', [SeoController::class, 'index'])->name('seo.index');
        Route::put('seo', [SeoController::class, 'update'])->name('seo.update');

        // Mail-Ausgangskorb: Versand-Protokoll und Warteschlange.
        Route::get('mails', [MailOutboxController::class, 'index'])->name('mail.index');
        Route::post('mails/alle-erneut', [MailOutboxController::class, 'alleErneut'])->name('mail.alle-erneut');
        Route::post('mails/{mail}/erneut', [MailOutboxController::class, 'erneut'])->name('mail.erneut');
        Route::post('mails/{mail}/verwerfen', [MailOutboxController::class, 'verwerfen'])->name('mail.verwerfen');

        // Eigener Absender/Antwort-an je Modul + Auslöser.
        Route::get('mails/absender', [MailAbsenderController::class, 'index'])->name('mail.absender');
        Route::put('mails/absender', [MailAbsenderController::class, 'speichern'])->name('mail.absender.speichern');

        // SMTP-Absender: eigene Postfächer mit eigenem Server-Zugang.
        Route::get('mails/konten', [MailKontoController::class, 'index'])->name('mail.konten.index');
        Route::get('mails/konten/anlegen', [MailKontoController::class, 'create'])->name('mail.konten.create');
        Route::post('mails/konten', [MailKontoController::class, 'store'])->name('mail.konten.store');
        Route::get('mails/konten/{konto}/bearbeiten', [MailKontoController::class, 'edit'])->name('mail.konten.edit');
        Route::put('mails/konten/{konto}', [MailKontoController::class, 'update'])->name('mail.konten.update');
        Route::delete('mails/konten/{konto}', [MailKontoController::class, 'destroy'])->name('mail.konten.destroy');
        Route::post('mails/konten/{konto}/testmail', [MailKontoController::class, 'testmail'])->name('mail.konten.testmail');
    });
});

require __DIR__.'/auth.php';
