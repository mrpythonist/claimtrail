import { apiFetch, apiUpload } from "./api";
import type {
  EmailTemplate,
  EmailTemplateKey,
  EmailTemplatePreview,
  EmailTemplateSendTest,
  OrganizationBranding,
  ResolvedCustomDomain,
} from "./types";

/**
 * Typed client for the white-label surface (v2.1.1):
 * per-organization branding (display name, tagline, logo,
 * colors, custom domain), partner-specific email templates,
 * and the agency carrier-branding endpoints.
 *
 * Writes need the manage-branding permission and the Agency
 * plan; reads are open to every member on every plan. The
 * UI gates on canManageBranding and still handles 403 and
 * 402 responses gracefully.
 *
 * Honest limits, stated where they apply: a custom domain
 * is recorded and matched in-app only — no DNS or TLS is
 * provisioned and no live DNS check runs, so the record
 * proves nothing about the domain actually pointing at
 * the app. Logos are stored locally only, with no malware
 * scanning. Email templates are stored, validated, and
 * previewable; there is no real mailer, so a send-test
 * writes to the mail log and delivers nothing.
 */

export const EMAIL_TEMPLATE_KEYS: {
  value: EmailTemplateKey;
  label: string;
}[] = [
  { value: "claim_submitted", label: "Claim submitted" },
  { value: "payment_received", label: "Payment received" },
  { value: "driver_evidence_request", label: "Driver evidence request" },
];

export interface BrandingInput {
  display_name?: string | null;
  tagline?: string | null;
  primary_color?: string | null;
  accent_color?: string | null;
  background_color?: string | null;
  custom_domain?: string | null;
}

export async function getBranding(): Promise<OrganizationBranding> {
  const body = await apiFetch<{ data: OrganizationBranding }>("/branding");
  return body.data;
}

export async function updateBranding(
  input: BrandingInput,
): Promise<OrganizationBranding> {
  const body = await apiFetch<{ data: OrganizationBranding }>("/branding", {
    method: "PUT",
    body: input,
  });
  return body.data;
}

export async function uploadLogo(file: File): Promise<OrganizationBranding> {
  const formData = new FormData();
  formData.append("file", file);
  const body = await apiUpload<{ data: OrganizationBranding }>(
    "/branding/logo",
    formData,
  );
  return body.data;
}

export async function deleteLogo(): Promise<OrganizationBranding> {
  const body = await apiFetch<{ data: OrganizationBranding }>(
    "/branding/logo",
    { method: "DELETE" },
  );
  return body.data;
}

/** Resolve a hostname to the organization that recorded it, or null. */
export async function resolveCustomDomain(
  host: string,
): Promise<ResolvedCustomDomain | null> {
  try {
    const body = await apiFetch<{ data: ResolvedCustomDomain }>(
      `/branding/resolve?host=${encodeURIComponent(host)}`,
      { withOrg: false },
    );
    return body.data;
  } catch (err) {
    // 404 means no organization recorded that domain; any
    // other failure is also "no match" for callers that only
    // need to know whether the domain is claimed.
    void err;
    return null;
  }
}

export async function listEmailTemplates(): Promise<EmailTemplate[]> {
  const body = await apiFetch<{ data: EmailTemplate[] }>(
    "/branding/email-templates",
  );
  return body.data;
}

export async function createEmailTemplate(input: {
  key: EmailTemplateKey;
  subject: string;
  body: string;
  partner_link_id?: string | null;
  active?: boolean;
}): Promise<EmailTemplate> {
  const body = await apiFetch<{ data: EmailTemplate }>(
    "/branding/email-templates",
    { method: "POST", body: input },
  );
  return body.data;
}

export async function getEmailTemplate(id: string): Promise<EmailTemplate> {
  const body = await apiFetch<{ data: EmailTemplate }>(
    `/branding/email-templates/${id}`,
  );
  return body.data;
}

export async function updateEmailTemplate(
  id: string,
  input: { subject?: string; body?: string; active?: boolean },
): Promise<EmailTemplate> {
  const body = await apiFetch<{ data: EmailTemplate }>(
    `/branding/email-templates/${id}`,
    { method: "PUT", body: input },
  );
  return body.data;
}

export async function deleteEmailTemplate(id: string): Promise<void> {
  await apiFetch(`/branding/email-templates/${id}`, { method: "DELETE" });
}

export async function previewEmailTemplate(
  id: string,
): Promise<EmailTemplatePreview> {
  const body = await apiFetch<{ data: EmailTemplatePreview }>(
    `/branding/email-templates/${id}/preview`,
    { method: "POST", body: {} },
  );
  return body.data;
}

export async function sendTestEmailTemplate(
  id: string,
  email: string,
): Promise<{ data: EmailTemplateSendTest; message?: string }> {
  return apiFetch<{ data: EmailTemplateSendTest; message?: string }>(
    `/branding/email-templates/${id}/send-test`,
    { method: "POST", body: { email } },
  );
}

export async function getCarrierBranding(
  carrierOrganizationId: string,
): Promise<OrganizationBranding> {
  const body = await apiFetch<{ data: OrganizationBranding }>(
    `/agency/carriers/${carrierOrganizationId}/branding`,
  );
  return body.data;
}

export async function updateCarrierBranding(
  carrierOrganizationId: string,
  input: BrandingInput,
): Promise<OrganizationBranding> {
  const body = await apiFetch<{ data: OrganizationBranding }>(
    `/agency/carriers/${carrierOrganizationId}/branding`,
    { method: "PUT", body: input },
  );
  return body.data;
}
