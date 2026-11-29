<?php

use App\Http\Controllers\Api\Public\V1\PublicApiController;
use App\Http\Controllers\Api\Public\V1\SandboxController;
use App\Http\Controllers\Api\V1\AccountingController;
use App\Http\Controllers\Api\V1\AdvancedReportController;
use App\Http\Controllers\Api\V1\AgencyController;
use App\Http\Controllers\Api\V1\AnalyticsController;
use App\Http\Controllers\Api\V1\AnalyticsEventController;
use App\Http\Controllers\Api\V1\ApiKeyController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BackupController;
use App\Http\Controllers\Api\V1\BillingController;
use App\Http\Controllers\Api\V1\BillingWebhookController;
use App\Http\Controllers\Api\V1\BrandingController;
use App\Http\Controllers\Api\V1\CarrierController;
use App\Http\Controllers\Api\V1\ClaimController;
use App\Http\Controllers\Api\V1\ClaimDeadlineController;
use App\Http\Controllers\Api\V1\ClaimPackageController;
use App\Http\Controllers\Api\V1\ClaimReviewNoteController;
use App\Http\Controllers\Api\V1\CommunicationChannelController;
use App\Http\Controllers\Api\V1\CommunicationDeliveryController;
use App\Http\Controllers\Api\V1\CustomFieldController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DeadlineSettingController;
use App\Http\Controllers\Api\V1\DocumentProcessingController;
use App\Http\Controllers\Api\V1\DriverEvidenceLinkController;
use App\Http\Controllers\Api\V1\DriverEvidenceSubmissionController;
use App\Http\Controllers\Api\V1\EmailIntakeWebhookController;
use App\Http\Controllers\Api\V1\EmailVerificationController;
use App\Http\Controllers\Api\V1\EnterpriseController;
use App\Http\Controllers\Api\V1\EventCategoryController;
use App\Http\Controllers\Api\V1\EvidenceFileController;
use App\Http\Controllers\Api\V1\EvidenceRequirementController;
use App\Http\Controllers\Api\V1\EvidenceTemplateController;
use App\Http\Controllers\Api\V1\ExportTemplateController;
use App\Http\Controllers\Api\V1\ExtensionController;
use App\Http\Controllers\Api\V1\FinalAuditController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\ImportMappingController;
use App\Http\Controllers\Api\V1\ImportRunController;
use App\Http\Controllers\Api\V1\ImportScheduleController;
use App\Http\Controllers\Api\V1\InboundEmailAddressController;
use App\Http\Controllers\Api\V1\InboundEmailController;
use App\Http\Controllers\Api\V1\IntegrationController;
use App\Http\Controllers\Api\V1\LeadController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\NotificationPreferenceController;
use App\Http\Controllers\Api\V1\OnboardingController;
use App\Http\Controllers\Api\V1\OpsController;
use App\Http\Controllers\Api\V1\OperationalIntelligenceController;
use App\Http\Controllers\Api\V1\OrganizationController;
use App\Http\Controllers\Api\V1\PredictiveAnalyticsController;
use App\Http\Controllers\Api\V1\OrganizationInvitationController;
use App\Http\Controllers\Api\V1\OrganizationMemberController;
use App\Http\Controllers\Api\V1\PartnerLinkController;
use App\Http\Controllers\Api\V1\PasswordResetController;
use App\Http\Controllers\Api\V1\PlatformAdminController;
use App\Http\Controllers\Api\V1\PublicPlanController;
use App\Http\Controllers\Api\V1\ReconciliationController;
use App\Http\Controllers\Api\V1\RegionalController;
use App\Http\Controllers\Api\V1\SegmentController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\RetentionController;
use App\Http\Controllers\Api\V1\SavedViewController;
use App\Http\Controllers\Api\V1\SecurityController;
use App\Http\Controllers\Api\V1\SecurityPolicyController;
use App\Http\Controllers\Api\V1\ShipmentController;
use App\Http\Controllers\Api\V1\ShipmentEventController;
use App\Http\Controllers\Api\V1\ShipmentImportController;
use App\Http\Controllers\Api\V1\SupportTicketController;
use App\Http\Controllers\Api\V1\SyncRunController;
use App\Http\Controllers\Api\V1\TmsIntegrationController;
use App\Http\Controllers\Api\V1\TmsSyncRunController;
use App\Http\Controllers\Api\V1\WebhookController;
use App\Http\Controllers\Api\V1\WorkflowController;
use Illuminate\Support\Facades\Route;

