import {
  LayoutDashboard,
  Users,
  Briefcase,
  Building2,
  CalendarCheck,
  CheckSquare,
  Mail,
  BarChart3,
  Sparkles,
  Settings,
  type LucideIcon,
} from "lucide-react";

export interface NavItem {
  href: string;
  label: string;
  icon: LucideIcon;
  badge?: string;
}

export const NAV: NavItem[] = [
  { href: "/", label: "Dashboard", icon: LayoutDashboard },
  { href: "/kandidaten", label: "Kandidaten", icon: Users },
  { href: "/vacatures", label: "Vacatures", icon: Briefcase },
  { href: "/klanten", label: "Klanten", icon: Building2 },
  { href: "/afspraken", label: "Afspraken", icon: CalendarCheck },
  { href: "/taken", label: "Taken", icon: CheckSquare },
  { href: "/emails", label: "E-mails", icon: Mail },
  { href: "/rapporten", label: "Rapporten", icon: BarChart3 },
  { href: "/ai-assistant", label: "AI Assistant", icon: Sparkles, badge: "AI" },
  { href: "/instellingen", label: "Instellingen", icon: Settings },
];
