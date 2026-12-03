@php
    $__brandName = (string) brand_name();
    $__brandLogo = \App\Support\Brand::logoUrl();
@endphp
<x-layouts.guest :title="__('Two-factor authentication')" page="auth-2fa">
    <div class="min-h-screen flex items-center justify-center bg-paper-50 px-4 py-10">
        <div class="w-full max-w-[420px]">
            <div class="flex items-center justify-center gap-2 mb-6">
                @if ($__brandLogo)
                    <img src="{{ $__brandLogo }}" alt="{{ $__brandName }}" class="h-8 w-auto">
                @else
                    <span class="font-serif text-[22px] text-ink-900">{{ $__brandName }}</span>
                @endif
            </div>

            <div class="bg-paper-0 border border-paper-200 rounded-2xl shadow-card p-6 sm:p-8">
                <div class="font-mono text-[10px] uppercase tracking-[0.18em] text-ink-500 mb-2">{{ __('Security check') }}</div>
                <h1 class="font-serif text-[26px] leading-tight text-ink-900">{{ __('Two-factor') }}
                    <span class="italic text-wa-deep">{{ __('authentication') }}</span>
                </h1>
                <p class="text-[13px] text-ink-600 mt-2">
                    {{ __('Open your authenticator app (Google Authenticator, Authy, …) and enter the current 6-digit code to finish signing in.') }}
                </p>

                @if ($errors->any())
                    <div class="mt-4 rounded-xl border border-accent-coral/40 bg-accent-coral/10 px-4 py-2.5 text-[12.5px] text-accent-coral">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('2fa.challenge.verify') }}" class="mt-5 space-y-4">
                    @csrf
                    <div>
                        <label for="code" class="block text-[12px] font-medium text-ink-700 mb-1.5">{{ __('6-digit code') }}</label>
                        <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                            pattern="[0-9]*" maxlength="6" autofocus required
                            class="w-full rounded-xl border border-paper-200 bg-paper-0 px-4 py-3 text-center text-[22px] tracking-[0.5em] font-mono text-ink-900 focus:outline-none focus:border-wa-deep"
                            placeholder="••••••">
                    </div>
                    <button type="submit"
                        class="w-full rounded-full bg-wa-deep hover:bg-wa-teal text-paper-0 text-[13px] font-semibold py-3 transition">{{ __('Verify & sign in') }}</button>
                </form>

                <div class="mt-4 text-center">
                    <a href="{{ route('login') }}" class="text-[12px] text-ink-500 hover:text-ink-800">{{ __('← Back to sign in') }}</a>
                </div>
            </div>
        </div>
    </div>
</x-layouts.guest>
