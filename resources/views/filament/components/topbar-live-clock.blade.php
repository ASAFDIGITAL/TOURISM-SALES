@php
    $locale = app()->getLocale();
    $dayNames = match ($locale) {
        'ar' => ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'],
        'en' => ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
        default => ['יום א׳', 'יום ב׳', 'יום ג׳', 'יום ד׳', 'יום ה׳', 'יום ו׳', 'שבת'],
    };
    $initialDay = $dayNames[(int) now()->format('w')] ?? '';
    $initialDate = now()->format('d/m/Y');
    $initialTime = now()->format('H:i:s');
@endphp

<div
    wire:ignore
    class="ts-topbar-clock"
    x-data="{
        days: @js($dayNames),
        dayLabel: @js($initialDay),
        dateText: @js($initialDate),
        timeText: @js($initialTime),
        timer: null,
        pad(n) {
            return String(n).padStart(2, '0');
        },
        tick() {
            const now = new Date();
            try {
                const parts = new Intl.DateTimeFormat('en-US', {
                    timeZone: 'Asia/Jerusalem',
                    weekday: 'short',
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false,
                }).formatToParts(now);
                const get = (type) => (parts.find((p) => p.type === type) || {}).value || '';
                const wdMap = { Sun: 0, Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6 };
                const wdIdx = wdMap[get('weekday')];
                this.dayLabel = this.days[wdIdx !== undefined ? wdIdx : now.getDay()] || '';
                this.dateText = get('day') + '/' + get('month') + '/' + get('year');
                const hh = get('hour') === '24' ? '00' : get('hour');
                this.timeText = hh + ':' + get('minute') + ':' + get('second');
            } catch (e) {
                this.dayLabel = this.days[now.getDay()] || '';
                this.dateText = this.pad(now.getDate()) + '/' + this.pad(now.getMonth() + 1) + '/' + now.getFullYear();
                this.timeText = this.pad(now.getHours()) + ':' + this.pad(now.getMinutes()) + ':' + this.pad(now.getSeconds());
            }
        },
        init() {
            this.tick();
            this.timer = setInterval(() => this.tick(), 1000);
        },
        destroy() {
            if (this.timer) {
                clearInterval(this.timer);
            }
        }
    }"
>
    <span class="ts-topbar-clock-day" x-text="dayLabel">{{ $initialDay }}</span>
    <span class="ts-topbar-clock-date" dir="ltr" x-text="dateText">{{ $initialDate }}</span>
    <span class="ts-topbar-clock-sep" aria-hidden="true"></span>
    <span class="ts-topbar-clock-time" dir="ltr" x-text="timeText">{{ $initialTime }}</span>
</div>
