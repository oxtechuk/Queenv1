<div class="qs-swatches">
    @foreach ($presets ?? [] as $presetKey => $palette)
        <div class="qs-swatches__item">
            <div class="qs-swatches__colors">
                @foreach (['primary', 'accent', 'danger', 'surface', 'sand'] as $tone)
                    <span style="background-color: {{ $palette[$tone] }}"></span>
                @endforeach
            </div>
            <span class="qs-swatches__label">{{ __("admin.appearance.presets.{$presetKey}") }}</span>
        </div>
    @endforeach
</div>
