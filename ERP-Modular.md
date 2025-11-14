# ERP Modular - Sistema de Gestión Empresarial

## 🎯 Concepto Principal

Un ERP (Enterprise Resource Planning) sencillo, funcional y **altamente adaptable** que pueda personalizarse para diferentes tipos de negocios sin reescribir código desde cero.

---

## 🏗️ Arquitectura Base

### Filosofía: **Microservicios desde el Inicio**

```
┌──────────────────────────────────────────────────────────────────┐
│                         API GATEWAY                              │
│              (Kong/Traefik - Routing & Auth)                     │
└────────┬──────────────┬──────────────┬─────────────┬─────────────┘
         │              │              │             │
    ┌────▼─────┐  ┌────▼─────┐  ┌─────▼────┐  ┌────▼──────────┐
    │  CORE    │  │INVENTORY │  │  SALES   │  │ IA/AUTOMATION │
    │ SERVICE  │  │ SERVICE  │  │ SERVICE  │  │   SERVICE     │
    │          │  │          │  │          │  │               │
    │- Auth    │  │- Products│  │- POS     │  │- n8n Flows    │
    │- Users   │  │- Stock   │  │- Invoice │  │- WhatsApp API │
    │- Roles   │  │- Kardex  │  │- Payments│  │- IA Predict   │
    │- Tenants │  │- Alerts  │  │- Reports │  │- OCR/NLP      │
    │- Config  │  │          │  │          │  │               │
    └────┬─────┘  └────┬─────┘  └─────┬────┘  └────┬──────────┘
         │              │              │             │
    ┌────▼──────────────▼──────────────▼─────────────▼──────┐
    │           PostgreSQL (Schema per Service)             │
    │      core_db  |  inventory_db  |  sales_db            │
    └───────────────────────────────────────────────────────┘
         │
    ┌────▼──────────────────────────────────────────────────┐
    │         MESSAGE BROKER (RabbitMQ/Redis Streams)       │
    │    Events: SaleCreated → UpdateStock, UserCreated...  │
    └───────────────────────────────────────────────────────┘
```

**Ventajas clave:**
- **Escalamiento independiente:** Cada servicio escala según demanda (Sales puede tener 5 instancias, Core solo 2)
- **Despliegue independiente:** Actualizar Inventory sin tocar Sales
- **Tecnología heterogénea:** Core en Laravel, IA en Python, futuras funciones en Node/Go/.NET
- **Resiliencia:** Si Inventory cae, Sales puede operar en modo offline y sincronizar luego
- **Multi-tenant desde la arquitectura:** Cada servicio tiene tenant_id en toda operación

---

## 🧱 Servicios Core (MVP - Sprint 0-3)

### 1. **Core Service (Laravel 12 + PHP 8.3)**
**Responsabilidades:**
- Autenticación y autorización (Sanctum para SPA + JWT para mobile/APIs)
- Gestión de usuarios (CRUD, activación/desactivación, logs de actividad)
- Sistema de roles y permisos (RBAC granular por recurso)
- Multi-tenancy (tenant_id en todas las tablas, middleware de tenant isolation)
- Configuración general por tenant (moneda, zona horaria, logo, impuestos, marca)
- Auditoría centralizada (logs estructurados con request_id, tenant_id, user_id)

**Base de datos:** `core_db` (users, roles, permissions, tenants, configs, audit_logs)

**API Endpoints:**
- `POST /api/v1/auth/login`, `/register`, `/logout`, `/refresh`
- `GET/POST/PUT/DELETE /api/v1/users`, `/roles`, `/tenants`, `/configs`

**Por qué Laravel:** Framework PHP maduro con autenticación robusta, ORM potente (Eloquent), Jobs/Queues, amplia comunidad.

---

### 2. **Inventory Service (Laravel o Node.js)**
**Responsabilidades:**
- Gestión de productos/servicios (CRUD con SKU, barcode, categorías)
- Control de stock (entrada/salida con SELECT FOR UPDATE para concurrencia)
- Kardex (historial de movimientos con trazabilidad completa)
- Alertas de stock mínimo (eventos asíncronos vía message broker)
- Multi-bodega (opcional para clientes con múltiples ubicaciones)
- Integración con barcode scanners

**Base de datos:** `inventory_db` (products, categories, stock, warehouses, kardex_movements)

**API Endpoints:**
- `GET/POST/PUT/DELETE /api/v1/products`, `/categories`, `/stock`
- `POST /api/v1/stock/adjust` (con idempotency-key para evitar duplicados)
- `GET /api/v1/kardex?product_id=X&warehouse_id=Y`

**Eventos publicados:**
- `ProductStockLow` → IA Service (para predecir demanda y alertar)
- `StockAdjusted` → Sales Service (para validar disponibilidad)

**Por qué separado:** Stock es crítico y puede escalar independientemente (e-commerce con miles de productos vs retail pequeño).

---

### 3. **Sales Service (Laravel o Node.js)**
**Responsabilidades:**
- Punto de Venta (POS) con modo offline (IndexedDB + sync queue)
- Facturación electrónica (integración con DIAN, SAT, SUNAT según país)
- Cotizaciones, pedidos, órdenes de venta
- Gestión de pagos (efectivo, tarjeta, transferencia, diferidos)
- Descuentos y promociones (reglas de negocio configurables)
- Reportes de ventas (diarios, mensuales, por vendedor, por producto)
- Historial de ventas por cliente

**Base de datos:** `sales_db` (invoices, quotes, orders, payments, discounts, sales_history)

**API Endpoints:**
- `POST /api/v1/pos/sale` (con idempotency-key para evitar ventas duplicadas)
- `GET/POST/PUT /api/v1/invoices`, `/quotes`, `/orders`
- `POST /api/v1/payments` (atomicidad: venta + pago + ajuste stock)
- `GET /api/v1/reports/sales?from=X&to=Y`

**Eventos publicados:**
- `SaleCreated` → Inventory Service (ajustar stock con compensación si falla)
- `InvoiceGenerated` → IA Service (análisis de patrones de compra)

**Eventos consumidos:**
- `ProductStockLow` (bloquear ventas si no hay stock suficiente)

**Por qué separado:** Ventas tiene alta concurrencia (múltiples cajeros simultáneos), requiere modo offline, y lógica de negocio compleja (descuentos, impuestos, pagos diferidos).

---

### 4. **IA/Automation Service (Python + FastAPI + n8n)**
**Responsabilidades:**
- Workflows de automatización (n8n para integraciones no-code)
- Integración con WhatsApp Business API (notificaciones proactivas)
- Predicción de demanda (ML sobre histórico de ventas con scikit-learn/TensorFlow)
- Chatbot con NLP (atención al cliente automatizada con Rasa/Dialogflow)
- OCR para facturas y documentos (Tesseract/AWS Textract)
- Recomendaciones inteligentes (productos frecuentes, bundles, upselling)
- Análisis de sentimientos en feedback de clientes

**Base de datos:** `ia_db` (ml_models, predictions, workflow_logs, chatbot_conversations)

**API Endpoints:**
- `POST /api/v1/predict/demand` (recibe product_id, retorna predicción de ventas)
- `POST /api/v1/ocr/invoice` (sube imagen, retorna datos estructurados JSON)
- `GET/POST /api/v1/workflows`, `/chatbot/messages`

**Eventos consumidos:**
- `SaleCreated` → Entrenar modelos de predicción en tiempo real
- `ProductStockLow` → Generar alertas inteligentes con contexto histórico

**Por qué Python:** Ecosistema IA/ML maduro (scikit-learn, TensorFlow, spaCy), FastAPI para APIs rápidas, n8n para workflows visuales.

---

## 🧩 Servicios Futuros (Post-MVP)

### 5. **Finance Service** (Sprint 4+)
- Cuentas por cobrar/pagar
- Libro diario y balance general
- Integración con bancos
- Conciliación bancaria

### 6. **CRM Service** (Sprint 5+)
- Gestión de leads y oportunidades
- Segmentación de clientes
- Campañas de marketing
- Análisis de embudo de ventas

### 7. **HR Service** (Sprint 6+)
- Nómina y liquidaciones
- Control de asistencia
- Gestión de vacaciones
- Evaluaciones de desempeño

### 8. **Manufacturing Service** (Sprint 7+)
- Órdenes de producción
- BOM (Bill of Materials)
- Control de calidad
- Trazabilidad de lotes

### 9. **E-commerce Service** (Sprint 8+)
- Catálogo público
- Carrito de compras
- Pasarelas de pago (Stripe, PayPal, Mercado Pago)
- Sincronización con Inventory/Sales

**Filosofía de crecimiento:** Cada nuevo servicio se desarrolla independientemente y se conecta vía API Gateway + Message Broker, sin tocar servicios existentes.

---

## 🔧 Stack Tecnológico (Microservicios)

### **📊 Stack Completo**

| Capa | Tecnología | Justificación |
|------|-----------|---------------|
| **Frontend** | **Angular 18+ + Tailwind CSS** | SPA robusta, componentes reutilizables, TypeScript para type-safety. Consume API Gateway (único punto de entrada). |
| **API Gateway** | **Kong o Traefik** | Routing dinámico, rate limiting, auth centralizada (JWT validation), service discovery, metrics aggregation. |
| **Core Service** | **Laravel 12 (PHP 8.3)** | Autenticación robusta (Sanctum + JWT), ORM potente (Eloquent), Jobs/Queues, amplia comunidad. |
| **Inventory/Sales** | **Laravel 12 o Node.js** | Laravel para CRUD rápido, Node.js si se requiere WebSockets en tiempo real (stock live, POS multi-caja). |
| **IA/Automation** | **Python 3.12 + FastAPI + n8n** | Ecosistema ML (scikit-learn, TensorFlow), FastAPI para APIs async rápidas, n8n para workflows visuales. |
| **Message Broker** | **RabbitMQ o Redis Streams** | Comunicación asíncrona entre servicios (SaleCreated → UpdateStock), desacoplamiento, retry automático. |
| **Base de Datos** | **PostgreSQL 16+ (Schema per Service)** | Cada servicio con su propio schema (core_db, inventory_db, sales_db). Mejor performance, transacciones ACID, JSON/JSONB para extensibilidad. |
| **Cache** | **Redis** | Sesiones distribuidas (compartidas entre instancias), colas (Laravel Queues), caché de queries, rate limiting. |
| **Infraestructura** | **Docker + Docker Compose** | Cada servicio con su propio Dockerfile, orquestación local con docker-compose, preparado para Kubernetes en escala. |
| **CI/CD** | **GitHub Actions** | Pipelines por servicio (core-service.yml, inventory-service.yml), tests automatizados, deploy a VPS/Azure. |
| **Observabilidad** | **Prometheus + Grafana + Loki** | Métricas (latencia P95/P99), logs estructurados con request_id/tenant_id, alertas SLO-based. |
| **Hosting (MVP)** | **VPS (DigitalOcean/Hetzner)** | Cost-effective para MVP (4 GB RAM, 2 vCPUs, $20-40/mes). |
| **Hosting (Escala)** | **Azure/AWS (Kubernetes)** | Cuando superes 100 tenants o requieras multi-region, migrar a AKS/EKS con autoscaling. |

---

### **🎯 Justificación del Stack (Microservicios)**

#### **✅ API Gateway: Kong vs Traefik**
**Kong (Recomendado para MVP):**
- ✅ Plugins nativos para auth (JWT validation), rate limiting, CORS
- ✅ Service discovery automático con DNS o Consul
- ✅ Admin UI para configurar rutas sin código
- ✅ Métricas integradas (Prometheus exporter)
- ✅ Comunidad activa y docs exhaustivas

**Traefik (Alternativa si usas Docker/Kubernetes):**
- ✅ Configuración declarativa con labels de Docker
- ✅ Integración nativa con Let's Encrypt (SSL automático)
- ✅ Dashboard web incluido
- ✅ Ligero y rápido

