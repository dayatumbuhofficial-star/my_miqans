<?php

use App\Http\Controllers\CartAndCheckoutController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\StudentLearningController;
use Illuminate\Support\Facades\Route;

// Storefront & Public Hybrid Catalog
Route::get('/', [StorefrontController::class, 'index'])->name('storefront.index');
Route::get('/products', [StorefrontController::class, 'index'])->name('storefront.products');
Route::get('/products/{slug}', [StorefrontController::class, 'show'])->name('storefront.show');

// Hybrid Shopping Cart
Route::get('/cart', [CartAndCheckoutController::class, 'cart'])->name('cart.index');
Route::post('/cart/add', [CartAndCheckoutController::class, 'addToCart'])->name('cart.add');
Route::patch('/cart/{rowId}', [CartAndCheckoutController::class, 'updateCart'])->name('cart.update');
Route::delete('/cart/{rowId}', [CartAndCheckoutController::class, 'removeFromCart'])->name('cart.remove');

// Hybrid Checkout & Promo Coupon
Route::get('/checkout', [CartAndCheckoutController::class, 'checkout'])->name('checkout.index');
Route::post('/checkout/coupon', [CartAndCheckoutController::class, 'applyCoupon'])->name('checkout.coupon');
Route::post('/checkout', [CartAndCheckoutController::class, 'processCheckout'])->name('checkout.process');

// Monthly SPP Billing Invoice Payment Selection (/billing/{invoice}/pay)
Route::get('/billing/{invoice}/pay', [PaymentController::class, 'showBillingPay'])->name('billing.pay');
Route::post('/billing/{invoice}/pay', [PaymentController::class, 'processBillingPay'])->name('billing.pay.process');

// Payment Gateway Simulator, Manual Transfer / Static QRIS, Status & Webhooks
Route::get('/payment/simulate/{reference_code}', [PaymentController::class, 'showSimulation'])->name('payment.simulate');
Route::post('/payment/simulate/{reference_code}', [PaymentController::class, 'processSimulation'])->name('payment.simulate.process');

Route::get('/payment/manual/{reference_code}', [PaymentController::class, 'showManual'])->name('payment.manual');
Route::post('/payment/manual/{reference_code}/proof', [PaymentController::class, 'uploadManualProof'])->name('payment.manual.proof');

Route::get('/payment/status/{reference_code}', [PaymentController::class, 'showStatus'])->name('payment.status');

Route::post('/webhooks/payments/{gateway}', [PaymentController::class, 'webhook'])->name('webhooks.payments');

// Student Self-Attendance Check-In inside MIQANS Learning Portal & 2-Way Digital QR Attendance
Route::middleware('auth')->group(function () {
    Route::post('/miqans/learning-sessions/{session}/check-in', [StudentLearningController::class, 'checkIn'])->name('miqans.sessions.checkin');
    Route::get('/miqans/attendance/checkin/{token}', [StudentLearningController::class, 'checkInByQrToken'])->name('miqans.attendance.qr-checkin');

    // Protokoler QR Scanner UI, Scan Check-In & Attendance Quality CSV Export
    Route::get('/admin/learning-sessions/{session}/scan', [StudentLearningController::class, 'showScanner'])->name('admin.learning-sessions.scan');
    Route::post('/admin/learning-sessions/{session}/scan-checkin', [StudentLearningController::class, 'scanCheckIn'])->name('admin.learning-sessions.scan.checkin');
    Route::get('/admin/attendance-quality/csv', [StudentLearningController::class, 'exportAttendanceQualityCsv'])->name('admin.attendance-quality.csv');

    // Online Assignment Submission & Auto-Graded Interactive Quiz in MIQANS Portal
    Route::post('/miqans/exams/{exam}/submit-assignment', [StudentLearningController::class, 'submitAssignment'])->name('miqans.exams.assignment.submit');
    Route::get('/miqans/exams/{exam}/quiz', [StudentLearningController::class, 'showQuiz'])->name('miqans.exams.quiz.show');
    Route::post('/miqans/exams/{exam}/quiz', [StudentLearningController::class, 'submitQuiz'])->name('miqans.exams.quiz.submit');

    // Focus Mode E-Learning Lesson Player & Mark Complete
    Route::get('/miqans/learn/{enrollment}/{material?}', [\App\Http\Controllers\ElearningPlayerController::class, 'show'])->name('miqans.learn');
    Route::post('/miqans/learn/{enrollment}/{material}/complete', [\App\Http\Controllers\ElearningPlayerController::class, 'complete'])->name('miqans.learn.complete');

    // Authorized E-Certificate PDF, Batch Transcript PDF & Digital Product Downloads
    Route::get('/miqans/certificates/{certificate}/download', [\App\Http\Controllers\CertificateController::class, 'downloadCertificate'])->name('miqans.certificates.download');
    Route::get('/miqans/enrollments/{enrollment}/transcript', [\App\Http\Controllers\CertificateController::class, 'downloadTranscript'])->name('miqans.enrollments.transcript');
    Route::get('/miqans/enrollments/{enrollment}/digital-download', [StudentLearningController::class, 'downloadDigitalProduct'])->name('miqans.enrollments.digital-download');

    // Authorized Order Digital Invoice Web View & PDF Invoice Download (Owner or Internal Staff)
    Route::get('/orders/{order}/invoice/view', [\App\Http\Controllers\OrderInvoiceController::class, 'view'])->name('orders.invoice.view');
    Route::get('/orders/{order}/invoice', [\App\Http\Controllers\OrderInvoiceController::class, 'show'])->name('orders.invoice');

    // Authorized Finance & Accounting Exports (Profit & Loss PDF/CSV + Cash Ledger CSV)
    Route::get('/admin/finance/profit-loss/pdf', [\App\Http\Controllers\FinanceExportController::class, 'profitAndLossPdf'])->name('admin.finance.profit-loss.pdf');
    Route::get('/admin/finance/profit-loss/csv', [\App\Http\Controllers\FinanceExportController::class, 'profitAndLossCsv'])->name('admin.finance.profit-loss.csv');
    Route::get('/admin/finance/cash-ledger/csv', [\App\Http\Controllers\FinanceExportController::class, 'cashLedgerCsv'])->name('admin.finance.cash-ledger.csv');

    // Authorized Leads Umum CSV Export
    Route::get('/admin/leads/export-csv', [\App\Http\Controllers\LeadSubmissionController::class, 'exportCsv'])->name('admin.leads.export-csv');

    // Authenticated Web Push Subscription Endpoint (PWA Smartphone / Browser)
    Route::post('/miqans/push-subscriptions', [\App\Http\Controllers\PushNotificationController::class, 'storeSubscription'])->name('miqans.push-subscriptions.store');
});

