<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperación de Contraseña</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background-color: white;
            border-radius: 10px;
            padding: 40px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .logo {
            color: #1e293b;
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        .subtitle {
            color: #64748b;
            font-size: 16px;
        }
        .content {
            margin: 30px 0;
        }
        .code-container {
            background-color: #f8fafc;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            margin: 30px 0;
        }
        .code {
            font-family: 'Courier New', monospace;
            font-size: 36px;
            font-weight: bold;
            color: #1e293b;
            letter-spacing: 8px;
            margin: 10px 0;
        }
        .warning {
            background-color: #fef3cd;
            border: 1px solid #fbbf24;
            color: #92400e;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .footer {
            text-align: center;
            margin-top: 40px;
            color: #64748b;
            font-size: 14px;
            border-top: 1px solid #e2e8f0;
            padding-top: 20px;
        }
        .reset-link {
            color: #3b82f6;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">🏢 Edificio Inteligente</div>
            <div class="subtitle">Sistema de Administración</div>
        </div>

        <div class="content">
            <h2 style="color: #1e293b; margin-bottom: 20px;">Recuperación de Contraseña</h2>
            
            <p>Hola,</p>
            
            <p>Recibimos una solicitud para recuperar la contraseña de tu cuenta. Usa el siguiente código para continuar con el proceso:</p>

            <div class="code-container">
                <div style="color: #64748b; margin-bottom: 10px;">Tu código de recuperación es:</div>
                <div class="code">{{ $codigo }}</div>
                <div style="color: #64748b; font-size: 14px; margin-top: 10px;">
                    Este código es válido por 10 minutos
                </div>
            </div>

            <div class="warning">
                <strong>⚠️ Importante:</strong>
                <ul style="margin: 10px 0; padding-left: 20px;">
                    <li>Este código expira en 10 minutos</li>
                    <li>Si no solicitaste este cambio, ignora este correo</li>
                    <li>Por seguridad, nunca compartas este código con nadie</li>
                </ul>
            </div>

            <p>Si no puedes usar el código, o tienes problemas, contacta con el administrador del sistema.</p>
        </div>

        <div class="footer">
            <p>Este mensaje fue enviado automáticamente. Por favor, no respondas a este correo.</p>
            <p><strong>Sistema de Administración - Edificio Inteligente</strong></p>
        </div>
    </div>
</body>
</html>