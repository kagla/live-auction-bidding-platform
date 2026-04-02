@props(['endsAt'])

<div
    x-data="countdown('{{ $endsAt }}')"
    x-init="start()"
    class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold"
    :class="{
        'bg-gray-200 text-gray-600': ended,
        'bg-red-100 text-red-700 animate-pulse': !ended && urgent,
        'bg-yellow-100 text-yellow-800': !ended && !urgent
    }"
>
    <span x-text="display"></span>
</div>

@once
@push('scripts')
<script>
if (!window._countdownRegistered) {
    window._countdownRegistered = true;
    document.addEventListener('alpine:init', () => {
        Alpine.data('countdown', (endsAt) => ({
            endsAt: new Date(endsAt),
            display: '--:--:--',
            ended: false,
            urgent: false,
            interval: null,
            start() {
                this.tick();
                this.interval = setInterval(() => this.tick(), 1000);
            },
            tick() {
                const now = new Date();
                const diff = Math.floor((this.endsAt - now) / 1000);
                if (diff <= 0) {
                    this.display = '00:00:00';
                    this.ended = true;
                    this.urgent = false;
                    if (this.interval) clearInterval(this.interval);
                    return;
                }
                this.ended = false;
                this.urgent = diff <= 300;
                const h = String(Math.floor(diff / 3600)).padStart(2, '0');
                const m = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
                const s = String(diff % 60).padStart(2, '0');
                this.display = `${h}:${m}:${s}`;
            },
            destroy() {
                if (this.interval) clearInterval(this.interval);
            }
        }));
    });
}
</script>
@endpush
@endonce
