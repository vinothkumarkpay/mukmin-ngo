<?php

use App\Http\Controllers\Welfare\BlogController;
use App\Http\Controllers\Welfare\CampaignController;
use App\Http\Controllers\Welfare\HomeController;
use App\Http\Controllers\Welfare\PageController;
use App\Http\Controllers\Welfare\FormSubmissionController;
use App\Http\Controllers\Welfare\AdminAuthController;
use App\Http\Controllers\Welfare\AdminDashboardController;
use App\Http\Controllers\Welfare\AdminRoleController;
use App\Http\Controllers\Welfare\AdminUserController;
use App\Http\Controllers\Welfare\DonationController;
use App\Http\Controllers\Welfare\DonationDemoController;
use App\Http\Controllers\Welfare\EducationAidCaseController;
use App\Http\Controllers\Welfare\FriendsMembershipController;
use App\Http\Controllers\Welfare\MflsPartnerDocumentController;
use App\Http\Controllers\Welfare\SisterhoodRegistrationController;
use App\Http\Controllers\Welfare\AdminSisterhoodRegistrationController;
use App\Http\Controllers\Welfare\AdminReachingStarsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Welfare Theme Routes
|--------------------------------------------------------------------------
|
| Copy this file to routes/welfare.php in your Laravel project, then add
| to bootstrap/app.php or routes/web.php:
|
|   require __DIR__.'/welfare.php';
|
| Or paste the Route::group block directly into routes/web.php
|
| */

