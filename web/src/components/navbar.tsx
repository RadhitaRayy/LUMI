"use client";

import { useState } from "react";
import { Menu, Moon, Sun, X } from "lucide-react";
import { useTheme } from "next-themes";

import { LumiWordmark } from "@/components/lumi-brand";
import { Button } from "@/components/ui/button";

const NAV_LINKS = [
  { href: "#everyday", label: "Everyday" },
  { href: "#control", label: "Control" },
  { href: "#sync", label: "Sync" },
  { href: "#faq", label: "FAQ" },
];

export function Navbar() {
  const { resolvedTheme, setTheme } = useTheme();
  const [menuOpen, setMenuOpen] = useState(false);

  const toggleTheme = () => {
    setTheme(resolvedTheme === "light" ? "dark" : "light");
  };

  return (
    <header className="sticky top-0 z-40 px-4 pt-4">
      <nav
        aria-label="Primary"
        className="mx-auto flex max-w-5xl items-center justify-between gap-4 rounded-2xl border border-border bg-card/90 px-4 py-2.5 backdrop-blur-md"
      >
        <a
          href="#top"
          className="flex cursor-pointer items-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 rounded-lg"
        >
          <LumiWordmark size="md" />
        </a>

        <div className="hidden items-center gap-7 text-sm font-medium text-muted-foreground md:flex">
          {NAV_LINKS.map((item) => (
            <a
              key={item.href}
              href={item.href}
              className="cursor-pointer transition-colors hover:text-foreground"
            >
              {item.label}
            </a>
          ))}
        </div>

        <div className="flex items-center gap-2">
          <Button
            type="button"
            variant="outline"
            size="icon"
            onClick={toggleTheme}
            aria-label="Toggle color theme"
            title="Switch light or dark theme"
          >
            <Sun className="hidden h-4 w-4 dark:block" />
            <Moon className="block h-4 w-4 dark:hidden" />
          </Button>

          <Button asChild size="sm" className="hidden sm:inline-flex">
            <a href="#download">Get Lumi</a>
          </Button>

          <Button
            type="button"
            variant="outline"
            size="icon"
            className="md:hidden"
            aria-label={menuOpen ? "Close menu" : "Open menu"}
            aria-expanded={menuOpen}
            onClick={() => setMenuOpen((prev) => !prev)}
          >
            {menuOpen ? (
              <X className="h-4 w-4" />
            ) : (
              <Menu className="h-4 w-4" />
            )}
          </Button>
        </div>
      </nav>

      {menuOpen && (
        <div className="mx-auto mt-2 flex max-w-5xl flex-col gap-1 rounded-2xl border border-border bg-card p-3 md:hidden">
          {NAV_LINKS.map((item) => (
            <a
              key={item.href}
              href={item.href}
              onClick={() => setMenuOpen(false)}
              className="cursor-pointer rounded-xl px-3 py-2.5 text-sm font-medium text-muted-foreground transition-colors hover:bg-surface hover:text-foreground"
            >
              {item.label}
            </a>
          ))}
          <Button
            asChild
            size="sm"
            className="mt-1 w-full"
            onClick={() => setMenuOpen(false)}
          >
            <a href="#download">Get Lumi</a>
          </Button>
        </div>
      )}
    </header>
  );
}
