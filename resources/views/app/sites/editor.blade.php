{{--
    The page editor. A full-screen page of its own (it does not use the dashboard layout), so the
    dashboard side menu is never in the way while editing. Everything the JS needs is in #pb-config.
--}}
@php
    $hex = function ($v) {
        $v = is_string($v) ? trim($v) : '';
        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/i', $v, $m)) {
            return '#'.$m[1].$m[1].$m[2].$m[2].$m[3].$m[3];
        }

        return preg_match('/^#[0-9a-f]{6}$/i', $v) ? $v : '#000000';
    };

    $pageList = $pages->map(fn ($p) => [
        'id' => $p->id,
        'title' => $p->title,
        'home' => (bool) $p->is_home,
        'url' => route('app.sites.editor', [$site, $p]),
        'path' => $p->is_home ? '/' : '/'.$p->slug,
    ])->values()->all();

    $mediaVersion = fn ($f) => @filemtime(public_path($f)) ?: 1;

    $pbConfig = [
        'siteId' => $site->id,
        'siteName' => $site->name,
        'pageId' => $page->id,
        'pageTitle' => $page->title,
        'saveUrl' => route('app.sites.pages.update', [$site, $page]),
        'aiUrl' => route('app.sites.ai.chat', [$site, $page]),
        'aiMessagesUrl' => route('app.sites.ai.messages', $site),
        'pageId' => $page->id,
        'aiHistory' => $aiHistory,
        'manage' => $manage,
        'previewUrl' => route('app.sites.pages.preview', [$site, $page]),
        'newPageUrl' => route('app.sites.pages.store', $site),
        'mediaPresign' => route('app.sites.media.presign', $site),
        'mediaComplete' => route('app.sites.media.complete', $site),
        'mediaList' => route('app.sites.media.index', $site),
        'mediaDelete' => route('app.sites.media.destroy', [$site, '__ID__']),
        'csrf' => csrf_token(),
        'pages' => $pageList,
        'bodyHtml' => $bodyHtml,
        'pageCss' => $css,
        'sections' => $sections,
        'blockLabels' => $blockLabels,
        'tokens' => $tokens,
        'fonts' => $fontStacks,
        'templateCss' => $templateCss,
        'fontsCss' => '/vendor/pagezo/site-fonts.css',
        'baseCss' => '/vendor/pagezo/site-base.css',
        'locked' => $locked,
        'whatsapp' => $whatsapp,
        'aiOn' => (bool) $aiOn,
        'aiNotice' => $aiNotice,
        'creditsLeft' => (int) $credits['remaining'],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Edit {{ $page->title }} · {{ $site->name }}</title>
<link rel="stylesheet" href="/vendor/pagezo/site-fonts.css">
<link rel="stylesheet" href="{{ config('pagezo.editor.grapesjs_css') }}">
<link rel="stylesheet" href="/vendor/pagezo/builder.css?v={{ $mediaVersion('vendor/pagezo/builder.css') }}">
</head>
<body>
<div id="pb-loading"><div class="spin"></div><div id="pb-loading-text">Opening the editor…</div></div>

<div id="pb-app">
    <header class="pb-top">
        <div class="pb-top-l">
            <a class="pb-ib" href="{{ route('app.sites.show', $site) }}" id="pbBack" title="Back to my site"><svg class="i" viewBox="0 0 24 24"><path d="M19 12H5M12 19l-7-7 7-7"/></svg></a>
            <div class="pb-brand"><b>Page editor</b><span>{{ $site->name }}</span></div>
            <div class="pb-dd">
                <button class="pb-pagebtn" id="pbPageBtn" type="button">
                    <span id="pbPageLabel">{{ $page->title }}</span>
                    <svg class="i sm" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6"/></svg>
                </button>
                <div class="pb-menu" id="pbPageMenu"></div>
            </div>
        </div>

        <div class="pb-top-c">
            <button class="pb-ib on" data-device="Desktop" title="Desktop"><svg class="i" viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg></button>
            <button class="pb-ib" data-device="Tablet" title="Tablet"><svg class="i" viewBox="0 0 24 24"><rect x="4" y="2" width="16" height="20" rx="2"/><path d="M12 18h.01"/></svg></button>
            <button class="pb-ib" data-device="Mobile" title="Phone"><svg class="i" viewBox="0 0 24 24"><rect x="6" y="2" width="12" height="20" rx="2"/><path d="M12 18h.01"/></svg></button>
            <span class="pb-sep"></span>
            <button class="pb-ib" id="pbUndo" title="Undo (Ctrl+Z)" disabled><svg class="i" viewBox="0 0 24 24"><path d="M3 7v6h6"/><path d="M21 17a9 9 0 0 0-9-9 9 9 0 0 0-6 2.3L3 13"/></svg></button>
            <button class="pb-ib" id="pbRedo" title="Redo (Ctrl+Shift+Z)" disabled><svg class="i" viewBox="0 0 24 24"><path d="M21 7v6h-6"/><path d="M3 17a9 9 0 0 1 9-9 9 9 0 0 1 6 2.3L21 13"/></svg></button>
            <span class="pb-sep"></span>
            <button class="pb-ib" id="pbOutline" title="Show element outlines"><svg class="i" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2" stroke-dasharray="3 3"/></svg></button>
            <button class="pb-ib" id="pbPreview" title="Preview without editing tools"><svg class="i" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button>
        </div>

        <div class="pb-top-r">
            <div class="pb-status" id="pbStatus"><i></i><span>All changes saved</span></div>
            <div class="pb-dd">
                <button class="pb-ib" id="pbMore" type="button" title="More"><svg class="i" viewBox="0 0 24 24"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg></button>
                <div class="pb-menu right" id="pbMoreMenu" style="min-width:220px">
                    <button class="mi" id="pbCode" type="button"><svg class="i sm" viewBox="0 0 24 24"><path d="M16 18l6-6-6-6M8 6l-6 6 6 6"/></svg>View code</button>
                    <a class="mi" href="{{ route('app.sites.pages.preview', [$site, $page]) }}" target="_blank" rel="noopener"><svg class="i sm" viewBox="0 0 24 24"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14L21 3"/></svg>Open saved page in a new tab</a>
                </div>
            </div>
            <button class="pb-btn primary" id="pbSave" type="button">Save</button>
            <a class="pb-btn" id="pbPublish" href="{{ route('app.sites.show', $site) }}#publish">Publish</a>
        </div>
    </header>

    <div class="pb-main">
        <aside class="pb-left">
            <div class="pb-tabs stack" data-tabs="left">
                <button class="on" data-pane="pb-add"><svg class="i sm" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M12 8v8M8 12h8"/></svg>Add</button>
                <button data-pane="pb-layers-pane"><svg class="i sm" viewBox="0 0 24 24"><path d="M12 2l10 5-10 5L2 7z"/><path d="M2 17l10 5 10-5M2 12l10 5 10-5"/></svg>Layers</button>
                <button data-pane="pb-media-pane"><svg class="i sm" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>Media</button>
                <button data-pane="pb-site-pane"><svg class="i sm" viewBox="0 0 24 24"><circle cx="13.5" cy="6.5" r="1.5"/><circle cx="17.5" cy="10.5" r="1.5"/><circle cx="8.5" cy="7.5" r="1.5"/><circle cx="6.5" cy="12.5" r="1.5"/><path d="M12 22a10 10 0 1 1 10-10c0 2.5-2 3-4 3h-2a2 2 0 0 0-1 3.7c.7.5.5 3.3-3 3.3z"/></svg>Site</button>
                <button data-pane="pb-ai-pane"><svg class="i sm" viewBox="0 0 24 24"><path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/><path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9L19 15z"/></svg>AI</button>
            </div>

            <div class="pb-pane on" id="pb-add">
                <div class="pb-search"><label><svg class="i sm" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg><input id="pbSearch" placeholder="Search sections…" autocomplete="off"></label></div>
                <p class="pb-hint">Click a section to add it (below the selected section, or at the bottom), or drag it exactly where you want it.</p>
                <div id="pb-blocks"></div>
            </div>

            <div class="pb-pane" id="pb-layers-pane"><div id="pb-layers"></div></div>

            <div class="pb-pane" id="pb-media-pane">
                <div class="pb-pad">
                    <p class="pb-hint pb-hint-flush">Your pictures and videos. Click a picture to put it on the selected image, or drop it on the page.</p>
                    <div class="pb-drop" id="pbMediaDrop">
                        <input type="file" id="pb-media-file" accept="image/png,image/jpeg,image/webp,image/gif,image/svg+xml,video/mp4,video/webm" multiple hidden>
                        <button type="button" class="pb-btn wide" id="pb-media-pick"><svg class="i sm" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/></svg>Upload from my device</button>
                        <input type="text" id="pb-media-alt" class="pb-input" maxlength="255" placeholder="Describe the picture (alt text, optional)">
                        <div class="pb-msg" id="pb-media-msg"></div>
                    </div>
                    <div id="pb-media-grid" class="pb-media-grid"></div>
                </div>
            </div>

            <div class="pb-pane" id="pb-site-pane">
                <div class="pb-pad">
                    <h6 class="pb-h">Design for the whole site</h6>
                    <p class="pb-hint pb-hint-flush">Change once, every page of the site follows. Saves with Save.</p>
                    <div id="pb-token-form">
                        @foreach (['color_bg' => 'Background', 'color_text' => 'Body text', 'color_heading' => 'Headings', 'color_accent' => 'Buttons and accents', 'color_accent_text' => 'Button text', 'color_band' => 'Tinted band', 'color_card' => 'Card background', 'color_footer' => 'Footer background', 'color_footer_text' => 'Footer text'] as $key => $label)
                            <label class="pb-row"><span>{{ $label }}</span>
                                <input type="color" data-token="{{ $key }}" value="{{ $hex($tokens[$key] ?? '') }}">
                            </label>
                        @endforeach
                        <label class="pb-row"><span>Corner rounding</span>
                            <input type="text" class="pb-input sm" data-token="radius" value="{{ $tokens['radius'] }}" placeholder="14px">
                        </label>
                        <label class="pb-row"><span>Page width</span>
                            <input type="text" class="pb-input sm" data-token="width" value="{{ $tokens['width'] }}" placeholder="1100px">
                        </label>
                        {{-- Only the fonts the platform can really serve (public/fonts + site-fonts.css) --}}
                        <label class="pb-row"><span>Heading font</span>
                            <select data-token="font_heading" class="pb-input sm">
                                @foreach ($fontStacks as $font => $stack)
                                    <option value="{{ $font }}" @selected($tokens['font_heading'] === $stack)>{{ $font }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="pb-row"><span>Body font</span>
                            <select data-token="font_body" class="pb-input sm">
                                @foreach ($fontStacks as $font => $stack)
                                    <option value="{{ $font }}" @selected($tokens['font_body'] === $stack)>{{ $font }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>

                    <h6 class="pb-h">This page</h6>
                    <label class="pb-field"><span>Page title</span>
                        <input type="text" id="pb-page-title" class="pb-input" value="{{ $page->title }}" maxlength="160">
                    </label>
                    <label class="pb-field"><span>SEO title (browser tab and search results)</span>
                        <input type="text" id="pb-seo-title" class="pb-input" value="{{ $page->seo_title }}" maxlength="200">
                    </label>
                    <label class="pb-field"><span>SEO description</span>
                        <textarea id="pb-seo-description" class="pb-input" rows="3" maxlength="300">{{ $page->seo_description }}</textarea>
                    </label>
                </div>
            </div>

            <div class="pb-pane" id="pb-ai-pane"><div class="pb-chat-host" data-chat-host></div></div>
        </aside>

        <section class="pb-canvas">
            <button class="pb-edge l" id="pbEdgeL" type="button" title="Show / hide the left panel"><svg class="i sm" viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6"/></svg></button>
            <button class="pb-edge r" id="pbEdgeR" type="button" title="Show / hide the right panel"><svg class="i sm" viewBox="0 0 24 24"><path d="M9 18l6-6-6-6"/></svg></button>
            <div id="gjs"></div>

            {{-- The AI pop-up: always one click away, whichever panel is open --}}
            <button class="pb-fab" id="pbAiFab" type="button" title="Ask the AI to change this page" aria-haspopup="dialog" aria-expanded="false">
                <svg class="i" viewBox="0 0 24 24"><path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/><path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9L19 15z"/></svg>
                <span>AI</span>
            </button>
            <div class="pb-pop" id="pbAiPop" role="dialog" aria-label="AI assistant" aria-hidden="true">
                <div class="pb-pop-head">
                    <span class="pb-pop-title"><svg class="i sm" viewBox="0 0 24 24"><path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/><path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9L19 15z"/></svg>AI assistant</span>
                    <button class="pb-ib" id="pbAiClose" type="button" title="Close"><svg class="i sm" viewBox="0 0 24 24"><path d="M18 6L6 18M6 6l12 12"/></svg></button>
                </div>
                <div class="pb-pop-body" data-chat-host></div>
            </div>
        </section>

        <aside class="pb-right">
            <div class="pb-tabs" data-tabs="right">
                <button class="on" data-pane="pb-design"><svg class="i sm" viewBox="0 0 24 24"><path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/></svg>Design</button>
                <button data-pane="pb-settings"><svg class="i sm" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M12 1v3M12 20v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M1 12h3M20 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/></svg>Settings</button>
            </div>
            <div class="pb-sel pb-seldata">
                <div class="name" id="pbSelName"></div>
                <div class="pb-crumbs" id="pbCrumbs"></div>
                <button type="button" class="pb-lockbtn" id="pbLock" title="A locked section is never changed by the AI"><svg class="i sm" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg><span>Lock from AI</span></button>
            </div>
            <div class="pb-empty"><div class="ring"><svg class="i" viewBox="0 0 24 24"><path d="M3 3l7.07 16.97 2.51-7.39 7.39-2.51L3 3z"/></svg></div><b>Select something to edit</b>Click any text, button, image or section on the page. Double-click text to type.</div>
            <div class="pb-pane on pb-seldata" id="pb-design"><div id="pb-styles"></div></div>
            <div class="pb-pane pb-seldata" id="pb-settings"><div id="pb-traits"></div></div>
        </aside>
    </div>
</div>

<div id="pb-toast"></div>
<script type="application/json" id="pb-config">{!! json_encode($pbConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
<script src="{{ config('pagezo.editor.grapesjs_js') }}"></script>
<script src="/vendor/pagezo/builder-blocks.js?v={{ $mediaVersion('vendor/pagezo/builder-blocks.js') }}"></script>
<script src="/vendor/pagezo/builder.js?v={{ $mediaVersion('vendor/pagezo/builder.js') }}"></script>
</body>
</html>