**Configuración Kong (docker-compose.yml):**
```yaml
kong:
  image: kong:3.4
  environment:
    KONG_DATABASE: postgres
    KONG_PG_HOST: postgres
    KONG_PLUGINS: bundled,jwt,rate-limiting,cors
  ports:
    - "8000:8000"  # API Gateway
    - "8001:8001"  # Admin API
```

---

#### **✅ Message Broker: RabbitMQ vs Redis Streams**
**RabbitMQ (Recomendado para producción):**
- ✅ Garantías de entrega (at-least-once, at-most-once, exactly-once con idempotencia)
- ✅ Dead Letter Queues (DLQ) para mensajes fallidos
- ✅ Routing complejo (fanout, topic, direct)
- ✅ Management UI para monitorear colas

**Redis Streams (Alternativa ligera para MVP):**
- ✅ Menor latencia que RabbitMQ
- ✅ Persistencia opcional
- ✅ Consumer groups para load balancing
- ✅ Ya tienes Redis para caché, reutilizas infraestructura

**Decisión:** Empezar con **Redis Streams** en MVP (menos overhead), migrar a **RabbitMQ** cuando superes 1000 eventos/min o necesites DLQ robustas.

**Eventos de ejemplo:**
```json
{
  "event": "SaleCreated",
  "tenant_id": "abc123",
  "sale_id": "sale-456",
  "items": [{"product_id": "prod-789", "qty": 2}],
  "timestamp": "2025-01-20T10:30:00Z"
}
```

---

#### **✅ Angular + Tailwind (Frontend)**
**Ventajas en arquitectura de microservicios:**
- ✅ SPA consume API Gateway (único endpoint `https://api.erp.com`), no necesita saber de servicios internos
- ✅ TypeScript para contratos de API tipados (genera interfaces desde OpenAPI specs)
- ✅ RxJS para manejo de eventos en tiempo real (WebSockets desde Sales Service para POS multi-caja)
- ✅ Lazy loading de módulos (carga Inventory solo si el tenant lo tiene activo)
- ✅ Tailwind + DaisyUI para UI rápida y consistente

**Stack Frontend Completo:**
```typescript
- Angular 18+ (Framework)
- Tailwind CSS + DaisyUI (UI Components)
- RxJS (Estado reactivo, manejo de eventos WebSocket)
- @ngrx/store (Estado global compartido entre módulos)
- Chart.js o ApexCharts (Dashboards con métricas de múltiples servicios)
- @angular/service-worker (PWA para POS offline)
```

---

#### **✅ Laravel 12 + PHP 8.3 (Core/Inventory/Sales Services)**
**Ventajas en microservicios:**
- ✅ Desarrollo rápido con Eloquent ORM (cada servicio con su DB connection)
- ✅ Sanctum para autenticación (tokens compartidos entre servicios vía Redis)
- ✅ Jobs/Queues para publicar eventos en message broker
- ✅ Middleware para tenant isolation (`tenant_id` en todas las queries)
- ✅ Testing robusto (PHPUnit + Pest) para cada servicio independiente

**Stack Backend Completo (por servicio):**
```php
- Laravel 12 (Framework)
- Laravel Sanctum (Auth tokens distribuidos)
- Laravel Horizon (Monitor de queues + eventos)
- Laravel Telescope (Debugging con request_id para trazabilidad)
- Spatie Packages:
  - spatie/laravel-query-builder (APIs flexibles con filtros)
  - spatie/laravel-permission (RBAC por servicio)
  - spatie/laravel-activitylog (Auditoría con tenant_id)
- Laravel Excel (Importación/exportación de productos/ventas)
```

---

#### **✅ Python 3.12 + FastAPI + n8n (IA/Automation Service)**
**Ventajas:**
- ✅ FastAPI para APIs async de alto performance (predicciones en <50ms)
- ✅ n8n para workflows visuales (WhatsApp alerts, integración con DIAN)
- ✅ Scikit-learn/TensorFlow para ML (predicción de demanda)
- ✅ Celery para tareas pesadas (entrenar modelos, OCR de facturas)

**Stack IA Completo:**
```python
- FastAPI (Framework)
- Pydantic (Validación de schemas)
- scikit-learn (ML tradicional: regresión, clustering)
- TensorFlow/Keras (Deep Learning si se requiere)
- spaCy (NLP para chatbot)
- Celery + Redis (Tareas asíncronas: entrenamiento de modelos)
- n8n (Workflows: WhatsApp API, Slack, Email)
```

---

#### **✅ PostgreSQL 16+ (Schema per Service)**
**Arquitectura de bases de datos:**
```sql
-- Instancia PostgreSQL compartida, schemas separados
CREATE SCHEMA core_db;      -- users, roles, tenants, configs
CREATE SCHEMA inventory_db;  -- products, stock, warehouses, kardex
CREATE SCHEMA sales_db;      -- invoices, payments, orders
CREATE SCHEMA ia_db;         -- ml_models, predictions, chatbot_logs

-- Cada servicio se conecta solo a su schema
-- Isolation completo: inventory_service NO puede tocar sales_db
```

**Ventajas:**
- ✅ Schema per service = independencia de datos (cada servicio puede migrar su schema sin afectar otros)
- ✅ PostgreSQL soporta transacciones distribuidas (2PC) si se requiere eventual consistency
- ✅ Row-level security para multi-tenancy (`tenant_id` en políticas de seguridad)
- ✅ Full-text search nativo (búsqueda de productos sin Elasticsearch en MVP)
- ✅ JSON/JSONB para campos personalizables por tenant (custom_fields)

**Configuración Recomendada:**
```sql
- PostgreSQL 16+
- pgAdmin o pgcli (administración)
- Extensiones:
  - uuid-ossp (IDs únicos para distributed systems)
  - pg_trgm (búsquedas fuzzy: "tornilo" → "tornillo")
  - pgcrypto (encriptación de datos sensibles)
- Replicación streaming para backup automático
- Connection pooling con PgBouncer (evitar saturar conexiones)
```

---

#### **✅ Docker + GitHub Actions (Infraestructura)**
**Ventajas en microservicios:**
- ✅ Cada servicio con su propio Dockerfile optimizado
- ✅ Docker Compose para desarrollo local (4 servicios + API Gateway + PostgreSQL + Redis + RabbitMQ)
- ✅ Multi-stage builds para imágenes livianas (Alpine Linux)
- ✅ CI/CD por servicio (core-service.yml, inventory-service.yml):
  - Tests unitarios + integration tests
  - Build de imagen Docker
  - Push a Docker Hub/GitHub Registry
  - Deploy a VPS con docker-compose pull

**Configuración Docker (docker-compose.yml):**
```yaml
version: '3.8'
services:
  kong:
    image: kong:3.4
    ports: ["8000:8000", "8001:8001"]
    
  core-service:
    build: ./core-service
    environment:
      DB_HOST: postgres
      DB_DATABASE: core_db
      REDIS_HOST: redis
    depends_on: [postgres, redis]
    
  inventory-service:
    build: ./inventory-service
    environment:
      DB_HOST: postgres
      DB_DATABASE: inventory_db
    depends_on: [postgres, redis]
    
  sales-service:
    build: ./sales-service
    environment:
      DB_HOST: postgres
      DB_DATABASE: sales_db
    depends_on: [postgres, redis]
    
  ia-service:
    build: ./ia-service
    environment:
      BROKER_URL: redis://redis:6379/0
    depends_on: [redis]
    
  postgres:
    image: postgres:16-alpine
    environment:
      POSTGRES_USER: erp_user
      POSTGRES_PASSWORD: ${DB_PASSWORD}
    volumes:
      - postgres-data:/var/lib/postgresql/data
      
  redis:
    image: redis:7-alpine
    volumes:
      - redis-data:/data
      
  n8n:
    image: n8nio/n8n
    ports: ["5678:5678"]
    volumes:
      - n8n-data:/home/node/.n8n
```

**Pipeline CI/CD por servicio (GitHub Actions):**
```yaml
# .github/workflows/core-service.yml
name: Core Service CI/CD
on:
  push:
    paths: ['core-service/**']
jobs:
  test-and-deploy:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v3
      - name: Run tests
        run: docker-compose run core-service php artisan test
      - name: Build image
        run: docker build -t erp/core-service:${{ github.sha }} ./core-service
      - name: Deploy to VPS
        run: ssh ${{ secrets.VPS_HOST }} "cd /app && docker-compose pull core-service && docker-compose up -d core-service"
```

---

#### **✅ n8n + Python/FastAPI (Automatización e IA)**
**Ventajas en arquitectura de microservicios:**
- ✅ n8n para workflows visuales sin código (conecta servicios vía webhooks)
- ✅ Python/FastAPI para modelos de IA personalizados (APIs independientes)
- ✅ Comunicación con otros servicios vía message broker (consume eventos, publica predicciones)
- ✅ Escalabilidad independiente (IA puede correr en GPU dedicado)

**Casos de uso distribuidos:**
```
n8n (Workflows):
- WhatsApp alerts cuando ProductStockLow event (consume de RabbitMQ)
- Sincronización con DIAN/SAT (electronic invoicing) cada 1 hora
- Backup automático de PostgreSQL a S3 diariamente
- Envío de reportes mensuales por email (consulta Sales API)

Python/FastAPI (IA Service):
- POST /predict/demand: Predice ventas próximos 30 días (ML sobre histórico de Sales DB)
- POST /ocr/invoice: Extrae datos de factura escaneada (Tesseract OCR)
- POST /chatbot/message: Responde consultas de clientes (NLP con spaCy)
- WebSocket /alerts: Stream en tiempo real de predicciones urgentes
```

**Integración n8n → Servicios:**
```
Workflow: "Alert Stock Bajo"
Trigger: Webhook cuando inventory-service publica ProductStockLow event
Actions:
  1. HTTP Request → sales-service /api/v1/sales?product_id=X (últimos 30 días)
  2. HTTP Request → ia-service /api/v1/predict/demand (predecir próximos 15 días)
  3. WhatsApp Send → Gerente: "Producto X tiene stock bajo (5 unidades), predicción: 20 ventas en 15 días. Sugerencia: Comprar 30 unidades."
```

---

### **🚀 Migración Futura (Post-MVP)**

#### **Cuándo considerar .NET 8+ para servicios críticos:**
- 📈 **Alta carga transaccional:** Más de 10,000 requests/min en Sales Service
- 🏢 **Clientes enterprise:** Requieren SLAs de 99.99% uptime
- 💰 **Facturación compleja:** Impuestos multinivel, retenciones, descuentos compuestos
- 🔐 **Cumplimiento estricto:** HIPAA, PCI-DSS (procesamiento de pagos con tarjeta)

**Servicios candidatos para .NET:**
1. **Finance Service** (contabilidad compleja, concurrencia alta)
2. **Manufacturing Service** (BOM recursivas, control de lotes)
3. **Multi-región:** Si necesitas latencia <50ms en múltiples continentes

**Estrategia de migración:**
1. Core/Inventory/Sales se quedan en Laravel (funcionan bien)
2. Finance Service se desarrolla en .NET desde cero (no migrar código PHP)
3. Ambos servicios se comunican vía API Gateway + RabbitMQ (agnóstico al lenguaje)
4. Frontend Angular consume ambos sin cambios (solo cambia el endpoint interno)

---

## 🔗 Comunicación Entre Servicios

### **Patrones de Comunicación**

#### **1. Sincrónica (HTTP/REST via API Gateway)**
**Cuándo usar:** Operaciones que requieren respuesta inmediata y son parte del flujo de usuario.

**Ejemplo: Crear venta**
```
Frontend (Angular) 
  → API Gateway POST /api/v1/sales/create
    → Sales Service (valida datos, crea factura)
      → Inventory Service GET /api/v1/stock/check?product_id=X (vía service-to-service auth)
        ← Responde: {"available": 10}
      → Crea venta en sales_db
      → Publica evento SaleCreated en RabbitMQ
    ← Responde a Frontend: {"invoice_id": "INV-123"}
```

**Ventajas:**
- ✅ Validación en tiempo real (stock disponible antes de confirmar venta)
- ✅ Respuesta inmediata al usuario
- ✅ Rollback simple si algo falla

