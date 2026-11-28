import { fireEvent, render, screen, waitFor } from "@testing-library/react";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { ApiRequestError } from "@/lib/api";
import { useAuth } from "@/lib/auth";
import { listPartnerLinks } from "@/lib/agency";
import {
  getBranding,
  listEmailTemplates,
  updateBranding,
  updateEmailTemplate,
} from "@/lib/branding";
import type {
  EmailTemplate,
  Organization,
  OrganizationBranding,
  PartnerLink,
} from "@/lib/types";
import BrandingPage from "../page";

vi.mock("@/lib/branding", () => ({
  EMAIL_TEMPLATE_KEYS: [
    { value: "claim_submitted", label: "Claim submitted" },
    { value: "payment_received", label: "Payment received" },
    { value: "driver_evidence_request", label: "Driver evidence request" },
  ],
  createEmailTemplate: vi.fn(),
  deleteEmailTemplate: vi.fn(),
  deleteLogo: vi.fn(),
  getBranding: vi.fn(),
  getCarrierBranding: vi.fn(),
  listEmailTemplates: vi.fn(),
  previewEmailTemplate: vi.fn(),
  sendTestEmailTemplate: vi.fn(),
  updateBranding: vi.fn(),
  updateCarrierBranding: vi.fn(),
  updateEmailTemplate: vi.fn(),
  uploadLogo: vi.fn(),
}));

vi.mock("@/lib/agency", () => ({
  listPartnerLinks: vi.fn(),
}));

vi.mock("@/lib/auth", () => ({ useAuth: vi.fn() }));

const mockedUseAuth = vi.mocked(useAuth);
const mockedGetBranding = vi.mocked(getBranding);
const mockedListTemplates = vi.mocked(listEmailTemplates);
const mockedUpdateBranding = vi.mocked(updateBranding);
const mockedUpdateTemplate = vi.mocked(updateEmailTemplate);
const mockedLinks = vi.mocked(listPartnerLinks);

const ORG: Organization = {
  id: "org-1",
  name: "Acme Agency",
  slug: "acme-agency",
  timezone: "UTC",
  settings: null,
  created_at: "2026-11-01T00:00:00Z",
  updated_at: "2026-11-01T00:00:00Z",
  current_user_role: "admin",
  current_user_status: "active",
};

const META = { current_page: 1, last_page: 1, per_page: 15, total: 0 };

const BRANDING: OrganizationBranding = {
  organization_id: "org-1",
  display_name: "Acme Carriers",
  custom_display_name: "Acme",
  tagline: "On time, every time.",
  logo_url: null,
  logo_mime: null,
  primary_color: "#245583",
  accent_color: "#d97706",
  background_color: "#ffffff",
  custom_domain: null,
  custom_domain_status: null,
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

const LINK: PartnerLink = {
  id: "link-1",
  agency_organization_id: "org-1",
  carrier_organization_id: "carrier-1",
  carrier_organization_name: "Carrier One",
  status: "approved",
  referred_by_code: null,
  assigned_plan: null,
  approved_by: null,
  approved_at: null,
  created_by: 1,
  notes: null,
  created_at: "2026-11-28T10:00:00.000Z",
  updated_at: "2026-11-28T10:00:00.000Z",
};

function setup(branding: OrganizationBranding = BRANDING) {
  mockedUseAuth.mockReturnValue({ currentOrg: ORG } as ReturnType<
    typeof useAuth
  >);
  mockedGetBranding.mockResolvedValue(branding);
  mockedListTemplates.mockResolvedValue([TEMPLATE]);
  mockedLinks.mockResolvedValue({ data: [], meta: META });
  mockedUpdateBranding.mockImplementation(async (input) => ({
    ...branding,
    display_name: input.display_name ?? branding.display_name,
    tagline: input.tagline ?? branding.tagline,
    primary_color: input.primary_color ?? branding.primary_color,
    accent_color: input.accent_color ?? branding.accent_color,
    background_color: input.background_color ?? branding.background_color,
    custom_domain: input.custom_domain ?? branding.custom_domain,
  }));
}

beforeEach(() => {
  vi.clearAllMocks();
});

describe("BrandingPage", () => {
  it("shows the loaded branding and saves edits", async () => {
    setup();
    render(<BrandingPage />);
    await waitFor(() => {
      expect(screen.getByLabelText("Display name")).toHaveValue("Acme");
    });
    expect(screen.getByLabelText("Primary color")).toHaveValue("#245583");
    expect(screen.getByLabelText("Custom domain")).toHaveValue("");
    expect(
      screen.queryByRole("tab", { name: "Carriers" }),
    ).not.toBeInTheDocument();

    fireEvent.change(screen.getByLabelText("Tagline"), {
      target: { value: "Faster, every time." },
    });
    fireEvent.click(screen.getByRole("button", { name: "Save branding" }));
    await waitFor(() => {
      expect(mockedUpdateBranding).toHaveBeenCalledWith(
        expect.objectContaining({ tagline: "Faster, every time." }),
      );
    });
    await waitFor(() => {
      expect(screen.getByText("Branding saved.")).toBeInTheDocument();
    });
  });

  it("shows the upgrade message when the plan gate refuses the read", async () => {
    mockedUseAuth.mockReturnValue({ currentOrg: ORG } as ReturnType<
      typeof useAuth
    >);
    mockedGetBranding.mockRejectedValue(
      new ApiRequestError(402, {
        message: "White-label branding is not included in the Free plan.",
      }),
    );
    mockedListTemplates.mockResolvedValue([]);
    mockedLinks.mockResolvedValue({ data: [], meta: META });
    render(<BrandingPage />);
    await waitFor(() => {
      expect(
        screen.getByText(/White-label branding is included in the Agency plan/),
      ).toBeInTheDocument();
    });
  });

  it("edits an email template and saves it", async () => {
    setup();
    mockedUpdateTemplate.mockImplementation(async (id, input) => ({
      ...TEMPLATE,
      ...input,
    }));
    render(<BrandingPage />);
    await waitFor(() => {
      expect(screen.getByLabelText("Display name")).toBeInTheDocument();
    });
    fireEvent.click(screen.getByRole("tab", { name: "Email Templates" }));
    await waitFor(() => {
      expect(screen.getByText("Claim submitted")).toBeInTheDocument();
    });
    fireEvent.click(screen.getByRole("button", { name: "Edit" }));
    fireEvent.change(screen.getByLabelText("Subject"), {
      target: { value: "Updated subject" },
    });
    fireEvent.click(screen.getByRole("button", { name: "Save template" }));
    await waitFor(() => {
      expect(mockedUpdateTemplate).toHaveBeenCalledWith(
        "tpl-1",
        expect.objectContaining({ subject: "Updated subject" }),
      );
    });
    await waitFor(() => {
      expect(screen.getByText("Template saved.")).toBeInTheDocument();
    });
  });

  it("shows the Carriers tab when approved partner links exist", async () => {
    setup();
    mockedLinks.mockResolvedValue({ data: [LINK], meta: { ...META, total: 1 } });
    render(<BrandingPage />);
    await waitFor(() => {
      expect(
        screen.getByRole("tab", { name: "Carriers" }),
      ).toBeInTheDocument();
    });
  });
});
