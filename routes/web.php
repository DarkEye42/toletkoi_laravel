<?php

use App\Http\Controllers\Admin\AdminBlogController;
use App\Http\Controllers\Admin\AdminCareerController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminCmsPageController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminFinanceController;
use App\Http\Controllers\Admin\AdminFunnelAnalyticsController;
use App\Http\Controllers\Admin\AdminKoiFindController;
use App\Http\Controllers\Admin\AdminListingController;
use App\Http\Controllers\Admin\AdminMediaController;
use App\Http\Controllers\Admin\AdminPromoCodeController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Admin\AdminTestimonialController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AdminVerificationController;
use App\Http\Controllers\Admin\AdminVerificationTypeController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\SocialLoginController;
use App\Http\Controllers\BarikoiMapController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CareerController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\JobFeedController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\ListingUrlResolverController;
use App\Http\Controllers\MapSearchController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentCallbackController;
use App\Http\Controllers\ReferralRedirectController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\User\ActivityController;
use App\Http\Controllers\User\CompareController;
use App\Http\Controllers\User\ConversationController;
use App\Http\Controllers\User\CreditController;
use App\Http\Controllers\User\DashboardController;
use App\Http\Controllers\User\FavoriteController;
use App\Http\Controllers\User\FunnelAnalyticsController;
use App\Http\Controllers\User\InquiryController;
use App\Http\Controllers\User\InvitationController;
use App\Http\Controllers\User\KoiFindApplicationController;
use App\Http\Controllers\User\KoiFindBountyController;
use App\Http\Controllers\User\KoiFindController;
use App\Http\Controllers\User\ListingAnalyticsController;
use App\Http\Controllers\User\ListingManageController;
use App\Http\Controllers\User\ListingPromotionController;
use App\Http\Controllers\User\NotificationController;
use App\Http\Controllers\User\PaymentHistoryController;
use App\Http\Controllers\User\PhoneVerificationController;
use App\Http\Controllers\User\ProfileController;
use App\Http\Controllers\User\RoleSwitchController;
use App\Http\Controllers\User\SavedSearchController;
use App\Http\Controllers\User\SearchHistoryController;
use App\Http\Controllers\User\SubscriptionController;
use App\Http\Controllers\User\SupportController;
use App\Http\Controllers\User\TenantRentalController;
use App\Http\Controllers\User\VerificationController;
use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\Listing;
use App\Models\PropertyType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;

/*
|--------------------------------------------------------------------------
| Public Routes (Guest & Authenticated)
|--------------------------------------------------------------------------
*/

// Homepage
Route::get('/', [HomeController::class, 'index'])->name('home');

// Property Search & Listings
Route::get('/search', [SearchController::class, 'index'])->name('search');
Route::get('/search/map', [MapSearchController::class, 'index'])->name('search.map');
Route::get('/listings', [ListingController::class, 'index'])->name('listings.index');

// Canonical public listing URL: /listing/{district}/{area}/{category}/{slug}/{post_id}
// One deterministic resolver handles both the canonical format (numeric ID
// last) and legacy URLs (old slug last) — see ListingUrlResolverController.
// Note: Laravel keys routes by method+URI, so two routes with this URI cannot
// both exist. All public listing URL generation uses route('listing.resolve').
Route::get('/listing/{district}/{area}/{category}/{slug}/{post_id}', ListingUrlResolverController::class)
    ->name('listing.resolve');

// KoiFind Job Feed
Route::get('/jobs', [JobFeedController::class, 'index'])->name('jobs.index');

// KoiFind job detail and hunter actions (login required)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/jobs/{slug}/{koifindRequest}', [JobFeedController::class, 'show'])->name('jobs.show');
    Route::post('/jobs/{koifindRequest}/apply', [JobFeedController::class, 'apply'])->name('jobs.apply');
    Route::post('/jobs/{koifindRequest}/candidates', [JobFeedController::class, 'storeCandidate'])
        ->name('jobs.candidates.store');
});

