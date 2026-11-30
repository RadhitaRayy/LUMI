"use client";

import { motion } from "motion/react";
import {
  Check,
  Download,
  FileText,
  Globe,
  Lightbulb,
  MessageSquare,
  Play,
  ShieldCheck,
  Smartphone,
  Tablet,
  Users,
} from "lucide-react";

import { LumiCat, LumiWordmark } from "@/components/lumi-brand";
import {
  Accordion,
  AccordionContent,
  AccordionItem,
  AccordionTrigger,
} from "@/components/ui/accordion";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";

const REVEAL = {
  initial: { opacity: 0, y: 16 },
  whileInView: { opacity: 1, y: 0 },
  viewport: { once: true, margin: "-60px" },
  transition: { duration: 0.35, ease: "easeOut" as const },
};

const FAQS = [
  {
    q: "Is Lumi free to use?",
    a: "Yes. Every account starts with 500 free monthly credits that refresh on the 1st of each month — no credit card required. If you ever want unlimited conversations, you can connect your own AI key right inside Settings.",
  },
  {
    q: "What is the difference between Memory and Notes?",
    a: "Memory holds short, lasting details about you — like your nickname, dietary preferences, or favorite writing style — so Lumi naturally remembers them in every new chat. Notes are for longer lists, trip plans, and ideas that both you and Lumi can search anytime.",
  },
  {
    q: "Can Lumi delete my notes or memories without asking?",
    a: "Never. Anytime Lumi wants to remove a note or forget a memory, it pauses and shows a clear Approve / Reject card right on your screen. If you ignore it for 10 minutes, it cancels automatically.",
  },
  {
    q: "Can I customize how Lumi talks to me?",
    a: "Absolutely. Pick from Casual, Professional, Concise, or Coding presets — or write your own style instructions and nickname. You can switch styles or turn your persona off anytime.",
  },
];

