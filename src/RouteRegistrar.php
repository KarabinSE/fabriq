<?php

namespace Karabin\Fabriq;

use Illuminate\Contracts\Routing\Registrar;
use Illuminate\Contracts\Routing\Registrar as Router;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\Route;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\AcceptInvitationController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\ArticleController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\AuthenticatedUserController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\BlockController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\BlockTypeController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\BustCacheController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\ClonePageController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\CommentableController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\CommentController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\ConfigController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\ContactController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\ContactSortController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\ContentTemplateController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\DownloadController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\EmailVerificationController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\EventController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\FileController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\FileUploadController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\GlobalSectionController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\ImageableController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\ImageController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\ImageSourceSetController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\ImageUploadController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\InvitationController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\MediaDownloadController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\MenuController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\MenuItemController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\MenuItemTreeController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\ModelCountController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\NotificationController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\PageBlockController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\PageController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\PagePathController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\PagePreviewController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\PageSlugPreviewController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\PageSlugsController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\PageTreeController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\RoleController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\SearchConsoleAnalyticsController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\SmartBlockController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\SupportController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\TagController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\UserController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\UserImageController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\VideoController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\VideoUploadController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\WebAnalyticsController;
use Karabin\Fabriq\Http\Controllers\Api\Fabriq\PageTodoController;
use Karabin\Fabriq\Http\Controllers\Api\GlobalSectionController as PublicGlobalSectionController;
use Karabin\Fabriq\Http\Controllers\PermalinksRedirectController;
use Karabin\Fabriq\Http\Controllers\SpaController;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

class RouteRegistrar
{
    /**
     * The router implementation.
     *
     * @var Registrar
     */
    protected $router;

    /**
     * Create a new route registrar instance.
     *
     * @return void
     */
    public function __construct(Router $router)
    {
        $this->router = $router;
    }

