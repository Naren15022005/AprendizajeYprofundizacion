# 📋 Levantamiento de Requerimientos - ERP Modular Adaptable

## 📊 **Información del Proyecto**

**Nombre:** ERP Modular Adaptable  
**Tipo:** Sistema de Gestión Empresarial (SaaS Multi-tenant)  
**Objetivo:** Crear un ERP base configurable que se adapte a diferentes tipos de negocios sin reescribir código  
**Alcance Inicial:** MVP con módulos de Inventario y Ventas  
**Industrias Target:** Retail, Servicios, Manufactura, E-commerce  

---

## 🎯 **Requerimientos Funcionales**

### **RF-CORE: Sistema Base (Sprint 0-1)**

#### **RF-CORE-001: Multi-tenancy (Aislamiento por Empresa)**
**Prioridad:** 🔴 CRÍTICA  
**Descripción:** El sistema debe permitir que múltiples empresas (tenants) usen la misma instalación con datos completamente aislados.

**Criterios de Aceptación:**
- ✅ Cada empresa tiene su propia BD lógica o schema separado
- ✅ Usuario NO puede ver datos de otra empresa aunque intente hackear URLs
- ✅ Un usuario puede pertenecer a múltiples empresas (selector de empresa al login)
- ✅ Subdominios personalizados: `empresa1.erp.com`, `empresa2.erp.com`

**Flujo de Implementación:**
```mermaid
graph TD
    A[Dev #2: Config Docker con PostgreSQL] --> B[Dev #1: Implementar Multi-tenancy Package]
    B --> C[Dev #1: Middleware TenantScope]
    C --> D[Dev #1: Schema per Tenant o Tenant Column]
    D --> E[Dev #3: Selector de Empresa en UI]
    E --> F[Dev #2: Subdomain Routing en Nginx]
    F --> G[Testing: Verificar aislamiento de datos]
```

**Responsables:**
- **Dev #1:** Implementar lógica backend (Laravel Tenancy Package)
- **Dev #2:** Configurar subdominios en Nginx/Docker
- **Dev #3:** Crear UI de selector de empresa
- **Dev #4:** N/A en esta fase

**Dependencias:** RF-CORE-002 (Auth primero)

---

#### **RF-CORE-002: Autenticación y Autorización**
**Prioridad:** 🔴 CRÍTICA  
**Descripción:** Sistema robusto de login/logout con roles y permisos granulares.

**Criterios de Aceptación:**
- ✅ Opción A (SPA primero): Laravel Sanctum con cookie HttpOnly y CSRF habilitado (sin refresh token)
- ✅ Opción B (APIs públicas/móvil): JWT u OAuth2 (Laravel Passport) con access y refresh tokens, rotación y revocación
- ✅ 2FA opcional (TOTP con Google Authenticator)
- ✅ Roles: Super Admin, Admin Empresa, Gerente, Vendedor, Almacenero, Contador
- ✅ Permisos granulares: `inventory.view`, `sales.create`, `reports.export`
- ✅ Logs de auditoría: quién hizo qué y cuándo

**Flujo de Implementación:**
```mermaid
sequenceDiagram
    participant Dev3 as Dev #3 (Frontend)
    participant Dev1 as Dev #1 (Backend)
    participant DB as PostgreSQL
    
    Dev3->>Dev1: POST /api/login {email, password}
    Dev1->>DB: Verificar credenciales
    DB-->>Dev1: Usuario encontrado
    Dev1->>Dev1: Generar JWT Token
    Dev1-->>Dev3: {token, user, permissions}
  Dev3->>Dev3: Guardar sesión de forma segura (cookie HttpOnly en Opción A)
    Dev3->>Dev1: GET /api/users (con token en header)
    Dev1->>Dev1: Middleware verifica token
    Dev1->>Dev1: Middleware verifica permiso 'users.view'
    Dev1-->>Dev3: Lista de usuarios
```

**Responsables:**
- **Dev #1:** API endpoints, middleware, políticas de permisos
- **Dev #3:** Páginas de login, guards en Angular, interceptor HTTP
- **Dev #2:** Configurar HTTPS/SSL para tokens seguros
- **Dev #4:** N/A

**Dependencias:** Ninguna (es la base)

**Notas técnicas:**
- En producción, evitar almacenar tokens en `localStorage`; preferir cookies HttpOnly (Sanctum) o Secure Storage en apps móviles.
- Para multi-tenant, incluir `tenant_id`/subdominio en el contexto de autenticación para scoping de permisos.

---

#### **RF-CORE-003: Gestión de Usuarios y Roles**
**Prioridad:** 🔴 CRÍTICA  
**Descripción:** CRUD completo de usuarios con asignación de roles y permisos.

**Criterios de Aceptación:**
- ✅ Crear/Editar/Eliminar usuarios (soft delete)
- ✅ Asignar múltiples roles a un usuario
- ✅ Personalizar permisos por usuario (override roles)
- ✅ Invitar usuarios por email (token de activación)
- ✅ Desactivar usuarios sin perder su historial
- ✅ Exportar lista de usuarios a Excel

**Flujo de Implementación:**
```mermaid
graph LR
    A[Dev #1: Crear modelo User] --> B[Dev #1: Crear modelo Role]
    B --> C[Dev #1: Crear modelo Permission]
    C --> D[Dev #1: Relaciones many-to-many]
    D --> E[Dev #1: API CRUD users]
    E --> F[Dev #3: Tabla de usuarios con DataTable]
    F --> G[Dev #3: Modal crear/editar usuario]
    G --> H[Dev #3: Selector de roles con checkboxes]
    H --> I[Dev #2: Testing E2E crear usuario]
```

**Responsables:**
- **Dev #1:** Backend completo (modelos, controllers, policies)
- **Dev #3:** Formularios y tabla de usuarios
- **Dev #2:** Testing de integración
- **Dev #4:** N/A

**Dependencias:** RF-CORE-002

---

#### **RF-CORE-004: Dashboard Configurable**
**Prioridad:** 🟡 MEDIA  
**Descripción:** Dashboard principal con widgets personalizables según rol y preferencias.

