{{-- Page de connexion, autonome (ne dépend ni de Vite ni du thème) :
     panneau aux couleurs de la commune (en-tête officiel bilingue, logo)
     et formulaire de connexion. S'inverse en arabe (dir="rtl"). --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Se connecter') }} — {{ __('Gestion de Courier') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/favicon.png') }}">
    <link href="{{ asset('assets/fonts/montserrat/400.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/fonts/montserrat/700.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/fontawesome/css/all.min.css') }}" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; min-height: 100%; }
        body {
            font-family: Montserrat, "Segoe UI", Arial, sans-serif; color: #1f2937; background: #eef1f6;
            display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 24px;
        }
        html[dir="rtl"] body { font-family: Tahoma, "Segoe UI", Arial, sans-serif; }
        .login {
            width: 100%; max-width: 980px; display: grid; grid-template-columns: 1.05fr 1fr;
            background: #fff; border-radius: 24px; overflow: hidden; box-shadow: 0 30px 70px rgba(12,38,70,.18);
        }
        .login-brand {
            position: relative; padding: 44px 40px; color: #fff; display: flex; flex-direction: column; justify-content: space-between; gap: 28px;
            background:
                radial-gradient(circle at 100% 0%, rgba(232,134,44,.40) 0, rgba(232,134,44,0) 45%),
                radial-gradient(circle at 0% 100%, rgba(37,125,224,.35) 0, rgba(37,125,224,0) 50%),
                linear-gradient(140deg, #0c2646 0%, #16233d 55%, #1d3457 100%);
        }
        .login-brand .entete { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 12px; font-size: 11px; line-height: 1.55; opacity: .92; }
        .login-brand .entete .fr { text-align: left; direction: ltr; }
        .login-brand .entete .ar { text-align: right; direction: rtl; font-size: 12.5px; font-family: Tahoma, Arial, sans-serif; }
        .login-brand .entete img { width: 74px; height: 74px; border-radius: 50%; background: #fff; padding: 4px; box-shadow: 0 8px 20px rgba(0,0,0,.25); }
        .login-brand h1 { margin: 0 0 8px; font-size: 2rem; font-weight: 700; line-height: 1.2; }
        .login-brand p { margin: 0; opacity: .8; line-height: 1.6; }
        .login-brand .points { display: grid; gap: 12px; margin: 0; padding: 0; list-style: none; font-size: 14px; }
        .login-brand .points li { display: flex; align-items: center; gap: 12px; }
        .login-brand .points i {
            width: 34px; height: 34px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center;
            background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.2); color: #ffb26b;
        }
        .login-form { padding: 48px 44px; display: flex; flex-direction: column; justify-content: center; }
        .login-form .top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .login-form h2 { margin: 0; font-size: 1.5rem; font-weight: 700; }
        .login-form .sous-titre { color: #6b7280; margin: 6px 0 26px; font-size: 14px; }
        .langue {
            font-weight: 700; font-size: 13px; text-decoration: none; color: #0c2646; background: #f3f5f9;
            padding: 7px 12px; border-radius: 10px;
        }
        .langue:hover { background: #0c2646; color: #fff; }
        label { display: block; font-weight: 600; font-size: 13px; margin-bottom: 7px; }
        .champ { position: relative; margin-bottom: 18px; }
        .champ > i.fa-solid, .champ > i.fas { position: absolute; inset-inline-start: 14px; top: 41px; color: #9aa3b2; font-size: 14px; }
        .champ input {
            width: 100%; height: 48px; border-radius: 12px; border: 1px solid #dfe4ec; background: #fff;
            padding-inline: 42px 14px; font-size: 15px; color: #1f2937; font-family: inherit; transition: border-color .12s, box-shadow .12s;
        }
        .champ input:focus { outline: 0; border-color: #257de0; box-shadow: 0 0 0 4px rgba(37,125,224,.14); }
        .champ input.is-invalid { border-color: #dc3c3d; }
        .champ .voir {
            position: absolute; inset-inline-end: 8px; top: 31px; width: 36px; height: 36px; border: 0; border-radius: 10px;
            background: transparent; color: #6b7280; cursor: pointer;
        }
        .champ .voir:hover { background: #f3f5f9; color: #0c2646; }
        .champ input[type="password"], .champ input#password { padding-inline-end: 48px; }
        .erreur { color: #b42a2b; font-size: 12.5px; margin-top: 6px; font-weight: 500; }
        .alerte { border-radius: 12px; padding: 12px 14px; margin-bottom: 18px; font-size: 13.5px; font-weight: 500; }
        .alerte-ok { background: rgba(18,161,80,.1); color: #0d6e36; }
        .alerte-err { background: rgba(220,60,61,.1); color: #a32526; }
        .alerte ul { margin: 0; padding-inline-start: 18px; }
        .envoyer {
            width: 100%; height: 50px; border: 0; border-radius: 12px; margin-top: 8px; cursor: pointer;
            background: #e8862c; color: #fff; font-weight: 700; font-size: 15px; font-family: inherit;
            display: inline-flex; align-items: center; justify-content: center; gap: 10px;
            box-shadow: 0 10px 22px rgba(232,134,44,.35); transition: transform .12s, background .12s;
        }
        .envoyer:hover { background: #c96f1c; transform: translateY(-1px); }
        html[dir="rtl"] .envoyer i { transform: scaleX(-1); }
        .bas { margin-top: 22px; text-align: center; font-size: 13px; }
        .bas a { color: #257de0; text-decoration: none; }
        .pied { margin-top: 28px; text-align: center; color: #9aa3b2; font-size: 12px; }
        @media (max-width: 820px) {
            .login { grid-template-columns: 1fr; }
            .login-brand { padding: 30px 26px; }
            .login-brand .points { display: none; }
            .login-form { padding: 32px 26px; }
        }
    </style>
</head>
<body>
<main class="login">
    <section class="login-brand">
        <div class="entete">
            <div class="fr">
                <strong>Honneur - Fraternité - Justice</strong><br>
                République Islamique de Mauritanie<br>
                Commune de Tevragh Zeina
            </div>
            <img src="{{ asset('images/logo-tvz.png') }}" alt="Logo">
            <div class="ar">
                <strong>شرف - إخاء - عدل</strong><br>
                الجمهورية الإسلامية الموريتانية<br>
                بلدية تفرغ زينه
            </div>
        </div>
        <div>
            <h1>{{ __('Gestion de Courier') }}</h1>
            <p>{{ __('Enregistrement, orientation et suivi du courrier de la commune.') }}</p>
        </div>
        <ul class="points">
            <li><i class="fas fa-inbox"></i> {{ __('Courrier arrivée et départ') }}</li>
            <li><i class="fas fa-route"></i> {{ __('Suivi de chaque courrier, étape par étape') }}</li>
            <li><i class="fas fa-chart-bar"></i> {{ __('Retards et rapports mensuels') }}</li>
        </ul>
    </section>

    <section class="login-form">
        <div class="top">
            <h2>{{ __('Se connecter') }}</h2>
            @if(app()->getLocale() === 'ar')
            <a href="{{ route('langue', 'fr') }}" class="langue" lang="fr">Français</a>
            @else
            <a href="{{ route('langue', 'ar') }}" class="langue" lang="ar">العربية</a>
            @endif
        </div>
        <p class="sous-titre">{{ __('Connectez-vous avec votre email ou votre numéro de téléphone.') }}</p>

        @if (session('status'))
            <div class="alerte alerte-ok">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alerte alerte-err">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="champ">
                <label for="login">{{ __('Email ou Téléphone') }}</label>
                <i class="fas fa-user"></i>
                <input id="login" type="text" class="@error('login') is-invalid @enderror" name="login" value="{{ old('login') }}" required autofocus autocomplete="username">
                @error('login')<div class="erreur">{{ $message }}</div>@enderror
            </div>
            <div class="champ">
                <label for="password">{{ __('Mot de passe') }}</label>
                <i class="fas fa-lock"></i>
                <input id="password" type="password" class="@error('password') is-invalid @enderror" name="password" required autocomplete="current-password">
                <button class="voir" type="button" id="togglePassword" title="{{ __('Afficher / masquer le mot de passe') }}" aria-label="{{ __('Afficher / masquer le mot de passe') }}">
                    <i class="fas fa-eye" id="toggleIcon"></i>
                </button>
                @error('password')<div class="erreur">{{ $message }}</div>@enderror
            </div>
            <button type="submit" class="envoyer">{{ __('Se connecter') }} <i class="fas fa-arrow-right"></i></button>
        </form>

        @if (Route::has('password.request'))
        <div class="bas"><a href="{{ route('password.request') }}">{{ __('Mot de passe oublié ?') }}</a></div>
        @endif
        <div class="pied">&copy; {{ date('Y') }} — {{ __('Service Informatique') }}</div>
    </section>
</main>

<script>
    document.getElementById('togglePassword').addEventListener('click', function () {
        var champ = document.getElementById('password');
        var icone = document.getElementById('toggleIcon');
        var visible = champ.type === 'password';
        champ.type = visible ? 'text' : 'password';
        icone.className = visible ? 'fas fa-eye-slash' : 'fas fa-eye';
    });
</script>
</body>
</html>
