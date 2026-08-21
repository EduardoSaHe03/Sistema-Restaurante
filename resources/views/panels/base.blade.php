<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>{{ $titulo }} | Sistema Restaurante</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: Arial, Helvetica, sans-serif;
            color: #f8fafc;
            background:
                radial-gradient(
                    circle at top right,
                    rgba(234, 88, 12, 0.20),
                    transparent 30%
                ),
                #09090b;
        }

        .encabezado {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            padding: 18px 30px;
            border-bottom: 1px solid #27272a;
            background: rgba(9, 9, 11, 0.90);
        }

        .marca {
            font-size: 21px;
            font-weight: 800;
        }

        .usuario {
            color: #a1a1aa;
        }

        .contenido {
            width: min(1180px, calc(100% - 40px));
            margin: 50px auto;
        }

        .bienvenida {
            padding: 35px;
            border: 1px solid #27272a;
            border-radius: 24px;
            background: #18181b;
            box-shadow: 0 24px 70px rgba(0, 0, 0, 0.35);
        }

        .etiqueta {
            display: inline-block;
            padding: 8px 14px;
            margin-bottom: 18px;
            border-radius: 999px;
            color: #fed7aa;
            background: rgba(234, 88, 12, 0.18);
        }

        h1 {
            margin: 0 0 12px;
            font-size: clamp(32px, 5vw, 54px);
        }

        p {
            color: #a1a1aa;
            font-size: 18px;
            line-height: 1.6;
        }

        .modulos {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(210px, 1fr));
            gap: 18px;
            margin-top: 28px;
        }

        .modulo {
            min-height: 140px;
            padding: 22px;
            border: 1px solid #27272a;
            border-radius: 18px;
            background: #111113;
        }

        .modulo strong {
            display: block;
            margin-bottom: 10px;
            font-size: 18px;
        }

        .modulo span {
            color: #a1a1aa;
        }

        .cerrar {
            padding: 11px 18px;
            border: 0;
            border-radius: 12px;
            color: white;
            font-weight: 700;
            cursor: pointer;
            background: #ea580c;
        }

        @media (max-width: 650px) {
            .encabezado {
                align-items: flex-start;
                flex-direction: column;
            }

            .contenido {
                margin-top: 25px;
            }
        }
    </style>
</head>

<body>
    <header class="encabezado">
        <div>
            <div class="marca">
                Sistema Restaurante
            </div>

            <div class="usuario">
                {{ auth()->user()->name }}
                ·
                {{ auth()->user()->role?->nombre }}
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button class="cerrar" type="submit">
                Cerrar sesión
            </button>
        </form>
    </header>

    <main class="contenido">
        <section class="bienvenida">
            <span class="etiqueta">
                {{ auth()->user()->role?->codigo }}
            </span>

            <h1>{{ $titulo }}</h1>

            <p>{{ $descripcion }}</p>

            <div class="modulos">
                @foreach ($modulos as $modulo)
                    <article class="modulo">
                        <strong>{{ $modulo['nombre'] }}</strong>
                        <span>{{ $modulo['descripcion'] }}</span>
                    </article>
                @endforeach
            </div>
        </section>
    </main>
</body>
</html>