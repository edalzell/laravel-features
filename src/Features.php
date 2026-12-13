<?php

namespace Edalzell\Features;

use Closure;
use Edalzell\Features\Attributes\BootAfter;
use Edalzell\Features\Attributes\ListensTo;
use Illuminate\Console\Command;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Seeder;
use Illuminate\Foundation\Events\DiscoverEvents;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use LogicException;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Finder\SplFileInfo;

class Features
{
    /** @var array<string, array<string, mixed>> */
    private const array DEFAULT_ROUTE_GROUPS = [
        'web' => ['middleware' => 'web'],
        'api' => ['middleware' => 'api', 'prefix' => 'api'],
    ];

    private readonly Application $app;

    private ?string $configFileName = null;

    private string $configGroup = '';

    private ?string $configPublishHandle = null;

    /** @var Collection<int, Extension>|null */
    private ?Collection $extensions = null;

    private string $name;

    private string $namespace;

    /** @var array<string, mixed> */
    private array $options = [];

    private string $path;

    private bool $publishesConfig = true;

    /** @var array<string, array<string, mixed>|Closure|class-string|null> */
    private array $routeGroups = [];

    public function __construct(private readonly ServiceProvider $provider)
    {
        $reflection = new ReflectionClass($provider);

        $this->app = (new ReflectionProperty($provider, 'app'))->getValue($provider);
        $this->path = dirname($reflection->getFileName(), 2);
        $this->namespace = $reflection->getNamespaceName();
        $this->name = basename($this->path);
    }

    public function app(): Application
    {
        return $this->app;
    }

    public function bootCommands(): static
    {
        if (! $this->app->runningInConsole()) {
            return $this;
        }

        $this->classes('Console/Commands', Command::class)
            ->whenNotEmpty(fn (Collection $commands) => $this->provider->commands($commands->all()));

        return $this;
    }

    public function bootConfig(): static
    {
        if (! $this->publishesConfig || ! $this->app->runningInConsole()) {
            return $this;
        }

        if (! $this->has($path = $this->configRelativePath())) {
            return $this;
        }

        $this->callProtected(
            'publishes',
            [$this->pathTo($path) => config_path($this->join('/', $this->configGroup, $this->configFile().'.php'))],
            $this->join('-', $this->configPublishHandle ?? $this->slug(), 'config'),
        );

        return $this;
    }

    /**
     * Last, so an extension sees a feature whose Laravel pieces are all in place.
     */
    public function bootExtensions(): static
    {
        $this->extensions()->each->boot($this);

        return $this;
    }

    /**
     * A feature boots before its host. `#[BootAfter]` on the provider holds the
     * boot, and `$then`, until the named provider has booted.
     */
    public function bootFeature(?Closure $then = null): void
    {
        if (is_null($after = $this->bootsAfter()) || $this->hasBooted($after)) {
            $this->bootAll($then);

            return;
        }

        $after->booted(fn () => $this->bootAll($then));
    }

    public function bootListeners(): static
    {
        collect($this->discoverEvents())
            ->each(fn (array $listeners, string $event) => $this->listenTo($event, $listeners));

        $this->classes('Listeners')->each(fn (string $listener) => $this->listenToAttributes($listener));

        return $this;
    }

    public function bootPolicies(): static
    {
        $this
            ->discoverPolicies()
            ->each(fn (string $policy, string $model) => Gate::policy($model, $policy));

        return $this;
    }

    /**
     * Booted, not registered: a route file may use a macro (`Route::livewire()`)
     * from a package registered later.
     */
    public function bootRoutes(): static
    {
        if ($this->app->routesAreCached() || ! $this->has('routes')) {
            return $this;
        }

        $groups = [...self::DEFAULT_ROUTE_GROUPS, ...$this->extensionRouteGroups(), ...$this->routeGroups];

        collect($this->finder('routes')->depth(0))
            ->each(fn (SplFileInfo $file) => $this->loadRouteFile($file, $groups));

        return $this;
    }

    public function bootSeeders(): static
    {
        SeedersFacade::add(ClassFinder::classes($this->pathTo('database/seeders'), Seeder::class)->all());

        return $this;
    }

    public function bootSubscribers(): static
    {
        $this->classes('Subscribers')->each(fn (string $subscriber) => Event::subscribe($subscriber));

        return $this;
    }

    /**
     * Published to where Laravel looks for overrides of the `{slug}::` namespace.
     */
    public function bootViews(): static
    {
        if (! $this->app->runningInConsole() || ! $this->has('resources/views')) {
            return $this;
        }

        $this->callProtected(
            'publishes',
            [$this->pathTo('resources/views') => resource_path("views/vendor/{$this->slug()}")],
            "{$this->slug()}-views",
        );

        return $this;
    }

    /**
     * The classes under a directory of `src/`; see `ClassFinder::classes()`.
     *
     * @param  class-string|null  $base
     * @return Collection<int, class-string>
     */
    public function classes(string $directory, ?string $base = null, ?int $depth = null): Collection
    {
        return ClassFinder::classes($this->pathTo("src/{$directory}"), $base, $depth);
    }

