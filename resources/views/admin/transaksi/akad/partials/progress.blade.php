<div style="min-width: 140px;" aria-label="{{ $label }}">
    @if ($percentage === null)
        <span class="text-muted">Belum ada data</span>
        <div class="progress mt-1" style="height: 10px;" aria-hidden="true"></div>
    @else
        <span class="font-weight-bold">{{ str_replace('.', ',', (string) $percentage) }}%</span>
        <div class="progress mt-1" style="height: 10px;">
            <div class="progress-bar {{ $percentage == 100 ? 'bg-success' : $color }}"
                role="progressbar" style="width: {{ $percentage }}%;"
                aria-valuenow="{{ $percentage }}" aria-valuemin="0" aria-valuemax="100"
                aria-label="{{ $label }}"></div>
        </div>
    @endif
</div>
