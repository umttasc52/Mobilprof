<?php
declare(strict_types=1);

// Yönetim panelinden "Hazır sağlayıcıları yükle" ile eklenen, kalıcı ücretsiz katmanı olan
// ve kota/rate-limit belgeleri doğrulanmış sağlayıcılar (Aralık 2026).
// Deneme kredili, süreli promosyonlu veya kapanmış servisler listeye alınmaz.
// Model ID'leri mümkün olduğunca canlı /v1/models uçlarıyla doğrulandı.

return [
    [
        'slug' => 'groq',
        'name' => 'Groq',
        'base_url' => 'https://api.groq.com/openai/v1',
        'priority' => 10,
        'models' => [
            ['openai/gpt-oss-120b', 'GPT-OSS 120B', 131072, 1, 1, 0, 'Ücretsiz · 10 RPM · 100 RPD · 8K TPM · 200K TPD'],
            ['openai/gpt-oss-20b', 'GPT-OSS 20B', 131072, 1, 1, 0, 'Ücretsiz · 10 RPM · 100 RPD · 8K TPM · 200K TPD'],
            ['qwen/qwen3.8-27b', 'Qwen3.8 27B', 131072, 1, 1, 1, 'Ücretsiz · 10 RPM · 100 RPD · 8K TPM · 200K TPD'],
            ['openai/gpt-oss-safeguard-20b', 'GPT-OSS Safeguard 20B', 131072, 1, 0, 0, 'Ücretsiz · 3 RPM · 100 RPD · 2K TPM'],
        ],
    ],
    [
        'slug' => 'google-ai-studio',
        'name' => 'Google AI Studio (Gemini)',
        'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai/',
        'priority' => 20,
        'models' => [
            ['gemini-3.8-flash', 'Gemini 3.8 Flash', 1048576, 1, 1, 1, 'Ücretsiz katman · proje bazlı RPM/RPD kotası'],
            ['gemini-3.6-flash', 'Gemini 3.6 Flash', 1048576, 1, 1, 1, 'Ücretsiz katman · proje bazlı RPM/RPD kotası'],
            ['gemini-3.5-flash-lite', 'Gemini 3.5 Flash-Lite', 1048576, 1, 1, 1, 'Ücretsiz katman · proje bazlı RPM/RPD kotası'],
            ['gemini-2.5-flash', 'Gemini 2.5 Flash', 1048576, 1, 1, 1, 'Ücretsiz katman · proje bazlı RPM/RPD kotası'],
            ['gemini-2.5-flash-lite', 'Gemini 2.5 Flash-Lite', 1048576, 1, 1, 1, 'Ücretsiz katman · proje bazlı RPM/RPD kotası'],
        ],
    ],
    [
        'slug' => 'openrouter',
        'name' => 'OpenRouter (:free)',
        'base_url' => 'https://openrouter.ai/api/v1',
        'priority' => 30,
        'extra_headers' => '{"HTTP-Referer":"https://mobilprof.store","X-Title":"SuperFreeAPI"}',
        'models' => [
            ['openrouter/free', 'OpenRouter Free Router', 1048576, 1, 1, 0, ':free · 20 RPM · 50 RPD (10 kredi sonrası 1000 RPD)'],
            ['google/gemma-4-31b-it:free', 'Gemma 4 31B', 262144, 1, 1, 1, ':free · 20 RPM · 50 RPD'],
            ['google/gemma-4-26b-a4b-it:free', 'Gemma 4 26B A4B', 262144, 1, 1, 1, ':free · 20 RPM · 50 RPD'],
            ['nvidia/nemotron-3.5-lightning:free', 'Nemotron 3.5 Lightning', 1000000, 1, 1, 0, ':free · 20 RPM · 50 RPD'],
            ['nvidia/nemotron-3.5-super-vl:free', 'Nemotron 3.5 Super VL', 1000000, 1, 1, 1, ':free · 20 RPM · 50 RPD'],
            ['nvidia/nemotron-3-ultra-550b-a55b:free', 'Nemotron 3 Ultra 550B', 1000000, 1, 1, 0, ':free · 20 RPM · 50 RPD'],
            ['nvidia/nemotron-3-nano-omni-30b-a3b-reasoning:free', 'Nemotron 3 Nano Omni', 256000, 1, 1, 1, ':free · 20 RPM · 50 RPD'],
            ['z-ai/glm-5.3:free', 'GLM-5.3', 1048576, 1, 1, 0, ':free · 20 RPM · 50 RPD'],
            ['prime-intellect/intellect-4:free', 'Prime Intellect 4', 1048576, 1, 1, 0, ':free · 20 RPM · 50 RPD'],
            ['liquid/lfm-3-1.7b:free', 'Liquid LFM 3 1.7B', 262144, 1, 1, 0, ':free · 20 RPM · 50 RPD'],
            ['particle-ai/particle-1:free', 'Particle 1', 1048576, 1, 1, 0, ':free · 20 RPM · 50 RPD'],
            ['scaledown/toolcall:free', 'ScaleDown Toolcall', 1000000, 1, 1, 0, ':free · 20 RPM · 50 RPD'],
        ],
    ],
    [
        'slug' => 'kilo-code',
        'name' => 'Kilo Code Gateway',
        'base_url' => 'https://api.kilo.ai/api/gateway',
        'priority' => 35,
        'models' => [
            ['kilo-auto/free', 'Kilo Auto Free', 262144, 1, 1, 0, 'Kartsız/anahtarsız · 200 istek/saat'],
            ['openrouter/free', 'Kilo OpenRouter Free', 262144, 1, 1, 0, 'Kartsız/anahtarsız · 200 istek/saat'],
            ['nvidia/nemotron-3.5-lightning:free', 'Nemotron 3.5 Lightning', 1000000, 1, 1, 0, 'Kartsız/anahtarsız · 200 istek/saat'],
            ['nvidia/nemotron-3.5-super-vl:free', 'Nemotron 3.5 Super VL', 1000000, 1, 1, 1, 'Kartsız/anahtarsız · 200 istek/saat'],
        ],
    ],
    [
        'slug' => 'cloudflare',
        'name' => 'Cloudflare Workers AI',
        'base_url' => 'https://api.cloudflare.com/client/v4/accounts/ACCOUNT_ID/ai/v1',
        'priority' => 40,
        'models' => [
            ['@cf/openai/gpt-oss-120b', 'GPT-OSS 120B', 131072, 1, 1, 0, '10.000 Neurons/gün · ACCOUNT_ID düzenlenmeli'],
            ['@cf/meta/llama-3.3-70b-instruct-fp8-fast', 'Llama 3.3 70B', 24576, 1, 1, 0, '10.000 Neurons/gün · ACCOUNT_ID düzenlenmeli'],
            ['@cf/google/gemma-4-26b-a4b-it', 'Gemma 4 26B', 262144, 1, 1, 1, '10.000 Neurons/gün · ACCOUNT_ID düzenlenmeli'],
            ['@cf/zai-org/glm-4.7-flash', 'GLM-4.7 Flash', 131072, 1, 1, 0, '10.000 Neurons/gün · ACCOUNT_ID düzenlenmeli'],
        ],
    ],
    [
        'slug' => 'ovhcloud',
        'name' => 'OVHcloud AI Endpoints',
        'base_url' => 'https://oai.endpoints.kepler.ai.cloud.ovh.net/v1',
        'priority' => 50,
        'models' => [
            ['gpt-oss-120b', 'GPT-OSS 120B', 131072, 1, 1, 0, 'Anonim ücretsiz · 2 RPM/IP/model'],
            ['gpt-oss-20b', 'GPT-OSS 20B', 131072, 1, 1, 0, 'Anonim ücretsiz · 2 RPM/IP/model'],
            ['Qwen3.8-27B', 'Qwen3.8 27B', 262144, 1, 1, 1, 'Anonim ücretsiz · 2 RPM/IP/model'],
            ['Meta-Llama-3_3-70B-Instruct', 'Llama 3.3 70B', 131072, 1, 1, 0, 'Anonim ücretsiz · 2 RPM/IP/model'],
            ['Mistral-Small-3.2-24B-Instruct-2506', 'Mistral Small 3.2', 131072, 1, 1, 1, 'Anonim ücretsiz · 2 RPM/IP/model'],
        ],
    ],
    [
        'slug' => 'clod',
        'name' => 'CLōD',
        'base_url' => 'https://api.clod.io/v1',
        'priority' => 60,
        'models' => [
            ['clod/gemma-4-31b-it', 'Gemma 4 31B', 262144, 1, 1, 1, 'Kartsız · 50 RPD · 200K TPD (paylaşımlı)'],
            ['clod/qwen3p5-9b', 'Qwen3.5 9B', 262144, 1, 1, 1, 'Kartsız · 50 RPD · 200K TPD (paylaşımlı)'],
            ['clod/trinity-mini', 'Trinity Mini', 131072, 1, 1, 0, 'Kartsız · 50 RPD · 200K TPD (paylaşımlı)'],
        ],
    ],
    [
        'slug' => 'vaaya',
        'name' => 'Vaaya',
        'base_url' => 'https://vaaya.ai/api/llm/v1',
        'priority' => 70,
        'models' => [
            ['openai/gpt-oss-120b:free', 'GPT-OSS 120B', 131072, 1, 1, 0, 'Kartsız · 30 RPM · 200K TPD'],
            ['deepseek/deepseek-v4.1-flash:free', 'DeepSeek V4.1 Flash', 1000000, 1, 1, 0, 'Kartsız · 30 RPM · 200K TPD'],
            ['google/gemma-4-26b-a4b-it:free', 'Gemma 4 26B', 262144, 1, 1, 1, 'Kartsız · 30 RPM · 200K TPD'],
            ['openai/gpt-oss-20b:free', 'GPT-OSS 20B', 131072, 1, 1, 0, 'Kartsız · 30 RPM · 200K TPD'],
        ],
    ],
    [
        'slug' => 'flopmesh',
        'name' => 'FLOPMesh',
        'base_url' => 'https://api.flopmesh.com/v1',
        'priority' => 80,
        'models' => [
            ['qwen/qwen3-14b', 'Qwen3 14B', 40960, 1, 1, 0, 'Kartsız · 30 RPM · 4 eşzamanlı'],
            ['qwen/qwen3-32b-fp8', 'Qwen3 32B FP8', 16384, 1, 1, 0, 'Kartsız · 30 RPM · 4 eşzamanlı'],
            ['qwen/qwen3-4b', 'Qwen3 4B', 40960, 1, 1, 0, 'Kartsız · 30 RPM · 4 eşzamanlı'],
        ],
    ],
    [
        'slug' => 'modelscope',
        'name' => 'ModelScope',
        'base_url' => 'https://api-inference.modelscope.cn/v1',
        'priority' => 90,
        'models' => [
            ['Qwen/Qwen3.5-35B-A3B', 'Qwen3.5 35B A3B', 262144, 1, 1, 0, '2.000 RPD toplam · model başına ≤500 RPD'],
            ['Qwen/Qwen3.5-27B', 'Qwen3.5 27B', 262144, 1, 1, 0, '2.000 RPD toplam · model başına ≤500 RPD'],
        ],
    ],
    [
        'slug' => 'cohere',
        'name' => 'Cohere (Trial)',
        'base_url' => 'https://api.cohere.ai/compatibility/v1',
        'priority' => 100,
        'models' => [
            ['command-a-03-2025', 'Command A', 256000, 1, 1, 0, 'Trial · 1.000 çağrı/ay · 20 RPM · ticari olmayan'],
            ['command-r7b-12-2024', 'Command R7B', 128000, 1, 1, 0, 'Trial · 1.000 çağrı/ay · 20 RPM · ticari olmayan'],
        ],
    ],
    [
        'slug' => 'mistral',
        'name' => 'Mistral (Experiment)',
        'base_url' => 'https://api.mistral.ai/v1',
        'priority' => 110,
        'models' => [
            ['mistral-small-latest', 'Mistral Small', 32768, 1, 1, 0, 'Experiment (ücretsiz) · ~1 RPS · değerlendirme amaçlı'],
            ['open-mistral-nemo', 'Mistral Nemo', 131072, 1, 1, 0, 'Experiment (ücretsiz) · ~1 RPS · değerlendirme amaçlı'],
            ['codestral-latest', 'Codestral', 32768, 1, 1, 0, 'Experiment (ücretsiz) · ~1 RPS · değerlendirme amaçlı'],
        ],
    ],
    [
        'slug' => 'axforge',
        'name' => 'AxForge',
        'base_url' => 'https://api.axforge.ai/v1',
        'priority' => 120,
        'models' => [
            ['qwen3.8-27b', 'Qwen3.8 27B', 262144, 1, 1, 1, '3M token / 30 gün (kart doğrulaması, ücret yok)'],
            ['qwen3.8-flash-next', 'Qwen3.8 Flash Next', 500000, 1, 1, 1, '3M token / 30 gün (kart doğrulaması, ücret yok)'],
            ['glm-5.3-flash', 'GLM-5.3 Flash', 500000, 1, 1, 1, '3M token / 30 gün (kart doğrulaması, ücret yok)'],
        ],
    ],
    [
        'slug' => 'gonka',
        'name' => 'Gonka Broker',
        'base_url' => 'https://proxy.gonkabroker.com/v1',
        'priority' => 130,
        'models' => [
            ['MiniMaxAI/MiniMax-M2.7', 'MiniMax M2.7', 200000, 1, 1, 0, 'Kartsız · ~1M token/ay (telefon doğrulama)'],
            ['deepseek-ai/DeepSeek-V4-Flash-0731', 'DeepSeek V4 Flash', 400000, 1, 1, 0, 'Kartsız · ~1M token/ay (telefon doğrulama)'],
            ['zai-org/GLM-5.3-Flash', 'GLM-5.3 Flash', 400000, 1, 1, 0, 'Kartsız · ~1M token/ay (telefon doğrulama)'],
        ],
    ],
    [
        'slug' => 'runcrate',
        'name' => 'Runcrate',
        'base_url' => 'https://api.runcrate.ai/v1',
        'priority' => 140,
        'models' => [
            ['deepseek-ai/DeepSeek-V4.1-Flash', 'DeepSeek V4.1 Flash', 1000000, 1, 1, 1, 'GitHub girişi · haftalık paylaşımlı kota'],
            ['zai-org/GLM-5.3-Flash', 'GLM-5.3 Flash', 1000000, 1, 1, 1, 'GitHub girişi · haftalık paylaşımlı kota'],
            ['Qwen/Qwen3.8-Flash', 'Qwen3.8 Flash', 1000000, 1, 1, 0, 'GitHub girişi · haftalık paylaşımlı kota'],
            ['openai/gpt-oss-120b', 'GPT-OSS 120B', 131072, 1, 1, 0, 'GitHub girişi · haftalık paylaşımlı kota'],
        ],
    ],
    [
        'slug' => 'dl-new',
        'name' => 'dl.new',
        'base_url' => 'https://api.dl.new/v1',
        'priority' => 150,
        'models' => [
            ['deepseek/deepseek-v4.1-flash-1214', 'DeepSeek V4.1 Flash 1214', 1000000, 1, 1, 0, 'GitHub girişi · 10M token/hafta'],
        ],
    ],
    [
        'slug' => 'z-ai',
        'name' => 'Z AI (Zhipu)',
        'base_url' => 'https://open.bigmodel.cn/api/paas/v4',
        'priority' => 160,
        'models' => [
            ['GLM-4.7-Flash', 'GLM-4.7 Flash', 200000, 1, 1, 0, 'Kalıcı ücretsiz · 1 eşzamanlı istek'],
            ['GLM-4.6V-Flash', 'GLM-4.6V Flash', 128000, 1, 1, 1, 'Kalıcı ücretsiz · 1 eşzamanlı istek'],
        ],
    ],
    [
        'slug' => 'aion-labs',
        'name' => 'Aion Labs',
        'base_url' => 'https://api.aionlabs.ai/v1',
        'priority' => 170,
        'models' => [
            ['aion-labs/aion-2.0', 'Aion 2.0', 128000, 1, 1, 0, '15 RPM · 20K token/gün (kart doğrulama, ücret yok)'],
            ['aion-labs/aion-3.0', 'Aion 3.0', 128000, 1, 1, 0, '15 RPM · 20K token/gün (kart doğrulama, ücret yok)'],
        ],
    ],
    [
        'slug' => 'inpherio',
        'name' => 'Inpherio',
        'base_url' => 'https://inpherio.co.uk/v1',
        'priority' => 180,
        'models' => [
            ['gemma4:e4b', 'Gemma 4 E4B', 131072, 1, 0, 1, '2FA · 15 istek/saat · 25 RPD (paylaşımlı)'],
            ['qwen3.5:2b', 'Qwen3.5 2B', 262144, 1, 0, 1, '2FA · 8 istek/saat · 25 RPD (paylaşımlı)'],
        ],
    ],
    [
        'slug' => 'derouter',
        'name' => 'deRouter',
        'base_url' => 'https://api.derouter.app/v1',
        'priority' => 190,
        'models' => [
            ['coder3101/gemma-4-31B-it-heretic-TEE', 'Gemma 4 31B TEE', 131072, 1, 0, 1, 'Anahtarsız · 6 RPM · 10 RPD/IP (paylaşımlı)'],
        ],
    ],
];
