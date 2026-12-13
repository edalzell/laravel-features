<?php

use Edalzell\Features\Extension;
use Edalzell\Features\Features;
use Edalzell\Features\Seeders;
use Edalzell\Features\SeedersFacade;
use Edalzell\Features\Tests\Fixtures\Deferred\ServiceProvider as DeferredServiceProvider;
use Edalzell\Features\Tests\Fixtures\DeferredHost;
use Edalzell\Features\Tests\Fixtures\Seeders\Beta;
use Edalzell\Features\Tests\Fixtures\Sibling\Events\GreetingSent;
use Edalzell\Features\Tests\Fixtures\Sibling\ServiceProvider as SiblingServiceProvider;
use Edalzell\Features\Tests\Fixtures\TestCommand;
use Edalzell\Features\Tests\Fixtures\TestSeeder;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Events\DiscoverEvents;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

it('merges config when it exists', function () {
    $disk = tap(mockOnDemandDisk('features/TwoWords'))->put('config/two-words.php', '');
    [$features, $provider] = mockFeatures();

    $provider
        ->shouldReceive('mergeConfigFrom')
        ->once()
        ->with(featureFile('config/two-words.php'), 'two-words');

    $features->registerConfig();
});

it('wont merge config when it doesnt exist', function () {
    mockOnDemandDisk('features/TwoWords');
    [$features, $provider] = mockFeatures();

    $provider->shouldNotReceive('mergeConfigFrom');

    $features->registerConfig();
});

it('merges each extra config file at its file name', function () {
    tap(mockOnDemandDisk('features/TwoWords'))
        ->put('config/two-words.php', '')
        ->put('config/listings.php', '');
    [$features, $provider] = mockFeatures();

    $provider
        ->shouldReceive('mergeConfigFrom')
        ->once()
        ->with(featureFile('config/two-words.php'), 'two-words');

    $provider
        ->shouldReceive('mergeConfigFrom')
        ->once()
        ->with(featureFile('config/listings.php'), 'listings');

    $features->registerConfig();
});

it('merges a dotted extra config file at the nested key', function () {
    tap(mockOnDemandDisk('features/TwoWords'))->put('config/database.connections.php', '');
    [$features, $provider] = mockFeatures();

    $provider
        ->shouldReceive('mergeConfigFrom')
        ->once()
        ->with(featureFile('config/database.connections.php'), 'database.connections');

    $features->registerConfig();
});

it('merges extra config files outside the config group', function () {
    tap(mockOnDemandDisk('features/TwoWords'))->put('config/listings.php', '');
    [$features, $provider] = mockFeatures();
    $features->configGroup('admin');

    $provider
        ->shouldReceive('mergeConfigFrom')
        ->once()
        ->with(featureFile('config/listings.php'), 'listings');

    $features->registerConfig();
});

it('adds to an app config key without replacing it', function () {
    tap(mockOnDemandDisk('features/TwoWords'))->put(
        'config/database.connections.php',
        "<?php return ['timezones' => ['driver' => 'sqlite', 'database' => 'timezones.sqlite']];",
    );
    [$features] = mockFeatures();
    config()->set('database.connections.app', ['driver' => 'sqlite']);

    $features->registerConfig();

    expect(config('database.connections'))
        ->app->toBe(['driver' => 'sqlite'])
        ->timezones->toBe(['driver' => 'sqlite', 'database' => 'timezones.sqlite']);
});

it('lets the app override an extra config file', function () {
    tap(mockOnDemandDisk('features/TwoWords'))->put(
        'config/database.connections.php',
        "<?php return ['timezones' => ['driver' => 'sqlite']];",
    );
    [$features] = mockFeatures();
    config()->set('database.connections.timezones', ['driver' => 'mysql']);

    $features->registerConfig();

    expect(config('database.connections.timezones'))->toBe(['driver' => 'mysql']);
});

it('can load migrations', function () {
    $disk = tap(mockOnDemandDisk('features/TwoWords'))->put('database/migrations/add_table.php', '');
    [$features, $provider] = mockFeatures();

    $provider
        ->shouldReceive('loadMigrationsFrom')
        ->once()
        ->with(featureFile('database/migrations'));

    $features->registerMigrations();
});

it('wont load migrations if there arent any', function () {
    mockOnDemandDisk('features/TwoWords');
    [$features, $provider] = mockFeatures();

    $provider->shouldNotReceive('loadMigrationsFrom');

    $features->registerMigrations();
});