// Area-based pages (SEO)
Route::get('/division/{division:slug}', [HomeController::class, 'division'])->name('division.show');
Route::get('/division/{division:slug}/district/{district:slug}', [HomeController::class, 'district'])->name('district.show');
Route::get('/division/{division:slug}/district/{district:slug}/area/{area:slug}', [HomeController::class, 'area'])->name('area.show');

// Property type pages (SEO)
Route::get('/property-type/{propertyType:slug}', [HomeController::class, 'propertyType'])->name('property-type.show');

// Location search API (AJAX)
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/api/locations/search', [HomeController::class, 'searchLocations'])->name('api.locations.search');
});

// Barikoi Maps API proxy (server-side so the key is never called directly from JS)
Route::middleware('throttle:120,1')->prefix('api/maps')->name('api.maps.')->group(function () {
    Route::get('/config', [BarikoiMapController::class, 'config'])->name('config');
    Route::get('/autocomplete', [BarikoiMapController::class, 'autocomplete'])->name('autocomplete');
    Route::get('/geocode', [BarikoiMapController::class, 'geocode'])->name('geocode');
    Route::get('/reverse-geocode', [BarikoiMapController::class, 'reverseGeocode'])->name('reverse-geocode');
});

// Legal & Content Pages
Route::get('/page/{slug}', [PageController::class, 'show'])->name('pages.show');
Route::get('/pricing', [PageController::class, 'pricing'])->name('pricing');
Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/faq', [PageController::class, 'faq'])->name('faq');

// Blog / Articles (homepage links here)
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/careers', [CareerController::class, 'index'])->name('careers.index');
Route::get('/careers/{opening:slug}', [CareerController::class, 'show'])->name('careers.show');
Route::post('/careers/{opening:slug}/apply', [CareerController::class, 'apply'])->name('careers.apply');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');
Route::post('/blog/{slug}/comments', [BlogController::class, 'storeComment'])->middleware('auth')->name('blog.comments.store');

// SEO: Sitemap
Route::get('/sitemap.xml', function () {
    $generator = app(\App\Services\ListingUrlGenerator::class);
    $propertyTypes = PropertyType::orderBy('id')->get();

    $xml = '<?xml version="1.0" encoding="UTF-8"?>';
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    $xml .= '<url><loc>'.url('/').'</loc><changefreq>daily</changefreq><priority>1.0</priority></url>';
    $xml .= '<url><loc>'.url('/pricing').'</loc><changefreq>weekly</changefreq><priority>0.8</priority></url>';
    $xml .= '<url><loc>'.url('/about').'</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>';
    $xml .= '<url><loc>'.url('/contact').'</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>';
    $xml .= '<url><loc>'.url('/faq').'</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>';

    // Published listings only, chunked with eager-loaded relations so the
    // sitemap never emits an N+1 storm. Only the current canonical URL is
    // emitted — historical aliases are never listed.
    Listing::query()
        ->published()
        ->with(\App\Services\ListingUrlGenerator::RELATIONS)
        ->select(['id', 'district_id', 'area_id', 'property_type_id', 'slug', 'updated_at'])
        ->orderBy('id')
        ->chunk(500, function ($listings) use (&$xml, $generator) {
            foreach ($listings as $listing) {
                $params = $generator->paramsFor($listing);

                if ($params === null) {
                    continue;
                }

                $lastmod = $listing->updated_at?->format('Y-m-d');
                $xml .= '<url><loc>'.e($generator->for($listing)).'</loc>'
                    .($lastmod ? '<lastmod>'.$lastmod.'</lastmod>' : '')
                    .'<changefreq>weekly</changefreq><priority>0.8</priority></url>';
            }
        });

    foreach ($propertyTypes as $type) {
        $xml .= '<url><loc>'.url('/property-type/'.$type->slug).'</loc><changefreq>weekly</changefreq><priority>0.7</priority></url>';
    }

    $xml .= '</urlset>';

    return response($xml, 200)->header('Content-Type', 'application/xml');
})->name('sitemap');

