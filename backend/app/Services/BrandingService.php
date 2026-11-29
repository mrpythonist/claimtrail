<?php

namespace App\Services;

use App\Mail\BrandingTemplateMail;
use App\Models\EmailTemplate;
use App\Models\Organization;
use App\Models\OrganizationBranding;
use App\Models\PartnerLink;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * White-label branding (v2.1.1).
 *
 * One branding row per organization (display name, tagline,
 * logo, colors, custom domain) plus stored email templates
 * with optional per-partner overrides. Branding reads are
 * ungated: an organization that downgrades keeps its stored
 * branding readable. Writes need the Agency plan.
 *
 * Honest limits, stated everywhere this surface is described:
 * the logo lives on the local private disk (no S3 on this
 * deployment) and there is no malware scanning; a custom
 * domain is recorded only — no DNS record is created, no TLS
 * certificate is provisioned, and no live DNS check runs;
 * there is no real mailer, so a test send writes the rendered
 * mail to the configured mailer (log in this deployment) and
 * never claims a real delivery.
 */
class BrandingService
{
    /**
     * The branding row for an organization, creating it with
     * the config defaults when the organization has never set
     * branding.
     */
    public function brandingFor(Organization $organization): OrganizationBranding
    {
        return OrganizationBranding::forOrganization($organization);
    }

    /**
     * The API payload for one organization's branding. The
     * logo URL points at the public logo route; the custom
     * domain status is always "recorded", because no DNS or
     * TLS provisioning exists.
     *
     * @return array<string, mixed>
     */
    public function presentBranding(OrganizationBranding $branding, Organization $organization): array
    {
        return [
            'organization_id' => (string) $organization->getKey(),
            'display_name' => $branding->displayName($organization),
            'custom_display_name' => $branding->display_name,
            'tagline' => $branding->tagline,
            'primary_color' => $branding->primary_color,
            'accent_color' => $branding->accent_color,
            'background_color' => $branding->background_color,
            'logo_url' => $branding->hasLogo()
                ? url('/api/v1/branding/logo/'.$organization->getKey())
                : null,
            'logo_mime' => $branding->logo_mime,
            'custom_domain' => $branding->custom_domain,
            'custom_domain_status' => $branding->custom_domain !== null ? 'recorded' : null,
            'theme_preset' => $branding->theme_preset ?? 'default',
            'density' => $branding->density ?? 'comfortable',
            'dashboard_layout' => $branding->dashboard_layout ?? PlatformCustomizationService::dashboardWidgets(),
            'terminology' => $branding->terminology ?? [],
            'created_at' => $branding->created_at?->toIso8601String(),
            'updated_at' => $branding->updated_at?->toIso8601String(),
        ];
    }

    /**
     * The public branding subset for branded customer
     * portals: display name, colors, tagline, and logo URL.
     * Nothing sensitive: a portal visitor already sees the
     * organization name.
     *
     * @return array<string, mixed>
     */
    public function publicBrandingPayload(Organization $organization): array
    {
        $branding = $this->brandingFor($organization);

        return [
            'display_name' => $branding->displayName($organization),
            'tagline' => $branding->tagline,
            'primary_color' => $branding->primary_color,
            'accent_color' => $branding->accent_color,
            'background_color' => $branding->background_color,
            'logo_url' => $branding->hasLogo()
                ? url('/api/v1/branding/logo/'.$organization->getKey())
                : null,
        ];
    }