**Criterios de Aceptación:**
- ✅ Widgets: Ventas del día, Stock bajo, Tareas pendientes, Gráficos
- ✅ Usuario puede arrastrar y ordenar widgets
- ✅ Guardar configuración de dashboard por usuario
- ✅ Diferentes dashboards por rol (vendedor ve ventas, almacenero ve stock)
- ✅ Widgets en tiempo real (WebSockets para notificaciones)

**Flujo de Implementación:**
```mermaid
graph TD
    A[Dev #3: Librería de Widgets Grid Layout] --> B[Dev #1: API /api/widgets]
    B --> C[Dev #1: Endpoint guardar config dashboard]
    C --> D[Dev #3: Componentes widgets individuales]
    D --> E[Dev #3: Drag & Drop functionality]
    E --> F[Dev #1: WebSockets con Laravel Echo]
    F --> G[Dev #3: Escuchar eventos en tiempo real]
    G --> H[Dev #4: N/A]
```

**Responsables:**
- **Dev #1:** API de widgets, WebSockets
- **Dev #3:** UI completa del dashboard
- **Dev #2:** Configurar Redis para WebSockets
- **Dev #4:** N/A

**Dependencias:** RF-CORE-003

---

#### **RF-CORE-005: Sistema de Notificaciones**
**Prioridad:** 🟡 MEDIA  
**Descripción:** Notificaciones en tiempo real (in-app, email, push).

**Criterios de Aceptación:**
- ✅ Notificaciones in-app (campana en navbar)
- ✅ Email notifications (stock bajo, venta realizada)
- ✅ Push notifications (PWA en móvil)
- ✅ Centro de notificaciones con historial
- ✅ Marcar como leído/no leído
- ✅ Configuración: usuario elige qué notificaciones recibir

**Flujo de Implementación:**
```mermaid
sequenceDiagram
    participant Event as Evento (Venta Creada)
    participant Backend as Dev #1 (Laravel)
    participant Queue as Redis Queue
    participant Email as Servicio Email
    participant WS as WebSocket
    participant Frontend as Dev #3 (Angular)
    
    Event->>Backend: VentaCreada::dispatch()
    Backend->>Queue: Job: SendNotifications
    Queue->>Email: Enviar email a gerente
    Queue->>WS: Broadcast event
    WS->>Frontend: Notificación en tiempo real
    Frontend->>Frontend: Mostrar toast + update campana
```

**Responsables:**
- **Dev #1:** Sistema de eventos, jobs, email templates
- **Dev #3:** Componente notificaciones, service worker PWA
- **Dev #2:** Configurar colas Redis + Laravel Horizon
- **Dev #4:** N/A

**Dependencias:** RF-CORE-004

---

### **RF-MOD-INV: Módulo de Inventario (Sprint 2)**

#### **RF-MOD-INV-001: Gestión de Productos**
**Prioridad:** 🔴 CRÍTICA  
**Descripción:** CRUD de productos con variantes, precios múltiples y stock.

**Criterios de Aceptación:**
- ✅ Crear producto con: código, nombre, descripción, categoría, marca
- ✅ Variantes: color, talla, peso (SKU auto-generado)
- ✅ Múltiples precios: costo, venta, mayoreo, promoción
- ✅ Stock por ubicación/almacén
- ✅ Producto con imágenes (min 1, max 5)
- ✅ Productos de tipo: físico, servicio, digital
- ✅ Control de lotes y fechas de vencimiento (opcional)

**Campos Personalizados (Adaptabilidad):**
```json
{
  "custom_fields": {
    "garantia_meses": 12,
    "proveedor_id": 456,
    "es_perecedero": true,
    "temperatura_almacenamiento": "-18°C"
  }
}
```

**Flujo de Implementación:**
```mermaid
graph TD
    A[Dev #1: Tabla products con JSONB custom_fields] --> B[Dev #1: Tabla product_variants]
    B --> C[Dev #1: Tabla product_prices]
    C --> D[Dev #1: API CRUD con validaciones]
    D --> E[Dev #3: Formulario multi-step crear producto]
    E --> F[Dev #3: Grid de variantes dinámico]
    F --> G[Dev #3: Upload de imágenes con preview]
    G --> H[Dev #4: IA generar descripciones optimizadas SEO]
```

**Responsables:**
- **Dev #1:** Backend completo con lógica de variantes
- **Dev #3:** Formularios complejos con validaciones
- **Dev #2:** Configurar storage S3 para imágenes
- **Dev #4:** IA para auto-completar descripciones

**Dependencias:** RF-CORE-003

---

#### **RF-MOD-INV-002: Control de Stock**
**Prioridad:** 🔴 CRÍTICA  
**Descripción:** Seguimiento en tiempo real de entradas/salidas de inventario.

**Criterios de Aceptación:**
- ✅ Stock por almacén/ubicación
- ✅ Movimientos: entrada, salida, transferencia, ajuste
- ✅ Kardex detallado por producto (FIFO/LIFO/Average)
- ✅ Alertas de stock mínimo/máximo
- ✅ Reservas de stock (pedidos pendientes)
- ✅ Inventario físico vs sistema (reconciliación)
 - ✅ Control de concurrencia: bloqueos pesimistas/`SELECT FOR UPDATE` al descontar stock
 - ✅ Idempotencia en movimientos para evitar doble registro ante reintentos

**Flujo de Implementación:**
```mermaid
sequenceDiagram
    participant Vendedor as Dev #3 (UI Venta)
    participant API as Dev #1 (Backend)
    participant DB as PostgreSQL
    participant Queue as Redis Queue
    participant IA as Dev #4 (IA Predicción)
    
    Vendedor->>API: POST /api/sales (producto_id: 123, qty: 5)
    API->>DB: BEGIN TRANSACTION
    API->>DB: Check stock disponible
    DB-->>API: Stock actual: 50
    API->>DB: UPDATE stock: 50 - 5 = 45
    API->>DB: INSERT movement (salida, -5)
    API->>DB: COMMIT
    API->>Queue: Job: CheckStockMinimo
    Queue->>API: Stock 45 < stock_minimo 50
    Queue->>API: Notificar a almacenero
    API->>IA: Trigger predicción de demanda
    IA-->>API: Recomendación: comprar 100 unidades
```

**Responsables:**
- **Dev #1:** Lógica de movimientos, transacciones DB
- **Dev #3:** Pantalla de movimientos y kardex
- **Dev #2:** Configurar colas para procesos pesados
- **Dev #4:** IA predicción de demanda

