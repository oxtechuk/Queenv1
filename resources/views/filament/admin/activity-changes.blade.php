@php
    $changes = $getState();
    $new = collect($changes?->get('attributes') ?? []);
    $old = collect($changes?->get('old') ?? []);
    $fields = $new->keys()->merge($old->keys())->unique()->values();
    $display = fn ($value) => is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (is_bool($value) ? ($value ? 'true' : 'false') : ($value ?? '—'));
@endphp

@if ($fields->isEmpty())
    <span class="text-sm text-gray-500">—</span>
@else
    <div class="qs-activity-changes">
        <table>
            <thead>
                <tr>
                    <th>{{ __('admin.activity.fields.field') }}</th>
                    <th>{{ __('admin.activity.fields.old') }}</th>
                    <th>{{ __('admin.activity.fields.new') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($fields as $field)
                    <tr>
                        <td class="qs-activity-changes__field">{{ $field }}</td>
                        <td class="qs-activity-changes__old">{{ \Illuminate\Support\Str::limit((string) $display($old->get($field)), 200) }}</td>
                        <td class="qs-activity-changes__new">{{ \Illuminate\Support\Str::limit((string) $display($new->get($field)), 200) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
