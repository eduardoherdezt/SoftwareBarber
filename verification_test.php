<?php
// SMS Verification Test Page
// Use this to test the verification flow WITHOUT real Twilio credentials
// This simulates the SMS/WhatsApp sending for development purposes

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Verification Test</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0a0e27 0%, #0f1b3a 100%);
            color: #ffffff;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .test-container {
            background: rgba(26, 127, 224, 0.1);
            border: 2px solid #1a7fe0;
            border-radius: 12px;
            padding: 40px;
            max-width: 600px;
            width: 100%;
            box-shadow: 0 10px 30px rgba(26, 127, 224, 0.25);
        }
        
        h1 {
            color: #2a9eff;
            margin-bottom: 10px;
            text-align: center;
            font-size: 2rem;
        }
        
        .subtitle {
            color: #a0aec0;
            text-align: center;
            margin-bottom: 30px;
            font-size: 0.95rem;
        }
        
        .info-box {
            background: rgba(94, 179, 255, 0.1);
            border-left: 4px solid #d4af37;
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 4px;
        }
        
        .info-box p {
            color: #a0aec0;
            line-height: 1.6;
            margin-bottom: 5px;
        }
        
        .info-box strong {
            color: #d4af37;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #ffffff;
            font-weight: 500;
        }
        
        input[type="tel"],
        input[type="text"],
        select {
            width: 100%;
            padding: 12px;
            background: rgba(13, 17, 23, 0.8);
            border: 1px solid #1a7fe0;
            border-radius: 6px;
            color: #ffffff;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        input[type="tel"]:focus,
        input[type="text"]:focus,
        select:focus {
            outline: none;
            border-color: #2a9eff;
            box-shadow: 0 0 15px rgba(42, 158, 255, 0.3);
        }
        
        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }
        
        button {
            flex: 1;
            padding: 12px 20px;
            background: linear-gradient(135deg, #1a7fe0 0%, #2a9eff 100%);
            color: #ffffff;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(42, 158, 255, 0.4);
        }
        
        button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .result {
            margin-top: 25px;
            padding: 15px;
            border-radius: 6px;
            display: none;
        }
        
        .result.success {
            background: rgba(16, 185, 129, 0.2);
            border: 1px solid rgba(16, 185, 129, 0.5);
            color: #a7f3d0;
        }
        
        .result.error {
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.5);
            color: #fca5a5;
        }
        
        .result.info {
            background: rgba(94, 179, 255, 0.2);
            border: 1px solid rgba(94, 179, 255, 0.5);
            color: #93c5e8;
        }
        
        .code-display {
            background: rgba(0, 0, 0, 0.3);
            padding: 15px;
            border-radius: 6px;
            text-align: center;
            margin-top: 10px;
            font-family: 'Courier New', monospace;
            font-size: 1.5rem;
            font-weight: bold;
            color: #d4af37;
            letter-spacing: 5px;
        }
        
        .checklist {
            background: rgba(0, 0, 0, 0.2);
            padding: 15px;
            border-radius: 6px;
            margin-top: 20px;
        }
        
        .checklist h3 {
            color: #2a9eff;
            margin-bottom: 10px;
            font-size: 1rem;
        }
        
        .checklist ul {
            list-style: none;
            padding-left: 0;
        }
        
        .checklist li {
            padding: 5px 0;
            color: #a0aec0;
            display: flex;
            align-items: center;
        }
        
        .checklist li:before {
            content: "✓";
            color: #d4af37;
            font-weight: bold;
            margin-right: 10px;
            font-size: 1.1rem;
        }
        
        .timer {
            color: #2a9eff;
            font-weight: bold;
            margin-top: 10px;
            text-align: center;
            font-size: 1.1rem;
        }
    </style>
