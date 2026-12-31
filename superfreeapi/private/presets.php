<?php
declare(strict_types=1);

// Yönetim panelinden "Hazır paketi güncelle" ile eklenen KALICI ve SAYISAL GÜNLÜK
// ücretsiz limiti resmi belgelerle doğrulanmış sağlayıcılar (31 Aralık 2026).
// Aylık/haftalık kota, deneme kredisi, kart doğrulaması veya belirsiz "ücretsiz"
// iddiası olan servisler bilinçli olarak listede değildir.
// Model ID'leri mümkün olduğunca canlı /v1/models ve resmi tablolarla doğrulandı.

return [
    [
        'slug' => 'groq',
        'name' => 'Groq',
        'base_url' => 'https://api.groq.com/openai/v1',
        'priority' => 10,
        'models' => [
            ['openai/gpt-oss-120b', 'GPT-OSS 120B', 131072, 1, 1, 0, 'Ücretsiz · 10 RPM · 100 RPD · 8K TPM · 200K TPD (kartsız)'],
            ['openai/gpt-oss-20b', 'GPT-OSS 20B', 131072, 1, 1, 0, 'Ücretsiz · 10 RPM · 100 RPD · 8K TPM · 200K TPD (kartsız)'],
            ['qwen/qwen3.8-27b', 'Qwen3.8 27B', 131072, 1, 1, 1, 'Ücretsiz · 10 RPM · 100 RPD · 8K TPM · 200K TPD (kartsız)'],
            ['openai/gpt-oss-safeguard-20b', 'GPT-OSS Safeguard 20B', 131072, 1, 0, 0, 'Ücretsiz · 3 RPM · 100 RPD · 2K TPM'],
        ],
    ],
    [
        'slug' => 'google-ai-studio',
        'name' => 'Google AI Studio (Gemini)',
        'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai/',
        'priority' => 20,
        'models' => [
            ['gemini-3.8-flash', 'Gemini 3.8 Flash', 1048576, 1, 1, 1, 'Ücretsiz katman · resmi RPD tablosu (kartsız)'],
            ['gemini-3.6-flash', 'Gemini 3.6 Flash', 1048576, 1, 1, 1, 'Ücretsiz katman · resmi RPD tablosu (kartsız)'],
            ['gemini-3.5-flash-lite', 'Gemini 3.5 Flash-Lite', 1048576, 1, 1, 1, 'Ücretsiz katman · resmi RPD tablosu (kartsız)'],
            ['gemini-2.5-flash', 'Gemini 2.5 Flash', 1048576, 1, 1, 1, 'Ücretsiz katman · resmi RPD tablosu (kartsız)'],
            ['gemini-2.5-flash-lite', 'Gemini 2.5 Flash-Lite', 1048576, 1, 1, 1, 'Ücretsiz katman · resmi RPD tablosu (kartsız)'],
        ],
    ],
    [
        'slug' => 'openrouter',
        'name' => 'OpenRouter (:free)',
        'base_url' => 'https://openrouter.ai/api/v1',
        'priority' => 30,
        'extra_headers' => '{"HTTP-Referer":"https://mobilprof.store","X-Title":"SuperFreeAPI"}',
        'models' => [
            ['openrouter/free', 'OpenRouter Free Router', 1048576, 1, 1, 0, ':free · 20 RPM · 50 RPD (10 kredi sonrası 1.000 RPD)'],
            ['google/gemma-4-26b-a4b-it:free', 'Gemma 4 26B A4B', 262144, 1, 1, 1, ':free · 20 RPM · 50 RPD'],
            ['google/gemma-4-31b-it:free', 'Gemma 4 31B', 262144, 1, 1, 1, ':free · 20 RPM · 50 RPD'],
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
        'slug' => 'clod',
        'name' => 'CLōD',
        'base_url' => 'https://api.clod.io/v1',
        'priority' => 40,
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
        'priority' => 50,
        'models' => [
            ['openai/gpt-oss-120b:free', 'GPT-OSS 120B', 131072, 1, 1, 0, 'Kartsız · 30 RPM · 200K TPD (GitHub ≥90 gün)'],
            ['deepseek/deepseek-v4.1-flash:free', 'DeepSeek V4.1 Flash', 1000000, 1, 1, 0, 'Kartsız · 30 RPM · 200K TPD (GitHub ≥90 gün)'],
            ['google/gemma-4-26b-a4b-it:free', 'Gemma 4 26B', 262144, 1, 1, 1, 'Kartsız · 30 RPM · 200K TPD (GitHub ≥90 gün)'],
            ['openai/gpt-oss-20b:free', 'GPT-OSS 20B', 131072, 1, 1, 0, 'Kartsız · 30 RPM · 200K TPD (GitHub ≥90 gün)'],
        ],
    ],
    [
        'slug' => 'cloudflare',
        'name' => 'Cloudflare Workers AI',
        'base_url' => 'https://api.cloudflare.com/client/v4/accounts/ACCOUNT_ID/ai/v1',
        'priority' => 60,
        'models' => [
            ['@cf/openai/gpt-oss-120b', 'GPT-OSS 120B', 131072, 1, 1, 0, '10.000 Neurons/gün · ACCOUNT_ID düzenlenmeli'],
            ['@cf/meta/llama-3.3-70b-instruct-fp8-fast', 'Llama 3.3 70B', 24576, 1, 1, 0, '10.000 Neurons/gün · ACCOUNT_ID düzenlenmeli'],
            ['@cf/google/gemma-4-26b-a4b-it', 'Gemma 4 26B', 262144, 1, 1, 1, '10.000 Neurons/gün · ACCOUNT_ID düzenlenmeli'],
            ['@cf/zai-org/glm-4.7-flash', 'GLM-4.7 Flash', 131072, 1, 1, 0, '10.000 Neurons/gün · ACCOUNT_ID düzenlenmeli'],
        ],
    ],
    [
        'slug' => 'modelscope',
        'name' => 'ModelScope',
        'base_url' => 'https://api-inference.modelscope.cn/v1',
        'priority' => 70,
        'models' => [
            ['Qwen/Qwen3.5-35B-A3B', 'Qwen3.5 35B A3B', 262144, 1, 1, 0, '2.000 RPD toplam · model başına ≤500 RPD'],
            ['Qwen/Qwen3.5-27B', 'Qwen3.5 27B', 262144, 1, 1, 0, '2.000 RPD toplam · model başına ≤500 RPD'],
        ],
    ],
    [
        'slug' => 'kilo-code',
        'name' => 'Kilo Code Gateway',
        'base_url' => 'https://api.kilo.ai/api/gateway',
        'priority' => 80,
        'models' => [
            ['kilo-auto/free', 'Kilo Auto Free', 262144, 1, 1, 0, 'Anahtarsız/kartsız · 200 istek/saat/IP'],
            ['openrouter/free', 'Kilo OpenRouter Free', 262144, 1, 1, 0, 'Anahtarsız/kartsız · 200 istek/saat/IP'],
            ['nvidia/nemotron-3.5-lightning:free', 'Nemotron 3.5 Lightning', 1000000, 1, 1, 0, 'Anahtarsız/kartsız · 200 istek/saat/IP'],
            ['nvidia/nemotron-3.5-super-vl:free', 'Nemotron 3.5 Super VL', 1000000, 1, 1, 1, 'Anahtarsız/kartsız · 200 istek/saat/IP'],
        ],
    ],
    [
        'slug' => 'inpherio',
        'name' => 'Inpherio',
        'base_url' => 'https://inpherio.co.uk/v1',
        'priority' => 90,
        'models' => [
            ['gemma4:e4b', 'Gemma 4 E4B', 131072, 1, 0, 1, '2FA · 15 istek/saat · 25 RPD (paylaşımlı)'],
            ['qwen3.5:2b', 'Qwen3.5 2B', 262144, 1, 0, 1, '2FA · 8 istek/saat · 25 RPD (paylaşımlı)'],
            ['qwen3.5:0.8b', 'Qwen3.5 0.8B', 262144, 1, 0, 1, '2FA · 10 istek/saat · 25 RPD (paylaşımlı)'],
            ['granite3.3:2b', 'Granite 3.3 2B', 131072, 1, 0, 0, '2FA · 8 istek/saat · 25 RPD (paylaşımlı)'],
        ],
    ],
    [
        'slug' => 'derouter',
        'name' => 'deRouter',
        'base_url' => 'https://api.derouter.app/v1',
        'priority' => 100,
        'models' => [
            ['coder3101/gemma-4-31B-it-heretic-TEE', 'Gemma 4 31B TEE', 131072, 1, 0, 1, 'Anahtarsız · 6 RPM · 10 RPD/IP (paylaşımlı)'],
        ],
    ],
];