**Dependencias:** RF-MOD-INV-001

---

#### **RF-MOD-INV-003: Importación/Exportación Masiva**
**Prioridad:** 🟡 MEDIA  
**Descripción:** Importar productos desde Excel/CSV y exportar inventario.

**Criterios de Aceptación:**
- ✅ Template Excel descargable con campos requeridos
- ✅ Validación de archivo antes de importar (mostrar errores)
- ✅ Importación en background (barra de progreso)
- ✅ Reporte de errores: fila X tiene error Y
- ✅ Exportar inventario completo a Excel/CSV/PDF
- ✅ Filtros antes de exportar (categoría, marca, stock)

**Flujo de Implementación:**
```mermaid
graph LR
    A[Dev #3: Upload Excel] --> B[Dev #1: Validar estructura]
    B --> C[Dev #1: Queue Job ImportProducts]
    C --> D[Dev #1: Procesar por lotes batch 100]
    D --> E[Dev #1: Log errores en tabla]
    E --> F[Dev #3: WebSocket progreso en tiempo real]
    F --> G[Dev #3: Modal reporte errores]
    G --> H[Dev #4: IA corregir errores automáticamente]
```

**Responsables:**
- **Dev #1:** Laravel Excel package, validaciones, jobs
- **Dev #3:** UI upload, barra de progreso
- **Dev #2:** Optimizar workers para importaciones grandes
- **Dev #4:** IA detectar y corregir errores comunes

**Dependencias:** RF-MOD-INV-001

---

#### **RF-MOD-INV-004: Códigos de Barra y Etiquetas**
**Prioridad:** 🟡 MEDIA  
**Descripción:** Generar códigos de barra y etiquetas imprimibles.

**Criterios de Aceptación:**
- ✅ Generar código de barra automático (EAN-13, UPC, Code 128)
- ✅ Escanear código con cámara web (búsqueda rápida)
- ✅ Imprimir etiquetas: código, nombre, precio (formato Zebra/PDF)
- ✅ Template de etiquetas personalizable
- ✅ Imprimir lote de etiquetas (productos seleccionados)

**Flujo de Implementación:**
```mermaid
graph TD
    A[Dev #1: Librería generación códigos] --> B[Dev #1: Endpoint /api/products/id/barcode.svg]
    B --> C[Dev #3: Componente escaneo con cámara]
    C --> D[Dev #3: PDF de etiquetas con PrimeNG]
    D --> E[Dev #2: Config impresora Zebra via CUPS]
    E --> F[Dev #4: N/A]
```

**Responsables:**
- **Dev #1:** API generación códigos
- **Dev #3:** Scanner y diseño etiquetas
- **Dev #2:** Setup impresora térmica
- **Dev #4:** N/A

**Dependencias:** RF-MOD-INV-001

---

### **RF-MOD-SAL: Módulo de Ventas (Sprint 3)**

#### **RF-MOD-SAL-001: Punto de Venta (POS)**
**Prioridad:** 🔴 CRÍTICA  
**Descripción:** Interfaz tipo caja registradora para ventas rápidas.

**Criterios de Aceptación:**
- ✅ Búsqueda rápida por código/nombre/scanner
- ✅ Agregar productos a carrito con cantidad
- ✅ Aplicar descuentos: por producto, por total, porcentaje o monto fijo
- ✅ Múltiples métodos de pago: efectivo, tarjeta, transferencia, mixto
- ✅ Calcular vuelto automáticamente
- ✅ Imprimir ticket (impresora térmica o PDF)
- ✅ Ventas a crédito (registrar deuda)
- ✅ Modo offline (guarda en IndexedDB, sincroniza después)
 - ✅ Transacción atómica: venta, ítems y movimientos de stock con rollback en caso de error
 - ✅ Idempotency-Key en `POST /api/sales` para prevenir ventas duplicadas
 - ✅ Control de concurrencia de stock (bloqueo por ítem durante la venta)
 - ✅ Reconciliación offline con resolución de conflictos (primero en llegar, merge por timestamp o reglas definidas)

**Flujo de Implementación:**
```mermaid
sequenceDiagram
    participant Cajero as Dev #3 (POS UI)
    participant API as Dev #1 (Backend)
    participant DB as PostgreSQL
    participant Printer as Impresora
    
    Cajero->>Cajero: Escanear producto (código: 7501234567890)
    Cajero->>API: GET /api/products?barcode=7501234567890
    API-->>Cajero: {id: 123, name: "Coca Cola 600ml", price: 15}
    Cajero->>Cajero: Agregar al carrito (3 unidades)
    Cajero->>Cajero: Total: 45 MXN
    Cajero->>Cajero: Aplicar descuento 10%: Total 40.50 MXN
    Cajero->>API: POST /api/sales {items, payment, discount}
    API->>DB: INSERT sale + sale_items
    API->>DB: UPDATE stock (descontar 3 unidades)
    API-->>Cajero: {sale_id: 456, ticket_url}
    Cajero->>Printer: Imprimir ticket
```

**Responsables:**
- **Dev #1:** API ventas, cálculo de totales, descuentos
- **Dev #3:** UI POS optimizada (teclado shortcuts, táctil)
- **Dev #2:** Configurar impresora térmica + modo offline PWA
- **Dev #4:** N/A

**Dependencias:** RF-MOD-INV-002

---

#### **RF-MOD-SAL-002: Facturación Electrónica**
**Prioridad:** 🔴 CRÍTICA (Colombia/México)  
**Descripción:** Generar facturas electrónicas válidas según regulación local.

**Criterios de Aceptación:**
- ✅ Generar XML según formato DIAN (Colombia) o SAT (México)
- ✅ Firmar con certificado digital
- ✅ Enviar a plataforma gubernamental (DIAN/SAT)
- ✅ Recibir CUFE/UUID de aprobación
- ✅ Generar PDF con código QR y sello digital
- ✅ Enviar factura por email al cliente
- ✅ Notas crédito y débito (anulaciones)

