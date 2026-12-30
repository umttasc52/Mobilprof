import Fastify from "fastify";
import { providers, findProviderForModel } from "./config/providers.js";

const app = Fastify({ logger: true });
const port = Number(process.env.PORT ?? 3000);
const host = process.env.HOST ?? "0.0.0.0";

app.get("/health", async () => ({ status: "ok", service: "SuperFreeAPI" }));

app.get("/v1/models", async () => ({
  object: "list",
  data: providers.flatMap((provider) =>
    provider.models.map((model) => ({
      id: model,
      object: "model",
      owned_by: provider.id,
    })),
  ),
}));

app.post<{ Body: { model?: string } }>("/v1/chat/completions", async (request, reply) => {
  const model = request.body?.model;
  if (!model) {
    return reply.code(400).send({ error: { message: "The model field is required.", type: "invalid_request_error" } });
  }

  const provider = findProviderForModel(model);
  if (!provider) {
    return reply.code(404).send({ error: { message: `Unknown model: ${model}`, type: "model_not_found" } });
  }

  const apiKey = process.env[provider.apiKeyEnv];
  if (!apiKey) {
    return reply.code(503).send({ error: { message: `Provider ${provider.id} is not configured.`, type: "provider_not_configured" } });
  }

  const upstream = await fetch(`${provider.baseUrl}/chat/completions`, {
    method: "POST",
    headers: {
      "Authorization": `Bearer ${apiKey}`,
      "Content-Type": "application/json",
    },
    body: JSON.stringify(request.body),
  });

  const body = await upstream.text();
  reply.code(upstream.status);
  const contentType = upstream.headers.get("content-type");
  if (contentType) reply.header("content-type", contentType);
  return reply.send(body);
});

try {
  await app.listen({ port, host });
} catch (error) {
  app.log.error(error);
  process.exit(1);
}