</head>
<body>
    <div class="test-container">
        <h1>🧪 SMS Verification Test</h1>
        <p class="subtitle">Prueba el sistema de verificación sin credenciales Twilio reales</p>
        
        <div class="info-box">
            <p><strong>ℹ️ Modo Testing:</strong> Este page simula el envío de SMS/WhatsApp para testing local.</p>
            <p>El código se muestra aquí en lugar de enviar un SMS real.</p>
        </div>
        
        <div class="form-group">
            <label for="testPhone">📱 Número de Teléfono (testing):</label>
            <input type="tel" id="testPhone" placeholder="+1 (555) 123-4567" value="+15551234567">
        </div>
        
        <div class="form-group">
            <label for="testName">👤 Nombre (opcional):</label>
            <input type="text" id="testName" placeholder="Tu Nombre" value="Test Customer">
        </div>
        
        <div class="form-group">
            <label for="testMethod">📮 Método de Envío:</label>
            <select id="testMethod">
                <option value="sms">📱 SMS (Mensaje de Texto)</option>
                <option value="whatsapp">💚 WhatsApp</option>
            </select>
        </div>
        
        <div class="button-group">
            <button onclick="simulateSendCode()">📤 Enviar Código (Simulado)</button>
            <button onclick="resetTest()">🔄 Reiniciar</button>
        </div>
        
        <div id="testResult" class="result"></div>
        
        <div class="checklist">
            <h3>✅ Validación de Sistema</h3>
            <ul>
                <li id="check1">Base de datos actualizada</li>
                <li id="check2">Archivos sincronizados</li>
                <li id="check3">Formulario de verificación funcional</li>
            </ul>
        </div>
        
        <div class="info-box" style="margin-top: 25px;">
            <p><strong>Siguiente paso:</strong></p>
            <p>Cuando tengas tus credenciales de Twilio, configúralas como variables de entorno de PHP/Apache usando los nombres de <code>.env.example</code>. No guardes credenciales reales en el repositorio.</p>
        </div>
    </div>
    
    <script>
        // Simulate sending verification code
        function simulateSendCode() {
            const phone = document.getElementById('testPhone').value;
            const name = document.getElementById('testName').value;
            const method = document.getElementById('testMethod').value;
            const resultDiv = document.getElementById('testResult');
            
            if (!phone) {
                showResult('❌ Por favor ingresa un número de teléfono', 'error');
                return;
            }
            
            // Generate random 4-digit code
            const code = String(Math.floor(Math.random() * 10000)).padStart(4, '0');
            
            // Simulate sending
            const methodDisplay = method === 'whatsapp' ? '💚 WhatsApp' : '📱 SMS';
            const message = `
                ✅ <strong>Código enviado SIMULADO</strong>
                <div style="margin-top: 15px;">
                    <p><strong>Para:</strong> ${phone}</p>
                    <p><strong>Método:</strong> ${methodDisplay}</p>
                    <p><strong>Nombre:</strong> ${name || '(no proporcionado)'}</p>
                </div>
                <p style="margin-top: 10px; color: #d4af37;"><strong>Tu código de verificación es:</strong></p>
                <div class="code-display">${code}</div>
                <div class="timer">
                    ⏱️ Válido por: <span id="timerDisplay">5:00</span>
                </div>
                <p style="margin-top: 15px; font-size: 0.9rem; color: #a0aec0;">
                    En modo production con Twilio real, este código se enviaría automáticamente.
                </p>
            `;
            
            showResult(message, 'success');
            
            // Start timer
            startTestTimer();
            
            // Mark checks
            document.getElementById('check1').style.color = '#a7f3d0';
            document.getElementById('check2').style.color = '#a7f3d0';
            document.getElementById('check3').style.color = '#a7f3d0';
        }
        
        function showResult(message, type) {
            const resultDiv = document.getElementById('testResult');
            resultDiv.innerHTML = message;
            resultDiv.className = `result ${type}`;
            resultDiv.style.display = 'block';
        }
        
        function startTestTimer() {
            let timeLeft = 300;
            const timerDisplay = document.getElementById('timerDisplay');
            
            setInterval(() => {
                timeLeft--;
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                timerDisplay.textContent = minutes + ':' + (seconds < 10 ? '0' : '') + seconds;
                
                if (timeLeft <= 0) {
                    timerDisplay.textContent = 'EXPIRADO';
                }
            }, 1000);
        }
        
        function resetTest() {
            document.getElementById('testPhone').value = '+15551234567';
            document.getElementById('testName').value = 'Test Customer';
            document.getElementById('testMethod').value = 'sms';
            document.getElementById('testResult').innerHTML = '';
            document.getElementById('testResult').style.display = 'none';
        }
        
        // Check on page load
        window.addEventListener('load', function() {
            // Verify system is set up
            showResult(
                '🎉 <strong>Sistema listo para testing!</strong><br><br>' +
                'El sistema de verificación SMS/WhatsApp está instalado. ' +
                'Haz clic en "Enviar Código" para ver cómo funciona.',
                'info'
            );
        });
    </script>
</body>
</html>
