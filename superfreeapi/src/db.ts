import { Pool } from "pg";
import { createHash, randomBytes } from "node:crypto";

const connectionString = process.env.DATABASE_URL;
export const db = connectionString ? new Pool({ connectionString, max: 10, ssl: process.env.DATABASE_SSL === "true" ? { rejectUnauthorized: true } : undefined }) : null;

export function hashApiKey(key: string): string {
  return createHash("sha256").update(key).digest("hex");
}

export function generateApiKey(): string {
  return "sfapi_" + randomBytes(32).toString("base64url");
}

export async function findApiKey(key: string): Promise<{ id: string; label: string } | null> {
  if (!db) return null;
  const result = await db.query(
    "SELECT id, label FROM api_keys WHERE key_hash = $1 AND revoked_at IS NULL LIMIT 1",
    [hashApiKey(key)],
  );
  return result.rows[0] ?? null;
}

export async function createApiKey(label: string): Promise<{ id: string; key: string; label: string; createdAt: string }> {
  if (!db) throw new Error("DATABASE_URL is required for persistent API keys.");
  const key = generateApiKey();
  const result = await db.query(
    "INSERT INTO api_keys (key_hash, label) VALUES ($1, $2) RETURNING id, label, created_at",
    [hashApiKey(key), label],
  );
  return {
    id: result.rows[0].id,
    key,
    label: result.rows[0].label,
    createdAt: new Date(result.rows[0].created_at).toISOString(),
  };
}

export async function listApiKeys(): Promise<Array<{ id: string; label: string; createdAt: string; lastUsedAt: string | null }>> {
  if (!db) throw new Error("DATABASE_URL is required.");
  const result = await db.query(
    "SELECT id, label, created_at, last_used_at FROM api_keys WHERE revoked_at IS NULL ORDER BY created_at DESC",
  );
  return result.rows.map((row) => ({
    id: row.id,
    label: row.label,
    createdAt: new Date(row.created_at).toISOString(),
    lastUsedAt: row.last_used_at ? new Date(row.last_used_at).toISOString() : null,
  }));
}

export async function revokeApiKey(id: string): Promise<boolean> {
  if (!db) throw new Error("DATABASE_URL is required.");
  const result = await db.query(
    "UPDATE api_keys SET revoked_at = NOW() WHERE id = $1 AND revoked_at IS NULL",
    [id],
  );
  return (result.rowCount ?? 0) > 0;
}

export async function touchApiKey(id: string): Promise<void> {
  if (!db) return;
  await db.query("UPDATE api_keys SET last_used_at = NOW() WHERE id = $1", [id]);
}
