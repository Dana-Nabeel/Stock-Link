{{-- Fixed text only: nothing a visitor typed appears in this mail (sec_13_attempt_email_has_no_visitor_text). --}}
<!DOCTYPE html>
<html lang="ar">
    <body style="font-family: Tahoma, Arial, sans-serif; color: #0B2540;">
        @foreach (['ar' => 'rtl', 'en' => 'ltr'] as $language => $direction)
            <div dir="{{ $direction }}" lang="{{ $language }}" style="margin-block-end: 24px;">
                <p>{{ trans('identity.mail.reapplication.body', [], $language) }}</p>
                <p><a href="{{ $link }}">{{ trans('identity.mail.reapplication.action', [], $language) }}</a></p>
                <p style="color: #4F5E72;">{{ trans('identity.mail.reapplication.footer', [], $language) }}</p>
            </div>
        @endforeach
    </body>
</html>
