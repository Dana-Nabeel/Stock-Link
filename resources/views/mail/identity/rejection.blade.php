{{-- The reason is the only typed text here, printed escaped with {{ }} and never as a link (sec_14_mail_escapes_markdown_in_reason). --}}
<!DOCTYPE html>
<html lang="ar">
    <body style="font-family: Tahoma, Arial, sans-serif; color: #0B2540;">
        @foreach (['ar' => 'rtl', 'en' => 'ltr'] as $language => $direction)
            <div dir="{{ $direction }}" lang="{{ $language }}" style="margin-block-end: 24px;">
                <p>{{ trans('identity.mail.rejection.body', [], $language) }}</p>
                <p style="white-space: pre-line; padding: 12px; background: #F4F6F8; border-radius: 8px;">{{ $reason }}</p>
                <p>{{ trans('identity.mail.rejection.again', [], $language) }}</p>
                <p><a href="{{ $link }}">{{ trans('identity.mail.rejection.action', [], $language) }}</a></p>
            </div>
        @endforeach
    </body>
</html>