**Flujo de Implementación:**
```mermaid
graph TD
    A[Dev #1: Integrar SDK DIAN/SAT] --> B[Dev #1: Generar XML desde venta]
    B --> C[Dev #1: Firmar con certificado .p12]
    C --> D[Dev #1: POST a API DIAN/SAT]
    D --> E[Dev #1: Recibir CUFE y guardar]
    E --> F[Dev #1: Generar PDF con QR]
    F --> G[Dev #4: Enviar email con factura via n8n]
    G --> H[Dev #3: Pantalla consultar facturas]
```

**Responsables:**
- **Dev #1:** Integración completa con DIAN/SAT
- **Dev #3:** UI lista de facturas, reenviar email
- **Dev #2:** Configurar certificados SSL en servidor
- **Dev #4:** Automatizar envío email + backup facturas en S3

**Dependencias:** RF-MOD-SAL-001

---

#### **RF-MOD-SAL-003: Cotizaciones y Pedidos**
**Prioridad:** 🟡 MEDIA  
**Descripción:** Crear cotizaciones que se convierten en pedidos y luego en ventas.

**Criterios de Aceptación:**
- ✅ Crear cotización con productos, precios, descuentos
- ✅ Generar PDF profesional con logo empresa
- ✅ Enviar cotización por email al cliente
- ✅ Cliente puede aprobar cotización (link único)
- ✅ Convertir cotización en pedido
- ✅ Convertir pedido en venta (genera factura)
- ✅ Estados: Borrador, Enviada, Aprobada, Rechazada, Vencida

**Flujo de Implementación:**
```mermaid
stateDiagram-v2
    [*] --> Borrador
    Borrador --> Enviada: Vendedor envía
    Enviada --> Aprobada: Cliente aprueba
    Enviada --> Rechazada: Cliente rechaza
    Enviada --> Vencida: Pasa fecha límite
    Aprobada --> Pedido: Convertir
    Pedido --> Venta: Procesar pago
    Venta --> [*]
```

**Responsables:**
- **Dev #1:** Backend estado de cotizaciones, conversión
- **Dev #3:** Formulario cotizaciones, vista cliente
- **Dev #2:** N/A
- **Dev #4:** IA sugerir productos relacionados en cotización

**Dependencias:** RF-MOD-SAL-001

---

#### **RF-MOD-SAL-004: CRM Básico (Clientes)**
**Prioridad:** 🟡 MEDIA  
**Descripción:** Gestión de clientes con historial de compras.

**Criterios de Aceptación:**
- ✅ CRUD de clientes: nombre, email, teléfono, dirección, RFC/NIT
- ✅ Historial de compras por cliente
- ✅ Cuenta corriente (créditos y pagos)
- ✅ Etiquetas/categorías de clientes (VIP, Frecuente, Moroso)
- ✅ Exportar lista de clientes
- ✅ Importar clientes desde Excel

**Flujo de Implementación:**
```mermaid
graph LR
    A[Dev #1: Modelo Customer] --> B[Dev #1: Relación con Sales]
    B --> C[Dev #1: Calcular cuenta corriente]
    C --> D[Dev #3: CRUD clientes]
    D --> E[Dev #3: Modal historial de compras]
    E --> F[Dev #4: IA segmentación automática clientes]
    F --> G[Dev #4: Predicción churn clientes inactivos]
```

**Responsables:**
- **Dev #1:** Backend clientes y relaciones
- **Dev #3:** UI gestión clientes
- **Dev #2:** N/A
- **Dev #4:** IA análisis comportamiento clientes

**Dependencias:** RF-MOD-SAL-001

---

#### **RF-MOD-SAL-005: Reportes de Ventas**
**Prioridad:** 🟡 MEDIA  
**Descripción:** Dashboards y reportes de análisis de ventas.

**Criterios de Aceptación:**
- ✅ Ventas por día/semana/mes/año (gráficos)
- ✅ Top 10 productos más vendidos
- ✅ Ventas por vendedor (comisiones)
- ✅ Ventas por categoría/marca
- ✅ Comparativa periodos (mes actual vs mes anterior)
- ✅ Exportar reportes a Excel/PDF
- ✅ Filtros: fecha, vendedor, cliente, categoría

**Flujo de Implementación:**
```mermaid
graph TD
    A[Dev #1: Query optimizada con índices] --> B[Dev #1: Cache Redis para reportes]
    B --> C[Dev #3: Librería gráficos Chart.js/ApexCharts]
    C --> D[Dev #3: Filtros avanzados]
    D --> E[Dev #3: Export Excel con estilos]
    E --> F[Dev #4: IA insights automáticos]
    F --> G[Dev #4: Alertas: ventas cayeron 20% vs semana pasada]
```

**Responsables:**
- **Dev #1:** Queries optimizadas, caché
- **Dev #3:** Dashboards visuales
- **Dev #2:** Configurar Redis para caché de reportes
- **Dev #4:** IA análisis predictivo y alertas

**Dependencias:** RF-MOD-SAL-001

---

### **RF-ADM: Módulo de Administración**

#### **RF-ADM-001: Configuración por Empresa**
**Prioridad:** 🔴 CRÍTICA  
**Descripción:** Cada empresa puede configurar su ERP según sus necesidades.

**Criterios de Aceptación:**
- ✅ Datos de la empresa: nombre, logo, RFC/NIT, dirección
- ✅ Activar/Desactivar módulos (Inventario, Ventas, CRM, etc.)
- ✅ Configurar campos personalizados por módulo
- ✅ Definir flujos de trabajo personalizados
- ✅ Configurar impuestos (IVA, retenciones)
- ✅ Monedas y tasas de cambio
- ✅ Configurar numeración de documentos (facturas, pedidos)

**Ejemplo JSON de Configuración:**
```json
{
  "modules": {
    "inventory": true,
    "sales": true,
    "crm": true,
    "manufacturing": false
  },
  "custom_fields": {
    "products": [
      {"name": "garantia_meses", "type": "number", "required": false},
      {"name": "proveedor_preferido", "type": "select", "options": ["Proveedor A", "Proveedor B"]}
    ],
    "customers": [
      {"name": "sector_industrial", "type": "text", "required": true}
    ]
  },
  "workflows": {
    "sale_approval": {
      "enabled": true,
      "threshold_amount": 10000,
      "approvers": ["gerente@empresa.com"]
    }
  },
  "taxes": [
    {"name": "IVA", "rate": 19, "applies_to": "products"},
    {"name": "Retefuente", "rate": 2.5, "applies_to": "services"}
  ]
}
```

