import { describe, expect, it } from "vitest";
import {
  effectiveLocale,
  formatDateTime,
  formatMoney,
  formatNumber,
  t,
} from "@/lib/i18n";

describe("i18n", () => {
  it("translates shared strings and falls back to English", () => {
    expect(t("nav.dashboard", "en")).toBe("Dashboard");
    expect(t("nav.dashboard", "es")).toBe("Panel");
    expect(t("common.save", "es")).toBe("Guardar");
    expect(t("regional.title", "es")).toBe("Configuración regional");
    // nav.operational_intelligence has no Spanish line on
    // purpose: it falls back to the English line.
    expect(t("nav.operational_intelligence", "es")).toBe(
      "Operational Intelligence",
    );
    // An unknown key returns the key itself, never a crash.
    expect(t("nav.nope", "es")).toBe("nav.nope");
    // An unknown locale falls back to English.
    expect(t("nav.dashboard", "fr")).toBe("Dashboard");
  });

  it("picks the user override over the organization locale", () => {
    expect(effectiveLocale("es", "en")).toBe("es");
    expect(effectiveLocale(null, "es")).toBe("es");
    expect(effectiveLocale(null, "en")).toBe("en");
    expect(effectiveLocale(null, null)).toBe("en");
  });

  it("formats money per currency and locale", () => {
    expect(formatMoney(1234.56, "USD", "en")).toBe("$1,234.56");
    // This runtime's ICU renders es-ES without a thousands
    // separator ("1234,56 €"); the decimal comma and the
    // symbol position are what the locale guarantees here.
    expect(formatMoney(1234.56, "EUR", "es")).toContain("1234,56");
    expect(formatMoney(1234.56, "EUR", "es")).toContain("€");
    expect(formatMoney(0, "JPY", "en")).toBe("¥0");
  });

  it("formats numbers per locale", () => {
    expect(formatNumber(1234.56, "en")).toBe("1,234.56");
    expect(formatNumber(1234.56, "es")).toBe("1234,56");
  });

  it("renders the same instant differently per timezone", () => {
    const iso = "2026-11-29T15:30:00.000Z";
    const eastern = formatDateTime(iso, {
      locale: "en",
      timeZone: "America/New_York",
      dateFormat: "Y-m-d",
      timeFormat: "12h",
    });
    expect(eastern).toEqual({
      date: "2026-11-29",
      time: "10:30 AM",
      datetime: "2026-11-29 10:30 AM",
    });
    const utc = formatDateTime(iso, {
      locale: "en",
      timeZone: "UTC",
      dateFormat: "Y-m-d",
      timeFormat: "12h",
    });
    expect(utc.time).toBe("3:30 PM");
    // 24-hour rendering and a day-first date order.
    const madrid = formatDateTime(iso, {
      locale: "es",
      timeZone: "Europe/Madrid",
      dateFormat: "d/m/Y",
      timeFormat: "24h",
    });
    expect(madrid).toEqual({
      date: "29/11/2026",
      time: "16:30",
      datetime: "29/11/2026 16:30",
    });
  });
});
