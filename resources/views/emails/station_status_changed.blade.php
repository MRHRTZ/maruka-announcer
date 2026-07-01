<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Perubahan Status Stasiun</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            background-color: #0f172a;
            color: #cbd5e1;
            margin: 0;
            padding: 0;
            -webkit-text-size-adjust: none;
            -ms-text-size-adjust: none;
        }
        .container {
            max-width: 600px;
            margin: 40px auto;
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.3);
        }
        .header {
            background: linear-gradient(135deg, #1e40af 0%, #0891b2 100%);
            padding: 30px;
            text-align: center;
        }
        .header h1 {
            color: #ffffff;
            margin: 0;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -0.025em;
        }
        .header p {
            color: #93c5fd;
            margin: 5px 0 0 0;
            font-size: 14px;
        }
        .content {
            padding: 30px;
        }
        .content h2 {
            color: #f1f5f9;
            font-size: 18px;
            font-weight: 700;
            margin-top: 0;
        }
        .detail-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            background: #0f172a;
            border-radius: 8px;
            overflow: hidden;
        }
        .detail-table td {
            padding: 12px 16px;
            border-bottom: 1px solid #1e293b;
            font-size: 14px;
        }
        .detail-table td.label {
            font-weight: 700;
            color: #94a3b8;
            width: 35%;
        }
        .detail-table td.value {
            color: #f1f5f9;
        }
        .badge {
            display: inline-block;
            padding: 4px 8px;
            font-size: 11px;
            font-weight: 700;
            border-radius: 9999px;
            text-transform: uppercase;
        }
        .badge-active {
            background-color: #065f46;
            color: #a7f3d0;
        }
        .badge-inactive {
            background-color: #1e293b;
            color: #cbd5e1;
        }
        .badge-expired {
            background-color: #991b1b;
            color: #fca5a5;
        }
        .badge-suspended {
            background-color: #854d0e;
            color: #fef08a;
        }
        .btn-container {
            text-align: center;
            margin-top: 30px;
        }
        .btn {
            display: inline-block;
            background: #2563eb;
            color: #ffffff !important;
            padding: 12px 24px;
            font-weight: 700;
            font-size: 14px;
            text-decoration: none;
            border-radius: 8px;
            transition: background 0.2s;
        }
        .btn:hover {
            background: #1d4ed8;
        }
        .footer {
            background: #0f172a;
            padding: 20px;
            text-align: center;
            border-top: 1px solid #1e293b;
            font-size: 12px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>MARUKA ANNOUNCER</h1>
            <p>Sistem Manajemen Operasi Stasiun Kereta</p>
        </div>
        <div class="content">
            <h2>Pemberitahuan Perubahan Status Lisensi</h2>
            <p>Halo {{ $recipientRole === 'OWNER' ? 'Owner' : 'Admin Stasiun' }},</p>
            <p>Status lisensi untuk stasiun <strong>{{ $station->name }}</strong> telah diperbarui.</p>

            <table class="detail-table">
                <tr>
                    <td class="label">Nama Stasiun</td>
                    <td class="value">{{ $station->name }}</td>
                </tr>
                <tr>
                    <td class="label">Kode Stasiun</td>
                    <td class="value"><code>{{ $station->code }}</code></td>
                </tr>
                <tr>
                    <td class="label">Status Lama</td>
                    <td class="value">
                        <span class="badge badge-inactive">{{ $oldStatus }}</span>
                    </td>
                </tr>
                <tr>
                    <td class="label">Status Baru</td>
                    <td class="value">
                        @if ($newStatus === 'ACTIVE')
                            <span class="badge badge-active">{{ $newStatus }}</span>
                        @elseif ($newStatus === 'EXPIRED')
                            <span class="badge badge-expired">{{ $newStatus }}</span>
                        @elseif ($newStatus === 'SUSPENDED')
                            <span class="badge badge-suspended">{{ $newStatus }}</span>
                        @else
                            <span class="badge badge-inactive">{{ $newStatus }}</span>
                        @endif
                    </td>
                </tr>
                @if ($station->license_expired_at)
                <tr>
                    <td class="label">Berlaku Sampai</td>
                    <td class="value">{{ $station->license_expired_at->format('d M Y H:i T') }}</td>
                </tr>
                @endif
            </table>

            @if ($newStatus === 'ACTIVE')
                <p>Lisensi stasiun telah disetujui/diaktifkan. Stasiun kini dapat digunakan secara normal untuk pemutaran musik dan pengumuman.</p>
            @elseif ($newStatus === 'EXPIRED')
                <p style="color: #fca5a5; font-weight: 700;">Lisensi stasiun telah kedaluwarsa. Operasi pemutaran musik dan layanan stasiun dinonaktifkan sampai pembayaran baru disetujui.</p>
            @elseif ($newStatus === 'SUSPENDED')
                <p style="color: #fef08a; font-weight: 700;">Lisensi stasiun ditangguhkan sementara oleh Owner. Silakan hubungi Owner untuk informasi lebih lanjut.</p>
            @endif

            <div class="btn-container">
                <a href="{{ url('/') }}" class="btn">Buka Aplikasi Maruka</a>
            </div>
        </div>
        <div class="footer">
            &copy; {{ date('Y') }} Maruka Announcer. All rights reserved.
        </div>
    </div>
</body>
</html>