**Flujo de Implementación:**
```mermaid
graph TD
    A[Dev #1: Tabla tenant_configs con JSONB] --> B[Dev #1: Validación schema JSON]
    B --> C[Dev #1: API guardar/leer config]
    C --> D[Dev #3: Wizard setup inicial]
    D --> E[Dev #3: Panel administración modular]
    E --> F[Dev #3: Constructor campos personalizados]
    F --> G[Dev #4: N/A]
```

**Responsables:**
- **Dev #1:** Backend configuraciones dinámicas
- **Dev #3:** UI wizard + constructor de campos
- **Dev #2:** N/A
- **Dev #4:** N/A

**Dependencias:** RF-CORE-001

---

#### **RF-ADM-002: Ciclo de vida del Tenant (Onboarding, Portabilidad y Offboarding)**
**Prioridad:** 🔴 CRÍTICA  
**Descripción:** Gestionar alta/baja de empresas con exportación de datos y límites por plan.

**Criterios de Aceptación:**
- ✅ Onboarding: crear empresa con wizard inicial (datos, impuestos, moneda, subdominio)
- ✅ Portabilidad: exportación completa por tenant (JSON/CSV y archivos) bajo solicitud del admin
- ✅ Offboarding: borrado/anonimización con política de retención configurable (cumplimiento legal)
- ✅ Límites por plan: cuotas y rate limiting por tenant (usuarios, documentos/mes, almacenamiento)
- ✅ Observabilidad por tenant: métricas de uso y costos aproximados

**Flujo de Implementación:**
```mermaid
graph TD
  A[Dev #1: Endpoints lifecycle tenant] --> B[Dev #1: Export/Import jobs]
  B --> C[Dev #2: Storage cifrado y firmado]
  C --> D[Dev #3: Wizard onboarding + panel de límites]
  D --> E[Dev #1: Rate limiting por tenant]
```

**Responsables:**
- **Dev #1:** APIs y jobs de exportación/borrado; rate limiting por tenant
- **Dev #2:** Almacenamiento cifrado y lifecycle de archivos
- **Dev #3:** UI wizard de onboarding y panel de administración
- **Dev #4:** Automatizaciones de notificación y backups previos al offboarding

**Dependencias:** RF-CORE-001, RF-ADM-001

---

## 🚫 **Requerimientos No Funcionales**

### **RNF-001: Rendimiento**

#### **RNF-001-001: Tiempo de Respuesta**
**Criterio:** 
- ✅ API responde en < 200ms (percentil 95)
- ✅ Queries complejas < 1 segundo
- ✅ Carga inicial de página < 3 segundos
- ✅ POS procesa venta en < 2 segundos

**Responsables:**
- **Dev #1:** Optimizar queries (índices, eager loading)
- **Dev #2:** Redis cache, query caching
- **Dev #3:** Lazy loading, code splitting en Angular

**Herramientas:**
- Laravel Debugbar, Laravel Telescope
- Redis para caché
- CDN para assets estáticos
- Índices en BD

---

#### **RNF-001-002: Escalabilidad**
**Criterio:**
- ✅ Soportar 100 usuarios simultáneos por empresa
- ✅ Soportar 1000 empresas (tenants) en misma instancia
- ✅ Base de datos hasta 1TB sin degradación
- ✅ Procesar 10,000 ventas por día por empresa

**Responsables:**
- **Dev #2:** Horizontal scaling con Docker Swarm/Kubernetes
- **Dev #1:** Optimización de queries N+1
- **Dev #2:** Load balancer Nginx

**Herramientas:**
- Docker Swarm o Kubernetes
- PostgreSQL con particionamiento
- Redis cluster
- Load balancer

---

### **RNF-002: Seguridad**

#### **RNF-002-001: Autenticación y Autorización**
**Criterio:**
- ✅ Passwords encriptados con bcrypt (cost 12)
- ✅ JWT tokens con expiración (15 min access, 7 días refresh)
- ✅ Rate limiting: 60 requests/minuto por IP
- ✅ Protección contra SQL Injection (Eloquent ORM)
- ✅ Protección contra XSS (sanitización de inputs)
- ✅ HTTPS obligatorio en producción

**Responsables:**
- **Dev #1:** Implementar rate limiting, validaciones
- **Dev #2:** Configurar SSL/TLS, WAF (Web Application Firewall)
- **Dev #3:** Sanitización en frontend

**Herramientas:**
- Laravel Sanctum
- Fail2ban
- ModSecurity WAF
- Let's Encrypt SSL

---

#### **RNF-002-002: Auditoría**
**Criterio:**
- ✅ Log de todas las acciones críticas (CRUD)
- ✅ Logs incluyen: user_id, IP, timestamp, acción, datos antes/después
- ✅ Retención de logs: 1 año
- ✅ Logs inmutables (no pueden editarse)

**Responsables:**
- **Dev #1:** Laravel Auditing package
- **Dev #2:** Backup automático de logs a S3

**Herramientas:**
- Laravel Auditing
- AWS S3 para logs históricos

---

### **RNF-003: Disponibilidad**

#### **RNF-003-001: Uptime**
**Criterio:**
- ✅ 99.5% uptime (máximo 3.65 horas downtime/mes)
- ✅ Backups automáticos diarios (PostgreSQL dump)
- ✅ Backups incrementales cada 4 horas
- ✅ Disaster recovery: restaurar BD en < 30 minutos

**Responsables:**
- **Dev #2:** Configurar backups automáticos
- **Dev #2:** Setup servidor de respaldo (failover)

**Herramientas:**
- Cron jobs para backups
- pg_dump + compression
- AWS S3 o Backblaze B2 para storage

---

#### **RNF-003-002: Modo Offline (POS)**
**Criterio:**
- ✅ POS funciona sin internet (IndexedDB)
- ✅ Sincronización automática al recuperar conexión
- ✅ Detección de conflictos (mismo producto vendido offline en 2 cajas)

**Responsables:**
- **Dev #3:** Service Worker + IndexedDB
- **Dev #1:** API de sincronización con resolución de conflictos

**Herramientas:**
- Angular PWA
- IndexedDB
- Background sync API

---

### **RNF-004: Usabilidad**

