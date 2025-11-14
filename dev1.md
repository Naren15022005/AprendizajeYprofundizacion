## Asignacion de tareas division de trabajo para culminacion de ERP exitoso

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