    /**
     * Register routes for web.
     */
    public function allWeb(): void
    {
        if (config('fabriq.redirect_to_admin')) {
            Route::redirect('/', '/admin');
        }
        Route::get('/permalink/{hash}/{locale?}', PermalinksRedirectController::class)
            ->name('permalink.redirect');

        Route::get('/invitations/accept/{token}', [AcceptInvitationController::class, 'show'])->name('invitation.accept');
        Route::post('/invitations/accept/{token}', [AcceptInvitationController::class, 'store'])->name('invitation.accept.store');
        Route::get('/login', [AuthenticatedSessionController::class, 'create'])
            ->name('login');

        Route::prefix('admin')->group(function () {
            Route::get('/email/verify', function ($request) {
                return view('auth.verify-email', ['request' => $request]);
            })->middleware('auth')->name('verification.notice');

            Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
                $request->fulfill();

                return redirect('/profile/settings');
            })->middleware(['auth', 'signed'])->name('verification.verify');

            Route::get('/email/verification-notification', function () {
                config('fabriq.models.user')::find(1)->sendEmailVerificationNotification();

                return 'ok';
            })->middleware(['auth', 'throttle:6,1'])->name('verification.send');

            Route::post('/support', SupportController::class)->middleware('auth')->name('support');

            Route::get('/', [SpaController::class, 'index'])->middleware('auth')->name('admin.index');
            Route::get('/{any}', [SpaController::class, 'index'])->where('any', '.*')->middleware('auth')->name('admin.any.index');
        });
    }

    /**
     * Register routes forPublic API endpoints.
     */
    public function all(): void
    {
        $this->forGlobalSections();
        $this->forMiscRoutes();
        $this->forArticles();
        $this->forContacts();
        $this->forBlockTypes();
        $this->forComments();
        $this->forEvents();
        $this->forFiles();
        $this->forImages();
        $this->forDownloads();
        $this->forMenus();
        $this->forPages();
        $this->forRoles();
        $this->forSmartBlocks();
        $this->forTags();
        $this->forUsers();
        $this->forVideos();
        $this->forNotifications();
        $this->forAuthenticatedUsers();
        $this->forConfig();
        $this->forAnalytics();
        $this->forPageSlugs();
        $this->forPagePaths();
        $this->forInvitations();
        $this->forPageBlocks();
        $this->forBlocks();
    }

    public function forApiProtected()
    {
        $this->forNotifications();
        $this->forAuthenticatedUsers();
        $this->forConfig();
    }

    public function forApiAdminProtected()
    {
        $this->forGlobalSections();
        $this->forMiscRoutes();
        $this->forArticles();
        $this->forContacts();
        $this->forBlockTypes();
        $this->forComments();
        $this->forEvents();
        $this->forFiles();
        $this->forImages();
        $this->forDownloads();
        $this->forMenus();
        $this->forPages();
        $this->forRoles();
        $this->forSmartBlocks();
        $this->forTags();
        $this->forUsers();
        $this->forVideos();
        $this->forPagePaths();
        $this->forInvitations();
        $this->forPreviews();
        $this->forPageBlocks();
        $this->forBlocks();
        $this->forAnalytics();
    }

    public function forPublicApi()
    {
        $this->forPublicGlobalSections();
        $this->forPageSlugs();
        $this->forImageSrcSet();
        Route::get('previews/{uuid}', [PagePreviewController::class, 'show'])->name('previews.show');
    }

    public function forDevProtected()
    {
        Route::post('bust-cache', [BustCacheController::class, 'store'])->name('bust-cache.store');
    }

    public function forGlobalSections(): void
    {
        Route::get('globals', [GlobalSectionController::class, 'index'])->name('globals.index');
        Route::get('globals/{handle}', [GlobalSectionController::class, 'show'])->name('globals.show');
        Route::put('globals/{handle}', [GlobalSectionController::class, 'update'])->name('globals.update');
    }

    public function forPublicGlobalSections(): void
    {
        Route::get('globals/{handle}', [PublicGlobalSectionController::class, 'show'])->name('globals.public.show');
    }

    public function forArticles(): void
    {
        Route::resource('articles', ArticleController::class);
    }

    public function forContacts(): void
    {
        Route::post('contacts/sort-contacts', ContactSortController::class)->name('contacts.sort');
        Route::resource('contacts', ContactController::class);
    }

    public function forPageBlocks(): void
    {
        Route::get('pages/{id}/blocks', [PageBlockController::class, 'index'])
            ->name('pages.blocks.index');
        Route::put('pages/{id}/blocks', [PageBlockController::class, 'update'])
            ->name('blocks.update');
    }

    public function forBlocks(): void
    {
        Route::get('blocks/{id}', [BlockController::class, 'show'])
            ->name('blocks.show');
    }

    public function forBlockTypes(): void
    {
        Route::resource('block-types', BlockTypeController::class);
    }

    public function forComments(): void
    {
        Route::get('{model}/{id}/comments', [CommentableController::class, 'index'])->name('comments.commentable.index');
        Route::post('{model}/{id}/comments', [CommentableController::class, 'store'])->name('comments.commentable.store');
        Route::patch('comments/{id}', [CommentController::class, 'update'])->name('comments.update');
        Route::delete('comments/{id}', [CommentController::class, 'destroy'])->name('comments.destroy');
    }

    public function forConfig(): void
    {
        Route::get('config', [ConfigController::class, 'index'])->name('config.index');
    }

    public function forAnalytics(): void
    {
        Route::get('seo-todos', PageTodoController::class)->name('analytics.page-seo');
        Route::get('web-analytics', WebAnalyticsController::class)->name('analytics.web-analytics');
        Route::get('search-console-analytics', SearchConsoleAnalyticsController::class)->name('analytics.search-console');
    }

    public function forEvents(): void
    {
        Route::resource('events', EventController::class);
    }

    public function forFiles(): void
    {
        Route::get('files', [FileController::class, 'index'])->name('files.index');
        Route::get('files/{id}', [FileController::class, 'show'])->name('files.show');
        Route::patch('files/{id}', [FileController::class, 'update'])->name('files.update');
        Route::delete('files/{id}', [FileController::class, 'destroy'])->name('files.destroy');
    }

    public function forImages(): void
    {
        Route::get('images/{id}/src-set', [ImageSourceSetController::class, 'show'])->name('images.src-set.show');
        Route::get('/{model}/{id}/images', [ImageableController::class, 'index'])->name('images.imageable.index');
        Route::post('/images/{id}/{model}', [ImageableController::class, 'store'])->name('images.imageable.store');
        Route::get('images', [ImageController::class, 'index'])->name('images.index');
        Route::get('images/{id}', [ImageController::class, 'show'])->name('images.show');
        Route::patch('images/{id}', [ImageController::class, 'update'])->name('images.update');
        Route::delete('images/{id}', [ImageController::class, 'destroy'])->name('images.destroy');
    }

    public function forDownloads(): void
    {
        Route::get('media/downloads/{uuid}', [MediaDownloadController::class, 'show'])->name('media.downloads.show');
        Route::get('downloads', [DownloadController::class, 'index'])->name('downloads.index');
        Route::get('downloads/{id}', [DownloadController::class, 'show'])->name('downloads.show');
    }

    public function forMiscRoutes(): void
    {
        Route::get('content-templates', [ContentTemplateController::class, 'index'])->name('content-templates.index');
        Route::get('templates', [ContentTemplateController::class, 'index'])->name('templates.index');
        Route::get('menus/{slug}/public', [MenuItemTreeController::class, 'show'])->name('menus.public.show');
        Route::get('{model}/count', [ModelCountController::class, 'show'])->name('model.count.show');

        // Uploads
        Route::post('uploads/images', [ImageUploadController::class, 'store'])->name('uploads.images.store');
        Route::post('uploads/files', [FileUploadController::class, 'store'])->name('uploads.files.store');
        Route::post('uploads/videos', [VideoUploadController::class, 'store'])->name('uploads.videos.store');
    }

    public function forMenus(): void
    {
        Route::get('menus', [MenuController::class, 'index'])->name('menus.index');
        Route::post('menus', [MenuController::class, 'store'])->name('menus.store');
        Route::get('menus/{id}', [MenuController::class, 'show'])->name('menus.show');
        Route::patch('menus/{id}', [MenuController::class, 'update'])->name('menus.update');
        Route::delete('menus/{id}', [MenuController::class, 'destroy'])->name('menus.destroy');
        Route::get('menus/{id}/items/tree', [MenuItemTreeController::class, 'index'])->name('menus.items.tree.index');
        Route::patch('menus/{id}/items/tree', [MenuItemTreeController::class, 'update'])->name('menus.items.tree.update');
        Route::post('/menus/{id}/items', [MenuItemController::class, 'store'])->name('menus.items.store');

        Route::get('menu-items/{id}', [MenuItemController::class, 'show'])->name('menu-items.show');
        Route::patch('menu-items/{id}', [MenuItemController::class, 'update'])->name('menu-items.update');
        Route::delete('menu-items/{id}', [MenuItemController::class, 'destroy'])->name('menu-items.destroy');
    }

    public function forPages(): void
    {
        Route::get('pages-tree', [PageTreeController::class, 'index'])->name('pages-tree.index');
        Route::patch('pages-tree', [PageTreeController::class, 'update'])->name('pages-tree.update');
        Route::get('pages/{slug}/live', [PageSlugsController::class, 'show'])->name('pages.live.show');
        Route::get('pages', [PageController::class, 'index'])->name('pages.index');
        Route::post('pages', [PageController::class, 'store'])->name('pages.store');
        Route::get('pages/{id}', [PageController::class, 'show'])->name('pages.show');
        Route::patch('pages/{id}', [PageController::class, 'update'])->name('pages.update');
        Route::delete('pages/{id}', [PageController::class, 'destroy'])->name('pages.destroy');
        Route::post('pages/{id}/clone', [ClonePageController::class, 'store'])->name('pages.clone.store');
    }

    public function forInvitations(): void
    {
        Route::post('invitations/{userId}', [InvitationController::class, 'store'])->name('invitations.store');
        Route::delete('invitations/{userId}', [InvitationController::class, 'destroy'])->name('invitations.destroy');
    }

    public function forPreviews(): void
    {
        Route::post('previews', [PagePreviewController::class, 'store'])->name('previews.store');
        Route::put('previews/{id}', [PagePreviewController::class, 'update'])->name('previews.update');
    }

    public function forPageSlugs()
    {
        Route::get('pages/{slug}/preview', [PageSlugPreviewController::class, 'show'])->name('pages.show.preview');
    }

    public function forRoles(): void
    {
        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
    }

    public function forSmartBlocks(): void
    {
        Route::resource('smart-blocks', SmartBlockController::class);
    }

    public function forTags(): void
    {
        Route::get('tags', [TagController::class, 'index'])->name('tags.index');
        Route::post('tags', [TagController::class, 'store'])->name('tags.store');
    }

    public function forAuthenticatedUsers(): void
    {
        Route::get('user', [AuthenticatedUserController::class, 'index'])->name('user.index');
        Route::patch('user', [AuthenticatedUserController::class, 'update'])->name('user.update');
        Route::post('user/image', [UserImageController::class, 'store'])->name('user.image.store');
        Route::delete('user/image', [UserImageController::class, 'destroy'])->name('user.image.destroy');
        Route::patch('user/self', [AuthenticatedUserController::class, 'update'])->name('user.self');
        Route::post('user/send-email-verification', [EmailVerificationController::class, 'store'])->name('user.send-email-verification.store');
    }

    public function forUsers()
    {
        Route::resource('users', UserController::class);
    }

    public function forNotifications()
    {
        Route::get('/user/notifications', [NotificationController::class, 'index'])->name('user.notifications.index');
        Route::patch('/user/notifications/{id}', [NotificationController::class, 'update'])->name('user.notifications.update');
    }

    public function forVideos(): void
    {
        Route::get('videos', [VideoController::class, 'index'])->name('videos.index');
        Route::get('videos/{id}', [VideoController::class, 'show'])->name('videos.show');
        Route::patch('videos/{id}', [VideoController::class, 'update'])->name('videos.update');
        Route::delete('videos/{id}', [VideoController::class, 'destroy'])->name('videos.destroy');
    }

    public function forImageSrcSet(): void
    {
        Route::get('images/{id}/src-set', [ImageSourceSetController::class, 'show'])->name('images.show.src-set');
    }

    public function forPagePaths(): void
    {
        Route::get('pages/{id}/paths', [PagePathController::class, 'index'])
            ->name('pages.paths.index')
            ->middleware('locale');
    }
}
