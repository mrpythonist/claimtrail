"use client";

import { useEffect, useState, type FormEvent } from "react";
import { Alert } from "@/components/ui/Alert";
import { Button } from "@/components/ui/Button";
import { Card, CardBody, CardHeader } from "@/components/ui/Card";
import { EmptyState } from "@/components/ui/EmptyState";
import { Input, Select, Textarea } from "@/components/ui/Input";
import { PageHeader } from "@/components/ui/PageHeader";
import { Spinner } from "@/components/ui/Spinner";
import { ApiRequestError } from "@/lib/api";
import { useAuth } from "@/lib/auth";
import { listPartnerLinks } from "@/lib/agency";
import {
  EMAIL_TEMPLATE_KEYS,
  createEmailTemplate,
  deleteEmailTemplate,
  deleteLogo,
  getBranding,
  getCarrierBranding,
  listEmailTemplates,
  previewEmailTemplate,
  sendTestEmailTemplate,
  updateBranding,
  updateCarrierBranding,
  updateEmailTemplate,
  uploadLogo,
  type BrandingInput,
} from "@/lib/branding";
import { canManageAgency, canManageBranding } from "@/lib/permissions";
import type {
  EmailTemplate,
  EmailTemplateKey,
  OrganizationBranding,
  PartnerLink,
} from "@/lib/types";

/**
 * White-label settings (v2.1.1): per-organization branding
 * (display name, tagline, logo, colors, custom domain),
 * partner-specific email templates, and, for agencies, the
 * branding of the carriers they manage.
 *
 * Reads are open to every member on every plan; writes need
 * the manage-branding permission and the Agency plan. The UI
 * gates on canManageBranding and still handles 403 and 402
 * responses gracefully.
 *
 * Honest limits, stated where they apply: a custom domain is
 * recorded and matched in-app only — no DNS or TLS is
 * provisioned and no live DNS check runs. Logos are stored
 * locally only, with no malware scanning. Email templates are
 * stored, validated, and previewable; there is no real mailer,
 * so a send-test writes to the mail log and delivers nothing.
 */

type Tab = "branding" | "logo" | "templates" | "carriers";

const TABS: { value: Tab; label: string }[] = [
  { value: "branding", label: "Branding" },
  { value: "logo", label: "Logo" },
  { value: "templates", label: "Email Templates" },
  { value: "carriers", label: "Carriers" },
];

function errorMessage(err: unknown, fallback: string): string {
  return err instanceof ApiRequestError ? err.message : fallback;
}

