@props(['name' => 'password', 'id' => null, 'label' => 'Password', 'autocomplete' => 'current-password', 'meter' => false, 'placeholder' => '••••••••'])
@php $id ??= $name; @endphp

{{-- Password with show/hide, and an optional strength meter for new passwords. --}}
<div x-data="{ show: false, value: '', get score() { let s = 0; if (this.value.length >= 8) s++; if (/[A-Za-z]/.test(this.value) && /\d/.test(this.value)) s++; if (this.value.length >= 12) s++; if (/[^A-Za-z0-9]/.test(this.value)) s++; return s; } }">
    <label for="{{ $id }}" class="field-label">{{ $label }}</label>
    <div class="relative">
        <input id="{{ $id }}" name="{{ $name }}" :type="show ? 'text' : 'password'" x-model="value" required autocomplete="{{ $autocomplete }}" placeholder="{{ $placeholder }}"
               {{ $attributes->class(['input pr-12', 'input-error' => $errors->has($name)]) }}>
        <button type="button" @click="show = !show" class="absolute right-2 top-1/2 grid h-9 w-9 -translate-y-1/2 place-items-center rounded-full text-plum-900/45 hover:bg-cream-100 hover:text-plum-900" :aria-label="show ? 'Hide password' : 'Show password'">
            <x-heroicon-o-eye class="h-5 w-5" x-show="!show" />
            <x-heroicon-o-eye-slash class="h-5 w-5" x-show="show" x-cloak />
        </button>
    </div>
    @if ($meter)
        <div class="mt-2 flex items-center gap-3" x-show="value.length" x-cloak>
            <div class="grid flex-1 grid-cols-4 gap-1.5">
                <template x-for="i in 4">
                    <span class="h-1.5 rounded-full transition-colors duration-300"
                          :class="score >= i ? (score <= 1 ? 'bg-rose-400' : score === 2 ? 'bg-gold-500' : 'bg-emerald-500') : 'bg-plum-900/10'"></span>
                </template>
            </div>
            <span class="w-16 text-right text-xs font-semibold" :class="score <= 1 ? 'text-rose-600' : score === 2 ? 'text-gold-700' : 'text-emerald-600'"
                  x-text="['Too short', 'Weak', 'Good', 'Strong', 'Excellent'][score]"></span>
        </div>
        <p class="hint">At least 8 characters, with letters and numbers.</p>
    @endif
    @error($name) <p class="error">{{ $message }}</p> @enderror
</div>
