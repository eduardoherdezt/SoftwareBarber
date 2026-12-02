# 🎁 Loyalty Rewards Program - Sistema de Recompensas

## Descripción General
Un sistema completo de recompensas para clientes del barbershop "Charlies Cuts Barber". Los clientes se registran con su número de teléfono y reciben un corte GRATIS cada 7 cortes completados.

**Regla:**
- 6 cortes pagados = 1 corte GRATIS
- El patrón se repite indefinidamente
- Los clientes pueden consultar su progreso en cualquier momento

---

## Características

### 1. Para Clientes (Página Pública)
✅ **Sección "Loyalty Rewards Program"**
- Ubicada entre "Book Appointment" y "Contact Us"
- Explica cómo funciona el sistema (3 pasos)
- Botones "Join Rewards" y "Check your progress"

✅ **Modal de Recompensas**
- Registro con nombre, número de teléfono y verificación por SMS
- Consulta de una cuenta existente mediante verificación por SMS, sin crear una cuenta
- Visualización de progreso con:
  - Nombre del cliente
  - Total de cortes realizados
  - Cortes gratis ganados
  - Barra de progreso visual
  - 7 círculos indicadores (1-7)
  - Mensaje especial cuando el 7º corte está listo

### 2. Para Administrador (Panel de Admin)
✅ **Página "Manage Rewards" (/admin/manage_rewards.php)**
- Formulario para registrar cortes completados
- Ingresa: Teléfono del cliente, Servicio realizado
- Tabla con lista de TODOS los clientes:
  - Nombre, Teléfono, Total de Cortes
  - Barra mini de progreso (visual)
  - Cortes gratis ganados
  - Fecha de registro
- Se actualiza automáticamente cada 10 segundos

---

## Base de Datos

