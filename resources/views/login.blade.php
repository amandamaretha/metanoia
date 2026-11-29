<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Metanoia</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #eef2f2;
            font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
            color: #1a1a1a;
        }

        .login-container {
            position: relative;
            width: 100%;
            min-height: 100vh;
            background: linear-gradient(135deg, #f9fbfb 0%, #e3eaea 100%);
            overflow: hidden;
            display: flex;
            justify-content: center;
            align-items: center;
            border: none;
        }

        /* Ornamen lingkaran */
        .circle {
            position: absolute;
            border-radius: 50%;
            pointer-events: none;
        }

        .circle-top {
            width: 82vw;
            height: 82vw;
            background: linear-gradient(180deg, #1a362f 0%, #416d64 100%);
            top: calc(52vh - 82vw);
            left: -13vw;
            z-index: 2;
        }

        .circle-left {
            width: 34vw;
            height: 34vw;
            background: #b3c5c4;
            top: 15vh;
            left: -11vw;
            z-index: 1;
        }

        .circle-right {
            width: 26vw;
            height: 26vw;
            background: #b3c5c4;
            bottom: -10vw;
            right: -7vw;
            z-index: 1;
        }

        .login-content {
            position: relative;
            z-index: 3;
            width: 90%;
            max-width: 450px;
            margin: 0 auto;
            text-align: center;
        }

        .logo {
            width: 235px;
            height: auto;
            object-fit: contain;
            margin-bottom: 10px;
        }

        .welcome-text {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 14px;
            line-height: 1.5;
            color: #1a1a1a;
        }

        .button-group {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 42px;
            border-radius: 50px;
            text-decoration: none;
            color: #fff;
            font-size: 15px;
            font-weight: 600;
            transition: 0.2s ease;
        }

        .btn-yellow {
            background: #e9bc24;
        }

        .btn-green {
            background: #5c8d8d;
        }

        .btn:hover {
            transform: translateY(-2px);
            filter: brightness(0.95);
        }

        .register-text {
            font-size: 15px;
            font-weight: 700;
            margin: 12px 0 10px;
            color: #1a1a1a;
        }

        @media (max-width: 480px) {
            .circle-top {
                width: 140vw;
                height: 140vw;
                left: -25vw;
                top: calc(46vh - 140vw);
            }

            .circle-left {
                width: 220px;
                height: 220px;
                left: -110px;
                top: 120px;
            }

            .circle-right {
                width: 180px;
                height: 180px;
                bottom: -70px;
                right: -50px;
            }

            .login-content {
                width: calc(100% - 40px);
                max-width: 410px;
            }

            .logo {
                width: 185px;
            }

            .welcome-text,
            .register-text,
            .btn {
                font-size: 14px;
            }
        }
    </style>
</head>

<body>
    <main class="login-container">

        <div class="circle circle-top"></div>
        <div class="circle circle-left"></div>
        <div class="circle circle-right"></div>

        <section class="login-content">

            <img
                src="{{ asset('images/metanoia.webp') }}"
                alt="Logo Metanoia"
                class="logo"
            >

            <p class="welcome-text">
                Selamat datang di metanoia ingin masuk sebagai?
            </p>

            <div class="button-group">
                <a href="{{ route('login.show', 'petugas') }}"
                   class="btn btn-yellow">
                    Masuk Sebagai Petugas
                </a>

                <a href="{{ route('login.show', 'nasabah') }}"
                   class="btn btn-green">
                    Masuk sebagai Nasabah
                </a>
            </div>

            <p class="register-text">
                Atau belum memiliki akun?
            </p>

            <a href="{{ route('nasabah.register') }}"
               class="btn btn-green">
                Daftar Sebagai Nasabah
            </a>

        </section>
    </main>
</body>
</html>