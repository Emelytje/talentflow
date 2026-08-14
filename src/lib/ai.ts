import Anthropic from "@anthropic-ai/sdk";

export const AI_MODEL = "claude-opus-5";

export function aiConfigured(): boolean {
  return Boolean(process.env.ANTHROPIC_API_KEY);
}

let client: Anthropic | null = null;
function getClient(): Anthropic {
  if (!client) client = new Anthropic();
  return client;
}

/**
 * Single-turn completion. Returns the concatenated text of the response.
 * Throws when the API is not configured — callers decide on fallback.
 */
export async function complete(opts: {
  system?: string;
  prompt: string;
  maxTokens?: number;
}): Promise<string> {
  const res = await getClient().messages.create({
    model: AI_MODEL,
    max_tokens: opts.maxTokens ?? 1500,
    system: opts.system,
    messages: [{ role: "user", content: opts.prompt }],
  });
  return res.content
    .filter((b): b is Anthropic.TextBlock => b.type === "text")
    .map((b) => b.text)
    .join("\n")
    .trim();
}

export interface ChatMessage {
  role: "user" | "assistant";
  content: string;
}

export async function chat(opts: {
  system?: string;
  messages: ChatMessage[];
  maxTokens?: number;
}): Promise<string> {
  const res = await getClient().messages.create({
    model: AI_MODEL,
    max_tokens: opts.maxTokens ?? 1500,
    system: opts.system,
    messages: opts.messages,
  });
  return res.content
    .filter((b): b is Anthropic.TextBlock => b.type === "text")
    .map((b) => b.text)
    .join("\n")
    .trim();
}

/** Ask the model for a JSON object matching a schema description. */
export async function completeJson<T>(opts: {
  system?: string;
  prompt: string;
  maxTokens?: number;
}): Promise<T> {
  const text = await complete({
    ...opts,
    system:
      (opts.system ? opts.system + "\n\n" : "") +
      "Antwoord UITSLUITEND met geldige JSON, zonder codeblokken of extra tekst.",
  });
  const cleaned = text
    .replace(/^```(?:json)?/i, "")
    .replace(/```$/i, "")
    .trim();
  const start = cleaned.indexOf("{");
  const end = cleaned.lastIndexOf("}");
  const json = start >= 0 && end >= 0 ? cleaned.slice(start, end + 1) : cleaned;
  return JSON.parse(json) as T;
}
