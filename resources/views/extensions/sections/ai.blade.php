@php
    $ent = $data['entitlements'];
    $profile = $data['profile'];
    $isOwner = (int) $business->owner_id === (int) auth()->id();
@endphp
<div data-ai-root data-status-url="{{ route('extensions.ai.show', [$business, '__ID__']) }}"
    data-media-url="{{ route('extensions.ai.media', [$business, '__ID__']) }}"
    data-preset-url="{{ route('extensions.ai.presets.update', [$business, '__ID__']) }}">
    @include('extensions.ai-style')
    <div class="ai-toast" role="alert" aria-live="assertive" hidden></div>
    <section class="ai-hero">
        <div><span class="ai-eyebrow">YOUR BRAND. YOUR CREATIVE STUDIO.</span>
            <h2>Create something new, every day.</h2>
            <p>Choose a package, save your brand style, then generate captions and posters.</p>
        </div>
        <div class="ai-balance"><strong data-ai-balance>{{ $ent['available_credits'] }}</strong><span>usable package
                credits</span><small>{{ $ent['packs']->count() }} active packages</small></div>
    </section>
    <nav class="ex-row ai-steps" aria-label="AI studio sections"><a href="#ai-packages">1. Packages</a><a
            href="#ai-brand">2. Brand setup</a><a href="#ai-presets">3. Saved prompts</a><a href="#ai-create">4.
            Generate</a><a href="#ai-history">Results</a>
        @if (auth()->user()->hasRole('super_admin', 'web'))
            <a href="{{ route('extensions.ai.admin') }}">Manage plans & approvals →</a>
        @endif
    </nav>
    @if (!config('growya_extensions.ai.enabled') || !config('growya_extensions.ai.key'))
        <p class="ai-warning">AI provider setup is pending. Your administrator must configure the API key and enable AI
            before generation can start.</p>
    @endif
    <section id="ai-packages" class="ex-card">
        <h2>1. Choose your AI package</h2>
        <p class="ex-note">Owner sends a request. Super admin verifies it and approves credits. Validity starts at
            approval. All prices are in INR; no automatic payment or renewal.</p>
        <div class="ex-grid">
            @forelse($data['plans'] as $plan)
                <article class="ai-plan">
                    <h3>{{ $plan->name }}</h3>
                    <div class="ai-price">₹{{ number_format($plan->price_paise / 100, 2) }}</div>
                    <p>{{ $plan->description }}</p>
                    <ul>
                        <li><b>{{ $plan->credits }}</b> credits · {{ $plan->valid_days }} days</li>
                        <li>Caption: {{ $plan->text_model ?: 'Not included' }} @if ($plan->text_model)
                                · {{ $plan->text_credits }} credits/use
                            @endif
                        </li>
                        <li>Image: {{ $plan->image_model ?: 'Not included' }} @if ($plan->image_model)
                                · {{ $plan->image_credits }} credits/use
                            @endif
                        </li>
                        <li>{{ $plan->max_prompts }} saved prompts · {{ $plan->max_references }} reference images + 1
                            logo</li>
                    </ul>
                    @if ($isOwner)
                        <form data-ai-form method="POST"
                            action="{{ route('extensions.ai.requests.store', $business) }}">@csrf<input type="hidden"
                                name="ai_plan_id" value="{{ $plan->id }}"><input type="hidden" name="request_key"
                                value="{{ (string) Str::uuid() }}"><label class="ex-field">Payment / transaction
                                reference (optional)<input name="payment_reference" maxlength="255"></label><label
                                class="ex-field">Message for super admin<input name="note"
                                    maxlength="2000"></label><button class="g-btn g-btn-primary">Request
                                package</button>
                            <p data-form-error class="ai-error" role="alert"></p>
                    </form>@else<p class="ex-note">Your business owner can request this package.</p>
                    @endif
                </article>
            @empty<p>No active packages yet. The super admin can create and activate them from AI plans & approvals.
                </p>
            @endforelse
        </div>
        @if ($ent['packs']->count())
            <h3 class="ai-subtitle">Your active packages</h3>
            <div class="ex-scroll">
                <table class="ex-table">
                    <thead>
                        <tr>
                            <th>Package</th>
                            <th>Remaining</th>
                            <th>Models</th>
                            <th>Expiry</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($ent['packs'] as $pack)
                            <tr>
                                <td>#{{ $pack->id }} · {{ $pack->plan_snapshot['name'] }}</td>
                                <td>{{ max(0, $pack->plan_snapshot['credits'] - $pack->used_credits) }} /
                                    {{ $pack->plan_snapshot['credits'] }}</td>
                                <td>{{ $pack->plan_snapshot['text_model'] ?: '—' }}<br>{{ $pack->plan_snapshot['image_model'] ?: '—' }}
                                </td>
                                <td>{{ $pack->expires_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if ($data['requests']->count())
            <details>
                <summary>Request history</summary>
                <div class="ex-scroll">
                    <table class="ex-table">
                        <tr>
                            <th>Request</th>
                            <th>Package</th>
                            <th>Status</th>
                            <th>Admin message</th>
                        </tr>
                        @foreach ($data['requests'] as $req)
                            <tr>
                                <td>#{{ $req->id }}</td>
                                <td>{{ $req->plan_snapshot['name'] }}</td>
                                <td>{{ ucfirst($req->status) }}</td>
                                <td>{{ $req->review_note ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            </details>
        @endif
        <p class="ex-note">Old wallet balance: {{ $data['wallet']['available_credits'] }}. Only unexpired approved
            package credits can be used for new generations. Existing manual grants do not unlock models.</p>
    </section>
    <section id="ai-brand" class="ex-card">
        <h2>2. Set up your brand once</h2>
        <p class="ex-note">Your saved details and logo are included with each generation. Reference images help guide
            product appearance and design style.</p>
        @if ($can('ai.settings.manage'))
            <form data-ai-form action="{{ route('extensions.ai.brand.update', $business) }}" method="POST">@csrf
                @method('PUT')<div class="ex-grid">
                    @foreach (['brand_name' => 'Brand / shop name', 'tagline' => 'Tagline', 'contact' => 'Phone / website', 'colors' => 'Brand colours (names or HEX)'] as $field => $label)
                        <label class="ex-field">{{ $label }}<input name="{{ $field }}"
                                value="{{ $profile?->$field }}" maxlength="255"></label>
                    @endforeach
                    <label class="ex-field">Default language<input name="language"
                            value="{{ $profile?->language ?? 'Hindi' }}" required maxlength="60"></label><label
                        class="ex-field">Default format<select name="default_size">
                            @foreach (config('growya_ai.sizes') as $size)
                                <option value="{{ $size }}" @selected(($profile?->default_size ?? '1024x1024') === $size)>
                                    {{ ['1024x1024' => 'Square · 1:1', '1024x1536' => 'Portrait · 2:3', '1536x1024' => 'Landscape · 3:2'][$size] }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                </div><label class="ex-field">Address
                    <textarea name="address" maxlength="2000">{{ $profile?->address }}</textarea>
                </label><label class="ex-field">Your usual poster style / instructions
                    <textarea name="instructions" rows="3" maxlength="5000"
                        placeholder="Premium jewellery poster, product on the right, clean space on the left, preserve product details…">{{ $profile?->instructions }}</textarea>
                </label><button class="g-btn g-btn-primary">Save brand setup</button>
                <p data-form-error class="ai-error" role="alert"></p>
            </form>
            <form data-ai-form method="POST" enctype="multipart/form-data"
                action="{{ route('extensions.ai.assets.store', $business) }}">@csrf<div class="ex-grid"><label
                        class="ex-field">Upload type<select name="kind">
                            <option value="logo">Brand logo (replaces previous logo)</option>
                            <option value="reference">Reference / product / design image</option>
                        </select></label><label class="ex-field">Image label<input name="label" required
                            maxlength="120" placeholder="Shop logo / necklace / preferred design"></label><label
                        class="ex-field">Image · PNG, JPG, WebP · up to 5 MB<input type="file" name="image"
                            accept="image/png,image/jpeg,image/webp" required></label></div><button
                    class="g-btn g-btn-secondary">Upload image</button>
                <p data-form-error class="ai-error" role="alert"></p>
            </form>
        @endif
        <div class="ex-grid">
            @foreach ($data['assets'] as $asset)
                <article class="ai-asset"><img src="{{ route('extensions.ai.assets.show', [$business, $asset]) }}"
                        alt="{{ $asset->label }}" loading="lazy">
                    <p>{{ $asset->label }} · {{ $asset->kind }}</p>
                    @if ($can('ai.settings.manage'))
                        <form data-ai-form method="POST"
                            action="{{ route('extensions.ai.assets.delete', [$business, $asset]) }}">@csrf
                            @method('DELETE')<button class="g-btn g-btn-secondary">Remove</button>
                            <p data-form-error class="ai-error" role="alert"></p>
                        </form>
                    @endif
                </article>
            @endforeach
        </div>
        <p class="ex-note">{{ $data['assets']->where('kind', 'reference')->count() }} / {{ $ent['max_references'] }}
            reference images. One logo can be saved before buying a package. Logo reproduction and a completely
            different design on every run are best effort.</p>
    </section>
    <section id="ai-presets" class="ex-card">
        <h2>3. Save different creative prompts</h2>
        <p class="ex-note">{{ $data['presets']->count() }} / {{ $ent['max_prompts'] }} saved prompts. Keep separate
            prompts for daily jewellery, festivals, offers and captions. Limits use the highest allowance among your
            active packages.</p>
        <script type="application/json" data-ai-presets>@json($data['presets'])</script>
        @if ($can('ai.settings.manage'))
            <form data-ai-form data-preset-form data-create-url="{{ route('extensions.ai.presets.store', $business) }}"
                action="{{ route('extensions.ai.presets.store', $business) }}" method="POST">@csrf<input
                    type="hidden" name="_method" value="POST">
                <div class="ex-grid"><label class="ex-field">Prompt name<input name="name" required
                            maxlength="120" placeholder="Daily gold jewellery"></label><label
                        class="ex-field">For<select name="generation_type">
                            <option value="image">Image / poster</option>
                            <option value="text">Caption / text</option>
                        </select></label><label class="ex-field">Language<input name="language"
                            value="{{ $profile?->language ?? 'Hindi' }}" required maxlength="60"></label><label
                        class="ex-field">Format<select name="size">
                            @foreach (config('growya_ai.sizes') as $size)
                                <option @selected($size === ($profile?->default_size ?? '1024x1024'))>{{ $size }}</option>
                            @endforeach
                        </select>
                    </label></div><label class="ex-field">Saved prompt
                    <textarea name="prompt" rows="4" required minlength="5" maxlength="8000"></textarea>
                </label><label class="ex-field">Things to avoid
                    <textarea name="negative_prompt" maxlength="2000"
                        placeholder="No extra jewellery, no wrong logo, no excessive glow…"></textarea>
                </label>
                <fieldset>
                    <legend>Reference images for this prompt (logo is included automatically)</legend>
                    @foreach ($data['assets']->where('kind', 'reference') as $asset)
                        <label class="ai-check"><input type="checkbox" name="reference_ids[]"
                                value="{{ $asset->id }}"> {{ $asset->label }}</label>
                    @endforeach
                </fieldset>
                <div class="ex-row"><button class="g-btn g-btn-primary" data-preset-save>Save new
                        prompt</button><button type="button" class="g-btn g-btn-secondary" data-preset-reset>Clear /
                        new prompt</button></div>
                <p data-form-error class="ai-error" role="alert"></p>
            </form>
        @endif
        <div class="ex-grid">
            @foreach ($data['presets'] as $preset)
                <article class="ai-plan">
                    <h3>{{ $preset->name }}</h3>
                    <p class="ex-note">{{ $preset->generation_type }} · {{ $preset->size }} ·
                        {{ $preset->language }}</p>
                    <p>{{ Str::limit($preset->prompt, 220) }}</p>
                    @if ($can('ai.settings.manage'))
                        <button type="button" class="g-btn g-btn-secondary"
                            data-edit-preset="{{ $preset->id }}">Edit prompt</button>
                        <form data-ai-form method="POST"
                            action="{{ route('extensions.ai.presets.delete', [$business, $preset]) }}">@csrf
                            @method('DELETE')<button class="g-btn g-btn-secondary">Delete</button>
                            <p data-form-error class="ai-error" role="alert"></p>
                        </form>
                    @endif
                </article>
            @endforeach
        </div>
    </section>
    <section id="ai-create" class="ex-card">
        <h2>4. Generate a caption or image</h2>
        <p class="ex-note">Your package controls the model and credit cost. Generation takes some time; the result
            appears here automatically when ready.</p>
        @if ($can('ai.use'))
            <form data-ai-form data-generation-form method="POST"
                action="{{ route('extensions.ai.store', $business) }}">@csrf<input name="request_key" type="hidden"
                    value="{{ (string) Str::uuid() }}">
                <div class="ex-grid"><label class="ex-field">Use package<select name="plan_request_id" required>
                            <option value="">Select an approved package</option>
                            @foreach ($ent['packs'] as $pack)
                                <option value="{{ $pack->id }}">#{{ $pack->id }}
                                    {{ $pack->plan_snapshot['name'] }} ·
                                    {{ max(0, $pack->plan_snapshot['credits'] - $pack->used_credits) }} credits</option>
                            @endforeach
                        </select>
                    </label><label class="ex-field">Generate<select name="generation_type">
                            <option value="image">Image / poster</option>
                            <option value="text">Caption / text</option>
                        </select></label><label class="ex-field">Saved prompt<select name="preset_id">
                            <option value="">Custom prompt</option>
                            @foreach ($data['presets'] as $preset)
                                <option value="{{ $preset->id }}">{{ $preset->name }}
                                    ({{ $preset->generation_type }})</option>
                            @endforeach
                        </select>
                    </label><label class="ex-field">Format (optional override)<select name="size">
                            <option value="">Use saved default</option>
                            @foreach (config('growya_ai.sizes') as $size)
                                <option>{{ $size }}</option>
                            @endforeach
                        </select>
                    </label></div>
                <p data-package-info class="ai-warning">Select a package to see its model and cost.</p><label
                    class="ex-field">What would you like today? (optional when using a saved prompt)
                    <textarea name="prompt" rows="4" maxlength="8000"
                        placeholder="Today’s offer, festival theme, product details or a completely new idea…"></textarea>
                </label>
                <details>
                    <summary>Choose reference images for this generation</summary><label class="ex-field">Reference
                        selection<select name="reference_mode">
                            <option value="saved">Use saved prompt references (or all brand references for a custom
                                prompt)</option>
                            <option value="selected">Use only the checked references below</option>
                        </select></label>
                    @foreach ($data['assets']->where('kind', 'reference') as $asset)
                        <label class="ai-check"><input type="checkbox" name="reference_ids[]"
                                value="{{ $asset->id }}"> {{ $asset->label }}</label>
                    @endforeach
                    <p class="ex-note">
                        Your logo is included automatically. With “only checked references”, no checked images means
                        logo only.</p>
                </details><label class="ai-check"><input name="vary_design" type="checkbox" value="1" checked>
                    Ask for a fresh design on every generation</label><button class="g-btn g-btn-primary"
                    @disabled(!$ent['packs']->count())>Generate creative</button>
                <p data-form-error class="ai-error" role="alert"></p>
            </form>
        @endif
        <div data-live-results aria-live="polite"></div>
        <script type="application/json" data-ai-packs>@json($ent['packs'])</script>
    </section>
    <section id="ai-history" class="ex-card">
        <h2>Your results</h2>
        <div class="ex-grid">
            @forelse($data['generations'] as $generation)
                <article class="ai-result" data-generation="{{ $generation->id }}"
                    data-status="{{ $generation->status }}">
                    <h3>{{ ucfirst($generation->generation_type) }} #{{ $generation->id }}</h3>
                    <p class="ex-note">{{ $generation->model }} · {{ $generation->credits_used }} credits</p><span
                        class="ex-status" data-result-status>{{ $generation->status }}</span>
                    <div data-result-output>
                        @if ($generation->output_json['text'] ?? null)
                            <p class="ex-output">{{ $generation->output_json['text'] }}</p><button type="button"
                                data-copy-caption class="g-btn g-btn-secondary">Copy caption</button>
                            @endif @foreach ($generation->ai_media as $media)
                                <img class="ai-preview"
                                    src="{{ route('extensions.ai.media', [$business, $media]) }}?inline=1"
                                    alt="Generated creative" loading="lazy"><a class="g-btn g-btn-secondary"
                                    href="{{ route('extensions.ai.media', [$business, $media]) }}">Download image</a>
                            @endforeach
                    </div>
                    <p data-result-error class="ai-error">{{ $generation->error }}</p>
                    <details>
                        <summary>Creative brief</summary>
                        <p class="ex-output">{{ $generation->prompt }}</p>
                    </details>
            </article>@empty<p>Your generated captions and images will appear here.</p>
            @endforelse
        </div>{{ $data['generations']->withQueryString()->links('pagination.growya') }}
    </section>
</div>
<script src="{{ asset('js/growya-ai.js') }}?v=20261020-ai3" data-navigate-once></script>