export default function BrandingPage() {
  const { currentOrg } = useAuth();
  const role = currentOrg?.current_user_role;
  const mayEdit = canManageBranding(role);
  const mayManageAgency = canManageAgency(role);

  const [tab, setTab] = useState<Tab>("branding");
  const [branding, setBranding] = useState<OrganizationBranding | null>(null);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [planBlocked, setPlanBlocked] = useState(false);
  const [forbidden, setForbidden] = useState(false);

  const [templates, setTemplates] = useState<EmailTemplate[]>([]);
  const [templatesLoading, setTemplatesLoading] = useState(true);
  const [templatesError, setTemplatesError] = useState<string | null>(null);

  const [approvedLinks, setApprovedLinks] = useState<PartnerLink[]>([]);

  const [form, setForm] = useState<BrandingInput>({
    display_name: "",
    tagline: "",
    primary_color: "",
    accent_color: "",
    background_color: "",
    custom_domain: "",
  });
  const [saving, setSaving] = useState(false);
  const [saveError, setSaveError] = useState<string | null>(null);
  const [saveFieldErrors, setSaveFieldErrors] = useState<
    Record<string, string>
  >({});
  const [saved, setSaved] = useState(false);

  const [logoFile, setLogoFile] = useState<File | null>(null);
  const [logoBusy, setLogoBusy] = useState(false);
  const [logoError, setLogoError] = useState<string | null>(null);
  const [logoMessage, setLogoMessage] = useState<string | null>(null);

  const [editingTemplate, setEditingTemplate] = useState<EmailTemplate | null>(
    null,
  );
  const [templateSubject, setTemplateSubject] = useState("");
  const [templateBody, setTemplateBody] = useState("");
  const [templateActive, setTemplateActive] = useState(true);
  const [templateBusy, setTemplateBusy] = useState(false);
  const [templateError, setTemplateError] = useState<string | null>(null);
  const [templateMessage, setTemplateMessage] = useState<string | null>(null);
  const [preview, setPreview] = useState<{ subject: string; body: string } | null>(
    null,
  );
  const [testEmail, setTestEmail] = useState("");
  const [creating, setCreating] = useState(false);
  const [newKey, setNewKey] = useState<EmailTemplateKey>("claim_submitted");
  const [newSubject, setNewSubject] = useState("");
  const [newBody, setNewBody] = useState("");
  const [newPartnerLinkId, setNewPartnerLinkId] = useState("");

  const [carrierId, setCarrierId] = useState("");
  const [carrierBranding, setCarrierBranding] =
    useState<OrganizationBranding | null>(null);
  const [carrierLoading, setCarrierLoading] = useState(false);
  const [carrierError, setCarrierError] = useState<string | null>(null);
  const [carrierForm, setCarrierForm] = useState<BrandingInput>({
    display_name: "",
    tagline: "",
    primary_color: "",
    accent_color: "",
    background_color: "",
    custom_domain: "",
  });
  const [carrierSaving, setCarrierSaving] = useState(false);
  const [carrierSaved, setCarrierSaved] = useState(false);

  useEffect(() => {
    let cancelled = false;
    setLoading(true);
    getBranding()
      .then((result) => {
        if (cancelled) return;
        setBranding(result);
        setForm({
          display_name: result.custom_display_name ?? "",
          tagline: result.tagline ?? "",
          primary_color: result.primary_color,
          accent_color: result.accent_color,
          background_color: result.background_color,
          custom_domain: result.custom_domain ?? "",
        });
        setLoading(false);
      })
      .catch((err: unknown) => {
        if (cancelled) return;
        setLoading(false);
        if (err instanceof ApiRequestError && err.status === 402) {
          setPlanBlocked(true);
        } else if (err instanceof ApiRequestError && err.status === 403) {
          setForbidden(true);
        } else {
          setLoadError(errorMessage(err, "Could not load branding."));
        }
      });
    return () => {
      cancelled = true;
    };
  }, []);

  useEffect(() => {
    let cancelled = false;
    setTemplatesLoading(true);
    listEmailTemplates()
      .then((result) => {
        if (!cancelled) {
          setTemplates(result);
          setTemplatesLoading(false);
        }
      })
      .catch((err: unknown) => {
        if (!cancelled) {
          setTemplatesLoading(false);
          setTemplatesError(errorMessage(err, "Could not load email templates."));
        }
      });
    return () => {
      cancelled = true;
    };
  }, []);

  useEffect(() => {
    if (!mayManageAgency) return;
    let cancelled = false;
    listPartnerLinks("approved")
      .then((result) => {
        if (!cancelled) setApprovedLinks(result.data);
      })
      .catch(() => {
        if (!cancelled) setApprovedLinks([]);
      });
    return () => {
      cancelled = true;
    };
  }, [mayManageAgency]);

  function fillCarrierForm(result: OrganizationBranding) {
    setCarrierForm({
      display_name: result.custom_display_name ?? "",
      tagline: result.tagline ?? "",
      primary_color: result.primary_color,
      accent_color: result.accent_color,
      background_color: result.background_color,
      custom_domain: result.custom_domain ?? "",
    });
  }

  async function loadCarrier(id: string) {
    setCarrierId(id);
    setCarrierBranding(null);
    setCarrierError(null);
    setCarrierSaved(false);
    if (!id) return;
    setCarrierLoading(true);
    try {
      const result = await getCarrierBranding(id);
      setCarrierBranding(result);
      fillCarrierForm(result);
    } catch (err) {
      setCarrierError(errorMessage(err, "Could not load carrier branding."));
    } finally {
      setCarrierLoading(false);
    }
  }

  async function onSaveBranding(event: FormEvent) {
    event.preventDefault();
    setSaving(true);
    setSaveError(null);
    setSaveFieldErrors({});
    setSaved(false);
    try {
      const result = await updateBranding({
        display_name: form.display_name || null,
        tagline: form.tagline || null,
        primary_color: form.primary_color || null,
        accent_color: form.accent_color || null,
        background_color: form.background_color || null,
        custom_domain: form.custom_domain || null,
      });
      setBranding(result);
      setSaved(true);
    } catch (err) {
      if (err instanceof ApiRequestError && err.status === 402) {
        setPlanBlocked(true);
      } else if (err instanceof ApiRequestError && err.status === 403) {
        setForbidden(true);
      } else if (err instanceof ApiRequestError) {
        const fields: Record<string, string> = {};
        for (const [key, messages] of Object.entries(err.fields)) {
          if (messages.length > 0) fields[key] = messages[0];
        }
        setSaveFieldErrors(fields);
        setSaveError(err.message);
      } else {
        setSaveError("Could not save branding.");
      }
    } finally {
      setSaving(false);
    }
  }

  async function onUploadLogo(event: FormEvent) {
    event.preventDefault();
    if (!logoFile) {
      setLogoError("Choose a logo file first.");
      return;
    }
    setLogoBusy(true);
    setLogoError(null);
    setLogoMessage(null);
    try {
      const result = await uploadLogo(logoFile);
      setBranding(result);
      setLogoFile(null);
      setLogoMessage("Logo uploaded.");
    } catch (err) {
      if (err instanceof ApiRequestError && err.status === 402) {
        setPlanBlocked(true);
      } else if (err instanceof ApiRequestError && err.status === 403) {
        setForbidden(true);
      } else {
        setLogoError(errorMessage(err, "Could not upload the logo."));
      }
    } finally {
      setLogoBusy(false);
    }
  }

  async function onDeleteLogo() {
    setLogoBusy(true);
    setLogoError(null);
    setLogoMessage(null);
    try {
      const result = await deleteLogo();
      setBranding(result);
      setLogoMessage("Logo removed.");
    } catch (err) {
      setLogoError(errorMessage(err, "Could not remove the logo."));
    } finally {
      setLogoBusy(false);
    }
  }

  function startEditingTemplate(template: EmailTemplate) {
    setEditingTemplate(template);
    setTemplateSubject(template.subject);
    setTemplateBody(template.body);
    setTemplateActive(template.active);
    setTemplateError(null);
    setTemplateMessage(null);
    setPreview(null);
    setTestEmail("");
  }

  async function onSaveTemplate(event: FormEvent) {
    event.preventDefault();
    if (!editingTemplate) return;
    setTemplateBusy(true);
    setTemplateError(null);
    setTemplateMessage(null);
    try {
      const result = await updateEmailTemplate(editingTemplate.id, {
        subject: templateSubject,
        body: templateBody,
        active: templateActive,
      });
      setTemplates((current) =>
        current.map((item) => (item.id === result.id ? result : item)),
      );
      setEditingTemplate(result);
      setTemplateMessage("Template saved.");
    } catch (err) {
      setTemplateError(errorMessage(err, "Could not save the template."));
    } finally {
      setTemplateBusy(false);
    }
  }

  async function onDeleteTemplate(id: string) {
    setTemplateBusy(true);
    setTemplateError(null);
    try {
      await deleteEmailTemplate(id);
      setTemplates((current) => current.filter((item) => item.id !== id));
      setEditingTemplate(null);
      setTemplateMessage("Template deleted.");
    } catch (err) {
      setTemplateError(errorMessage(err, "Could not delete the template."));
    } finally {
      setTemplateBusy(false);
    }
  }

  async function onPreviewTemplate() {
    if (!editingTemplate) return;
    setTemplateBusy(true);
    setTemplateError(null);
    try {
      setPreview(await previewEmailTemplate(editingTemplate.id));
    } catch (err) {
      setTemplateError(errorMessage(err, "Could not render the preview."));
    } finally {
      setTemplateBusy(false);
    }
  }

  async function onSendTest(event: FormEvent) {
    event.preventDefault();
    if (!editingTemplate) return;
    setTemplateBusy(true);
    setTemplateError(null);
    setTemplateMessage(null);
    try {
      const result = await sendTestEmailTemplate(editingTemplate.id, testEmail);
      setTemplateMessage(
        result.message ??
          (result.data.mailed_via === "log"
            ? "Test email written to the mail log. No real mailer is configured, so nothing was delivered."
            : `Test email sent through the ${result.data.mailed_via} mailer.`),
      );
    } catch (err) {
      setTemplateError(errorMessage(err, "Could not send the test email."));
    } finally {
      setTemplateBusy(false);
    }
  }

  async function onCreateTemplate(event: FormEvent) {
    event.preventDefault();
    setTemplateBusy(true);
    setTemplateError(null);
    try {
      const result = await createEmailTemplate({
        key: newKey,
        subject: newSubject,
        body: newBody,
        partner_link_id: newPartnerLinkId || null,
      });
      setTemplates((current) => [...current, result]);
      setCreating(false);
      setNewSubject("");
      setNewBody("");
      setNewPartnerLinkId("");
      setTemplateMessage("Template created.");
    } catch (err) {
      setTemplateError(errorMessage(err, "Could not create the template."));
    } finally {
      setTemplateBusy(false);
    }
  }

  async function onSaveCarrierBranding(event: FormEvent) {
    event.preventDefault();
    if (!carrierId) return;
    setCarrierSaving(true);
    setCarrierError(null);
    setCarrierSaved(false);
    try {
      const result = await updateCarrierBranding(carrierId, {
        display_name: carrierForm.display_name || null,
        tagline: carrierForm.tagline || null,
        primary_color: carrierForm.primary_color || null,
        accent_color: carrierForm.accent_color || null,
        background_color: carrierForm.background_color || null,
        custom_domain: carrierForm.custom_domain || null,
      });
      setCarrierBranding(result);
      setCarrierSaved(true);
    } catch (err) {
      setCarrierError(errorMessage(err, "Could not save carrier branding."));
    } finally {
      setCarrierSaving(false);
    }
  }

  if (loading) {
    return <Spinner label="Loading white-label settings" />;
  }

  if (planBlocked) {
    return (
      <Alert tone="warning">
        White-label branding is included in the Agency plan ($149/month base
        plus $12 per extra carrier). Upgrade to set custom branding, logos,
        colors, custom domains, and partner email templates.
      </Alert>
    );
  }

  if (forbidden) {
    return (
      <Alert tone="warning">
        You do not have access to white-label settings.
      </Alert>
    );
  }

  if (loadError) {
    return <Alert tone="error">{loadError}</Alert>;
  }

  const showCarriersTab = approvedLinks.length > 0;
  const visibleTabs = TABS.filter(
    (item) => item.value !== "carriers" || showCarriersTab,
  );
  const usedKeys = new Set(templates.map((item) => item.key));
  const availableKeys = EMAIL_TEMPLATE_KEYS.filter(
    (item) => !usedKeys.has(item.value),
  );

  return (
    <div>
      <PageHeader
        title="White Label"
        description="Your organization's branding: name, logo, colors, custom domain, and the email templates customers see. The app UI picks up your colors as soon as you save."
      />

      <div className="mb-4 flex flex-wrap gap-2" role="tablist" aria-label="White-label sections">
        {visibleTabs.map((item) => (
          <Button
            key={item.value}
            type="button"
            variant={tab === item.value ? "primary" : "secondary"}
            onClick={() => setTab(item.value)}
            aria-selected={tab === item.value}
            role="tab"
          >
            {item.label}
          </Button>
        ))}
      </div>

      {tab === "branding" && branding && (
        <div className="space-y-4">
          {!mayEdit && (
            <Alert tone="info">
              You can view branding, but only owners, admins, and operations
              managers on the Agency plan can change it.
            </Alert>
          )}
          {saved && <Alert tone="success">Branding saved.</Alert>}
          {saveError && <Alert tone="error">{saveError}</Alert>}
          <Card>
            <CardHeader title="Branding" />
            <CardBody>
              <form onSubmit={onSaveBranding} className="space-y-4">
                <Input
                  id="display-name"
                  label="Display name"
                  value={form.display_name ?? ""}
                  onChange={(event) =>
                    setForm({ ...form, display_name: event.target.value })
                  }
                  disabled={!mayEdit}
                  help="Shown on customer-facing pages. Leave blank to use the organization name."
                />
                <Input
                  id="tagline"
                  label="Tagline"
                  value={form.tagline ?? ""}
                  onChange={(event) =>
                    setForm({ ...form, tagline: event.target.value })
                  }
                  disabled={!mayEdit}
                />
                <div className="grid gap-4 sm:grid-cols-3">
                  <Input
                    id="primary-color"
                    label="Primary color"
                    value={form.primary_color ?? ""}
                    onChange={(event) =>
                      setForm({ ...form, primary_color: event.target.value })
                    }
                    disabled={!mayEdit}
                    placeholder="#245583"
                    error={saveFieldErrors.primary_color}
                  />
                  <Input
                    id="accent-color"
                    label="Accent color"
                    value={form.accent_color ?? ""}
                    onChange={(event) =>
                      setForm({ ...form, accent_color: event.target.value })
                    }
                    disabled={!mayEdit}
                    placeholder="#d97706"
                    error={saveFieldErrors.accent_color}
                  />
                  <Input
                    id="background-color"
                    label="Background color"
                    value={form.background_color ?? ""}
                    onChange={(event) =>
                      setForm({ ...form, background_color: event.target.value })
                    }
                    disabled={!mayEdit}
                    placeholder="#ffffff"
                    error={saveFieldErrors.background_color}
                  />
                </div>
                <div
                  className="rounded-md border p-4"
                  style={{
                    backgroundColor: form.background_color || "#ffffff",
                  }}
                >
                  <p
                    className="text-base font-semibold"
                    style={{ color: form.primary_color || "#245583" }}
                  >
                    {form.display_name || branding.display_name}
                  </p>
                  {form.tagline && (
                    <p className="mt-1 text-sm text-slate-600">{form.tagline}</p>
                  )}
                  <span
                    className="mt-3 inline-block rounded-md px-3 py-1.5 text-sm font-medium text-white"
                    style={{ backgroundColor: form.accent_color || "#d97706" }}
                  >
                    Preview button
                  </span>
                </div>
                <Input
                  id="custom-domain"
                  label="Custom domain"
                  value={form.custom_domain ?? ""}
                  onChange={(event) =>
                    setForm({ ...form, custom_domain: event.target.value })
                  }
                  disabled={!mayEdit}
                  placeholder="portal.example.com"
                  error={saveFieldErrors.custom_domain}
                  help="Recorded and matched in-app only. No DNS or TLS is provisioned and no live DNS check runs, so recording a domain here does not make it live."
                />
                <Button type="submit" disabled={!mayEdit || saving}>
                  {saving ? "Saving…" : "Save branding"}
                </Button>
              </form>
            </CardBody>
          </Card>
        </div>
      )}

      {tab === "logo" && branding && (
        <div className="space-y-4">
          {!mayEdit && (
            <Alert tone="info">
              You can view the logo, but only owners, admins, and operations
              managers on the Agency plan can change it.
            </Alert>
          )}
          {logoMessage && <Alert tone="success">{logoMessage}</Alert>}
          {logoError && <Alert tone="error">{logoError}</Alert>}
          <Card>
            <CardHeader title="Logo" />
            <CardBody>
              {branding.logo_url ? (
                <div className="mb-4">
                  {/* eslint-disable-next-line @next/next/no-img-element */}
                  <img
                    src={branding.logo_url}
                    alt={`${branding.display_name} logo`}
                    className="max-h-24 max-w-xs rounded-md border border-slate-200 bg-white p-2"
                  />
                  <p className="mt-2 text-sm text-slate-500">
                    {branding.logo_mime ?? "Stored logo"}
                  </p>
                </div>
              ) : (
                <EmptyState
                  title="No logo yet"
                  description="Upload a PNG, JPEG, WebP, or SVG logo (max 2 MB). It appears on customer-facing portal pages."
                />
              )}
              <form onSubmit={onUploadLogo} className="space-y-4">
                <div>
                  <label
                    htmlFor="logo-file"
                    className="mb-1 block text-sm font-medium text-slate-700"
                  >
                    Logo file
                  </label>
                  <input
                    id="logo-file"
                    type="file"
                    accept="image/png,image/jpeg,image/webp,image/svg+xml"
                    disabled={!mayEdit}
                    onChange={(event) =>
                      setLogoFile(event.target.files?.[0] ?? null)
                    }
                    className="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                  />
                  <p className="mt-1 text-xs text-slate-500">
                    PNG, JPEG, WebP, or SVG, max 2 MB. Logos are stored
                    locally only and are not malware-scanned.
                  </p>
                </div>
                <div className="flex flex-wrap gap-2">
                  <Button type="submit" disabled={!mayEdit || logoBusy || !logoFile}>
                    {logoBusy ? "Uploading…" : "Upload logo"}
                  </Button>
                  {branding.logo_url && (
                    <Button
                      type="button"
                      variant="secondary"
                      disabled={!mayEdit || logoBusy}
                      onClick={onDeleteLogo}
                    >
                      Remove logo
                    </Button>
                  )}
                </div>
              </form>
            </CardBody>
          </Card>
        </div>
      )}

      {tab === "templates" && (
        <div className="space-y-4">
          {!mayEdit && (
            <Alert tone="info">
              You can view email templates, but only owners, admins, and
              operations managers on the Agency plan can change them.
            </Alert>
          )}
          {templateMessage && <Alert tone="success">{templateMessage}</Alert>}
          {templateError && <Alert tone="error">{templateError}</Alert>}
          {templatesLoading ? (
            <Spinner label="Loading email templates" />
          ) : templatesError ? (
            <Alert tone="error">{templatesError}</Alert>
          ) : templates.length === 0 ? (
            <EmptyState
              title="No email templates yet"
              description="Create one to override the built-in subject and body for that email."
            />
          ) : (
            <Card>
              <CardHeader title="Email templates" />
              <CardBody>
                <ul className="divide-y divide-slate-200">
                  {templates.map((template) => (
                    <li key={template.id} className="flex flex-wrap items-center justify-between gap-2 py-3 first:pt-0 last:pb-0">
                      <div>
                        <p className="text-sm font-medium text-slate-900">
                          {template.label}
                          {!template.active && (
                            <span className="ml-2 text-xs font-normal text-slate-500">
                              (inactive)
                            </span>
                          )}
                        </p>
                        <p className="text-sm text-slate-500">{template.subject}</p>
                        {template.partner_link_id && (
                          <p className="text-xs text-slate-500">
                            Partner-specific override
                          </p>
                        )}
                      </div>
                      <Button
                        type="button"
                        variant="secondary"
                        size="sm"
                        onClick={() => startEditingTemplate(template)}
                      >
                        Edit
                      </Button>
                    </li>
                  ))}
                </ul>
              </CardBody>
            </Card>
          )}

          {editingTemplate && (
            <Card>
              <CardHeader title={`Edit: ${editingTemplate.label}`} />
              <CardBody>
                <form onSubmit={onSaveTemplate} className="space-y-4">
                  <Input
                    id="template-subject"
                    label="Subject"
                    value={templateSubject}
                    onChange={(event) => setTemplateSubject(event.target.value)}
                    disabled={!mayEdit}
                  />
                  <Textarea
                    id="template-body"
                    label="Body"
                    rows={6}
                    value={templateBody}
                    onChange={(event) => setTemplateBody(event.target.value)}
                    disabled={!mayEdit}
                    help={`Placeholders you can use: ${editingTemplate.placeholders.map((p) => `{{${p}}}`).join(", ") || "none"}. Anything else is left untouched when the email renders.`}
                  />
                  <label className="flex items-center gap-2 text-sm text-slate-700">
                    <input
                      type="checkbox"
                      checked={templateActive}
                      disabled={!mayEdit}
                      onChange={(event) => setTemplateActive(event.target.checked)}
                    />
                    Active
                  </label>
                  <div className="flex flex-wrap gap-2">
                    <Button type="submit" disabled={!mayEdit || templateBusy}>
                      {templateBusy ? "Saving…" : "Save template"}
                    </Button>
                    <Button
                      type="button"
                      variant="secondary"
                      disabled={templateBusy}
                      onClick={onPreviewTemplate}
                    >
                      Preview
                    </Button>
                    <Button
                      type="button"
                      variant="danger"
                      disabled={!mayEdit || templateBusy}
                      onClick={() => onDeleteTemplate(editingTemplate.id)}
                    >
                      Delete
                    </Button>
                  </div>
                </form>
                {preview && (
                  <div className="mt-4 rounded-md border border-slate-200 bg-slate-50 p-4">
                    <p className="text-sm font-medium text-slate-900">
                      Preview: {preview.subject}
                    </p>
                    <p className="mt-2 whitespace-pre-wrap text-sm text-slate-700">
                      {preview.body}
                    </p>
                    <p className="mt-2 text-xs text-slate-500">
                      Rendered with sample data.
                    </p>
                  </div>
                )}
                <form onSubmit={onSendTest} className="mt-4 space-y-4 border-t border-slate-200 pt-4">
                  <Input
                    id="test-email"
                    label="Send a test to"
                    type="email"
                    value={testEmail}
                    onChange={(event) => setTestEmail(event.target.value)}
                    disabled={!mayEdit}
                    help="There is no real mailer: the test is written to the mail log and delivers nothing."
                  />
                  <Button
                    type="submit"
                    variant="secondary"
                    disabled={!mayEdit || templateBusy || !testEmail}
                  >
                    Send test
                  </Button>
                </form>
              </CardBody>
            </Card>
          )}

          {mayEdit && !creating && availableKeys.length > 0 && (
            <Button type="button" variant="secondary" onClick={() => setCreating(true)}>
              Create template
            </Button>
          )}
          {mayEdit && creating && (
            <Card>
              <CardHeader title="Create template" />
              <CardBody>
                <form onSubmit={onCreateTemplate} className="space-y-4">
                  <Select
                    id="new-template-key"
                    label="Email"
                    value={newKey}
                    onChange={(event) =>
                      setNewKey(event.target.value as EmailTemplateKey)
                    }
                  >
                    {availableKeys.map((item) => (
                      <option key={item.value} value={item.value}>
                        {item.label}
                      </option>
                    ))}
                  </Select>
                  {approvedLinks.length > 0 && (
                    <Select
                      id="new-template-partner"
                      label="Partner (optional)"
                      value={newPartnerLinkId}
                      onChange={(event) => setNewPartnerLinkId(event.target.value)}
                      help="Leave blank for the organization default. Pick a carrier to make this template apply only to that partner."
                    >
                      <option value="">Organization default</option>
                      {approvedLinks.map((link) => (
                        <option key={link.id} value={link.id}>
                          {link.carrier_organization_name ?? link.carrier_organization_id}
                        </option>
                      ))}
                    </Select>
                  )}
                  <Input
                    id="new-template-subject"
                    label="Subject"
                    value={newSubject}
                    onChange={(event) => setNewSubject(event.target.value)}
                  />
                  <Textarea
                    id="new-template-body"
                    label="Body"
                    rows={6}
                    value={newBody}
                    onChange={(event) => setNewBody(event.target.value)}
                  />
                  <div className="flex flex-wrap gap-2">
                    <Button type="submit" disabled={templateBusy}>
                      {templateBusy ? "Creating…" : "Create template"}
                    </Button>
                    <Button
                      type="button"
                      variant="secondary"
                      onClick={() => setCreating(false)}
                    >
                      Cancel
                    </Button>
                  </div>
                </form>
              </CardBody>
            </Card>
          )}
        </div>
      )}

      {tab === "carriers" && showCarriersTab && (
        <div className="space-y-4">
          <Alert tone="info">
            Branding you set here applies to that carrier&apos;s
            customer-facing pages. Logo uploads stay with the carrier
            organization itself.
          </Alert>
          {carrierError && <Alert tone="error">{carrierError}</Alert>}
          {carrierSaved && <Alert tone="success">Carrier branding saved.</Alert>}
          <Card>
            <CardHeader title="Carrier branding" />
            <CardBody>
              <Select
                id="carrier-select"
                label="Carrier"
                value={carrierId}
                onChange={(event) => loadCarrier(event.target.value)}
              >
                <option value="">Choose a carrier</option>
                {approvedLinks.map((link) => (
                  <option key={link.id} value={link.carrier_organization_id}>
                    {link.carrier_organization_name ?? link.carrier_organization_id}
                  </option>
                ))}
              </Select>
              {carrierLoading && <Spinner label="Loading carrier branding" />}
              {carrierBranding && !carrierLoading && (
                <form onSubmit={onSaveCarrierBranding} className="mt-4 space-y-4">
                  <Input
                    id="carrier-display-name"
                    label="Display name"
                    value={carrierForm.display_name ?? ""}
                    onChange={(event) =>
                      setCarrierForm({ ...carrierForm, display_name: event.target.value })
                    }
                    help="Leave blank to use the carrier's organization name."
                  />
                  <Input
                    id="carrier-tagline"
                    label="Tagline"
                    value={carrierForm.tagline ?? ""}
                    onChange={(event) =>
                      setCarrierForm({ ...carrierForm, tagline: event.target.value })
                    }
                  />
                  <div className="grid gap-4 sm:grid-cols-3">
                    <Input
                      id="carrier-primary-color"
                      label="Primary color"
                      value={carrierForm.primary_color ?? ""}
                      onChange={(event) =>
                        setCarrierForm({ ...carrierForm, primary_color: event.target.value })
                      }
                      placeholder="#245583"
                    />
                    <Input
                      id="carrier-accent-color"
                      label="Accent color"
                      value={carrierForm.accent_color ?? ""}
                      onChange={(event) =>
                        setCarrierForm({ ...carrierForm, accent_color: event.target.value })
                      }
                      placeholder="#d97706"
                    />
                    <Input
                      id="carrier-background-color"
                      label="Background color"
                      value={carrierForm.background_color ?? ""}
                      onChange={(event) =>
                        setCarrierForm({ ...carrierForm, background_color: event.target.value })
                      }
                      placeholder="#ffffff"
                    />
                  </div>
                  <Input
                    id="carrier-custom-domain"
                    label="Custom domain"
                    value={carrierForm.custom_domain ?? ""}
                    onChange={(event) =>
                      setCarrierForm({ ...carrierForm, custom_domain: event.target.value })
                    }
                    placeholder="portal.example.com"
                    help="Recorded and matched in-app only. No DNS or TLS is provisioned and no live DNS check runs."
                  />
                  <Button type="submit" disabled={carrierSaving}>
                    {carrierSaving ? "Saving…" : "Save carrier branding"}
                  </Button>
                </form>
              )}
            </CardBody>
          </Card>
        </div>
      )}
    </div>
  );
}