/*
|--------------------------------------------------------------------------
| Authentication Routes (Guest Only)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    // Registration
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:10,1')->name('register.store');

    Route::get('/r/{code}', [ReferralRedirectController::class, '__invoke'])->name('referral.redirect');

    // Login
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1')->name('login.store');

    // Password Reset
    Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'reset'])->name('password.update');

    // Social Login
    Route::get('/login/{provider}', [SocialLoginController::class, 'redirect'])->name('social.redirect');
    Route::get('/login/{provider}/callback', [SocialLoginController::class, 'callback'])->name('social.callback');
});

// Email Verification
Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

/*
|--------------------------------------------------------------------------
| Authenticated User Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->prefix('dashboard')->name('dashboard.')->group(function () {
    // Dashboard Home
    Route::get('/', [DashboardController::class, 'index'])->name('index');

    // Profile Management
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/preferences', [ProfileController::class, 'updatePreferences'])->name('profile.preferences');
    Route::post('/role/switch', [RoleSwitchController::class, 'switch'])->name('role.switch');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Listing Management (owner-protected)
    Route::get('/listings', [ListingManageController::class, 'index'])->name('listings.index');
    Route::get('/listings/create', [ListingManageController::class, 'create'])->name('listings.create');
    Route::post('/listings', [ListingManageController::class, 'store'])->name('listings.store');
    Route::get('/listings/{listing}', [ListingManageController::class, 'show'])->name('listings.show')->middleware('listing.owner');
    Route::get('/listings/{listing}/analytics', [ListingAnalyticsController::class, 'show'])->name('listings.analytics')->middleware('listing.owner');
    Route::get('/listings/{listing}/edit', [ListingManageController::class, 'edit'])->name('listings.edit')->middleware('listing.owner');
    Route::put('/listings/{listing}', [ListingManageController::class, 'update'])->name('listings.update')->middleware('listing.owner');
    Route::delete('/listings/{listing}', [ListingManageController::class, 'destroy'])->name('listings.destroy')->middleware('listing.owner');
    Route::post('/listings/{listing}/duplicate', [ListingManageController::class, 'duplicate'])->name('listings.duplicate')->middleware('listing.owner');
    Route::post('/listings/{listing}/reactivate', [ListingManageController::class, 'reactivate'])->name('listings.reactivate')->middleware('listing.owner');

    // Listing promotions (owner-only)
    Route::get('/listings/{listing}/promote', [ListingPromotionController::class, 'show'])->name('listings.promote');
    Route::post('/listings/{listing}/promote', [ListingPromotionController::class, 'checkout'])->name('listings.promote.checkout');

    // Listing image management (owner-only)
    Route::middleware(['listing.owner', 'throttle:30,1'])->group(function () {
        Route::post('/listings/{listing}/images', [ListingManageController::class, 'addImages'])->name('listings.images.store');
        Route::delete('/listings/{listing}/images/{image}', [ListingManageController::class, 'deleteImage'])->name('listings.images.destroy');
        Route::post('/listings/{listing}/images/{image}/primary', [ListingManageController::class, 'setPrimaryImage'])->name('listings.images.primary');
        Route::post('/listings/{listing}/images/reorder', [ListingManageController::class, 'reorderImages'])->name('listings.images.reorder');
    });

    // Favorites
    Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/favorites/{listing}', [FavoriteController::class, 'toggle'])->name('favorites.toggle');
    Route::delete('/favorites/{listing}', [FavoriteController::class, 'destroy'])->name('favorites.destroy');

    // Property Comparison
    Route::get('/compare', [CompareController::class, 'index'])->name('compare.index');
    Route::delete('/compare', [CompareController::class, 'clear'])->name('compare.clear');
    Route::post('/compare/{listing}', [CompareController::class, 'add'])->name('compare.add');
    Route::delete('/compare/{listing}', [CompareController::class, 'remove'])->name('compare.remove');

    // Saved Searches
    Route::get('/saved-searches', [SavedSearchController::class, 'index'])->name('saved-searches.index');
    Route::post('/saved-searches', [SavedSearchController::class, 'store'])->name('saved-searches.store');
    Route::delete('/saved-searches/{savedSearch}', [SavedSearchController::class, 'destroy'])->name('saved-searches.destroy');

    // Inquiries & Contacts
    Route::get('/inquiries', [InquiryController::class, 'index'])->name('inquiries.index');

    // Messages
    Route::get('/messages', [ConversationController::class, 'index'])->name('messages.index');
    Route::post('/messages/{listing}/start', [ConversationController::class, 'start'])->name('messages.start');
    Route::get('/messages/{conversation}', [ConversationController::class, 'show'])->name('messages.show');
    Route::post('/messages/{conversation}', [ConversationController::class, 'store'])->name('messages.store');

    // Invitations
    Route::get('/invitations', [InvitationController::class, 'index'])->name('invitations.index');

    // Funnel analytics
    Route::get('/analytics', [FunnelAnalyticsController::class, 'index'])->name('analytics.index');

    // Search History
    Route::get('/search-history', [SearchHistoryController::class, 'index'])->name('search-history.index');

    // Activity History
    Route::get('/activity', [ActivityController::class, 'index'])->name('activity.index');

    // Tenant Rental
    Route::get('/rental', [TenantRentalController::class, 'index'])->name('rental.index');

    // Payment History
    Route::get('/payments', [PaymentHistoryController::class, 'index'])->name('payments.index');
    Route::get('/payments/{paymentTransaction}', [PaymentHistoryController::class, 'show'])->name('payments.show');

    // Support
    Route::get('/support', [SupportController::class, 'index'])->name('support.index');

    // Credit Wallet
    Route::get('/credits', [CreditController::class, 'index'])->name('credits.index');
    Route::get('/credits/history', [CreditController::class, 'history'])->name('credits.history');
    Route::post('/credits/{package}/checkout', [CreditController::class, 'checkout'])->name('credits.checkout');

    // Subscription
    Route::get('/subscription', [SubscriptionController::class, 'index'])->name('subscription.index');
    Route::post('/subscription/{plan}/checkout', [SubscriptionController::class, 'checkout'])->name('subscription.checkout');
    Route::post('/subscription/cancel', [SubscriptionController::class, 'cancel'])->name('subscription.cancel');

    // KoiFind
    Route::get('/koifind', [KoiFindController::class, 'index'])->name('koifind.index');
    Route::get('/koifind/post', [KoiFindController::class, 'create'])->name('koifind.create');
    Route::post('/koifind', [KoiFindController::class, 'store'])->name('koifind.store');
    Route::get('/koifind/posts', [KoiFindController::class, 'posts'])->name('koifind.posts');
    Route::get('/koifind/offers', [KoiFindController::class, 'offers'])->name('koifind.offers');
    Route::post('/koifind/{koifindRequest}/applications/{application}/accept', [KoiFindApplicationController::class, 'accept'])
        ->name('koifind.applications.accept');
    Route::post('/koifind/{koifindRequest}/applications/{application}/reject', [KoiFindApplicationController::class, 'reject'])
        ->name('koifind.applications.reject');
    Route::post('/koifind/{koifindRequest}/cancel', [KoiFindController::class, 'cancel'])->name('koifind.cancel');
    Route::post('/koifind/{koifindRequest}/complete', [KoiFindController::class, 'complete'])->name('koifind.complete');
    Route::post('/koifind/{koifindRequest}/contact-hunter', [KoiFindController::class, 'contactHunter'])
        ->name('koifind.contact-hunter');
    Route::post('/koifind/{koifindRequest}/bounty/checkout', [KoiFindBountyController::class, 'checkout'])
        ->name('koifind.bounty.checkout');
    Route::get('/koifind/{koifindRequest}', [KoiFindController::class, 'show'])->name('koifind.show');

    // Verification
    Route::get('/verification', [VerificationController::class, 'index'])->name('verification.index');
    Route::post('/verification/{verificationType}/checkout', [VerificationController::class, 'checkout'])->name('verification.checkout');
    Route::post('/verification/{verification}/evidence', [VerificationController::class, 'evidence'])->name('verification.evidence');
    Route::post('/verification/submit', [VerificationController::class, 'submit'])->name('verification.submit');

    // Phone OTP Verification
    Route::post('/verification/phone/send', [PhoneVerificationController::class, 'send'])->name('verification.phone.send');
    Route::post('/verification/phone/verify', [PhoneVerificationController::class, 'verify'])->name('verification.phone.verify');

    // Referral apply
    Route::post('/referrals/apply', function (Request $request) {
        return back()->withErrors(['ref' => ['You cannot refer yourself.']]);
    })->name('referrals.apply');

    // Self-declaration KYC gate
    Route::post('/self-declaration', [VerificationController::class, 'storeSelfDeclaration'])->name('self-declaration.store');
});

/*
|--------------------------------------------------------------------------
| API-like Routes (require auth, return JSON for AJAX)
|--------------------------------------------------------------------------
*/