// Public General Leads & CMS Affiliate Registration Endpoints (CSRF + Rate Limited)
Route::post('/leads/submit', [\App\Http\Controllers\LeadSubmissionController::class, 'submit'])
    ->middleware('throttle:20,1')
    ->name('leads.submit');
Route::post('/affiliate/register-cms', [\App\Http\Controllers\LeadSubmissionController::class, 'submitAffiliateRegistration'])
    ->middleware('throttle:20,1')
    ->name('affiliate.register.cms');

// CMS Widget: Bayar SPP Bulanan Lookup & Pendaftaran Ulang
Route::post('/cms/spp-lookup', [\App\Http\Controllers\SppReregistrationController::class, 'lookupSpp'])
    ->middleware('throttle:30,1')
    ->name('cms.spp.lookup');
Route::post('/cms/reregistration', [\App\Http\Controllers\SppReregistrationController::class, 'submitReregistration'])
    ->middleware('throttle:20,1')
    ->name('cms.reregistration.submit');

// Notification Open & Click Analytics Trackers
Route::get('/n/open/{token}', [\App\Http\Controllers\PushNotificationController::class, 'trackOpen'])->name('notifications.track.open');
Route::get('/n/click/{token}', [\App\Http\Controllers\PushNotificationController::class, 'trackClick'])->name('notifications.track.click');

// Public E-Certificate QR Verification Page
Route::get('/verify/{certificate_number}', [\App\Http\Controllers\CertificateController::class, 'verify'])->name('certificates.verify');

// Social Login OAuth Routes (Google, Apple, Facebook)
Route::get('/auth/social/{provider}/redirect', [\App\Http\Controllers\SocialAuthController::class, 'redirect'])->name('auth.social.redirect');
Route::get('/auth/social/{provider}/callback', [\App\Http\Controllers\SocialAuthController::class, 'callback'])->name('auth.social.callback');

// CMS Page Builder Public Landing Pages & Internal Preview
Route::get('/p/{slug}', [\App\Http\Controllers\CmsPageController::class, 'show'])->name('pages.show');

// Public Creator Link Bio (/@{slug}, /c/{slug}) & Marketplace Storefront (/toko/{slug})
Route::get('/@{slug}', [\App\Http\Controllers\CreatorLinkBioController::class, 'show'])
    ->where('slug', '[A-Za-z0-9\-_]+')
    ->name('creator.link-bio.show');
Route::get('/c/{slug}', [\App\Http\Controllers\CreatorLinkBioController::class, 'show'])
    ->where('slug', '[A-Za-z0-9\-_]+')
    ->name('creator.link-bio.alias');
Route::get('/toko/{slug}', [\App\Http\Controllers\CreatorLinkBioController::class, 'showShop'])
    ->where('slug', '[A-Za-z0-9\-_]+')
    ->name('creator.shop.show');
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/admin/pages/{page}/preview', [\App\Http\Controllers\CmsPageController::class, 'preview'])->name('admin.pages.preview');
    Route::get('/admin/pages-preview-draft', [\App\Http\Controllers\CmsPageController::class, 'previewDraft'])->name('admin.pages.preview.draft');
});

// Universal Admin Panel Import & Export (CSV / XLSX + Template) under dynamic ADMIN_PANEL_PATH
Route::middleware(['web', 'auth'])
    ->prefix(trim((string) config('app.admin_panel_path', 'miqa-console-9x72'), '/'))
    ->group(function () {
        Route::get('/data-tools/{pageKey}/export/{format}', [\App\Http\Controllers\AdminDataToolsController::class, 'export'])
            ->where('format', 'csv|xlsx')
            ->name('admin.data-tools.export');
        Route::get('/data-tools/{pageKey}/template/{format}', [\App\Http\Controllers\AdminDataToolsController::class, 'template'])
            ->where('format', 'csv|xlsx')
            ->name('admin.data-tools.template');
        Route::post('/data-tools/{pageKey}/import', [\App\Http\Controllers\AdminDataToolsController::class, 'import'])
            ->name('admin.data-tools.import');
        Route::get('/data-tools/{pageKey}/activity-logs/{format}', [\App\Http\Controllers\AdminDataToolsController::class, 'exportActivityLogs'])
            ->where('format', 'csv|xlsx')
            ->name('admin.data-tools.activity-logs.export');
    });


