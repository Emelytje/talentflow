import fs from "fs";
import path from "path";
import type { Database } from "./types";
import { createSeed } from "./seed";

const DATA_DIR = path.join(process.cwd(), ".data");
const DATA_FILE = path.join(DATA_DIR, "db.json");

// Keep a single in-memory instance per server process so hot-reload doesn't
// re-seed on every request.
const globalForDb = globalThis as unknown as { __talentflowDb?: Database };

function load(): Database {
  if (globalForDb.__talentflowDb) return globalForDb.__talentflowDb;

  let db: Database;
  try {
    if (fs.existsSync(DATA_FILE)) {
      db = JSON.parse(fs.readFileSync(DATA_FILE, "utf-8")) as Database;
    } else {
      db = createSeed();
      persist(db);
    }
  } catch {
    db = createSeed();
  }
  globalForDb.__talentflowDb = db;
  return db;
}

function persist(db: Database) {
  try {
    if (!fs.existsSync(DATA_DIR)) fs.mkdirSync(DATA_DIR, { recursive: true });
    fs.writeFileSync(DATA_FILE, JSON.stringify(db, null, 2), "utf-8");
  } catch (e) {
    // Read-only environments: keep working from memory.
    console.warn("Kon database niet wegschrijven, werk verder in geheugen.");
  }
}

export function getDb(): Database {
  return load();
}

export function saveDb(db: Database) {
  globalForDb.__talentflowDb = db;
  persist(db);
}

export function mutate<T>(fn: (db: Database) => T): T {
  const db = load();
  const result = fn(db);
  saveDb(db);
  return result;
}

export function resetDb(): Database {
  const fresh = createSeed();
  saveDb(fresh);
  return fresh;
}

export function newId(prefix: string): string {
  return `${prefix}_${Math.random().toString(36).slice(2, 8)}${Date.now()
    .toString(36)
    .slice(-4)}`;
}
