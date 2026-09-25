<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Akun SENTRA</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f7f6;font-family:'Segoe UI',Arial,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:28px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e5e7eb;">
                    <tr>
                        <td style="background:linear-gradient(135deg,#52AE77,#5270AD);padding:24px 28px;color:#ffffff;">
                            <div style="font-size:18px;font-weight:700;letter-spacing:0.3px;">SENTRA Kabupaten Nganjuk</div>
                            <div style="font-size:13px;opacity:0.92;margin-top:4px;">Verifikasi Pendaftaran Akun Aplikasi Mobile</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 12px;font-size:15px;">Halo, <strong>{{ $nama }}</strong>,</p>
                            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#4b5563;">
                                Terima kasih telah mendaftar di aplikasi mobile SENTRA. Masukkan kode OTP 6 digit berikut untuk mengaktifkan akun Anda:
                            </p>
                            <div style="text-align:center;margin:20px 0 22px;">
                                <div style="display:inline-block;padding:14px 28px;border-radius:12px;background:#f0fdf4;border:1.5px dashed #1f5c42;font-size:30px;font-weight:800;letter-spacing:8px;color:#1f5c42;">
                                    {{ $otp }}
                                </div>
                            </div>
                            <p style="margin:0 0 12px;font-size:13px;line-height:1.6;color:#4b5563;">
                                Kode ini berlaku selama <strong>{{ $expiryMinutes }} menit</strong> dan hanya dapat digunakan satu kali.
                            </p>
                            <p style="margin:0;font-size:12.5px;line-height:1.6;color:#6b7280;">
                                Demi keamanan, jangan bagikan kode OTP ini kepada siapa pun. Jika Anda tidak merasa mendaftar di SENTRA, silakan abaikan email ini.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#f9fafb;padding:14px 28px;border-top:1px solid #e5e7eb;font-size:12px;color:#6b7280;text-align:center;">
                            Layanan Dinsos &amp; PPA Kabupaten Nganjuk &bull; Email otomatis, mohon tidak membalas.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