it('can load routes', function () {
    $disk = tap(mockOnDemandDisk('features/TwoWords'))->put('routes/web.php', '');
    [$features, $provider] = mockFeatures();

    $provider
        ->shouldReceive('loadRoutesFrom')
        ->once()
        ->withArgs(fn (string $path) => tidy($path) === tidy(featureFile('routes/web.php')));

    $features->bootRoutes();
});

it('wont load routes if there arent any', function () {
    mockOnDemandDisk('features/TwoWords');
    [$features, $provider] = mockFeatures();

    $provider->shouldNotReceive('loadRoutesFrom');

    $features->bootRoutes();
});

it('can load views', function () {
    $disk = tap(mockOnDemandDisk('features/TwoWords'))->put('resources/views/foo.blade.php', '');
    [$features, $provider] = mockFeatures();

    $provider
        ->shouldReceive('loadViewsFrom')
        ->once()
        ->with(featureFile('resources/views'), 'two-words');

    $features->registerViews();
});

it('publishes views when running in console', function () {
    tap(mockOnDemandDisk('features/TwoWords'))->put('resources/views/foo.blade.php', '');
    [$features, $provider] = mockFeatures();

    $provider
        ->shouldReceive('publishes')
        ->once()
        ->with([featureFile('resources/views') => resource_path('views/vendor/two-words')], 'two-words-views');

    $features->bootViews();
});

it('doesnt publish views when not running in console', function () {
    tap(mockOnDemandDisk('features/TwoWords'))->put('resources/views/foo.blade.php', '');
    $app = mock(Application::class)
        ->makePartial()
        ->shouldReceive('runningInConsole')->andReturn(false)
        ->getMock();

    [$features, $provider] = mockFeatures(app: $app);
    $provider->shouldNotReceive('publishes');

    $features->bootViews();
});

it('wont publish views when there arent any', function () {
    mockOnDemandDisk('features/TwoWords');
    [$features, $provider] = mockFeatures();

    $provider->shouldNotReceive('publishes');

    $features->bootViews();
});

it('wont load views when there arent any', function () {
    mockOnDemandDisk('features/TwoWords');
    [$features, $provider] = mockFeatures();

    $provider->shouldNotReceive('loadViewsFrom');

    $features->registerViews();
});

it('registers listeners, nested ones included, and clears the discovery callback', function () {
    (new Features(new SiblingServiceProvider(app())))->bootListeners();

    expect(Event::getRawListeners()[GreetingSent::class])->toHaveCount(2)
        ->and(DiscoverEvents::$guessClassNamesUsingCallback)->toBeNull();
});

it('listens for every event named by ListensTo', function () {
    (new Features(new SiblingServiceProvider(app())))->bootListeners();

    expect(Event::getRawListeners())->toHaveKeys(['greetings.sent', 'greetings.read']);
});

it('listens for a wildcard event named by ListensTo', function () {
    app()->instance('heard', collect());

    (new Features(new SiblingServiceProvider(app())))->bootListeners();

    event('greetings.waved');

    expect(app('heard')->all())->toBe(['greetings.waved']);
});

it('registers subscribers, nested ones included', function () {
    (new Features(new SiblingServiceProvider(app())))->bootSubscribers();

    expect(Event::getRawListeners())->toHaveKeys(['greetings.archived', 'greetings.audited']);
});

it('registers policies', function () {
    $content = '<?php namespace Features\\TwoWords\\Policies; class PostPolicy {}';

    mockOnDemandDisk('features/TwoWords')->put('src/Policies/PostPolicy.php', $content);
    [$features] = mockFeatures();

    Gate::shouldReceive('policy')
        ->once()
        ->with('Features\TwoWords\Models\Post', 'Features\TwoWords\Policies\PostPolicy');

    $features->bootPolicies();
});

it('wont register listeners if there arent any', function () {
    mockOnDemandDisk('features/TwoWords');
    [$features] = mockFeatures();

    Event::partialMock()->shouldNotReceive('listen');

    $features->bootListeners();
});

it('wont register policies if there arent any', function () {
    mockOnDemandDisk('features/TwoWords');
    [$features] = mockFeatures();

    Gate::partialMock()->shouldNotReceive('policy');

    $features->bootPolicies();
});

it('names a policy from its file, nested ones included', function () {
    $content = '<?php namespace Features\\TwoWords\\Policies\\Admin; class FooPolicy {}';

    tap(mockOnDemandDisk('features/TwoWords'))->put('src/Policies/Admin/FooPolicy.php', $content);
    [$features] = mockFeatures();

    Gate::shouldReceive('policy')
        ->once()
        ->with('Features\\TwoWords\\Models\\Foo', 'Features\\TwoWords\\Policies\\Admin\\FooPolicy');

    $features->bootPolicies();
});

