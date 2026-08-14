"use client";

import { useState, useRef, useEffect } from "react";
import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { Search, Bell, Plus, Menu, X, Leaf, ChevronDown } from "lucide-react";
import { NAV } from "./nav";

const NEW_ACTIONS = [
  { label: "Kandidaat", href: "/kandidaten?new=1" },
  { label: "Vacature", href: "/vacatures?new=1" },
  { label: "Klant", href: "/klanten?new=1" },
  { label: "Afspraak", href: "/afspraken?new=1" },
  { label: "Taak", href: "/taken?new=1" },
];

export function Topbar() {
  const router = useRouter();
  const pathname = usePathname();
  const [q, setQ] = useState("");
  const [drawer, setDrawer] = useState(false);
  const [newOpen, setNewOpen] = useState(false);
  const [notifOpen, setNotifOpen] = useState(false);
  const menuRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    setDrawer(false);
  }, [pathname]);

  useEffect(() => {
    function onClick(e: MouseEvent) {
      if (menuRef.current && !menuRef.current.contains(e.target as Node)) {
        setNewOpen(false);
        setNotifOpen(false);
      }
    }
    document.addEventListener("mousedown", onClick);
    return () => document.removeEventListener("mousedown", onClick);
  }, []);

  function submitSearch(e: React.FormEvent) {
    e.preventDefault();
    if (q.trim()) router.push(`/kandidaten?q=${encodeURIComponent(q.trim())}`);
  }

  return (
    <header className="sticky top-0 z-20 border-b border-cream-200 bg-cream-50/80 backdrop-blur">
      <div className="flex items-center gap-3 px-4 py-3 sm:px-6">
        <button
          className="rounded-lg p-2 text-forest-700 hover:bg-cream-200 lg:hidden"
          onClick={() => setDrawer(true)}
          aria-label="Menu openen"
        >
          <Menu className="h-5 w-5" />
        </button>

        <form onSubmit={submitSearch} className="relative max-w-md flex-1">
          <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-forest-400" />
          <input
            value={q}
            onChange={(e) => setQ(e.target.value)}
            placeholder="Zoek kandidaten…"
            className="input pl-9"
          />
        </form>

        <div className="ml-auto flex items-center gap-2" ref={menuRef}>
          <div className="relative">
            <button
              onClick={() => {
                setNotifOpen((v) => !v);
                setNewOpen(false);
              }}
              className="relative rounded-lg p-2.5 text-forest-700 hover:bg-cream-200"
              aria-label="Meldingen"
            >
              <Bell className="h-5 w-5" />
              <span className="absolute right-1.5 top-1.5 flex h-4 w-4 items-center justify-center rounded-full bg-copper-500 text-[10px] font-bold text-white">
                3
              </span>
            </button>
            {notifOpen && (
              <div className="absolute right-0 mt-2 w-72 rounded-2xl border border-cream-200 bg-white p-2 shadow-cardhover">
                <div className="px-2 py-1.5 text-xs font-semibold uppercase tracking-wide text-forest-500">
                  Meldingen
                </div>
                {[
                  "Nieuw cv van Laura Peeters",
                  "Interview met Kevin Van Damme morgen 10:00",
                  "TechVision reageerde op Tom Janssens",
                ].map((n) => (
                  <div
                    key={n}
                    className="rounded-lg px-2 py-2 text-sm text-forest-700 hover:bg-cream-50"
                  >
                    {n}
                  </div>
                ))}
              </div>
            )}
          </div>

          <div className="relative">
            <button
              onClick={() => {
                setNewOpen((v) => !v);
                setNotifOpen(false);
              }}
              className="btn-primary"
            >
              <Plus className="h-4 w-4" />
              <span className="hidden sm:inline">Nieuw</span>
              <ChevronDown className="hidden h-4 w-4 sm:inline" />
            </button>
            {newOpen && (
              <div className="absolute right-0 mt-2 w-44 rounded-2xl border border-cream-200 bg-white p-1.5 shadow-cardhover">
                {NEW_ACTIONS.map((a) => (
                  <Link
                    key={a.href}
                    href={a.href}
                    className="block rounded-lg px-3 py-2 text-sm font-medium text-forest-700 hover:bg-cream-50"
                  >
                    {a.label}
                  </Link>
                ))}
              </div>
            )}
          </div>
        </div>
      </div>

      {/* Mobile drawer */}
      {drawer && (
        <div className="fixed inset-0 z-40 lg:hidden">
          <div
            className="absolute inset-0 bg-forest-950/40"
            onClick={() => setDrawer(false)}
          />
          <div className="absolute inset-y-0 left-0 w-72 bg-forest-800 p-4 text-cream-100 animate-in">
            <div className="mb-4 flex items-center justify-between px-2">
              <div className="flex items-center gap-2 font-bold">
                <div className="flex h-9 w-9 items-center justify-center rounded-lg bg-copper-500">
                  <Leaf className="h-5 w-5 text-white" />
                </div>
                TalentFlow
              </div>
              <button onClick={() => setDrawer(false)} aria-label="Sluiten">
                <X className="h-5 w-5" />
              </button>
            </div>
            <nav className="space-y-1">
              {NAV.map((item) => {
                const active =
                  item.href === "/"
                    ? pathname === "/"
                    : pathname.startsWith(item.href);
                const Icon = item.icon;
                return (
                  <Link
                    key={item.href}
                    href={item.href}
                    className={`flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium ${
                      active
                        ? "bg-copper-500 text-white"
                        : "text-cream-100/80 hover:bg-forest-700"
                    }`}
                  >
                    <Icon className="h-[18px] w-[18px]" />
                    {item.label}
                  </Link>
                );
              })}
            </nav>
          </div>
        </div>
      )}
    </header>
  );
}
