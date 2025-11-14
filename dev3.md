## Asignacion de tareas division de trabajo para culminacion de ERP exitoso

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