it('merges config when it exists in group directory', function () {
    $disk = tap(mockOnDemandDisk('features/TwoWords'))->put('config/two-words.php', '');
    [$features, $provider] = mockFeatures();
    $features->configGroup('admin');

    $provider
        ->shouldReceive('mergeConfigFrom')
        ->once()
        ->with(featureFile('config/two-words.php'), 'admin.two-words');

    $features->registerConfig();
});

it('wont merge config when group directory config does not exist', function () {
    tap(mockOnDemandDisk('features/TwoWords'))->put('config/foo/two-words.php', '');
    [$features, $provider] = mockFeatures();
    $features->configGroup('admin');

    $provider->shouldNotReceive('mergeConfigFrom');

    $features->registerConfig();
});

it('publishes grouped config from the flat feature file', function () {
    $disk = tap(mockOnDemandDisk('features/TwoWords'))->put('config/two-words.php', '');
    [$features, $provider] = mockFeatures();
    $features->configGroup('admin');

    $provider
        ->shouldReceive('publishes')
        ->once()
        ->with(
            [featureFile('config/two-words.php') => config_path('admin/two-words.php')],
            'two-words-config',
        );

    $features->bootConfig();
});

it('publishes config when running in console', function () {
    $disk = tap(mockOnDemandDisk('features/TwoWords'))->put('config/two-words.php', '');
    [$features, $provider] = mockFeatures();

    $provider
        ->shouldReceive('publishes')
        ->once()
        ->with([featureFile('config/two-words.php') => config_path('two-words.php')], 'two-words-config');

    $features->bootConfig();
});

it('doesnt publish config when not running in console', function () {
    $app = mock(Application::class)
        ->makePartial()
        ->shouldReceive('runningInConsole')->andReturn(false)
        ->getMock();

    [$features, $provider] = mockFeatures(app: $app);
    $provider->shouldNotReceive('publishes');

    $features->bootConfig();
});

it('wont publish config when no config file exists', function () {
    mockOnDemandDisk('features/TwoWords');
    [$features, $provider] = mockFeatures();

    $provider->shouldNotReceive('publishes');

    $features->bootConfig();
});

it('publishes config with a custom publish handle', function () {
    $disk = tap(mockOnDemandDisk('features/TwoWords'))->put('config/two-words.php', '');
    [$features, $provider] = mockFeatures();
    $features->configPublishHandle('custom');

    $provider
        ->shouldReceive('publishes')
        ->once()
        ->with([featureFile('config/two-words.php') => config_path('two-words.php')], 'custom-config');

    $features->bootConfig();
});

it('wont publish config when publishing is opted out', function () {
    tap(mockOnDemandDisk('features/TwoWords'))->put('config/two-words.php', '');
    [$features, $provider] = mockFeatures();
    $features->configGroup('admin')->publishesConfig(false);

    $provider->shouldNotReceive('publishes');

    $features->bootConfig();
});

it('still merges config when publishing is opted out', function () {
    $disk = tap(mockOnDemandDisk('features/TwoWords'))->put('config/two-words.php', '');
    [$features, $provider] = mockFeatures();
    $features->configGroup('admin')->publishesConfig(false);

    $provider
        ->shouldReceive('mergeConfigFrom')
        ->once()
        ->with(featureFile('config/two-words.php'), 'admin.two-words');

    $features->registerConfig();
});

it('loads all route files', function () {
    tap(mockOnDemandDisk('features/TwoWords'))
        ->put('routes/web.php', '')
        ->put('routes/api.php', '');
    [$features, $provider] = mockFeatures();

    $provider->shouldReceive('loadRoutesFrom')->twice();

    $features->bootRoutes();
});

it('registers the seeders singleton', function () {
    mockOnDemandDisk('features/TwoWords');
    [$features] = mockFeatures();

    expect(app()->bound(Seeders::class))->toBeFalse();

    $features->registerSeeders();

    expect(app()->bound(Seeders::class))->toBeTrue();
});

it('does not rebind the seeders singleton if already registered', function () {
    mockOnDemandDisk('features/TwoWords');
    [$features] = mockFeatures();

    $features->registerSeeders();
    $first = app(Seeders::class);

    $features->registerSeeders();

    expect(app(Seeders::class))->toBe($first);
});

it('adds no seeders when database/seeders directory does not exist', function () {
    mockOnDemandDisk('features/TwoWords');
    [$features] = mockFeatures();

    SeedersFacade::shouldReceive('add')->once()->with([]);

    $features->bootSeeders();
});