// Contact Unlock (AJAX)
Route::post('/api/listings/{listing}/unlock-contact', [ListingController::class, 'unlockContact'])
    ->middleware(['auth', 'verified', 'throttle:10,1'])
    ->name('listings.unlock-contact');

// Role Switch API (session-authenticated; returns JSON role context)
Route::post('/api/v1/me/switch-role', [RoleSwitchController::class, 'switch'])
    ->middleware(['auth', 'verified', 'throttle:10,1'])
    ->name('api.me.switch-role');

// Favorite Toggle (AJAX)
Route::post('/api/favorites/{listing}', [FavoriteController::class, 'toggle'])
    ->middleware(['auth', 'throttle:30,1'])
    ->name('api.favorites.toggle');
// Search API (for AJAX/live search)
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/api/search', [SearchController::class, 'apiSearch'])->name('api.search');
    Route::get('/api/search/ajax', [SearchController::class, 'apiSearch'])->name('ajax.search');
    Route::get('/api/areas', [SearchController::class, 'apiAreas'])->name('api.areas');
});

// Geography cascading dropdowns (AJAX)
Route::middleware('throttle:120,1')->group(function () {
    Route::get('/api/divisions', function () {
        return response()->json(
            Division::orderBy('name')
                ->get(['id', 'name', 'name_bn', 'slug', 'listings_count', 'property_count'])
        );
    });

    Route::get('/api/districts/{divisionId}', function ($divisionId) {
        $districts = District::where('division_id', $divisionId)->orderBy('name')->get(['id', 'name', 'slug']);

        return response()->json($districts);
    });

    Route::get('/api/areas/{districtId}', function ($districtId) {
        $areas = Area::where('district_id', $districtId)->orderBy('name')->get(['id', 'name', 'slug']);

        return response()->json($areas);
    });
});

