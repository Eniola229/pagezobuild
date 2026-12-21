<?php

/*
|--------------------------------------------------------------------------
| AI (Pagezo Build)
|--------------------------------------------------------------------------
| Providers and keys are edited in Admin > AI Models (stored encrypted in the
| settings table). Nothing here names a concrete model: the owner plugs in any
| provider and assigns models to roles in the admin panel. No model id is
| hardcoded inside feature code.
|
| Roles (feature-level mapping, from the spec):
|   site_builder         One-prompt full site planning and JSON generation
|   block_editor         Targeted click-to-edit patches in the page editor
|   catalog_importer     Instagram / bulk photo product extraction (Batch B)
|   marketing_copy       Ad and social copywriter (Batch B)
|   flyer_generator      WhatsApp / Instagram flyer images (Batch B)
|   video_promo          Product-to-Reel and Course Teaser videos (Batch B)
|   storefront_assistant Seller storefront sales chat (Batch B)
|   voiceover            Optional voiceover track for promo videos (Batch B)
|
| Every provider entry: label, kind (chat|image|video|audio), base_url (empty
| means the provider's official endpoint), and which API key it needs.
*/

return [
    'providers' => [
        'openai' => [
            'label' => 'OpenAI', 'kind' => 'chat', 'key_label' => 'OpenAI API key (starts with sk-)',
            'docs_url' => 'https://platform.openai.com/api-keys',
            // Text, images and audio all go through api.openai.com; the service picks the path.
            'chat_base' => 'https://api.openai.com/v1',
        ],
        'anthropic' => [
            'label' => 'Anthropic', 'kind' => 'chat', 'key_label' => 'Anthropic API key (starts with sk-ant-)',
            'docs_url' => 'https://console.anthropic.com/settings/keys',
            'chat_base' => 'https://api.anthropic.com/v1',
        ],
        'google' => [
            'label' => 'Google AI (Gemini)', 'kind' => 'chat', 'key_label' => 'Google AI Studio API key (starts with AIza)',
            'docs_url' => 'https://aistudio.google.com/apikey',
            'chat_base' => 'https://generativelanguage.googleapis.com/v1beta',
        ],
        'deepseek' => [
            'label' => 'DeepSeek', 'kind' => 'chat', 'key_label' => 'DeepSeek API key',
            'docs_url' => 'https://platform.deepseek.com/api_keys',
            'chat_base' => 'https://api.deepseek.com/v1',
        ],
        'groq' => [
            'label' => 'Groq', 'kind' => 'chat', 'key_label' => 'Groq API key (starts with gsk_)',
            'docs_url' => 'https://console.groq.com/keys',
            'chat_base' => 'https://api.groq.com/openai/v1',
        ],
        'together' => [
            'label' => 'Together AI', 'kind' => 'image', 'key_label' => 'Together AI API key',
            'docs_url' => 'https://api.together.xyz/settings/api-keys',
            'chat_base' => 'https://api.together.xyz/v1',
        ],
        'replicate' => [
            'label' => 'Replicate (video and images)', 'kind' => 'video', 'key_label' => 'Replicate API token (starts with r8_)',
            'docs_url' => 'https://replicate.com/account/api-tokens',
            'chat_base' => 'https://api.replicate.com/v1',
        ],
        'elevenlabs' => [
            'label' => 'ElevenLabs (voiceover)', 'kind' => 'audio', 'key_label' => 'ElevenLabs API key',
            'docs_url' => 'https://elevenlabs.io/app/settings/api-keys',
            'chat_base' => 'https://api.elevenlabs.io/v1',
        ],
        'openrouter' => [
            'label' => 'OpenRouter (many models, one key)', 'kind' => 'chat', 'key_label' => 'OpenRouter API key (starts with sk-or-)',
            'docs_url' => 'https://openrouter.ai/settings/keys',
            'chat_base' => 'https://openrouter.ai/api/v1',
        ],
    ],

    // Which role needs what kind of model, and the plan limit that gates it.
    'roles' => [
        'site_builder' => ['label' => 'AI site builder', 'kind' => 'chat', 'feature' => 'ai_site_generation', 'limit' => 'ai_credits_month', 'what' => 'Plans a whole site from one prompt and writes the page content.'],
        'block_editor' => ['label' => 'AI editor (chat edits)', 'kind' => 'chat', 'feature' => 'ai_editor', 'limit' => 'ai_credits_month', 'what' => 'Small, fast edits: you click a section, type what to change, the editor updates it live.'],
        'catalog_importer' => ['label' => 'Catalog importer', 'kind' => 'chat', 'feature' => 'catalog_importer', 'limit' => 'ai_credits_month', 'what' => 'Reads product photos and writes names, prices and descriptions (store, later phase).'],
        'marketing_copy' => ['label' => 'Ad and social copywriter', 'kind' => 'chat', 'feature' => 'ai_copywriter', 'limit' => 'ai_credits_month', 'what' => 'Writes Instagram captions, TikTok hooks and ad text (later phase).'],
        'flyer_generator' => ['label' => 'Flyer generator', 'kind' => 'image', 'feature' => 'ai_flyer_generator', 'limit' => 'flyers_month', 'what' => 'Makes square social flyers and vertical WhatsApp Status graphics (later phase).'],
        'image_editor' => ['label' => 'Image tools (remove background, enhance)', 'kind' => 'image', 'feature' => 'ai_flyer_generator', 'limit' => 'flyers_month', 'what' => 'Takes a picture in and gives one back: removes the background or enhances a photo, and lets flyers use your own pictures. Leave empty to use the flyer generator model. OpenAI gpt-image-1, or a Replicate background-remover / upscaler model, work well.'],
        'video_promo' => ['label' => 'Promo video creator', 'kind' => 'video', 'feature' => 'ai_video_creator', 'limit' => 'promo_videos_month', 'what' => 'Turns products and courses into short vertical promo videos (later phase).'],
        'storefront_assistant' => ['label' => 'Storefront sales assistant', 'kind' => 'chat', 'feature' => 'storefront_ai_chat', 'limit' => 'storefront_chat_messages_month', 'what' => 'Answers buyer questions on your published site, 24/7 (later phase).'],
        'demo_editor' => ['label' => 'Demo video editor', 'kind' => 'chat', 'feature' => 'demo_ai_editor', 'limit' => 'demo_ai_edits_month', 'what' => 'Looks at screenshots and hears the audio of a demo video, then plans cuts, zooms and captions. Google Gemini hears the audio; other providers work from screenshots only.'],
        'voiceover' => ['label' => 'Voiceover (optional)', 'kind' => 'audio', 'feature' => 'ai_video_creator', 'limit' => 'ai_credits_month', 'what' => 'Optional narration track for promo videos (later phase).'],
    ],

    // Global safety switches, edited in Admin > AI Settings (stored in settings).
    'defaults' => [
        'kill_switch' => false,
        'daily_usd_cap' => '20.00',
        'monthly_usd_cap' => '200.00',
    ],

    // HTTP client behaviour.
    'timeout_seconds' => 120,
    'max_output_tokens' => 16000,

    // R2 paths for generated media (flyers, videos). Batch B uses these.
    'r2_prefix' => 'sites/ai-generated',
];
