<thead class="border-top">
    <tr>
        <th>{{ __('Owner') }}</th>
        <th>{{ __('City') }}</th>
        <th>{{ __('Region') }}</th>
        <th>{{ __('Address') }}</th>
        <th>{{ __('Location') }}</th>
        <th>{{ __('Created At') }}</th>
    </tr>
</thead>
<tbody>
@foreach ($data as $model)
    <tr>
        <td>
            <div class="fw-medium">{{ $model->ownerLabel() ?? '—' }}</div>
            <small class="text-muted">{{ $model->ownerTypeLabel() ?? __('Deleted') }}</small>
        </td>
        <td>{{ $model->city?->nameLang($admin_language) }}</td>
        <td>{{ $model->region?->nameLang($admin_language) ?? '—' }}</td>
        <td>{{ $model->address ?? '—' }}</td>
        <td>
            @if ($model->latitude !== null && $model->longitude !== null)
                <a href="https://www.google.com/maps?q={{ $model->latitude }},{{ $model->longitude }}" target="_blank" rel="noopener">
                    <i class="ti ti-map-pin me-1"></i>{{ $model->latitude }}, {{ $model->longitude }}
                </a>
            @else
                —
            @endif
        </td>
        <td>{{ $model->created_at?->toDateString() }}</td>
    </tr>
@endforeach
</tbody>
