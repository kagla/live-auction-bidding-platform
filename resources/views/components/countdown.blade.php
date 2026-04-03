@props(['endsAt'])

@php
    $endsAtCarbon = \Carbon\Carbon::parse($endsAt);
    $diff = max(0, $endsAtCarbon->diffInSeconds(now(), false) * -1);
    $days = intdiv((int)$diff, 86400);
    $h = str_pad(intdiv((int)$diff % 86400, 3600), 2, '0', STR_PAD_LEFT);
    $m = str_pad(intdiv((int)$diff % 3600, 60), 2, '0', STR_PAD_LEFT);
    $s = str_pad((int)$diff % 60, 2, '0', STR_PAD_LEFT);
    $initialDisplay = $diff > 0 ? ($days > 0 ? "{$days}일 {$h}:{$m}:{$s}" : "{$h}:{$m}:{$s}") : '종료';
    $isUrgent = $diff > 0 && $diff <= 300;
    $isEnded = $diff <= 0;
@endphp

<div
    x-data="countdown('{{ $endsAt }}')"
    x-init="start()"
    class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold {{ $isEnded ? 'bg-gray-200 text-gray-600' : ($isUrgent ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-800') }}"
    :class="{
        'bg-gray-200 text-gray-600': ended,
        'bg-red-100 text-red-700': !ended && urgent,
        'bg-yellow-100 text-yellow-800': !ended && !urgent
    }"
>
    <span x-text="display">{{ $initialDisplay }}</span>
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
                const days = Math.floor(diff / 86400);
                const h = String(Math.floor((diff % 86400) / 3600)).padStart(2, '0');
                const m = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
                const s = String(diff % 60).padStart(2, '0');
                this.display = days > 0 ? `${days}일 ${h}:${m}:${s}` : `${h}:${m}:${s}`;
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
