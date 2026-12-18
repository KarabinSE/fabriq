<?php

namespace Karabin\Fabriq;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Karabin\Fabriq\Console\AddGlobalFieldCommand;
use Karabin\Fabriq\Console\AddRoleToUserCommand;
use Karabin\Fabriq\Console\BackfillTinySvgCommand;
use Karabin\Fabriq\Console\Commands\FabriqDefaultSetup;
use Karabin\Fabriq\Console\Commands\MakeUser;
use Karabin\Fabriq\Console\ControllerMakeCommand;
use Karabin\Fabriq\Console\CreateGlobalSectionCommand;
use Karabin\Fabriq\Console\CreateMenuCommand;
use Karabin\Fabriq\Console\CreatePageRootCommand;
use Karabin\Fabriq\Console\CreatePageTemplate;
use Karabin\Fabriq\Console\InstallFabriqCommand;
use Karabin\Fabriq\Console\MakeTemplateField;
use Karabin\Fabriq\Console\PublishNotification;
use Karabin\Fabriq\Console\RebuildBlockReferencesCommand;
use Karabin\Fabriq\Console\ResourceMakeCommand;
use Karabin\Fabriq\Console\SendNotificationReminders;
use Karabin\Fabriq\Console\UpdateFabriqCommand;
use Karabin\Fabriq\Console\VueApiModelMakeCommand;
use Karabin\Fabriq\Console\VueEditTemplateMakeCommand;
use Karabin\Fabriq\Console\VueIndexTemplateMakeCommand;
use Karabin\Fabriq\Console\VueResourceMakeCommand;
use Karabin\Fabriq\Models\GlobalSection;
use Karabin\Fabriq\Repositories\Decorators\CachingMenuRepository;
use Karabin\Fabriq\Repositories\Decorators\CachingPageRepository;
use Karabin\Fabriq\Repositories\EloquentMenuRepository;
use Karabin\Fabriq\Repositories\EloquentPageRepository;
use Karabin\Fabriq\Repositories\Interfaces\PageRepositoryInterface;
use Revolution\Google\SearchConsole\Providers\SearchConsoleServiceProvider;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;
use Spatie\Permission\PermissionServiceProvider;
use Spatie\QueryBuilder\QueryBuilderServiceProvider;
use Spatie\ResponseCache\ResponseCacheServiceProvider;

