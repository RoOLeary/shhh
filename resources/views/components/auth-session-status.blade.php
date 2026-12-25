@props([
    'status',
])

@if ($status)
    <div {{ $attributes->merge(['class' => 'font-medium text-sm text-rnal-dark']) }}>
        {{ $status }}
    </div>
@endif
