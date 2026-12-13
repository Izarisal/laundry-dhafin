<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;background:#F0F7FF;padding:24px;font-family:Arial,Helvetica,sans-serif;color:#0F1B3D;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:16px;overflow:hidden;">
        <tr><td style="background:#1E3A8A;padding:20px 24px;color:#ffffff;font-size:18px;font-weight:bold;">Dhafin Laundry</td></tr>
        <tr><td style="padding:24px;">
            <p style="margin:0 0 16px;font-size:15px;">Halo {{ $pertanyaan->nama }},</p>
            <p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Terima kasih sudah menghubungi kami. Berikut balasan untuk pertanyaanmu:</p>
            <div style="border-left:4px solid #F59E0B;background:#FEF3C7;padding:14px 16px;border-radius:8px;font-size:15px;line-height:1.6;">{!! nl2br(e($isiBalasan)) !!}</div>
            <p style="margin:24px 0 6px;font-size:12px;color:#64748B;font-weight:bold;">PERTANYAAN KAMU</p>
            <div style="background:#F0F7FF;padding:12px 14px;border-radius:8px;font-size:13px;line-height:1.5;color:#334155;">{!! nl2br(e($pertanyaan->pertanyaan)) !!}</div>
            <p style="margin:24px 0 0;font-size:13px;color:#64748B;">Salam hangat,<br>Tim Dhafin Laundry</p>
        </td></tr>
    </table>
</body>
</html>
