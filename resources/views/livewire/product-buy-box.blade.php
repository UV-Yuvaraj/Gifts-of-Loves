@php
    use App\Enums\FieldType;
    $offer = $this->offer;
    $product = $this->product;
    $textFields = $fields->whereIn('type', [FieldType::Text, FieldType::Textarea]);
    $hasPreview = $fields->contains(fn ($f) => $f->type === FieldType::Text);
    $step = 0;
@endphp

<div class="space-y-6" x-data="{ uploading: false, progress: 0 }"
     x-on:livewire-upload-start="uploading = true; progress = 0"
     x-on:livewire-upload-progress="progress = $event.detail.progress"
     x-on:livewire-upload-finish="uploading = false"
     x-on:livewire-upload-error="uploading = false">

    {{-- ── Price ─────────────────────────────────────────────── --}}
    <div>
        <div class="flex flex-wrap items-center gap-3">
            <x-shop.price :offer="$offer" size="lg" />
            @if ($offer->hasOffer())
                <span class="inline-flex items-center gap-1.5 rounded-full bg-gradient-to-r from-rose-600 to-rose-500 px-3 py-1 text-xs font-bold text-white shadow-glow">
                    <x-heroicon-m-sparkles class="h-3.5 w-3.5" /> {{ $offer->offerLabel }}
                </span>
            @endif
        </div>
        <p class="mt-1 text-xs text-plum-900/55">
            {{ \App\Models\Setting::bool('gst_inclusive') ? 'Inclusive of all taxes' : '+ GST at checkout' }}
            @if ($offer->was()) · You save {{ inr($offer->was() - $offer->final, false) }} @endif
        </p>
    </div>

    {{-- ── Options (size, gift box…) ─────────────────────────── --}}
    @foreach ($groups as $group)
        <fieldset>
            <legend class="mb-2.5 flex items-center gap-2 text-sm font-semibold">
                {{ $group['name'] }}
                @php $picked = collect($group['values'])->firstWhere('id', $choice[$group['id']] ?? null); @endphp
                @if ($picked) <span class="font-normal text-plum-900/55">· {{ $picked['value'] }}</span> @endif
            </legend>
            {{-- Optimistic: the chip lights up at once (pickOne in app.js); price and stock follow from the server. --}}
            <div class="flex flex-wrap gap-2" x-data="pickOne(v => $wire.$set('choice.{{ $group['id'] }}', Number(v)))" data-picked="{{ $choice[$group['id']] ?? '' }}">
                @foreach ($group['values'] as $value)
                    @php $available = $this->isAvailable($group['id'], $value['id']); $on = (int) ($choice[$group['id']] ?? 0) === $value['id']; @endphp
                    <button type="button" @click="pick({{ $value['id'] }})" aria-pressed="{{ $on ? 'true' : 'false' }}" :aria-pressed="is({{ $value['id'] }})"
                            @class([
                                'relative min-w-[3.5rem] rounded-2xl px-4 py-2.5 text-sm font-semibold ring-1 transition',
                                'aria-pressed:bg-plum-900 aria-pressed:text-white aria-pressed:no-underline aria-pressed:shadow-lg aria-pressed:shadow-plum-900/20 aria-pressed:ring-0',
                                'bg-white text-plum-900 ring-plum-900/10 aria-[pressed=false]:hover:ring-rose-300' => $available,
                                'bg-white/60 text-plum-900/35 ring-dashed ring-plum-900/10 line-through' => ! $available,
                            ])>
                        {{ $value['value'] }}
                    </button>
                @endforeach
            </div>
        </fieldset>
    @endforeach
    @error('choice') <p class="error">{{ $message }}</p> @enderror

    {{-- ── Personalise ───────────────────────────────────────── --}}
    @if ($fields->isNotEmpty())
        <section x-data="{ words: {} }" class="relative overflow-hidden rounded-4xl bg-gradient-to-br from-white via-white to-rose-50/70 p-5 shadow-card ring-1 ring-rose-100 sm:p-6">
            <div class="pointer-events-none absolute -right-10 -top-10 h-40 w-40 rounded-full bg-rose-200/40 blur-2xl"></div>
            <div class="relative flex items-center justify-between gap-3">
                <div>
                    <p class="eyebrow">Make it theirs</p>
                    <h3 class="font-display text-xl font-semibold">Personalise your gift</h3>
                </div>
                <span class="font-script text-2xl text-rose-500 -rotate-6">with love ♥</span>
            </div>

            {{-- Live keepsake preview of the words they type --}}
            @if ($hasPreview)
                <div class="relative mt-5" x-data="{ get text() { return Object.values(words).filter(Boolean).join(' · ') } }">
                    <div class="relative mx-auto flex h-28 max-w-sm items-center justify-center overflow-hidden rounded-[2rem] bg-gradient-to-br from-gold-200 via-gold-100 to-gold-300 shadow-[inset_0_2px_0_rgba(255,255,255,.7),0_18px_40px_-18px_rgba(167,122,44,.7)]">
                        <span class="absolute left-5 top-1/2 h-4 w-4 -translate-y-1/2 rounded-full bg-cream-100 shadow-[inset_0_2px_3px_rgba(0,0,0,.25)]"></span>
                        <span class="pointer-events-none absolute inset-0 bg-[repeating-linear-gradient(100deg,transparent_0_14px,rgba(255,255,255,.18)_14px_16px)]"></span>
                        <p class="relative max-w-[78%] truncate px-4 text-center font-script text-4xl leading-none text-gold-700 drop-shadow-[0_1px_0_rgba(255,255,255,.7)]"
                           x-text="text || 'Your words here'" :class="!text && 'opacity-40'"></p>
                    </div>
                    <p class="mt-2 text-center text-[0.7rem] text-plum-900/45">A preview of your words. Our artisans hand-finish every piece.</p>
                </div>
            @endif

            <div class="relative mt-6 space-y-5">
                @foreach ($fields as $field)
                    @php $step++; $key = $field->id; @endphp
                    <div wire:key="field-{{ $key }}">
                        <label for="f{{ $key }}" class="field-label flex items-center gap-2">
                            <span class="grid h-6 w-6 place-items-center rounded-full bg-plum-900 text-[0.7rem] font-bold text-white">{{ $step }}</span>
                            {{ $field->label }}
                            @if ($field->is_required) <span class="text-rose-500">*</span> @else <span class="text-xs font-normal text-plum-900/45">(optional)</span> @endif
                        </label>

                        @switch($field->type)
                            @case(FieldType::Text)
                                <div x-data="{ len: 0, max: {{ $field->max_length ?: 40 }} }" class="relative">
                                    <input id="f{{ $key }}" type="text" data-preview wire:model.blur="answers.{{ $key }}"
                                           x-on:input="len = $event.target.value.length; words[{{ $key }}] = $event.target.value"
                                           x-init="len = $el.value.length; words[{{ $key }}] = $el.value"
                                           maxlength="{{ $field->max_length ?: 40 }}" placeholder="{{ $field->help_text ?: 'e.g. Ananya' }}"
                                           @class(['input pr-16 text-base', 'input-error' => $errors->has("answers.$key")])>
                                    <span class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-xs font-semibold tabular-nums" :class="len >= max ? 'text-rose-600' : 'text-plum-900/40'" x-text="`${len}/${max}`"></span>
                                </div>
                                @break

                            @case(FieldType::Textarea)
                                <div x-data="{ len: 0, max: {{ $field->max_length ?: 500 }} }">
                                    <textarea id="f{{ $key }}" rows="3" wire:model.blur="answers.{{ $key }}" x-on:input="len = $event.target.value.length"
                                              maxlength="{{ $field->max_length ?: 500 }}" placeholder="{{ $field->help_text ?: 'Write a message from the heart…' }}"
                                              @class(['input resize-none', 'input-error' => $errors->has("answers.$key")])></textarea>
                                    <p class="mt-1 text-right text-xs tabular-nums text-plum-900/40" x-text="`${len}/${max}`"></p>
                                </div>
                                @break

                            @case(FieldType::Select)
                                <div class="grid grid-cols-2 gap-2" x-data="pickOne(v => $wire.$set('answers.{{ $key }}', v))" data-picked="{{ $answers[$key] ?? '' }}">
                                    @foreach ($field->options ?? [] as $option)
                                        @php $on = ($answers[$key] ?? null) === $option['label']; @endphp
                                        <button type="button" @click="pick(@js($option['label']))" aria-pressed="{{ $on ? 'true' : 'false' }}" :aria-pressed="is(@js($option['label']))"
                                                class="group flex items-center justify-between gap-2 rounded-2xl bg-white px-4 py-3 text-left text-sm ring-1 ring-plum-900/10 transition aria-[pressed=false]:hover:ring-rose-300 aria-pressed:bg-plum-900 aria-pressed:text-white aria-pressed:shadow-lg aria-pressed:ring-0">
                                            <span class="font-semibold">{{ $option['label'] }}</span>
                                            @if ((float) ($option['extra_price'] ?? 0) > 0)
                                                <span class="text-xs font-bold text-rose-600 group-aria-pressed:text-gold-200">+{{ inr($option['extra_price'], false) }}</span>
                                            @endif
                                        </button>
                                    @endforeach
                                </div>
                                @break

                            @case(FieldType::Date)
                                <input id="f{{ $key }}" type="date" min="{{ \App\Livewire\ProductBuyBox::EARLIEST_DATE }}" max="{{ \App\Livewire\ProductBuyBox::latestDate() }}" wire:model.blur="answers.{{ $key }}" @class(['input', 'input-error' => $errors->has("answers.$key")])>
                                @break

                            @case(FieldType::Photo)
                                @php
                                    $max = max(1, (int) ($field->max_files ?: 1));
                                    $files = $photos[$key] ?? [];
                                @endphp
                                <div x-data="{ over: false }"
                                     x-on:dragover.prevent="over = true" x-on:dragleave.prevent="over = false"
                                     x-on:drop.prevent="over = false; $refs.picker.files = $event.dataTransfer.files; $refs.picker.dispatchEvent(new Event('change'))">
                                    <label for="f{{ $key }}"
                                           :class="over ? 'border-rose-400 bg-rose-50' : 'border-plum-900/15 bg-white/70 hover:border-rose-300 hover:bg-rose-50/40'"
                                           class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-3xl border-2 border-dashed px-6 py-7 text-center transition">
                                        <span class="grid h-12 w-12 place-items-center rounded-2xl bg-gradient-to-br from-rose-400 to-rose-600 text-white shadow-glow">
                                            <x-heroicon-o-camera class="h-6 w-6" />
                                        </span>
                                        <span class="text-sm font-semibold">Drop your photos here or <span class="text-rose-600 underline underline-offset-4">browse</span></span>
                                        <span class="text-xs text-plum-900/50">
                                            {{ $field->help_text ?: 'Clear, well-lit photos print best.' }} · JPG, PNG or HEIC · up to 10 MB each ·
                                            {{ $field->min_files && $field->min_files > 1 ? $field->min_files.'–' : 'up to ' }}{{ $max }} {{ \Illuminate\Support\Str::plural('photo', $max) }}
                                        </span>
                                    </label>
                                    <input id="f{{ $key }}" x-ref="picker" type="file" class="sr-only" accept="image/*,.heic,.heif"
                                           wire:model="photos.{{ $key }}" @if ($max > 1) multiple @endif>

                                    <div x-show="uploading" x-cloak class="mt-3 h-1.5 overflow-hidden rounded-full bg-rose-100">
                                        <div class="h-full rounded-full bg-gradient-to-r from-rose-400 to-gold-400 transition-all" :style="`width: ${progress}%`"></div>
                                    </div>

                                    @if (count($files))
                                        <div class="mt-3 grid grid-cols-4 gap-2 sm:grid-cols-5">
                                            @foreach ($files as $i => $file)
                                                <div wire:key="ph-{{ $key }}-{{ $i }}" x-data="{ gone: false }" x-show="! gone" class="group relative aspect-square overflow-hidden rounded-2xl bg-cream-200 ring-1 ring-plum-900/5">
                                                    @php try { $preview = $file->temporaryUrl(); } catch (\Throwable) { $preview = null; } @endphp
                                                    @if ($preview)
                                                        <img src="{{ $preview }}" alt="" class="h-full w-full object-cover">
                                                    @else
                                                        <span class="grid h-full w-full place-items-center text-[0.65rem] font-bold uppercase text-plum-900/50">{{ $file->getClientOriginalExtension() }}</span>
                                                    @endif
                                                    <button type="button" @click="gone = true; $wire.removePhoto({{ $key }}, {{ $i }}).finally(() => gone = false)" aria-label="Remove photo"
                                                            class="absolute right-1 top-1 grid h-6 w-6 place-items-center rounded-full bg-plum-950/70 text-white opacity-0 transition group-hover:opacity-100 focus:opacity-100">
                                                        <x-heroicon-m-x-mark class="h-3.5 w-3.5" />
                                                    </button>
                                                </div>
                                            @endforeach
                                        </div>
                                        <p class="mt-2 text-xs font-semibold text-emerald-600">{{ count($files) }} of {{ $max }} {{ \Illuminate\Support\Str::plural('photo', $max) }} added ✓</p>
                                    @endif
                                </div>
                                @error("photos.$key") <p class="error">{{ $message }}</p> @enderror
                                @error("photos.$key.*") <p class="error">{{ $message }}</p> @enderror
                                @break
                        @endswitch

                        @if ($field->type !== FieldType::Photo && $field->help_text && $field->type !== FieldType::Text)
                            <p class="hint">{{ $field->help_text }}</p>
                        @endif
                        @error("answers.$key") <p class="error">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ── Stock note ────────────────────────────────────────── --}}
    <div class="flex flex-wrap items-center gap-2 text-sm">
        @if ($product->is_made_to_order)
            <span class="inline-flex items-center gap-1.5 rounded-full bg-gold-100 px-3 py-1.5 font-semibold text-gold-700"><x-heroicon-m-paint-brush class="h-4 w-4" /> Handmade to order · ready in {{ $product->production_days ?: 3 }} days</span>
        @elseif ($stock === 0)
            <span class="inline-flex items-center gap-1.5 rounded-full bg-plum-900 px-3 py-1.5 font-semibold text-white">Sold out, back soon</span>
        @elseif ($stock !== null && $stock <= 5)
            <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3 py-1.5 font-semibold text-rose-700"><span class="h-2 w-2 animate-pulse rounded-full bg-rose-500"></span> Only {{ $stock }} left</span>
        @else
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1.5 font-semibold text-emerald-700"><span class="h-2 w-2 rounded-full bg-emerald-500"></span> In stock, ships in 1 day</span>
        @endif
    </div>

    {{-- ── Quantity + buttons ────────────────────────────────── --}}
    {{-- Optimistic: the number and the button price change at once; the server confirms (buyQty in app.js). --}}
    <div class="flex flex-wrap items-stretch gap-3" x-data="buyQty" data-qty="{{ $qty }}" data-max="{{ min($stock ?? 20, 20) }}" data-unit="{{ $offer->final }}">
        <div class="flex items-center rounded-full bg-white p-1 ring-1 ring-plum-900/10">
            <button type="button" @click="change(-1)" class="grid h-10 w-10 place-items-center rounded-full hover:bg-cream-100" aria-label="Fewer"><x-heroicon-m-minus class="h-4 w-4" /></button>
            <span class="w-8 text-center font-semibold tabular-nums" aria-live="polite" x-text="qty">{{ $qty }}</span>
            <button type="button" @click="change(1)" class="grid h-10 w-10 place-items-center rounded-full hover:bg-cream-100" aria-label="More"><x-heroicon-m-plus class="h-4 w-4" /></button>
        </div>

        <button type="button" wire:click="addToCart" wire:loading.attr="disabled" x-bind:disabled="uploading" @disabled($stock === 0)
                class="btn-primary btn-lg flex-1">
            <span wire:loading.remove wire:target="addToCart"><x-heroicon-o-shopping-bag class="h-5 w-5" /></span>
            <svg wire:loading wire:target="addToCart" class="h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
            <span>Add to cart · <span class="transition-opacity" :class="confirming && 'opacity-70'" x-text="$inr(Number($root.dataset.unit) * qty)">{{ inr($offer->final * $qty, false) }}</span></span>
        </button>
        <button type="button" wire:click="addToCart(true)" wire:loading.attr="disabled" x-bind:disabled="uploading" @disabled($stock === 0)
                class="btn-dark btn-lg w-full sm:w-auto">
            Buy now <x-heroicon-m-arrow-right class="h-4 w-4" />
        </button>
    </div>
    @error('qty') <p class="error">{{ $message }}</p> @enderror

    {{-- ── Delivery check ────────────────────────────────────── --}}
    <div class="rounded-3xl bg-white/70 p-4 ring-1 ring-plum-900/5">
        <form wire:submit="checkPincode" class="flex items-center gap-2">
            <x-heroicon-o-map-pin class="h-5 w-5 shrink-0 text-rose-500" />
            <label for="pin" class="sr-only">Delivery pincode</label>
            <input id="pin" wire:model="pincode" inputmode="numeric" maxlength="6" placeholder="Enter pincode for delivery date"
                   class="min-w-0 flex-1 border-0 bg-transparent p-1 text-sm font-medium placeholder:text-plum-900/40 focus:ring-0">
            <button class="rounded-full px-4 py-2 text-sm font-bold text-rose-600 hover:bg-rose-50">Check</button>
        </form>
        @error('pincode') <p class="error ml-7">{{ $message }}</p> @enderror
        @if ($pincodeResult)
            <ul class="ml-7 mt-2 space-y-1.5 text-sm">
                <li class="flex items-center gap-2"><x-heroicon-m-truck class="h-4 w-4 text-emerald-600" /> Delivered by <strong>{{ $pincodeResult['date'] }}</strong>
                    · {{ $pincodeResult['shipping'] > 0 ? inr($pincodeResult['shipping'], false).' delivery' : 'Free delivery' }}</li>
                <li class="flex items-center gap-2 text-plum-900/70">
                    @if ($pincodeResult['cod']) <x-heroicon-m-banknotes class="h-4 w-4 text-emerald-600" /> Cash on delivery available
                    @else <x-heroicon-m-credit-card class="h-4 w-4 text-plum-900/40" /> Prepaid only (UPI, cards, net banking) @endif
                </li>
                @if ($pincodeResult['open_box'])
                    <li class="flex items-center gap-2 text-plum-900/70"><x-heroicon-m-cube-transparent class="h-4 w-4 text-emerald-600" /> Open-box delivery: check it before you accept</li>
                @endif
            </ul>
        @endif
    </div>
</div>
