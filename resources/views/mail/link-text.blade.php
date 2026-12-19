{{ $mailSubject }}

{{ $intro }}
@if ($actionUrl)

{{ $actionText }}: {{ $actionUrl }}
@endif
@if ($outro)

{{ $outro }}
@endif
