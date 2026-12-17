{{-- "Send a new code", with a friendly countdown before it can be used. --}}
<form method="post" action="{{ route('otp.resend') }}" class="mt-6 text-center text-sm"
      x-data="{ wait: {{ (int) $wait }}, init() { const t = setInterval(() => { if (this.wait > 0) this.wait--; else clearInterval(t) }, 1000) } }">
    @csrf
    <input type="hidden" name="purpose" value="{{ $purpose }}">
    <span class="text-plum-900/55">Didn't get it? Check spam, or</span>
    <button class="font-semibold text-rose-600 hover:underline disabled:cursor-not-allowed disabled:text-plum-900/35 disabled:no-underline" :disabled="wait > 0">
        <span x-show="wait <= 0">send a new code</span>
        <span x-show="wait > 0" x-cloak>send again in <span x-text="wait" class="tabular-nums"></span>s</span>
    </button>
</form>
