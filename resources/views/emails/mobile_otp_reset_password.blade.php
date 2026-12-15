<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kode OTP Reset Kata Sandi - SENTRA</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f7f6;font-family:'Segoe UI',Arial,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:28px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e5e7eb;">
                    <tr>
                        <td style="background:linear-gradient(135deg,#52AE77 0%,#5270AD 100%);padding:24px 28px;text-align:center;">
                            <div style="font-size:20px;font-weight:800;letter-spacing:1px;color:#ffffff;">SENTRA</div>
                            <div style="font-size:12px;color:rgba(255,255,255,0.92);margin-top:4px;">Layanan Dinas Sosial &amp; PPA Kabupaten Nganjuk</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 12px;font-size:15px;line-height:1.6;">
                                Halo <strong>{{ $nama }}</strong>,
                            </p>
                            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#4b5563;">
                                Kami menerima permintaan untuk mengatur ulang kata sandi akun SENTRA Anda. Masukkan kode OTP 6 digit berikut pada aplikasi mobile SENTRA:
                            </p>
                            <div style="background:#f0fdf4;border:1.5px dashed #34d399;border-radius:12px;padding:18px;text-align:center;margin:0 0 20px;">
                                <div style="font-size:11px;text-transform:uppercase;letter-spacing:1.2px;color:#047857;font-weight:700;">Kode Verifikasi OTP</div>
                                <div style="font-size:32px;font-weight:800;letter-spacing:8px;color:#065f46;margin-top:6px;">{{ $otp }}</div>
                            </div>
                            <p style="margin:0 0 14px;font-size:13px;line-height:1.6;color:#4b5563;">
                                Kode ini berlaku selama <strong>{{ $expiryMinutes }} menit</strong> dan hanya dapat digunakan satu kali.
                            </p>
                            <p style="margin:0;font-size:12.5px;line-height:1.6;color:#6b7280;background:#f9fafb;border-radius:10px;padding:12px 14px;">
                                <strong>Peringatan Keamanan:</strong> Jangan pernah membagikan kode OTP ini kepada siapa pun, termasuk pihak yang mengaku sebagai petugas. Jika Anda tidak meminta reset kata sandi, abaikan email ini.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px;background:#f9fafb;border-top:1px solid #e5e7eb;text-align:center;font-size:11.5px;color:#9ca3af;">
                            Email otomatis dari Aplikasi SENTRA Kabupaten Nganjuk. Mohon tidak membalas email ini.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