export function LandingSections() {
  return (
    <>
      {/* SECTION 2: EVERYDAY STORIES ("Start with something small") */}
      <section id="everyday" className="border-t border-border py-20 md:py-24">
        <div className="mx-auto max-w-5xl px-4">
          <motion.div
            {...REVEAL}
            className="mx-auto mb-14 max-w-2xl space-y-3 text-center"
          >
            <div className="text-xs font-semibold uppercase tracking-widest text-primary">
              Start with something small
            </div>
            <h2 className="font-display text-3xl font-semibold tracking-tight sm:text-4xl">
              One calm companion for everything on your mind.
            </h2>
            <p className="text-sm leading-relaxed text-muted-foreground md:text-base">
              No need to juggle five apps just to jot down an idea, plan a trip,
              or remember the little details that make life easier.
            </p>
          </motion.div>

          <div className="grid gap-5 md:grid-cols-3">
            {/* Story 1 */}
            <motion.article
              {...REVEAL}
              className="flex flex-col justify-between gap-6 rounded-3xl border border-border bg-card p-6"
            >
              <div className="space-y-3">
                <div className="flex h-10 w-10 items-center justify-center rounded-2xl bg-primary-soft text-primary">
                  <FileText className="h-5 w-5" />
                </div>
                <h3 className="font-display text-xl font-semibold">
                  Capture ideas mid-chat
                </h3>
                <p className="text-sm leading-relaxed text-muted-foreground">
                  Have a sudden thought on the go? Mention it in chat and Lumi
                  saves it neatly into your Notes so you can find it effortlessly
                  later.
                </p>
              </div>
              <div className="space-y-2 rounded-2xl border border-border bg-surface p-3.5 text-xs">
                <div className="flex items-center justify-between gap-2">
                  <span className="font-semibold text-foreground">
                    Mom&apos;s Birthday Ideas
                  </span>
                  <Badge variant="lime" className="px-2 py-0.5 text-[10px]">
                    Saved
                  </Badge>
                </div>
                <p className="text-muted-foreground">
                  Cream knit scarf or a handmade ceramic teapot.
                </p>
              </div>
            </motion.article>

            {/* Story 2 */}
            <motion.article
              {...REVEAL}
              transition={{ duration: 0.35, delay: 0.06, ease: "easeOut" }}
              className="flex flex-col justify-between gap-6 rounded-3xl border border-border bg-card p-6"
            >
              <div className="space-y-3">
                <div className="flex h-10 w-10 items-center justify-center rounded-2xl bg-blue-soft text-blue">
                  <Lightbulb className="h-5 w-5" />
                </div>
                <h3 className="font-display text-xl font-semibold">
                  Remembered without repeating
                </h3>
                <p className="text-sm leading-relaxed text-muted-foreground">
                  Lumi remembers what to call you, your preferences, and how you
                  like answers explained — every new conversation starts warm
                  and familiar.
                </p>
              </div>
              <div className="space-y-1.5 rounded-2xl border border-border bg-surface p-3.5 text-xs">
                <div className="flex items-center gap-2 text-foreground">
                  <span className="h-1.5 w-1.5 rounded-full bg-blue" />
                  <span>Call me &ldquo;Radhit&rdquo;</span>
                </div>
                <div className="flex items-center gap-2 text-foreground">
                  <span className="h-1.5 w-1.5 rounded-full bg-blue" />
                  <span>Prefers clear bullet-point summaries</span>
                </div>
                <div className="flex items-center gap-2 text-foreground">
                  <span className="h-1.5 w-1.5 rounded-full bg-blue" />
                  <span>Always oat milk for coffee</span>
                </div>
              </div>
            </motion.article>

            {/* Story 3 */}
            <motion.article
              {...REVEAL}
              transition={{ duration: 0.35, delay: 0.12, ease: "easeOut" }}
              className="flex flex-col justify-between gap-6 rounded-3xl border border-border bg-card p-6"
            >
              <div className="space-y-3">
                <div className="flex h-10 w-10 items-center justify-center rounded-2xl bg-amber-soft text-amber">
                  <MessageSquare className="h-5 w-5" />
                </div>
                <h3 className="font-display text-xl font-semibold">
                  Draft &amp; plan in seconds
                </h3>
                <p className="text-sm leading-relaxed text-muted-foreground">
                  From polite time-off emails and dinner ideas to breaking down
                  complex topics in plain language — tailored to your tone.
                </p>
              </div>
              <div className="space-y-2 rounded-2xl border border-border bg-surface p-3.5 text-xs">
                <p className="text-muted-foreground">
                  &ldquo;Help me write a warm, polite email asking for Friday
                  off.&rdquo;
                </p>
                <div className="font-semibold text-primary">
                  Ready in seconds
                </div>
              </div>
            </motion.article>
          </div>
        </div>
      </section>

      {/* SECTION 3: TRUST & CONTROL + MULTI-DEVICE SPOTLIGHTS */}
      <section id="control" className="border-t border-border py-20 md:py-24">
        <div className="mx-auto max-w-5xl space-y-24 px-4">
          {/* Spotlight A: Always asks first */}
          <motion.div
            {...REVEAL}
            className="grid items-center gap-10 lg:grid-cols-12"
          >
            <div className="space-y-4 lg:col-span-6">
              <Badge variant="amber">
                <ShieldCheck className="h-3.5 w-3.5" />
                Always in your control
              </Badge>
              <h2 className="font-display text-3xl font-semibold leading-tight sm:text-4xl">
                For anything important, Lumi always asks first.
              </h2>
              <p className="text-base leading-relaxed text-muted-foreground">
                Lumi helps you move quickly on everyday tasks like saving notes
                or checking the time. Whenever something sensitive comes up —
                like deleting a note or forgetting a memory — Lumi pauses and
                waits for your clear tap.
              </p>
              <ul className="space-y-3 pt-2 text-sm text-foreground">
                <li className="flex items-start gap-3">
                  <span className="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-primary-soft text-primary">
                    <Check className="h-3 w-3" />
                  </span>
                  <span>
                    See exactly what Lumi wants to do before you decide.
                  </span>
                </li>
                <li className="flex items-start gap-3">
                  <span className="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-primary-soft text-primary">
                    <Check className="h-3 w-3" />
                  </span>
                  <span>
                    Unanswered requests expire automatically in 10 minutes —
                    your data stays safe.
                  </span>
                </li>
                <li className="flex items-start gap-3">
                  <span className="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-primary-soft text-primary">
                    <Check className="h-3 w-3" />
                  </span>
                  <span>
                    View, edit, or remove every memory and note whenever you
                    want.
                  </span>
                </li>
              </ul>
            </div>

            <div className="lg:col-span-6">
              <div className="space-y-5 rounded-[28px] border border-border bg-card p-6 sm:p-7">
                <div className="flex items-center gap-3.5">
                  <div className="flex h-11 w-11 items-center justify-center rounded-2xl bg-amber-soft text-amber">
                    <ShieldCheck className="h-5 w-5" />
                  </div>
                  <div>
                    <div className="text-xs font-bold uppercase tracking-wider text-amber">
                      Approval required
                    </div>
                    <div className="font-display text-xl font-semibold text-foreground">
                      Delete note
                    </div>
                  </div>
                </div>

                <div className="space-y-2 rounded-2xl border border-amber/35 bg-surface p-4">
                  <p className="text-sm leading-relaxed text-foreground">
                    Lumi wants to permanently delete{" "}
                    <strong>&ldquo;Last Month&apos;s Errands&rdquo;</strong>{" "}
                    from your saved notes.
                  </p>
                  <p className="text-xs text-muted-foreground">
                    Expires in 10 minutes · Nothing changes if you reject
                  </p>
                </div>

                <div className="grid grid-cols-2 gap-3">
                  <div className="rounded-2xl border border-border bg-surface py-3.5 text-center text-sm font-semibold text-muted-foreground">
                    Reject
                  </div>
                  <div className="rounded-2xl bg-[#F5B544] py-3.5 text-center text-sm font-semibold text-[#0E1014]">
                    Approve
                  </div>
                </div>
              </div>
            </div>
          </motion.div>

          {/* Spotlight B: Multi-device & Everyday Freedom */}
          <motion.div
            id="sync"
            {...REVEAL}
            className="grid items-center gap-10 lg:grid-cols-12"
          >
            <div className="order-2 lg:order-1 lg:col-span-6">
              <div className="space-y-4 rounded-[28px] border border-border bg-card p-6 sm:p-7">
                <div className="flex items-center justify-between">
                  <span className="text-xs font-semibold text-muted-foreground">
                    Your active devices
                  </span>
                  <Badge variant="lime" className="px-2.5 py-0.5 text-[11px]">
                    Synced live
                  </Badge>
                </div>

                <div className="space-y-2.5">
                  <div className="flex items-center justify-between rounded-2xl border border-border bg-surface p-4">
                    <div className="flex items-center gap-3">
                      <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-soft text-primary">
                        <Smartphone className="h-5 w-5" />
                      </div>
                      <div>
                        <div className="text-sm font-semibold text-foreground">
                          Samsung Galaxy A56
                        </div>
                        <div className="text-xs text-primary">
                          This device · Active now
                        </div>
                      </div>
                    </div>
                  </div>

                  <div className="flex items-center justify-between rounded-2xl border border-border bg-surface p-4">
                    <div className="flex items-center gap-3">
                      <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-soft text-blue">
                        <Tablet className="h-5 w-5" />
                      </div>
                      <div>
                        <div className="text-sm font-semibold text-foreground">
                          iPad Air
                        </div>
                        <div className="text-xs text-muted-foreground">
                          Active 4 minutes ago
                        </div>
                      </div>
                    </div>
                    <span className="rounded-xl border border-border bg-card px-3 py-1.5 text-xs font-semibold text-muted-foreground">
                      Sign out
                    </span>
                  </div>
                </div>

                <div className="space-y-2.5 rounded-2xl border border-border bg-surface p-4">
                  <div className="flex items-center justify-between text-xs">
                    <span className="text-muted-foreground">Credits used</span>
                    <span className="font-semibold text-foreground tabular-nums">
                      12.45 / 500
                    </span>
                  </div>
                  <div className="h-2 w-full overflow-hidden rounded-full bg-border">
                    <div className="h-full w-[12%] rounded-full bg-primary" />
                  </div>
                  <div className="flex items-center justify-between text-xs">
                    <span className="font-medium text-foreground">
                      487.55 credits left
                    </span>
                    <span className="text-muted-foreground">
                      Resets monthly · BYOK unlimited
                    </span>
                  </div>
                </div>
              </div>
            </div>

            <div className="order-1 space-y-4 lg:order-2 lg:col-span-6">
              <Badge variant="blue">
                <Users className="h-3.5 w-3.5" />
                Seamless everywhere
              </Badge>
              <h2 className="font-display text-3xl font-semibold leading-tight sm:text-4xl">
                Start on your phone, continue anywhere without missing a beat.
              </h2>
              <p className="text-base leading-relaxed text-muted-foreground">
                Your chats, notes, memories, and approval cards stay naturally
                in sync across every device signed in to your account. Need to
                sign out another device? One tap does it immediately.
              </p>

              <div className="grid grid-cols-2 gap-3 pt-2">
                <div className="space-y-1 rounded-2xl border border-border bg-card p-4">
                  <div className="text-sm font-semibold text-foreground">
                    Free every day
                  </div>
                  <p className="text-xs leading-relaxed text-muted-foreground">
                    Start chatting right away with zero subscriptions or ads.
                  </p>
                </div>
                <div className="space-y-1 rounded-2xl border border-border bg-card p-4">
                  <div className="flex items-center gap-1.5 text-sm font-semibold text-foreground">
                    <Globe className="h-4 w-4 text-primary" />
                    Bilingual app
                  </div>
                  <p className="text-xs leading-relaxed text-muted-foreground">
                    Follows your phone in English or Bahasa Indonesia.
                  </p>
                </div>
              </div>
            </div>
          </motion.div>
        </div>
      </section>

      {/* SECTION 4: FAQ ACCORDION (shadcn/ui) */}
      <section id="faq" className="border-t border-border py-20 md:py-24">
        <div className="mx-auto max-w-3xl px-4">
          <motion.div {...REVEAL} className="mb-10 space-y-2 text-center">
            <div className="text-xs font-semibold uppercase tracking-widest text-primary">
              Questions
            </div>
            <h2 className="font-display text-3xl font-semibold sm:text-4xl">
              Frequently asked
            </h2>
          </motion.div>

          <Accordion
            type="single"
            collapsible
            defaultValue="item-0"
            className="space-y-3"
          >
            {FAQS.map((item, idx) => (
              <AccordionItem key={item.q} value={`item-${idx}`}>
                <AccordionTrigger>{item.q}</AccordionTrigger>
                <AccordionContent>{item.a}</AccordionContent>
              </AccordionItem>
            ))}
          </Accordion>
        </div>
      </section>

      {/* SECTION 5: WARM CLOSING CTA BANNER */}
      <section id="download" className="py-12 pb-20">
        <div className="mx-auto max-w-5xl px-4">
          <motion.div
            {...REVEAL}
            className="flex flex-col items-center justify-between gap-8 rounded-[32px] border border-border bg-card p-8 sm:p-12 md:flex-row md:p-14"
          >
            <div className="max-w-xl space-y-4 text-center md:text-left">
              <Badge variant="lime">Light up your day.</Badge>
              <h2 className="font-display text-3xl font-semibold leading-tight sm:text-4xl">
                Ready for a personal assistant that makes every day feel
                lighter?
              </h2>
              <p className="text-sm leading-relaxed text-muted-foreground md:text-base">
                Get Lumi on Android, create your account in under a minute, and
                start your first conversation.
              </p>
              <div className="flex flex-wrap items-center justify-center gap-3 pt-2 md:justify-start">
                <Button asChild size="lg">
                  <a
                    href="https://github.com/RadhitaRayy/LUMI/releases"
                    target="_blank"
                    rel="noreferrer"
                  >
                    <Download className="h-4 w-4" />
                    Download for Android
                  </a>
                </Button>
                <Button asChild variant="secondary" size="lg">
                  <a href="#demo">
                    <Play className="h-4 w-4 text-muted-foreground" />
                    Try live preview
                  </a>
                </Button>
              </div>
            </div>

            <div className="shrink-0">
              <LumiCat className="h-40 w-40 sm:h-44 sm:w-44" />
            </div>
          </motion.div>
        </div>
      </section>

      {/* CLEAN CONSUMER FOOTER */}
      <footer className="border-t border-border">
        <div className="mx-auto flex max-w-5xl flex-col gap-6 px-4 py-10 sm:flex-row sm:items-center sm:justify-between">
          <div className="space-y-1.5">
            <LumiWordmark size="md" />
            <p className="text-xs text-muted-foreground">
              Light up your day. · Your personal AI companion.
            </p>
          </div>
          <div className="flex flex-wrap items-center gap-6 text-xs font-medium text-muted-foreground">
            <a
              href="#everyday"
              className="cursor-pointer transition-colors hover:text-foreground"
            >
              Everyday
            </a>
            <a
              href="#control"
              className="cursor-pointer transition-colors hover:text-foreground"
            >
              Control
            </a>
            <a
              href="#sync"
              className="cursor-pointer transition-colors hover:text-foreground"
            >
              Sync
            </a>
            <a
              href="#faq"
              className="cursor-pointer transition-colors hover:text-foreground"
            >
              FAQ
            </a>
            <a
              href="#download"
              className="cursor-pointer transition-colors hover:text-foreground"
            >
              Download
            </a>
          </div>
        </div>
      </footer>
    </>
  );
}