### Tabla: `customers`
```sql
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    phone_number VARCHAR(20) UNIQUE NOT NULL,
    customer_name VARCHAR(100),
    email VARCHAR(100),
    total_cuts INT DEFAULT 0,
    free_cuts_earned INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### Tabla: `rewards`
```sql
CREATE TABLE rewards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    cut_number INT,
    service_id INT,
    booking_id INT,
    is_free_cut BOOLEAN DEFAULT FALSE,
    cut_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (service_id) REFERENCES services(id),
    FOREIGN KEY (booking_id) REFERENCES bookings(id)
);
```

---

## API Endpoints

### Registro / Obtener Cliente (solo administrador)
**POST** `/api/rewards_api.php`
```json
{
    "action": "register",
    "phone": "555-123-4567",
    "name": "John Doe",
    "email": "john@email.com"
}
```

**Respuesta (Nuevo):**
```json
{
    "success": true,
    "message": "Customer registered successfully",
    "data": {
        "id": 1,
        "phone_number": "555-123-4567",
        "total_cuts": 0,
        "free_cuts_earned": 0
    }
}
```

**Respuesta (Existente):**
```json
{
    "success": true,
    "message": "Customer already registered",
    "data": {
        "id": 1,
        "phone_number": "555-123-4567",
        "total_cuts": 3,
        "free_cuts_earned": 0
    }
}
```

### Obtener Progreso
**POST** `/api/rewards_api.php` con `action=get_rewards` en la sesión verificada.
La sesión determina el teléfono; el administrador también puede consultar por
`phone`. La lista de clientes y el registro de cortes requieren sesión de administrador.

Los clientes envían `action=send_code`, `mode=join` o `mode=check`, `country_code`
y `phone_number` por POST a `api/verification_api.php`. Para `join` también se
envía `customer_name`. Después envían `action=verify_code` y `verification_code`
en la misma sesión. Una cuenta nueva se crea solo después de verificar el código;
`check` nunca crea una cuenta. Se requieren las tablas de recompensas, las columnas
de verificación y una configuración funcional de Twilio.

**Respuesta:**
```json
{
    "success": true,
    "data": {
        "id": 1,
        "phone_number": "555-123-4567",
        "customer_name": "John Doe",
        "total_cuts": 6,
        "free_cuts_earned": 0,
        "progress": 6,
        "cuts_until_free": 0,
        "is_free_cut_ready": true
    }
}
```

### Registrar Corte Completado
**POST** `/api/rewards_api.php`
```json
{
    "action": "add_cut",
    "customer_id": 1,
    "service_id": 1,
    "booking_id": 10
}
```

**Respuesta (Corte Normal):**
```json
{
    "success": true,
    "message": "Cut recorded successfully",
    "data": {
        "total_cuts": 6,
        "is_free_cut": false,
        "free_cuts_earned": 0
    }
}
```

**Respuesta (7º Corte - GRATIS):**
```json
{
    "success": true,
    "message": "🎉 Congratulations! This cut is FREE!",
    "data": {
        "total_cuts": 7,
        "is_free_cut": true,
        "free_cuts_earned": 1
    }
}
```

### Obtener Todos los Clientes
**GET** `/api/rewards_api.php?action=get_all_customers`

**Respuesta:**
```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "phone_number": "555-123-4567",
            "customer_name": "John Doe",
            "email": "john@email.com",
            "total_cuts": 7,
            "free_cuts_earned": 1,
            "created_at": "2024-11-17 15:00:00"
        }
    ]
}
```

---

## Archivos Creados

```
C:\Software\BarberSoftware\
├── api/
│   ├── rewards_setup.php          (Script de configuración - ejecutar UNA VEZ)
│   └── rewards_api.php            (API backend para recompensas)
├── admin/
│   └── manage_rewards.php         (Panel de administración)
├── index.html                     (Con nueva sección de recompensas)
├── app.js                         (Con funciones JavaScript de recompensas)
└── styles-dark.css                (Con estilos para rewards)
```

---

## Flujo de Uso

### Cliente
1. ✅ Cliente abre la web
2. ✅ Ve sección "Loyalty Rewards Program"
3. ✅ Hace clic en "Check Your Rewards"
4. ✅ Ingresa número de teléfono (con nombre/email si es nuevo)
5. ✅ Ve su progreso y estado actual
6. ✅ Después de 7 cortes, verá "🎉 You Have a Free Cut Ready!"

### Barbero (Admin)
1. ✅ Accede a `/admin/manage_rewards.php`
2. ✅ Ingresa teléfono del cliente y servicio realizado
3. ✅ Hace clic en "Register Cut"
4. ✅ Sistema suma 1 corte al cliente
5. ✅ Si es el 7º corte → Automáticamente se marca como GRATIS y gana 1 corte free
6. ✅ Tabla se actualiza en tiempo real

---

## Colores & Diseño

```css
/* Paleta de Colores del Sistema */
--primary-dark:     #0a0e27    (Negro profundo)
--primary-blue:     #1a7fe0    (Azul elegante)
--secondary-blue:   #2a9eff    (Azul brillante)
--accent-blue:      #5eb3ff    (Azul claro)
--gold:             #d4af37    (Dorado)
--white:            #ffffff    (Blanco)
--text-muted:       #a0aec0    (Gris suave)
```

---

## Personalización

### Cambiar número de cortes para recompensa
En `api/rewards_api.php`, busca línea con `$cuts_until_free = 7`:
```php
// Para cambiar a cada 5 cortes gratis:
$cuts_until_free = 5 - ($customer['total_cuts'] % 5);
```

### Cambiar mensaje de corte gratis
En `api/rewards_api.php`, línea de mensaje:
```php
$response['message'] = '🎉 ¡Felicidades! ¡Este corte es GRATIS!';
```

### Personalizar estilos
Edita `styles-dark.css` sección `/* ===== REWARDS SECTION =====`

---

## Troubleshooting

### Error: "Customer not found"
- Verifica que el cliente se haya registrado primero
- Asegúrate de usar el mismo formato de teléfono

### Las tablas no se crearon
- Ejecuta manualmente: `http://localhost/BarberSoftware/api/rewards_setup.php`
- Verifica la conexión a la base de datos

### El modal no abre
- Verifica que `app.js` esté actualizado
- Busca errores en la consola del navegador (F12)
- Limpia el caché del navegador (Ctrl+Shift+R)

---

## Seguridad

✅ Contra inyecciones SQL: Usar `bind_param`
✅ Contra CSRF: Usar formularios POST
✅ Contra acceso no autorizado: Verificar `session['admin_logged_in']`

---

## Próximas Mejoras (Futuro)

- [ ] SMS/Email de notificación cuando corte está cerca de ser gratis
- [ ] Dashboard de estadísticas de recompensas
- [ ] Exportar lista de clientes a CSV
- [ ] Sistema de referidos
- [ ] Integración con booking automático

---

**Versión:** 1.0
**Creado:** 2024-11-17
**Última actualización:** 2024-11-17
