<?php
declare(strict_types=1);

// Yönetim panelinden "Hazır sağlayıcıları yükle" ile eklenen ücretsiz katman kataloğu.
// Mevcut kayıtların üzerine yazmaz; yalnızca eksik sağlayıcı/model ekler.

return [
    [
        'slug' => 'groq',
        'name' => 'Groq',
        'base_url' => 'https://api.groq.com/openai/v1',
        'priority' => 10,
        'models' => [
            ['llama-3.3-70b-versatile', 'Llama 3.3 70B', 131072, 1, 1, 0, '30 RPM · 14.4K RPD'],
            ['llama-3.1-8b-instant', 'Llama 3.1 8B Instant', 131072, 1, 1, 0, '30 RPM · 14.4K RPD'],
            ['openai/gpt-oss-120b', 'GPT-OSS 120B', 131072, 1, 1, 0, 'Ücretsiz katman'],
            ['openai/gpt-oss-20b', 'GPT-OSS 20B', 131072, 1, 1, 0, 'Ücretsiz katman'],
            ['meta-llama/llama-4-scout-17b-16e-instruct', 'Llama 4 Scout', 131072, 1, 1, 1, 'Ücretsiz katman'],
            ['qwen/qwen3-32b', 'Qwen3 32B', 131072, 1, 1, 0, 'Ücretsiz katman'],
            ['moonshotai/kimi-k2-instruct-0905', 'Kimi K2', 131072, 1, 1, 0, 'Ücretsiz katman'],
        ],
    ],
    [
        'slug' => 'cerebras',
        'name' => 'Cerebras',
        'base_url' => 'https://api.cerebras.ai/v1',
        'priority' => 20,
        'models' => [
            ['llama-3.3-70b', 'Llama 3.3 70B', 131072, 1, 1, 0, 'Ücretsiz katman'],
            ['llama3.1-8b', 'Llama 3.1 8B', 131072, 1, 1, 0, 'Ücretsiz katman'],
            ['qwen-3-32b', 'Qwen3 32B', 131072, 1, 1, 0, 'Ücretsiz katman'],
            ['gpt-oss-120b', 'GPT-OSS 120B', 131072, 1, 1, 0, 'Ücretsiz katman'],
        ],
    ],
    [
        'slug' => 'google-ai-studio',
        'name' => 'Google AI Studio (Gemini)',
        'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai/',
        'priority' => 30,
        'models' => [
            ['gemini-2.5-flash', 'Gemini 2.5 Flash', 1048576, 1, 1, 1, 'Ücretsiz katman'],
            ['gemini-2.5-flash-lite', 'Gemini 2.5 Flash-Lite', 1048576, 1, 1, 1, 'Ücretsiz katman'],
            ['gemini-2.0-flash', 'Gemini 2.0 Flash', 1048576, 1, 1, 1, '15 RPM · 1500 RPD'],
            ['gemini-2.5-pro', 'Gemini 2.5 Pro', 1048576, 1, 1, 1, 'Sınırlı ücretsiz'],
        ],
    ],
    [
        'slug' => 'openrouter',
        'name' => 'OpenRouter (:free)',
        'base_url' => 'https://openrouter.ai/api/v1',
        'priority' => 40,
        'extra_headers' => '{"HTTP-Referer":"https://mobilprof.store","X-Title":"SuperFreeAPI"}',
        'models' => [
            ['openrouter/free', 'OpenRouter Free Router', 131072, 1, 1, 0, 'Otomatik ücretsiz model'],
            ['deepseek/deepseek-r1:free', 'DeepSeek R1', 163840, 1, 0, 0, ':free'],
            ['meta-llama/llama-3.3-70b-instruct:free', 'Llama 3.3 70B', 131072, 1, 1, 0, ':free'],
            ['qwen/qwen3-235b-a22b:free', 'Qwen3 235B', 131072, 1, 1, 0, ':free'],
            ['google/gemma-3-27b-it:free', 'Gemma 3 27B', 131072, 1, 0, 1, ':free'],
            ['mistralai/mistral-small-3.1-24b-instruct:free', 'Mistral Small 24B', 131072, 1, 1, 0, ':free'],
            ['mistralai/devstral-small:free', 'Devstral Small', 131072, 1, 1, 0, ':free'],
            ['nvidia/llama-3.1-nemotron-70b-instruct:free', 'Nemotron 70B', 131072, 1, 1, 0, ':free'],
        ],
    ],
    [
        'slug' => 'github-models',
        'name' => 'GitHub Models',
        'base_url' => 'https://models.inference.ai.azure.com',
        'priority' => 50,
        'models' => [
            ['gpt-4o-mini', 'GPT-4o mini', 131072, 1, 1, 1, 'GitHub PAT · ücretsiz kota'],
            ['gpt-4o', 'GPT-4o', 131072, 1, 1, 1, 'GitHub PAT · sınırlı'],
            ['Meta-Llama-3.3-70B-Instruct', 'Llama 3.3 70B', 131072, 1, 1, 0, 'GitHub PAT'],
            ['DeepSeek-R1', 'DeepSeek R1', 131072, 1, 0, 0, 'GitHub PAT'],
            ['Phi-4', 'Phi-4', 16384, 1, 1, 0, 'GitHub PAT'],
        ],
    ],
    [
        'slug' => 'mistral',
        'name' => 'Mistral AI',
        'base_url' => 'https://api.mistral.ai/v1',
        'priority' => 60,
        'models' => [
            ['mistral-small-latest', 'Mistral Small', 32768, 1, 1, 0, 'Ücretsiz deneme katmanı'],
            ['open-mistral-nemo', 'Mistral Nemo', 131072, 1, 1, 0, 'Ücretsiz deneme katmanı'],
            ['codestral-latest', 'Codestral', 32768, 1, 1, 0, 'Ücretsiz deneme katmanı'],
        ],
    ],
    [
        'slug' => 'nvidia-nim',
        'name' => 'NVIDIA NIM',
        'base_url' => 'https://integrate.api.nvidia.com/v1',
        'priority' => 70,
        'models' => [
            ['meta/llama-3.3-70b-instruct', 'Llama 3.3 70B', 131072, 1, 1, 0, 'Ücretsiz kredi'],
            ['qwen/qwen3-235b-a22b', 'Qwen3 235B', 131072, 1, 1, 0, 'Ücretsiz kredi'],
            ['deepseek-ai/deepseek-r1', 'DeepSeek R1', 163840, 1, 0, 0, 'Ücretsiz kredi'],
            ['mistralai/mistral-small-3.1-24b-instruct', 'Mistral Small 24B', 131072, 1, 1, 0, 'Ücretsiz kredi'],
        ],
    ],
    [
        'slug' => 'sambanova',
        'name' => 'SambaNova',
        'base_url' => 'https://api.sambanova.ai/v1',
        'priority' => 80,
        'models' => [
            ['Meta-Llama-3.3-70B-Instruct', 'Llama 3.3 70B', 131072, 1, 1, 0, 'Ücretsiz katman'],
            ['Llama-3.1-8B-Instruct', 'Llama 3.1 8B', 131072, 1, 1, 0, 'Ücretsiz katman'],
            ['Qwen3-32B', 'Qwen3 32B', 131072, 1, 1, 0, 'Ücretsiz katman'],
        ],
    ],
    [
        'slug' => 'huggingface',
        'name' => 'Hugging Face Router',
        'base_url' => 'https://router.huggingface.co/v1',
        'priority' => 90,
        'models' => [
            ['meta-llama/Llama-3.3-70B-Instruct', 'Llama 3.3 70B', 131072, 1, 1, 0, 'Ücretsiz router'],
            ['Qwen/Qwen3-32B', 'Qwen3 32B', 131072, 1, 1, 0, 'Ücretsiz router'],
            ['deepseek-ai/DeepSeek-R1', 'DeepSeek R1', 163840, 1, 0, 0, 'Ücretsiz router'],
        ],
    ],
    [
        'slug' => 'cohere',
        'name' => 'Cohere',
        'base_url' => 'https://api.cohere.com/v2',
        'priority' => 100,
        'models' => [
            ['command-a-03-2025', 'Command A', 256000, 1, 1, 0, 'Trial katmanı'],
            ['command-r7b-12-2024', 'Command R7B', 128000, 1, 1, 0, 'Trial katmanı'],
        ],
    ],
    [
        'slug' => 'novita',
        'name' => 'Novita AI',
        'base_url' => 'https://api.novita.ai/v3/openai',
        'priority' => 110,
        'models' => [
            ['meta-llama/llama-3.3-70b-instruct', 'Llama 3.3 70B', 131072, 1, 1, 0, 'Ücretsiz modeller'],
            ['deepseek/deepseek-r1', 'DeepSeek R1', 163840, 1, 0, 0, 'Ücretsiz modeller'],
            ['qwen/qwen3-32b', 'Qwen3 32B', 131072, 1, 1, 0, 'Ücretsiz modeller'],
        ],
    ],
    [
        'slug' => 'modelscope',
        'name' => 'ModelScope',
        'base_url' => 'https://api-inference.modelscope.cn/v1',
        'priority' => 120,
        'models' => [
            ['Qwen/Qwen3-235B-A22B', 'Qwen3 235B', 131072, 1, 1, 0, 'Ücretsiz kota'],
            ['deepseek-ai/DeepSeek-R1', 'DeepSeek R1', 163840, 1, 0, 0, 'Ücretsiz kota'],
            ['Qwen/Qwen3-32B', 'Qwen3 32B', 131072, 1, 1, 0, 'Ücretsiz kota'],
        ],
    ],
    [
        'slug' => 'together',
        'name' => 'Together AI',
        'base_url' => 'https://api.together.xyz/v1',
        'priority' => 130,
        'models' => [
            ['meta-llama/Llama-3.3-70B-Instruct-Turbo', 'Llama 3.3 70B Turbo', 131072, 1, 1, 0, 'Ücretsiz modeller'],
            ['Qwen/Qwen3-32B', 'Qwen3 32B', 131072, 1, 1, 0, 'Ücretsiz modeller'],
        ],
    ],
    [
        'slug' => 'pollinations',
        'name' => 'Pollinations',
        'base_url' => 'https://text.pollinations.ai/openai',
        'priority' => 140,
        'models' => [
            ['openai', 'Pollinations Default', 131072, 1, 0, 0, 'Anahtar alanına "free" yazın'],
            ['mistral', 'Pollinations Mistral', 32768, 1, 0, 0, 'Anahtar alanına "free" yazın'],
            ['llama', 'Pollinations Llama', 131072, 1, 0, 0, 'Anahtar alanına "free" yazın'],
        ],
    ],
    [
        'slug' => 'cloudflare',
        'name' => 'Cloudflare Workers AI',
        'base_url' => 'https://api.cloudflare.com/client/v4/accounts/ACCOUNT_ID/ai/v1',
        'priority' => 150,
        'models' => [
            ['@cf/meta/llama-3.3-70b-instruct-fp8-fast', 'Llama 3.3 70B', 131072, 1, 1, 0, 'ACCOUNT_ID düzenlenmeli'],
            ['@cf/meta/llama-3.1-8b-instruct-fast', 'Llama 3.1 8B', 131072, 1, 1, 0, 'ACCOUNT_ID düzenlenmeli'],
            ['@cf/qwen/qwen3-32b', 'Qwen3 32B', 131072, 1, 1, 0, 'ACCOUNT_ID düzenlenmeli'],
        ],
    ],
];
