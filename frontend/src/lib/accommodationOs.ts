import { api, getStoredAuthToken } from "@/lib/api";
import type { User } from "@/types";

const DEFAULT_OS_URL = "http://127.0.0.1:8000";

export function accommodationOsUrl(): string {
  const configured = import.meta.env.VITE_ACCOMMODATION_OS_URL;
  return (configured || DEFAULT_OS_URL).replace(/\/$/, "");
}

export function canOpenAccommodationOs(
  role: User["role"] | undefined,
  listingCount = 0
): boolean {
  return role === "lister" || role === "broker" || listingCount > 0;
}

export async function openAccommodationOs(): Promise<void> {
  const token = getStoredAuthToken();
  const fallback = `${accommodationOsUrl()}/login/classifieds`;

  if (token && !token.startsWith("demo-")) {
    try {
      const result = await api.accommodationOsHandoff(token);
      if (result.redirect_url) {
        window.location.href = result.redirect_url;
        return;
      }
    } catch {
      window.location.href = fallback;
      return;
    }
  }

  window.location.href = fallback;
}
