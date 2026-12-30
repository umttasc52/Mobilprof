import Fastify from "fastify";
import { providers, getConfiguredRoutes } from "./config/providers.js";

const app = Fastify({ logger: true, bodyLimit: 2 * 1024 * 1024 });
const port = Number(process.env.PORT ?? 3000);
const host = process.env.HOST ?? "0.0.0.0";
const clientKeys = (process.env.SUPERFREEAPI_API_KEYS ?? "")
  .split(",")
  .map((key) => key.trim())
  .filter(Boolean);

type Usage = { requests: number; failures: number; lastStatus?: number; cooldownUntil?: number };
const usage = new Map<string, Usage>();

function record(providerId: string, status: number, failed: boolean): void {
  const current = usage.get(providerId) ?? { requests: 0, failures: 0 };
  current.requests += 1;
  if (failed) current.failures += 1;
  current.lastStatus = status;
  usage.set(providerId, current);
}

function isAuthorized(header: string | undefined): boolean {
  if (clientKeys.length === 0) return process.env.NODE_ENV !== "production";
  const supplied = header?.startsWith("Bearer ") ? header.slice(7).trim() : "";
  return clientKeys.some((key) => key.length === supplied.length &&
    key.split("").reduce((match, char, index) => match && char === supplied[index], true));
}

app.addHook("preHandler", async (request, reply) => {
  if (request.url === "/health") return;
  if (!isAuthorized(request.headers.authorization)) {
    return reply.code(401).send({
      error: { message: "Missing or invalid SuperFreeAPI key.", type: "authentication_error" },
    });
  }
});

app.get("/health", async () => ({ status: "ok", service: "SuperFreeAPI" }));

app.get("/v1/models", async () => ({
  object: "list",
  data: [
    { id: "auto", object: "model", owned_by: "superfreeapi" },
    ...providers.flatMap((provider) => provider.models.map((model) => ({
      id: model, object: "model", owned_by: provider.id,
    }))),
  ],
}));

app.get("/v1/providers/status", async () => ({
  data: providers.map((provider) => {
    const stats = usage.get(provider.id) ?? { requests: 0, failures: 0 };
    return {
      id: provider.id,
      name: provider.name,
      configured: Boolean(process.env[provider.apiKeyEnv]),
      models: provider.models,
      requests: stats.requests,
      failures: stats.failures,
      last_status: stats.lastStatus ?? null,
      cooldown_until: stats.cooldownUntil ?? null,
    };
  }),
}));

app.post<{ Body: { model?: string; stream?: boolean } }>(
  "/v1/chat/completions",
  async (request, reply) => {
    const requestedModel = request.body?.model;
    if (!requestedModel) {
      return reply.code(400).send({ error: { message: "The model field is required.", type: "invalid_request_error" } });
    }
    if (request.body.stream) {
      return reply.code(400).send({ error: { message: "Streaming is not supported yet.", type: "unsupported_feature" } });
    }

    const routes = getConfiguredRoutes(requestedModel)
      .filter(({ provider }) => Boolean(process.env[provider.apiKeyEnv]));
    if (routes.length === 0) {
      return reply.code(404).send({
        error: { message: requestedModel === "auto" ? "No configured providers are available for auto routing." : `Unknown or unconfigured model: ${requestedModel}`, type: "model_not_found" },
      });
    }

    const errors: string[] = [];
    for (const route of routes) {
      const stats = usage.get(route.provider.id);
      if (stats?.cooldownUntil && stats.cooldownUntil > Date.now()) continue;

      const apiKey = process.env[route.provider.apiKeyEnv];
      if (!apiKey) continue;

      try {
        const upstream = await fetch(`${route.provider.baseUrl}/chat/completions`, {
          method: "POST",
          headers: { Authorization: `Bearer ${apiKey}`, "Content-Type": "application/json" },
          body: JSON.stringify({ ...request.body, model: route.upstreamModel }),
          signal: AbortSignal.timeout(90_000),
        });

        const body = await upstream.text();
        const failed = upstream.status === 429 || upstream.status >= 500;
        record(route.provider.id, upstream.status, failed);

        if (failed) {
          const retryAfter = Number(upstream.headers.get("retry-after") ?? "30");
          const current = usage.get(route.provider.id)!;
          current.cooldownUntil = Date.now() + Math.min(Math.max(retryAfter, 5), 300) * 1000;
          errors.push(`${route.provider.id}: HTTP ${upstream.status}`);
          continue;
        }

        reply.code(upstream.status);
        const contentType = upstream.headers.get("content-type");
        if (contentType) reply.header("content-type", contentType);
        reply.header("x-superfreeapi-provider", route.provider.id);
        return reply.send(body);
      } catch (error) {
        record(route.provider.id, 0, true);
        errors.push(`${route.provider.id}: ${error instanceof Error ? error.message : "upstream error"}`);
      }
    }

    return reply.code(503).send({
      error: {
        message: "All available routes failed or are cooling down.",
        type: "upstream_unavailable",
        details: errors,
      },
    });
  },
);

try {
  await app.listen({ port, host });
} catch (error) {
  app.log.error(error);
  process.exit(1);
}
