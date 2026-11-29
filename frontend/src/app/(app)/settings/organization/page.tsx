"use client";

import { useEffect, useState, type FormEvent } from "react";
import Link from "next/link";
import { Alert } from "@/components/ui/Alert";
import { Button } from "@/components/ui/Button";
import { Card, CardBody, CardHeader } from "@/components/ui/Card";
import { Input, Select } from "@/components/ui/Input";
import { PageHeader } from "@/components/ui/PageHeader";
import { apiFetch, ApiRequestError } from "@/lib/api";
import { useAuth } from "@/lib/auth";
import { LOCALES, t } from "@/lib/i18n";
import { canManageOrganization } from "@/lib/permissions";
import { TIMEZONES } from "@/lib/timezones";
import {
  DATE_FORMATS,
  TIME_FORMATS,
  type Organization,
  type RegionalShow,
} from "@/lib/types";

function settingsString(
  settings: Record<string, unknown> | null,
  key: string,
): string {
  const value = settings?.[key];
  return typeof value === "string" ? value : "";
}

/**
 * The form initializes from the organization it is given. The parent keys
 * it by organization id, so switching organizations remounts it with
 * fresh state instead of syncing props in an effect.
 */
function OrganizationForm({ org }: { org: Organization }) {
  const { refreshUser } = useAuth();
  const [name, setName] = useState(org.name);
  const [timezone, setTimezone] = useState(org.timezone);
  const [defaultCurrency, setDefaultCurrency] = useState(
    settingsString(org.settings, "default_currency") || "USD",
  );
  const [dateFormat, setDateFormat] = useState(
    settingsString(org.settings, "date_format") || "Y-m-d",
  );
  const [claimReferencePrefix, setClaimReferencePrefix] = useState(
    settingsString(org.settings, "claim_reference_prefix"),
  );
  const [message, setMessage] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);

  const canEdit = canManageOrganization(org.current_user_role);

  async function handleSubmit(event: FormEvent) {
    event.preventDefault();
    if (!name.trim()) {
      setError("Organization name is required.");
      return;
    }
    const currency = defaultCurrency.trim().toUpperCase();
    if (!/^[A-Z]{3}$/.test(currency)) {
      setError("Default currency must be a 3-letter code, for example USD.");
      return;
    }
    const prefix = claimReferencePrefix.trim().toUpperCase();
    if (prefix && !/^[A-Z0-9-]{1,10}$/.test(prefix)) {
      setError(
        "Claim reference prefix must be up to 10 letters, numbers, or dashes.",
      );
      return;
    }
    setError(null);
    setMessage(null);
    setLoading(true);
    try {
      await apiFetch<{ data: Organization }>(`/organizations/${org.id}`, {
        method: "PUT",
        body: {
          name: name.trim(),
          timezone,
          settings: {
            ...(org.settings ?? {}),
            default_currency: currency,
            date_format: dateFormat,
            claim_reference_prefix: prefix ? prefix : null,
          },
        },
        withOrg: false,
      });
      setMessage("Organization settings saved.");
      await refreshUser();
    } catch (err) {
      setError(
        err instanceof ApiRequestError
          ? err.message
          : "Something went wrong. Please try again.",
      );
    } finally {
      setLoading(false);
    }
  }

  return (
    <div className="space-y-6">
      <Card>
        <CardHeader
          title="Profile"
          description="Basic information about this organization."
        />
        <CardBody>
          <form onSubmit={handleSubmit} className="max-w-md space-y-4" noValidate>
            {message && <Alert tone="success">{message}</Alert>}
            {error && <Alert tone="error">{error}</Alert>}
            {!canEdit && (
              <Alert tone="info">
                Only owners and admins can change organization settings. Your
                role is {org.current_user_role?.replace("_", " ") ?? "unknown"}.
              </Alert>
            )}
            <Input
              id="org-name"
              label="Organization name"
              type="text"
              value={name}
              onChange={(event) => setName(event.target.value)}
              disabled={!canEdit}
            />
            <Select
              id="org-timezone"
              label="Timezone"
              value={timezone}
              onChange={(event) => setTimezone(event.target.value)}
              disabled={!canEdit}
            >
              {TIMEZONES.map((tz) => (
                <option key={tz.value} value={tz.value}>
                  {tz.label}
                </option>
              ))}
            </Select>
            <Input
              id="org-default-currency"
              label="Default currency"
              type="text"
              value={defaultCurrency}
              onChange={(event) => setDefaultCurrency(event.target.value)}
              disabled={!canEdit}
              help="3-letter code, for example USD."
            />
            <Select
              id="org-date-format"
              label="Date format"
              value={dateFormat}
              onChange={(event) => setDateFormat(event.target.value)}
              disabled={!canEdit}
            >
              {DATE_FORMATS.map((format) => (
                <option key={format.value} value={format.value}>
                  {format.label}
                </option>
              ))}
            </Select>
            <Input
              id="org-claim-reference-prefix"
              label="Claim reference prefix"
              type="text"
              value={claimReferencePrefix}
              onChange={(event) => setClaimReferencePrefix(event.target.value)}
              disabled={!canEdit}
              placeholder="For example: CLM"
              help="Up to 10 letters, numbers, or dashes. Leave blank to use the default prefix."
            />
            {canEdit && (
              <Button type="submit" loading={loading}>
                Save settings
              </Button>
            )}
          </form>
        </CardBody>
      </Card>

      <RegionalSettingsForm org={org} />

      <Card>
        <CardHeader
          title="Evidence requirements"
          description="Which documents a claim needs before it is ready to submit."
        />
        <CardBody>
          <p className="text-sm text-slate-600">
            Requirements are scoped per event type, or apply to every claim.
            Readiness on each claim is counted against them.
          </p>
          <div className="mt-3">
            <Link
              href="/settings/evidence-requirements"
              className="text-sm text-brand-700 hover:underline"
            >
              Manage evidence requirements
            </Link>
          </div>
        </CardBody>
      </Card>

      <Card>
        <CardHeader title="Details" description="Read-only identifiers." />
        <CardBody>
          <dl className="grid gap-4 text-sm sm:grid-cols-2">
            <div>
              <dt className="text-slate-500">Organization ID</dt>
              <dd className="mt-1 font-mono text-xs break-all text-slate-900">
                {org.id}
              </dd>
            </div>
            <div>
              <dt className="text-slate-500">Slug</dt>
              <dd className="mt-1 font-mono text-xs text-slate-900">{org.slug}</dd>
            </div>
            <div>
              <dt className="text-slate-500">Created</dt>
              <dd className="mt-1 text-slate-900">
                {new Date(org.created_at).toLocaleString()}
              </dd>
            </div>
            <div>
              <dt className="text-slate-500">Your role</dt>
              <dd className="mt-1 capitalize text-slate-900">
                {org.current_user_role?.replace("_", " ") ?? "Unknown"}
              </dd>
            </div>
          </dl>
        </CardBody>
      </Card>
    </div>
  );
}

