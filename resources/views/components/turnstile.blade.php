@props(['action'])
<div>
    @if (app(\App\Services\Turnstile::class)->enabled() && config('services.turnstile.site_key'))
        <div wire:ignore wire:key="turnstile-{{ $action }}"
            data-sitekey="{{ config('services.turnstile.site_key') }}" data-action="{{ $action }}"
            x-data="{
                widget: null,
                failed: false,
                async init() {
                    if (!window.semaponTurnstile) {
                        window.semaponTurnstile = new Promise((resolve, reject) => {
                            const script = document.createElement('script');
                            window.semaponTurnstileReady = () => {
                                delete window.semaponTurnstileReady;
                                resolve();
                            };
                            script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=semaponTurnstileReady';
                            script.onerror = () => {
                                delete window.semaponTurnstileReady;
                                delete window.semaponTurnstile;
                                reject();
                            };
                            document.head.appendChild(script);
                        });
                    }
                    try {
                        await window.semaponTurnstile;
                        if (!this.$el.isConnected) return;
                        this.widget = window.turnstile.render(this.$refs.container, {
                            sitekey: this.$el.dataset.sitekey,
                            action: this.$el.dataset.action,
                            theme: 'light',
                            size: 'flexible',
                            callback: token => { this.failed = false; this.$wire.set('captcha', token, false) },
                            'expired-callback': () => this.$wire.set('captcha', '', false),
                            'error-callback': () => { this.failed = true; this.$wire.set('captcha', '', false) }
                        });
                    } catch { this.failed = true }
                },
                destroy() {
                    if (this.widget !== null) window.turnstile.remove(this.widget);
                }
            }"
            x-on:reset-turnstile.window="if (widget !== null) window.turnstile.reset(widget)">
            <div x-ref="container"></div>
            <p x-cloak x-show="failed" role="alert" class="auth-error">Cloudflare gagal dimuat. Muat ulang halaman.</p>
        </div>
    @endif
    @error('captcha')
        <p role="alert" class="auth-error">{{ $message }}</p>
    @enderror
</div>
