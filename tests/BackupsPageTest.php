<?php

use Filament\Actions\Action;
use Filament\Clusters\Cluster;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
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

class TestableBackupsPage extends Backups
{
    /** @return list<Action> */
    public function actionsForTesting(): array
    {
        return array_values(array_filter(
            $this->getHeaderActions(),
            fn (mixed $action): bool => $action instanceof Action,
        ));
    }
}

class BackupsPageTestCluster extends Cluster {}

it('dispatches backup jobs immediately to the configured queue', function () {
    Bus::fake();
    Gate::define('create-backup', fn (User $user): bool => true);
    actingAs(new User);

    $panel = Panel::make()
        ->default()
        ->id('test')
        ->plugin(
            FilamentSpatieLaravelBackupPlugin::make()
                ->usingQueueConnection('redis')
                ->usingQueue('backups')
                ->timeout(120),
        );

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);

    app(Backups::class)->create('only-db');

    Bus::assertDispatched(
        CreateBackupJob::class,
        fn (CreateBackupJob $job): bool => $job->connection === 'redis'
        && $job->queue === 'backups'
        && $job->timeout === 120
    );
    Bus::assertNotDispatchedAfterResponse(CreateBackupJob::class);
});

it('forbids view-only panel users from creating backups', function (?string $type) {
    Bus::fake();
    config()->set('auth.guards.backup-admin', ['driver' => 'session', 'provider' => 'users']);
    $viewer = new User;
    Gate::define('view-backups', fn (User $user): bool => $user === $viewer);
    Gate::define('create-backup', fn (User $user): bool => $user !== $viewer);
    actingAs($viewer, 'backup-admin');
    actingAs(new User, 'web');

    $plugin = FilamentSpatieLaravelBackupPlugin::make()
        ->authorize(fn (): bool => Filament::auth()->user()?->can('view-backups') ?? false);
    $panel = Panel::make()
        ->default()
        ->id('test')
        ->authGuard('backup-admin')
        ->plugin($plugin);

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);

    $page = app(TestableBackupsPage::class);
    expect(Backups::canAccess())->toBeTrue();

    try {
        $page->create(...($type === null ? [] : [$type]));
        Assert::fail('Expected backup creation to be forbidden.');
    } catch (HttpException $exception) {
        expect($exception->getStatusCode())->toBe(403);
    }

    Bus::assertNotDispatched(CreateBackupJob::class);
    expect($page->actionsForTesting()[0]->isVisible())->toBeFalse();
})->with([null, 'only-db', 'only-files', 'db-and-files']);

it('rejects invalid backup types without dispatching a job', function () {
    Bus::fake();
    Gate::define('create-backup', fn (User $user): bool => true);
    actingAs(new User);

    $panel = Panel::make()
        ->default()
        ->id('test')
        ->plugin(FilamentSpatieLaravelBackupPlugin::make());

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);

    app(Backups::class)->create('invalid-type');

    Bus::assertNotDispatched(CreateBackupJob::class);
    Notification::assertNotified(
        Notification::make()
            ->title(__('filament-spatie-backup::backup.pages.backups.modal.label'))
            ->danger(),
    );
});

it('exposes configured page navigation authorization and actions', function () {
    $plugin = FilamentSpatieLaravelBackupPlugin::make()
        ->authorize(false)
        ->navigationGroup('Operations')
        ->navigationLabel('Snapshots')
        ->navigationSort(20)
        ->navigationIcon('heroicon-o-archive-box')
        ->statusListRecordsTable(false);
    $panel = Panel::make()
        ->default()
        ->id('test')
        ->plugin($plugin);

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);

    $page = app(TestableBackupsPage::class);
    $actions = $page->actionsForTesting();

    expect($page->getHeading())->toBe('Backups')
        ->and(Backups::getNavigationGroup())->toBe('Operations')
        ->and(Backups::getNavigationLabel())->toBe('Snapshots')
        ->and(Backups::getNavigationSort())->toBe(20)
        ->and(Backups::getNavigationIcon())->toBe('heroicon-o-archive-box')
        ->and(Backups::canAccess())->toBeFalse()
        ->and($page->shouldDisplayStatusListRecords())->toBeFalse()
        ->and($actions)->toHaveCount(1)
        ->and($actions[0]->isVisible())->toBeFalse();

    $page->openOptionModal();
});

it('hides the navigation group when the page belongs to a cluster', function () {
    $panel = Panel::make()
        ->default()
        ->id('clustered')
        ->plugin(FilamentSpatieLaravelBackupPlugin::make()->cluster(BackupsPageTestCluster::class));

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);

    expect(Backups::getNavigationGroup())->toBeNull();
});
