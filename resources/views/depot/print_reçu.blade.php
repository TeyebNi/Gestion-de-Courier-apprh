<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Reçu #{{ $detailf->id }}</title>

    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            padding: 0;
            color: #000;
            font-weight: 700;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }

        .header-table td {
            border: none;
            padding: 0;
            vertical-align: middle;
        }

        .header-table .fr {
            text-align: left;
            font-size: 7px;
            line-height: 1.4;
            color: #000;
            font-weight: 700;
            width: 42%;
            padding-right: 2px;
        }

        .header-table .ar {
            text-align: right;
            font-size: 8.5px;
            line-height: 1.4;
            direction: rtl;
            color: #000;
            font-weight: 700;
            width: 42%;
            padding-left: 2px;
        }

        .header-table .logo {
            text-align: center;
            width: 16%;
        }

        .header-table img {
            width: 36px;
            height: 36px;
        }

        hr {
            border: none;
            border-top: 1px solid #000;
            margin: 6px 0 0 0;
        }

        .datetime {
            text-align: left;
            font-size: 10px;
            font-weight: 700;
            color: #000;
            margin: 4px 0 8px 0;
        }

        h1.title {
            text-align: center;
            margin: 6px 0 12px 0;
            font-size: 17px;
            color: #000;
        }

        h1.title .num {
            font-weight: 700;
            font-size: 13px;
        }
        .details {
            width: 100%;
            margin-top: 6px;
            margin-left: 0;
        }

        .details-table {
            width: 100%;
            border-collapse: collapse;
        }

        .details-table td {
            border: none;
            padding: 0 0 8px 0;
            vertical-align: top;
            font-size: 12px;
            color: #000;
            font-weight: 700;
        }

        .details-table .detail-label {
            width: 92px;
            font-weight: 700;
            white-space: nowrap;
        }

        .details-table .detail-sep {
            width: 10px;
            text-align: center;
            font-weight: 700;
        }

        .details-table .detail-value {
            text-align: left;
            font-weight: 700;
            color: #000;
        }


        .details-table .detail-ar {
            width: 64px;
            text-align: right;
            direction: rtl;
            font-size: 11px;
            white-space: nowrap;
        }

        h1.title .ar, .signature-title .ar, .footer-note .ar {
            direction: rtl;
        }

        .footer-note {
            text-align: center;
            font-size: 8px;
            margin-top: 6px;
        }

        .signature-block {
            margin-top: 18px;
            font-size: 12px;
            color: #000;
            margin-left: 0;
        }

        .signature-title {
            font-weight: 700;
            margin-bottom: 5px;
        }

        .signature-user {
            font-size: 12px;
            font-weight: 700;
            color: #000;
        }

        .qr-block {
            text-align: center;
            margin-top: 10px;
        }

    </style>
</head>
<body>

    <table class="header-table">
        <tr>
            <td class="fr">
                <strong>Honneur - Fraternité - Justice</strong><br>
                République Islamique de Mauritanie<br>
                Wilaya de Nouakchott Ouest<br>
                Mougataa de Tevragh Zeina<br>
                Commune de Tevragh Zeina
            </td>

            <td class="logo">
                <img src="{{ public_path('images/logo-tvz.png') }}" alt="Logo" width="36" height="36" style="width:36px; height:36px;">
            </td>

            <td class="ar">
                <strong>شرف - إخاء - عدل</strong><br>
                الجمهورية الإسلامية الموريتانية<br>
                ولاية انواكشوط الغربية<br>
                مقاطعة تفرغ زينه<br>
                بلدية تفرغ زينه
            </td>
        </tr>
    </table>

    <hr>

    <div class="datetime">{{ now()->format('d/m/Y') }}, {{ now()->format('H:i') }}</div>

    <h1 class="title">
        Reçu de Dépôt <span class="num">N° {{ $detailf->id }}</span><br>
        <span class="ar" style="font-size:14px;">وصل إيداع رقم {{ $detailf->id }}</span>
    </h1>
    <div class="details">
        <table class="details-table">
            <tr>
                <td class="detail-label">Code</td>
                <td class="detail-sep">:</td>
                <td class="detail-value">{{ $detailf->reference ?: '—' }}</td>
                <td class="detail-ar">الرمز</td>
            </tr>

            <tr>
                <td class="detail-label">Objet</td>
                <td class="detail-sep">:</td>
                <td class="detail-value">{{ $detailf->objet ?: '—' }}</td>
                <td class="detail-ar">الموضوع</td>
            </tr>

            @if($detailf->nom)
            <tr>
                <td class="detail-label">Nom et Prénom</td>
                <td class="detail-sep">:</td>
                <td class="detail-value">{{ $detailf->nom }}</td>
                <td class="detail-ar">الاسم الكامل</td>
            </tr>
            @endif

            @if($detailf->tel)
            <tr>
                <td class="detail-label">Téléphone</td>
                <td class="detail-sep">:</td>
                <td class="detail-value">{{ $detailf->tel }}</td>
                <td class="detail-ar">الهاتف</td>
            </tr>
            @endif

            @if($detailf->nni)
            <tr>
                <td class="detail-label">NNI/NIF</td>
                <td class="detail-sep">:</td>
                <td class="detail-value">{{ $detailf->nni }}</td>
                <td class="detail-ar">رقم التعريف</td>
            </tr>
            @endif

            <tr>
                <td class="detail-label">Origine</td>
                <td class="detail-sep">:</td>
                <td class="detail-value">
                    @if($detailf->origine === 'interne')
                        Interne / داخلي @if($detailf->origine_detail) — {{ $detailf->origine_detail }} @endif
                    @elseif($detailf->origine === 'externe')
                        Externe / خارجي
                    @else
                        —
                    @endif
                </td>
                <td class="detail-ar">المصدر</td>
            </tr>

            <tr>
                <td class="detail-label">Date</td>
                <td class="detail-sep">:</td>
                <td class="detail-value">{{ $detailf->daterecpFormatted() }}</td>
                <td class="detail-ar">التاريخ</td>
            </tr>
        </table>
    </div>

    <div class="signature-block">

        <div class="signature-title">Signature : <span class="ar">&nbsp;&nbsp;&nbsp;التوقيع</span></div>
        <div class="signature-user">
            {{ auth()->check() ? auth()->user()->name : '' }}
        </div>
    </div>

    <div class="qr-block">
        <barcode code="{{ str_pad($detailf->id, 6, '0', STR_PAD_LEFT) }}" type="QR" size="0.75" error="M" />
    </div>

    <div class="footer-note">
        Conservez ce reçu pour le suivi de votre courrier.
        <div class="ar" dir="rtl">احتفظوا بهذا الوصل لمتابعة بريدكم</div>
    </div>

</body>
</html>
