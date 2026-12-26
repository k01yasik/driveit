<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{
    AmpController,
    FavoriteController,
    PageController,
    UserPageController,
    UserAlbumsController,
    PublicUsersController,
    MessageController,
    NotificationController,
    MaintenanceReminderController,
    ImageUploadController,
    CommentController,
    DraftController,
    ReportController,
    AuthorPostController,
    Admin\OverviewController,
    Admin\ModerationController,
    Admin\PostsController,
    Admin\CommentsController,
    Admin\UsersController,
    Admin\JournalsController,
    Admin\RoutesController,
    Admin\ReportsController,
    Admin\StatisticsController,
    Admin\SettingsController,
    JournalPageController,
    RipController,
    AdminCommentController,
    PostController,
    SeoController,
    CategoryController,
    RatingController,
    PostStatsController,
    SearchController,
    TurboController,
    SitemapController,
    CalculatorController,
    Auth\LoginController
};

$pageNumberPattern = '[1-9][0-9]{0,8}';

// Главные страницы
Route::get('/', [PageController::class, 'home'])->name('page.home');
Route::get('/page/{id}', [PageController::class, 'homePaginate'])->where('id', $pageNumberPattern)->name('page.paginate');
Route::get('/about', [PageController::class, 'about'])->name('page.about');
Route::get('/rules', [PageController::class, 'rules'])->name('page.rules');

// Лучший контент
Route::prefix('best')->group(function () use ($pageNumberPattern) {
    Route::get('/rated', [PageController::class, 'bestRated'])->name('posts.rated');
    Route::get('/rated/{period}', [PageController::class, 'bestRatedByPeriod'])
        ->whereIn('period', ['week', 'month'])->name('posts.rated.period');
    Route::get('/rated/page/{id}', [PageController::class, 'ratedPaginate'])->where('id', $pageNumberPattern)->name('best.rated.paginate');
    Route::get('/views', [PageController::class, 'bestViews'])->name('posts.views');
    Route::get('/views/page/{id}', [PageController::class, 'viewsPaginate'])->where('id', $pageNumberPattern)->name('best.views.paginate');
    Route::get('/comments', [PageController::class, 'bestComments'])->name('posts.comments');
    Route::get('/comments/page/{id}', [PageController::class, 'commentsPaginate'])->where('id', $pageNumberPattern)->name('best.comments.paginate');
    Route::get('/of-the-month-by-comments', [PageController::class, 'bestCommentsByMonth'])->name('best.comments.month');
});

// Живые счётчики карточек (до /posts/{slug}, иначе перехватит slug "stats")
Route::get('/posts/stats', PostStatsController::class)->middleware('throttle:120,1')->name('posts.stats');

// Посты и категории
Route::prefix('posts')->group(function () use ($pageNumberPattern) {
    Route::get('/', [PageController::class, 'index'])->name('posts.index');
    Route::get('/page/{id}', [PageController::class, 'paginate'])->where('id', $pageNumberPattern)->name('posts.paginate');
    Route::get('/{slug}', [PageController::class, 'show'])->name('posts.show');
});

Route::prefix('category/{category}')->group(function () use ($pageNumberPattern) {
    Route::get('/', [CategoryController::class, 'show'])->name('category.show');
    Route::get('/page/{id}', [CategoryController::class, 'show'])->where('id', $pageNumberPattern)->name('category.paginate');
});

