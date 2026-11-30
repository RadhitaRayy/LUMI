"use client";

import { useState } from "react";
import { AnimatePresence, motion } from "motion/react";
import {
  ArrowUp,
  Check,
  Menu,
  RotateCcw,
  ShieldAlert,
} from "lucide-react";

import { LumiCat } from "@/components/lumi-brand";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";

type PersonaKey = "casual" | "professional" | "concise";
type SceneKey = "note" | "memory" | "approve";
type ApprovalDecision = "approved" | "rejected" | null;

const PERSONAS: { id: PersonaKey; label: string }[] = [
  { id: "casual", label: "Casual & warm" },
  { id: "professional", label: "Clear & professional" },
  { id: "concise", label: "Short & to the point" },
];

const SCENES: Record<
  SceneKey,
  {
    chipLabel: string;
    header: string;
    user: string;
    badge?: string;
    badgeDetail?: string;
    sideLabel: string;
    sideTitle: string;
    sideBody: string;
    replies?: Record<PersonaKey, string>;
    approvedReplies?: Record<PersonaKey, string>;
    rejectedReplies?: Record<PersonaKey, string>;
  }
> = {
  note: {
    chipLabel: "Save a trip idea",
    header: "Weekend trip ideas",
    user: "Save a 3-day Kyoto trip note: Day 1 Arashiyama morning walk, Day 2 Nishiki Market & tea house, Day 3 souvenir shopping.",
    badge: "Note saved",
    badgeDetail: 'Saved to "3-Day Kyoto Trip"',
    sideLabel: "Saved in Notes",
    sideTitle: "3-Day Kyoto Trip",
    sideBody:
      "Day 1: Arashiyama walk · Day 2: Nishiki Market & tea house · Day 3: Souvenirs.",
    replies: {
      casual:
        "Got it! I tucked your Kyoto itinerary neatly into Notes. Whenever you want restaurant ideas or packing tips, just ask.",
      professional:
        'Your 3-day itinerary has been saved in Notes under "3-Day Kyoto Trip" and is ready whenever you need it.',
      concise:
        "Saved to Notes: 3-Day Kyoto Trip (Arashiyama, Nishiki Market, souvenirs).",
    },
  },
  memory: {
    chipLabel: "Remember my coffee",
    header: "Personal preferences",
    user: "Remember that I don't drink dairy milk — I always go with oat milk for coffee.",
    badge: "Memory updated",
    badgeDetail: "Remembered: Prefers oat milk for coffee",
    sideLabel: "Remembered by Lumi",
    sideTitle: "Coffee Preference",
    sideBody: "Dairy-free — always prefers oat milk for coffee and recipes.",
    replies: {
      casual:
        "Noted and remembered! Next time we plan a cafe stop or coffee recipe, I will always keep it oat-milk friendly.",
      professional:
        "Saved to your personal memory. Future coffee and recipe recommendations will automatically account for oat milk.",
      concise: "Remembered: dairy-free, oat milk for coffee.",
    },
  },
  approve: {
    chipLabel: "Delete an old note",
    header: "Clean up old notes",
    user: 'Can you delete my "Old Packing Draft" note? I do not need it anymore.',
    sideLabel: "Waiting for your tap",
    sideTitle: 'Delete "Old Packing Draft"',
    sideBody:
      "Lumi pauses and waits for you to tap Approve or Reject before removing anything.",
    approvedReplies: {
      casual:
        'All done! I cleared out "Old Packing Draft" for you — nice and tidy.',
      professional:
        'Thank you for confirming. "Old Packing Draft" has been permanently deleted.',
      concise: 'Done. "Old Packing Draft" deleted.',
    },
    rejectedReplies: {
      casual:
        'No problem at all — I left "Old Packing Draft" right where it is.',
      professional:
        'Understood. Deletion was cancelled and "Old Packing Draft" remains saved.',
      concise: "Cancelled. Note kept safe.",
    },
  },
};

