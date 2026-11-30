<!DOCTYPE html>
<html lang="es">
<body style="margin:0;background:#f5f2ff;font-family:Arial,sans-serif;color:#2e1065;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:16px;padding:28px;">
                    <tr>
                        <td>
                            <div style="font-size:12px;letter-spacing:.16em;text-transform:uppercase;color:#7c3aed;">Neurobiz</div>
                            <h1 style="margin:8px 0 12px;font-size:22px;">{{ $headline }}</h1>
                            <p style="margin:0 0 16px;line-height:1.5;">{{ $intro }}</p>
                            @foreach ($lines as $line)
                                <p style="margin:0 0 8px;line-height:1.5;">{{ $line }}</p>
                            @endforeach
                            @if ($actionUrl)
                                <p style="margin:20px 0 0;">
                                    <a href="{{ $actionUrl }}" style="display:inline-block;background:#7c3aed;color:#ffffff;text-decoration:none;padding:10px 16px;border-radius:10px;">{{ $actionText }}</a>
                                </p>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
