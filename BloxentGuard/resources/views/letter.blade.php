@php $align = app()->getLocale() === 'ar' ? 'direction: rtl; text-align: right' : 'text-align: left'; @endphp
<x-mail.layout>
<div style="{{ $align }}">
<h1>{{ __("bxguard::t.mail_{$what}_subject", ['shop' => config('app.name')]) }}</h1>
<p>{{ __("bxguard::t.mail_{$what}_text", ['shop' => config('app.name'), 'minutes' => $given['minutes'] ?? '', 'day' => $given['day'] ?? '']) }}</p>
@isset ($given['code'])
<p style="direction: ltr; font-size: 30px; font-weight: 700; letter-spacing: 6px; {{ app()->getLocale() === 'ar' ? 'text-align: right' : '' }}">{{ $given['code'] }}</p>
@endisset
@isset ($given['url'])
<div class="action"><a class="button button-blue" href="{{ $given['url'] }}">{{ __("bxguard::t.mail_{$what}_button") }}</a></div>
@endisset
@if (in_array($what, ['code', 'link'], true))
<p style="font-size: 13px">{{ __("bxguard::t.mail_{$what}_not_you") }}@if (! empty($given['ip'])) {{ __('bxguard::t.mail_from') }} <span dir="ltr">{{ $given['ip'] }}</span>.@endif</p>
@endif
</div>
</x-mail.layout>
