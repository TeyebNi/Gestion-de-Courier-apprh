<html>
<head><meta charset="utf-8"></head>
<body style="font-family: dejavusans; font-size:11px; color:#222;" @if(app()->getLocale() === 'ar') dir="rtl" @endif>
    {{-- En-tête officiel, identique au reçu de dépôt : français à gauche,
         logo de la commune au centre, arabe à droite — toujours dans ce
         sens, quelle que soit la langue du rapport (dir="ltr"). --}}
    <table dir="ltr" style="width:100%; border-collapse:collapse; margin-bottom:4px;">
        <tr>
            <td style="width:40%; text-align:left; vertical-align:middle; font-size:10px; line-height:1.5; font-weight:bold;">
                Honneur - Fraternité - Justice<br>
                République Islamique de Mauritanie<br>
                Wilaya de Nouakchott Ouest<br>
                Mougataa de Tevragh Zeina<br>
                Commune de Tevragh Zeina
            </td>
            <td style="width:20%; text-align:center; vertical-align:middle;">
                <img src="{{ public_path('images/logo-tvz.png') }}" style="width:70px; height:70px;">
            </td>
            <td dir="rtl" style="width:40%; text-align:right; vertical-align:middle; font-size:12px; line-height:1.5; font-weight:bold;">
                شرف - إخاء - عدل<br>
                الجمهورية الإسلامية الموريتانية<br>
                ولاية انواكشوط الغربية<br>
                مقاطعة تفرغ زينه<br>
                بلدية تفرغ زينه
            </td>
        </tr>
    </table>
    <hr style="border:0; border-top:1px solid #000; margin:6px 0 12px;">

    <div style="text-align:center; margin-bottom:14px;">
        <h2 style="margin:0;">{{ __('Rapport d\'activité du courrier') }}</h2>
        <div style="font-size:13px;">{{ ucfirst($debut->locale(app()->getLocale())->translatedFormat('F Y')) }}</div>
    </div>

    @include('rapports._contenu')
</body>
</html>