// Every API request gets a correlation id, echoed back on the
// response and recorded on audit rows written during the request.
Route::prefix('v1')->middleware('correlation')->group(function () {
    // Public health check for load balancers and uptime monitors.
    // Reports only whether the app and its dependencies are up.
    Route::get('/health', [HealthController::class, 'show']);

    // Public marketing endpoints (v1.2.2). The plan catalog feeds
    // the pricing page, the lead endpoint captures demo requests,
    // and the analytics endpoint accepts anonymous page-view and
    // conversion events from the marketing tracker. Tight rate
    // limits apply because these are unauthenticated entry points.
    // Each route carries its own throttle prefix: Laravel's guest
    // throttle key is domain + IP only, so without a prefix all
    // three routes (and the auth routes) would share one bucket
    // and a pricing-page load could block a demo request.
    Route::get('/plans', [PublicPlanController::class, 'index'])->middleware('throttle:30,1,plans');
    Route::post('/leads', [LeadController::class, 'store'])->middleware('throttle:5,1,leads');
    Route::post('/analytics/events', [AnalyticsEventController::class, 'store'])->middleware('throttle:60,1,analytics');

    // Public authentication endpoints. Tight rate limits apply because
    // these are the unauthenticated entry points.
    Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1,leads');
    Route::post('/auth/forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:5,1,leads');
    Route::post('/auth/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1,leads');

    // Email verification link from the verification email. The signed
    // middleware guarantees the link has not been tampered with, and
    // the controller redirects to the frontend afterwards.
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware('signed')
        ->name('verification.verify');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
        Route::put('/auth/locale', [AuthController::class, 'updateLocale']);
        Route::put('/auth/password', [AuthController::class, 'updatePassword']);
        Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
            ->middleware('throttle:3,1');

        // Accepting an invitation is not tenant-scoped: the user is not
        // a member yet, so there is no organization to resolve.
        Route::post('/invitations/accept', [OrganizationInvitationController::class, 'accept']);

        // The carrier side of the partner-link flow (v2.1.0) is not
        // tenant-scoped either: the carrier user acts on a link
        // that names their organization, and approval needs an
        // owner or admin of the CARRIER organization, so an agency
        // can never approve its own link.
        Route::get('/partner-links/pending', [PartnerLinkController::class, 'pending']);
        Route::post('/partner-links/{partnerLink}/approve', [PartnerLinkController::class, 'approve']);
        Route::post('/partner-links/{partnerLink}/reject', [PartnerLinkController::class, 'reject']);

        // Organizations the user belongs to. These routes address the
        // organization in the URL and authorize through the policy.
        Route::get('/organizations', [OrganizationController::class, 'index']);
        Route::post('/organizations', [OrganizationController::class, 'store']);
        Route::get('/organizations/{organization}', [OrganizationController::class, 'show']);
        Route::put('/organizations/{organization}', [OrganizationController::class, 'update']);
        Route::post('/organizations/{organization}/switch', [OrganizationController::class, 'switch']);

        // Platform administration (v3.3.0, last version of
        // Phase 8): the super-admin surface for the single
        // local admin role. These routes are NOT
        // tenant-scoped — a platform admin acts across
        // organizations — so they sit outside the
        // organization middleware group, behind the
        // platform-admin middleware. Suspending, reinstating,
        // and plan overrides are written to the audit log
        // against the affected organization.
        Route::middleware('platform-admin')->group(function () {
            Route::get('/platform/organizations', [PlatformAdminController::class, 'indexOrganizations']);
            Route::get('/platform/organizations/{organization}', [PlatformAdminController::class, 'showOrganization']);
            Route::post('/platform/organizations/{organization}/suspend', [PlatformAdminController::class, 'suspend']);
            Route::post('/platform/organizations/{organization}/reinstate', [PlatformAdminController::class, 'reinstate']);
            Route::post('/platform/organizations/{organization}/plan-override', [PlatformAdminController::class, 'planOverride']);
            Route::get('/platform/health', [PlatformAdminController::class, 'health']);
            Route::get('/platform/feature-flags', [PlatformAdminController::class, 'listFlags']);
            Route::put('/platform/feature-flags/{key}', [PlatformAdminController::class, 'setFlag']);
            Route::post('/platform/users/{user}/admin', [PlatformAdminController::class, 'setAdmin']);
        });

        // Tenant-scoped routes. The organization middleware resolves the
        // organization from the X-Organization-Id header and verifies
        // active membership before any of these run.
        Route::middleware('organization')->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'show']);

            Route::get('/onboarding', [OnboardingController::class, 'show']);
            Route::post('/onboarding/dismiss', [OnboardingController::class, 'dismiss']);

            // Regional settings (v3.0.0): currency, language,
            // country, timezone, and date/time formats for the
            // organization, plus the formatting and conversion
            // helpers and the regional workflow templates.
            Route::get('/regional', [RegionalController::class, 'show']);
            Route::put('/regional', [RegionalController::class, 'update']);
            Route::get('/regional/format', [RegionalController::class, 'format']);
            Route::post('/regional/convert', [RegionalController::class, 'convert']);
            Route::get('/regional/workflows', [RegionalController::class, 'workflows']);

            // Transportation segments (v3.1.0): the seeded
            // segment profiles, the organization's per-segment
            // configuration and demand signals, and the segment
            // workflow templates.
            Route::get('/segments', [SegmentController::class, 'show']);
            Route::put('/segments/{segment}', [SegmentController::class, 'update']);
            Route::get('/segments/workflows', [SegmentController::class, 'workflows']);

            Route::get('/saved-views', [SavedViewController::class, 'index']);
            Route::post('/saved-views', [SavedViewController::class, 'store']);
            Route::put('/saved-views/{savedView}', [SavedViewController::class, 'update']);
            Route::delete('/saved-views/{savedView}', [SavedViewController::class, 'destroy']);

            Route::get('/members', [OrganizationMemberController::class, 'index']);
            Route::put('/members/{member}', [OrganizationMemberController::class, 'update']);
            Route::delete('/members/{member}', [OrganizationMemberController::class, 'destroy']);

            Route::get('/invitations', [OrganizationInvitationController::class, 'index']);
            Route::post('/invitations', [OrganizationInvitationController::class, 'store']);
            Route::delete('/invitations/{invitation}', [OrganizationInvitationController::class, 'destroy']);

            Route::get('/carriers', [CarrierController::class, 'index']);
            Route::post('/carriers', [CarrierController::class, 'store']);
            Route::put('/carriers/{carrier}', [CarrierController::class, 'update']);

            // Fixed shipment paths must come before /shipments/{shipment},
            // or "export" and "import" would bind as a shipment id.
            Route::get('/shipments/export', [ShipmentController::class, 'export']);
            Route::post('/shipments/import/preview', [ShipmentImportController::class, 'preview']);
            Route::post('/shipments/import/confirm', [ShipmentImportController::class, 'confirm']);
            Route::post('/shipments/bulk-status', [ShipmentController::class, 'bulkStatus']);
            Route::post('/shipments/bulk-archive', [ShipmentController::class, 'bulkArchive']);
            Route::get('/shipments', [ShipmentController::class, 'index']);
            Route::post('/shipments', [ShipmentController::class, 'store']);
            Route::get('/shipments/{shipment}', [ShipmentController::class, 'show']);
            Route::put('/shipments/{shipment}', [ShipmentController::class, 'update']);
            Route::post('/shipments/{shipment}/archive', [ShipmentController::class, 'archive']);

            Route::get('/shipments/{shipment}/events', [ShipmentEventController::class, 'index']);
            Route::post('/shipments/{shipment}/events', [ShipmentEventController::class, 'store']);

            Route::get('/event-categories', [EventCategoryController::class, 'index']);
            Route::post('/event-categories', [EventCategoryController::class, 'store']);
            Route::put('/event-categories/{category}', [EventCategoryController::class, 'update']);
            Route::delete('/event-categories/{category}', [EventCategoryController::class, 'destroy']);

            Route::get('/events/{event}', [ShipmentEventController::class, 'show']);
            Route::put('/events/{event}', [ShipmentEventController::class, 'update']);
            Route::delete('/events/{event}', [ShipmentEventController::class, 'destroy']);

            Route::get('/evidence', [EvidenceFileController::class, 'index']);
            Route::post('/evidence', [EvidenceFileController::class, 'store']);
            Route::get('/evidence/{evidence}', [EvidenceFileController::class, 'show']);
            Route::get('/evidence/{evidence}/download', [EvidenceFileController::class, 'download']);
            Route::get('/evidence/{evidence}/preview', [EvidenceFileController::class, 'preview']);
            Route::put('/evidence/{evidence}/verification', [EvidenceFileController::class, 'verify']);
            Route::delete('/evidence/{evidence}', [EvidenceFileController::class, 'destroy']);

            Route::get('/claims/export', [ClaimController::class, 'export']);
            Route::get('/claims', [ClaimController::class, 'index']);
            Route::post('/claims', [ClaimController::class, 'store']);
            Route::post('/claims/bulk-transition', [ClaimController::class, 'bulkTransition']);
            Route::post('/claims/bulk-delete', [ClaimController::class, 'bulkDelete']);
            Route::get('/claims/{claim}', [ClaimController::class, 'show']);
            Route::put('/claims/{claim}', [ClaimController::class, 'update']);
            Route::post('/claims/{claim}/transition', [ClaimController::class, 'transition']);
            Route::post('/claims/{claim}/review', [ClaimController::class, 'review']);
            Route::get('/claims/{claim}/review-notes', [ClaimReviewNoteController::class, 'index']);
            Route::post('/claims/{claim}/review-notes', [ClaimReviewNoteController::class, 'store']);
            Route::post('/claims/{claim}/record-payment', [ClaimController::class, 'recordPayment']);
            Route::get('/claims/{claim}/history', [ClaimController::class, 'history']);
            Route::get('/claims/{claim}/evidence', [ClaimController::class, 'evidence']);
            Route::post('/claims/{claim}/evidence', [ClaimController::class, 'attachEvidence']);
            Route::delete('/claims/{claim}/evidence/{evidence}', [ClaimController::class, 'detachEvidence']);
            Route::get('/claims/{claim}/readiness', [ClaimController::class, 'readiness']);
            Route::post('/claims/{claim}/readiness/override', [ClaimController::class, 'overrideReadiness']);

            Route::get('/evidence-requirements', [EvidenceRequirementController::class, 'index']);
            Route::post('/evidence-requirements', [EvidenceRequirementController::class, 'store']);
            Route::put('/evidence-requirements/{requirement}', [EvidenceRequirementController::class, 'update']);
            Route::delete('/evidence-requirements/{requirement}', [EvidenceRequirementController::class, 'destroy']);

            Route::get('/deadlines', [ClaimDeadlineController::class, 'index']);
            Route::get('/deadlines/{deadline}', [ClaimDeadlineController::class, 'show']);
            Route::put('/deadlines/{deadline}', [ClaimDeadlineController::class, 'update']);
            Route::post('/claims/{claim}/deadline', [ClaimDeadlineController::class, 'store']);

            Route::post('/claims/{claim}/package', [ClaimPackageController::class, 'store']);
            Route::get('/claims/{claim}/package', [ClaimPackageController::class, 'show']);
            Route::get('/documents/{document}/download', [ClaimPackageController::class, 'download']);

            // Audit trail: read-only by design. There are no store,
            // update, or delete routes for audit rows. The export
            // (v2.0.3) is an enterprise control: it needs
            // manage-enterprise and the Growth plan or better.
            Route::get('/audit-logs', [AuditLogController::class, 'index']);
            Route::get('/audit-logs/export', [AuditLogController::class, 'export']);

            // The member's own notifications. The fixed unread-count
            // path must come before any /notifications/{id} route.
            Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
            Route::get('/notifications', [NotificationController::class, 'index']);
            Route::post('/notifications/read-all', [NotificationController::class, 'readAll']);
            Route::post('/notifications/{notification}/read', [NotificationController::class, 'read']);

            Route::get('/notification-preferences', [NotificationPreferenceController::class, 'index']);
            Route::put('/notification-preferences', [NotificationPreferenceController::class, 'update']);

            Route::get('/reports/summary', [ReportController::class, 'summary']);
            Route::get('/reports/recovery-history', [ReportController::class, 'recoveryHistory']);
            Route::get('/reports/export', [ReportController::class, 'export']);

            // Advanced reporting (v3.3.0, last version of
            // Phase 8): scheduled report definitions and
            // exportable report bundles. Reading needs
            // view-reports; creating, changing, running, and
            // downloading need export-reports. Everything
            // needs the reports entitlement (Free refused
            // with 402). Bundles are local files only: nothing
            // is emailed.
            Route::get('/reports/templates', [AdvancedReportController::class, 'templates']);
            Route::get('/reports/definitions', [AdvancedReportController::class, 'indexDefinitions']);
            Route::post('/reports/definitions', [AdvancedReportController::class, 'storeDefinition']);
            Route::get('/reports/definitions/{reportDefinition}', [AdvancedReportController::class, 'showDefinition']);
            Route::put('/reports/definitions/{reportDefinition}', [AdvancedReportController::class, 'updateDefinition']);
            Route::delete('/reports/definitions/{reportDefinition}', [AdvancedReportController::class, 'destroyDefinition']);
            Route::post('/reports/definitions/{reportDefinition}/run', [AdvancedReportController::class, 'runDefinition']);
            Route::post('/reports/run-once', [AdvancedReportController::class, 'runOnce']);
            Route::get('/reports/bundles', [AdvancedReportController::class, 'indexBundles']);
            Route::get('/reports/bundles/{reportBundle}/download', [AdvancedReportController::class, 'downloadBundle']);

            // Customization (v1.1.2): custom fields, evidence
            // templates, deadline settings, and export templates.
            // All write routes require manage-customization (owner,
            // admin, operations manager).
            Route::get('/custom-fields', [CustomFieldController::class, 'index']);
            Route::post('/custom-fields', [CustomFieldController::class, 'store']);
            Route::get('/custom-fields/{field}', [CustomFieldController::class, 'show']);
            Route::put('/custom-fields/{field}', [CustomFieldController::class, 'update']);
            Route::delete('/custom-fields/{field}', [CustomFieldController::class, 'destroy']);

            Route::get('/evidence-templates', [EvidenceTemplateController::class, 'index']);
            Route::post('/evidence-templates', [EvidenceTemplateController::class, 'store']);
            Route::get('/evidence-templates/{template}', [EvidenceTemplateController::class, 'show']);
            Route::put('/evidence-templates/{template}', [EvidenceTemplateController::class, 'update']);
            Route::delete('/evidence-templates/{template}', [EvidenceTemplateController::class, 'destroy']);
            Route::post('/evidence-templates/{template}/apply-to-claim/{claim}', [EvidenceTemplateController::class, 'applyToClaim']);

            Route::get('/deadline-settings/resolve', [DeadlineSettingController::class, 'resolve']);
            Route::get('/deadline-settings', [DeadlineSettingController::class, 'index']);
            Route::post('/deadline-settings', [DeadlineSettingController::class, 'store']);
            Route::get('/deadline-settings/{setting}', [DeadlineSettingController::class, 'show']);
            Route::put('/deadline-settings/{setting}', [DeadlineSettingController::class, 'update']);
            Route::delete('/deadline-settings/{setting}', [DeadlineSettingController::class, 'destroy']);

            Route::get('/export-templates/available-columns', [ExportTemplateController::class, 'availableColumns']);
            Route::get('/export-templates', [ExportTemplateController::class, 'index']);
            Route::post('/export-templates', [ExportTemplateController::class, 'store']);
            Route::get('/export-templates/{template}', [ExportTemplateController::class, 'show']);
            Route::put('/export-templates/{template}', [ExportTemplateController::class, 'update']);
            Route::delete('/export-templates/{template}', [ExportTemplateController::class, 'destroy']);
            Route::post('/export-templates/{template}/set-default', [ExportTemplateController::class, 'setDefault']);

            // Operations (v1.1.1): detailed health, queue depth,
            // failed jobs, and recent errors. All require the
            // view-operations permission (owner and admin) and are
            // tenant-scoped to the resolved organization.
            Route::get('/ops/health', [HealthController::class, 'ops']);
            Route::get('/ops/queue', [OpsController::class, 'queue']);
            Route::get('/ops/failed-jobs', [OpsController::class, 'failedJobs']);
            Route::post('/ops/failed-jobs/retry-all', [OpsController::class, 'retryAllFailedJobs']);
            Route::post('/ops/failed-jobs/flush', [OpsController::class, 'flushFailedJobs']);
            Route::post('/ops/failed-jobs/{uuid}/retry', [OpsController::class, 'retryFailedJob']);
            Route::post('/ops/failed-jobs/{uuid}/forget', [OpsController::class, 'forgetFailedJob']);
            Route::get('/ops/errors', [OpsController::class, 'errors']);
            Route::get('/ops/monitoring', [OpsController::class, 'monitoring']);
            Route::post('/ops/monitoring/check', [OpsController::class, 'runMonitoringCheck']);

            // Backups (v1.1.3): deployment-wide backups, attributed
            // to the requesting organization. All require
            // manage-security (owner and admin). Restores are not
            // exposed here: restoring replaces the live database,
            // so it stays an operator action (`backup:restore`).
            Route::get('/backups', [BackupController::class, 'index']);
            Route::post('/backups', [BackupController::class, 'store']);
            Route::get('/backups/{backup}', [BackupController::class, 'show']);
            Route::post('/backups/{backup}/verify', [BackupController::class, 'verify']);

            // Retention (v1.1.3): effective retention settings and
            // per-organization overrides, in days. 0 keeps forever.
            // The preview and purge (v2.0.3) are enterprise
            // controls: they need manage-enterprise and the Growth
            // plan or better. Purge dry-runs by default; pass
            // dry_run=false to actually delete.
            Route::get('/retention', [RetentionController::class, 'show']);
            Route::put('/retention', [RetentionController::class, 'update']);
            Route::get('/retention/preview', [RetentionController::class, 'preview']);
            Route::post('/retention/purge', [RetentionController::class, 'purge']);

            // Security (v1.1.3): production-readiness checks and
            // the security event log (failed logins, authorization
            // denials). Both require manage-security.
            Route::get('/security/check', [SecurityController::class, 'check']);
            Route::get('/security/events', [SecurityController::class, 'events']);

            // Security policies (v2.0.3): the organization's own
            // policy row, plus password and IP checks against it.
            // All four need manage-enterprise and the Growth plan
            // or better. Only the password rules are enforced by
            // code (on password change); IP ranges are check-only
            // and two-factor is recorded policy only.
            Route::get('/security/policies', [SecurityPolicyController::class, 'show']);
            Route::put('/security/policies', [SecurityPolicyController::class, 'update']);
            Route::post('/security/policies/check-password', [SecurityPolicyController::class, 'checkPassword']);
            Route::post('/security/policies/check-ip', [SecurityPolicyController::class, 'checkIp']);

            // Billing (v1.2.0): plans, checkout, trials, plan
            // changes, cancellations, invoices, payment methods,
            // and the mocked billing portal. All require
            // manage-billing (owner, admin, billing staff), except
            // the plan catalog, which any member may read.
            Route::get('/billing/plans', [BillingController::class, 'plans']);
            Route::get('/billing/subscription', [BillingController::class, 'subscription']);
            Route::post('/billing/checkout', [BillingController::class, 'startCheckout']);
            Route::post('/billing/checkout/{session}/complete', [BillingController::class, 'completeCheckout']);
            Route::post('/billing/trials', [BillingController::class, 'startTrial']);
            Route::post('/billing/subscription/change-plan', [BillingController::class, 'changePlan']);
            Route::post('/billing/subscription/cancel', [BillingController::class, 'cancel']);
            Route::post('/billing/subscription/resume', [BillingController::class, 'resume']);
            Route::get('/billing/invoices', [BillingController::class, 'invoices']);
            Route::get('/billing/invoices/{invoice}', [BillingController::class, 'invoice']);
            Route::post('/billing/invoices/{invoice}/pay', [BillingController::class, 'payInvoice']);
            Route::post('/billing/invoices/{invoice}/refund', [BillingController::class, 'refundInvoice']);
            Route::get('/billing/events', [BillingController::class, 'billingEvents']);
            Route::post('/billing/payment-method', [BillingController::class, 'updatePaymentMethod']);
            Route::post('/billing/portal', [BillingController::class, 'createPortalSession']);
            Route::get('/billing/usage', [BillingController::class, 'usage']);
            Route::post('/billing/webhooks/simulate', [BillingWebhookController::class, 'simulate']);

            // Support tickets (v1.2.3): any member may open a ticket
            // and reply on it; triage, status changes, and internal
            // notes need manage-support (owner and admin).
            Route::get('/support/tickets', [SupportTicketController::class, 'index']);
            Route::post('/support/tickets', [SupportTicketController::class, 'store']);
            Route::get('/support/tickets/{ticket}', [SupportTicketController::class, 'show']);
            Route::post('/support/tickets/{ticket}/messages', [SupportTicketController::class, 'reply']);
            Route::post('/support/tickets/{ticket}/status', [SupportTicketController::class, 'setStatus']);

            // Email intake (v1.3.0): organization-specific inbound
            // addresses and the manual matching interface. Any
            // member may list and read addresses and emails;
            // creating, regenerating, and deactivating addresses,
            // and matching, unmatching, and dismissing emails need
            // manage-email-intake (owner, admin, operations
            // manager, dispatcher).
            Route::get('/email-intake/addresses', [InboundEmailAddressController::class, 'index']);
            Route::post('/email-intake/addresses', [InboundEmailAddressController::class, 'store']);
            Route::post('/email-intake/addresses/{address}/regenerate', [InboundEmailAddressController::class, 'regenerate']);
            Route::post('/email-intake/addresses/{address}/deactivate', [InboundEmailAddressController::class, 'deactivate']);
            Route::get('/email-intake/emails', [InboundEmailController::class, 'index']);
            Route::get('/email-intake/emails/{email}', [InboundEmailController::class, 'show']);
            Route::post('/email-intake/emails/{email}/match', [InboundEmailController::class, 'match']);
            Route::post('/email-intake/emails/{email}/unmatch', [InboundEmailController::class, 'unmatch']);
            Route::post('/email-intake/emails/{email}/dismiss', [InboundEmailController::class, 'dismiss']);

            // Advanced imports (v1.3.1): saved CSV mappings,
            // import history with row-level error correction,
            // scheduled imports, and synchronization workflows.
            // Any member may list and read; creating, updating,
            // deleting, running, and correcting need
            // manage-imports (owner, admin, operations manager,
            // dispatcher). The two-step shipment CSV upload
            // (preview/confirm) still needs import-shipments.
            Route::get('/imports/mappings', [ImportMappingController::class, 'index']);
            Route::post('/imports/mappings', [ImportMappingController::class, 'store']);
            Route::get('/imports/mappings/{mapping}', [ImportMappingController::class, 'show']);
            Route::put('/imports/mappings/{mapping}', [ImportMappingController::class, 'update']);
            Route::delete('/imports/mappings/{mapping}', [ImportMappingController::class, 'destroy']);
            Route::get('/imports/runs', [ImportRunController::class, 'index']);
            Route::get('/imports/runs/{run}', [ImportRunController::class, 'show']);
            Route::get('/imports/runs/{run}/rows', [ImportRunController::class, 'rows']);
            Route::post('/imports/runs/{run}/rows/{row}/correct', [ImportRunController::class, 'correctRow']);
            Route::get('/imports/schedules', [ImportScheduleController::class, 'index']);
            Route::post('/imports/schedules', [ImportScheduleController::class, 'store']);
            Route::get('/imports/schedules/{schedule}', [ImportScheduleController::class, 'show']);
            Route::put('/imports/schedules/{schedule}', [ImportScheduleController::class, 'update']);
            Route::delete('/imports/schedules/{schedule}', [ImportScheduleController::class, 'destroy']);
            Route::post('/imports/schedules/{schedule}/run', [ImportScheduleController::class, 'run']);
            Route::get('/imports/sync-runs', [SyncRunController::class, 'index']);
            Route::post('/imports/sync-runs', [SyncRunController::class, 'store']);
            Route::get('/imports/sync-runs/{syncRun}', [SyncRunController::class, 'show']);
            Route::post('/imports/sync-runs/{syncRun}/run', [SyncRunController::class, 'run']);
            Route::delete('/imports/sync-runs/{syncRun}', [SyncRunController::class, 'destroy']);

            // TMS integrations (v1.3.2): a generic provider
            // adapter with a mock provider and Trimble
            // TMW.Suite modelled schema-only. Any member may
            // list integrations, providers, and sync runs;
            // creating, updating, deleting, testing, and
            // syncing need manage-tms-integrations (owner,
            // admin, operations manager, dispatcher).
            // Credentials are never returned by the API.
            Route::get('/tms/providers', [TmsIntegrationController::class, 'providers']);
            Route::get('/tms/integrations', [TmsIntegrationController::class, 'index']);
            Route::post('/tms/integrations', [TmsIntegrationController::class, 'store']);
            Route::get('/tms/integrations/{integration}', [TmsIntegrationController::class, 'show']);
            Route::put('/tms/integrations/{integration}', [TmsIntegrationController::class, 'update']);
            Route::delete('/tms/integrations/{integration}', [TmsIntegrationController::class, 'destroy']);
            Route::post('/tms/integrations/{integration}/test', [TmsIntegrationController::class, 'test']);
            Route::post('/tms/integrations/{integration}/sync', [TmsIntegrationController::class, 'sync']);
            Route::get('/tms/sync-runs', [TmsSyncRunController::class, 'index']);
            Route::get('/tms/sync-runs/{syncRun}', [TmsSyncRunController::class, 'show']);

            // Communication integrations (v1.3.3): Slack,
            // Teams, and mock channels behind a provider
            // adapter, delivery history, and driver evidence
            // submission links. Any member may list channels,
            // links, and deliveries; creating, updating,
            // deleting, testing, resending, and revoking need
            // manage-communications (owner, admin, operations
            // manager, dispatcher). Webhook URLs are stored
            // encrypted and never returned by the API. No live
            // delivery exists: every send is logged, never sent.
            Route::get('/comms/providers', [CommunicationChannelController::class, 'providers']);
            Route::get('/comms/channels', [CommunicationChannelController::class, 'index']);
            Route::post('/comms/channels', [CommunicationChannelController::class, 'store']);
            Route::get('/comms/channels/{channel}', [CommunicationChannelController::class, 'show']);
            Route::put('/comms/channels/{channel}', [CommunicationChannelController::class, 'update']);
            Route::delete('/comms/channels/{channel}', [CommunicationChannelController::class, 'destroy']);
            Route::post('/comms/channels/{channel}/test', [CommunicationChannelController::class, 'test']);
            Route::get('/comms/deliveries', [CommunicationDeliveryController::class, 'index']);
            Route::get('/comms/deliveries/{delivery}', [CommunicationDeliveryController::class, 'show']);
            Route::get('/comms/driver-links', [DriverEvidenceLinkController::class, 'index']);
            Route::post('/comms/driver-links', [DriverEvidenceLinkController::class, 'store']);
            Route::get('/comms/driver-links/{link}', [DriverEvidenceLinkController::class, 'show']);
            Route::delete('/comms/driver-links/{link}', [DriverEvidenceLinkController::class, 'destroy']);
            Route::post('/comms/driver-links/{link}/resend', [DriverEvidenceLinkController::class, 'resend']);
            Route::get('/comms/driver-links/{link}/submissions', [DriverEvidenceLinkController::class, 'submissions']);

            // Financial reconciliation (v1.5.0): the claim
            // payment ledger, claim balances, org summary, and
            // reconciliation reports. Any member may read the
            // ledger, balances, summary, and reports; recording
            // or voiding a payment and generating a report need
            // manage-reconciliation (owner, admin, operations
            // manager, dispatcher). Partial payments are normal:
            // the claim stays accepted until the paid total
            // reaches the amount due. Nothing here moves real
            // money: the ledger only records what the org says
            // it received.
            Route::get('/reconciliation/summary', [ReconciliationController::class, 'summary']);
            Route::get('/reconciliation/by-category', [ReconciliationController::class, 'byCategory']);
            Route::get('/reconciliation/aging', [ReconciliationController::class, 'aging']);
            Route::get('/reconciliation/ledger', [ReconciliationController::class, 'ledger']);
            Route::get('/reconciliation/ledger/{payment}', [ReconciliationController::class, 'showPayment']);
            Route::post('/reconciliation/claims/{claim}/payments', [ReconciliationController::class, 'recordPayment']);
            Route::delete('/reconciliation/ledger/{payment}', [ReconciliationController::class, 'voidPayment']);
            Route::get('/reconciliation/claims/{claim}', [ReconciliationController::class, 'claimBalance']);
            Route::get('/reconciliation/reports', [ReconciliationController::class, 'reports']);
            Route::post('/reconciliation/reports', [ReconciliationController::class, 'generateReport']);
            Route::get('/reconciliation/reports/{report}', [ReconciliationController::class, 'showReport']);

            // Advanced analytics (v1.5.1): recovery and
            // rejection rates, average submission and payment
            // times, broker, carrier, and event-type
            // performance, and monthly/yearly comparisons,
            // with CSV exports. Reading needs view-analytics
            // (owner, admin, operations manager, dispatcher,
            // billing staff, viewer); exporting needs
            // export-reports. Analytics is a full report, so
            // the Free plan is refused with a 402, the same
            // as the reports module. Every metric is computed
            // from the org's own recorded claims, shipments,
            // and payments; money is summed as recorded, with
            // no conversion, and every average carries its
            // sample size.
            Route::get('/analytics/overview', [AnalyticsController::class, 'overview']);
            Route::get('/analytics/segments', [AnalyticsController::class, 'segments']);
            Route::get('/analytics/brokers', [AnalyticsController::class, 'brokers']);
            Route::get('/analytics/carriers', [AnalyticsController::class, 'carriers']);
            Route::get('/analytics/carrier-financials', [AnalyticsController::class, 'carrierFinancials']);
            Route::get('/analytics/event-types', [AnalyticsController::class, 'eventTypes']);
            Route::get('/analytics/monthly', [AnalyticsController::class, 'monthly']);
            Route::get('/analytics/yearly', [AnalyticsController::class, 'yearly']);
            Route::get('/analytics/export', [AnalyticsController::class, 'export']);

            // Predictive analytics (v3.2.0): transparent
            // statistical forecasting on the org's own
            // recorded claims — recovery forecasting,
            // revenue leakage prediction, anomaly
            // detection, historical performance
            // forecasting, operational benchmarking,
            // confidence-based recommendations, and model
            // accuracy monitoring (backtesting). Same
            // readers and the same plan gate as analytics:
            // view-analytics, Free plan refused with a
            // 402. There is no machine learning here: no
            // trained models, no external data, no black
            // boxes. Every number is computed from the
            // org's own recorded claims, shipments, and
            // payments, with the method and the sample
            // size shown, and an explicit
            // insufficient-data answer when the recorded
            // history is too thin. Benchmarks compare the
            // org with its own earlier history; the
            // reference ranges are reference ranges only,
            // never industry data.
            Route::get('/forecasting/recovery', [PredictiveAnalyticsController::class, 'recovery']);
            Route::get('/forecasting/leakage', [PredictiveAnalyticsController::class, 'leakage']);
            Route::get('/forecasting/anomalies', [PredictiveAnalyticsController::class, 'anomalies']);
            Route::get('/forecasting/trends', [PredictiveAnalyticsController::class, 'trends']);
            Route::get('/forecasting/benchmarks', [PredictiveAnalyticsController::class, 'benchmarks']);
            Route::get('/forecasting/recommendations', [PredictiveAnalyticsController::class, 'recommendations']);
            Route::get('/forecasting/accuracy', [PredictiveAnalyticsController::class, 'accuracy']);

            // Operational intelligence (v1.5.2): detention
            // trends, facility performance, rejection reasons,
            // missing-evidence trends, broker-level trends,
            // revenue leakage, and deterministic operational
            // recommendations. Same readers and the same plan
            // gate as analytics: view-analytics, Free plan
            // refused with a 402. Every number is computed
            // from the org's own recorded claims, shipments,
            // payments, and evidence; money is summed as
            // recorded, with no conversion, and every average
            // carries its sample size.
            Route::get('/operations/detention-trends', [OperationalIntelligenceController::class, 'detentionTrends']);
            Route::get('/operations/facilities', [OperationalIntelligenceController::class, 'facilities']);
            Route::get('/operations/rejection-reasons', [OperationalIntelligenceController::class, 'rejectionReasons']);
            Route::get('/operations/missing-evidence', [OperationalIntelligenceController::class, 'missingEvidence']);
            Route::get('/operations/broker-trends', [OperationalIntelligenceController::class, 'brokerTrends']);
            Route::get('/operations/revenue-leakage', [OperationalIntelligenceController::class, 'revenueLeakage']);
            Route::get('/operations/recommendations', [OperationalIntelligenceController::class, 'recommendations']);

            // Workflow engine (v2.0.0): configuration, dry-run
            // evaluation, and execution history with approval
            // checkpoints and manual retries. Any member may
            // list workflows and read runs. Creating, changing,
            // deleting, testing, and retrying need
            // manage-workflows (owner, admin, operations
            // manager, dispatcher) and the Starter plan or
            // better: the Free plan is refused with a 402.
            // Approving or rejecting a checkpoint needs the
            // role the checkpoint names (or the owner); the
            // engine enforces that. The runs routes come first
            // so /workflows/runs is not read as a workflow id.
            Route::get('/workflows/runs', [WorkflowController::class, 'runs']);
            Route::get('/workflows/runs/{run}', [WorkflowController::class, 'showRun']);
            Route::post('/workflows/runs/{run}/retry', [WorkflowController::class, 'retryRun']);
            Route::post('/workflows/runs/{run}/approve', [WorkflowController::class, 'approveRun']);
            Route::post('/workflows/runs/{run}/reject', [WorkflowController::class, 'rejectRun']);
            // Expense recovery templates (v2.1.2): the template
            // routes come before /workflows/{workflow} so
            // /workflows/templates is not read as a workflow id.
            Route::get('/workflows/templates', [WorkflowController::class, 'templates']);
            Route::post('/workflows/templates/{key}/install', [WorkflowController::class, 'installTemplate']);
            Route::get('/workflows', [WorkflowController::class, 'index']);
            Route::post('/workflows', [WorkflowController::class, 'store']);
            Route::get('/workflows/{workflow}', [WorkflowController::class, 'show']);
            Route::put('/workflows/{workflow}', [WorkflowController::class, 'update']);
            Route::delete('/workflows/{workflow}', [WorkflowController::class, 'destroy']);
            Route::post('/workflows/{workflow}/test', [WorkflowController::class, 'test']);

            // AI document processing (v2.0.1): OCR extraction,
            // classification, field extraction, shipment
            // matching, duplicate detection, human verification,
            // and accuracy monitoring. Any member may list
            // extractions and read the queue and accuracy.
            // Processing and verification need
            // manage-document-processing (owner, admin,
            // operations manager, dispatcher) and the Starter
            // plan or better: the Free plan is refused with a
            // 402. The queue and accuracy routes come first so
            // /documents/queue is not read as an extraction id.
            Route::get('/documents/queue', [DocumentProcessingController::class, 'queue']);
            Route::get('/documents/accuracy', [DocumentProcessingController::class, 'accuracy']);
            Route::post('/documents/process', [DocumentProcessingController::class, 'process']);
            Route::get('/documents', [DocumentProcessingController::class, 'index']);
            Route::get('/documents/{extraction}', [DocumentProcessingController::class, 'show']);
            Route::post('/documents/{extraction}/fields/{field}/verify', [DocumentProcessingController::class, 'verifyField']);
            Route::post('/documents/{extraction}/verify', [DocumentProcessingController::class, 'verify']);
            Route::post('/documents/{extraction}/reject', [DocumentProcessingController::class, 'reject']);
            Route::post('/documents/{extraction}/link-shipment', [DocumentProcessingController::class, 'linkShipment']);
            Route::post('/documents/{extraction}/dismiss-match', [DocumentProcessingController::class, 'dismissMatch']);

            // Public API keys (v2.0.2): Bearer keys for the
            // public API. Managing keys needs manage-api-keys
            // (owner, admin, operations manager, dispatcher)
            // and the Starter plan or better: the Free plan is
            // refused with a 402. The full key is returned
            // exactly once, at creation or rotation.
            Route::get('/api-keys', [ApiKeyController::class, 'index']);
            Route::post('/api-keys', [ApiKeyController::class, 'store']);
            Route::get('/api-keys/{apiKey}', [ApiKeyController::class, 'show']);
            Route::post('/api-keys/{apiKey}/rotate', [ApiKeyController::class, 'rotate']);
            Route::delete('/api-keys/{apiKey}', [ApiKeyController::class, 'destroy']);

            // Webhook endpoints (v2.0.2): organization webhook
            // subscriptions and delivery history. Managing
            // endpoints needs manage-integrations (owner,
            // admin, operations manager, dispatcher) and the
            // Starter plan or better. The signing secret is
            // returned once, at creation; the target URL is
            // stored encrypted and never returned.
            Route::get('/webhooks', [WebhookController::class, 'index']);
            Route::post('/webhooks', [WebhookController::class, 'store']);
            Route::get('/webhooks/{webhook}', [WebhookController::class, 'show']);
            Route::put('/webhooks/{webhook}', [WebhookController::class, 'update']);
            Route::delete('/webhooks/{webhook}', [WebhookController::class, 'destroy']);
            Route::post('/webhooks/{webhook}/test', [WebhookController::class, 'test']);
            Route::get('/webhooks/{webhook}/deliveries', [WebhookController::class, 'deliveries']);

            // Accounting integrations (v2.0.2): mock provider
            // connections (QuickBooks / Xero modelled
            // schema-only). Managing connections needs
            // manage-integrations and the Starter plan or
            // better. A sync exports recorded payments to the
            // provider's dummy shape; no money moves.
            Route::get('/accounting/providers', [AccountingController::class, 'providers']);
            Route::get('/accounting', [AccountingController::class, 'index']);
            Route::post('/accounting', [AccountingController::class, 'store']);
            Route::get('/accounting/{accounting}', [AccountingController::class, 'show']);
            Route::post('/accounting/{accounting}/test', [AccountingController::class, 'test']);
            Route::post('/accounting/{accounting}/sync', [AccountingController::class, 'sync']);
            Route::delete('/accounting/{accounting}', [AccountingController::class, 'destroy']);

            // Integration marketplace (v2.1.3, last version of
            // Phase 7): the integration directory, third-party
            // registration, developer onboarding, the extension
            // framework, webhook subscriptions, integration
            // permissions, and integration monitoring. Managing
            // integrations needs manage-integrations (owner,
            // admin, operations manager, dispatcher); writes
            // need the Starter plan or better (Free refused
            // with 402), reads are open to every member with
            // the permission, following the webhook pattern.
            // The static routes come before /integrations/{id}
            // so /integrations/directory is never read as an
            // integration id. No live third-party provider is
            // wired: credentials are stored encrypted, never
            // returned, and never verified against a live
            // provider.
            Route::get('/integrations/directory', [IntegrationController::class, 'directory']);
            Route::get('/integrations/enterprise-types', [IntegrationController::class, 'enterpriseTypes']);
            Route::get('/integrations/onboarding', [IntegrationController::class, 'onboarding']);
            Route::get('/integrations/extension-points', [IntegrationController::class, 'extensionPoints']);
            Route::get('/integrations/permissions', [IntegrationController::class, 'permissions']);
            Route::get('/integrations/monitoring', [IntegrationController::class, 'monitoring']);
            Route::get('/integrations/subscriptions', [IntegrationController::class, 'subscriptions']);
            Route::get('/integrations', [IntegrationController::class, 'index']);
            Route::post('/integrations', [IntegrationController::class, 'store']);
            Route::get('/integrations/{integration}', [IntegrationController::class, 'show']);
            Route::put('/integrations/{integration}', [IntegrationController::class, 'update']);
            Route::delete('/integrations/{integration}', [IntegrationController::class, 'destroy']);
            Route::post('/integrations/{integration}/test', [IntegrationController::class, 'test']);
            Route::get('/integrations/{integration}/deliveries', [IntegrationController::class, 'deliveries']);
            Route::get('/integrations/{integration}/monitoring', [IntegrationController::class, 'monitoringFor']);

            // Extension management (v3.3.0, last version of
            // Phase 8): the in-app extension registry. An
            // extension is a registered integration or a
            // standalone webhook endpoint — nothing else.
            // There is no plugin runtime and no third-party
            // code execution: enabling or disabling only
            // flips the recorded status.
            Route::get('/extensions', [ExtensionController::class, 'index']);
            Route::post('/extensions/{kind}/{id}/enable', [ExtensionController::class, 'enable']);
            Route::post('/extensions/{kind}/{id}/disable', [ExtensionController::class, 'disable']);
            Route::get('/extensions/{kind}/{id}/deliveries', [ExtensionController::class, 'deliveries']);
            Route::post('/integrations/{integration}/api-key', [IntegrationController::class, 'issueApiKey']);

            // Enterprise readiness (v2.0.3): disaster recovery,
            // load tests, alert rules and alerts, SLOs, and the
            // security self-assessment. Every route needs
            // manage-enterprise (owner, admin, operations
            // manager) and the Growth plan or better: the Free
            // and Starter plans are refused with a 402. The
            // /alert-rules/{rule} routes come before the
            // /alerts/{alert} routes only by grouping; the two
            // resources bind different models, so there is no
            // shadowing. The assessments/latest route comes
            // before any /assessments/{id} route (there is none).
            Route::get('/enterprise/disaster-recovery', [EnterpriseController::class, 'disasterRecovery']);
            Route::get('/enterprise/disaster-recovery/drills', [EnterpriseController::class, 'listDrills']);
            Route::post('/enterprise/disaster-recovery/drills', [EnterpriseController::class, 'runDrill']);
            Route::get('/enterprise/load-tests', [EnterpriseController::class, 'listLoadTests']);
            Route::post('/enterprise/load-tests', [EnterpriseController::class, 'runLoadTest']);
            Route::get('/enterprise/alert-rules', [EnterpriseController::class, 'listAlertRules']);
            Route::post('/enterprise/alert-rules', [EnterpriseController::class, 'storeAlertRule']);
            Route::get('/enterprise/alert-rules/{alertRule}', [EnterpriseController::class, 'showAlertRule']);
            Route::put('/enterprise/alert-rules/{alertRule}', [EnterpriseController::class, 'updateAlertRule']);
            Route::delete('/enterprise/alert-rules/{alertRule}', [EnterpriseController::class, 'destroyAlertRule']);
            Route::post('/enterprise/alert-rules/{alertRule}/evaluate', [EnterpriseController::class, 'evaluateAlertRule']);
            Route::get('/enterprise/alerts', [EnterpriseController::class, 'listAlerts']);
            Route::post('/enterprise/alerts/{alert}/acknowledge', [EnterpriseController::class, 'acknowledgeAlert']);
            Route::post('/enterprise/alerts/{alert}/resolve', [EnterpriseController::class, 'resolveAlert']);
            Route::get('/enterprise/slos', [EnterpriseController::class, 'listSlos']);
            Route::put('/enterprise/slos/{key}', [EnterpriseController::class, 'updateSlo']);
            Route::get('/enterprise/assessments/latest', [EnterpriseController::class, 'latestAssessment']);
            Route::get('/enterprise/assessments', [EnterpriseController::class, 'listAssessments']);
            Route::post('/enterprise/assessments', [EnterpriseController::class, 'generateAssessment']);

            // Final security and reliability audit (v3.3.0,
            // last version of Phase 8): a structured
            // self-assessment — a fresh security assessment,
            // a disaster-recovery drill, the security checks,
            // and a refresh of the written findings register.
            // This is NEVER a penetration test: no
            // penetration test has been run against this
            // application, and every response says so.
            Route::post('/enterprise/final-audit', [FinalAuditController::class, 'run']);
            Route::get('/enterprise/audit-findings', [FinalAuditController::class, 'indexFindings']);
            Route::post('/enterprise/audit-findings/{securityFinding}/acknowledge', [FinalAuditController::class, 'acknowledge']);
            Route::post('/enterprise/audit-findings/{securityFinding}/resolve', [FinalAuditController::class, 'resolve']);

            // Agency management (v2.1.0): partner links, carrier
            // management, the agency dashboard, consolidated
            // reporting, referral codes, commission rules and
            // computed earnings, and reseller workflows. Every
            // route needs manage-agency (owner, admin, operations
            // manager) and the Agency plan: every other plan is
            // refused with a 402. Carrier access is per-carrier:
            // owners and admins see every linked carrier, other
            // members need a grant for each carrier. The
            // /carriers/{id}/claims routes come before the
            // /partners/{link} routes only by grouping; the two
            // resources bind different models, so there is no
            // shadowing. The /referrals/{code} routes bind the
            // ReferralCode model, not a plain string.
            Route::get('/agency/dashboard', [AgencyController::class, 'dashboard']);
            Route::get('/agency/carriers', [AgencyController::class, 'listCarriers']);
            Route::get('/agency/carriers/{carrierOrganizationId}/claims', [AgencyController::class, 'listCarrierClaims']);
            Route::get('/agency/carriers/{carrierOrganizationId}/claims/{claim}', [AgencyController::class, 'showCarrierClaim']);
            Route::get('/agency/reports/consolidated', [AgencyController::class, 'consolidatedReport']);
            Route::get('/agency/reports/carrier-financials', [AgencyController::class, 'carrierFinancials']);
            Route::get('/agency/partners', [AgencyController::class, 'listLinks']);
            Route::post('/agency/partners', [AgencyController::class, 'storeLink']);
            Route::get('/agency/partner-directory', [AgencyController::class, 'partnerDirectory']);
            Route::get('/agency/partners/{partnerLink}', [AgencyController::class, 'showLink']);
            Route::put('/agency/partners/{partnerLink}/settings', [AgencyController::class, 'updateLinkSettings']);
            Route::post('/agency/partners/{partnerLink}/suspend', [AgencyController::class, 'suspendLink']);
            Route::post('/agency/partners/{partnerLink}/reactivate', [AgencyController::class, 'reactivateLink']);
            Route::post('/agency/partners/{partnerLink}/remove', [AgencyController::class, 'removeLink']);
            Route::post('/agency/partners/{partnerLink}/plan', [AgencyController::class, 'assignPlan']);
            Route::get('/agency/partners/{partnerLink}/grants', [AgencyController::class, 'listGrants']);
            Route::post('/agency/partners/{partnerLink}/grants', [AgencyController::class, 'storeGrant']);
            Route::delete('/agency/partners/{partnerLink}/grants/{grant}', [AgencyController::class, 'destroyGrant']);
            Route::get('/agency/referrals', [AgencyController::class, 'listCodes']);
            Route::post('/agency/referrals', [AgencyController::class, 'storeCode']);
            Route::get('/agency/referrals/{referralCode}', [AgencyController::class, 'showCode']);
            Route::post('/agency/referrals/{referralCode}/deactivate', [AgencyController::class, 'deactivateCode']);
            Route::get('/agency/commission-rules', [AgencyController::class, 'listRules']);
            Route::post('/agency/commission-rules', [AgencyController::class, 'storeRule']);
            Route::put('/agency/commission-rules/{commissionRule}', [AgencyController::class, 'updateRule']);
            Route::delete('/agency/commission-rules/{commissionRule}', [AgencyController::class, 'destroyRule']);
            Route::get('/agency/commissions', [AgencyController::class, 'commissions']);

            // Agency carrier branding (v2.1.1): an agency with
            // the manage scope on a carrier sets that carrier's
            // branding. Logo upload stays with the carrier
            // organization itself.
            Route::get('/agency/carriers/{carrierOrganizationId}/branding', [AgencyController::class, 'showCarrierBranding']);
            Route::put('/agency/carriers/{carrierOrganizationId}/branding', [AgencyController::class, 'updateCarrierBranding']);

            // White label (v2.1.1): custom branding, logos,
            // colors, custom domains, and partner-specific
            // email templates. Reads are open to every member
            // on every plan; writes need manage-branding
            // (owner, admin, operations manager) and the Agency
            // plan: every other plan is refused with a 402.
            Route::get('/branding', [BrandingController::class, 'show']);
            Route::put('/branding', [BrandingController::class, 'update']);
            Route::post('/branding/logo', [BrandingController::class, 'uploadLogo']);
            Route::delete('/branding/logo', [BrandingController::class, 'deleteLogo']);
            Route::get('/branding/customization', [BrandingController::class, 'showCustomization']);
            Route::put('/branding/customization', [BrandingController::class, 'updateCustomization']);
            Route::get('/branding/email-templates', [BrandingController::class, 'listTemplates']);
            Route::post('/branding/email-templates', [BrandingController::class, 'storeTemplate']);
            Route::get('/branding/email-templates/{emailTemplate}', [BrandingController::class, 'showTemplate']);
            Route::put('/branding/email-templates/{emailTemplate}', [BrandingController::class, 'updateTemplate']);
            Route::delete('/branding/email-templates/{emailTemplate}', [BrandingController::class, 'destroyTemplate']);
            Route::post('/branding/email-templates/{emailTemplate}/preview', [BrandingController::class, 'previewTemplate']);
            Route::post('/branding/email-templates/{emailTemplate}/send-test', [BrandingController::class, 'sendTestTemplate']);
            Route::put('/branding/email-templates/{emailTemplate}/sender-name', [BrandingController::class, 'updateTemplateSender']);
        });
    });

    // Billing provider webhooks (v1.2.0): public, authenticated by
    // the HMAC signature over the raw body. The portal session
    // endpoint is public too: the token in the URL is the
    // credential, and it expires after 30 minutes.
    Route::post('/billing/webhooks', [BillingWebhookController::class, 'handle']);
    Route::get('/billing/portal/{token}', [BillingWebhookController::class, 'portal']);

    // Inbound email webhook (v1.3.0): public, authenticated by
    // the HMAC signature over the raw body. The provider sends a
    // normalized JSON payload; no real provider is wired yet.
    // Tight rate limit with its own prefix, so inbound mail
    // cannot share a bucket with the marketing endpoints.
    Route::post('/email-intake/inbound', [EmailIntakeWebhookController::class, 'inbound'])
        ->middleware('throttle:120,1,email-intake');

    // Driver evidence submission (v1.3.3): public, the token
    // in the URL is the credential, exactly like the billing
    // portal token. The link is scoped to one shipment or
    // claim, expires, and is single-use by default. Tight
    // rate limit with its own prefix, so a driver upload
    // cannot share a bucket with the marketing endpoints.
    Route::get('/driver-evidence/{token}', [DriverEvidenceSubmissionController::class, 'show'])
        ->middleware('throttle:30,1,driver-evidence');
    Route::post('/driver-evidence/{token}/submit', [DriverEvidenceSubmissionController::class, 'submit'])
        ->middleware('throttle:10,1,driver-evidence-submit');

    // White-label public surface (v2.1.1): the logo stream and
    // the custom-domain resolver. Both are public because a
    // branded customer portal needs them without an account;
    // they reveal only public branding (display name, colors,
    // logo) or a 404. Tight rate limits with their own
    // prefixes, so a logo fetch cannot share a bucket with
    // the marketing endpoints.
    Route::get('/branding/logo/{organization}', [BrandingController::class, 'logo'])
        ->middleware('throttle:60,1,branding-logo');
    Route::get('/branding/resolve', [BrandingController::class, 'resolve'])
        ->middleware('throttle:60,1,branding-resolve');
});