export function HeroDemo() {
  const [persona, setPersona] = useState<PersonaKey>("casual");
  const [scene, setScene] = useState<SceneKey>("note");
  const [decision, setDecision] = useState<ApprovalDecision>(null);

  const active = SCENES[scene];

  const handleSceneChange = (next: SceneKey) => {
    setScene(next);
    setDecision(null);
  };

  const sideLabel =
    scene === "approve" && decision
      ? decision === "approved"
        ? "Action approved"
        : "Action cancelled"
      : active.sideLabel;

  const sideBody =
    scene === "approve" && decision
      ? decision === "approved"
        ? "Removed cleanly right after you tapped Approve."
        : "Your note stayed untouched because you tapped Reject."
      : active.sideBody;

  const isWaitingApproval = scene === "approve" && decision === null;

  return (
    <div
      id="demo"
      className="mt-14 grid items-center gap-5 md:mt-16 lg:grid-cols-12"
    >
      {/* Left Floating Card: Live Speaking Style Selector */}
      <div className="order-2 space-y-4 lg:order-1 lg:col-span-3">
        <div className="rounded-3xl border border-border bg-card p-5 space-y-3.5">
          <div className="flex items-center justify-between">
            <span className="text-xs font-semibold text-muted-foreground">
              Choose Lumi&apos;s style
            </span>
            <Badge variant="lime" className="px-2 py-0.5 text-[10px]">
              Live
            </Badge>
          </div>

          <div
            className="flex flex-col gap-1.5"
            role="radiogroup"
            aria-label="Lumi speaking style"
          >
            {PERSONAS.map((item) => {
              const selected = persona === item.id;
              return (
                <button
                  key={item.id}
                  type="button"
                  role="radio"
                  aria-checked={selected}
                  onClick={() => setPersona(item.id)}
                  className={cn(
                    "flex cursor-pointer items-center justify-between rounded-2xl px-3.5 py-2.5 text-left text-xs transition-colors",
                    selected
                      ? "bg-primary font-semibold text-primary-foreground"
                      : "bg-surface font-medium text-muted-foreground hover:text-foreground"
                  )}
                >
                  <span>{item.label}</span>
                  <Check
                    className={cn(
                      "h-3.5 w-3.5 transition-opacity",
                      selected ? "opacity-100" : "opacity-0"
                    )}
                  />
                </button>
              );
            })}
          </div>

          <p className="text-xs leading-relaxed text-muted-foreground">
            Tap any tone above and watch how Lumi replies in the live preview.
          </p>
        </div>
      </div>

      {/* Centerpiece: Tactile Smartphone Mockup */}
      <div className="order-1 lg:order-2 lg:col-span-6">
        <div className="mx-auto max-w-[392px] rounded-[38px] border-[6px] border-border-strong bg-card p-3.5">
          {/* Status bar */}
          <div className="mb-3 flex items-center justify-between px-2 pt-0.5 text-[11px] font-medium text-muted-foreground">
            <span>9:41</span>
            <div
              aria-hidden="true"
              className="h-4 w-20 rounded-full border border-border bg-surface"
            />
            <div className="flex items-center gap-1.5">
              <span className="h-2 w-2 rounded-full bg-primary" />
              <span>5G</span>
            </div>
          </div>

          {/* App top header */}
          <div className="mb-3 flex items-center justify-between border-b border-border px-1 pb-3">
            <div className="flex items-center gap-2.5">
              <span className="flex h-8 w-8 items-center justify-center rounded-xl border border-border bg-surface text-muted-foreground">
                <Menu className="h-4 w-4" />
              </span>
              <div>
                <div className="text-sm font-semibold leading-tight text-foreground">
                  {active.header}
                </div>
                <div className="flex items-center gap-1.5 text-[11px] text-muted-foreground">
                  <span className="h-1.5 w-1.5 rounded-full bg-primary" />
                  <span>Ready to help</span>
                </div>
              </div>
            </div>
            <div className="flex h-8 w-8 items-center justify-center rounded-full border border-border bg-surface text-xs font-semibold text-foreground">
              R
            </div>
          </div>

          {/* Live animated messages */}
          <div className="min-h-[296px] space-y-3 px-1 py-1">
            <AnimatePresence mode="wait">
              <motion.div
                key={`${scene}-${persona}-${decision ?? "pending"}`}
                initial={{ opacity: 0, y: 8 }}
                animate={{ opacity: 1, y: 0 }}
                exit={{ opacity: 0, y: -4 }}
                transition={{ duration: 0.2, ease: "easeOut" }}
                className="space-y-3"
              >
                {/* User bubble */}
                <div className="flex justify-end">
                  <div className="max-w-[86%] rounded-2xl rounded-br-md border border-border-strong bg-card-elevated px-3.5 py-2.5 text-xs leading-relaxed text-foreground">
                    {active.user}
                  </div>
                </div>

                {/* Lumi response */}
                <div className="flex items-start gap-2">
                  <div className="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-[#14161A] bg-[#F2A65A] text-[10px] font-bold text-[#14161A]">
                    L
                  </div>

                  <div className="flex-1 space-y-2">
                    {scene === "approve" ? (
                      decision === null ? (
                        <div className="rounded-2xl border border-amber/45 bg-amber/10 p-3.5 space-y-2.5">
                          <div className="flex items-center gap-2">
                            <span className="flex h-6 w-6 items-center justify-center rounded-lg bg-amber-soft text-amber">
                              <ShieldAlert className="h-3.5 w-3.5" />
                            </span>
                            <div>
                              <div className="text-[10px] font-bold uppercase tracking-wider text-amber">
                                Approval required
                              </div>
                              <div className="text-xs font-semibold text-foreground">
                                Delete note
                              </div>
                            </div>
                          </div>
                          <p className="text-xs leading-relaxed text-foreground">
                            Permanently delete{" "}
                            <span className="font-semibold">
                              &ldquo;Old Packing Draft&rdquo;
                            </span>
                            ?
                          </p>
                          <div className="grid grid-cols-2 gap-2">
                            <Button
                              type="button"
                              variant="outline"
                              size="sm"
                              onClick={() => setDecision("rejected")}
                              className="w-full"
                            >
                              Reject
                            </Button>
                            <Button
                              type="button"
                              variant="amber"
                              size="sm"
                              onClick={() => setDecision("approved")}
                              className="w-full"
                            >
                              Approve
                            </Button>
                          </div>
                        </div>
                      ) : (
                        <>
                          {decision === "approved" && (
                            <div className="flex items-center gap-2 rounded-xl border border-border bg-surface px-3 py-1.5 text-xs">
                              <Check className="h-3.5 w-3.5 shrink-0 text-primary" />
                              <span className="font-medium text-foreground">
                                Deleted &ldquo;Old Packing Draft&rdquo;
                              </span>
                            </div>
                          )}
                          <div className="rounded-2xl rounded-tl-md border border-border bg-surface px-3.5 py-2.5 text-xs leading-relaxed text-foreground">
                            {decision === "approved"
                              ? active.approvedReplies?.[persona]
                              : active.rejectedReplies?.[persona]}
                          </div>
                          <button
                            type="button"
                            onClick={() => setDecision(null)}
                            className="inline-flex cursor-pointer items-center gap-1 text-xs font-semibold text-primary hover:underline"
                          >
                            <RotateCcw className="h-3 w-3" />
                            Replay approval card
                          </button>
                        </>
                      )
                    ) : (
                      <>
                        <div className="rounded-xl border border-border bg-surface px-3 py-2 text-xs">
                          <div className="flex items-center gap-2">
                            <Check className="h-3.5 w-3.5 shrink-0 text-primary" />
                            <span className="font-semibold text-foreground">
                              {active.badge}
                            </span>
                          </div>
                          <div className="mt-0.5 pl-5 text-[11px] text-muted-foreground">
                            {active.badgeDetail}
                          </div>
                        </div>
                        <div className="rounded-2xl rounded-tl-md border border-border bg-surface px-3.5 py-2.5 text-xs leading-relaxed text-foreground">
                          {active.replies?.[persona]}
                        </div>
                      </>
                    )}
                  </div>
                </div>
              </motion.div>
            </AnimatePresence>
          </div>

          {/* Interactive prompt chips + composer */}
          <div className="mt-3 space-y-2.5 border-t border-border pt-3">
            <div className="px-1 text-[10px] font-semibold uppercase tracking-wider text-faint">
              Try asking Lumi:
            </div>
            <div className="flex flex-wrap gap-1.5">
              {(Object.keys(SCENES) as SceneKey[]).map((key) => {
                const isActive = scene === key;
                return (
                  <button
                    key={key}
                    type="button"
                    onClick={() => handleSceneChange(key)}
                    className={cn(
                      "cursor-pointer rounded-full border px-3 py-1.5 text-xs transition-colors",
                      isActive
                        ? key === "approve"
                          ? "border-amber/50 bg-amber-soft font-semibold text-amber"
                          : "border-primary/40 bg-primary-soft font-semibold text-primary"
                        : "border-border bg-surface font-medium text-muted-foreground hover:border-border-strong hover:text-foreground"
                    )}
                  >
                    {SCENES[key].chipLabel}
                  </button>
                );
              })}
            </div>

            <div className="flex items-center justify-between rounded-full border border-border bg-surface px-4 py-2">
              <span className="text-xs text-faint">Ask Lumi anything…</span>
              <span className="flex h-7 w-7 items-center justify-center rounded-full bg-primary text-primary-foreground">
                <ArrowUp className="h-3.5 w-3.5" />
              </span>
            </div>
          </div>
        </div>
      </div>

      {/* Right Column: Official Mascot + Live Context Card */}
      <div className="order-3 flex flex-col items-center gap-4 lg:col-span-3 lg:items-stretch">
        <div className="flex w-full flex-col items-center gap-2 rounded-3xl border border-border bg-card p-5 text-center">
          <LumiCat className="h-28 w-28" />
          <div className="text-sm font-semibold text-foreground">Meet Lumi</div>
          <p className="text-xs leading-relaxed text-muted-foreground">
            Warm, quick to help, and always ready to keep your day on track.
          </p>
        </div>

        <div className="w-full space-y-2 rounded-3xl border border-border bg-card p-4">
          <div className="flex items-center justify-between text-xs">
            <span className="font-semibold text-muted-foreground">
              {sideLabel}
            </span>
            <span
              className={cn(
                "h-2 w-2 rounded-full",
                isWaitingApproval ? "bg-amber" : "bg-primary"
              )}
            />
          </div>
          <div className="space-y-1 rounded-2xl bg-surface p-3">
            <div className="text-xs font-semibold text-foreground">
              {active.sideTitle}
            </div>
            <p className="text-xs leading-relaxed text-muted-foreground">
              {sideBody}
            </p>
          </div>
        </div>
      </div>
    </div>
  );
}