#### **RNF-004-001: Experiencia de Usuario**
**Criterio:**
- ✅ Responsive design (móvil, tablet, desktop)
- ✅ Accesibilidad WCAG 2.1 nivel AA
- ✅ Internacionalización (i18n): Español, Inglés, Portugués
- ✅ Temas: claro, oscuro, auto según sistema
- ✅ Atajos de teclado para acciones frecuentes

**Responsables:**
- **Dev #3:** UI/UX completo, i18n
- **Dev #2:** N/A

**Herramientas:**
- Tailwind CSS responsive
- Angular i18n
- ngx-translate

---

#### **RNF-004-002: Documentación**
**Criterio:**
- ✅ Manual de usuario por módulo (PDF + online)
- ✅ Videos tutoriales (5-10 min por módulo)
- ✅ Tooltips en formularios complejos
- ✅ Documentación API (Swagger/OpenAPI)

**Responsables:**
- **Dev #1:** Documentación API con Swagger
- **Dev #3:** Escribir manual de usuario
- **Dev #4:** Videos tutoriales con IA (voz generada)

**Herramientas:**
- Laravel Swagger
- Loom para videos
- GitBook o Docusaurus

---

### **RNF-005: Mantenibilidad**

#### **RNF-005-001: Código Limpio**
**Criterio:**
- ✅ PSR-12 coding standard (PHP)
- ✅ ESLint + Prettier (TypeScript)
- ✅ Cobertura de tests: > 70%
- ✅ Documentación de código (PHPDoc, TSDoc)
- ✅ Sin duplicación de código (DRY)

**Responsables:**
- **Dev #1:** Tests unitarios backend (PHPUnit)
- **Dev #3:** Tests unitarios frontend (Jasmine/Karma)
- **Dev #2:** CI ejecuta tests antes de deploy

**Herramientas:**
- PHP CS Fixer
- PHPUnit
- Jasmine, Karma, Cypress
- SonarQube para análisis de código

---

