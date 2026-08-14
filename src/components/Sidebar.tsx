"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { Leaf, Heart, ChevronDown } from "lucide-react";
import { Avatar } from "./Avatar";
import { NAV } from "./nav";

export function Sidebar() {
  const pathname = usePathname();

  return (
    <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col bg-forest-800 text-cream-100 lg:flex">
      {/* Logo */}
      <div className="flex items-center gap-3 px-6 py-6">
        <div className="flex h-11 w-11 items-center justify-center rounded-xl bg-copper-500/90">
          <Leaf className="h-6 w-6 text-white" />
        </div>
        <div className="leading-tight">
          <div className="text-lg font-bold tracking-tight">
            Talent<span className="text-copper-300">Flow</span>
          </div>
          <div className="text-[10px] font-medium uppercase tracking-[0.2em] text-cream-100/60">
            CRM Portaal
          </div>
        </div>
      </div>

      {/* Nav */}
      <nav className="flex-1 space-y-1 overflow-y-auto px-3 py-2">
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
              className={`group flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium transition ${
                active
                  ? "bg-copper-500 text-white shadow-sm"
                  : "text-cream-100/80 hover:bg-forest-700/70 hover:text-white"
              }`}
            >
              <Icon className="h-[18px] w-[18px]" />
              <span className="flex-1">{item.label}</span>
              {item.badge && (
                <span
                  className={`rounded-md px-1.5 py-0.5 text-[10px] font-bold ${
                    active
                      ? "bg-white/25 text-white"
                      : "bg-copper-500/25 text-copper-200"
                  }`}
                >
                  {item.badge}
                </span>
              )}
            </Link>
          );
        })}
      </nav>

      {/* User */}
      <div className="mx-3 mb-2 flex items-center gap-3 rounded-xl bg-forest-700/50 px-3 py-2.5">
        <Avatar name="Emely Gillabel" color="#8b5e3c" size={36} />
        <div className="min-w-0 flex-1 leading-tight">
          <div className="truncate text-sm font-semibold text-white">
            Emely Gillabel
          </div>
          <div className="text-[11px] text-cream-100/60">Administrator</div>
        </div>
        <ChevronDown className="h-4 w-4 text-cream-100/50" />
      </div>

      {/* Tagline */}
      <div className="border-t border-forest-700/60 px-6 py-4">
        <div className="flex items-center gap-2 text-copper-300">
          <Leaf className="h-4 w-4" />
        </div>
        <p className="mt-1 text-sm font-semibold leading-snug text-cream-100">
          De juiste mensen.
          <br />
          De juiste match.
        </p>
        <p className="mt-2 flex items-center gap-1.5 text-[11px] text-cream-100/50">
          <Heart className="h-3 w-3 text-copper-400" /> MyEm IT Dreams
        </p>
      </div>
    </aside>
  );
}
