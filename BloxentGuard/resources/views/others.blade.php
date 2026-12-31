@forelse ($others as $one)
    <p style="padding-block: .5rem"><b>{{ $one->email }}</b><br><span style="opacity: .75">{{ trim($one->name) }}. Services: {{ $one->services_count }}. Since {{ $one->created_at?->isoFormat('LL') }}</span></p>
@empty
    <p>We know of none.</p>
@endforelse
