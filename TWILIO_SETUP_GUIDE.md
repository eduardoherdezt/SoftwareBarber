# SMS/WhatsApp Verification Setup Guide

## 🎯 Objetivo
Configurar el sistema de verificación por SMS y WhatsApp usando **Twilio** para el sistema de rewards de Charlies Cuts Barber.

## 📱 Pasos para Configurar Twilio

### 1. Crear Cuenta en Twilio
- Visita: https://www.twilio.com
- Haz clic en "Sign Up"
- Completa tu información (nombre, correo, contraseña)
- Verifica tu correo electrónico
- **Recibirás $15 de crédito GRATIS para pruebas**

### 2. Obtener Credenciales
Una vez hayas creado la cuenta:

1. Ve a: https://www.twilio.com/console
2. En el panel principal, verás:
   - **Account SID** (empieza con "AC...")
   - **Auth Token** (cadena larga de caracteres)

3. Para SMS: 
   - Ve a "Phone Numbers" → "Manage" → "Active Numbers"
   - Verás tu número Twilio asignado (ej: +1234567890)

4. Para WhatsApp (opcional):
   - Ve a "Messaging" → "Channels" → "WhatsApp"
   - Sigue las instrucciones para activar una cuenta de negocio

### 3. Configurar Credenciales como Variables de Entorno

No escribas credenciales en archivos PHP ni subas un archivo `.env` real. El archivo `.env.example` solo enumera las variables necesarias; PHP no lo carga automáticamente. Configura estas variables en el entorno del proceso PHP/Apache:

```text
TWILIO_ACCOUNT_SID
TWILIO_AUTH_TOKEN
TWILIO_VERIFY_SERVICE_SID
TWILIO_VERIFY_CHANNEL=sms
TWILIO_PHONE_NUMBER
TWILIO_WHATSAPP_NUMBER
```

En Apache, puedes definirlas en la configuración del VirtualHost con directivas `SetEnv` y reiniciar Apache. Usa los valores de tu consola Twilio, y mantén el archivo de configuración local fuera del repositorio. La API devuelve un error explícito si faltan las tres variables requeridas para Verify.

### 4. Configurar Base de Datos
Ejecuta este archivo una vez para actualizar la tabla:
```
http://localhost/BarberSoftware/api/update_verification_fields.php
```

Deberías ver: "✅ Database update complete!"

### 5. Probar el Sistema

1. Abre la página de rewards: http://localhost/BarberSoftware/index.html
2. Haz clic en "🎁 Rewards"
3. Ingresa tu número telefónico
4. Selecciona SMS o WhatsApp
5. Haz clic en "Send Verification Code"
6. ¡Deberías recibir un SMS o WhatsApp con un código de 4 dígitos!
7. Ingresa el código para verificar

## ⚠️ Notas Importantes

### Costos de Twilio
- **SMS**: Generalmente $0.01 USD por mensaje (varía por país)
- **WhatsApp**: Generalmente $0.01-$0.05 USD por mensaje
- **Versión gratuita**: Tienes $15 de crédito para pruebas
- Puedes establecer un "auth token" para limitar gastos

### Números de Prueba
En la versión gratuita de Twilio:
- Solo puedes enviar mensajes a números verificados
- Verifica tu número personal en https://www.twilio.com/console/settings/api
- O compra un número Twilio dedicado ($1 USD/mes aprox)

### Seguridad
- **NUNCA** compartas tu Auth Token
- Nunca lo agregues a un repositorio público
- Si lo compartes accidentalmente, regenera en https://www.twilio.com/console

## 📂 Archivos del Sistema

| Archivo | Descripción |
|---------|-------------|
| `config/twilio_config.php` | Carga configuración Twilio desde variables de entorno |
| `api/verification_api.php` | API backend para enviar y verificar códigos |
| `api/update_verification_fields.php` | Script para actualizar tabla (ejecutar una vez) |
| `index.html` | Modal de rewards actualizado con verificación SMS |
| `app.js` | Funciones JavaScript: `sendVerificationCode()`, `verifyCode()` |
| `styles-dark.css` | Estilos para formulario de verificación |

## 🔧 Funciones del Sistema

### Frontend (app.js)
- `sendVerificationCode()` - Envía código por SMS/WhatsApp
- `verifyCode()` - Verifica el código ingresado
- `startVerificationTimer()` - Muestra cuenta regresiva (5 minutos)
- `goBackToPhoneForm()` - Regresa al formulario anterior

### Backend (api/verification_api.php)
- Acción `send_code` - Envía SMS/WhatsApp via Twilio
- Acción `verify_code` - Valida código y marca como verificado

### Base de Datos (customers table)
Nuevas columnas:
- `verification_code` - Código enviado
- `is_verified` - TRUE si verificado
- `verification_method` - 'sms' o 'whatsapp'
- `verification_sent_at` - Timestamp de envío

## 🚀 Próximos Pasos

1. ✅ Crear cuenta Twilio
2. ✅ Obtener Account SID y Auth Token
3. ✅ Obtener número Twilio (SMS)
4. ✅ Verificar tu número personal en Twilio
5. ✅ Configurar las variables de entorno de Twilio en Apache/PHP
6. ✅ Ejecutar `api/update_verification_fields.php`
7. ✅ Probar enviando un SMS a tu número

## ❓ Preguntas Frecuentes

**P: ¿Cuánto cuesta Twilio?**
R: $15 gratis, luego pagas solo lo que uses (~$0.01 por SMS)

**P: ¿Puedo usar WhatsApp también?**
R: Sí, necesitas una Business Account verificada en Twilio

**P: ¿Qué pasa si expira el código?**
R: El cliente puede pedir un código nuevo. El timer muestra cuenta regresiva.

**P: ¿Es seguro el código de 4 dígitos?**
R: Para un barber shop es suficiente. Para más seguridad, usa 6 dígitos (edita `VERIFICATION_CODE_LENGTH` en `config/twilio_config.php`)

---

**¿Preguntas?** Contacta al equipo de Twilio en https://support.twilio.com
