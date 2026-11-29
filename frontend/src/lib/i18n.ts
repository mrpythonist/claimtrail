/**
 * Internationalization helpers (v3.0.0, first version of Phase 8).
 *
 * The frontend half of the locale system. English is complete;
 * Spanish covers the shared/common UI strings and the new i18n
 * surfaces, as proof the system works. Every string is
 * hand-written in this file: no machine translation and no
 * translation service. A key a locale does not carry falls back
 * to the English line, and the backend docs say so — the one
 * deliberate gap is `nav.operational_intelligence`, which has
 * no Spanish line on purpose so the fallback is exercised.
 *
 * Formatting uses the browser's Intl APIs, so money, numbers,
 * and datetimes follow the locale's conventions (symbol
 * position, separators, 12h/24h). The organization settings
 * (currency, locale, timezone, date/time formats) come from
 * GET /regional; the user's own locale override comes from
 * the user record (PUT /auth/locale).
 */

export const LOCALES = [
  { value: "en", label: "English" },
  { value: "es", label: "Español" },
] as const;

export type SupportedLocale = "en" | "es";

/** The locale a user sees: their override wins, else the org locale. */
export function effectiveLocale(
  userLocale: string | null | undefined,
  orgLocale: string | null | undefined,
): SupportedLocale {
  if (userLocale === "es" || userLocale === "en") {
    return userLocale;
  }
  return orgLocale === "es" ? "es" : "en";
}

const STRINGS: Record<SupportedLocale, Record<string, string>> = {
  en: {
    "nav.dashboard": "Dashboard",
    "nav.shipments": "Shipments",
    "nav.claims": "Claims",
    "nav.deadlines": "Deadlines",
    "nav.evidence": "Evidence",
    "nav.notifications": "Notifications",
    "nav.email_intake": "Email Intake",
    "nav.imports": "Imports",
    "nav.tms_integrations": "TMS Integrations",
    "nav.communications": "Communications",
    "nav.reconciliation": "Reconciliation",
    "nav.workflows": "Workflows",
    "nav.document_processing": "Document Processing",
    "nav.developers": "Developers",
    "nav.enterprise": "Enterprise",
    "nav.agency": "Agency",
    "nav.white_label": "White Label",
    "nav.support": "Support",
    "nav.reports": "Reports",
    "nav.analytics": "Analytics",
    "nav.operational_intelligence": "Operational Intelligence",
    "nav.audit_logs": "Audit Logs",
    "nav.members": "Members",
    "nav.organization": "Organization",
    "nav.evidence_requirements": "Evidence Requirements",
    "nav.customization": "Customization",
    "nav.operations": "Operations",
    "nav.security": "Security",
    "nav.billing": "Billing",
    "nav.profile": "Profile",
    "nav.onboarding": "Onboarding",
    "section.workspace": "Workspace",
    "section.insights": "Insights",
    "section.settings": "Settings",
    "common.save": "Save",
    "common.cancel": "Cancel",
    "common.search": "Search",
    "common.settings": "Settings",
    "common.loading": "Loading…",
    "common.back": "Back",
    "regional.title": "Regional settings",
    "regional.currency": "Currency",
    "regional.locale": "Language",
    "regional.country": "Country",
    "regional.timezone": "Timezone",
    "regional.date_format": "Date format",
    "regional.time_format": "Time format",
    "regional.fallback_note":
      "Strings not yet translated fall back to English.",
    "regional.estimate_note":
      "Converted amounts are configured estimates, not live exchange rates.",
  },
  es: {
    "nav.dashboard": "Panel",
    "nav.shipments": "Envíos",
    "nav.claims": "Reclamaciones",
    "nav.deadlines": "Plazos",
    "nav.evidence": "Evidencia",
    "nav.notifications": "Notificaciones",
    "nav.email_intake": "Correo entrante",
    "nav.imports": "Importaciones",
    "nav.tms_integrations": "Integraciones TMS",
    "nav.communications": "Comunicaciones",
    "nav.reconciliation": "Conciliación",
    "nav.workflows": "Flujos de trabajo",
    "nav.document_processing": "Procesamiento de documentos",
    "nav.developers": "Desarrolladores",
    "nav.enterprise": "Empresa",
    "nav.agency": "Agencia",
    "nav.white_label": "Marca blanca",
    "nav.support": "Soporte",
    "nav.reports": "Informes",
    "nav.analytics": "Analítica",
    "nav.audit_logs": "Registros de auditoría",
    "nav.members": "Miembros",
    "nav.organization": "Organización",
    "nav.evidence_requirements": "Requisitos de evidencia",
    "nav.customization": "Personalización",
    "nav.operations": "Operaciones",
    "nav.security": "Seguridad",
    "nav.billing": "Facturación",
    "nav.profile": "Perfil",
    "nav.onboarding": "Incorporación",
    "section.workspace": "Espacio de trabajo",
    "section.insights": "Información",
    "section.settings": "Configuración",
    "common.save": "Guardar",
    "common.cancel": "Cancelar",
    "common.search": "Buscar",
    "common.settings": "Configuración",
    "common.loading": "Cargando…",
    "common.back": "Atrás",
    "regional.title": "Configuración regional",
    "regional.currency": "Moneda",
    "regional.locale": "Idioma",
    "regional.country": "País",
    "regional.timezone": "Zona horaria",
    "regional.date_format": "Formato de fecha",
    "regional.time_format": "Formato de hora",
    "regional.fallback_note":
      "Las cadenas aún no traducidas se muestran en inglés.",
    "regional.estimate_note":
      "Los importes convertidos son estimaciones configuradas, no tipos de cambio en vivo.",
  },
};

