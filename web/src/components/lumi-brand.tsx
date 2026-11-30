import { useId } from "react";

import { cn } from "@/lib/utils";

/** Official Lumi geometric wordmark: lowercase Bricolage Grotesque 800 with lime square dot on dotless ı. */
export function LumiWordmark({
  className,
  size = "md",
}: {
  className?: string;
  size?: "sm" | "md" | "lg";
}) {
  const sizeClass = {
    sm: "text-xl",
    md: "text-[26px]",
    lg: "text-3xl",
  }[size];

  return (
    <span
      aria-label="lumi"
      className={cn(
        "inline-flex items-baseline font-logo font-extrabold leading-none tracking-[-0.055em] text-foreground select-none",
        sizeClass,
        className
      )}
    >
      lum
      <span className="relative inline-block">
        ı
        <span
          aria-hidden="true"
          className="absolute left-1/2 top-[0.08em] h-[0.19em] w-[0.19em] -translate-x-1/2 rounded-[0.035em] bg-primary"
        />
      </span>
    </span>
  );
}

/** Official Lumi mascot: orange kampung cat with a lime paper lantern (flat sticker style, zero glow). */
export function LumiCat({
  className,
  label = "Lumi, the lantern cat waving",
}: {
  className?: string;
  label?: string;
}) {
  const uid = useId().replace(/:/g, "");
  const bodyId = `lumi-body-${uid}`;
  const pawId = `lumi-paw-${uid}`;
  const lanternId = `lumi-lantern-${uid}`;

  return (
    <svg
      xmlns="http://www.w3.org/2000/svg"
      viewBox="0 0 240 240"
      className={cn("h-32 w-32", className)}
      role="img"
      aria-label={label}
    >
      <defs>
        <g id={bodyId}>
          <path
            d="M74 200 C 35 205 18 165 40 140 C 44 136 50 140 47 145 C 32 165 42 190 74 188 Z"
            fill="#F2A65A"
          />
          <ellipse cx="120" cy="172" rx="52" ry="46" fill="#F2A65A" />
          <ellipse cx="120" cy="180" rx="28" ry="28" fill="#FBE3C8" />
          <ellipse cx="100" cy="214" rx="16" ry="9" fill="#F2A65A" />
          <ellipse cx="140" cy="214" rx="16" ry="9" fill="#F2A65A" />
          <path d="M80 82 L86 44 L110 66 Z" fill="#F2A65A" />
          <path d="M160 82 L154 44 L130 66 Z" fill="#F2A65A" />
          <ellipse cx="120" cy="106" rx="50" ry="42" fill="#F2A65A" />
          <path d="M90 60 L92 72 L102 68 Z" fill="#F7C6B5" stroke="none" />
          <path d="M150 60 L148 72 L138 68 Z" fill="#F7C6B5" stroke="none" />
          <path d="M110 68 L112 80 M120 66 V80 M130 68 L128 80" fill="none" />
          <ellipse cx="102" cy="106" rx="5" ry="7" fill="#14161A" />
          <ellipse cx="138" cy="106" rx="5" ry="7" fill="#14161A" />
          <ellipse cx="90" cy="120" rx="7" ry="4" fill="#F7C6B5" stroke="none" />
          <ellipse cx="150" cy="120" rx="7" ry="4" fill="#F7C6B5" stroke="none" />
          <path d="M116 116 L124 116 L120 121 Z" fill="#E07A6A" />
          <path
            d="M120 121 Q115 128 109 124 M120 121 Q125 128 131 124"
            fill="none"
          />
          <path
            d="M76 110 L60 106 M76 116 L60 118 M164 110 L180 106 M164 116 L180 118"
            fill="none"
          />
        </g>
        <g id={pawId}>
          <ellipse
            cx="172"
            cy="136"
            rx="12"
            ry="24"
            fill="#F2A65A"
            transform="rotate(28 172 136)"
          />
        </g>
        <g id={lanternId}>
          <path d="M42 140 V156" fill="none" />
          <rect x="34" y="153" width="16" height="6" rx="2" fill="#3A4150" />
          <ellipse cx="42" cy="174" rx="15" ry="17" fill="#B5F23D" />
          <path
            d="M42 157 V191 M34 160 Q30 174 34 188 M50 160 Q54 174 50 188"
            fill="none"
          />
          <rect x="35" y="189" width="14" height="5" rx="2" fill="#3A4150" />
        </g>
      </defs>
      <g strokeLinecap="round" strokeLinejoin="round">
        <g className="lumi-cat-lantern">
          <use href={`#${lanternId}`} stroke="#F2EEE3" strokeWidth="14" />
          <use href={`#${lanternId}`} stroke="#14161A" strokeWidth="3.5" />
        </g>
        <use href={`#${bodyId}`} stroke="#F2EEE3" strokeWidth="14" />
        <g className="lumi-cat-wave">
          <use href={`#${pawId}`} stroke="#F2EEE3" strokeWidth="14" />
          <use href={`#${pawId}`} stroke="#14161A" strokeWidth="3.5" />
        </g>
        <use href={`#${bodyId}`} stroke="#14161A" strokeWidth="3.5" />
      </g>
    </svg>
  );
}