it('discovers a seeder that names another with ::class in SeedAfter', function () {
    $content = file_get_contents(__DIR__.'/__fixtures__/Seeders/Beta.php');

    tap(mockOnDemandDisk('features/TwoWords'))->put('database/seeders/Beta.php', $content);
    [$features] = mockFeatures();

    SeedersFacade::shouldReceive('add')->once()->with([Beta::class]);

    $features->bootSeeders();
});

it('discovers and boots seeders', function () {
    $content = '<?php namespace Edalzell\Features\Tests\Fixtures; use Illuminate\Database\Seeder; class TestSeeder extends Seeder { public function run(): void {} }';

    tap(mockOnDemandDisk('features/TwoWords'))->put('database/seeders/TestSeeder.php', $content);
    [$features] = mockFeatures();

    SeedersFacade::shouldReceive('add')->once()->with([TestSeeder::class]);

    $features->bootSeeders();
});

it('ignores seeder files with no class, and abstract seeders', function () {
    $disk = mockOnDemandDisk('features/TwoWords');
    $disk->put('database/seeders/Contract.php', file_get_contents(fixturePath('Seeders/Contract.php')));
    $disk->put('database/seeders/AbstractSeeder.php', file_get_contents(fixturePath('Seeders/AbstractSeeder.php')));
    $disk->put('database/seeders/Beta.php', file_get_contents(fixturePath('Seeders/Beta.php')));
    [$features] = mockFeatures();

    SeedersFacade::shouldReceive('add')->once()->with([Beta::class]);

    $features->bootSeeders();
});

it('registers commands', function () {
    $content = '<?php namespace Edalzell\Features\Tests\Fixtures; use Illuminate\Console\Command; class TestCommand extends Command {}';

    tap(mockOnDemandDisk('features/TwoWords'))->put('src/Console/Commands/TestCommand.php', $content);
    [$features, $provider] = mockFeatures();

    $provider->shouldReceive('commands')->once()->with([TestCommand::class]);

    $features->bootCommands();
});

it('wont register commands if there arent any', function () {
    mockOnDemandDisk('features/TwoWords');
    [$features, $provider] = mockFeatures();

    $provider->shouldNotReceive('commands');

    $features->bootCommands();
});

it('wont register abstract commands or classes that arent commands', function () {
    $abstract = '<?php namespace Edalzell\Features\Tests\Fixtures; use Illuminate\Console\Command; abstract class AbstractTestCommand extends Command {}';
    $seeder = '<?php namespace Edalzell\Features\Tests\Fixtures; use Illuminate\Database\Seeder; class TestSeeder extends Seeder {}';

    tap(mockOnDemandDisk('features/TwoWords'))
        ->put('src/Console/Commands/AbstractTestCommand.php', $abstract)
        ->put('src/Console/Commands/TestSeeder.php', $seeder);
    [$features, $provider] = mockFeatures();

    $provider->shouldNotReceive('commands');

    $features->bootCommands();
});

it('wont register commands when not running in console', function () {
    $app = mock(Application::class)
        ->makePartial()
        ->shouldReceive('runningInConsole')->andReturn(false)
        ->getMock();

    [$features, $provider] = mockFeatures(app: $app);
    $provider->shouldNotReceive('commands');

    $features->bootCommands();
});

it('can load translations', function () {
    $disk = tap(mockOnDemandDisk('features/TwoWords'))->put('lang/en/messages.php', '');
    [$features, $provider] = mockFeatures();

    $provider
        ->shouldReceive('loadTranslationsFrom')
        ->once()
        ->with(featureFile('lang'), 'two-words');
    $provider
        ->shouldReceive('loadJsonTranslationsFrom')
        ->once()
        ->with(featureFile('lang'));

    $features->registerTranslations();
});

it('wont load translations when there arent any', function () {
    mockOnDemandDisk('features/TwoWords');
    [$features, $provider] = mockFeatures();

    $provider->shouldNotReceive('loadTranslationsFrom');
    $provider->shouldNotReceive('loadJsonTranslationsFrom');

    $features->registerTranslations();
});

it('boots every tagged extension with itself', function () {
    [$features] = mockFeatures();

    collect(['one', 'two'])->each(function (string $abstract) use ($features) {
        app()->instance($abstract, mock(Extension::class)->shouldReceive('boot')->once()->with($features)->getMock());
        app()->tag($abstract, Extension::TAG);
    });

    $features->bootExtensions();
});