/**
 * Regional settings (v3.0.0): currency, language, country,
 * timezone, and date/time formats. The form loads from
 * GET /regional and saves to PUT /regional; the resolved
 * values and any consistency warnings come back with the
 * response. Only owners and admins can change them.
 */
function RegionalSettingsForm({ org }: { org: Organization }) {
  const { refreshUser } = useAuth();
  const [data, setData] = useState<RegionalShow | null>(null);
  const [loading, setLoading] = useState(true);
  const [country, setCountry] = useState("");
  const [currency, setCurrency] = useState("USD");
  const [locale, setLocale] = useState("en");
  const [timezone, setTimezone] = useState("UTC");
  const [dateFormat, setDateFormat] = useState("Y-m-d");
  const [timeFormat, setTimeFormat] = useState("12h");
  const [message, setMessage] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);

  const canEdit = canManageOrganization(org.current_user_role);

  useEffect(() => {
    let cancelled = false;
    apiFetch<{ data: RegionalShow }>("/regional")
      .then((response) => {
        if (cancelled) return;
        const resolved = response.data.resolved;
        setData(response.data);
        setCountry(resolved.country ?? "");
        setCurrency(resolved.currency);
        setLocale(resolved.locale);
        setTimezone(resolved.timezone);
        setDateFormat(resolved.date_format);
        setTimeFormat(resolved.time_format);
      })
      .catch(() => {
        if (!cancelled) setError("Could not load regional settings.");
      })
      .finally(() => {
        if (!cancelled) setLoading(false);
      });
    return () => {
      cancelled = true;
    };
  }, []);

  async function handleSubmit(event: FormEvent) {
    event.preventDefault();
    setError(null);
    setMessage(null);
    setSaving(true);
    try {
      const response = await apiFetch<{ data: RegionalShow }>("/regional", {
        method: "PUT",
        body: {
          country: country || null,
          currency,
          locale,
          timezone,
          date_format: dateFormat,
          time_format: timeFormat,
        },
      });
      setData(response.data);
      setMessage("Regional settings saved.");
      await refreshUser();
    } catch (err) {
      setError(
        err instanceof ApiRequestError
          ? err.message
          : "Something went wrong. Please try again.",
      );
    } finally {
      setSaving(false);
    }
  }

  return (
    <Card>
      <CardHeader
        title={t("regional.title", locale)}
        description="Currency, language, country, timezone, and how dates and times are shown."
      />
      <CardBody>
        {loading ? (
          <p className="text-sm text-slate-600">{t("common.loading", locale)}</p>
        ) : !data ? (
          <Alert tone="error">{error ?? "Could not load regional settings."}</Alert>
        ) : (
          <form onSubmit={handleSubmit} className="max-w-md space-y-4" noValidate>
            {message && <Alert tone="success">{message}</Alert>}
            {error && <Alert tone="error">{error}</Alert>}
            {data.warnings.map((warning) => (
              <Alert key={warning} tone="info">
                {warning}
              </Alert>
            ))}
            {!canEdit && (
              <Alert tone="info">
                Only owners and admins can change regional settings. Your
                role is {org.current_user_role?.replace("_", " ") ?? "unknown"}.
              </Alert>
            )}
            <Select
              id="regional-country"
              label={t("regional.country", locale)}
              value={country}
              onChange={(event) => setCountry(event.target.value)}
              disabled={!canEdit}
            >
              <option value="">No country set</option>
              {data.options.countries.map((option) => (
                <option key={option.code} value={option.code}>
                  {option.name}
                </option>
              ))}
            </Select>
            <Select
              id="regional-currency"
              label={t("regional.currency", locale)}
              value={currency}
              onChange={(event) => setCurrency(event.target.value)}
              disabled={!canEdit}
            >
              {data.options.currencies.map((option) => (
                <option key={option.code} value={option.code}>
                  {option.code} — {option.name}
                </option>
              ))}
            </Select>
            <Select
              id="regional-locale"
              label={t("regional.locale", locale)}
              value={locale}
              onChange={(event) => setLocale(event.target.value)}
              disabled={!canEdit}
            >
              {LOCALES.map((option) => (
                <option key={option.value} value={option.value}>
                  {option.label}
                </option>
              ))}
            </Select>
            <Select
              id="regional-timezone"
              label={t("regional.timezone", locale)}
              value={timezone}
              onChange={(event) => setTimezone(event.target.value)}
              disabled={!canEdit}
            >
              {data.options.timezones.map((tz) => (
                <option key={tz} value={tz}>
                  {tz}
                </option>
              ))}
            </Select>
            <Select
              id="regional-date-format"
              label={t("regional.date_format", locale)}
              value={dateFormat}
              onChange={(event) => setDateFormat(event.target.value)}
              disabled={!canEdit}
            >
              {DATE_FORMATS.map((format) => (
                <option key={format.value} value={format.value}>
                  {format.label}
                </option>
              ))}
            </Select>
            <Select
              id="regional-time-format"
              label={t("regional.time_format", locale)}
              value={timeFormat}
              onChange={(event) => setTimeFormat(event.target.value)}
              disabled={!canEdit}
            >
              {TIME_FORMATS.map((format) => (
                <option key={format.value} value={format.value}>
                  {format.label}
                </option>
              ))}
            </Select>
            <p className="text-sm text-slate-500">
              {t("regional.fallback_note", locale)}
            </p>
            {canEdit && (
              <Button type="submit" loading={saving}>
                Save regional settings
              </Button>
            )}
          </form>
        )}
      </CardBody>
    </Card>
  );
}

export default function OrganizationSettingsPage() {
  const { currentOrg } = useAuth();

  if (!currentOrg) {
    return (
      <div>
        <PageHeader
          title="Organization settings"
          description="No organization selected."
        />
        <Alert tone="info">
          Create an organization first to manage its settings.
        </Alert>
      </div>
    );
  }

  return (
    <div>
      <PageHeader
        title="Organization settings"
        description={`Settings for ${currentOrg.name}.`}
        crumbs={[
          { label: "Dashboard", href: "/dashboard" },
          { label: "Organization settings" },
        ]}
      />
      <OrganizationForm key={currentOrg.id} org={currentOrg} />
    </div>
  );
}