**Desventajas:**
- ❌ Acoplamiento temporal (si Inventory Service está caído, ventas fallan)
- ❌ Latencia acumulada (cada request suma latencia)

**Mitigación:**
- Implementar **Circuit Breaker** (si Inventory falla 3 veces, asumir stock ok y validar luego)
- **Timeout corto** (2 segundos máximo por service-to-service call)

---

#### **2. Asincrónica (Events via RabbitMQ/Redis Streams)**
**Cuándo usar:** Operaciones que no requieren respuesta inmediata o afectan múltiples servicios.

**Ejemplo: Actualizar stock después de venta**
```
Sales Service (crea venta)
  → Publica evento en RabbitMQ:
    {
      "event": "SaleCreated",
      "tenant_id": "abc123",
      "sale_id": "sale-456",
      "items": [{"product_id": "prod-789", "qty": 2}]
    }

Inventory Service (consume evento)
  → Reduce stock en inventory_db:
    UPDATE stock SET quantity = quantity - 2 WHERE product_id = 'prod-789' AND tenant_id = 'abc123'
  → Si stock < stock_minimo:
    → Publica evento ProductStockLow
    
IA Service (consume ProductStockLow)
  → Predice demanda próximos 15 días
  → Publica evento PredictionReady

n8n (consume PredictionReady)
  → Envía WhatsApp al gerente con sugerencia de compra
```

**Ventajas:**
- ✅ Desacoplamiento total (Sales Service no sabe de IA Service)
- ✅ Resiliencia (si Inventory Service está caído, RabbitMQ guarda evento en cola)
- ✅ Escalabilidad (múltiples consumers del mismo evento)
- ✅ Trazabilidad (cada evento tiene request_id para debugging)

**Desventajas:**
- ❌ Eventual consistency (stock se actualiza después de unos segundos)
- ❌ Debugging complejo (cadena de eventos)

**Mitigación:**
- **Idempotency keys:** Cada evento tiene `event_id` único, consumidores validan que no lo procesaron antes
- **Dead Letter Queue (DLQ):** Si un evento falla 3 veces, va a DLQ para revisión manual
- **Saga Pattern:** Si ajuste de stock falla, publicar evento `SaleRollback` para revertir venta

---

### **Autenticación Service-to-Service**

#### **Opción 1: JWT compartido (Recomendado para MVP)**
```
1. Frontend login → Core Service genera JWT con claims:
   {
     "user_id": "user-123",
     "tenant_id": "abc123",
     "roles": ["admin"],
     "exp": 3600
   }

2. Frontend envía JWT en header:
   Authorization: Bearer <JWT>

3. API Gateway valida JWT (Kong plugin) y hace routing

4. Service-to-service calls:
   Inventory Service → Sales Service
   Header: X-Service-Token: <INTERNAL_JWT>
   (JWT firmado con secret compartido entre servicios)
```

**Ventajas:**
- ✅ Simple de implementar
- ✅ Stateless (no requiere session storage)
- ✅ Funciona con Kong/Traefik (validan JWT en API Gateway)

**Desventajas:**
- ❌ Si secret se compromete, todos los servicios están en riesgo

---

#### **Opción 2: mTLS (Mutual TLS) (Para producción con alta seguridad)**
```
Cada servicio tiene certificado X.509
Service A → Service B:
  - Valida certificado de Service B (autenticidad)
  - Service B valida certificado de Service A (autorización)
```

**Ventajas:**
- ✅ Seguridad máxima (certificados rotan automáticamente)
- ✅ Introspección de red imposible (TLS end-to-end)

**Desventajas:**
- ❌ Complejidad de setup (requiere PKI infrastructure)
- ❌ Overhead de latencia (handshake TLS)

**Decisión MVP:** Usar **JWT compartido** con rotación de secret cada 90 días. Migrar a **mTLS** cuando superes 100 tenants o tengas clientes regulados (bancos, salud).

---

### **🎯 Multi-Tenancy en Microservicios**

#### **Estrategia: Tenant ID en cada request**
```
1. Usuario login → Core Service valida credenciales
2. Core Service genera JWT con claim:
   {
     "user_id": "user-123",
     "tenant_id": "abc123",  ← Todos los servicios usan esto
     "roles": ["admin"]
   }

3. Inventory Service recibe request:
   GET /api/v1/products
   Header: Authorization: Bearer <JWT>
   
   → Middleware extrae tenant_id del JWT
   → Query: SELECT * FROM products WHERE tenant_id = 'abc123'
   → Retorna solo productos del tenant

4. Sales Service publica evento:
   {
     "event": "SaleCreated",
     "tenant_id": "abc123",  ← Incluido en todo evento
     "sale_id": "sale-456"
   }
   
5. Inventory Service consume evento:
   → Valida que tenant_id coincida
   → Ajusta stock solo para ese tenant
```

**Implementación en Laravel (Middleware):**
```php
// app/Http/Middleware/EnsureTenantIsolation.php
class EnsureTenantIsolation
{
    public function handle($request, Closure $next)
    {
        $tenantId = $request->user()->tenant_id;
        
        // Agregar tenant_id a todas las queries automáticamente
        Product::addGlobalScope('tenant', function ($query) use ($tenantId) {
            $query->where('tenant_id', $tenantId);
        });
        
        return $next($request);
    }
}
```

**Ventajas:**
- ✅ Isolation total entre tenants (imposible acceder datos de otro tenant)
- ✅ Queries automáticas (no olvidar WHERE tenant_id)
- ✅ Auditoría fácil (logs con tenant_id)

---

## 🏗️ Estructura de Repositorios (Microservicios)

### **Opción 1: Monorepo (Recomendado para MVP)**
```
erp-saas/
├── api-gateway/
│   └── kong-config.yml
├── core-service/
│   ├── app/ (Laravel)
│   ├── database/
│   ├── tests/
│   ├── Dockerfile
│   └── .env.example
├── inventory-service/
│   ├── app/ (Laravel o Node)
│   ├── database/
│   ├── tests/
│   ├── Dockerfile
│   └── .env.example
├── sales-service/
│   ├── app/ (Laravel o Node)
│   ├── database/
│   ├── tests/
│   ├── Dockerfile
│   └── .env.example
├── ia-service/
│   ├── app/ (Python FastAPI)
│   ├── models/ (ML models)
│   ├── tests/
│   ├── Dockerfile
│   └── requirements.txt
├── frontend/
│   ├── src/app/ (Angular)
│   ├── tailwind.config.js
│   ├── Dockerfile
│   └── angular.json
├── docker-compose.yml (desarrollo local)
├── docker-compose.prod.yml (producción)
├── .github/
│   └── workflows/
│       ├── core-service.yml
│       ├── inventory-service.yml
│       ├── sales-service.yml
│       └── frontend.yml
└── README.md
```

**Ventajas Monorepo:**
- ✅ Cambios multi-servicio en un solo commit (ej: cambiar schema de evento)
- ✅ CI/CD centralizado (un pipeline puede correr tests de todos los servicios)
- ✅ Fácil búsqueda global (grep en todo el proyecto)
- ✅ Refactoring multi-servicio (rename una interfaz compartida)

**Desventajas:**
- ❌ Repo grande (git clone lento)
- ❌ CI/CD puede ser lento (corre tests de todos los servicios)

**Mitigación:**
- Usar **path filters** en GitHub Actions para correr tests solo del servicio modificado:
```yaml
# .github/workflows/inventory-service.yml
on:
  push:
    paths:
      - 'inventory-service/**'
```

---

### **Opción 2: Poly-repo (Para equipos >10 devs)**
```
Repositorios separados:
- erp-core-service (GitHub repo)
- erp-inventory-service (GitHub repo)
- erp-sales-service (GitHub repo)
- erp-ia-service (GitHub repo)
- erp-frontend (GitHub repo)
- erp-shared-contracts (schemas de eventos, DTOs)
```

**Ventajas Poly-repo:**
- ✅ Cada equipo independiente (permisos, releases)
- ✅ CI/CD más rápido (solo un servicio)
- ✅ Versionado independiente (v1.2.3 de Inventory, v2.0.0 de Sales)

**Desventajas:**
- ❌ Cambios multi-servicio complejos (múltiples PRs)
- ❌ Dificulta refactoring global
- ❌ Requiere gestión de dependencias compartidas (shared-contracts)

**Decisión MVP:** Usar **Monorepo** en los primeros 6 meses (4 devs, cambios rápidos). Cuando tengas equipos especializados por servicio, evaluar migrar a **Poly-repo**.

---

## 📦 Estructura de Servicios (Ejemplo: Core Service)

### **core-service/ (Laravel 12)**

```
core-service/
├── app/
│   ├── Models/
│   │   ├── User.php
│   │   ├── Role.php
│   │   ├── Tenant.php
│   │   └── Config.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php       # POST /login, /register, /logout
│   │   │   ├── UserController.php       # CRUD users
│   │   │   ├── RoleController.php       # CRUD roles + assign permissions
│   │   │   └── TenantController.php     # CRUD tenants + config
│   │   ├── Middleware/
│   │   │   ├── EnsureTenantIsolation.php  # Global scope tenant_id
│   │   │   └── CheckPermission.php       # RBAC validation
│   │   └── Requests/
│   │       ├── LoginRequest.php
│   │       └── RegisterUserRequest.php
│   ├── Services/
│   │   ├── AuthService.php              # Business logic: generate JWT, validate credentials
│   │   ├── TenantService.php            # Tenant provisioning (create schemas, seed data)
│   │   └── EventPublisher.php           # Publish events to RabbitMQ/Redis
│   └── Jobs/
│       ├── SendWelcomeEmail.php         # Async job after user registration
│       └── ProvisionTenant.php          # Create tenant schemas, configs
├── database/
│   ├── migrations/
│   │   ├── 2025_01_01_create_users_table.php
│   │   ├── 2025_01_01_create_tenants_table.php
│   │   ├── 2025_01_01_create_roles_table.php
│   │   └── 2025_01_01_create_audit_logs_table.php
│   └── seeders/
│       └── DefaultRolesSeeder.php       # Seed: Admin, Manager, User roles
├── routes/
│   └── api.php
│       # POST /api/v1/auth/login
│       # POST /api/v1/auth/register
│       # GET/POST/PUT/DELETE /api/v1/users
│       # GET/POST/PUT/DELETE /api/v1/roles
│       # GET/POST/PUT/DELETE /api/v1/tenants
├── tests/
│   ├── Feature/
│   │   ├── AuthTest.php                 # Test login, JWT generation
│   │   ├── UserCrudTest.php             # Test CRUD with tenant isolation
│   │   └── TenantProvisioningTest.php   # Test tenant creation
│   └── Unit/
│       └── AuthServiceTest.php
├── Dockerfile
│   # Multi-stage: composer install → php-fpm alpine
├── .env.example
│   DB_CONNECTION=pgsql
│   DB_HOST=postgres
│   DB_DATABASE=core_db
│   REDIS_HOST=redis
│   BROKER_URL=redis://redis:6379/0
└── composer.json
    # Laravel 12, Sanctum, Spatie Permissions, Predis
```

---

## 💪 Ventajas de Microservicios para JJNA

### **✅ Ventajas Técnicas**

1. **Escalabilidad Independiente**
   - Sales Service escala horizontalmente (5 instancias en Black Friday)
   - Core Service solo necesita 2 instancias (auth no tiene tráfico tan alto)
   - **Ahorro:** 60% menos en infraestructura vs monolito escalado completo

2. **Resiliencia y Fault Isolation**
   - Si Inventory Service cae, Sales puede operar en modo offline
   - Degradación elegante: POS sigue funcionando, sincroniza stock luego
   - **SLA mejorado:** 99.9% uptime por servicio crítico

