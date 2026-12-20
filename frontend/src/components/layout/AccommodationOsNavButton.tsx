import { useState } from "react";
import { Building2, Sparkles } from "lucide-react";
import { openAccommodationOs } from "@/lib/accommodationOs";
import { cn } from "@/lib/utils";

export function AccommodationOsNavButton({
  compact = false,
  className,
  onOpened,
}: {
  compact?: boolean;
  className?: string;
  onOpened?: () => void;
}) {
  const [opening, setOpening] = useState(false);

  return (
    <button
      type="button"
      disabled={opening}
      aria-label="Open Accommodation OS"
      title="Accommodation OS"
      onClick={() => {
        setOpening(true);
        onOpened?.();
        void openAccommodationOs().finally(() => setOpening(false));
      }}
      className={cn(
        "inline-flex shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-full bg-gradient-to-r from-brand-600 via-brand-500 to-accent-500 font-semibold text-white shadow-sm shadow-brand-600/30 ring-1 ring-white/50 transition hover:brightness-110 disabled:opacity-70",
        compact ? "h-10 min-h-[44px] px-3 text-xs" : "h-10 min-h-[44px] px-3.5 text-sm",
        className
      )}
    >
      <Building2 className="h-4 w-4" />
      <span>{opening ? "…" : compact ? "OS" : "Accommodation OS"}</span>
      {!compact && !opening && <Sparkles className="h-3.5 w-3.5 text-accent-100" />}
    </button>
  );
}
