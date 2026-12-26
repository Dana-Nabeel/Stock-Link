{{-- Fixed text only: no applicant field and no password in this mail (domain invariant 27). --}}
<!DOCTYPE html>
<html lang="ar">
    <body style="font-family: Tahoma, Arial, sans-serif; color: #0B2540;">
        @foreach (['ar' => 'rtl', 'en' => 'ltr'] as $language => $direction)
            <div dir="{{ $direction }}" lang="{{ $language }}" style="margin-block-end: 24px;">
                <p>{{ trans('identity.mail.approval.body', [], $language) }}</p>
                <p><a href="{{ $link }}">{{ trans('identity.mail.approval.action', [], $language) }}</a></p>
                <p style="color: #4F5E72;">{{ trans('identity.mail.approval.footer', [], $language) }}</p>
            </div>
        @endforeach
    </body>
</html>
