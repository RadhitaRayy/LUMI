import { Download, Play } from "lucide-react";

import { HeroDemo } from "@/components/hero-demo";
import { LandingSections } from "@/components/landing-sections";
import { Navbar } from "@/components/navbar";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";

export default function HomePage() {
  return (
    <div id="top" className="min-h-screen bg-background text-foreground">
      <Navbar />

      <main>
        {/* HERO SECTION */}
        <section className="mx-auto max-w-5xl px-4 pt-16 pb-20 md:pt-24 md:pb-28">
          <div className="mx-auto max-w-3xl space-y-6 text-center">
            <Badge variant="outline" className="px-3.5 py-1.5">
              <span className="h-2 w-2 rounded-full bg-primary" />
              Light up your day. · Available for Android
            </Badge>

            <h1 className="font-display text-4xl font-semibold leading-[1.05] tracking-tight sm:text-5xl md:text-[64px]">
              A personal assistant that truly knows you.
            </h1>

            <p className="mx-auto max-w-xl text-base leading-relaxed text-muted-foreground md:text-lg">
              Chat naturally, capture ideas on the go, and let Lumi remember
              what matters — warm, organized, and always under your control.
            </p>

            <div className="flex flex-wrap items-center justify-center gap-3 pt-2">
              <Button asChild size="lg">
                <a href="#download">
                  <Download className="h-4 w-4" />
                  Download for Android
                </a>
              </Button>
              <Button asChild variant="outline" size="lg">
                <a href="#demo">
                  <Play className="h-4 w-4 text-muted-foreground" />
                  Try it live below
                </a>
              </Button>
            </div>

            <p className="text-xs text-faint">
              Free every day · No ads · Built for English &amp; Bahasa Indonesia
            </p>
          </div>

          <HeroDemo />
        </section>

        <LandingSections />
      </main>
    </div>
  );
}
