<?php

use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Assert;
use ShuvroRoy\FilamentSpatieLaravelBackup\FilamentSpatieLaravelBackupPlugin;
use ShuvroRoy\FilamentSpatieLaravelBackup\Jobs\CreateBackupJob;
use ShuvroRoy\FilamentSpatieLaravelBackup\Pages\Backups;
use Symfony\Component\HttpKernel\Exception\HttpException;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Bus::fake();
    config()->set('auth.guards.backup-admin', ['driver' => 'session', 'provider' => 'users']);

    $panel = Panel::make()
        ->default()
        ->id('test')
        ->authGuard('backup-admin')
        ->plugin(FilamentSpatieLaravelBackupPlugin::make());

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);
});

it('forbids view-only panel users from creating backups', function (?string $option) {
    $viewer = new User;
    Gate::define('create-backup', fn (User $user): bool => $user !== $viewer);
    actingAs($viewer, 'backup-admin');
    actingAs(new User, 'web');

    expect(Backups::canAccess())->toBeTrue();

    try {
        app(Backups::class)->create(...($option === null ? [] : [$option]));
        Assert::fail('Expected backup creation to be forbidden.');
    } catch (HttpException $exception) {
        expect($exception->getStatusCode())->toBe(403);
    }

    Bus::assertNotDispatched(CreateBackupJob::class);
})->with([null, 'only-db', 'only-files']);

it('dispatches the backup after the response for an authorized panel user', function () {
    Gate::define('create-backup', fn (User $user): bool => true);
    actingAs(new User, 'backup-admin');

    app(Backups::class)->create();

    Bus::assertDispatchedAfterResponse(CreateBackupJob::class);
});