// Публичные статические страницы
Route::get('/pages/{slug}', [\App\Http\Controllers\PageShowController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')->name('pages.show');

// Автомобильные калькуляторы: растаможка, утильсбор, транспортный налог, ОСАГО, кредит и лизинг
Route::prefix('calculators')->name('calculators.')->group(function () {
    Route::get('/', [CalculatorController::class, 'index'])->name('index');
    Route::match(['get', 'post'], '/rastamozhka-avto', [CalculatorController::class, 'customs'])->name('customs');
    Route::match(['get', 'post'], '/utilizacionnyy-sbor', [CalculatorController::class, 'utilization'])->name('utilization');
    Route::match(['get', 'post'], '/transportnyy-nalog', [CalculatorController::class, 'transportTax'])->name('transport-tax');
    Route::match(['get', 'post'], '/osago', [CalculatorController::class, 'osago'])->name('osago');
    Route::match(['get', 'post'], '/avtokredit', [CalculatorController::class, 'credit'])->name('credit');
    Route::match(['get', 'post'], '/lizing', [CalculatorController::class, 'leasing'])->name('leasing');
    Route::match(['get', 'post'], '/shiny', [CalculatorController::class, 'tires'])->name('tires');
    Route::match(['get', 'post'], '/diski', [CalculatorController::class, 'disks'])->name('disks');
    Route::match(['get', 'post'], '/rashod-topliva', [CalculatorController::class, 'fuel'])->name('fuel');
    Route::match(['get', 'post'], '/stoimost-vladeniya', [CalculatorController::class, 'ownership'])->name('ownership');
    Route::match(['get', 'post'], '/gbo', [CalculatorController::class, 'gbo'])->name('gbo');
    Route::match(['get', 'post'], '/to', [CalculatorController::class, 'service'])->name('service');
});

// Публичная страница бортжурнала автомобиля
Route::get('/journals/{car}', [JournalPageController::class, 'show'])->whereNumber('car')->name('journals.show');

// Аутентификация пользователей
Route::prefix('login')->group(function () {
    Route::get('/facebook', [LoginController::class, 'redirectToProviderFacebook'])->name('login.facebook');
    Route::get('/facebook/callback', [LoginController::class, 'handleProviderCallbackFacebook']);
    Route::get('/google', [LoginController::class, 'redirectToProviderGoogle'])->name('login.google');
    Route::get('/google/callback', [LoginController::class, 'handleProviderCallbackGoogle']);
});

Auth::routes(['verify' => true]);

// Двухфакторная аутентификация: шаг входа
Route::get('/two-factor/challenge', [\App\Http\Controllers\Auth\TwoFactorChallengeController::class, 'show'])->name('two-factor.challenge');
Route::post('/two-factor/challenge', [\App\Http\Controllers\Auth\TwoFactorChallengeController::class, 'verify'])->name('two-factor.challenge.verify');
Route::post('/two-factor/cancel', [\App\Http\Controllers\Auth\TwoFactorChallengeController::class, 'cancel'])->name('two-factor.cancel');

// Пользовательские маршруты
Route::middleware(['auth', 'verified'])->prefix('user')->group(function () {
    // Профиль пользователя
    Route::get('/{username}', [UserPageController::class, 'index'])->middleware('public')->name('user.profile');
    Route::get('/{username}/settings', [UserPageController::class, 'settings'])->middleware('current')->name('user.settings');
    Route::middleware('current')->prefix('{username}/two-factor')->name('user.two-factor')->group(function () {
        Route::get('/', [\App\Http\Controllers\TwoFactorController::class, 'show'])->name('');
        Route::post('/setup', [\App\Http\Controllers\TwoFactorController::class, 'setup'])->name('.setup');
        Route::post('/confirm', [\App\Http\Controllers\TwoFactorController::class, 'confirm'])->name('.confirm');
        Route::post('/disable', [\App\Http\Controllers\TwoFactorController::class, 'disable'])->name('.disable');
        Route::post('/recovery-codes', [\App\Http\Controllers\TwoFactorController::class, 'recoveryCodes'])->name('.recovery-codes');
    });
    Route::patch('/{username}/settings', [UserPageController::class, 'updateSettings'])
        ->middleware('current')->name('user.settings.update');
    Route::post('/{username}/settings/notifications', [UserPageController::class, 'updateNotifications'])
        ->middleware('current')->name('user.settings.notifications');
    Route::patch('/{username}/profile', [UserPageController::class, 'updateProfile'])
        ->middleware('current')->name('user.profile.update');
    Route::post('/{username}/cover', [UserPageController::class, 'uploadCover'])
        ->middleware('current')->name('user.cover.upload');
    Route::post('/{username}/garage', [UserPageController::class, 'addCar'])
        ->middleware('current')->name('user.garage.store');
    Route::patch('/{username}/garage/{car}', [UserPageController::class, 'updateCar'])
        ->middleware('current')->whereNumber('car')->name('user.garage.update');
    Route::delete('/{username}/garage/{car}', [UserPageController::class, 'removeCar'])
        ->middleware('current')->whereNumber('car')->name('user.garage.destroy');

    Route::middleware('current')->prefix('{username}/maintenance')->name('user.maintenance.')->group(function () {
        Route::get('/', [MaintenanceReminderController::class, 'index'])->name('index');
        Route::patch('/{car}/odometer', [MaintenanceReminderController::class, 'updateOdometer'])
            ->whereNumber('car')->name('odometer');
        Route::post('/{car}/reminders', [MaintenanceReminderController::class, 'store'])
            ->whereNumber('car')->name('store');
        Route::patch('/reminders/{reminder}', [MaintenanceReminderController::class, 'update'])
            ->whereNumber('reminder')->name('update');
        Route::patch('/reminders/{reminder}/complete', [MaintenanceReminderController::class, 'complete'])
            ->whereNumber('reminder')->name('complete');
        Route::delete('/reminders/{reminder}', [MaintenanceReminderController::class, 'destroy'])
            ->whereNumber('reminder')->name('destroy');
    });

    // Альбомы
    Route::middleware('public')->prefix('{username}/albums')->group(function () {
        Route::get('/', [UserAlbumsController::class, 'index'])->name('user.albums.index');

        Route::middleware('current')->group(function () {
            Route::get('/create', [UserAlbumsController::class, 'create'])->name('user.albums.create');
            Route::post('/', [UserAlbumsController::class, 'store'])->name('user.albums.store');
            Route::get('/{albumname}/edit', [UserAlbumsController::class, 'edit'])->name('user.albums.edit');
            Route::put('/{albumname}', [UserAlbumsController::class, 'update'])->name('user.albums.update');
            Route::patch('/{albumname}/cover', [UserAlbumsController::class, 'setCover'])->name('user.albums.cover');
            Route::delete('/{albumname}', [UserAlbumsController::class, 'destroy'])->name('user.albums.destroy');
        });

        Route::get('/{albumname}', [UserAlbumsController::class, 'show'])->name('user.albums.show');
    });

    // Избранное
    Route::post('/favorite/add', [FavoriteController::class, 'addFavorite'])->name('user.favorite.add');
    Route::post('/favorite/remove', [FavoriteController::class, 'removeFavorite'])->name('user.favorite.remove');

    // Друзья
    Route::prefix('friends')->group(function () {
        Route::get('/{username}', [UserPageController::class, 'friends'])->middleware('public')->name('user.friends');
        Route::post('/add', [PublicUsersController::class, 'store'])->name('users.store');
        Route::post('/requests', [UserPageController::class, 'update'])->name('user.requests.confirmation');

        Route::middleware('current')->group(function () {
            Route::get('/{username}/requests', [UserPageController::class, 'requests'])->name('user.requests');
            Route::delete('/{username}/requests/{id}', [UserPageController::class, 'dismissRequest'])
                ->whereNumber('id')->name('user.requests.destroy');
            Route::delete('/{username}/friends/{id}', [UserPageController::class, 'removeFriend'])
                ->whereNumber('id')->name('user.friends.destroy');
            Route::get('/{username}/add', [PublicUsersController::class, 'index'])->name('users');
        });
    });

    // Сообщения
    Route::middleware('current')->prefix('{username}/messages')->group(function () {
        Route::get('/', [UserPageController::class, 'messages'])->name('user.messages');
        Route::get('/{friend}', [UserPageController::class, 'friendMessages'])->name('user.friend.messages');
        Route::post('/store', [MessageController::class, 'store'])->name('message.store');
        Route::patch('/{friend}/read', [UserPageController::class, 'readMessage'])->name('message.read');
    });

    // Уведомления: только для владельца профиля
    Route::middleware('current')->prefix('{username}/notifications')->group(function () {
        Route::post('/read-all', [NotificationController::class, 'readAll'])->name('user.notifications.read-all');
        Route::get('/', [NotificationController::class, 'index'])->name('user.notifications');
        Route::get('/{notification}', [NotificationController::class, 'show'])->name('user.notifications.show');
    });

    Route::middleware('current')->prefix('{username}/posts')->name('user.posts.')->group(function () {
        Route::get('/', [AuthorPostController::class, 'index'])->name('index');
        Route::get('/create', [AuthorPostController::class, 'create'])->name('create');
        Route::post('/', [AuthorPostController::class, 'store'])->name('store');

        Route::prefix('{post}')->where(['post' => '[0-9]+'])->middleware('can:manage,post')->group(function () {
            Route::get('/edit', [AuthorPostController::class, 'edit'])->name('edit');
            Route::put('/', [AuthorPostController::class, 'update'])->name('update');
            Route::put('/unpublish', [AuthorPostController::class, 'unpublish'])->name('unpublish');
        });
    });

    // Черновики
    Route::middleware('current')->prefix('{username}/drafts')->name('draft.')->group(function () {
        Route::get('/', [DraftController::class, 'index'])->name('index');
        Route::post('/', [DraftController::class, 'store'])->name('store');
        Route::get('/{draft}', [DraftController::class, 'show'])->whereNumber('draft')->name('show');
    });

    // Изображения
    Route::delete('/image/delete', [ImageUploadController::class, 'deleteImage'])->name('user.image.delete');
    Route::post('/image/upload', [ImageUploadController::class, 'uploadBodyImage'])->name('user.image.upload');
    Route::post('/avatar/upload', [ImageUploadController::class, 'uploadAvatar'])->name('user.avatar.upload');
    Route::post('/albums/image/upload', [ImageUploadController::class, 'uploadToAlbum'])->name('user.albums.image.upload');

    // Комментарии
    Route::middleware('current')->group(function () {
        Route::get('/{username}/comment/{comment}/edit', [CommentController::class, 'edit'])->whereNumber('comment')->name('user.comment.edit');
        Route::patch('/{username}/comment/{comment}', [CommentController::class, 'update'])->whereNumber('comment')->name('user.comment.update');
    });
});

// Админ панель
Route::middleware(['auth', 'role:admin|moderator'])->prefix('admin')->group(function () use ($pageNumberPattern) {
    Route::get('/', [OverviewController::class, 'index'])->name('admin.index');
    Route::get('/moderation', [ModerationController::class, 'index'])->name('admin.moderation');

    Route::middleware('admin.only')->prefix('categories')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\CategoriesController::class, 'index'])->name('admin.categories');
        Route::post('/', [\App\Http\Controllers\Admin\CategoriesController::class, 'store'])->name('admin.categories.store');
        Route::put('/{category}', [\App\Http\Controllers\Admin\CategoriesController::class, 'update'])->name('admin.categories.update');
        Route::delete('/{category}', [\App\Http\Controllers\Admin\CategoriesController::class, 'destroy'])->name('admin.categories.destroy');
    });

    Route::middleware('admin.only')->prefix('pages')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\PagesController::class, 'index'])->name('admin.pages');
        Route::post('/', [\App\Http\Controllers\Admin\PagesController::class, 'store'])->name('admin.pages.store');
        Route::put('/{page}', [\App\Http\Controllers\Admin\PagesController::class, 'update'])->name('admin.pages.update');
        Route::delete('/{page}', [\App\Http\Controllers\Admin\PagesController::class, 'destroy'])->name('admin.pages.destroy');
    });

    Route::middleware('admin.only')->prefix('media')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\MediaController::class, 'index'])->name('admin.media');
        Route::post('/', [\App\Http\Controllers\Admin\MediaController::class, 'store'])->name('admin.media.store');
        Route::patch('/', [\App\Http\Controllers\Admin\MediaController::class, 'rename'])->name('admin.media.rename');
        Route::delete('/', [\App\Http\Controllers\Admin\MediaController::class, 'destroy'])->name('admin.media.destroy');
    });

    Route::middleware('admin.only')->prefix('content')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\ContentController::class, 'index'])->name('admin.content');
        Route::post('/settings', [\App\Http\Controllers\Admin\ContentController::class, 'updateSettings'])->name('admin.content.settings');
        Route::post('/navigation', [\App\Http\Controllers\Admin\ContentController::class, 'storeNavigation'])->name('admin.content.navigation.store');
        Route::put('/navigation/{item}', [\App\Http\Controllers\Admin\ContentController::class, 'updateNavigation'])->name('admin.content.navigation.update');
        Route::delete('/navigation/{item}', [\App\Http\Controllers\Admin\ContentController::class, 'destroyNavigation'])->name('admin.content.navigation.destroy');
        Route::post('/social', [\App\Http\Controllers\Admin\ContentController::class, 'storeSocial'])->name('admin.content.social.store');
        Route::put('/social/{social}', [\App\Http\Controllers\Admin\ContentController::class, 'updateSocial'])->name('admin.content.social.update');
        Route::delete('/social/{social}', [\App\Http\Controllers\Admin\ContentController::class, 'destroySocial'])->name('admin.content.social.destroy');
    });

    // Управление пользователями (только администратор)
    Route::middleware('admin.only')->prefix('users')->group(function () {
        Route::get('/', [UsersController::class, 'index'])->name('admin.users');
        Route::get('/create', [UsersController::class, 'create'])->name('admin.users.create');
        Route::post('/', [UsersController::class, 'store'])->name('admin.users.store');
        Route::get('/verified', [UsersController::class, 'verified'])->name('admin.verified');
        Route::get('/unverified', [UsersController::class, 'unverified'])->name('admin.unverified');
        Route::get('/banned', [UsersController::class, 'banned'])->name('admin.banned');
        Route::post('/bulk', [UsersController::class, 'bulk'])->name('admin.users.bulk');
        Route::get('/{username}', [UsersController::class, 'show'])->name('admin.user.show');
        Route::get('/{username}/edit', [UsersController::class, 'edit'])->name('admin.user.edit');
        Route::put('/{username}', [UsersController::class, 'update'])->name('admin.user.update');
        Route::delete('/{username}', [UsersController::class, 'destroy'])->name('admin.user.destroy');
        Route::post('/{username}/verify-email', [UsersController::class, 'verifyEmail'])->name('admin.user.verify');
        Route::post('/{username}/resend-verification', [UsersController::class, 'resendVerification'])->name('admin.user.resend');
        Route::post('/{username}/reset-password', [UsersController::class, 'resetPassword'])->name('admin.user.reset-password');
        Route::delete('/{username}/sessions', [\App\Http\Controllers\Admin\SessionsController::class, 'destroyUser'])->name('admin.user.sessions.destroy');
        Route::get('/{username}/delete', [UsersController::class, 'delete'])->name('admin.user.delete');
    });

    // Активные сеансы и журнал действий (только администратор)
    Route::middleware('admin.only')->group(function () {
        Route::get('/sessions', [\App\Http\Controllers\Admin\SessionsController::class, 'index'])->name('admin.sessions');
        Route::delete('/sessions/{session}', [\App\Http\Controllers\Admin\SessionsController::class, 'destroy'])->name('admin.sessions.destroy');
        Route::get('/logs', [\App\Http\Controllers\Admin\LogsController::class, 'index'])->name('admin.logs');
        Route::get('/system', [\App\Http\Controllers\Admin\SystemController::class, 'index'])->name('admin.system');
        Route::post('/system/check', [\App\Http\Controllers\Admin\SystemController::class, 'check'])->name('admin.system.check');
        Route::post('/system/clear-failed', [\App\Http\Controllers\Admin\SystemController::class, 'clearFailed'])->name('admin.system.clear-failed');
    });

    // Баны
    Route::middleware('admin.only')->prefix('rips')->group(function () {
        Route::post('/', [RipController::class, 'store'])->name('admin.user.ban');
        Route::delete('/', [RipController::class, 'destroy'])->name('admin.user.unban');
    });

    // Управление постами
    Route::prefix('posts')->group(function () use ($pageNumberPattern) {
        Route::get('/', [PostsController::class, 'index'])->name('admin.posts');
        Route::get('/page/{id}', [PostsController::class, 'index'])->where('id', $pageNumberPattern)->name('admin.posts.paginate');
        Route::get('/create', [PostController::class, 'create'])->name('admin.posts.create');
        Route::post('/', [PostController::class, 'store'])->name('admin.posts.store');
        Route::get('/{id}/edit', [PostController::class, 'edit'])->name('admin.posts.edit');
        Route::get('/{id}/edit/html', [PostController::class, 'editHtml'])->name('admin.posts.html');
        Route::put('/{id}/publish', [PostController::class, 'publish'])->whereNumber('id')->name('admin.posts.publish');
        Route::put('/{id}/unpublish', [PostController::class, 'unpublish'])->whereNumber('id')->name('admin.posts.unpublish');
        Route::put('/{id}/archive', [PostController::class, 'archive'])->whereNumber('id')->name('admin.posts.archive');
        Route::put('/{id}/restore', [PostController::class, 'restore'])->whereNumber('id')->name('admin.posts.restore');
        Route::post('/bulk', [PostsController::class, 'bulk'])->name('admin.posts.bulk');
        Route::post('/{id}/moderation', [PostsController::class, 'moderation'])->whereNumber('id')->name('admin.posts.moderation');
        Route::put('/html/{id}', [PostController::class, 'updateHtml'])->whereNumber('id')->name('admin.posts.html.update');
        Route::put('/{id}', [PostController::class, 'update'])->name('admin.posts.update');
        Route::get('/{id}', [PostController::class, 'show'])->name('admin.posts.show');

        // Изображения постов
        Route::post('/image-upload', [ImageUploadController::class, 'uploadPostImage'])->name('admin.posts.image.upload');
    });

    // Управление комментариями
    Route::prefix('comments')->group(function () use ($pageNumberPattern) {
        Route::get('/', [CommentsController::class, 'index'])->name('admin.comments');
        Route::get('/page/{id}', [CommentsController::class, 'index'])->where('id', $pageNumberPattern)->name('admin.comments.paginate');
        Route::put('/publish', [AdminCommentController::class, 'publish'])->name('admin.comments.publish');
        Route::post('/bulk', [CommentsController::class, 'bulk'])->name('admin.comments.bulk');
        Route::get('/published', [CommentsController::class, 'published'])->name('admin.comments.published');
        Route::get('/unpublished', [CommentsController::class, 'unpublished'])->name('admin.comments.unpublished');
        Route::get('/hidden', [CommentsController::class, 'hidden'])->name('admin.comments.hidden');
        Route::get('/spam', [CommentsController::class, 'spam'])->name('admin.comments.spam');
        Route::post('/{comment}/status', [CommentsController::class, 'status'])->whereNumber('comment')->name('admin.comments.status');
        Route::get('/{comment}/edit', [AdminCommentController::class, 'edit'])->whereNumber('comment')->name('admin.comment.edit');
        Route::patch('/{comment}', [AdminCommentController::class, 'update'])->whereNumber('comment')->name('admin.comment.update');
    });

    // Бортжурналы, маршруты, жалобы, статистика
    Route::get('/journals', [JournalsController::class, 'index'])->name('admin.journals');
    Route::get('/journals/create', [JournalsController::class, 'create'])->name('admin.journals.create');
    Route::post('/journals', [JournalsController::class, 'store'])->name('admin.journals.store');
    Route::post('/journals/bulk', [JournalsController::class, 'bulk'])->name('admin.journals.bulk');
    Route::get('/journals/{car}', [JournalsController::class, 'show'])->whereNumber('car')->name('admin.journals.show');
    Route::get('/journals/{car}/edit', [JournalsController::class, 'edit'])->whereNumber('car')->name('admin.journals.edit');
    Route::patch('/journals/{car}', [JournalsController::class, 'update'])->whereNumber('car')->name('admin.journals.update');
    Route::post('/journals/{car}/status', [JournalsController::class, 'status'])->whereNumber('car')->name('admin.journals.status');
    Route::get('/routes', [RoutesController::class, 'index'])->name('admin.routes');
    Route::get('/routes/create', [RoutesController::class, 'create'])->name('admin.routes.create');
    Route::post('/routes', [RoutesController::class, 'store'])->name('admin.routes.store');
    Route::post('/routes/bulk', [RoutesController::class, 'bulk'])->name('admin.routes.bulk');
    Route::get('/routes/{id}/edit', [RoutesController::class, 'edit'])->whereNumber('id')->name('admin.routes.edit');
    Route::post('/routes/{id}', [RoutesController::class, 'update'])->whereNumber('id')->name('admin.routes.update');
    Route::get('/reports', [ReportsController::class, 'index'])->name('admin.reports');
    Route::get('/reports/{report}', [ReportsController::class, 'show'])->whereNumber('report')->name('admin.reports.show');
    Route::post('/reports/{report}/take', [ReportsController::class, 'take'])->whereNumber('report')->name('admin.reports.take');
    Route::post('/reports/{report}/assign', [ReportsController::class, 'assign'])->whereNumber('report')->name('admin.reports.assign');
    Route::post('/reports/{report}/confirm', [ReportsController::class, 'confirm'])->whereNumber('report')->name('admin.reports.confirm');
    Route::post('/reports/{report}/reject', [ReportsController::class, 'reject'])->whereNumber('report')->name('admin.reports.reject');
    Route::get('/statistics', [StatisticsController::class, 'index'])->middleware('admin.only')->name('admin.statistics');
    Route::get('/statistics/export', [StatisticsController::class, 'export'])->middleware('admin.only')->name('admin.statistics.export');

    // SEO
    Route::middleware('admin.only')->prefix('seo')->group(function () {
        Route::get('/', [SeoController::class, 'index'])->name('admin.seo');
        Route::get('/create', [SeoController::class, 'create'])->name('seo.create');
        Route::post('/', [SeoController::class, 'store'])->name('seo.store');
        Route::get('/templates', [SeoController::class, 'templates'])->name('admin.seo.templates');
        Route::get('/templates/preview', [SeoController::class, 'templatesPreview'])->name('admin.seo.templates.preview');
        Route::post('/templates', [SeoController::class, 'updateTemplates'])->name('admin.seo.templates.update');
        Route::get('/redirects', [SeoController::class, 'redirects'])->name('admin.seo.redirects');
        Route::post('/redirects', [SeoController::class, 'storeRedirect'])->name('admin.seo.redirects.store');
        Route::post('/redirects/{id}/toggle', [SeoController::class, 'toggleRedirect'])->whereNumber('id')->name('admin.seo.redirects.toggle');
        Route::put('/redirects/{id}', [SeoController::class, 'updateRedirect'])->whereNumber('id')->name('admin.seo.redirects.update');
        Route::delete('/redirects/{id}', [SeoController::class, 'destroyRedirect'])->whereNumber('id')->name('admin.seo.redirects.destroy');
        Route::get('/sitemap', [SeoController::class, 'sitemap'])->name('admin.seo.sitemap');
        Route::post('/sitemap', [SeoController::class, 'updateSitemap'])->name('admin.seo.sitemap.update');
        Route::post('/sitemap/check', [SeoController::class, 'checkSitemap'])->name('admin.seo.sitemap.check');
        Route::get('/robots', [SeoController::class, 'robots'])->name('admin.seo.robots');
        Route::post('/robots', [SeoController::class, 'updateRobots'])->name('admin.seo.robots.update');
        Route::post('/robots/{id}/restore', [SeoController::class, 'restoreRobots'])->whereNumber('id')->name('admin.seo.robots.restore');
        Route::post('/check', [SeoController::class, 'check'])->name('admin.seo.check');
        Route::get('/{id}', [SeoController::class, 'show'])->whereNumber('id')->name('seo.show');
        Route::get('/{id}/edit', [SeoController::class, 'edit'])->whereNumber('id')->name('seo.edit');
        Route::put('/{id}', [SeoController::class, 'update'])->whereNumber('id')->name('seo.update');
        Route::delete('/{id}', [SeoController::class, 'destroy'])->whereNumber('id')->name('seo.destroy');
    });

    // Настройки (6 вкладок)
    Route::middleware('admin.only')->prefix('settings')->group(function () {
        Route::get('/', [SettingsController::class, 'general'])->name('admin.settings');
        Route::get('/publications', [SettingsController::class, 'publications'])->name('admin.settings.publications');
        Route::get('/moderation', [SettingsController::class, 'moderation'])->name('admin.settings.moderation');
        Route::get('/notifications', [SettingsController::class, 'notifications'])->name('admin.settings.notifications');
        Route::get('/security', [SettingsController::class, 'security'])->name('admin.settings.security');
        Route::get('/integrations', [SettingsController::class, 'integrations'])->name('admin.settings.integrations');
        Route::post('/test-mail', [SettingsController::class, 'testMail'])->name('admin.settings.test-mail');
        Route::post('/integrations/check', [SettingsController::class, 'checkIntegrations'])->name('admin.settings.integrations.check');
        Route::post('/stop-words/delete', [SettingsController::class, 'deleteStopWord'])->name('admin.settings.stop-word.delete');
        Route::post('/{tab}', [SettingsController::class, 'update'])
            ->whereIn('tab', ['general', 'publications', 'moderation', 'notifications', 'security', 'integrations'])
            ->name('admin.settings.update');
    });
});

Route::middleware('auth')->group(function () {
    Route::post('/posts/{post}/comments', [CommentController::class, 'store'])->where('post', '[1-9][0-9]*');
    Route::post('/comment/store', [CommentController::class, 'store'])->name('comment.store');
    Route::post('/reports', [ReportController::class, 'store'])->middleware('throttle:5,10')->name('reports.store');
    Route::post('/rating/post', [RatingController::class, 'update'])->name('rating.post');
});

// Разное
Route::get('/amp/{slug}', [AmpController::class, 'show'])->name('amp.show');
Route::get('/search', [SearchController::class, 'index'])->name('search.index');
Route::get('/search/suggest', [SearchController::class, 'suggest'])->middleware('throttle:60,1')->name('search.suggest');
Route::get('/turbo.rss', [TurboController::class, 'index']);
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// 404
Route::fallback([PageController::class, 'notFound']);