Python + FastAPI:
- Predicción de demanda
- Análisis de sentimiento
- Chatbot con LLMs
- OCR para facturas
- Clasificación automática
```

---

#### **🚀 .NET 8+ (Migración Futura)**
**Cuándo migrar:**
- Cliente enterprise con +1000 usuarios concurrentes
- Necesidad de microservicios de alta performance
- Integración profunda con ecosistema Microsoft
- Clientes que ya usan Azure/Office 365

**Estrategia de migración:**
```
1. Mantener Laravel como "orquestador" principal
2. Migrar módulos críticos a microservicios .NET:
   - Facturación en tiempo real
   - Procesamiento de pagos
   - Cálculos complejos de nómina
   - Reportes con millones de registros
3. Comunicación vía API Gateway (Laravel como proxy)
```

---

### **🏗️ Arquitectura de Aplicación**

```
┌─────────────────────────────────────────────────────────┐
│                   FRONTEND (Angular)                     │
│  - Módulos lazy-loaded                                   │
│  - Services para consumo de APIs                         │
│  - Guards para autenticación                             │
│  - Interceptors para tokens                              │
└────────────────────┬────────────────────────────────────┘
                     │ HTTP/REST
                     ▼
┌─────────────────────────────────────────────────────────┐
│              BACKEND API (Laravel)                       │
│  - Routes API RESTful                                    │
│  - Controllers (lógica de negocio)                       │
│  - Middleware (auth, permisos)                           │
│  - Jobs (procesos en background)                         │
└───┬──────────────────────┬──────────────────────┬───────┘
    │                      │                      │
    ▼                      ▼                      ▼
