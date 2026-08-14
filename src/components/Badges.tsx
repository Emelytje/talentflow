import type { Stage, Priority } from "@/lib/types";
import { STAGES } from "@/lib/types";
import { Sparkles } from "lucide-react";

const stageStyles: Record<Stage, string> = {
  applied: "bg-blue-50 text-blue-700",
  screening: "bg-amber-50 text-amber-700",
  interview: "bg-violet-50 text-violet-700",
  offer: "bg-copper-100 text-copper-700",
  hired: "bg-forest-100 text-forest-700",
  rejected: "bg-rose-50 text-rose-600",
};

export function StageBadge({ stage }: { stage: Stage }) {
  const label = STAGES.find((s) => s.key === stage)?.label ?? stage;
  return <span className={`chip ${stageStyles[stage]}`}>{label}</span>;
}

export function StatusBadge({ status }: { status: string }) {
  const map: Record<string, string> = {
    Actief: "bg-forest-100 text-forest-700",
    "On hold": "bg-amber-50 text-amber-700",
    Gesloten: "bg-cream-200 text-forest-600",
    Prospect: "bg-copper-100 text-copper-700",
    Inactief: "bg-cream-200 text-forest-500",
  };
  return (
    <span className={`chip ${map[status] ?? "bg-cream-200 text-forest-600"}`}>
      <span className="h-1.5 w-1.5 rounded-full bg-current opacity-70" />
      {status}
    </span>
  );
}

const priorityStyles: Record<Priority, string> = {
  Hoog: "bg-rose-50 text-rose-600",
  Middel: "bg-amber-50 text-amber-700",
  Laag: "bg-forest-100 text-forest-600",
};

export function PriorityBadge({ priority }: { priority: Priority }) {
  return <span className={`chip ${priorityStyles[priority]}`}>{priority}</span>;
}

export function AiChip({ label = "AI" }: { label?: string }) {
  return (
    <span className="chip bg-gradient-to-r from-forest-600 to-copper-500 text-white">
      <Sparkles className="h-3 w-3" />
      {label}
    </span>
  );
}

export function ScorePill({ score }: { score: number }) {
  const color =
    score >= 80
      ? "bg-forest-100 text-forest-700"
      : score >= 60
        ? "bg-amber-50 text-amber-700"
        : "bg-rose-50 text-rose-600";
  return (
    <span className={`chip ${color} font-semibold`}>
      <Sparkles className="h-3 w-3" />
      {score}
    </span>
  );
}