#### **RNF-005-002: Versionamiento**
**Criterio:**
- ✅ Git flow: branches main, develop, feature/*, hotfix/*
- ✅ Semantic versioning: v1.2.3 (major.minor.patch)
- ✅ CHANGELOG.md actualizado
- ✅ Releases tagged en GitHub

**Responsables:**
- **Dev #2:** Configurar Git hooks, CI/CD

**Herramientas:**
- Git hooks (Husky)
- Conventional commits

---

### **RNF-006: Compatibilidad**

#### **RNF-006-001: Navegadores**
**Criterio:**
- ✅ Chrome 100+
- ✅ Firefox 100+
- ✅ Safari 15+
- ✅ Edge 100+
- ❌ NO soportar IE11

**Responsables:**
- **Dev #3:** Testing cross-browser

**Herramientas:**
- BrowserStack
- Cypress E2E tests

---

#### **RNF-006-002: Dispositivos**
**Criterio:**
- ✅ Desktop (1920x1080+)
- ✅ Tablet (768x1024)
- ✅ Móvil (375x667+)
- ✅ POS: touch screen 15"

**Responsables:**
- **Dev #3:** Responsive design

**Herramientas:**
- Chrome DevTools
- Physical devices testing

---

### **RNF-007: Observabilidad**
**Criterio:**
- ✅ Logs estructurados en JSON con correlación por `request_id` y `tenant_id`
- ✅ Métricas clave: latencia P95/P99, tasa de errores, throughput, uso por tenant
- ✅ Trazas distribuidas para llamadas entre servicios/colas
- ✅ Dashboards y alertas basadas en SLOs

**Responsables:**
- **Dev #2:** Stack de observabilidad y alertas
- **Dev #1:** Instrumentación de código (APM, trazas)

**Herramientas:**
- OpenTelemetry, Prometheus, Grafana, Loki/ELK, Sentry, Laravel Telescope/Horizon

---

### **RNF-008: Versionado de API y compatibilidad**
**Criterio:**
- ✅ Estrategia de versionado (e.g., `/api/v1`) y política de deprecación documentada
- ✅ Cambios breaking sólo en versiones mayores; soporte de dos versiones activas mínimo
- ✅ Pruebas de contrato para garantizar compatibilidad

**Responsables:**
- **Dev #1:** Versionado y pruebas de contrato
- **Dev #3:** Adaptación del frontend por versión

**Herramientas:**
- OpenAPI/Swagger, Prism, Dredd o Schemathesis

---

### **RNF-009: Estrategias de despliegue**
**Criterio:**
- ✅ Despliegues sin downtime (Blue/Green o Canary)
- ✅ Rollback en < 5 minutos con última versión estable
- ✅ Migraciones de BD seguras (expand/contract)

**Responsables:**
- **Dev #2:** Pipelines y orquestación
- **Dev #1:** Estrategias de migración compatibles hacia atrás

**Herramientas:**
- GitHub Actions, Docker, Nginx, herramientas de orquestación (Swarm/K8s)

---

### **RNF-010: Privacidad y Cumplimiento**
**Criterio:**
- ✅ Exportación/borrado de datos por tenant (derechos ARCO/GDPR equivalentes)
- ✅ Cifrado en tránsito (TLS) y en reposo (volúmenes/archivos sensibles)
- ✅ Políticas de retención y anonimización
- ✅ Gestión segura de secretos y rotación

**Responsables:**
- **Dev #2:** Infra segura, secretos, cifrado at-rest
- **Dev #1:** Soporte de exportación/borrado a nivel aplicación

**Herramientas:**
- Secret Manager (GitHub/AWS), KMS, cifrado de volúmenes, HashiCorp Vault

---

### **RNF-011: Concurrencia e Idempotencia**
**Criterio:**
- ✅ Endpoints críticos (ventas, facturación) usan `Idempotency-Key`
- ✅ Reintentos con backoff y operaciones idempotentes en jobs
- ✅ Bloqueos adecuados para evitar sobreventa y condiciones de carrera

**Responsables:**
- **Dev #1:** Garantías de idempotencia y locking en dominio
- **Dev #2:** Retries/timeout en infraestructura y colas

**Herramientas:**
- Redis locks, base de datos con `SELECT FOR UPDATE`, colas con deduplicación

---

## 🔄 **Flujos de Trabajo por Desarrollador**

### **🔵 Dev #1 (Backend) - Flujo Típico**

```mermaid
graph TD
    A[Recibe RF del product owner] --> B[Diseña modelo de datos]
    B --> C[Crea migration + model]
    C --> D[Implementa lógica de negocio]
    D --> E[Crea API endpoint]
    E --> F[Escribe tests PHPUnit]
    F --> G[Documenta API en Swagger]
    G --> H[Code review con Dev #2]
    H --> I[Merge a develop]
    I --> J[Dev #3 consume API]
```

**Ejemplo:** RF-MOD-INV-001 (Gestión de Productos)
1. Diseña tablas: `products`, `product_variants`, `product_prices`
2. Crea migrations con campos + índices
3. Crea modelos Eloquent con relaciones
4. Implementa `ProductController` con CRUD
5. Validaciones con Form Request
6. Tests: crear producto, editar, eliminar, buscar
7. Documenta endpoint en Swagger
8. Push a `feature/inventory-products`
9. Pull request → Dev #2 revisa
10. Merge a `develop`

---

### **🟢 Dev #2 (DevOps) - Flujo Típico**

```mermaid
graph TD
    A[Setup inicial infraestructura] --> B[Configurar Docker]
    B --> C[Configurar CI/CD]
    C --> D[Monitorear builds]
    D --> E[Code review backend/frontend]
    E --> F[Testing de integración]
    F --> G[Deploy a staging]
    G --> H[Smoke tests producción]
    H --> I[Monitoreo post-deploy]
```

**Ejemplo:** Sprint 0 - Setup Docker
1. Instala Docker Desktop
2. Crea `docker-compose.yml` con servicios
3. Crea `Dockerfile` para PHP-FPM
4. Configura nginx con Laravel
5. Script `init.sh` para seed DB
6. Documenta en `README.md`: `docker-compose up`
7. Commit a `main`
8. Configura GitHub Actions para auto-deploy

---

### **🟡 Dev #3 (Frontend) - Flujo Típico**

```mermaid
graph TD
    A[Recibe RF + diseño UI] --> B[Crea componente Angular]
    B --> C[Diseña con Tailwind]
    C --> D[Conecta con API Dev #1]
    D --> E[Manejo de errores]
    E --> F[Tests unitarios Jasmine]
    F --> G[Tests E2E Cypress]
    G --> H[Code review con Dev #2]
    H --> I[Merge a develop]
```

**Ejemplo:** RF-MOD-INV-001 (Formulario Productos)
1. Crea módulo: `ng g module inventory`
2. Crea componente: `ng g c inventory/product-form`
3. Diseña formulario con Tailwind + Reactive Forms
4. Service: `ProductService` consume API
5. Validaciones: nombre requerido, precio > 0
6. Manejo errores: toast si API falla
7. Tests: validar formulario, submit exitoso
8. Push a `feature/inventory-form`
9. Pull request → Dev #2 revisa
10. Merge a `develop`

---

### **🟣 Dev #4 (IA/Automatización) - Flujo Típico**

```mermaid
graph TD
    A[Recibe requerimiento IA] --> B[Analiza datos disponibles]
    B --> C[Entrena modelo Python]
    C --> D[Crea API FastAPI]
    D --> E[Integra con n8n]
    E --> F[Dev #1 consume desde Laravel]
    F --> G[Dev #3 muestra resultados]
    G --> H[Monitorea precisión modelo]
```

**Ejemplo:** RF-MOD-INV-002 (IA Predicción Demanda)
1. Extrae historial ventas de PostgreSQL
2. Preprocesa datos (limpieza, normalización)
3. Entrena modelo Prophet/LSTM en Python
4. Crea endpoint FastAPI: `/predict/product/{id}`
5. n8n workflow: cada noche ejecuta predicción
6. Guarda resultado en tabla `product_predictions`
7. Dev #1 expone en API Laravel
8. Dev #3 muestra gráfico en dashboard

---

## 📊 **Matriz de Dependencias**

| Requerimiento | Depende de | Bloqueante para | Responsable |
|--------------|-----------|----------------|------------|
| RF-CORE-001 | Ninguno | RF-CORE-003, RF-ADM-001 | Dev #1 + Dev #2 |
| RF-CORE-002 | Ninguno | RF-CORE-003 | Dev #1 + Dev #3 |
| RF-CORE-003 | RF-CORE-002 | RF-CORE-004 | Dev #1 + Dev #3 |
| RF-CORE-004 | RF-CORE-003 | Ninguno | Dev #1 + Dev #3 |
| RF-CORE-005 | RF-CORE-003 | Ninguno | Dev #1 + Dev #3 + Dev #2 |
| RF-MOD-INV-001 | RF-CORE-003 | RF-MOD-INV-002, RF-MOD-SAL-001 | Dev #1 + Dev #3 |
| RF-MOD-INV-002 | RF-MOD-INV-001 | RF-MOD-SAL-001 | Dev #1 + Dev #3 + Dev #4 |
| RF-MOD-INV-003 | RF-MOD-INV-001 | Ninguno | Dev #1 + Dev #3 + Dev #4 |
| RF-MOD-INV-004 | RF-MOD-INV-001 | Ninguno | Dev #1 + Dev #3 |
| RF-MOD-SAL-001 | RF-MOD-INV-002 | RF-MOD-SAL-002 | Dev #1 + Dev #3 |
| RF-MOD-SAL-002 | RF-MOD-SAL-001 | Ninguno | Dev #1 + Dev #4 |
| RF-MOD-SAL-003 | RF-MOD-SAL-001 | Ninguno | Dev #1 + Dev #3 + Dev #4 |
| RF-MOD-SAL-004 | RF-MOD-SAL-001 | RF-MOD-SAL-005 | Dev #1 + Dev #3 + Dev #4 |
| RF-MOD-SAL-005 | RF-MOD-SAL-001 | Ninguno | Dev #1 + Dev #3 + Dev #4 |
| RF-ADM-001 | RF-CORE-001 | Todos los módulos | Dev #1 + Dev #3 |
| RF-ADM-002 | RF-CORE-001, RF-ADM-001 | Ninguno | Dev #1 + Dev #2 + Dev #3 + Dev #4 |

---

## 🎨 **Flujo Visual: Venta Completa (Ejemplo Integrado)**

```mermaid
sequenceDiagram
    participant Cajero as 👤 Cajero (UI)
    participant Frontend as Dev #3 (Angular)
    participant API as Dev #1 (Laravel)
    participant DB as PostgreSQL
    participant Queue as Redis Queue
    participant IA as Dev #4 (FastAPI)
    participant Email as Dev #4 (n8n)
    participant DIAN as Gov API
    
    Cajero->>Frontend: Escanear producto
    Frontend->>API: GET /api/products?barcode=123
    API->>DB: SELECT * FROM products WHERE barcode=123
    DB-->>API: {id: 1, name: "Producto A", price: 100}
    API-->>Frontend: Producto encontrado
    Frontend->>Cajero: Mostrar en carrito
    
    Cajero->>Frontend: Agregar 5 unidades
    Cajero->>Frontend: Aplicar descuento 10%
    Cajero->>Frontend: Finalizar venta (total: 450)
    
    Frontend->>API: POST /api/sales {items, discount, payment}
    API->>DB: BEGIN TRANSACTION
    API->>DB: INSERT INTO sales
    API->>DB: INSERT INTO sale_items
    API->>DB: UPDATE stock: qty - 5
    API->>DB: INSERT INTO stock_movements
    API->>DB: COMMIT
    
    API->>Queue: Job: GenerateInvoice
    API-->>Frontend: {sale_id: 456, status: "processing"}
    Frontend->>Cajero: Venta exitosa! Generando factura...
    
    Queue->>API: Procesar Job
    API->>DIAN: POST /api/invoices {xml_data}
    DIAN-->>API: {cufe: "abc123", status: "approved"}
    API->>DB: UPDATE sales SET cufe='abc123'
    API->>Queue: Job: SendInvoiceEmail
    
    Queue->>Email: Trigger n8n workflow
    Email->>Email: Generar PDF con QR
    Email->>Email: Enviar email al cliente
    
    API->>Queue: Job: PredictDemand
    Queue->>IA: POST /predict/product/1
    IA->>DB: SELECT sales history
    IA->>IA: Calcular predicción
    IA-->>Queue: {predicted_demand: 50 units/week}
    Queue->>DB: INSERT INTO predictions
    
    API->>Frontend: WebSocket: InvoiceGenerated
    Frontend->>Cajero: ✅ Factura electrónica generada (CUFE: abc123)
```

---

## 📝 **Checklist de Validación por Sprint**

### **Sprint 0: Setup**
- [ ] **Dev #2:** Docker funciona en máquinas de todos
- [ ] **Dev #2:** GitHub Actions ejecuta tests automáticamente
- [ ] **Dev #1:** Laravel instalado, migrations base corren
- [ ] **Dev #3:** Angular compilando sin errores
- [ ] **Dev #4:** n8n levantado y conectado

### **Sprint 1: Core**
- [ ] **Dev #1:** Login funciona, JWT tokens generan
- [ ] **Dev #3:** Página login con validaciones
- [ ] **Dev #1:** CRUD usuarios completo
- [ ] **Dev #3:** Tabla usuarios con filtros
- [ ] **Dev #1:** Sistema de permisos funcional
- [ ] **Dev #3:** Dashboard con 3 widgets mínimo

### **Sprint 2: Inventario**
- [ ] **Dev #1:** Productos con variantes funcionan
- [ ] **Dev #3:** Formulario productos valida correctamente
- [ ] **Dev #1:** Control stock con kardex
- [ ] **Dev #3:** Pantalla movimientos de inventario
- [ ] **Dev #4:** IA predice demanda básica
- [ ] **Dev #1:** Import/Export Excel funciona

### **Sprint 3: Ventas**
- [ ] **Dev #3:** POS procesa venta en < 2 seg
- [ ] **Dev #1:** Factura electrónica genera XML válido
- [ ] **Dev #1:** DIAN/SAT aprueba factura
- [ ] **Dev #4:** Email con PDF se envía automáticamente
- [ ] **Dev #3:** Reportes de ventas con gráficos
- [ ] **Dev #4:** IA recomienda productos en POS

---

## 🎯 **Criterios de Aceptación Global**

Para considerar el MVP completo, se debe cumplir:

### **Funcionales:**
- ✅ Usuario puede crear empresa nueva en < 5 minutos
- ✅ Usuario puede cargar 100 productos en < 10 minutos (Excel)
- ✅ Usuario puede hacer venta completa en < 30 segundos
- ✅ Usuario puede generar factura electrónica válida
- ✅ Usuario puede ver reportes de ventas con filtros
- ✅ Sistema funciona offline en POS (modo degradado)

### **No Funcionales:**
- ✅ API responde en < 200ms (95% de requests)
- ✅ POS funciona sin internet
- ✅ 99.5% uptime durante 1 mes
- ✅ 0 vulnerabilidades críticas (audit npm/composer)
- ✅ Tests pasan al 100% en CI
- ✅ Documentación básica disponible

---

## 📚 **Glosario**

| Término | Definición |
|---------|------------|
| **Tenant** | Empresa individual que usa el ERP (multi-tenancy) |
| **CUFE** | Código Único de Factura Electrónica (Colombia) |
| **UUID** | Identificador único de factura (México) |
| **DIAN** | Dirección de Impuestos Nacionales (Colombia) |
| **SAT** | Servicio de Administración Tributaria (México) |
| **Kardex** | Registro histórico de movimientos de inventario |
| **FIFO** | First In First Out (primero en entrar, primero en salir) |
| **SKU** | Stock Keeping Unit (código único de producto) |
| **POS** | Point of Sale (punto de venta) |
| **JWT** | JSON Web Token (autenticación) |
| **ORM** | Object Relational Mapping (Eloquent) |
| **JSONB** | JSON Binary (tipo de dato PostgreSQL) |
| **PWA** | Progressive Web App (app offline) |

---

## ✅ **Próximos Pasos**

1. **Validar requerimientos con stakeholders** (cliente/equipo)
2. **Priorizar features** (MoSCoW: Must, Should, Could, Won't)
3. **Crear mockups/wireframes** (Dev #3 + Figma)
4. **Iniciar Sprint 0** (setup infraestructura)
5. **Kickoff meeting** con todo el equipo JJNA

---

**Documento creado:** 2025-11-10  
**Versión:** 1.0  
**Autor:** Equipo JJNA  
**Estado:** Draft para revisión