    public function configFileName(string $name): static
    {
        $this->configFileName = $name;

        return $this;
    }

    public function configGroup(string $group): static
    {
        $this->configGroup = $group;

        return $this;
    }

    public function configPublishHandle(string $handle): static
    {
        $this->configPublishHandle = $handle;

        return $this;
    }

    /**
     * Whether the feature has this file or directory.
     */
    public function has(string $relative): bool
    {
        return file_exists($this->pathTo($relative));
    }

    public function name(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function namespace(string $namespace): static
    {
        $this->namespace = $namespace;

        return $this;
    }

    public function option(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->options, $key) ?? $default;
    }

    /**
     * Per-feature settings for extensions, keyed by dotted name (`livewire.namespace`).
     *
     * @param  array<string, mixed>  $options
     */
    public function options(array $options): static
    {
        $this->options = $options;

        return $this;
    }

    public function path(string $path): static
    {
        $this->path = $path;

        return $this;
    }

    public function pathTo(string $relative = ''): string
    {
        return $relative === '' ? $this->path : "{$this->path}/".ltrim($relative, '/');
    }

    public function provider(): ServiceProvider
    {
        return $this->provider;
    }

    /**
     * `false` still merges the defaults at `{group}.{file}`; only `vendor:publish` is skipped.
     */
    public function publishesConfig(bool $publishes): static
    {
        $this->publishesConfig = $publishes;

        return $this;
    }

    /**
     * Any file but the feature's own merges at its name through `ArrayMerge::deep()`, so `database.php`
     * with a `connections.timezones` key adds a connection and keeps the app's.
     */
    public function registerConfig(): static
    {
        if (! $this->has('config')) {
            return $this;
        }

        collect($this->finder('config')->depth(0))->each($this->mergeConfig(...));

        return $this;
    }

    public function registerFeature(): void
    {
        $this
            ->registerConfig()
            ->registerMigrations()
            ->registerSeeders()
            ->registerTranslations()
            ->registerViews();
    }

    public function registerMigrations(): static
    {
        if (! $this->has('database/migrations')) {
            return $this;
        }

        $this->callProtected('loadMigrationsFrom', $this->pathTo('database/migrations'));

        return $this;
    }

    public function registerSeeders(): static
    {
        if (! $this->app->bound(Seeders::class)) {
            $this->app->singleton(Seeders::class, fn () => new Seeders);
        }

        return $this;
    }

    public function registerTranslations(): static
    {
        if (! $this->has('lang')) {
            return $this;
        }

        $this->callProtected('loadTranslationsFrom', $this->pathTo('lang'), $this->slug());
        $this->callProtected('loadJsonTranslationsFrom', $this->pathTo('lang'));

        return $this;
    }

    public function registerViews(): static
    {
        if (! $this->has('resources/views')) {
            return $this;
        }

        $this->callProtected('loadViewsFrom', $this->pathTo('resources/views'), $this->slug());

        return $this;
    }

    public function rootNamespace(): string
    {
        return $this->namespace;
    }

    public function rootPath(): string
    {
        return $this->path;
    }

    /**
     * Keyed by route filename, merged over the defaults and any extension's. A
     * closure or invokable class is handed the file's path and this instance and
     * loads the file itself; `null` opts the file out of any group.
     *
     * @param  array<string, array<string, mixed>|Closure|class-string|null>  $groups
     */
    public function routeGroups(array $groups): static
    {
        $this->routeGroups = $groups;

        return $this;
    }

    public function slug(): string
    {
        return str($this->name)->kebab()->toString();
    }

    private function bootAll(?Closure $then): void
    {
        $this
            ->bootCommands()
            ->bootConfig()
            ->bootListeners()
            ->bootSubscribers()
            ->bootPolicies()
            ->bootRoutes()
            ->bootSeeders()
            ->bootViews()
            ->bootExtensions();

        if (! is_null($then)) {
            $then();
        }
    }

    private function bootAfterAttribute(): ?BootAfter
    {
        return collect([$this->provider::class, ...class_parents($this->provider)])
            ->flatMap(fn (string $class) => (new ReflectionClass($class))->getAttributes(BootAfter::class))
            ->first()
            ?->newInstance();
    }

    private function bootsAfter(): ?ServiceProvider
    {
        if (is_null($attribute = $this->bootAfterAttribute())) {
            return null;
        }

        throw_if(
            is_null($provider = Arr::first($this->app->getProviders($attribute->provider))),
            new LogicException("Feature [{$this->name}] boots after [{$attribute->provider}], which is not registered."),
        );

        return $provider;
    }

    private function callProtected(string $method, mixed ...$args): mixed
    {
        return (new ReflectionMethod($this->provider, $method))->invoke($this->provider, ...$args);
    }

    /** @return array<array-key, mixed> */
    private function configDefaults(SplFileInfo $file): array
    {
        return require $this->pathTo("config/{$file->getFilename()}");
    }

