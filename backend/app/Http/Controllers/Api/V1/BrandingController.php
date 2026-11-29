<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\EmailTemplate;
use App\Models\Organization;
use App\Permission;
use App\Services\BrandingService;
use App\Services\EntitlementService;
use App\Services\PlatformCustomizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * White-label branding (v2.1.1): custom branding, logos,
 * colors, custom domains, branded customer portals, and
 * partner-specific email templates.
 *
 * Reads are open to every member of the organization and to
 * every plan: an organization that downgrades keeps its
 * stored branding readable. Writes need manage-branding
 * (owner, admin, operations manager) and the Agency plan:
 * every other plan is refused with a 402. Agency partners
 * set a carrier's branding through the agency surface, not
 * here.
 *
 * Honest limits: the logo lives on the local private disk
 * (no S3 on this deployment) and there is no malware
 * scanning; a custom domain is recorded only — no DNS
 * record is created, no TLS certificate is provisioned, and
 * no live DNS check runs; there is no real mailer, so a test
 * send writes the rendered mail to the configured mailer
 * (log in this deployment) and never claims a real delivery.
 */
class BrandingController extends Controller
{
    public function __construct(
        protected BrandingService $branding,
        protected PlatformCustomizationService $customization,
        protected EntitlementService $entitlements,
    ) {}

    // -- Branding ----------------------------------------------------------

    /**
     * The organization's branding, with the config defaults
     * filled in when the organization never set branding.
     * Any member may read it, on any plan.
     */
    public function show(Request $request): JsonResponse
    {
        $organization = $this->organization($request);

        return response()->json([
            'data' => $this->branding->presentBranding(
                $this->branding->brandingFor($organization),
                $organization,
            ),
        ]);
    }

