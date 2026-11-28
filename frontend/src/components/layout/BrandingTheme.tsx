"use client";

import { useEffect } from "react";
import { useAuth } from "@/lib/auth";
import { getBranding } from "@/lib/branding";

/**
 * Applies the current organization's branding to the app UI
 * (v2.1.1): primary, accent, and background colors become the
 * --ct-primary / --ct-accent / --ct-background custom
 * properties on the document element, and the brand-600 design
 * token reads --ct-primary (globals.css).
 *
 * The branding read is open to every member on every plan, so
 * this runs for any role. A failed fetch, or no organization
 * yet, leaves the defaults in place: the theme must never
 * break the shell.
 */
export function BrandingTheme() {
  const { currentOrg } = useAuth();

  useEffect(() => {
    const root = document.documentElement;
    if (!currentOrg) {
      root.style.removeProperty("--ct-primary");
      root.style.removeProperty("--ct-accent");
      root.style.removeProperty("--ct-background");
      return;
    }
    let cancelled = false;
    getBranding()
      .then((branding) => {
        if (cancelled) return;
        root.style.setProperty("--ct-primary", branding.primary_color);
        root.style.setProperty("--ct-accent", branding.accent_color);
        root.style.setProperty("--ct-background", branding.background_color);
      })
      .catch(() => {
        if (cancelled) return;
        root.style.removeProperty("--ct-primary");
        root.style.removeProperty("--ct-accent");
        root.style.removeProperty("--ct-background");
      });
    return () => {
      cancelled = true;
    };
  }, [currentOrg]);

  return null;
}