Route::name('welfare.')->group(function () {
    Route::get('/coming-soon', [PageController::class, 'comingSoon'])->name('coming-soon');
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/about', [PageController::class, 'about'])->name('about');
    Route::get('/about/who-we-are', [PageController::class, 'whoWeAre'])->name('about.who-we-are');
    Route::get('/about/president-note', [PageController::class, 'presidentNote'])->name('about.president-note');
    Route::get('/about/leadership', [PageController::class, 'leadership'])->name('about.leadership');
    Route::get('/contact', [PageController::class, 'contact'])->name('contact');
    Route::post('/contact/submit', [FormSubmissionController::class, 'submitContact'])->name('contact.submit');
    Route::get('/legal-disclaimer', [PageController::class, 'legalDisclaimer'])->name('legal-disclaimer');
    Route::get('/donate', [DonationController::class, 'create'])->name('donate');
    Route::post('/donate', [DonationController::class, 'store'])->name('donate.store');
    Route::get('/donate/thank-you', [DonationController::class, 'thankYou'])->name('donate.thank-you');
    Route::match(['GET', 'POST'], '/donate/payment/return', [DonationController::class, 'paymentReturn'])->name('donate.payment.return');
    Route::match(['GET', 'POST'], '/donate/payment/callback', [DonationController::class, 'paymentCallback'])->name('donate.payment.callback');

    // Standalone demo form for payment testing — not linked in site navigation
    Route::get('/donate-demo', [DonationDemoController::class, 'create'])->name('donate-demo');
    Route::post('/donate-demo', [DonationDemoController::class, 'store'])->name('donate-demo.store');
    Route::get('/donate-demo/thank-you', [DonationDemoController::class, 'thankYou'])->name('donate-demo.thank-you');
    Route::match(['GET', 'POST'], '/donate-demo/payment/return', [DonationDemoController::class, 'paymentReturn'])->name('donate-demo.payment.return');
    Route::match(['GET', 'POST'], '/donate-demo/payment/callback', [DonationDemoController::class, 'paymentCallback'])->name('donate-demo.payment.callback');
    
    // New placeholders
    Route::get('/ecosystem', [PageController::class, 'ecosystem'])->name('ecosystem');
    Route::get('/serve-together', [PageController::class, 'serve'])->name('serve');
    Route::get('/impact-areas', [PageController::class, 'impact'])->name('impact');
    Route::get('/impact-areas/mfls', [PageController::class, 'mfls'])->name('impact.mfls');
    Route::get('/impact-areas/mfls/partner/{partnerId}/programme-info', [MflsPartnerDocumentController::class, 'preview'])->name('impact.mfls.partner-programme-info');
    Route::get('/impact-areas/mfls/partner/{partnerId}/programme-info/view', [MflsPartnerDocumentController::class, 'viewHtml'])->name('impact.mfls.partner-programme-info.view');
    Route::get('/impact-areas/mfls/partner/{partnerId}/programme-info/download', [MflsPartnerDocumentController::class, 'download'])->name('impact.mfls.partner-programme-info.download');
    Route::get('/impact-areas/sirat-series', [PageController::class, 'sirat'])->name('impact.sirat');
    Route::get('/news', [PageController::class, 'news'])->name('news');
    Route::get('/changing-lives', [PageController::class, 'changing'])->name('changing');

    Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
    Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

    Route::get('/causes', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::get('/causes/{slug}', [CampaignController::class, 'show'])->name('campaigns.show');

    // Public User Forms
    Route::get('/feedback-suggestion', [FormSubmissionController::class, 'feedback'])->name('feedback');
    Route::post('/feedback-suggestion/submit', [FormSubmissionController::class, 'submitFeedback'])->name('feedback.submit');

    Route::get('/membership-ordinary', [FormSubmissionController::class, 'membershipOrdinary'])->name('membership.ordinary');
    Route::post('/membership-ordinary/submit', [FormSubmissionController::class, 'submitOrdinary'])->name('membership.ordinary.submit');

    Route::get('/membership-friends', [FormSubmissionController::class, 'membershipFriends'])->name('membership.friends');
    Route::post('/membership-friends/submit', [FormSubmissionController::class, 'submitFriends'])->name('membership.friends.submit');

    Route::get('/mentor-registration', [FormSubmissionController::class, 'mentor'])->name('mentor');
    Route::post('/mentor-registration/submit', [FormSubmissionController::class, 'submitMentor'])->name('mentor.submit');

    Route::get('/partnership-collaboration', [FormSubmissionController::class, 'partner'])->name('partner');
    Route::post('/partnership-collaboration/submit', [FormSubmissionController::class, 'submitPartner'])->name('partner.submit');

    Route::get('/volunteer-registration', [FormSubmissionController::class, 'volunteer'])->name('volunteer');
    Route::post('/volunteer-registration/submit', [FormSubmissionController::class, 'submitVolunteer'])->name('volunteer.submit');

    Route::get('/sisterhood-collective', [SisterhoodRegistrationController::class, 'create'])->name('sisterhood.create');
    Route::post('/sisterhood-collective', [SisterhoodRegistrationController::class, 'store'])->name('sisterhood.store');
    Route::post('/sisterhood-collective/pay', [SisterhoodRegistrationController::class, 'retry'])->name('sisterhood.retry');
    Route::get('/sisterhood-collective/result', [SisterhoodRegistrationController::class, 'result'])->name('sisterhood.result');
    Route::match(['GET', 'POST'], '/sisterhood-collective/payment/return', [SisterhoodRegistrationController::class, 'paymentReturn'])->name('sisterhood.payment.return');
    Route::match(['GET', 'POST'], '/sisterhood-collective/payment/callback', [SisterhoodRegistrationController::class, 'paymentCallback'])->name('sisterhood.payment.callback');

    Route::get('/community-aid', [FormSubmissionController::class, 'communityAid'])->name('community-aid');
    Route::post('/community-aid/submit', [FormSubmissionController::class, 'submitCommunityAid'])->name('community-aid.submit');

    Route::get('/mfls-scholarship-application', [FormSubmissionController::class, 'mflsScholarship'])->name('mfls-scholarship');
    // POST is preferred (JS uses it): some hosts strip GET query strings with multiple "(...)" groups.
    // GET remains allowed so direct links / cached clients do not 405.
    Route::match(['get', 'post'], '/mfls-scholarship-application/programme-requirements', [FormSubmissionController::class, 'mflsProgrammeRequirements'])->name('mfls-scholarship.programme-requirements');
    Route::post('/mfls-scholarship-application/requirements-inquiry', [FormSubmissionController::class, 'submitMflsRequirementsInquiry'])->name('mfls-scholarship.requirements-inquiry');
    Route::post('/mfls-scholarship-application/submit', [FormSubmissionController::class, 'submitMflsScholarship'])->name('mfls-scholarship.submit');

    // Admin Section
    Route::get('/admin', function () {
        return redirect()->route('welfare.admin.login');
    });
    Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/admin/login/submit', [AdminAuthController::class, 'login'])->name('admin.login.submit');
    Route::get('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

    Route::middleware('admin.auth')->group(function () {
        Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/admin/donation-payments', [AdminDashboardController::class, 'donationPayments'])
            ->middleware('admin.permission:donations.view')
            ->name('admin.donation-payments');

        Route::get('/admin/sisterhood', [AdminSisterhoodRegistrationController::class, 'index'])->name('admin.sisterhood.index');
        Route::get('/admin/sisterhood/export', [AdminSisterhoodRegistrationController::class, 'export'])->name('admin.sisterhood.export');
        Route::get('/admin/sisterhood/attendance', [AdminSisterhoodRegistrationController::class, 'attendance'])->name('admin.sisterhood.attendance');
        Route::post('/admin/sisterhood/attendance', [AdminSisterhoodRegistrationController::class, 'markAttendance'])->name('admin.sisterhood.attendance.store');
        Route::get('/admin/sisterhood/reminder', [AdminSisterhoodRegistrationController::class, 'reminder'])->name('admin.sisterhood.reminder');
        Route::post('/admin/sisterhood/reminder/test', [AdminSisterhoodRegistrationController::class, 'sendReminderTest'])->name('admin.sisterhood.reminder.test');
        Route::post('/admin/sisterhood/reminder/send', [AdminSisterhoodRegistrationController::class, 'sendReminderToPaid'])->name('admin.sisterhood.reminder.send');
        Route::get('/admin/sisterhood/{registration}/qr', [AdminSisterhoodRegistrationController::class, 'qr'])->name('admin.sisterhood.qr');
        Route::post('/admin/sisterhood/{registration}/certificate-email', [AdminSisterhoodRegistrationController::class, 'sendCertificateEmail'])->name('admin.sisterhood.certificate-email');
        Route::get('/admin/sisterhood/{registration}', [AdminSisterhoodRegistrationController::class, 'show'])->name('admin.sisterhood.show');
        Route::get('/admin/reaching-stars', [AdminReachingStarsController::class, 'index'])->name('admin.reaching-stars.index');
        Route::post('/admin/reaching-stars/settings', [AdminReachingStarsController::class, 'updateSettings'])->name('admin.reaching-stars.settings');
        Route::post('/admin/reaching-stars/sync', [AdminReachingStarsController::class, 'sync'])->name('admin.reaching-stars.sync');
        Route::post('/admin/reaching-stars/import', [AdminReachingStarsController::class, 'import'])->name('admin.reaching-stars.import');
        Route::get('/admin/reaching-stars/export', [AdminReachingStarsController::class, 'export'])->name('admin.reaching-stars.export');
        Route::get('/admin/reaching-stars/{registration}', [AdminReachingStarsController::class, 'show'])->name('admin.reaching-stars.show');

        Route::get('/admin/sisterhood/{registration}/edit', [AdminSisterhoodRegistrationController::class, 'edit'])->name('admin.sisterhood.edit');
        Route::put('/admin/sisterhood/{registration}', [AdminSisterhoodRegistrationController::class, 'update'])->name('admin.sisterhood.update');
        Route::get('/admin/submissions/{type}/{id}', [AdminDashboardController::class, 'showSubmission'])->name('admin.submission.detail');
        Route::post('/admin/submissions/{type}/{id}/status', [AdminDashboardController::class, 'updateStatus'])->name('admin.submission.status');
        Route::post('/admin/submissions/{type}/{id}/status/notify', [AdminDashboardController::class, 'notifyStatusUpdate'])->name('admin.submission.status.notify');
        Route::get('/admin/export/{type}', [AdminDashboardController::class, 'exportCsv'])->name('admin.export');
        Route::get('/admin/import/{type}/template', [AdminDashboardController::class, 'downloadImportTemplate'])->name('admin.import.template');
        Route::post('/admin/import/{type}', [AdminDashboardController::class, 'importSubmissions'])->name('admin.import');

        Route::post('/admin/friends/welcome-email-setting', [FriendsMembershipController::class, 'updateWelcomeEmailSetting'])->name('admin.friends.welcome-email-setting');
        Route::get('/admin/friends/{id}/membership-letter', [FriendsMembershipController::class, 'letter'])->name('admin.friends.membership-letter');
        Route::get('/admin/friends/{id}/membership-card', [FriendsMembershipController::class, 'card'])->name('admin.friends.membership-card');
        Route::post('/admin/friends/{id}/welcome-email', [FriendsMembershipController::class, 'resendWelcomeEmail'])->name('admin.friends.welcome-email');

        Route::middleware('admin.permission:submissions.aid.view')->group(function () {
            Route::get('/admin/education-aid/{id}/review', [EducationAidCaseController::class, 'review'])->name('admin.education-aid.review');
            Route::get('/admin/education-aid/{id}/report', [EducationAidCaseController::class, 'report'])->name('admin.education-aid.report');
            Route::get('/admin/education-aid/{id}/files/{fileId}', [EducationAidCaseController::class, 'showDocumentFile'])->name('admin.education-aid.files.show');
            Route::get('/admin/education-aid/{id}/receipts/{receiptId}', [EducationAidCaseController::class, 'showPaymentReceipt'])->name('admin.education-aid.receipts.show');
        });

        Route::middleware('admin.permission:submissions.aid.status')->group(function () {
            Route::post('/admin/education-aid/{id}/start', [EducationAidCaseController::class, 'startAssessment'])->name('admin.education-aid.start');
            Route::post('/admin/education-aid/{id}/assignment', [EducationAidCaseController::class, 'updateAssignment'])->name('admin.education-aid.assignment');
            Route::post('/admin/education-aid/{id}/status', [EducationAidCaseController::class, 'updateStatus'])->name('admin.education-aid.status');
            Route::post('/admin/education-aid/{id}/assessment', [EducationAidCaseController::class, 'updateAssessment'])->name('admin.education-aid.assessment');
            Route::post('/admin/education-aid/{id}/recommendation', [EducationAidCaseController::class, 'submitRecommendation'])->name('admin.education-aid.recommendation');
            Route::post('/admin/education-aid/{id}/committee-submit', [EducationAidCaseController::class, 'submitToCommittee'])->name('admin.education-aid.committee-submit');
            Route::post('/admin/education-aid/{id}/committee-decision', [EducationAidCaseController::class, 'saveCommitteeDecision'])->name('admin.education-aid.committee-decision');
            Route::post('/admin/education-aid/{id}/documents/{documentKey}', [EducationAidCaseController::class, 'updateDocumentCheck'])->name('admin.education-aid.document');
            Route::post('/admin/education-aid/{id}/documents-bulk', [EducationAidCaseController::class, 'bulkUpdateDocumentChecks'])->name('admin.education-aid.documents-bulk');
            Route::post('/admin/education-aid/{id}/documents/{documentKey}/files', [EducationAidCaseController::class, 'uploadDocumentFiles'])->name('admin.education-aid.files.upload');
            Route::post('/admin/education-aid/{id}/files/{fileId}/rename', [EducationAidCaseController::class, 'renameDocumentFile'])->name('admin.education-aid.files.rename');
            Route::post('/admin/education-aid/{id}/files/{fileId}/delete', [EducationAidCaseController::class, 'deleteDocumentFile'])->name('admin.education-aid.files.delete');
            Route::post('/admin/education-aid/{id}/comment', [EducationAidCaseController::class, 'addSectionComment'])->name('admin.education-aid.comment');
            Route::post('/admin/education-aid/{id}/applicant', [EducationAidCaseController::class, 'updateApplicant'])->name('admin.education-aid.applicant');
            Route::post('/admin/education-aid/{id}/interview', [EducationAidCaseController::class, 'scheduleInterview'])->name('admin.education-aid.interview');
        });
        
        // Option management routes
        Route::post('/admin/options/add', [AdminDashboardController::class, 'addOption'])->name('admin.options.add');
        Route::post('/admin/options/edit/{id}', [AdminDashboardController::class, 'editOption'])->name('admin.options.edit');
        Route::post('/admin/options/delete/{id}', [AdminDashboardController::class, 'deleteOption'])->name('admin.options.delete');
        Route::post('/admin/mfls/partner-documents/{partnerId}', [MflsPartnerDocumentController::class, 'upload'])
            ->middleware('admin.permission:mfls.documents.upload')
            ->name('admin.mfls.partner-documents.upload');
        Route::get('/admin/mfls/partner-documents/{partnerId}/view', [MflsPartnerDocumentController::class, 'viewHtml'])
            ->middleware('admin.permission:mfls.documents.view')
            ->name('admin.mfls.partner-documents.view');
        Route::get('/admin/mfls/partner-documents/{partnerId}/download', [MflsPartnerDocumentController::class, 'download'])
            ->middleware('admin.permission:mfls.documents.view')
            ->name('admin.mfls.partner-documents.download');

        // User & role management (super admin configurable)
        Route::middleware('admin.permission:admin.users.manage')->group(function () {
            Route::get('/admin/users', [AdminUserController::class, 'index'])->name('admin.users.index');
            Route::get('/admin/users/create', [AdminUserController::class, 'create'])->name('admin.users.create');
            Route::post('/admin/users', [AdminUserController::class, 'store'])->name('admin.users.store');
            Route::get('/admin/users/{user}/edit', [AdminUserController::class, 'edit'])->name('admin.users.edit');
            Route::put('/admin/users/{user}', [AdminUserController::class, 'update'])->name('admin.users.update');
            Route::delete('/admin/users/{user}', [AdminUserController::class, 'destroy'])->name('admin.users.destroy');
        });

        Route::middleware('admin.permission:admin.roles.manage')->group(function () {
            Route::get('/admin/roles', [AdminRoleController::class, 'index'])->name('admin.roles.index');
            Route::get('/admin/roles/create', [AdminRoleController::class, 'create'])->name('admin.roles.create');
            Route::post('/admin/roles', [AdminRoleController::class, 'store'])->name('admin.roles.store');
            Route::get('/admin/roles/{role}/edit', [AdminRoleController::class, 'edit'])->name('admin.roles.edit');
            Route::put('/admin/roles/{role}', [AdminRoleController::class, 'update'])->name('admin.roles.update');
            Route::delete('/admin/roles/{role}', [AdminRoleController::class, 'destroy'])->name('admin.roles.destroy');
        });
    });
});
