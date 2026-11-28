import { beforeEach, describe, expect, it, vi } from "vitest";
import { apiFetch, apiUpload } from "@/lib/api";
import {
  EMAIL_TEMPLATE_KEYS,
  createEmailTemplate,
  deleteEmailTemplate,
  deleteLogo,
  getBranding,
  getCarrierBranding,
  getEmailTemplate,
  listEmailTemplates,
  previewEmailTemplate,
  resolveCustomDomain,
  sendTestEmailTemplate,
  updateBranding,
  updateCarrierBranding,
  updateEmailTemplate,
  uploadLogo,
} from "../branding";
import { canManageBranding } from "../permissions";
import type {
  EmailTemplate,
  OrganizationBranding,
} from "@/lib/types";

vi.mock("@/lib/api", () => {
  class ApiRequestError extends Error {
    status: number;
    fields: Record<string, string[]>;
    constructor(status: number, body: { message: string }) {
      super(body.message);
      this.status = status;
      this.fields = {};
    }
  }
  return { apiFetch: vi.fn(), apiDownload: vi.fn(), apiUpload: vi.fn(), ApiRequestError };
});

const mockedApiFetch = vi.mocked(apiFetch);
const mockedApiUpload = vi.mocked(apiUpload);

beforeEach(() => {
  mockedApiFetch.mockReset();
  mockedApiUpload.mockReset();
});

const BRANDING: OrganizationBranding = {
  organization_id: "org-1",
  display_name: "Acme Carriers",
  custom_display_name: "Acme",
  tagline: "On time, every time.",
  logo_url: "/api/v1/branding/logo/org-1",
  logo_mime: "image/png",
  primary_color: "#245583",
  accent_color: "#d97706",
  background_color: "#ffffff",
  custom_domain: "portal.acme.example",
  custom_domain_status: "recorded",
  created_at: "2026-11-28T10:00:00.000Z",
  updated_at: "2026-11-28T10:00:00.000Z",
};

const TEMPLATE: EmailTemplate = {
  id: "tpl-1",
  organization_id: "org-1",
  partner_link_id: null,
  key: "claim_submitted",
  label: "Claim submitted",
  subject: "Your claim {{claim_reference}} was submitted",
  body: "Hello {{driver_name}}, your claim is in.",
  active: true,
  placeholders: ["organization_name", "claim_reference", "driver_name"],
  created_at: "2026-11-28T10:00:00.000Z",
  updated_at: "2026-11-28T10:00:00.000Z",
};