it('boots nothing when no extension is tagged', function () {
    [$features] = mockFeatures();

    expect($features->bootExtensions())->toBe($features);
});

it('resolves each extension once per feature', function () {
    CountingExtension::$made = 0;
    app()->bind('extension', fn () => new CountingExtension);
    app()->tag('extension', Extension::TAG);

    (new SiblingServiceProvider(app()))->boot();

    expect(CountingExtension::$made)->toBe(1);
});

it('returns an option or its default', function () {
    [$features] = mockFeatures();

    $features->options(['livewire.namespace' => 'blog', 'unset' => null]);

    expect($features->option('livewire.namespace'))->toBe('blog')
        ->and($features->option('missing', 'fallback'))->toBe('fallback')
        ->and($features->option('unset', 'fallback'))->toBe('fallback');
});

it('keeps an explicit config file name when the name is set afterwards', function () {
    $disk = tap(mockOnDemandDisk('features/TwoWords'))->put('config/custom.php', '');
    [$features, $provider] = mockFeatures();

    $provider->shouldReceive('mergeConfigFrom')->once()->with(featureFile('config/custom.php'), 'custom');

    $features->configFileName('custom')->name('Other')->registerConfig();
});

it('exposes the feature to extensions', function () {
    [$features, $provider] = mockFeatures();

    expect($features->app())->toBe(app())
        ->and($features->provider())->toBe($provider)
        ->and($features->rootPath())->toBe(fakeFeatureRoot())
        ->and($features->pathTo('routes/web.php'))->toBe(fakeFeatureRoot().'/routes/web.php')
        ->and($features->rootNamespace())->toBe('Features\\TwoWords')
        ->and($features->slug())->toBe('two-words');
});

it('finds classes under a directory relative to src', function () {
    $content = '<?php namespace Features\\TwoWords\\Setup; class EnvWriter {}';

    tap(mockOnDemandDisk('features/TwoWords'))->put('src/Setup/EnvWriter.php', $content);
    [$features] = mockFeatures();

    expect($features->classes('Setup')->all())->toBe(['Features\\TwoWords\\Setup\\EnvWriter']);
});

it('waits for the provider it boots after', function () {
    $host = new DeferredHost(app());
    $app = mock(Application::class)->makePartial();
    $app->instance('files', app('files'));
    $provider = new DeferredServiceProvider($app);
    $app->shouldReceive('getProviders')->with(DeferredHost::class)->andReturn([DeferredHost::class => $host]);
    $app->shouldReceive('getProviders')->with(ServiceProvider::class)->andReturn([$provider::class => $provider, DeferredHost::class => $host]);
    $extension = spy(Extension::class);
    $app->instance('extension', $extension);
    $app->tag('extension', Extension::TAG);

    (new Features($provider))->path(fakeFeatureRoot())->bootFeature();
    $extension->shouldNotHaveReceived('boot');

    $host->callBootedCallbacks();
    $extension->shouldHaveReceived('boot')->once();
});

it('boots at once when the provider it boots after already has', function () {
    $host = new DeferredHost(app());
    $app = mock(Application::class)->makePartial();
    $app->instance('files', app('files'));
    $provider = new DeferredServiceProvider($app);
    $app->shouldReceive('getProviders')->with(DeferredHost::class)->andReturn([DeferredHost::class => $host]);
    $app->shouldReceive('getProviders')->with(ServiceProvider::class)->andReturn([DeferredHost::class => $host, $provider::class => $provider]);
    $extension = spy(Extension::class);
    $app->instance('extension', $extension);
    $app->tag('extension', Extension::TAG);

    (new Features($provider))->path(fakeFeatureRoot())->bootFeature();

    $extension->shouldHaveReceived('boot')->once();
});

it('reads the real provider list when deciding whether to wait', function () {
    app()->register(new DeferredHost(app()));
    $extension = spy(Extension::class);
    app()->instance('extension', $extension);
    app()->tag('extension', Extension::TAG);

    app()->register(new DeferredServiceProvider(app()));

    $extension->shouldHaveReceived('boot')->once();
});

it('throws when the provider it boots after is not registered', function () {
    $app = mock(Application::class)->makePartial();
    $app->instance('files', app('files'));
    $provider = new DeferredServiceProvider($app);
    $app->shouldReceive('getProviders')->with(DeferredHost::class)->andReturn([]);

    (new Features($provider))->path(fakeFeatureRoot())->bootFeature();
})->throws(LogicException::class, DeferredHost::class);

class CountingExtension extends Extension
{
    public static int $made = 0;

    public function __construct()
    {
        self::$made++;
    }
}