    /**
     * Update display name, tagline, colors, or the custom
     * domain. Colors must be #RRGGBB hex; the domain is
     * validated as a hostname and must be unique across
     * organizations.
     */
    public function update(Request $request): JsonResponse
    {
        $organization = $this->organization($request);
        $this->authorizeBranding($organization);

        $validated = $request->validate([
            'display_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'tagline' => ['sometimes', 'nullable', 'string', 'max:500'],
            'primary_color' => ['sometimes', 'nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'accent_color' => ['sometimes', 'nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'background_color' => ['sometimes', 'nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'custom_domain' => ['sometimes', 'nullable', 'string', 'max:253'],
        ]);

        $branding = $this->branding->updateBranding($organization, $validated);

        return response()->json([
            'data' => $this->branding->presentBranding($branding, $organization),
        ]);
    }

    /**
     * Upload a logo. Validated by MIME type and size; there
     * is no malware scanning. Replaces any previous logo.
     */
    public function uploadLogo(Request $request): JsonResponse
    {
        $organization = $this->organization($request);
        $this->authorizeBranding($organization);

        $validated = $request->validate([
            'file' => [
                'required', 'file',
                'max:'.config('branding.logo_max_kb'),
                'mimes:'.implode(',', config('branding.logo_allowed_extensions')),
            ],
        ]);

        $branding = $this->branding->uploadLogo($organization, $validated['file']);

        return response()->json([
            'data' => $this->branding->presentBranding($branding, $organization),
        ]);
    }

    /**
     * Remove the logo, deleting the stored file as well.
     */
    public function deleteLogo(Request $request): JsonResponse
    {
        $organization = $this->organization($request);
        $this->authorizeBranding($organization);

        $branding = $this->branding->deleteLogo($organization);

        return response()->json([
            'data' => $this->branding->presentBranding($branding, $organization),
        ]);
    }

    // -- Advanced customization (v3.3.0) -----------------------------------

    /**
     * The organization's advanced customization: theme
     * preset, density, dashboard layout, and terminology
     * labels. Any member may read it, on any plan.
     */
    public function showCustomization(Request $request): JsonResponse
    {
        $organization = $this->organization($request);

        return response()->json([
            'data' => $this->customization->customization($organization),
        ]);
    }

    /**
     * Update the theme preset, density, dashboard layout,
     * or terminology labels. Writes need manage-branding
     * and the Agency plan, the same as the other branding
     * writes. No arbitrary CSS is accepted: presets are
     * recorded names the frontend maps to a palette.
     */
    public function updateCustomization(Request $request): JsonResponse
    {
        $organization = $this->organization($request);
        $this->authorizeBranding($organization);

        $validated = $request->validate([
            'theme_preset' => ['sometimes', 'string', 'in:'.implode(',', PlatformCustomizationService::themePresets())],
            'density' => ['sometimes', 'string', 'in:'.implode(',', PlatformCustomizationService::densities())],
            'dashboard_layout' => ['sometimes', 'array', 'max:8'],
            'dashboard_layout.*' => ['string', 'in:'.implode(',', PlatformCustomizationService::dashboardWidgets())],
            'terminology' => ['sometimes', 'array'],
            'terminology.*' => ['string', 'max:60'],
        ]);

        $branding = $this->customization->update($organization, $validated);

        return response()->json([
            'data' => $this->branding->presentBranding($branding, $organization),
        ]);
    }

    /**
     * Set the custom sender name on one email template.
     * The sender name is a display string only: there is
     * no real mailer, so nothing is ever sent from it.
     */
    public function updateTemplateSender(Request $request, EmailTemplate $emailTemplate): JsonResponse
    {
        $organization = $this->organization($request);
        $this->authorizeBranding($organization);
        $this->assertTemplate($organization, $emailTemplate);

        $validated = $request->validate([
            'sender_name' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $template = $this->customization->updateSenderName(
            $emailTemplate,
            $validated['sender_name'] ?? null
        );

        return response()->json([
            'data' => $this->branding->presentTemplate($template),
        ]);
    }

    // -- Public logo and domain resolution ---------------------------------

    /**
     * Stream an organization's logo. Public: a branded
     * customer portal needs the logo without an account.
     * A missing logo, or a missing file, is a 404.
     */
    public function logo(Organization $organization): mixed
    {
        $response = $this->branding->logoResponse($organization);

        if ($response === null) {
            return response()->json(['message' => 'No logo is stored for this organization.'], 404);
        }

        return $response;
    }

    /**
     * Resolve a custom domain to the organization that
     * recorded it. Public: the mapping is what lets a
     * future DNS wiring point a hostname at the right
     * branding. An unclaimed hostname is a 404, the same
     * as a hostname that was never claimed.
     */
    public function resolve(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'host' => ['required', 'string', 'max:253'],
        ]);

        $branding = $this->branding->resolveByDomain($validated['host']);

        if ($branding === null) {
            return response()->json(['message' => 'No organization uses that domain.'], 404);
        }

        $organization = $branding->organization;

        return response()->json([
            'data' => array_merge(
                $this->branding->presentBranding($branding, $organization),
                ['organization_name' => $organization->name],
            ),
        ]);
    }

    // -- Email templates ---------------------------------------------------

    /**
     * The organization's email templates, newest first,
     * with an optional key filter. Any member may read them.
     */
    public function listTemplates(Request $request): JsonResponse
    {
        $organization = $this->organization($request);

        $validated = $request->validate([
            'key' => ['sometimes', 'string', 'in:'.implode(',', EmailTemplate::keys())],
        ]);

        $templates = $this->branding->listTemplates(
            $organization,
            $validated['key'] ?? null,
            $this->perPage($request, 25),
        );

        return response()->json([
            'data' => $templates->getCollection()
                ->map(fn (EmailTemplate $template) => $this->branding->presentTemplate($template))
                ->all(),
            'meta' => $this->paginationMeta($templates),
        ]);
    }

    /**
     * Create a template for a key from the config, optionally
     * as a per-partner override for one of the organization's
     * agency links.
     */
    public function storeTemplate(Request $request): JsonResponse
    {
        $organization = $this->organization($request);
        $this->authorizeBranding($organization);

        $validated = $request->validate([
            'key' => ['required', 'string', 'in:'.implode(',', EmailTemplate::keys())],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:20000'],
            'partner_link_id' => ['sometimes', 'nullable', 'string', 'uuid'],
        ]);

        $template = $this->branding->createTemplate(
            $organization,
            $request->user(),
            $validated['key'],
            $validated['subject'],
            $validated['body'],
            $validated['partner_link_id'] ?? null,
        );

        return response()->json([
            'data' => $this->branding->presentTemplate($template),
        ], 201);
    }

    /**
     * One template of this organization.
     */
    public function showTemplate(Request $request, EmailTemplate $emailTemplate): JsonResponse
    {
        $organization = $this->organization($request);
        $this->assertTemplate($organization, $emailTemplate);

        return response()->json([
            'data' => $this->branding->presentTemplate($emailTemplate),
        ]);
    }

    /**
     * Update a template's subject, body, or active flag. The
     * key and the partner link never change.
     */
    public function updateTemplate(Request $request, EmailTemplate $emailTemplate): JsonResponse
    {
        $organization = $this->organization($request);
        $this->authorizeBranding($organization);
        $this->assertTemplate($organization, $emailTemplate);

        $validated = $request->validate([
            'subject' => ['sometimes', 'string', 'max:255'],
            'body' => ['sometimes', 'string', 'max:20000'],
            'active' => ['sometimes', 'boolean'],
        ]);

        return response()->json([
            'data' => $this->branding->presentTemplate(
                $this->branding->updateTemplate($emailTemplate, $validated),
            ),
        ]);
    }

    /**
     * Delete a template. Rendering afterwards falls back to
     * the organization default, or the built-in default when
     * no stored template exists.
     */
    public function destroyTemplate(Request $request, EmailTemplate $emailTemplate): JsonResponse
    {
        $organization = $this->organization($request);
        $this->authorizeBranding($organization);
        $this->assertTemplate($organization, $emailTemplate);

        $this->branding->deleteTemplate($emailTemplate);

        return response()->json(['message' => 'Email template deleted.']);
    }

    /**
     * Render a template with sample data. The sample context
     * is fixed and clearly fake, so a preview never looks
     * like a real mail about a real claim.
     */
    public function previewTemplate(Request $request, EmailTemplate $emailTemplate): JsonResponse
    {
        $organization = $this->organization($request);
        $this->authorizeBranding($organization);
        $this->assertTemplate($organization, $emailTemplate);

        return response()->json([
            'data' => $this->branding->renderPreview($emailTemplate, $organization),
        ]);
    }

    /**
     * Send a test mail through the configured mailer. In this
     * deployment the mailer is the log mailer, so the rendered
     * mail is written to the log and never delivered anywhere;
     * the response says so plainly.
     */
    public function sendTestTemplate(Request $request, EmailTemplate $emailTemplate): JsonResponse
    {
        $organization = $this->organization($request);
        $this->authorizeBranding($organization);
        $this->assertTemplate($organization, $emailTemplate);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $sent = $this->branding->sendTest($emailTemplate, $organization, $validated['email']);

        $note = $sent['mailed_via'] === 'log'
            ? 'Test email written to the mail log. No real mailer is configured, so nothing was delivered.'
            : 'Test email sent through the '.$sent['mailed_via'].' mailer.';

        return response()->json([
            'data' => [
                'subject' => $sent['subject'],
                'body' => $sent['body'],
                'mailed_via' => $sent['mailed_via'],
            ],
            'message' => $note,
        ]);
    }

    // -- Helpers -----------------------------------------------------------

    /**
     * The permission and the plan gate, in one place: every
     * branding write calls this first. Reads do not call it:
     * stored branding stays readable on every plan.
     */
    protected function authorizeBranding(Organization $organization): void
    {
        Gate::authorize(Permission::ManageBranding->value, $organization);
        $this->entitlements->authorizeWhiteLabel($organization);
    }

    /**
     * A template belongs to this organization, or it is a 404.
     * Route model binding runs before the organization
     * middleware, so the check is explicit, like the other
     * controllers.
     */
    protected function assertTemplate(Organization $organization, EmailTemplate $template): void
    {
        if ($template->organization_id !== $organization->getKey()) {
            abort(404);
        }
    }

    /**
     * The organization resolved by the ResolveOrganization middleware.
     */
    protected function organization(Request $request): Organization
    {
        return $request->attributes->get('organization');
    }

    /**
     * Page size from the request, clamped to the allowed range.
     */
    protected function perPage(Request $request, int $default): int
    {
        return max(1, min(100, (int) $request->input('per_page', $default)));
    }

    /**
     * Pagination metadata in the standard list shape.
     */
    protected function paginationMeta($paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }
}