┌─────────┐         ┌────────────┐        ┌──────────────┐
│PostgreSQL│         │   Redis    │        │ n8n + Python │
│(Datos)   │         │(Cache/Queue)│        │(IA/Automat.) │
└─────────┘         └────────────┘        └──────────────┘
```

---

### **📦 Estructura de Proyecto Laravel**

```
erp-backend/
├── app/
│   ├── Models/           # Eloquent models
│   ├── Http/
│   │   ├── Controllers/  # API Controllers
│   │   ├── Middleware/   # Auth, permisos
│   │   └── Requests/     # Validaciones
│   ├── Services/         # Lógica de negocio
│   ├── Repositories/     # Acceso a datos
│   └── Jobs/             # Tareas asíncronas
├── database/
│   ├── migrations/       # Schema de BD
│   └── seeders/          # Datos iniciales
├── routes/
│   ├── api.php          # Rutas API
│   └── web.php          # Admin (opcional)
├── tests/               # Tests automatizados
└── docker/              # Configuración Docker
```

### **📦 Estructura de Proyecto Angular**

```
erp-frontend/
├── src/
│   ├── app/
│   │   ├── core/              # Servicios singleton
│   │   │   ├── auth/         # Autenticación
│   │   │   ├── guards/       # Route guards
│   │   │   └── interceptors/ # HTTP interceptors
│   │   ├── shared/           # Componentes compartidos
│   │   │   ├── components/   # Buttons, tables, etc.
│   │   │   └── pipes/        # Filtros y formateo
│   │   ├── features/         # Módulos funcionales
│   │   │   ├── inventory/    # Módulo inventario
│   │   │   ├── sales/        # Módulo ventas
│   │   │   └── customers/    # Módulo clientes
│   │   └── layout/           # Dashboard, navbar
│   ├── assets/               # Imágenes, fonts
│   └── environments/         # Config por ambiente
└── tailwind.config.js        # Configuración Tailwind
```

---

## 💪 Ventajas de Este Stack para JJNA

### **✅ Ventajas Técnicas**

1. **Desarrollo Rápido (Time-to-Market)**
   - Laravel tiene todo built-in: auth, validación, ORM, colas
   - Angular CLI genera código boilerplate automáticamente
   - Tailwind acelera el desarrollo de UI sin CSS custom

2. **Escalabilidad Probada**
   - Laravel maneja millones de usuarios (ej: Laravel.com, October CMS)
   - PostgreSQL es usado por Instagram, Reddit, Twitch
   - Angular es usado por Google, Microsoft, Forbes

3. **Mantenibilidad**
   - TypeScript en frontend = menos bugs
   - Laravel tiene convenciones claras = código predecible
   - Docker asegura consistencia entre entornos

4. **Ecosistema Maduro**
   - Laravel: 1000+ packages en Packagist
   - Angular: 100,000+ packages en npm
   - PostgreSQL: 20+ años de estabilidad

5. **Cost-Effective**
   - PHP es económico en hosting vs Node.js
   - VPS desde $5/mes (DigitalOcean, Vultr)
   - Herramientas open-source (no licencias)

### **✅ Ventajas Comerciales**

1. **Atractivo para Clientes Enterprise**
   - Angular = "tecnología seria" (Google-backed)
   - PostgreSQL = compliance y seguridad
   - Docker = profesionalismo y escalabilidad

2. **Fácil de Vender**
   - "Usamos la misma tecnología que Google (Angular)"
   - "Base de datos nivel enterprise (PostgreSQL)"
   - "Automatización con IA (Python)"

3. **Talent Pool**
   - Fácil encontrar devs PHP/Laravel en LATAM
   - Angular es más demandado que React en enterprise
   - Stack familiar para Dev #1 y #2

### **⚠️ Consideraciones y Mitigaciones**

| Desafío | Mitigación |
|---------|------------|
| **Laravel puede ser "lento"** | Usar caché (Redis), optimizar queries, Octane para +performance |
| **Angular tiene curva de aprendizaje** | Documentación interna, pair programming, usar Angular CLI |
| **PHP tiene mala reputación** | PHP 8.3 es moderno (JIT, types, enums), mostrar código clean |
| **VPS requiere mantenimiento** | Usar Laravel Forge o Ploi para automatizar, o pasar a Azure después |
| **PostgreSQL más complejo que MySQL** | Vale la pena, Laravel lo maneja perfecto, usa Eloquent |

---

## 🎯 Distribución de Trabajo por Desarrollador - Sprints Detallados

### 📅 **SPRINT 0: Setup Inicial (Semana 1-2) - 80 horas totales**

---

#### 👨‍💻 **DEV #1 (Tech Lead + Backend) - 40 horas**

**📋 Tareas Principales:**

**Día 1-2: Configuración de Proyecto Laravel (8h)**
- [ ] Crear proyecto Laravel 12 con PHP 8.3
- [ ] Configurar `.env` con variables de entorno
- [ ] Instalar paquetes esenciales:
  ```bash
  composer require laravel/sanctum
  composer require spatie/laravel-permission
  composer require spatie/laravel-activitylog
  composer require barryvdh/laravel-dompdf
  ```
- [ ] Configurar conexión a PostgreSQL
- [ ] Configurar Redis para cache y colas
- [ ] Habilitar CORS para Angular

**Día 3-4: Base de Datos (Migrations) (12h)**
- [ ] Migration: `create_companies_table` (nombre, logo, NIT, config JSON)
- [ ] Migration: `create_users_table` (extender con campos custom)
- [ ] Migration: `create_roles_and_permissions_tables` (Spatie)
- [ ] Migration: `create_settings_table` (key-value para configuración)
- [ ] Migration: `create_activity_log_table` (auditoría)
- [ ] Seeders: Roles por defecto (Admin, Manager, User, Accountant)
- [ ] Seeders: Usuario admin inicial
- [ ] Seeders: Empresa demo con datos de prueba

**Día 5-7: API de Autenticación (12h)**
- [ ] Configurar Laravel Sanctum
- [ ] Controller: `AuthController` (login, logout, refresh)
- [ ] Request: `LoginRequest` (validación email/password)
- [ ] Middleware: Verificación de token
- [ ] Routes: `POST /api/auth/login`, `/logout`, `/me`
- [ ] Testing: PHPUnit tests para auth
- [ ] Documentación Postman/Swagger

**Día 8-10: API Base (8h)**
- [ ] BaseController con métodos comunes (success, error responses)
- [ ] Traits: `ApiResponse`, `HasPermissions`
- [ ] Exception Handler personalizado
- [ ] Rate limiting por usuario/IP
- [ ] Logging de requests importantes
- [ ] API versioning (v1)

**Entregable:** Backend funcional con auth, migraciones base, y API documentada.

---

#### 💻 **DEV #2 (Fullstack + DevOps) - 40 horas**

**📋 Tareas Principales:**

**Día 1-3: Configuración Docker (16h)**
- [ ] Crear `docker-compose.yml`:
  - Servicio nginx (puerto 80)
  - Servicio php-fpm (Laravel)
  - Servicio postgresql (puerto 5432)
  - Servicio redis (puerto 6379)
  - Servicio n8n (puerto 5678)
- [ ] Dockerfile para PHP con extensiones necesarias
- [ ] Configuración nginx para Laravel
- [ ] Scripts de inicialización (migrations, seed)
- [ ] Volúmenes persistentes para BD y storage
- [ ] `.env.docker` con variables de entorno
- [ ] Documentación `README.md` para setup

**Día 4-6: CI/CD con GitHub Actions (12h)**
- [ ] Workflow: `.github/workflows/backend-ci.yml`
  - Composer install
  - PHPUnit tests
  - PHP CS Fixer (linting)
  - Deploy a staging
- [ ] Workflow: `.github/workflows/frontend-ci.yml`
  - npm install
  - Angular tests
  - Build production
  - Deploy a staging
- [ ] Configurar secrets en GitHub
- [ ] Setup VPS staging (DigitalOcean/Vultr)
- [ ] Script de deploy automático

**Día 7-8: Integración Backend-Frontend Base (8h)**
- [ ] Configurar proxy en Angular (`proxy.conf.json`)
- [ ] Service: `ApiService` base en Angular
- [ ] Interceptor HTTP para tokens
- [ ] Manejo de errores global
- [ ] Environment variables (dev, staging, prod)
- [ ] Testing de integración

**Día 9-10: Monitoreo y Logging (4h)**
- [ ] Instalar Laravel Telescope (dev)
- [ ] Configurar Laravel Horizon (colas)
- [ ] Logs estructurados (JSON format)
- [ ] Alertas básicas (email on error)
- [ ] Dashboard de métricas básico

**Entregable:** Infraestructura completa funcionando con CI/CD y monitoring.

---

#### 🎨 **DEV #3 (Frontend + UI/UX) - 40 horas**

**📋 Tareas Principales:**

**Día 1-2: Setup Angular + Tailwind (8h)**
- [ ] Crear proyecto Angular 18 con routing
- [ ] Instalar y configurar Tailwind CSS
- [ ] Instalar DaisyUI y PrimeNG
- [ ] Configurar `tailwind.config.js`
- [ ] Setup de fuentes (Inter, Poppins)
- [ ] Configuración de colores del brand
- [ ] Iconos (Heroicons, PrimeIcons)

**Día 3-4: Diseño en Figma (10h)**
- [ ] Wireframes principales:
  - Login screen
  - Dashboard principal
  - Sidebar navigation
  - Header con user menu
  - Cards y componentes base
- [ ] Sistema de diseño (colores, tipografía, spacing)
- [ ] Componentes reutilizables (buttons, inputs, modals)
- [ ] Prototipo interactivo

**Día 5-7: Estructura de Proyecto Angular (14h)**
- [ ] Core module:
  - `auth/` (services, guards)
  - `interceptors/` (HTTP, error)
  - `models/` (interfaces TypeScript)
- [ ] Shared module:
  - Components: Button, Input, Modal, Table
  - Pipes: Date, Currency, Custom
  - Directives: Permisos, Loading
- [ ] Layout module:
  - Sidebar component
  - Header component
  - Footer component
  - Dashboard shell
- [ ] Guards: AuthGuard, RoleGuard

**Día 8-10: Módulo de Autenticación (8h)**
- [ ] Login component con formulario reactivo
- [ ] Validaciones en tiempo real
- [ ] Manejo de errores visual
- [ ] Loading states
- [ ] Redirect después de login
- [ ] Forgot password UI (preparado)
- [ ] Testing unitario (Jasmine)

**Entregable:** Frontend base estructurado con login funcional y diseño profesional.

---

#### 🤖 **DEV #4 (IA + Automatización) - Pendiente para Sprint 1**

**📋 Tareas Preparatorias (10h):**
- [ ] Investigar integraciones necesarias
- [ ] Setup de n8n local con Docker
- [ ] Documentar APIs externas a integrar
- [ ] Preparar ambiente Python/FastAPI
- [ ] Diseñar workflows prioritarios

**Entregable:** Documentación de estrategia de automatización e IA.

---

### 📅 **SPRINT 1: Core del ERP (Semana 3-4) - 80 horas totales**

---

#### 👨‍💻 **DEV #1 (Tech Lead + Backend) - 40 horas**

**📋 Tareas Principales:**

**Día 1-3: API de Usuarios y Roles (16h)**
- [ ] Controller: `UserController` (CRUD completo)
- [ ] Controller: `RoleController` (CRUD completo)
- [ ] Requests: Validaciones para crear/editar usuarios
- [ ] Resource: `UserResource` (formateo de respuesta)
- [ ] Service: `UserService` (lógica de negocio)
- [ ] Asignación de roles y permisos
- [ ] Filtros y búsqueda de usuarios
- [ ] Paginación
- [ ] Testing: PHPUnit para todos los endpoints
- [ ] Documentación API

**Día 4-6: API de Configuración de Empresa (12h)**
- [ ] Controller: `CompanyController`
- [ ] Endpoints: 
  - GET `/api/company` (datos empresa actual)
  - PUT `/api/company` (actualizar datos)
  - POST `/api/company/logo` (subir logo)
- [ ] Migration: Agregar campos de config (moneda, zona horaria, impuestos)
- [ ] Service: Validación de NIT/RUT
- [ ] Storage: Manejo de archivos (logos)
- [ ] Testing

**Día 7-8: Sistema de Permisos (8h)**
- [ ] Definir permisos granulares por módulo
- [ ] Middleware: `CheckPermission`
- [ ] Helper: `can('permission')` en Blade
- [ ] Seeder: Permisos por defecto
- [ ] API: Endpoint para listar permisos
- [ ] Testing de autorización

**Día 9-10: Auditoría y Logs (4h)**
- [ ] Configurar Spatie ActivityLog
- [ ] Eventos: Log automático en modelos críticos
- [ ] API: Endpoint para ver logs
- [ ] Filtros por usuario, fecha, acción
- [ ] Retention policy (30 días)

**Entregable:** API completa de usuarios, roles, permisos, configuración y auditoría.

---

#### 💻 **DEV #2 (Fullstack + DevOps) - 40 horas**

**📋 Tareas Principales:**

**Día 1-3: Jobs y Colas (12h)**
- [ ] Configurar Laravel Horizon
- [ ] Job: `SendEmailJob` (emails asíncronos)
- [ ] Job: `GenerateReportJob` (reportes pesados)
- [ ] Job: `BackupDatabaseJob` (backup automático)
- [ ] Queue: Configurar prioridades (high, default, low)
- [ ] Supervisor para procesar colas
- [ ] Monitoring de jobs fallidos

**Día 4-6: Sistema de Notificaciones (12h)**
- [ ] Migration: `notifications` table
- [ ] Notification: Email notification
- [ ] Notification: Database notification
- [ ] API: Endpoint para listar notificaciones
- [ ] Marcar como leídas
- [ ] Real-time con Laravel Echo (opcional)
- [ ] Frontend: Badge de notificaciones

**Día 7-8: Storage y Archivos (8h)**
- [ ] Configurar storage S3 o local
- [ ] Controller: `FileController` (upload, download, delete)
- [ ] Validaciones de tipo y tamaño
- [ ] Optimización de imágenes
- [ ] Thumbnails automáticos
- [ ] API documentada

**Día 9-10: Optimización y Performance (8h)**
- [ ] Configurar Redis cache
- [ ] Cache de queries frecuentes
- [ ] Laravel Octane setup (opcional)
- [ ] Optimización de N+1 queries
- [ ] Indexación de BD
- [ ] Load testing con Apache Bench

**Entregable:** Sistema de jobs, notificaciones, storage y performance optimizado.

---

#### 🎨 **DEV #3 (Frontend + UI/UX) - 40 horas**

**📋 Tareas Principales:**

**Día 1-4: Dashboard Principal (20h)**
- [ ] Componente: `DashboardComponent`
- [ ] Widgets configurables:
  - Ventas del día/mes
  - Stock bajo
  - Clientes nuevos
  - Gráficos de tendencias
- [ ] Drag & drop para reorganizar widgets
- [ ] Responsive design (mobile, tablet, desktop)
- [ ] Loading skeletons
- [ ] Animaciones suaves
- [ ] Service: `DashboardService` (consumo API)

**Día 5-7: Módulo de Usuarios (16h)**
- [ ] Componente: `UserListComponent`
- [ ] Tabla con PrimeNG DataTable:
  - Paginación
  - Sorting
  - Filtros
  - Búsqueda
- [ ] Componente: `UserFormComponent` (crear/editar)
- [ ] Validaciones frontend
- [ ] Modal de confirmación para eliminar
- [ ] Asignación de roles
- [ ] Service: `UserService`
- [ ] Testing de componentes

**Día 8-10: Configuración de Empresa (4h)**
- [ ] Componente: `CompanySettingsComponent`
- [ ] Formulario de datos de empresa
- [ ] Upload de logo con preview
- [ ] Configuración de impuestos
- [ ] Selección de moneda y zona horaria
- [ ] Validaciones y feedback visual
- [ ] Service: `CompanyService`

**Entregable:** Dashboard funcional, gestión de usuarios completa y configuración de empresa.

---

#### 🤖 **DEV #4 (IA + Automatización) - 40 horas**

**📋 Tareas Principales:**

**Día 1-3: Setup n8n Workflows (12h)**
- [ ] Workflow: Notificación de bienvenida (nuevo usuario)
- [ ] Workflow: Alert de stock bajo por email
- [ ] Workflow: Backup diario automático a Google Drive
- [ ] Workflow: Envío de facturas por WhatsApp (preparar)
- [ ] Integración con API de Laravel (webhooks)
- [ ] Testing de workflows

**Día 4-6: API de WhatsApp (12h)**
- [ ] Investigar: WhatsApp Business API o Twilio
- [ ] Setup de cuenta y credenciales
- [ ] Endpoint en Laravel: `/api/whatsapp/send`
- [ ] Templates de mensajes
- [ ] Job: `SendWhatsAppJob`
- [ ] n8n workflow integrado
- [ ] Testing

**Día 7-8: Preparación IA (8h)**
- [ ] Setup FastAPI proyecto
- [ ] Endpoint: `/api/ai/predict-demand` (preparado)
- [ ] Endpoint: `/api/ai/chatbot` (preparado)
- [ ] Conexión con Laravel API
- [ ] Documentación de endpoints
- [ ] Docker service para FastAPI

**Día 9-10: Chatbot Básico (8h)**
- [ ] Integrar OpenAI API o Claude
- [ ] Endpoint: Chat simple para consultas
- [ ] Context del negocio en prompts
- [ ] Rate limiting
- [ ] Frontend widget de chat (coordinar con Dev #3)

**Entregable:** Automatizaciones funcionando, WhatsApp integrado y chatbot básico.

---

### 📅 **SPRINT 2: Módulo de Inventario (Semana 5-6) - 80 horas totales**

---

#### 👨‍💻 **DEV #1 (Tech Lead + Backend) - 40 horas**

**📋 Tareas Principales:**

**Día 1-2: Migrations de Inventario (8h)**
- [ ] Migration: `categories` (nombre, descripción, parent_id, icon)
- [ ] Migration: `products` (nombre, SKU, precio, costo, descripción, imagen)
- [ ] Migration: `warehouses` (nombre, dirección, responsable)
- [ ] Migration: `stock` (product_id, warehouse_id, quantity, min_quantity)
- [ ] Migration: `stock_movements` (tipo, cantidad, fecha, usuario, referencia)
- [ ] Seeders: Categorías de ejemplo
- [ ] Seeders: Productos demo (50 productos)

**Día 3-5: API de Productos (16h)**
- [ ] Model: `Product` con relaciones (category, stock, movements)
- [ ] Controller: `ProductController` (CRUD completo)
- [ ] Request: Validaciones (nombre único, precio > 0, etc)
- [ ] Resource: `ProductResource`
- [ ] Service: `ProductService`
  - Crear producto y stock inicial
  - Actualizar con control de transacciones
  - Eliminar (soft delete)
  - Búsqueda avanzada (nombre, SKU, categoría)
- [ ] Filtros: Por categoría, precio, stock
- [ ] Paginación optimizada
- [ ] Testing completo

**Día 6-7: API de Stock (10h)**
- [ ] Controller: `StockController`
- [ ] Endpoints:
  - GET `/api/stock` (stock por almacén)
  - POST `/api/stock/adjust` (ajuste de inventario)
  - GET `/api/stock/movements` (historial Kardex)
  - GET `/api/stock/low` (productos con stock bajo)
- [ ] Service: `StockService` con control de transacciones
- [ ] Job: `CheckLowStockJob` (alerta automática)
- [ ] Event: `StockAdjusted` (para auditoría)
- [ ] Testing

**Día 8-10: Reportes de Inventario (6h)**
- [ ] API: Reporte de valorización de inventario
- [ ] API: Productos más vendidos (preparar)
- [ ] API: Kardex detallado por producto
- [ ] Export a Excel (Laravel Excel)
- [ ] Export a PDF (DomPDF)

**Entregable:** Backend completo del módulo de inventario con Kardex y reportes.

---

#### 💻 **DEV #2 (Fullstack + DevOps) - 40 horas**

**📋 Tareas Principales:**

**Día 1-3: Import/Export Masivo (14h)**
- [ ] Endpoint: POST `/api/products/import` (Excel)
- [ ] Job: `ImportProductsJob` (proceso asíncrono)
- [ ] Validaciones de datos en Excel
- [ ] Reporte de errores en import
- [ ] Endpoint: GET `/api/products/export` (Excel)
- [ ] Template Excel para importación
- [ ] Testing con archivos grandes (1000+ productos)
- [ ] Documentación de formato

**Día 4-5: Sistema de Códigos de Barras (10h)**
- [ ] Endpoint: Generar código de barras (EAN-13)
- [ ] Librería: milon/barcode o similar
- [ ] Impresión de etiquetas (PDF)
- [ ] Escaneo con cámara (investigar librería)
- [ ] Testing

**Día 6-8: Optimización de Búsqueda (12h)**
- [ ] Implementar Elasticsearch o Meilisearch (opcional)
- [ ] O: Optimizar búsqueda con PostgreSQL full-text
- [ ] Índices en BD
- [ ] Cache de búsquedas frecuentes
- [ ] Autocomplete API
- [ ] Testing de performance

**Día 9-10: Multi-almacén (4h)**
- [ ] Lógica para transferencias entre almacenes
- [ ] API: POST `/api/stock/transfer`
- [ ] Validaciones de stock disponible
- [ ] Registro en Kardex
- [ ] Testing

**Entregable:** Import/export masivo, códigos de barras y optimización de búsqueda.

---

#### 🎨 **DEV #3 (Frontend + UI/UX) - 40 horas**

**📋 Tareas Principales:**

**Día 1-3: Lista de Productos (14h)**
- [ ] Componente: `ProductListComponent`
- [ ] PrimeNG DataTable avanzado:
  - Virtual scrolling
  - Lazy loading
  - Multi-sort
  - Column filters
  - Export a Excel/PDF
- [ ] Cards view (alternativa a tabla)
- [ ] Filtros sidebar (categoría, precio, stock)
- [ ] Búsqueda en tiempo real
- [ ] Acciones rápidas (editar, eliminar, ver stock)
- [ ] Service: `ProductService`

**Día 4-6: Formulario de Producto (14h)**
- [ ] Componente: `ProductFormComponent`
- [ ] Formulario reactivo complejo:
  - Información básica
  - Precios (venta, costo, margen)
  - Categoría (select con búsqueda)
  - Stock inicial por almacén
  - Upload de imágenes (múltiples)
- [ ] Validaciones dinámicas
- [ ] Preview de imagen
- [ ] Cálculo automático de margen
- [ ] Generación de SKU automática
- [ ] UX: Stepper o tabs
- [ ] Testing

**Día 7-8: Vista de Stock y Kardex (8h)**
- [ ] Componente: `StockViewComponent`
- [ ] Tabla de stock por almacén
- [ ] Modal: Ajuste de inventario
- [ ] Componente: `KardexComponent`
- [ ] Timeline de movimientos
- [ ] Filtros por fecha
- [ ] Export del Kardex

**Día 9-10: Alertas y Dashboard de Inventario (4h)**
- [ ] Badge de productos con stock bajo
- [ ] Lista de alertas con acciones rápidas
- [ ] Gráficos: Productos más caros, stock total
- [ ] Widget: Valor total del inventario

**Entregable:** Frontend completo del módulo de inventario con UX profesional.

---

#### 🤖 **DEV #4 (IA + Automatización) - 40 horas**

**📋 Tareas Principales:**

**Día 1-3: Workflow de Alertas de Stock (12h)**
- [ ] n8n: Workflow que chequea stock bajo cada hora
- [ ] Envío de email con lista de productos
- [ ] Envío de WhatsApp a responsable de compras
- [ ] Dashboard de alertas en n8n
- [ ] Log de notificaciones enviadas
- [ ] Testing

**Día 4-6: IA - Predicción de Demanda (MVP) (14h)**
- [ ] FastAPI: Endpoint `/predict-demand`
- [ ] Modelo simple: Promedio móvil o regresión lineal
- [ ] Input: Historial de ventas (cuando esté disponible)
- [ ] Output: Predicción próximos 7/30 días
- [ ] Integración con Laravel API
- [ ] Testing con datos dummy

**Día 7-8: OCR para Facturas (10h)**
- [ ] Investigar: Tesseract OCR o Google Vision API
- [ ] FastAPI: Endpoint `/ocr/invoice`
- [ ] Upload de imagen de factura
- [ ] Extracción de datos: NIT, total, items
- [ ] Integración con Laravel
- [ ] Testing con facturas reales

**Día 9-10: Chatbot - Consultas de Inventario (4h)**
- [ ] Extender chatbot para consultas:
  - "¿Cuánto stock tengo de X?"
  - "¿Qué productos están bajos?"
  - "¿Cuál es el precio de X?"
- [ ] Integración con API de inventario
- [ ] Testing de prompts

**Entregable:** Automatizaciones de inventario, predicción de demanda y OCR básico.

---

### 📅 **SPRINT 3: Módulo de Ventas (Semana 7-8) - 80 horas totales**

---

#### 👨‍💻 **DEV #1 (Tech Lead + Backend) - 40 horas**

**📋 Tareas Principales:**

**Día 1-2: Migrations de Ventas (8h)**
- [ ] Migration: `customers` (nombre, email, teléfono, dirección, tipo)
- [ ] Migration: `sales` (customer_id, user_id, subtotal, tax, total, status)
- [ ] Migration: `sale_items` (sale_id, product_id, qty, price, discount)
- [ ] Migration: `invoices` (sale_id, número, fecha, XML, PDF)
- [ ] Migration: `payment_methods` (nombre, tipo, activo)
- [ ] Migration: `payments` (sale_id, method_id, amount, fecha)
- [ ] Seeders: Métodos de pago (Efectivo, Tarjeta, Transferencia)

**Día 3-6: API de Ventas (20h)**
- [ ] Model: `Sale` con relaciones (customer, items, payments, user)
- [ ] Controller: `SaleController`
- [ ] Service: `SaleService`
  - Crear venta con validación de stock
  - Calcular impuestos automáticamente
  - Descontar stock con transacciones
  - Registrar movimiento en Kardex
  - Crear invoice automática
- [ ] Endpoints:
  - POST `/api/sales` (crear venta)
  - GET `/api/sales` (listar con filtros)
  - GET `/api/sales/{id}` (detalle)
  - POST `/api/sales/{id}/void` (anular venta)
  - GET `/api/sales/today` (ventas del día)
  - GET `/api/sales/stats` (estadísticas)
- [ ] Request: Validaciones complejas
- [ ] Testing exhaustivo

**Día 7-8: Generación de Facturas PDF (8h)**
- [ ] Template: Vista de factura con DomPDF
- [ ] Datos: Empresa, cliente, items, totales
- [ ] Formato: Carta o Ticket (configurable)
- [ ] QR code con info de factura
- [ ] Almacenamiento en storage
- [ ] Endpoint: GET `/api/invoices/{id}/pdf`

**Día 9-10: API de Clientes (4h)**
- [ ] Controller: `CustomerController` (CRUD)
- [ ] Service: Validación de duplicados
- [ ] Filtros y búsqueda
- [ ] Historial de compras
- [ ] Testing

**Entregable:** Backend completo de ventas con facturación PDF.

---

#### 💻 **DEV #2 (Fullstack + DevOps) - 40 horas**

**📋 Tareas Principales:**

**Día 1-3: Jobs de Ventas (14h)**
- [ ] Job: `ProcessSaleJob` (crear venta asíncrona si es pesada)
- [ ] Job: `GenerateInvoiceJob` (generar PDF en background)
- [ ] Job: `SendInvoiceEmailJob` (enviar factura por email)
- [ ] Job: `UpdateStockJob` (actualizar stock post-venta)
- [ ] Event: `SaleCreated` (trigger para jobs)
- [ ] Testing de jobs
- [ ] Monitoring con Horizon

**Día 4-5: Sistema de Descuentos (10h)**
- [ ] Migration: `discounts` (tipo, valor, condiciones, vigencia)
- [ ] API: CRUD de descuentos
- [ ] Lógica: Aplicar descuentos a ventas
- [ ] Tipos: Porcentaje, monto fijo, 2x1
- [ ] Validaciones: Fechas, productos aplicables
- [ ] Testing

**Día 6-7: Reportes de Ventas (10h)**
- [ ] API: Ventas por período (diario, semanal, mensual)
- [ ] API: Ventas por vendedor
- [ ] API: Ventas por producto
- [ ] API: Ventas por cliente
- [ ] Gráficos: Datos para Chart.js
- [ ] Export Excel/PDF
- [ ] Testing

**Día 8-10: Integración con Pasarela de Pagos (6h)**
- [ ] Investigar: MercadoPago, PayU, Stripe
- [ ] Webhook para confirmación de pago
- [ ] Endpoint: POST `/api/payments/webhook`
- [ ] Actualizar estado de venta
- [ ] Testing con sandbox

**Entregable:** Jobs de ventas, descuentos, reportes y pasarela de pagos.

---

#### 🎨 **DEV #3 (Frontend + UI/UX) - 40 horas**

**📋 Tareas Principales:**

**Día 1-4: Punto de Venta (POS) (20h)**
- [ ] Componente: `PosComponent` (single page app)
- [ ] Layout: 2 columnas (productos | carrito)
- [ ] Lista de productos con búsqueda rápida
- [ ] Escaneo de código de barras
- [ ] Carrito reactivo:
  - Agregar/quitar productos
  - Editar cantidad
  - Aplicar descuento
  - Calcular totales en tiempo real
- [ ] Selección de cliente (búsqueda + crear rápido)
- [ ] Métodos de pago (múltiples)
- [ ] Shortcuts de teclado (F2 buscar, F3 pagar, etc)
- [ ] Impresión de ticket automática
- [ ] Responsive para tablet
- [ ] Service: `PosService`

**Día 5-6: Historial de Ventas (8h)**
- [ ] Componente: `SalesListComponent`
- [ ] Tabla con filtros avanzados:
  - Por fecha
  - Por cliente
  - Por vendedor
  - Por estado
- [ ] Detalle de venta en modal
- [ ] Opciones: Ver factura, reimprimir, anular
- [ ] Service: `SalesService`

**Día 7-8: Gestión de Clientes (8h)**
- [ ] Componente: `CustomerListComponent`
- [ ] CRUD de clientes
- [ ] Modal de creación rápida (desde POS)
- [ ] Historial de compras por cliente
- [ ] Service: `CustomerService`

**Día 9-10: Dashboard de Ventas (4h)**
- [ ] Widget: Ventas del día
- [ ] Widget: Ventas del mes vs mes anterior
- [ ] Gráfico: Tendencia de ventas (Chart.js)
- [ ] Top 5 productos más vendidos
- [ ] Top 5 clientes

**Entregable:** POS funcional, gestión de clientes y dashboard de ventas.

---

#### 🤖 **DEV #4 (IA + Automatización) - 40 horas**

**📋 Tareas Principales:**

**Día 1-2: Facturación Electrónica (DIAN Colombia) (10h)**
- [ ] Investigar SDK de DIAN o API
- [ ] Setup de certificados y credenciales
- [ ] Endpoint Laravel: POST `/api/invoices/electronic`
- [ ] Generar XML según normativa DIAN
- [ ] Firmar XML digitalmente
- [ ] Enviar a DIAN y obtener CUFE
- [ ] Job: `SendElectronicInvoiceJob`
- [ ] Testing con ambiente de pruebas DIAN

**Día 3-4: Workflow - Envío de Facturas (8h)**
- [ ] n8n: Workflow al crear venta
- [ ] Enviar factura PDF por email
- [ ] Enviar factura PDF por WhatsApp
- [ ] Mensaje personalizado
- [ ] Retry en caso de fallo
- [ ] Log de envíos

**Día 5-7: IA - Recomendación de Productos (12h)**
- [ ] FastAPI: Endpoint `/recommend-products`
- [ ] Algoritmo: Collaborative filtering o similar
- [ ] Input: Historial de compras del cliente
- [ ] Output: Top 5 productos recomendados
- [ ] Integración con Laravel
- [ ] Mostrar en POS al seleccionar cliente
- [ ] Testing

**Día 8-10: Análisis de Ventas con IA (10h)**
- [ ] FastAPI: Endpoint `/analyze-sales`
- [ ] Detección de tendencias
- [ ] Predicción de ventas próximo mes
- [ ] Identificación de productos estrella
- [ ] Dashboard con insights
- [ ] Testing

**Entregable:** Facturación electrónica, envío automático y recomendaciones con IA.

---

## 📋 **CHECKLIST COMPLETO POR SPRINT**

### ✅ **Sprint 0 - Setup (Semana 1-2)**
**Criterios de Aceptación:**
- [ ] Backend Laravel corriendo en Docker
- [ ] Frontend Angular corriendo localmente
- [ ] PostgreSQL y Redis funcionando
- [ ] CI/CD desplegando a staging
- [ ] Login funcional frontend-backend
- [ ] Tests básicos pasando
- [ ] Documentación del proyecto

---

### ✅ **Sprint 1 - Core (Semana 3-4)**
**Criterios de Aceptación:**
- [ ] CRUD de usuarios funcional
- [ ] CRUD de roles y permisos funcional
- [ ] Configuración de empresa funcional
- [ ] Dashboard principal con widgets
- [ ] Sistema de notificaciones activo
- [ ] Jobs procesando en background
- [ ] Logs de auditoría registrando
- [ ] Chatbot básico respondiendo
- [ ] Tests de integración pasando

---

### ✅ **Sprint 2 - Inventario (Semana 5-6)**
**Criterios de Aceptación:**
- [ ] CRUD de productos completo
- [ ] Control de stock funcionando
- [ ] Kardex registrando movimientos
- [ ] Alertas de stock bajo automáticas
- [ ] Import/Export Excel funcional
- [ ] Códigos de barras generándose
- [ ] Búsqueda rápida optimizada
- [ ] Reportes de inventario descargables
- [ ] Predicción de demanda (MVP)
- [ ] OCR para facturas (MVP)
- [ ] Tests end-to-end pasando

---

### ✅ **Sprint 3 - Ventas (Semana 7-8)**
**Criterios de Aceptación:**
- [ ] POS funcional y rápido
- [ ] Venta descontando stock correctamente
- [ ] Factura PDF generándose
- [ ] CRUD de clientes funcional
- [ ] Métodos de pago funcionando
- [ ] Descuentos aplicándose correctamente
- [ ] Reportes de ventas generándose
- [ ] Envío automático de facturas por email/WhatsApp
- [ ] Facturación electrónica (DIAN) funcional
- [ ] Recomendaciones de productos mostrándose
- [ ] Tests completos pasando

---

## 🎯 **Coordinación Entre Desarrolladores**

### **Dependencias Críticas:**

**Sprint 0:**
1. Dev #1 debe terminar Auth API → Dev #3 puede hacer login
2. Dev #2 debe configurar Docker → Todos pueden correr local
3. Dev #2 debe configurar CI/CD → Todos pueden deployar

**Sprint 1:**
1. Dev #1 debe terminar API de usuarios → Dev #3 puede hacer frontend
2. Dev #2 debe configurar notificaciones → Dev #4 puede enviar alertas
3. Dev #3 debe terminar dashboard → Todos ven progress

**Sprint 2:**
1. Dev #1 debe terminar API de productos → Dev #3 puede hacer frontend
2. Dev #1 debe terminar API de stock → Dev #4 puede hacer alertas
3. Dev #2 debe terminar import/export → Dev #3 puede integrarlo

**Sprint 3:**
1. Dev #1 debe terminar API de ventas → Dev #3 puede hacer POS
2. Dev #2 debe terminar jobs de venta → Dev #4 puede automatizar
3. Dev #3 debe terminar POS → Se puede hacer testing real

### **Reuniones Sugeridas:**

**Diarias (Daily Standup) - 15 min**
- ¿Qué hice ayer?
- ¿Qué haré hoy?
- ¿Tengo blockers?

**Semanal (Sprint Planning) - 1 hora**
- Review de tareas completadas
- Planning de próxima semana
- Ajustes de prioridades

**Bi-semanal (Sprint Review) - 1 hora**
- Demo de funcionalidades
- Feedback del equipo
- Retrospectiva

---

| Desarrollador | Sprint 0 | Sprint 1 | Sprint 2 | Total (6 semanas) |
|---------------|----------|----------|----------|-------------------|
| Dev #1 (Backend) | 40h | 40h | 40h | **120h** |
| Dev #2 (DevOps) | 40h | 40h | 40h | **120h** |
| Dev #3 (Frontend) | 40h | 40h | 40h | **120h** |
| Dev #4 (IA/Auto) | 10h | 40h | 40h | **90h** |
| **Total** | **130h** | **160h** | **160h** | **450h** |

**Nota:** Estas son horas de trabajo efectivo. Con planning, meetings y buffers, equivale a ~6 semanas calendario con equipo de 4 personas full-time.

---

## 🚀 Plan de Implementación con Este Stack

### **Semana 1-2: Setup Inicial**
```bash
# Backend
- ✅ Laravel 12 nuevo proyecto
- ✅ Configurar PostgreSQL + Redis
- ✅ Docker Compose (nginx, php-fpm, postgresql, redis)
- ✅ Laravel Sanctum para auth
- ✅ Migrations base (users, roles, permissions)