class FabriqCoreServiceProvider extends ServiceProvider
{
    /**
     * Boot the service provider.
     *
     * @return void
     */
    public function boot()
    {
        $this->loadTranslationsFrom(__DIR__.'/../resources/fabriq/lang', 'fabriq');
        View::addLocation(__DIR__.'/../resources/fabriq/views');

        Relation::morphMap([
            'fabriq_global' => GlobalSection::class,
            'fabriq_article' => Fabriq::getFqnModel('article'),
            'fabriq_blockType' => Fabriq::getFqnModel('blockType'),
            'fabriq_comment' => Fabriq::getFqnModel('comment'),
            'fabriq_contact' => Fabriq::getFqnModel('contact'),
            'fabriq_event' => Fabriq::getFqnModel('event'),
            'fabriq_file' => Fabriq::getFqnModel('file'),
            'fabriq_image' => Fabriq::getFqnModel('image'),
            'fabriq_locale' => Fabriq::getFqnModel('locale'),
            'fabriq_media' => Fabriq::getFqnModel('media'),
            'fabriq_menu' => Fabriq::getFqnModel('menu'),
            'fabriq_menuItem' => Fabriq::getFqnModel('menuItem'),
            'fabriq_notification' => Fabriq::getFqnModel('notification'),
            'fabriq_page' => Fabriq::getFqnModel('page'),
            'fabriq_role' => Fabriq::getFqnModel('role'),
            'fabriq_slug' => Fabriq::getFqnModel('slug'),
            'fabriq_smartBlock' => Fabriq::getFqnModel('smartBlock'),
            'fabriq_tag' => Fabriq::getFqnModel('tag'),
            'fabriq_user' => Fabriq::getFqnModel('user'),
            'fabriq_video' => Fabriq::getFqnModel('video'),
            'fabriq_block' => Fabriq::getFqnModel('block'),
        ]);

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/fabriq.php' => config_path('fabriq.php'),
            ], 'config');

            $this->publishes([
                __DIR__.'/../resources/fabriq/js/globals' => resource_path('fabriq/js/globals'),
            ], 'fabriq-globals-assets');

            $this->loadMigrationsFrom([realpath(__DIR__.'/../database/migrations')]);

            $this->publishes([
                __DIR__.'/../resources/fabriq/lang' => resource_path('lang'),
            ], 'fabriq-translations');

            $this->publishes([
                __DIR__.'/../stubs' => base_path('stubs'),
            ], 'fabriq-stubs');

            // Used for updates
            $this->publishes($this->updatePaths(), 'fabriq-frontend-assets');

            // Used for fresh installs, adds app.js, app.css, routes/routes.js, routes/sidebar-items.js
            $this->publishes($this->installPaths(), 'fabriq-frontend-install-assets');

            $this->publishes([
                __DIR__.'/../resources/fabriq/views' => resource_path('views'),
            ], 'fabriq-views');
            $this->publishes([
                __DIR__.'/../resources/fabriq/images' => resource_path('fabriq/images'),
            ], 'fabriq-images');
        }
    }

    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->replaceConfigRecursivelyFrom(__DIR__.'/../config/fabriq.php', 'fabriq');
        $this->mergeConfigFrom(__DIR__.'/../config/fortify.php', 'fortify');
        $this->mergeConfigFrom(__DIR__.'/../config/data.php', 'data');
        $this->mergeConfigFrom(__DIR__.'/../config/google.php', 'google');
        $this->mergeConfigFrom(
            __DIR__.'/../config/ikoncept-websockets.php',
            'broadcasting.connections'
        );

        $this->app->register(BroadcastServiceProvider::class);
        $this->app->register(EventServiceProvider::class);
        $this->app->register(ReferenceEventServiceProvider::class);
        $this->app->register(PermissionServiceProvider::class);
        $this->app->register(MediaLibraryServiceProvider::class);
        $this->app->register(ResponseCacheServiceProvider::class);
        $this->app->register(QueryBuilderServiceProvider::class);
        $this->app->register(MacroServiceProvider::class);
        $this->app->register(RouteServiceProvider::class);
        $this->app->register(FortifyServiceProvider::class);
        $this->app->register(TypeScriptTransformerServiceProvider::class);
        $this->app->register(SearchConsoleServiceProvider::class);

        $this->app->get('config')->set(
            'media-library',
            array_merge(
                $this->app->get('config')->get('media-library'),
                $this->app->get('config')->get('fabriq.media-library')
            ),
        );

        if ($this->app->get('config')->get('fabriq.response_cache.enabled')) {
            $responseCacheConfig = array_replace_recursive(
                $this->app->get('config')->get('responsecache', []),
                $this->app->get('config')->get('fabriq.responsecache', []),
                [
                    'cache' => $this->app->get('config')->get('fabriq.response_cache.cache', []),
                ],
            );

            $this->app->get('config')->set(
                'responsecache',
                $responseCacheConfig,
            );
        }

        $this->app->get('config')->set(
            'services',
            array_merge(
                $this->app->get('config')->get('services'),
                $this->app->get('config')->get('fabriq.services')
            ),
        );

        $this->commands([
            AddGlobalFieldCommand::class,
            AddRoleToUserCommand::class,
            BackfillTinySvgCommand::class,
            ControllerMakeCommand::class,
            CreateMenuCommand::class,
            CreateGlobalSectionCommand::class,
            CreatePageRootCommand::class,
            MakeTemplateField::class,
            InstallFabriqCommand::class,
            PublishNotification::class,
            RebuildBlockReferencesCommand::class,
            ResourceMakeCommand::class,
            SendNotificationReminders::class,
            VueApiModelMakeCommand::class,
            VueEditTemplateMakeCommand::class,
            VueIndexTemplateMakeCommand::class,
            VueResourceMakeCommand::class,
            MakeUser::class,
            UpdateFabriqCommand::class,
            CreatePageTemplate::class,
            FabriqDefaultSetup::class,
        ]);

        $this->app->singleton(PageRepositoryInterface::class, function () {
            $baseRepo = new EloquentPageRepository(Fabriq::getModelClass('slug'));
            $cachingRepo = new CachingPageRepository($baseRepo, $this->app->get('cache.store'));

            return $cachingRepo;
        });

        $this->app->singleton('Karabin\Fabriq\Repositories\Interfaces\MenuRepositoryInterface', function () {
            $baseRepo = new EloquentMenuRepository(Fabriq::getModelClass('menuItem'), Fabriq::getModelClass('menu'));
            $cachingRepo = new CachingMenuRepository($baseRepo, $this->app->get('cache.store'));

            return $cachingRepo;
        });
    }

    protected function updatePaths(): array
    {
        return array_merge($this->standardPaths(), [
            __DIR__.'/../resources/js/app.js' => resource_path('js/app.js'),
        ]);
    }

    protected function installPaths(): array
    {
        [$updatePaths, $installPaths] = $this->resourceDirectories();

        $merged = array_merge($updatePaths->toArray(), $installPaths->toArray(), [
            __DIR__.'/../stubs/api.stub' => base_path('routes/api.php'),
            __DIR__.'/../stubs/web.stub' => base_path('routes/web.php'),

            __DIR__.'/../resources/js' => resource_path('js'),
            __DIR__.'/../resources/css' => resource_path('css'),
        ]);

        return array_merge($merged, $this->standardPaths());
    }

    protected function resourceDirectories(): array
    {
        $resourceDirectories = (array) glob(__DIR__.'/../resources/fabriq/js/*');

        [$updateFolders, $installFolders] = collect($resourceDirectories)->mapWithKeys(function ($item) {
            $path = pathinfo((string) $item, PATHINFO_BASENAME);

            return [__DIR__.'/../resources/fabriq/js/'.$path => resource_path('fabriq/js/'.$path)];
        })
            ->partition(function ($item, $key) {
                return ! Str::contains((string) $key, 'routes');
            });

        return [$updateFolders, $installFolders];
    }

    protected function standardPaths(): array
    {
        return [
            // backend stuff
            __DIR__.'/../stubs/fabriqApi.stub' => base_path('routes/fabriq/api.php'),
            __DIR__.'/../stubs/fabriqWeb.stub' => base_path('routes/fabriq/web.php'),
            __DIR__.'/../stubs/bootstrap_app.stub' => base_path('bootstrap/app.php'),
            __DIR__.'/../stubs/models_user.stub' => base_path('app/models/User.php'),

            // front end assets
            __DIR__.'/../resources/fabriq/css' => resource_path('fabriq/css'),
            __DIR__.'/../resources/fabriq/js' => resource_path('fabriq/js'),
            __DIR__.'/../resources/fabriq/js/routes' => resource_path('fabriq/js/routes'),
            __DIR__.'/../resources/fabriq/fonts' => public_path('fabriq/fonts'),
            __DIR__.'/../resources/fabriq/images' => public_path('fabriq/images'),

            // configs and stuff
            __DIR__.'/../vite.config.js' => 'vite.config.js',
            __DIR__.'/../pnpm-workspace.yaml' => 'pnpm-workspace.yaml',
            __DIR__.'/../package.json' => 'package.json',
            __DIR__.'/../jsconfig.json' => 'jsconfig.json',
            __DIR__.'/../eslint.config.mjs' => 'eslint.config.mjs',
            __DIR__.'/../pnpm-lock.yaml' => 'pnpm-lock.yaml',
            __DIR__.'/../.env.example' => '.env.example',
        ];
    }
}
