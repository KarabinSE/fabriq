@component('mail::message')
# Supportärende

Skickat från sidan: {{ $diagnostics['route']['routeName'] }}

@component('mail::button', ['url' => $diagnostics['route']['routeName']])
Gå till sidan
@endcomponent

## Beskrivning

{{ $description }}

Tekniska uppgifter bifogas som `support-diagnostics.json` och `support-axios-errors.json`.
@endcomponent