/**
 * Translate a key for a locale. A key the locale does not
 * carry falls back to English; an unknown key returns the
 * key itself, never a crash.
 */
export function t(key: string, locale?: string | null): string {
  const loc: SupportedLocale = locale === "es" ? "es" : "en";
  return STRINGS[loc][key] ?? STRINGS.en[key] ?? key;
}

function intlLocale(locale: string): string {
  return locale === "es" ? "es-ES" : "en-US";
}

/** Format a money amount for a currency and locale. */
export function formatMoney(
  amount: number,
  currency: string,
  locale: string,
): string {
  try {
    return new Intl.NumberFormat(intlLocale(locale), {
      style: "currency",
      currency,
    }).format(amount);
  } catch {
    return `${currency} ${amount.toFixed(2)}`;
  }
}

/** Format a number for a locale (grouping and decimals follow it). */
export function formatNumber(
  value: number,
  locale: string,
  decimals = 2,
): string {
  try {
    return new Intl.NumberFormat(intlLocale(locale), {
      minimumFractionDigits: decimals,
      maximumFractionDigits: decimals,
    }).format(value);
  } catch {
    return value.toFixed(decimals);
  }
}

export interface DateTimeFormatOptions {
  locale: string;
  timeZone: string;
  /** PHP-style pattern: Y-m-d, d/m/Y, m/d/Y, d.m.Y, or Y/m/d. */
  dateFormat: string;
  timeFormat: "12h" | "24h";
}

/**
 * Render one instant (ISO 8601, stored UTC) in a timezone and
 * the organization's date/time formats. The parts come from
 * Intl so the timezone conversion is exact; the date is then
 * assembled in the organization's order.
 */
export function formatDateTime(
  iso: string,
  options: DateTimeFormatOptions,
): { date: string; time: string; datetime: string } {
  const date = new Date(iso);
  const parts = new Intl.DateTimeFormat(intlLocale(options.locale), {
    timeZone: options.timeZone,
    year: "numeric",
    month: "2-digit",
    day: "2-digit",
    // 12-hour times are not zero-padded ("3:30 PM"); 24-hour
    // times are ("03:30", "16:30").
    hour: options.timeFormat === "12h" ? "numeric" : "2-digit",
    minute: "2-digit",
    hour12: options.timeFormat === "12h",
  }).formatToParts(date);
  const get = (type: string): string =>
    parts.find((part) => part.type === type)?.value ?? "";
  const year = get("year");
  const month = get("month");
  const day = get("day");
  const hour = get("hour");
  const minute = get("minute");
  const dayPeriod = get("dayPeriod");

  const time =
    options.timeFormat === "24h"
      ? `${hour}:${minute}`
      : `${hour}:${minute}${dayPeriod ? ` ${dayPeriod}` : ""}`;

  let formattedDate: string;
  switch (options.dateFormat) {
    case "d/m/Y":
      formattedDate = `${day}/${month}/${year}`;
      break;
    case "m/d/Y":
      formattedDate = `${month}/${day}/${year}`;
      break;
    case "d.m.Y":
      formattedDate = `${day}.${month}.${year}`;
      break;
    case "Y/m/d":
      formattedDate = `${year}/${month}/${day}`;
      break;
    default:
      formattedDate = `${year}-${month}-${day}`;
  }

  return { date: formattedDate, time, datetime: `${formattedDate} ${time}` };
}
