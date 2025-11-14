# 🚀 Roadmap de Microservicios ERP - JJNA

## 📋 Índice
1. [Visión General](#visión-general)
2. [Orden de Desarrollo por Lógica de Negocio](#orden-de-desarrollo-por-lógica-de-negocio)
3. [Distribución por Desarrollador](#distribución-por-desarrollador)
4. [Dependencias y Flujo de Integración](#dependencias-y-flujo-de-integración)
5. [Timeline de Implementación](#timeline-de-implementación)

---

## 🎯 Visión General

Este roadmap define el orden óptimo de desarrollo de microservicios para el ERP SaaS, siguiendo la lógica de negocio y minimizando dependencias. Cada servicio se construye independientemente y se integra vía API Gateway + Message Broker.

### Principios de Diseño:
- ✅ **Fundaciones primero:** Core Service es el cimiento de todo
- ✅ **Flujo de valor:** Servicios que generan revenue temprano (Sales/Inventory)
- ✅ **Independencia:** Cada servicio puede desarrollarse y desplegarse sin bloquear otros
- ✅ **Paralelización:** Servicios sin dependencias se desarrollan en paralelo
- ✅ **Iteración rápida:** MVP funcional en 8 semanas, servicios adicionales cada 2-3 semanas

---

## 🏗️ Orden de Desarrollo por Lógica de Negocio

### **FASE 0: Infraestructura Base (Semana 0 - Sprint 0)**
🎯 **Objetivo:** Preparar el ecosistema técnico para microservicios

#### 0.1. API Gateway Setup
- **Tecnología:** Kong
- **Responsabilidades:**
  - Routing dinámico hacia servicios
  - Validación JWT centralizada
  - Rate limiting por tenant
  - CORS y políticas de seguridad
  - Métricas agregadas (Prometheus)
  
**Entregables:**
- Kong configurado con PostgreSQL
- Admin API accesible
- Rutas ejemplo funcionando
- Documentación de configuración

---

#### 0.2. Message Broker Setup
- **Tecnología:** Redis Streams (MVP) → RabbitMQ (Producción)
- **Responsabilidades:**
  - Publicación/consumo de eventos
  - Consumer groups por servicio
  - Dead Letter Queue (DLQ) para errores
  - Monitoring de colas
  
**Entregables:**
- Redis configurado con persistencia
- Schemas de eventos documentados
- Ejemplo de producer/consumer
- Monitoring básico con Redis CLI

---

#### 0.3. Database Infrastructure
- **Tecnología:** PostgreSQL 16+
- **Responsabilidades:**
  - Schemas separados por servicio (core_db, inventory_db, sales_db, ia_db)
  - Connection pooling con PgBouncer
  - Backup automático diario
  - Replicación para HA (opcional en MVP)
  
**Entregables:**
- PostgreSQL configurado con schemas
- PgBouncer para connection pooling
- Scripts de backup automatizados
- Extensiones instaladas (uuid-ossp, pg_trgm, pgcrypto)

---

#### 0.4. Monorepo Structure
- **Estructura:**
```
erp-saas/
├── api-gateway/
├── core-service/
├── inventory-service/
├── sales-service/
├── ia-service/
├── frontend/
├── docker-compose.yml
├── docker-compose.prod.yml
└── .github/workflows/
```

**Entregables:**
- Estructura de carpetas completa
- Docker Compose funcional para desarrollo local
- GitHub Actions con path filters
- README.md con instrucciones de setup

---

### **FASE 1: Servicios Fundacionales (Semanas 1-2 - Sprint 1)**
🎯 **Objetivo:** Servicios críticos que soportan todo el sistema

#### 1.1. Core Service (Prioridad: CRÍTICA)
- **Tecnología:** Laravel 12 + PHP 8.3
- **Base de datos:** core_db (PostgreSQL)
- **Por qué primero:** Toda autenticación y multi-tenancy dependen de este servicio

**Funcionalidades MVP:**
1. **Autenticación:**
   - POST /api/v1/auth/login (email + password → JWT)
   - POST /api/v1/auth/register (crear usuario + tenant)
   - POST /api/v1/auth/logout
   - POST /api/v1/auth/refresh (renovar JWT)
   - Middleware de validación JWT

2. **Gestión de Usuarios:**
   - GET /api/v1/users (listar con paginación)
   - POST /api/v1/users (crear usuario)
   - PUT /api/v1/users/:id (actualizar usuario)
   - DELETE /api/v1/users/:id (soft delete)
   - GET /api/v1/users/:id (detalles de usuario)

3. **Roles y Permisos (RBAC):**
   - GET /api/v1/roles (listar roles: Admin, Manager, User, Contador)
   - POST /api/v1/roles (crear rol custom)
   - POST /api/v1/roles/:id/permissions (asignar permisos)
   - Middleware CheckPermission para autorización granular

4. **Multi-Tenancy:**
   - GET /api/v1/tenants (listar tenants del usuario)
   - POST /api/v1/tenants (crear nuevo tenant)
   - PUT /api/v1/tenants/:id (actualizar configuración)
   - Middleware TenantIsolation (agrega tenant_id a todas las queries)

5. **Configuración General:**
   - GET /api/v1/configs (configuración del tenant actual)
   - PUT /api/v1/configs (actualizar: moneda, zona horaria, logo, impuestos)
   - POST /api/v1/configs/logo (upload de logo)

6. **Auditoría:**
   - Logs estructurados con request_id, tenant_id, user_id
   - GET /api/v1/audit-logs (historial de actividad)

**Eventos publicados:**
- `UserCreated` → IA Service (bienvenida automatizada)
- `TenantProvisioned` → Todos los servicios (inicializar datos)

**Base de datos (core_db):**
```sql
- users (id, tenant_id, email, password, role_id, is_active)
- tenants (id, name, slug, config_json, created_at)
- roles (id, name, permissions_json)
- configs (id, tenant_id, currency, timezone, tax_config_json)
- audit_logs (id, tenant_id, user_id, action, request_id, payload)
```

**Tests Obligatorios:**
- ✅ Login con credenciales válidas retorna JWT
- ✅ Middleware TenantIsolation solo retorna datos del tenant correcto
- ✅ Usuario sin permiso recibe 403 Forbidden
- ✅ Tenant puede actualizar su configuración sin afectar otros tenants

**Estimación:** 40 horas (1 dev fulltime)

---

### **FASE 2: Servicios de Negocio Core (Semanas 3-4 - Sprint 2)**
🎯 **Objetivo:** Funcionalidades que generan valor inmediato (Inventory + Sales base)

#### 2.1. Inventory Service (Prioridad: ALTA)
- **Tecnología:** Laravel 12 (MVP) → Node.js (si se requiere WebSockets)
- **Base de datos:** inventory_db (PostgreSQL)
- **Dependencias:** Core Service (auth, tenant_id)

**Funcionalidades MVP:**
1. **Gestión de Productos:**
   - GET /api/v1/products (listar con filtros: categoría, stock bajo)
   - POST /api/v1/products (crear producto con SKU, barcode, precio)
   - PUT /api/v1/products/:id (actualizar precio, descripción, categoría)
   - DELETE /api/v1/products/:id (desactivar producto)
   - GET /api/v1/products/:id (detalles + stock actual)

2. **Control de Stock:**
   - GET /api/v1/stock (consultar stock por producto/bodega)
   - POST /api/v1/stock/adjust (entrada/salida con idempotency-key)
   - POST /api/v1/stock/transfer (transferir entre bodegas)
   - Concurrency control con SELECT FOR UPDATE

3. **Kardex (Historial de Movimientos):**
   - GET /api/v1/kardex?product_id=X&warehouse_id=Y (trazabilidad completa)
   - Registro automático de cada movimiento (tipo, cantidad, usuario, fecha)

4. **Categorías:**
   - GET /api/v1/categories (árbol de categorías)
   - POST /api/v1/categories (crear categoría con jerarquía)

5. **Alertas de Stock Mínimo:**
   - Validación en cada ajuste de stock
   - Si stock < stock_minimo → Publicar evento `ProductStockLow`

**Eventos publicados:**
- `ProductStockLow` → IA Service (predicción de demanda)
- `StockAdjusted` → Sales Service (validar disponibilidad)
- `ProductCreated` → Frontend (notificación en tiempo real)

**Eventos consumidos:**
- `SaleCreated` → Reducir stock automáticamente
- `SaleRollback` → Revertir ajuste de stock

**Base de datos (inventory_db):**
```sql
- products (id, tenant_id, sku, barcode, name, description, category_id, price, cost, stock_min, is_active)
- categories (id, tenant_id, name, parent_id)
- stock (id, tenant_id, product_id, warehouse_id, quantity)
- warehouses (id, tenant_id, name, address)
- kardex_movements (id, tenant_id, product_id, warehouse_id, type, quantity, user_id, reference_id, created_at)
```

**Tests Obligatorios:**
- ✅ Ajuste de stock con idempotency-key no crea duplicados
- ✅ SELECT FOR UPDATE evita race condition en concurrencia
- ✅ Stock < stock_min publica evento ProductStockLow
- ✅ Kardex registra todos los movimientos con trazabilidad

**Estimación:** 40 horas (1 dev fulltime)

---

#### 2.2. Sales Service - Base (Prioridad: ALTA)
- **Tecnología:** Laravel 12
- **Base de datos:** sales_db (PostgreSQL)
- **Dependencias:** Core Service (auth), Inventory Service (validar stock)

**Funcionalidades MVP:**
1. **Punto de Venta (POS) Básico:**
   - POST /api/v1/pos/sale (crear venta con items, cliente, pago)
   - Validación de stock antes de confirmar venta (HTTP request a Inventory Service)
   - Idempotency-key para evitar ventas duplicadas
   - Cálculo automático de impuestos (IVA según config del tenant)

2. **Facturación Básica:**
   - GET /api/v1/invoices (listar facturas con filtros)
   - GET /api/v1/invoices/:id (detalles + PDF)
   - POST /api/v1/invoices/:id/email (enviar por email)
   - Numeración consecutiva por tenant

3. **Gestión de Pagos:**
   - POST /api/v1/payments (registrar pago: efectivo, tarjeta, transferencia)
   - Atomicidad: venta + pago + ajuste stock en una transacción

4. **Reportes Básicos:**
   - GET /api/v1/reports/sales?from=X&to=Y (ventas por rango de fechas)
   - GET /api/v1/reports/top-products (productos más vendidos)

**Eventos publicados:**
- `SaleCreated` → Inventory Service (ajustar stock)
- `InvoiceGenerated` → IA Service (análisis de patrones)
- `PaymentReceived` → Finance Service (futuro)

**Eventos consumidos:**
- `ProductStockLow` → Bloquear ventas si no hay stock

**Base de datos (sales_db):**
```sql
- sales (id, tenant_id, invoice_number, customer_id, total, tax, status, user_id, created_at)
- sale_items (id, sale_id, product_id, quantity, price, discount, subtotal)
- payments (id, sale_id, method, amount, reference, created_at)
- customers (id, tenant_id, name, email, phone, document_id)
```

**Tests Obligatorios:**
- ✅ Venta con idempotency-key no crea duplicados
- ✅ Si stock insuficiente, retorna error 400 y no crea venta
- ✅ Evento SaleCreated se publica correctamente
- ✅ Numeración de facturas es consecutiva sin gaps

**Estimación:** 40 horas (1 dev fulltime)

---

### **FASE 3: Servicios de Inteligencia y Automatización (Semanas 5-6 - Sprint 3)**
🎯 **Objetivo:** Diferenciadores competitivos (IA + Automatización)

#### 3.1. IA/Automation Service - Base (Prioridad: MEDIA)
- **Tecnología:** Python 3.12 + FastAPI + n8n
- **Base de datos:** ia_db (PostgreSQL)
- **Dependencias:** Todos los servicios (consume eventos)

**Funcionalidades MVP:**
1. **n8n Workflows:**
   - Instalación y configuración de n8n
   - Workflow: Alerta WhatsApp cuando ProductStockLow
   - Workflow: Enviar reporte diario de ventas por email
   - Workflow: Backup automático de PostgreSQL a S3

2. **Predicción de Demanda (ML Básico):**
   - POST /api/v1/predict/demand (predice ventas próximos 30 días)
   - Modelo simple: Regresión lineal sobre histórico de ventas
   - Reentrenamiento semanal automático

3. **WhatsApp Integration:**
   - POST /api/v1/whatsapp/send (enviar mensaje)
   - Webhook para recibir mensajes (futuro chatbot)

4. **OCR para Facturas (Opcional MVP):**
   - POST /api/v1/ocr/invoice (sube imagen, retorna JSON)
   - Tesseract OCR para extracción de datos

**Eventos consumidos:**
- `SaleCreated` → Actualizar dataset de ventas para ML
- `ProductStockLow` → Ejecutar workflow de alerta WhatsApp
- `InvoiceGenerated` → Entrenar modelo de patrones de compra

**Base de datos (ia_db):**
```sql
- ml_models (id, name, version, accuracy, trained_at, model_blob)
- predictions (id, tenant_id, product_id, predicted_sales, confidence, created_at)
- workflow_logs (id, workflow_name, status, execution_time, created_at)
- whatsapp_messages (id, tenant_id, to, message, status, sent_at)
```

**Tests Obligatorios:**
- ✅ Predicción de demanda retorna JSON con forecast
- ✅ Workflow de WhatsApp se ejecuta cuando llega evento ProductStockLow
- ✅ OCR extrae datos de factura con >80% precisión

**Estimación:** 40 horas (1 dev fulltime)

---

### **FASE 4: Frontend Unificado (Semanas 7-8 - Sprint 3 paralelo)**
🎯 **Objetivo:** Interfaz de usuario que consume API Gateway

#### 4.1. Angular Frontend (Prioridad: ALTA)
- **Tecnología:** Angular 18+ + Tailwind CSS + DaisyUI
- **Consumo:** API Gateway (único endpoint)

**Módulos MVP:**
1. **Auth Module:**
   - Login form
   - Register form
   - Logout
   - JWT interceptor para agregar token en headers

2. **Dashboard Module:**
   - Resumen de ventas (gráficos Chart.js)
   - Productos con stock bajo
   - Ventas del día
   - Widgets configurables por rol

3. **Inventory Module:**
   - Listado de productos con filtros
   - Formulario crear/editar producto
   - Ajuste de stock (entrada/salida)
   - Kardex por producto

4. **Sales Module:**
   - POS (Punto de Venta) con carrito
   - Búsqueda de productos por SKU/barcode
   - Facturación rápida
   - Historial de ventas

5. **Users Module (Admin):**
   - Listado de usuarios
   - Crear/editar usuarios
   - Asignar roles
   - Gestión de tenants

**Guards y Interceptors:**
- AuthGuard: Redirige a login si no hay JWT
- PermissionGuard: Valida permisos por ruta
- HttpInterceptor: Agrega JWT en Authorization header
- ErrorInterceptor: Maneja errores 401/403

**Tests Obligatorios:**
- ✅ Login exitoso guarda JWT en localStorage
- ✅ Guard bloquea rutas sin autenticación
- ✅ POS calcula total con impuestos correctamente
- ✅ Ajuste de stock actualiza en tiempo real

**Estimación:** 60 horas (1 dev fulltime)

---

## 👥 Distribución por Desarrollador

### **Sprint 0 (Semana 0) - Infraestructura Base**
| Dev | Tareas | Horas | Output |
|-----|--------|-------|--------|
| **Dev #2 (Fullstack + DevOps)** | - Setup API Gateway (Kong)<br>- Message Broker (Redis)<br>- PostgreSQL + PgBouncer<br>- Docker Compose multi-servicio<br>- GitHub Actions con path filters | 40h | Infraestructura completa funcionando |
| **Dev #1 (Tech Lead)** | - Diseño de schemas de eventos<br>- Definir contratos de APIs (OpenAPI)<br>- Arquitectura de seguridad (JWT, mTLS)<br>- Documentación técnica | 20h | Docs de arquitectura y contratos |
| **Dev #3 (Frontend)** | - Setup Angular 18 + Tailwind<br>- Estructura de módulos<br>- Design system (colores, tipografía)<br>- Prototipo en Figma | 20h | Angular scaffold + diseño base |
| **Dev #4 (IA + Automation)** | - Setup n8n<br>- Instalación Python + FastAPI<br>- Configurar Redis Streams para eventos<br>- Probar workflows básicos | 20h | n8n + Python base funcionando |

**Resultado Sprint 0:** Infraestructura lista para comenzar desarrollo de servicios

---

### **Sprint 1 (Semanas 1-2) - Core Service + Inventory Service**
| Dev | Tareas | Horas | Output |
|-----|--------|-------|--------|
| **Dev #1 (Tech Lead)** | **Core Service completo:**<br>- Autenticación (Login, Register, JWT)<br>- CRUD Usuarios<br>- Roles y Permisos (RBAC)<br>- Multi-tenancy (tenant isolation)<br>- Auditoría<br>- Tests unitarios + integration | 40h | Core Service funcionando con auth |
| **Dev #2 (Fullstack + DevOps)** | **Inventory Service completo:**<br>- CRUD Productos<br>- Control de Stock (concurrency control)<br>- Kardex<br>- Categorías<br>- Alertas stock mínimo<br>- Publicar eventos StockAdjusted<br>- Tests unitarios | 40h | Inventory Service funcionando |
| **Dev #3 (Frontend)** | **Auth Module + Dashboard:**<br>- Login/Register UI<br>- Dashboard con métricas<br>- Guards y interceptors<br>- Layout principal (navbar, sidebar)<br>- Routing configurado | 40h | Frontend con auth funcionando |
| **Dev #4 (IA + Automation)** | **n8n Workflows básicos:**<br>- Workflow: Backup PostgreSQL<br>- Workflow: Email reportes diarios<br>- Consumer de eventos Redis<br>- Documentar schemas de eventos | 20h | Workflows base funcionando |

**Resultado Sprint 1:** Usuarios pueden registrarse, crear productos y ver dashboard

---

### **Sprint 2 (Semanas 3-4) - Sales Service + Frontend Inventory**
| Dev | Tareas | Horas | Output |
|-----|--------|-------|--------|
| **Dev #1 (Tech Lead)** | **Sales Service completo:**<br>- POS (crear venta con validación stock)<br>- Facturación básica<br>- Gestión de pagos<br>- Reportes de ventas<br>- Publicar evento SaleCreated<br>- Consumir evento ProductStockLow<br>- Tests unitarios + integration | 40h | Sales Service funcionando |
| **Dev #2 (Fullstack + DevOps)** | **Integración Inventory → Sales:**<br>- Middleware tenant isolation<br>- Idempotency keys<br>- Circuit breaker para service-to-service<br>- Monitoring con Prometheus<br>- CI/CD pipelines por servicio<br>- Deploy a VPS/staging | 40h | Integración robusta + CI/CD |
| **Dev #3 (Frontend)** | **Inventory Module + Sales Module:**<br>- Listado productos con filtros<br>- Formulario crear/editar producto<br>- Ajuste de stock (entrada/salida)<br>- Kardex por producto<br>- POS (carrito de compras)<br>- Búsqueda por SKU/barcode | 40h | Frontend Inventory + POS |
| **Dev #4 (IA + Automation)** | **WhatsApp Integration:**<br>- Workflow: Alerta stock bajo por WhatsApp<br>- Integrar con WhatsApp Business API<br>- Consumer evento ProductStockLow<br>- Testing de flujos end-to-end | 30h | Alertas WhatsApp funcionando |

**Resultado Sprint 2:** Sistema funcional end-to-end (crear productos, vender, alertas)

---

### **Sprint 3 (Semanas 5-6) - IA Service + Frontend Sales**
| Dev | Tareas | Horas | Output |
|-----|--------|-------|--------|
| **Dev #1 (Tech Lead)** | **Optimizaciones Core/Sales:**<br>- Performance tuning (queries N+1)<br>- Caching con Redis<br>- Rate limiting por tenant<br>- API versioning (v1)<br>- Documentación OpenAPI completa | 30h | Optimizaciones de performance |
| **Dev #2 (Fullstack + DevOps)** | **Observabilidad:**<br>- Logs estructurados (request_id, tenant_id)<br>- Métricas Prometheus + Grafana<br>- Alertas SLO-based<br>- Distributed tracing (Jaeger opcional)<br>- Backup automático de DBs | 40h | Monitoring y observabilidad |
| **Dev #3 (Frontend)** | **Sales Module + Reports:**<br>- Historial de ventas con filtros<br>- Detalles de factura + PDF<br>- Reportes de ventas (gráficos)<br>- Top productos vendidos<br>- Dashboard con métricas en tiempo real | 40h | Frontend Sales completo |
| **Dev #4 (IA + Automation)** | **IA Service completo:**<br>- API predicción de demanda (ML)<br>- Entrenar modelo con histórico de ventas<br>- Consumer evento SaleCreated<br>- OCR para facturas (Tesseract)<br>- Chatbot básico (futuro)<br>- Tests de ML (accuracy >70%) | 40h | IA Service con predicciones |

**Resultado Sprint 3:** MVP completo con IA (predicción de demanda + alertas inteligentes)

---

### **Sprint 4 (Semanas 7-8) - Polish + Frontend Final**
| Dev | Tareas | Horas | Output |
|-----|--------|-------|--------|
| **Dev #1 (Tech Lead)** | **Security Hardening:**<br>- Revisión de seguridad (OWASP Top 10)<br>- Encriptación de datos sensibles<br>- Secret rotation<br>- GDPR compliance (export/delete user data)<br>- Penetration testing básico | 30h | Sistema asegurado |
| **Dev #2 (Fullstack + DevOps)** | **Deploy a Producción:**<br>- Setup VPS producción<br>- SSL con Let's Encrypt<br>- Backup automático a S3<br>- Rollback strategy<br>- Documentación de deploy<br>- Runbook para incidentes | 40h | Producción lista |
| **Dev #3 (Frontend)** | **Users Module + Polish:**<br>- CRUD usuarios (admin)<br>- Gestión de roles<br>- Configuración de tenant<br>- Onboarding wizard<br>- Responsive design<br>- Animaciones y UX polish | 40h | Frontend completo y pulido |
| **Dev #4 (IA + Automation)** | **Demo y Documentación:**<br>- Videos demo de workflows<br>- Documentación de uso IA<br>- Ejemplos de predicciones<br>- Casos de uso chatbot<br>- Training para equipo comercial | 20h | Docs y demos para clientes |

**Resultado Sprint 4:** **MVP COMPLETO Y EN PRODUCCIÓN** 🎉

---

## 🔗 Dependencias y Flujo de Integración

### Grafo de Dependencias:
```
┌─────────────────────────────────────────────────────────┐
│                   SPRINT 0                              │
│  Infraestructura (API Gateway + Message Broker + DB)   │
└──────────────────────┬──────────────────────────────────┘
                       │
         ┌─────────────┴─────────────┐
         │                           │
    ┌────▼────────┐         ┌───────▼────────┐
    │   SPRINT 1  │         │   SPRINT 1     │
    │ Core Service│         │ Auth Frontend  │
    └────┬────────┘         └────────────────┘
         │
         ├─────────────────┬─────────────────┐
         │                 │                 │
    ┌────▼────────┐  ┌────▼────────┐  ┌────▼────────┐
    │   SPRINT 2  │  │   SPRINT 2  │  │   SPRINT 2  │
    │  Inventory  │  │    Sales    │  │Frontend Inv │
    │   Service   │  │   Service   │  │  + Sales    │
    └────┬────────┘  └────┬────────┘  └─────────────┘
         │                │
         └────────┬───────┘
                  │
         ┌────────▼────────┐
         │    SPRINT 3     │
         │   IA Service    │
         │  (consume todos │
         │   los eventos)  │
         └─────────────────┘
```

### Dependencias Críticas:
1. **API Gateway** → Todos los servicios lo necesitan para routing
2. **Core Service** → Todos necesitan auth y tenant_id
3. **Inventory Service** → Sales necesita validar stock
4. **Sales Service** → IA necesita histórico de ventas
5. **Message Broker** → Comunicación asíncrona entre servicios

### Integraciones Key:
- **Sales → Inventory:** HTTP request para validar stock antes de venta
- **Sales → Inventory:** Evento `SaleCreated` para ajustar stock async
- **Inventory → IA:** Evento `ProductStockLow` para predicción de demanda
- **Sales → IA:** Evento `SaleCreated` para entrenar modelos ML
- **IA → n8n:** Evento `ProductStockLow` → Workflow WhatsApp alert

---

## 📅 Timeline de Implementación

### Semana 0 (Sprint 0): **Infraestructura Base**
- 🎯 **Objetivo:** Preparar el ecosistema técnico
- 👥 **Participan:** Todos (4 devs)
- ✅ **Entregable:** Docker Compose funcionando con Kong + Redis + PostgreSQL

---

### Semanas 1-2 (Sprint 1): **Fundaciones (Core + Auth)**
- 🎯 **Objetivo:** Autenticación y estructura base
- 👥 **Participan:**
  - Dev #1: Core Service (40h)
  - Dev #2: Inventory Service (40h)
  - Dev #3: Auth Frontend (40h)
  - Dev #4: n8n workflows (20h)
- ✅ **Entregable:** Usuarios pueden registrarse y crear productos

---

### Semanas 3-4 (Sprint 2): **Negocio Core (Inventory + Sales)**
- 🎯 **Objetivo:** Funcionalidades de valor (productos + ventas)
- 👥 **Participan:**
  - Dev #1: Sales Service (40h)
  - Dev #2: Integración + CI/CD (40h)
  - Dev #3: Frontend Inventory + POS (40h)
  - Dev #4: WhatsApp Integration (30h)
- ✅ **Entregable:** Sistema funcional end-to-end (vender productos con alertas)

---

### Semanas 5-6 (Sprint 3): **Inteligencia (IA + Reportes)**
- 🎯 **Objetivo:** Diferenciadores competitivos (ML + automatización)
- 👥 **Participan:**
  - Dev #1: Optimizaciones (30h)
  - Dev #2: Observabilidad (40h)
  - Dev #3: Frontend Sales + Reports (40h)
  - Dev #4: IA Service (40h)
- ✅ **Entregable:** MVP con IA (predicción de demanda + chatbot)

---

### Semanas 7-8 (Sprint 4): **Polish + Producción**
- 🎯 **Objetivo:** Sistema en producción listo para clientes
- 👥 **Participan:**
  - Dev #1: Security Hardening (30h)
  - Dev #2: Deploy a Producción (40h)
  - Dev #3: Users Module + Polish (40h)
  - Dev #4: Demo y Documentación (20h)
- ✅ **Entregable:** **MVP COMPLETO EN PRODUCCIÓN** 🚀

---

## 🚀 Servicios Post-MVP (Semanas 9+)

### Sprint 5-6: Finance Service
- **Dev Líder:** Dev #1 (Backend)
- **Funcionalidades:**
  - Cuentas por cobrar/pagar
  - Libro diario y balance general
  - Integración con bancos (Plaid/Belvo)
  - Conciliación bancaria automática
- **Estimación:** 80 horas (2 sprints)

---

### Sprint 7-8: CRM Service
- **Dev Líder:** Dev #2 (Fullstack)
- **Funcionalidades:**
  - Gestión de leads y oportunidades
  - Pipeline de ventas visual
  - Segmentación de clientes
  - Campañas de email marketing
- **Estimación:** 80 horas (2 sprints)

---

### Sprint 9-10: HR Service
- **Dev Líder:** Dev #1 (Backend)
- **Funcionalidades:**
  - Nómina y liquidaciones
  - Control de asistencia (integración con biométricos)
  - Gestión de vacaciones y permisos
  - Evaluaciones de desempeño
- **Estimación:** 80 horas (2 sprints)

---

### Sprint 11-12: Manufacturing Service
- **Dev Líder:** Dev #1 (Backend) + Dev #2 (DevOps)
- **Funcionalidades:**
  - Órdenes de producción
  - BOM (Bill of Materials) con árbol recursivo
  - Control de calidad con checklist
  - Trazabilidad de lotes (batch tracking)
- **Estimación:** 80 horas (2 sprints)

---

### Sprint 13-14: E-commerce Service
- **Dev Líder:** Dev #3 (Frontend) + Dev #2 (Backend)
- **Funcionalidades:**
  - Catálogo público con SEO
  - Carrito de compras persistente
  - Pasarelas de pago (Stripe, PayPal, Mercado Pago)
  - Sincronización con Inventory/Sales en tiempo real
- **Estimación:** 80 horas (2 sprints)

---

## 📊 Resumen de Esfuerzo por Fase

| Fase | Servicios | Devs | Duración | Horas Totales |
|------|-----------|------|----------|---------------|
| **Sprint 0** | Infraestructura | 4 | 1 semana | 100h |
| **Sprint 1** | Core + Inventory | 4 | 2 semanas | 140h |
| **Sprint 2** | Sales + Integration | 4 | 2 semanas | 150h |
| **Sprint 3** | IA + Observability | 4 | 2 semanas | 150h |
| **Sprint 4** | Polish + Production | 4 | 2 semanas | 130h |
| **TOTAL MVP** | 4 servicios | 4 | **8 semanas** | **670h** |

---

| Fase Post-MVP | Servicios | Duración | Horas Totales |
|---------------|-----------|----------|---------------|
| Finance Service | 1 | 4 semanas | 80h |
| CRM Service | 1 | 4 semanas | 80h |
| HR Service | 1 | 4 semanas | 80h |
| Manufacturing Service | 1 | 4 semanas | 80h |
| E-commerce Service | 1 | 4 semanas | 80h |
| **TOTAL POST-MVP** | 5 servicios | **20 semanas** | **400h** |

---

## 🎯 Hitos y Validaciones

### ✅ Hito 1 (Sprint 1 - Semana 2):
- [ ] Core Service desplegado en staging
- [ ] Usuarios pueden registrarse y login
- [ ] Inventory Service funcional con productos
- [ ] Frontend consume API Gateway correctamente
- [ ] Tests automatizados pasando (>80% coverage)

**Validación:** Demo interna con registro de usuario + crear producto

---

### ✅ Hito 2 (Sprint 2 - Semana 4):
- [ ] Sales Service desplegado en staging
- [ ] POS funcional con ventas end-to-end
- [ ] Stock se ajusta automáticamente al vender
- [ ] Facturas se generan con numeración consecutiva
- [ ] WhatsApp alerts funcionando

**Validación:** Demo con cliente beta (vender 10 productos reales)

---

### ✅ Hito 3 (Sprint 3 - Semana 6):
- [ ] IA Service desplegado en staging
- [ ] Predicciones de demanda con >70% accuracy
- [ ] Reportes de ventas con gráficos
- [ ] OCR de facturas funcionando (opcional)
- [ ] Monitoring con Prometheus + Grafana

**Validación:** Demo pública con análisis de demanda de productos reales

---

### ✅ Hito 4 (Sprint 4 - Semana 8):
- [ ] Sistema desplegado en producción
- [ ] SSL configurado y funcionando
- [ ] Backup automático validado
- [ ] Documentación completa (API + Usuario)
- [ ] Onboarding de primer cliente pagando

**Validación:** **PRIMER CLIENTE EN PRODUCCIÓN** 🎉

---

## 📚 Documentación por Servicio

Cada servicio debe incluir:
1. **README.md:**
   - Descripción y responsabilidades
   - Stack tecnológico
   - Variables de entorno
   - Comandos para correr localmente
   - Endpoints API (ejemplos)

2. **OpenAPI Spec (swagger.yml):**
   - Todas las rutas documentadas
   - Schemas de request/response
   - Ejemplos de uso

3. **EVENTS.md:**
   - Eventos publicados (schema + ejemplo)
   - Eventos consumidos (handler + lógica)

4. **ARCHITECTURE.md:**
   - Diagrama de base de datos (ERD)
   - Flujo de datos
   - Decisiones arquitectónicas (ADRs)

5. **TESTING.md:**
   - Estrategia de testing
   - Coverage mínimo (80%)
   - Comandos para correr tests

---

## 🔐 Seguridad por Servicio

### Checklist de Seguridad (Todos los servicios):
- [ ] Validación de input (Laravel Requests / Pydantic)
- [ ] SQL injection prevention (usar ORM, no raw queries)
- [ ] XSS prevention (sanitizar output)
- [ ] CSRF protection (tokens en formularios)
- [ ] Rate limiting por tenant (Kong plugin)
- [ ] Logs no deben incluir passwords/tokens
- [ ] Secrets en variables de entorno (no hardcodeados)
- [ ] HTTPS en producción (Let's Encrypt)
- [ ] JWT con expiración (1 hora access token, 7 días refresh token)
- [ ] Tenant isolation (middleware en todas las queries)

---

## 🎓 Capacitación del Equipo

### Antes de Sprint 0:
- [ ] **Dev #1:** Tutorial Kong API Gateway (2h)
- [ ] **Dev #2:** Tutorial Docker Compose multi-servicio (2h)
- [ ] **Dev #3:** Tutorial Angular 18 + Tailwind (2h)
- [ ] **Dev #4:** Tutorial FastAPI + n8n (2h)

### Antes de Sprint 1:
- [ ] **Todos:** Workshop microservicios patterns (Circuit Breaker, Saga, Event Sourcing) - 4h
- [ ] **Todos:** Workshop multi-tenancy strategies - 2h

### Antes de Sprint 3:
- [ ] **Dev #4:** Tutorial ML con scikit-learn (predicción de demanda) - 4h
- [ ] **Dev #2:** Tutorial Prometheus + Grafana - 2h

---

## 📞 Soporte y Mantenimiento

### Rotación de Guardia (Sprints 5+):
- **Semana 1:** Dev #1 (on-call para incidentes producción)
- **Semana 2:** Dev #2 (on-call)
- **Semana 3:** Dev #3 (on-call)
- **Semana 4:** Dev #4 (on-call)

### SLAs por Servicio:
- **Core Service:** 99.9% uptime (crítico)
- **Sales Service:** 99.9% uptime (crítico)
- **Inventory Service:** 99.5% uptime (alta)
- **IA Service:** 99% uptime (media)

### Estrategia de Rollback:
- **Blue/Green Deployment:** Mantener versión anterior corriendo
- **Feature Flags:** Desactivar features problemáticas sin redeploy
- **Rollback en <5min:** Scripts automatizados para revertir

---

## 🚀 Conclusión

Este roadmap define un camino claro de **8 semanas para MVP** con 4 microserviios funcionando (Core, Inventory, Sales, IA), seguido de **5 servicios adicionales** en sprints de 4 semanas cada uno.

### Ventajas de Este Enfoque:
- ✅ **Paralelización:** Devs trabajan independientemente sin bloquearse
- ✅ **Incremental:** Cada sprint entrega valor funcional
- ✅ **Escalable:** Servicios nuevos no afectan existentes
- ✅ **Resiliente:** Cada servicio puede fallar sin tumbar el sistema completo
- ✅ **Tecnología heterogénea:** Laravel + Python + (futuro Node/Go/.NET)

### Próximos Pasos:
1. ✅ Aprobar este roadmap con el equipo
2. ⏭️ Comenzar Sprint 0 (Infraestructura)
3. ⏭️ Setup de monorepo y GitHub Actions
4. ⏭️ Kickoff meeting Sprint 1

---

**Última actualización:** 14 de Noviembre, 2025  
**Versión:** 1.0  
**Autor:** JJNA Team - Arquitectura ERP SaaS
