export interface ProviderConfig {
  id: string;
  name: string;
  baseUrl: string;
  apiKeyEnv: string;
  models: string[];
}

export const providers: ProviderConfig[] = [
  {
    id: "groq",
    name: "Groq",
    baseUrl: "https://api.groq.com/openai/v1",
    apiKeyEnv: "GROQ_API_KEY",
    models: ["llama-3.3-70b-versatile"],
  },
  {
    id: "cerebras",
    name: "Cerebras",
    baseUrl: "https://api.cerebras.ai/v1",
    apiKeyEnv: "CEREBRAS_API_KEY",
    models: ["llama3.1-8b", "llama-3.3-70b"],
  },
  {
    id: "openrouter",
    name: "OpenRouter",
    baseUrl: "https://openrouter.ai/api/v1",
    apiKeyEnv: "OPENROUTER_API_KEY",
    models: [],
  },
];

export function findProviderForModel(model: string): ProviderConfig | undefined {
  return providers.find((provider) => provider.models.includes(model));
}

export function getConfiguredRoutes(model: string): Array<{ provider: ProviderConfig; upstreamModel: string }> {
  if (model === "auto") {
    return providers
      .filter((provider) => Boolean(process.env[provider.apiKeyEnv]) && provider.models.length > 0)
      .flatMap((provider) => provider.models.map((upstreamModel) => ({ provider, upstreamModel })));
  }

  const provider = findProviderForModel(model);
  if (provider) return [{ provider, upstreamModel: model }];

  // OpenRouter model IDs are provider/model strings and can be routed directly.
  if (model.includes("/")) {
    const openrouter = providers.find((item) => item.id === "openrouter");
    if (openrouter) return [{ provider: openrouter, upstreamModel: model }];
  }

  return [];
}