# Frontend
- ✅ Angular 18 nuevo proyecto
- ✅ Tailwind CSS + DaisyUI
- ✅ Estructura modular
- ✅ Auth service + Guards
- ✅ HTTP interceptors

# DevOps
- ✅ GitHub Actions CI/CD
- ✅ Testing automatizado
- ✅ Deploy en VPS staging
```

### **Semana 3-4: Core del ERP**
```bash
# Backend
- ✅ API de usuarios y roles
- ✅ API de configuración empresa
- ✅ Sistema de permisos (Spatie Permission)
- ✅ Logging y auditoría

# Frontend
- ✅ Dashboard principal
- ✅ Gestión de usuarios
- ✅ Configuración de empresa
- ✅ Sistema de notificaciones
```

### **Semana 5-8: Primer Módulo (Inventario)**
```bash
# Backend
- ✅ Migrations (products, categories, stock)
- ✅ Models y relaciones
- ✅ API RESTful completa
- ✅ Validaciones y business logic
- ✅ Jobs para actualización de stock

# Frontend
- ✅ Módulo de inventario lazy-loaded
- ✅ CRUD de productos
- ✅ Gestión de categorías
- ✅ Alertas de stock bajo
- ✅ Reportes de inventario
```

### **Semana 9-12: Segundo Módulo (Ventas)**
```bash
# Backend
- ✅ Migrations (sales, sale_items, invoices)
- ✅ API de ventas
- ✅ Cálculo de impuestos
- ✅ Generación de facturas PDF
- ✅ Integración con inventario