// Public REST API (v2.0.2): a separate surface from the
// internal /api/v1 API the frontend uses. Authenticated by
// Bearer API key (the api-key middleware), never by user
// session. Keys are scoped per endpoint, rate limited per
// key, and refused with a 402 on the Free plan. The
// /broker routes come before /claims/{claim} so a broker
// status lookup is never read as a claim id.
Route::prefix('public/v1')->middleware(['correlation', 'api-key'])->group(function () {
    Route::get('/', [PublicApiController::class, 'index']);
    Route::get('/claims', [PublicApiController::class, 'listClaims']);
    Route::post('/claims', [PublicApiController::class, 'storeClaim']);
    Route::get('/broker/claims/{claim}/status', [PublicApiController::class, 'brokerClaimStatus']);
    Route::get('/claims/{claim}', [PublicApiController::class, 'showClaim']);
    Route::get('/shipments', [PublicApiController::class, 'listShipments']);
    Route::get('/shipments/{shipment}', [PublicApiController::class, 'showShipment']);
    Route::get('/payments', [PublicApiController::class, 'listPayments']);
    Route::get('/documents', [PublicApiController::class, 'listDocuments']);

    // Public sandbox (v2.1.3): fixed sample data for
    // developers with a sandbox key (ct_test_…). Both
    // endpoints answer without reading or writing any
    // organization data. Sandbox keys are valid only here;
    // the api-key middleware refuses them on every other
    // public route. A live key may also call these
    // endpoints, so an integration can verify its client
    // against the sample shape before it touches real data.
    Route::get('/sandbox/ping', [SandboxController::class, 'ping']);
    Route::get('/sandbox/sample-claim', [SandboxController::class, 'sampleClaim']);
});