/*
|--------------------------------------------------------------------------
| Logout
|--------------------------------------------------------------------------
*/

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Payment gateway callbacks
|--------------------------------------------------------------------------
| Public endpoints; each gateway driver verifies its own signature/payload.
*/

Route::get('/payments/callback/{gateway}', PaymentCallbackController::class)->name('payments.callback');
Route::post('/payments/callback/{gateway}', PaymentCallbackController::class)->name('payments.callback.post');
/*
|--------------------------------------------------------------------------
| Admin Dashboard Routes (Phase 03)
|--------------------------------------------------------------------------
| Protected by auth + role middleware. Only Admin and Super Admin may enter;
| the role check is enforced server-side so a normal user cannot reach these
| URLs even by guessing them.
*/

Route::middleware(['auth', 'role:Admin|Super Admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // Overview
        Route::get('/', [AdminDashboardController::class, 'index'])
            ->name('dashboard');

        // Finance
        Route::get('/funnel', [AdminFunnelAnalyticsController::class, 'index'])
            ->name('funnel.index');

        Route::get('/finance', [AdminFinanceController::class, 'index'])
            ->name('finance.index');
        Route::post('/finance/payments/{paymentTransaction}/mark-paid', [AdminFinanceController::class, 'markPaid'])
            ->name('finance.mark-paid');
        Route::post('/finance/payments/{paymentTransaction}/refund', [AdminFinanceController::class, 'refund'])
            ->name('finance.refund');

        // Listing moderation
        Route::get('/listings', [AdminListingController::class, 'index'])
            ->name('listings.index');
        Route::post('/listings/bulk', [AdminListingController::class, 'bulk'])
            ->name('listings.bulk');
        Route::get('/listings/{listing}', [AdminListingController::class, 'show'])
            ->name('listings.show');
        Route::post('/listings/{listing}/approve', [AdminListingController::class, 'approve'])
            ->name('listings.approve');
        Route::post('/listings/{listing}/reject', [AdminListingController::class, 'reject'])
            ->name('listings.reject');
        Route::post('/listings/{listing}/feature', [AdminListingController::class, 'toggleFeatured'])
            ->name('listings.feature');
        Route::delete('/listings/{listing}', [AdminListingController::class, 'destroy'])
            ->name('listings.destroy');

        // Media library
        Route::get('/media', [AdminMediaController::class, 'index'])
            ->name('media.index');
        Route::post('/media/orphans/clean', [AdminMediaController::class, 'cleanOrphans'])
            ->name('media.clean-orphans');
        Route::delete('/media/{image}', [AdminMediaController::class, 'destroy'])
            ->name('media.destroy');

        // Verification (KYC) review
        Route::get('/verifications', [AdminVerificationController::class, 'index'])
            ->name('verifications.index');
        Route::get('/verifications/{verification}/documents/{document}', [AdminVerificationController::class, 'download'])
            ->name('verifications.download');
        Route::post('/verifications/{verification}/approve', [AdminVerificationController::class, 'approve'])
            ->name('verifications.approve');
        Route::post('/verifications/{verification}/reject', [AdminVerificationController::class, 'reject'])
            ->name('verifications.reject');

        // Self-declaration review (admin only, behind can:manage verifications)
        Route::middleware('can:manage verifications')
            ->group(function () {
                Route::post('/self-declarations/{selfDeclaration}/approve', [AdminVerificationController::class, 'approveSelfDeclaration'])
                    ->name('self-declarations.approve');
                Route::post('/self-declarations/{selfDeclaration}/reject', [AdminVerificationController::class, 'rejectSelfDeclaration'])
                    ->name('self-declarations.reject');
            });

        // Verification pricing
        Route::get('/verification-types', [AdminVerificationTypeController::class, 'index'])
            ->middleware('can:manage verification pricing')
            ->name('verification-types.index');
        Route::patch('/verification-types/{verificationType}', [AdminVerificationTypeController::class, 'update'])
            ->middleware('can:manage verification pricing')
            ->name('verification-types.update');

        // Promo codes
        Route::get('/promo-codes', [AdminPromoCodeController::class, 'index'])
            ->middleware('can:manage promo codes')
            ->name('promo-codes.index');
        Route::get('/promo-codes/create', [AdminPromoCodeController::class, 'create'])
            ->middleware('can:manage promo codes')
            ->name('promo-codes.create');
        Route::post('/promo-codes', [AdminPromoCodeController::class, 'store'])
            ->middleware('can:manage promo codes')
            ->name('promo-codes.store');
        Route::patch('/promo-codes/{promoCode}', [AdminPromoCodeController::class, 'update'])
            ->middleware('can:manage promo codes')
            ->name('promo-codes.update');
        Route::delete('/promo-codes/{promoCode}', [AdminPromoCodeController::class, 'destroy'])
            ->middleware('can:manage promo codes')
            ->name('promo-codes.destroy');

        // Testimonials (homepage feedback, admin-managed)
        Route::get('/testimonials', [AdminTestimonialController::class, 'index'])
            ->middleware('can:manage testimonials')->name('testimonials.index');
        Route::get('/testimonials/create', [AdminTestimonialController::class, 'create'])
            ->middleware('can:manage testimonials')->name('testimonials.create');
        Route::post('/testimonials', [AdminTestimonialController::class, 'store'])
            ->middleware('can:manage testimonials')->name('testimonials.store');
        Route::get('/testimonials/{testimonial}/edit', [AdminTestimonialController::class, 'edit'])
            ->middleware('can:manage testimonials')->name('testimonials.edit');
        Route::patch('/testimonials/{testimonial}', [AdminTestimonialController::class, 'update'])
            ->middleware('can:manage testimonials')->name('testimonials.update');
        Route::delete('/testimonials/{testimonial}', [AdminTestimonialController::class, 'destroy'])
            ->middleware('can:manage testimonials')->name('testimonials.destroy');

        // Careers (admin-managed openings + applications)
        Route::get('/careers', [AdminCareerController::class, 'index'])
            ->middleware('can:manage careers')->name('careers.index');
        Route::get('/careers/create', [AdminCareerController::class, 'create'])
            ->middleware('can:manage careers')->name('careers.create');
        Route::post('/careers', [AdminCareerController::class, 'store'])
            ->middleware('can:manage careers')->name('careers.store');
        Route::get('/careers/applications', [AdminCareerController::class, 'applications'])
            ->middleware('can:manage careers')->name('careers.applications');
        Route::patch('/careers/applications/{application}', [AdminCareerController::class, 'updateApplicationStatus'])
            ->middleware('can:manage careers')->name('careers.applications.update');
        Route::get('/careers/{opening}/edit', [AdminCareerController::class, 'edit'])
            ->middleware('can:manage careers')->name('careers.edit');
        Route::patch('/careers/{opening}', [AdminCareerController::class, 'update'])
            ->middleware('can:manage careers')->name('careers.update');
        Route::delete('/careers/{opening}', [AdminCareerController::class, 'destroy'])
            ->middleware('can:manage careers')->name('careers.destroy');

        // KoiFind assisted-search requests
        Route::get('/koifind', [AdminKoiFindController::class, 'index'])
            ->name('koifind.index');
        Route::get('/koifind/{koifindRequest}', [AdminKoiFindController::class, 'show'])
            ->name('koifind.show');
        Route::post('/koifind/{koifindRequest}/applications/{application}/accept', [AdminKoiFindController::class, 'acceptApplication'])
            ->middleware('can:manage koifind requests')
            ->name('koifind.applications.accept');
        Route::post('/koifind/{koifindRequest}/applications/{application}/reject', [AdminKoiFindController::class, 'rejectApplication'])
            ->middleware('can:manage koifind requests')
            ->name('koifind.applications.reject');
        Route::post('/koifind/{koifindRequest}/assign', [AdminKoiFindController::class, 'assign'])
            ->middleware('can:assign agents')
            ->name('koifind.assign');
        Route::patch('/koifind/{koifindRequest}/status', [AdminKoiFindController::class, 'updateStatus'])
            ->middleware('can:manage koifind requests')
            ->name('koifind.status');
        Route::patch('/koifind/{koifindRequest}/bounty', [AdminKoiFindController::class, 'updateBounty'])
            ->middleware('can:manage koifind requests')
            ->name('koifind.bounty');
        Route::delete('/koifind/{koifindRequest}', [AdminKoiFindController::class, 'destroy'])
            ->middleware('can:manage koifind requests')
            ->name('koifind.destroy');

        // User management
        Route::get('/users', [AdminUserController::class, 'index'])
            ->name('users.index');
        Route::get('/users/create', [AdminUserController::class, 'create'])
            ->name('users.create');
        Route::post('/users', [AdminUserController::class, 'store'])
            ->name('users.store');
        Route::get('/users/{user}', [AdminUserController::class, 'show'])
            ->name('users.show');
        Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])
            ->name('users.edit');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])
            ->name('users.update');
        Route::post('/users/{user}/role', [AdminUserController::class, 'changeRole'])
            ->name('users.change-role');
        Route::post('/users/{user}/toggle-verified', [AdminUserController::class, 'toggleVerified'])
            ->name('users.toggle-verified');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])
            ->name('users.destroy');

        // Blog / CMS management
        Route::get('/blog/comments', [AdminBlogController::class, 'comments'])
            ->name('blog.comments');
        Route::post('/blog/comments/{comment}/approve', [AdminBlogController::class, 'approveComment'])
            ->name('blog.comments.approve');
        Route::delete('/blog/comments/{comment}', [AdminBlogController::class, 'destroyComment'])
            ->name('blog.comments.destroy');
        Route::get('/blog', [AdminBlogController::class, 'index'])
            ->name('blog.index');
        Route::get('/blog/create', [AdminBlogController::class, 'create'])
            ->name('blog.create');
        Route::post('/blog', [AdminBlogController::class, 'store'])
            ->name('blog.store');
        Route::get('/blog/{post}/edit', [AdminBlogController::class, 'edit'])
            ->name('blog.edit');
        Route::put('/blog/{post}', [AdminBlogController::class, 'update'])
            ->name('blog.update');
        Route::post('/blog/{post}/toggle-publish', [AdminBlogController::class, 'togglePublish'])
            ->name('blog.toggle-publish');
        Route::delete('/blog/{post}', [AdminBlogController::class, 'destroy'])
            ->name('blog.destroy');

        Route::get('/cms', [AdminCmsPageController::class, 'index'])
            ->name('cms.index');
        Route::get('/cms/create', [AdminCmsPageController::class, 'create'])
            ->name('cms.create');
        Route::post('/cms', [AdminCmsPageController::class, 'store'])
            ->name('cms.store');
        Route::get('/cms/{page}/edit', [AdminCmsPageController::class, 'edit'])
            ->name('cms.edit');
        Route::put('/cms/{page}', [AdminCmsPageController::class, 'update'])
            ->name('cms.update');
        Route::post('/cms/{page}/toggle-active', [AdminCmsPageController::class, 'toggleActive'])
            ->name('cms.toggle-active');
        Route::delete('/cms/{page}', [AdminCmsPageController::class, 'destroy'])
            ->name('cms.destroy');

        // Reports & analytics
        Route::get('/reports', [AdminReportController::class, 'index'])
            ->name('reports.index');

        // Property categories & subtypes
        Route::get('/categories', [AdminCategoryController::class, 'index'])
            ->name('categories.index');
        Route::post('/categories/types', [AdminCategoryController::class, 'storeType'])
            ->name('categories.types.store');
        Route::put('/categories/types/{propertyType}', [AdminCategoryController::class, 'updateType'])
            ->name('categories.types.update');
        Route::post('/categories/types/{propertyType}/toggle', [AdminCategoryController::class, 'toggleType'])
            ->name('categories.types.toggle');
        Route::post('/categories/types/{propertyType}/subtypes', [AdminCategoryController::class, 'storeSubtype'])
            ->name('categories.subtypes.store');
        Route::post('/categories/subtypes/{propertySubtype}/toggle', [AdminCategoryController::class, 'toggleSubtype'])
            ->name('categories.subtypes.toggle');

        // Platform settings
        Route::get('/settings', [AdminSettingController::class, 'index'])
            ->name('settings.index');
        Route::put('/settings', [AdminSettingController::class, 'update'])
            ->name('settings.update');
    });