# Frontend
- ✅ Punto de venta (POS)
- ✅ Carrito de compras
- ✅ Selección de cliente
- ✅ Métodos de pago
- ✅ Impresión de factura
```

---

## 🔥 Comandos y Tools Esenciales

### **Laravel (Backend)**
```bash
# Crear proyecto
composer create-project laravel/laravel erp-backend

# Paquetes esenciales
composer require laravel/sanctum
composer require spatie/laravel-permission
composer require barryvdh/laravel-dompdf
composer require maatwebsite/excel

# Desarrollo
php artisan serve
php artisan migrate
php artisan db:seed
php artisan queue:work
php artisan telescope:install
```

### **Angular (Frontend)**
```bash
# Crear proyecto
ng new erp-frontend
cd erp-frontend

# Instalar Tailwind
npm install -D tailwindcss postcss autoprefixer
npx tailwindcss init

# Generar componentes
ng generate module features/inventory --routing
ng generate component features/inventory/product-list
ng generate service core/services/api

# Desarrollo
ng serve
ng build --configuration production
ng test
```

### **Docker**
```bash
# Iniciar todo
docker-compose up -d

# Ver logs
docker-compose logs -f

# Ejecutar comandos en contenedor
docker-compose exec php php artisan migrate
docker-compose exec php php artisan test
```

---

---

## 🎨 Arquitectura de Base de Datos

### **Tablas Core (Siempre presentes)**

```sql
-- Usuarios y autenticación
users
roles
permissions
user_roles
role_permissions

-- Configuración
companies
settings
currencies
tax_rates

-- Sistema
audit_logs
notifications
attachments
```

### **Tablas por Módulo (Se crean según necesidad)**

```sql
-- Inventario
products
categories
warehouses
stock_movements

-- Ventas
customers
sales
sale_items
invoices

-- Compras
suppliers
purchases
purchase_items

