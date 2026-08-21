<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1, viewport-fit=cover">

    <title>Sin conexión</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            font-family: Arial, sans-serif;
            background: #0f241b;
            color: white;
            text-align: center;
        }

        .card {
            width: min(440px, 100%);
            padding: 32px;
            border-radius: 24px;
            background: rgba(255, 255, 255, 0.1);
        }

        h1 {
            margin-top: 0;
        }

        button {
            border: 0;
            border-radius: 14px;
            padding: 14px 24px;
            font-size: 17px;
            font-weight: bold;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <main class="card">
        <h1>Sin conexión al servidor</h1>

        <p>
            Verifica que la computadora principal esté encendida
            y que esta tablet esté conectada al Wi-Fi del restaurante.
        </p>

        <button type="button" onclick="window.location.reload()">
            Intentar nuevamente
        </button>
    </main>
</body>
</html>