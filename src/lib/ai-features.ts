import type { Candidate, Vacancy } from "./types";
import { aiConfigured, complete, completeJson } from "./ai";

export interface ScreeningResult {
  score: number; // 0-100
  summary: string;
  strengths: string[];
  gaps: string[];
  recommendation: string; // "Sterk aanbevolen" | "Aanbevolen" | "Twijfel" | "Niet geschikt"
  source: "ai" | "heuristic";
}

function tokenize(s: string): string[] {
  return s
    .toLowerCase()
    .replace(/[^a-z0-9+#. ]/g, " ")
    .split(/\s+/)
    .filter((w) => w.length > 1);
}

function heuristicScreen(c: Candidate, v?: Vacancy | null): ScreeningResult {
  const strengths: string[] = [];
  const gaps: string[] = [];
  let score = 40;

  // Experience
  if (c.experienceYears >= 6) {
    score += 20;
    strengths.push(`${c.experienceYears} jaar relevante ervaring`);
  } else if (c.experienceYears >= 3) {
    score += 12;
    strengths.push(`${c.experienceYears} jaar ervaring`);
  } else {
    gaps.push("Beperkte ervaring");
  }

  // Rating
  score += c.rating * 4;

  // Skill match with vacancy requirements
  if (v) {
    const reqTokens = new Set(tokenize(v.requirements.join(" ") + " " + v.title));
    const skillTokens = c.skills.flatMap((s) => tokenize(s));
    const matched = c.skills.filter((s) =>
      tokenize(s).some((t) => reqTokens.has(t))
    );
    const ratio = c.skills.length ? matched.length / c.skills.length : 0;
    score += Math.round(ratio * 24);
    if (matched.length) strengths.push(`Match op: ${matched.join(", ")}`);

    const missing = v.requirements.filter((r) => {
      const rt = tokenize(r);
      return !rt.some((t) => skillTokens.includes(t));
    });
    if (missing.length) {
      gaps.push(
        `Onduidelijk of voldaan aan: ${missing.slice(0, 2).join("; ")}`
      );
    }
  } else {
    strengths.push(`Kernvaardigheden: ${c.skills.slice(0, 3).join(", ")}`);
  }

  score = Math.max(5, Math.min(98, score));

  let recommendation = "Twijfel";
  if (score >= 80) recommendation = "Sterk aanbevolen";
  else if (score >= 65) recommendation = "Aanbevolen";
  else if (score < 45) recommendation = "Niet geschikt";

  const summary = `${c.name} is ${c.experienceYears} jaar actief als ${c.role}${
    v ? ` en solliciteerde op ${v.title}` : ""
  }. Op basis van ervaring, beoordeling en vaardigheden een score van ${score}/100 (${recommendation.toLowerCase()}).`;

  return {
    score,
    summary,
    strengths: strengths.length ? strengths : ["Solide basisprofiel"],
    gaps: gaps.length ? gaps : ["Geen grote aandachtspunten gevonden"],
    recommendation,
    source: "heuristic",
  };
}

export async function screenCandidate(
  c: Candidate,
  v?: Vacancy | null
): Promise<ScreeningResult> {
  if (!aiConfigured()) return heuristicScreen(c, v);

  try {
    const vacancyBlock = v
      ? `VACATURE: ${v.title} bij ${v.client}\nVereisten:\n- ${v.requirements.join(
          "\n- "
        )}`
      : "Er is geen specifieke vacature gekoppeld; beoordeel het algemene profiel.";

    const result = await completeJson<Omit<ScreeningResult, "source">>({
      system:
        "Je bent een ervaren recruitment-consultant bij TalentFlow. Je beoordeelt cv's objectief, professioneel en in het Nederlands.",
      prompt: `Beoordeel deze kandidaat voor recruitment.\n\n${vacancyBlock}\n\nKANDIDAAT: ${c.name} — ${c.role}\nErvaring: ${c.experienceYears} jaar\nVaardigheden: ${c.skills.join(", ")}\nLocatie: ${c.location}\nCV:\n${c.cv}\n\nGeef een JSON-object met velden: score (getal 0-100), summary (2-3 zinnen), strengths (array van korte punten), gaps (array van korte punten), recommendation (één van: "Sterk aanbevolen", "Aanbevolen", "Twijfel", "Niet geschikt").`,
      maxTokens: 900,
    });
    return {
      score: Math.max(0, Math.min(100, Math.round(result.score))),
      summary: result.summary,
      strengths: result.strengths ?? [],
      gaps: result.gaps ?? [],
      recommendation: result.recommendation ?? "Twijfel",
      source: "ai",
    };
  } catch (e) {
    return heuristicScreen(c, v);
  }
}

export interface MatchResult {
  candidateId: string;
  name: string;
  role: string;
  score: number;
  reason: string;
}

export async function matchCandidates(
  v: Vacancy,
  candidates: Candidate[]
): Promise<{ results: MatchResult[]; source: "ai" | "heuristic" }> {
  const pool = candidates.filter(
    (c) => c.stage !== "rejected" && c.stage !== "hired"
  );

  if (!aiConfigured()) {
    const results = pool
      .map((c) => {
        const s = heuristicScreen(c, v);
        return {
          candidateId: c.id,
          name: c.name,
          role: c.role,
          score: s.score,
          reason: s.strengths[0] ?? "Basisprofiel",
        };
      })
      .sort((a, b) => b.score - a.score)
      .slice(0, 6);
    return { results, source: "heuristic" };
  }

  try {
    const list = pool
      .map(
        (c) =>
          `- id:${c.id} | ${c.name} (${c.role}, ${c.experienceYears}j) — vaardigheden: ${c.skills.join(
            ", "
          )}`
      )
      .join("\n");

    const parsed = await completeJson<{ results: MatchResult[] }>({
      system:
        "Je bent een AI-matching engine voor recruitment bij TalentFlow. Antwoord in het Nederlands.",
      prompt: `Rangschik de best passende kandidaten voor deze vacature.\n\nVACATURE: ${v.title} bij ${v.client} (${v.location})\nVereisten:\n- ${v.requirements.join(
        "\n- "
      )}\n\nKANDIDATEN:\n${list}\n\nGeef JSON: { "results": [ { "candidateId": "...", "name": "...", "role": "...", "score": 0-100, "reason": "korte reden" } ] }. Sorteer aflopend op score, maximaal 6 kandidaten.`,
      maxTokens: 1200,
    });
    return {
      results: (parsed.results ?? []).slice(0, 6),
      source: "ai",
    };
  } catch {
    const results = pool
      .map((c) => {
        const s = heuristicScreen(c, v);
        return {
          candidateId: c.id,
          name: c.name,
          role: c.role,
          score: s.score,
          reason: s.strengths[0] ?? "Basisprofiel",
        };
      })
      .sort((a, b) => b.score - a.score)
      .slice(0, 6);
    return { results, source: "heuristic" };
  }
}

interface EmailDraftOpts {
  kind: "uitnodiging" | "afwijzing" | "opvolging" | "aanbod" | "vrij";
  candidateName: string;
  role: string;
  vacancy?: string;
  extra?: string;
}

function emailTemplate(opts: EmailDraftOpts): { subject: string; body: string } {
  const templates: Record<string, { subject: string; body: string }> = {
      uitnodiging: {
        subject: `Uitnodiging gesprek — ${opts.role}`,
        body: `Beste ${opts.candidateName},\n\nBedankt voor je sollicitatie voor de functie van ${opts.role}${
          opts.vacancy ? ` (${opts.vacancy})` : ""
        }. We waren onder de indruk van je profiel en nodigen je graag uit voor een gesprek.\n\nKun je laten weten wanneer je beschikbaar bent?\n\nMet vriendelijke groet,\nEmely Gillabel\nTalentFlow`,
      },
      afwijzing: {
        subject: `Je sollicitatie — ${opts.role}`,
        body: `Beste ${opts.candidateName},\n\nBedankt voor je interesse in de functie van ${opts.role}. Na zorgvuldige afweging hebben we besloten met andere kandidaten verder te gaan.\n\nWe wensen je veel succes en houden je graag in gedachten voor toekomstige opportuniteiten.\n\nMet vriendelijke groet,\nEmely Gillabel\nTalentFlow`,
      },
      opvolging: {
        subject: `Opvolging sollicitatie — ${opts.role}`,
        body: `Beste ${opts.candidateName},\n\nIk wilde graag even opvolgen omtrent je sollicitatie voor ${opts.role}. We zijn nog steeds enthousiast over je profiel en houden je op de hoogte van de volgende stappen.\n\nMet vriendelijke groet,\nEmely Gillabel\nTalentFlow`,
      },
      aanbod: {
        subject: `Aanbod — ${opts.role}`,
        body: `Beste ${opts.candidateName},\n\nWe zijn verheugd je een aanbod te doen voor de functie van ${opts.role}. In bijlage vind je de details van het voorstel.\n\nWe kijken uit naar je reactie.\n\nMet vriendelijke groet,\nEmely Gillabel\nTalentFlow`,
      },
      vrij: {
        subject: `Bericht — ${opts.role}`,
        body: `Beste ${opts.candidateName},\n\n${opts.extra ?? ""}\n\nMet vriendelijke groet,\nEmely Gillabel\nTalentFlow`,
      },
    };
    return templates[opts.kind];
}

export async function draftEmail(
  opts: EmailDraftOpts
): Promise<{ subject: string; body: string; source: "ai" | "heuristic" }> {
  if (!aiConfigured()) {
    return { ...emailTemplate(opts), source: "heuristic" };
  }

  try {
    const parsed = await completeJson<{ subject: string; body: string }>({
      system:
        "Je bent recruitment-consultant Emely Gillabel bij TalentFlow. Je schrijft professionele, warme e-mails in het Nederlands. Onderteken met 'Met vriendelijke groet, Emely Gillabel — TalentFlow'.",
      prompt: `Schrijf een e-mail van het type "${opts.kind}" aan kandidaat ${opts.candidateName} voor de functie ${opts.role}${
        opts.vacancy ? ` (${opts.vacancy})` : ""
      }.${opts.extra ? `\nExtra context: ${opts.extra}` : ""}\n\nGeef JSON: { "subject": "...", "body": "..." }.`,
      maxTokens: 800,
    });
    return { subject: parsed.subject, body: parsed.body, source: "ai" };
  } catch {
    return { ...emailTemplate(opts), source: "heuristic" };
  }
}