    /**
     * Update an organization's branding. Colors are validated
     * #RRGGBB hex by the controller; this method enforces the
     * custom-domain rules: a valid hostname, unique across
     * organizations, never the app's own host.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateBranding(Organization $organization, array $data): OrganizationBranding
    {
        $branding = $this->brandingFor($organization);

        if (array_key_exists('custom_domain', $data)) {
            $domain = $data['custom_domain'];

            if ($domain !== null && $domain !== '') {
                $domain = strtolower(trim(rtrim($domain, '.')));

                if (! $this->isValidHostname($domain)) {
                    throw ValidationException::withMessages([
                        'custom_domain' => ['Enter a valid hostname, for example portal.example.com.'],
                    ]);
                }

                if ($this->isAppHost($domain)) {
                    throw ValidationException::withMessages([
                        'custom_domain' => ['That hostname is the app itself. Use a domain you own.'],
                    ]);
                }

                $taken = OrganizationBranding::query()
                    ->where('custom_domain', $domain)
                    ->where('organization_id', '!=', $organization->getKey())
                    ->exists();

                if ($taken) {
                    throw ValidationException::withMessages([
                        'custom_domain' => ['Another organization already uses that domain.'],
                    ]);
                }

                $data['custom_domain'] = $domain;
            } else {
                $data['custom_domain'] = null;
            }
        }

        $branding->fill($data);
        $branding->save();

        return $branding->fresh();
    }

    /**
     * Whether a string is a usable hostname: labels of
     * letters, digits, and hyphens (never leading or
     * trailing), at least two labels, total length at most
     * 253 characters. No scheme, port, path, or underscore.
     */
    public function isValidHostname(string $host): bool
    {
        if ($host === '' || strlen($host) > 253) {
            return false;
        }

        if (str_contains($host, '_') || str_contains($host, '/') || str_contains($host, ':')) {
            return false;
        }

        $labels = explode('.', $host);

        if (count($labels) < 2) {
            return false;
        }

        foreach ($labels as $label) {
            if ($label === '' || strlen($label) > 63) {
                return false;
            }

            if (! preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?$/', $label)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether a hostname is the app's own host, which can
     * never be claimed as a custom domain.
     */
    public function isAppHost(string $host): bool
    {
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        return $appHost !== null && $appHost !== '' && strtolower($appHost) === strtolower($host);
    }

    /**
     * Store a logo for the organization on the local private
     * disk, replacing any previous logo. The file was
     * validated by MIME type and size by the controller;
     * there is no malware scanning.
     */
    public function uploadLogo(Organization $organization, UploadedFile $file): OrganizationBranding
    {
        $branding = $this->brandingFor($organization);
        $disk = Storage::disk('private');

        if ($branding->logo_path !== null && $disk->exists($branding->logo_path)) {
            $disk->delete($branding->logo_path);
        }

        $extension = strtolower($file->extension());
        $path = 'branding/logos/'.$organization->getKey().'/'.(string) \Illuminate\Support\Str::uuid().'.'.$extension;
        $disk->putFileAs(dirname($path), $file, basename($path));

        $branding->logo_path = $path;
        $branding->logo_mime = $file->getMimeType();
        $branding->save();

        return $branding->fresh();
    }

    /**
     * Remove an organization's logo, deleting the stored
     * file as well as the row's reference to it.
     */
    public function deleteLogo(Organization $organization): OrganizationBranding
    {
        $branding = $this->brandingFor($organization);
        $disk = Storage::disk('private');

        if ($branding->logo_path !== null && $disk->exists($branding->logo_path)) {
            $disk->delete($branding->logo_path);
        }

        $branding->logo_path = null;
        $branding->logo_mime = null;
        $branding->save();

        return $branding->fresh();
    }

    /**
     * Stream a stored logo for an organization, or null when
     * there is no logo or the file is gone. The caller turns
     * null into a 404.
     */
    public function logoResponse(Organization $organization): ?StreamedResponse
    {
        $branding = OrganizationBranding::query()
            ->where('organization_id', $organization->getKey())
            ->first();

        if ($branding === null || $branding->logo_path === null) {
            return null;
        }

        $disk = Storage::disk('private');

        if (! $disk->exists($branding->logo_path)) {
            return null;
        }

        return $disk->response($branding->logo_path, null, [
            'Content-Type' => $branding->logo_mime ?? 'application/octet-stream',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * Find the branding recorded for a custom domain, or
     * null when no organization claimed the hostname. The
     * lookup is case-insensitive and ignores a trailing dot.
     */
    public function resolveByDomain(string $host): ?OrganizationBranding
    {
        $host = strtolower(trim(rtrim($host, '.')));

        if ($host === '') {
            return null;
        }

        return OrganizationBranding::query()
            ->where('custom_domain', $host)
            ->first();
    }

    // -- Email templates ---------------------------------------------------

    /**
     * The organization's templates, newest first, with an
     * optional key filter. Partner overrides sort with the
     * rest; the caller can tell them apart by partner_link_id.
     */
    public function listTemplates(Organization $organization, ?string $key = null, int $perPage = 25)
    {
        return EmailTemplate::query()
            ->where('organization_id', $organization->getKey())
            ->when($key !== null, fn ($query) => $query->where('key', $key))
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    /**
     * Create a template. The key must exist in the config;
     * a second template for the same organization, key, and
     * partner link is a 422. A partner override must name a
     * link where this organization is the agency: the carrier
     * side does not write per-partner templates for its own
     * agency.
     */
    public function createTemplate(
        Organization $organization,
        User $user,
        string $key,
        string $subject,
        string $body,
        ?string $partnerLinkId = null,
    ): EmailTemplate {
        if (! array_key_exists($key, config('branding.templates', []))) {
            throw ValidationException::withMessages([
                'key' => ['Unknown template key.'],
            ]);
        }

        if ($partnerLinkId !== null) {
            $link = PartnerLink::query()->whereKey($partnerLinkId)->first();

            if ($link === null || $link->agency_organization_id !== $organization->getKey()) {
                throw ValidationException::withMessages([
                    'partner_link_id' => ['That partner link does not belong to this organization.'],
                ]);
            }
        }

        $duplicate = EmailTemplate::query()
            ->where('organization_id', $organization->getKey())
            ->where('key', $key)
            ->where('partner_link_id', $partnerLinkId)
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'key' => ['A template for this key already exists. Update it instead.'],
            ]);
        }

        return EmailTemplate::query()->create([
            'organization_id' => $organization->getKey(),
            'partner_link_id' => $partnerLinkId,
            'key' => $key,
            'subject' => $subject,
            'body' => $body,
            'active' => true,
            'created_by' => $user->getKey(),
        ]);
    }

    /**
     * Update a template's subject, body, or active flag. The
     * key and the partner link never change.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateTemplate(EmailTemplate $template, array $data): EmailTemplate
    {
        $template->fill($data);
        $template->save();

        return $template->fresh();
    }

    /**
     * Delete a template. Rendering afterwards falls back to
     * the organization default, or the built-in default when
     * no stored template exists.
     */
    public function deleteTemplate(EmailTemplate $template): void
    {
        $template->delete();
    }

    /**
     * The API payload for one template.
     *
     * @return array<string, mixed>
     */
    public function presentTemplate(EmailTemplate $template): array
    {
        return [
            'id' => (string) $template->getKey(),
            'organization_id' => (string) $template->organization_id,
            'partner_link_id' => $template->partner_link_id !== null ? (string) $template->partner_link_id : null,
            'key' => $template->key,
            'label' => config('branding.templates.'.$template->key.'.label', $template->key),
            'subject' => $template->subject,
            'sender_name' => $template->sender_name,
            'body' => $template->body,
            'active' => (bool) $template->active,
            'placeholders' => config('branding.templates.'.$template->key.'.placeholders', []),
            'created_at' => $template->created_at?->toIso8601String(),
            'updated_at' => $template->updated_at?->toIso8601String(),
        ];
    }

    /**
     * The template that renders mail for an organization and
     * key: a partner override for the link first, then the
     * organization default, then the built-in default from
     * the config. Returns the stored template, or null when
     * only the built-in default applies.
     */
    public function templateFor(Organization $organization, string $key, ?string $partnerLinkId = null): ?EmailTemplate
    {
        if ($partnerLinkId !== null) {
            $override = EmailTemplate::query()
                ->where('organization_id', $organization->getKey())
                ->where('key', $key)
                ->where('partner_link_id', $partnerLinkId)
                ->where('active', true)
                ->first();

            if ($override !== null) {
                return $override;
            }
        }

        return EmailTemplate::query()
            ->where('organization_id', $organization->getKey())
            ->where('key', $key)
            ->whereNull('partner_link_id')
            ->where('active', true)
            ->first();
    }

    /**
     * Render a template with a context: only the
     * placeholders listed for the key are replaced, anything
     * else in the text is left untouched. The built-in
     * default is used when no stored template is passed.
     *
     * @param  array<string, mixed>  $context
     *
     * @return array{subject: string, body: string}
     */
    public function render(?EmailTemplate $template, string $key, array $context): array
    {
        $default = config('branding.templates.'.$key, []);
        $subject = $template?->subject ?? (string) ($default['subject'] ?? '');
        $body = $template?->body ?? (string) ($default['body'] ?? '');
        $allowed = $default['placeholders'] ?? [];

        $replace = [];
        foreach ($allowed as $placeholder) {
            if (array_key_exists($placeholder, $context)) {
                $replace['{{'.$placeholder.'}}'] = (string) $context[$placeholder];
            }
        }

        return [
            'subject' => strtr($subject, $replace),
            'body' => strtr($body, $replace),
        ];
    }

    /**
     * Render a stored template with sample data, for the
     * preview endpoint. The sample context is fixed and
     * clearly fake, so a preview never looks like a real
     * mail about a real claim.
     *
     * @return array{subject: string, body: string}
     */
    public function renderPreview(EmailTemplate $template, Organization $organization): array
    {
        return $this->render($template, $template->key, $this->sampleContext($organization));
    }

    /**
     * Send a test mail through the configured mailer. In
     * this deployment the mailer is the log mailer, so the
     * rendered mail is written to the log and never delivered
     * anywhere. The caller says so in the response.
     *
     * @return array{subject: string, body: string, mailed_via: string}
     */
    public function sendTest(EmailTemplate $template, Organization $organization, string $email): array
    {
        $rendered = $this->renderPreview($template, $organization);

        Mail::to($email)->send(new BrandingTemplateMail(
            $rendered['subject'],
            $rendered['body'],
            $template->key,
            $organization->name,
        ));

        return array_merge($rendered, ['mailed_via' => (string) config('mail.default')]);
    }

    /**
     * Fixed sample data for previews and test sends.
     *
     * @return array<string, string>
     */
    public function sampleContext(Organization $organization): array
    {
        $branding = $this->brandingFor($organization);

        return [
            'organization_name' => $branding->displayName($organization),
            'claim_reference' => 'CT-SAMPLE-1',
            'shipment_reference' => 'LOAD-SAMPLE-1',
            'driver_name' => 'Alex Driver',
            'amount' => '250.00',
            'currency' => 'USD',
            'portal_url' => url('/driver-evidence/sample-token'),
        ];
    }
}