describe("branding client", () => {
  it("fetches and updates branding", async () => {
    mockedApiFetch
      .mockResolvedValueOnce({ data: BRANDING })
      .mockResolvedValueOnce({ data: { ...BRANDING, tagline: "New tagline." } });
    await expect(getBranding()).resolves.toEqual(BRANDING);
    expect(mockedApiFetch).toHaveBeenCalledWith("/branding");
    const updated = await updateBranding({ tagline: "New tagline." });
    expect(updated.tagline).toBe("New tagline.");
    expect(mockedApiFetch).toHaveBeenCalledWith("/branding", {
      method: "PUT",
      body: { tagline: "New tagline." },
    });
  });

  it("uploads and deletes the logo as multipart", async () => {
    mockedApiUpload.mockResolvedValueOnce({ data: BRANDING });
    mockedApiFetch.mockResolvedValueOnce({ data: { ...BRANDING, logo_url: null } });
    const file = new File(["png"], "logo.png", { type: "image/png" });
    await expect(uploadLogo(file)).resolves.toEqual(BRANDING);
    const formData = mockedApiUpload.mock.calls[0][1] as FormData;
    expect(mockedApiUpload.mock.calls[0][0]).toBe("/branding/logo");
    expect(formData.get("file")).toBe(file);
    await expect(deleteLogo()).resolves.toMatchObject({ logo_url: null });
    expect(mockedApiFetch).toHaveBeenCalledWith("/branding/logo", {
      method: "DELETE",
    });
  });

  it("resolves a custom domain and returns null when unclaimed", async () => {
    mockedApiFetch
      .mockResolvedValueOnce({
        data: {
          host: "portal.acme.example",
          organization_id: "org-1",
          organization_name: "Acme Carriers",
        },
      })
      .mockRejectedValueOnce(new Error("Not found"));
    await expect(resolveCustomDomain("portal.acme.example")).resolves.toEqual({
      host: "portal.acme.example",
      organization_id: "org-1",
      organization_name: "Acme Carriers",
    });
    await expect(resolveCustomDomain("nobody.example")).resolves.toBeNull();
  });

  it("manages email templates end to end", async () => {
    mockedApiFetch
      .mockResolvedValueOnce({ data: [TEMPLATE] })
      .mockResolvedValueOnce({ data: TEMPLATE })
      .mockResolvedValueOnce({ data: TEMPLATE })
      .mockResolvedValueOnce({ data: { ...TEMPLATE, active: false } })
      .mockResolvedValueOnce({
        data: { subject: "Rendered subject", body: "Rendered body" },
      })
      .mockResolvedValueOnce({
        data: {
          subject: "Rendered subject",
          body: "Rendered body",
          mailed_via: "log",
        },
        message: "Test email written to the mail log.",
      })
      .mockResolvedValueOnce(undefined);
    await expect(listEmailTemplates()).resolves.toEqual([TEMPLATE]);
    const created = await createEmailTemplate({
      key: "claim_submitted",
      subject: TEMPLATE.subject,
      body: TEMPLATE.body,
    });
    expect(created.id).toBe("tpl-1");
    expect(mockedApiFetch).toHaveBeenCalledWith("/branding/email-templates", {
      method: "POST",
      body: {
        key: "claim_submitted",
        subject: TEMPLATE.subject,
        body: TEMPLATE.body,
      },
    });
    await expect(getEmailTemplate("tpl-1")).resolves.toEqual(TEMPLATE);
    const updated = await updateEmailTemplate("tpl-1", { active: false });
    expect(updated.active).toBe(false);
    await expect(previewEmailTemplate("tpl-1")).resolves.toEqual({
      subject: "Rendered subject",
      body: "Rendered body",
    });
    expect(mockedApiFetch).toHaveBeenCalledWith(
      "/branding/email-templates/tpl-1/preview",
      { method: "POST", body: {} },
    );
    const sent = await sendTestEmailTemplate("tpl-1", "ops@example.com");
    expect(sent.data.mailed_via).toBe("log");
    expect(sent.message).toContain("mail log");
    await expect(deleteEmailTemplate("tpl-1")).resolves.toBeUndefined();
    expect(mockedApiFetch).toHaveBeenCalledWith("/branding/email-templates/tpl-1", {
      method: "DELETE",
    });
  });

  it("gets and updates a carrier's branding through the agency surface", async () => {
    mockedApiFetch
      .mockResolvedValueOnce({ data: BRANDING })
      .mockResolvedValueOnce({ data: { ...BRANDING, primary_color: "#111111" } });
    await expect(getCarrierBranding("carrier-1")).resolves.toEqual(BRANDING);
    expect(mockedApiFetch).toHaveBeenCalledWith("/agency/carriers/carrier-1/branding");
    const updated = await updateCarrierBranding("carrier-1", {
      primary_color: "#111111",
    });
    expect(updated.primary_color).toBe("#111111");
    expect(mockedApiFetch).toHaveBeenCalledWith(
      "/agency/carriers/carrier-1/branding",
      { method: "PUT", body: { primary_color: "#111111" } },
    );
  });

  it("lists the three built-in template keys", () => {
    expect(EMAIL_TEMPLATE_KEYS.map((entry) => entry.value)).toEqual([
      "claim_submitted",
      "payment_received",
      "driver_evidence_request",
    ]);
  });
});

describe("canManageBranding", () => {
  it("allows owner, admin, and operations manager only", () => {
    expect(canManageBranding("owner")).toBe(true);
    expect(canManageBranding("admin")).toBe(true);
    expect(canManageBranding("operations_manager")).toBe(true);
    expect(canManageBranding("dispatcher")).toBe(false);
    expect(canManageBranding("billing_staff")).toBe(false);
    expect(canManageBranding("viewer")).toBe(false);
    expect(canManageBranding(null)).toBe(false);
    expect(canManageBranding(undefined)).toBe(false);
  });
});