    private function configFile(): string
    {
        return $this->configFileName ?? $this->slug();
    }

    private function configMergeKey(): string
    {
        return $this->join('.', $this->configGroup, $this->configFile());
    }

    private function configRelativePath(): string
    {
        return $this->join('/', 'config', $this->configFile().'.php');
    }

    /** @return array<string, array<string>> */
    private function discoverEvents(): array
    {
        if (! $this->has('src/Listeners')) {
            return [];
        }

        // Cleared in `finally`: left set, the static would misname the app's own listeners next time.
        // @phpstan-ignore-next-line argument.type — a name parsed from the file can't be proven a class-string
        DiscoverEvents::guessClassNamesUsing(fn (SplFileInfo $file) => ClassFinder::className($file->getRealPath()) ?? '');

        try {
            return DiscoverEvents::within($this->pathTo('src/Listeners'), '');
        } finally {
            DiscoverEvents::$guessClassNamesUsingCallback = null;
        }
    }

    /** @return Collection<string, string> */
    private function discoverPolicies(): Collection
    {
        return $this->classes('Policies')->mapWithKeys(fn (string $policy): array => $this->policyMap($policy));
    }

    /** @return array<string, array<string, mixed>|Closure|class-string|null> */
    private function extensionRouteGroups(): array
    {
        return $this->extensions()
            ->flatMap(fn (Extension $extension) => $extension->routeGroups())
            ->all();
    }

    /**
     * Resolved once per feature, so routes and boot see the same instances.
     *
     * @return Collection<int, Extension>
     */
    private function extensions(): Collection
    {
        return $this->extensions ??= collect($this->app->tagged(Extension::TAG));
    }

    /**
     * Sorted, so what a feature registers doesn't depend on the filesystem's order.
     */
    private function finder(string $path): Finder
    {
        return tap(new Finder)
            ->files()
            ->in($this->pathTo($path))
            ->name('*.php')
            ->sortByName();
    }

    /**
     * Registration order is boot order, so one registered ahead of the feature has booted.
     */
    private function hasBooted(ServiceProvider $provider): bool
    {
        if (is_null($providerAt = $this->position($provider))) {
            return false;
        }

        if (is_null($featureAt = $this->position($this->provider))) {
            return false;
        }

        return $providerAt < $featureAt;
    }

    private function join(string $separator, string ...$parts): string
    {
        return implode($separator, array_filter($parts));
    }

    /** @param  array<int, string>  $listeners */
    private function listenTo(string $event, array $listeners): void
    {
        collect($listeners)->each(fn (string $listener) => Event::listen($event, $listener));
    }

    /**
     * `#[ListensTo]` names the events `handle()` can't type-hint: string and wildcard ones.
     *
     * @param  class-string  $listener
     */
    private function listenToAttributes(string $listener): void
    {
        collect((new ReflectionClass($listener))->getAttributes(ListensTo::class))
            ->flatMap(fn (ReflectionAttribute $attribute) => $attribute->newInstance()->events)
            ->each(fn (string $event) => Event::listen($event, $listener));
    }

    /** @param  array<string, array<string, mixed>|Closure|class-string|null>  $groups */
    private function loadRouteFile(SplFileInfo $file, array $groups): void
    {
        if (! $path = $file->getRealPath()) {
            return;
        }

        $group = $groups[$file->getBasename('.php')] ?? null;

        if ($group === null) {
            $this->callProtected('loadRoutesFrom', $path);

            return;
        }

        if ($group instanceof Closure) {
            $group($path, $this);

            return;
        }

        if (is_string($group)) {
            throw_unless(
                method_exists($group, '__invoke'),
                new InvalidArgumentException("Route group [{$group}] for routes/{$file->getBasename()} of feature [{$this->name}] is not an invokable class."),
            );

            $this->app->make($group)($path, $this);

            return;
        }

        Route::group($group, fn () => $this->callProtected('loadRoutesFrom', $path));
    }

    private function mergeConfig(SplFileInfo $file): void
    {
        if ($file->getFilenameWithoutExtension() === $this->configFile()) {
            $this->callProtected('mergeConfigFrom', $this->pathTo($this->configRelativePath()), $this->configMergeKey());

            return;
        }

        $this->mergeConfigRecursively($file);
    }

    private function mergeConfigRecursively(SplFileInfo $file): void
    {
        if (App::configurationIsCached()) {
            return;
        }

        $key = $file->getFilenameWithoutExtension();

        Config::set($key, ArrayMerge::deep($this->configDefaults($file), Config::array($key, [])));
    }

    /** @return array<string, string> */
    private function policyMap(string $policy): array
    {
        $model = str(class_basename($policy))->replaceEnd('Policy', '')->toString();

        return ["{$this->namespace}\\Models\\{$model}" => $policy];
    }

    private function position(ServiceProvider $provider): ?int
    {
        $position = array_search($provider, array_values($this->app->getProviders(ServiceProvider::class)), true);

        return $position === false ? null : $position;
    }
}