-- Finanzas
accounts
transactions
payments
```

---

## 🚀 Estrategia de Implementación

### **Fase 1: MVP (4-6 semanas)**
- ✅ Core (usuarios, auth, config)
- ✅ Módulo de Inventario básico
- ✅ Módulo de Ventas simple (sin facturación)
- ✅ Dashboard básico

### **Fase 2: Funcionalidad Completa (6-8 semanas)**
- ✅ Módulo de Clientes (CRM)
- ✅ Módulo de Compras
- ✅ Facturación electrónica
- ✅ Reportes avanzados

### **Fase 3: Módulos Avanzados (8-12 semanas)**
- ✅ Módulo de Finanzas
- ✅ Módulo de RRHH
- ✅ Módulo de Proyectos
- ✅ Integraciones (APIs externas)

### **Fase 4: Especialización (Continuo)**
- ✅ Módulos específicos por industria
- ✅ IA y automatizaciones
- ✅ App móvil
- ✅ Marketplace de plugins

---

## 🎯 Estrategia de Adaptabilidad

### **1. Sistema de Configuración por Industria**

Crea "templates" predefinidos:

```javascript
const industryTemplates = {
  retail: {
    modules: ['inventory', 'sales', 'customers', 'finances'],
    features: ['pos', 'barcode', 'loyalty'],
    workflows: ['quick-sale', 'inventory-alert']
  },
  restaurant: {
    modules: ['inventory', 'sales', 'rrhh'],
    features: ['tables', 'kitchen-display', 'delivery'],
    workflows: ['order-to-kitchen', 'split-bill']
  },
  services: {
    modules: ['projects', 'customers', 'finances', 'rrhh'],
    features: ['time-tracking', 'invoicing', 'quotes'],
    workflows: ['project-billing', 'client-onboarding']
  },
  manufacturing: {
    modules: ['inventory', 'production', 'purchases', 'sales'],
    features: ['bom', 'production-orders', 'quality-control'],
    workflows: ['production-flow', 'material-planning']
  }
}
```

### **2. Sistema de Campos Personalizables**

Permite que cada empresa agregue campos custom:

```javascript
{
  module: 'customers',
  customFields: [
    { name: 'birthday', type: 'date', required: false },
    { name: 'referredBy', type: 'string', required: false },
    { name: 'creditLimit', type: 'number', required: true }
  ]
}
```

### **3. Workflows Configurables**

Crea flujos adaptables:

```javascript
const workflows = {
  saleApproval: {
    enabled: true,
    steps: [
      { action: 'create', role: 'seller' },
      { action: 'approve', role: 'manager', condition: 'amount > 1000' },
      { action: 'invoice', role: 'accountant' }
    ]
  }
}
```

---

## 💡 Funcionalidades Diferenciadoras

### **1. IA Integrada** (Ventaja competitiva)
- Predicción de demanda
- Chatbot para clientes
- Análisis de sentimiento en reseñas
- Sugerencias de precios
- Detección de anomalías en ventas

### **2. Automatizaciones con n8n/MCP**
- Alertas automáticas (stock bajo, pagos pendientes)
- Sincronización con WhatsApp/Email
- Backup automático
- Generación de reportes periódicos
- Integración con bancos

### **3. Multi-tenancy**
- Una instalación sirve a múltiples empresas
- Base de datos compartida o separada
- Facturación por empresa/uso
- White-label opcional

---

## 📊 Modelo de Negocio

### **Opción 1: SaaS (Suscripción mensual)**
```
- Plan Básico: $29/mes (1 usuario, módulos básicos)
- Plan Profesional: $79/mes (5 usuarios, todos los módulos)
- Plan Enterprise: $199/mes (usuarios ilimitados, soporte premium)
```

### **Opción 2: Licencia perpetua + mantenimiento**
```
- Licencia única: $500-2000 (según módulos)
- Mantenimiento anual: 20% del costo de licencia
- Customizaciones: $80-150/hora
```

### **Opción 3: Freemium**
```
- Gratis: 1 usuario, módulos limitados
- Premium: $15/usuario/mes
- Enterprise: Precio personalizado
```

---

## ✅ Checklist de Desarrollo

### **Core del Sistema**
- [ ] Sistema de autenticación (JWT)
- [ ] Gestión de roles y permisos
- [ ] Configuración multi-empresa
- [ ] Sistema de notificaciones
- [ ] Logging y auditoría
- [ ] API RESTful documentada

### **Frontend Base**
- [ ] Dashboard responsivo
- [ ] Navegación modular
- [ ] Formularios dinámicos
- [ ] Tablas con filtros y búsqueda
- [ ] Sistema de themes
- [ ] Modo oscuro/claro

### **Módulo de Inventario**
- [ ] CRUD de productos
- [ ] Control de stock
- [ ] Alertas de stock bajo
- [ ] Reportes de inventario
- [ ] Importación/exportación Excel

### **Módulo de Ventas**
- [ ] Punto de venta
- [ ] Facturación
- [ ] Cotizaciones
- [ ] Historial de ventas
- [ ] Reportes de ventas

### **Módulo de Clientes**
- [ ] Base de datos de clientes
- [ ] Historial de compras
- [ ] Segmentación
- [ ] Comunicación integrada

---

## 🎯 Roadmap Actualizado con Laravel + Angular

### **Mes 1-2: Fundación Sólida**
**Objetivo:** Arquitectura base funcionando

**Backend (Laravel):**
- ✅ Setup completo con Docker
- ✅ Laravel Sanctum (auth API)
- ✅ Spatie Permission (roles y permisos)
- ✅ Migrations base (users, companies, settings)
- ✅ Seeders con datos de prueba
- ✅ API documentation con Scribe

**Frontend (Angular):**
- ✅ Estructura modular
- ✅ Tailwind CSS + DaisyUI
- ✅ Auth module (login, logout, guards)
- ✅ Dashboard base con routing
- ✅ HTTP interceptors para tokens
- ✅ Error handling global

**DevOps:**
- ✅ Docker Compose completo
- ✅ GitHub Actions (testing + lint)
- ✅ Deploy staging en VPS

**Tiempo estimado:** 6-8 semanas con equipo completo

---

### **Mes 3-4: MVP Funcional**
**Objetivo:** Módulos básicos operativos

**Módulo de Inventario:**
- ✅ Backend API completa (CRUD productos)
- ✅ Control de stock con transactions
- ✅ Categorías y subcategorías
- ✅ Alertas de stock mínimo (Jobs)
- ✅ Frontend Angular con tables y forms
- ✅ Importación/exportación Excel

**Módulo de Ventas Básico:**
- ✅ Backend API de ventas
- ✅ Cálculo de subtotales e impuestos
- ✅ Frontend POS simple
- ✅ Selección de productos
- ✅ Generación de factura PDF
- ✅ Historial de ventas

**Testing:**
- ✅ PHPUnit tests (backend)
- ✅ Jasmine/Karma tests (frontend)
- ✅ End-to-end con Cypress

**Tiempo estimado:** 6-8 semanas

---

### **Mes 5-6: Funcionalidades Avanzadas**
**Objetivo:** ERP completo y usable

**Módulo de Clientes (CRM):**
- ✅ Base de datos de clientes
- ✅ Historial de compras
- ✅ Campos personalizables (JSON)
- ✅ Segmentación de clientes
- ✅ Frontend con búsqueda y filtros

**Módulo de Compras:**
- ✅ Gestión de proveedores
- ✅ Órdenes de compra
- ✅ Recepción de mercancía
- ✅ Integración con inventario

**Facturación Electrónica:**
- ✅ Integración con DIAN (Colombia)
- ✅ Generación de XML
- ✅ Envío automático
- ✅ Almacenamiento de facturas

**Reportes Avanzados:**
- ✅ Dashboard con gráficos (Chart.js)
- ✅ Reportes descargables (PDF/Excel)
- ✅ Filtros por fecha y categoría

**Tiempo estimado:** 6-8 semanas

---

### **Mes 7-9: Automatización e IA**
**Objetivo:** Diferenciadores competitivos

**Módulo de Finanzas:**
- ✅ Cuentas por cobrar/pagar
- ✅ Flujo de caja
- ✅ Conciliación bancaria
- ✅ Exportación contable

**Automatizaciones con n8n:**
- ✅ Alertas por WhatsApp (stock bajo)
- ✅ Email automático de facturas
- ✅ Backup diario automático
- ✅ Reportes periódicos

**IA con Python/FastAPI:**
- ✅ Predicción de demanda
- ✅ Chatbot para clientes
- ✅ Análisis de sentimiento en reseñas
- ✅ Recomendación de productos
- ✅ Integración con Laravel API

**Tiempo estimado:** 8-10 semanas

---

### **Mes 10-12: Escalabilidad y Market-Ready**
**Objetivo:** Producto listo para venta

**Multi-tenancy:**
- ✅ Base de datos multi-empresa
- ✅ Subdominios por empresa
- ✅ Isolación de datos
- ✅ Facturación por empresa

**Módulos Adicionales:**
- ✅ RRHH básico (nómina, asistencia)
- ✅ Proyectos y tareas
- ✅ E-commerce (catálogo online)

**Marketplace de Plugins:**
- ✅ Sistema de plugins
- ✅ API pública documentada
- ✅ Webhooks para integraciones

**Performance y Optimización:**
- ✅ Laravel Octane para +performance
- ✅ Caching agresivo con Redis
- ✅ CDN para assets
- ✅ Load testing y optimización

**Marketing y Ventas:**
- ✅ Landing page profesional
- ✅ Demos en vivo
- ✅ Documentación completa
- ✅ Videos tutoriales

**Tiempo estimado:** 10-12 semanas

---

## � **Resumen de Carga de Trabajo**

| Desarrollador | Sprint 0 | Sprint 1 | Sprint 2 | Sprint 3 | Total (8 semanas) |
|---------------|----------|----------|----------|----------|-------------------|
| **Dev #1 (Backend)** | 40h | 40h | 40h | 40h | **160h** |
| **Dev #2 (DevOps)** | 40h | 40h | 40h | 40h | **160h** |
| **Dev #3 (Frontend)** | 40h | 40h | 40h | 40h | **160h** |
| **Dev #4 (IA/Auto)** | 10h | 40h | 40h | 40h | **130h** |
| **Total Equipo** | **130h** | **160h** | **160h** | **160h** | **610h** |

### **Traducido a Tiempo Real:**
- **Jornada:** 40h/semana por desarrollador (full-time)
- **Duración:** 8 semanas calendario
- **Resultado:** MVP funcional de ERP con Inventario y Ventas

### **Capacidad del Equipo:**
```
4 desarrolladores × 40h/semana × 8 semanas = 1,280 horas totales
Trabajo efectivo planificado: 610 horas (48%)
Buffer para imprevistos: 52%
```

---

## 🛠️ **Herramientas de Gestión Recomendadas**

### **📋 Project Management**

**Opción 1: Linear (Recomendado)**
```
✅ Sprints nativos
✅ Roadmaps visuales
✅ GitHub integration
✅ Velocidad del equipo
✅ Bloqueadores visibles
Precio: $8/usuario/mes
```

**Opción 2: Jira (Alternativa)**
```
✅ Industry standard
✅ Reporting avanzado
✅ Workflows customizables
⚠️ Más pesado
Precio: $7/usuario/mes
```

**Setup Sugerido:**
- **Epics:** Módulos (Inventario, Ventas, etc)
- **Stories:** Features específicas
- **Tasks:** Tareas individuales con estimación
- **Sprints:** 2 semanas cada uno
- **Labels:** frontend, backend, devops, ia

### **💬 Comunicación**

**Discord o Slack:**
```
Canales sugeridos:
- #general - Avisos generales
- #dev-backend - Dev #1 y #2
- #dev-frontend - Dev #3
- #dev-ia - Dev #4
- #blockers - Urgentes
- #demos - Screenshots/videos
- #random - Off-topic
```

### **📝 Documentación**

**Notion (Recomendado):**
```
Espacios:
- 📘 Wiki técnica
- 🗺️ Roadmap visual
- 📋 Meeting notes
- 🐛 Known issues
- 💡 Ideas/Backlog
Precio: Gratis para equipos pequeños
```

### **🔍 Code Review**

**GitHub Pull Requests:**
```
Reglas:
- Mínimo 1 approval antes de merge
- Dev #1 revisa backend
- Dev #3 revisa frontend
- Tests deben pasar
- No merge directo a main
```

### **⏱️ Time Tracking**

**Toggl Track o Clockify:**
```
Para medir:
- Tiempo real vs estimado
- Velocidad del sprint
- Identificar cuellos de botella
Precio: Gratis hasta 5 usuarios
```

---

## 🎯 **Próximos Pasos Inmediatos**

### **Semana 0 (Preparación):**

**1. Setup de Herramientas (4h)**
- [ ] Crear organización en GitHub
- [ ] Configurar Linear o Jira
- [ ] Setup Discord/Slack
- [ ] Crear workspace en Notion
- [ ] Invitar a todos los devs

**2. Kickoff Meeting (2h)**
- [ ] Presentar roadmap completo
- [ ] Asignar responsabilidades
- [ ] Definir horarios de trabajo
- [ ] Establecer daily standup
- [ ] Acordar convenciones (Git, código)

**3. Creación de Tareas en PM Tool (4h)**
- [ ] Crear Epic: Sprint 0 - Setup
- [ ] Crear todas las tareas del Sprint 0
- [ ] Asignar a cada desarrollador
- [ ] Definir dependencias
- [ ] Estimar story points

**4. Setup de Repositorios (2h)**
- [ ] Crear repo: `erp-backend` (Laravel)
- [ ] Crear repo: `erp-frontend` (Angular)
- [ ] Crear repo: `erp-ia` (Python/FastAPI)
- [ ] Branch strategy: main, develop, feature/*
- [ ] Templates de PR
- [ ] GitHub Actions básico

### **Día 1 del Sprint 0:**

**Reunión inicial (30 min):**
- Validar que todos tienen acceso a herramientas
- Confirmar que todos entienden sus tareas
- Resolver dudas técnicas
- Definir próximo daily standup

**Comenzar desarrollo:**
- Cada dev trabaja en sus tareas asignadas
- Commits frecuentes
- Comunicación activa en Discord/Slack
- Actualizar estado en Linear/Jira

---

## 📈 **Métricas de Éxito por Sprint**

### **Sprint 0:**
- ✅ 100% de infraestructura funcionando
- ✅ 0 errores en CI/CD
- ✅ Login funcional end-to-end
- ✅ Todos los devs pueden correr local

### **Sprint 1:**
- ✅ 5 APIs completadas y documentadas
- ✅ 3 módulos Angular funcionando
- ✅ 10+ tests pasando
- ✅ 2 automatizaciones activas

### **Sprint 2:**
- ✅ 100 productos en BD de prueba
- ✅ Stock moviéndose correctamente
- ✅ Import de 1000 productos < 30seg
- ✅ Alertas automáticas funcionando

### **Sprint 3:**
- ✅ Venta completa < 30 segundos
- ✅ Factura PDF generándose < 2seg
- ✅ 0 errores en transacciones de stock
- ✅ Facturación electrónica funcionando

---

## 💰 **Presupuesto de Herramientas (Mensual)**

| Herramienta | Costo Mensual | Necesidad |
|-------------|---------------|-----------|
| Linear/Jira | $32 (4 usuarios) | Esencial |
| GitHub Team | $16 (4 usuarios) | Esencial |
| DigitalOcean VPS | $24 (staging) | Esencial |
| Domain (.com) | $1 | Esencial |
| **Subtotal Esencial** | **$73/mes** | |
| Notion Pro | Gratis | Nice to have |
| Discord | Gratis | Nice to have |
| Toggl | Gratis | Nice to have |
| **Total con todo** | **$73/mes** | |

**Presupuesto para 3 meses (MVP):** ~$220 USD

---

## 🎊 **Hitos y Celebraciones**

### **🎯 Hito 1: "Hello World" (Fin Sprint 0)**
**Logro:** Login funcional end-to-end
**Celebración:** Pizza virtual, screenshot en LinkedIn

### **🎯 Hito 2: "CRUD Master" (Fin Sprint 1)**
**Logro:** Gestión completa de usuarios y configuración
**Celebración:** Demo a stakeholders, actualizar README con screenshots

### **🎯 Hito 3: "Inventory Boss" (Fin Sprint 2)**
**Logro:** 100 productos gestionándose en inventario
**Celebración:** Video demo, comenzar a mostrar a potenciales clientes

### **🎯 Hito 4: "💰 Cashflow" (Fin Sprint 3)**
**Logro:** Primera venta real completada con factura
**Celebración:** 🎉 ¡MVP COMPLETO! Video marketing, landing page live

---

## 🚀 Siguiente Paso

**Ahora tienes:**
- ✅ Stack tecnológico definido (Laravel + Angular + PostgreSQL)
- ✅ Distribución detallada de trabajo por desarrollador
- ✅ 3 sprints completamente planificados (8 semanas)
- ✅ Tareas específicas con estimaciones de tiempo
- ✅ Dependencias y coordinación entre devs
- ✅ Herramientas de gestión recomendadas
- ✅ Presupuesto calculado

**¿Qué necesitas ahora?**
1. **📐 Diagramas de arquitectura técnica** (Docker, BD, flujo de datos)
2. **💾 Schema completo de base de datos** (PostgreSQL migrations)
3. **📝 Boilerplate de proyecto Laravel** (estructura inicial)
4. **🎨 Setup de Angular con Tailwind** (estructura modular)
5. **🚀 Comenzar Sprint 0** (crear repos y empezar a codear)

---

*Documento de planificación detallada - ERP Modular para JJNA*  
*Versión: 2.0 - Distribuido por sprints y desarrolladores*  
*Última actualización: Noviembre 2025*

