# Conceptos clave de programación, metodologías y DevOps (guía práctica para el ERP)

Este documento resume, en lenguaje claro, los conceptos más usados en desarrollo de software moderno. Está orientado al proyecto ERP Modular de este repositorio, pero sirve como guía general.

- Público: todo el equipo (Backend, Frontend, DevOps, IA/Automatización)

---

## 1) Metodologías ágiles

### Scrum (qué es)
Marco de trabajo para entregar valor en ciclos cortos y predecibles.
- Roles: Product Owner (prioriza), Scrum Master (facilita), Equipo (desarrolla)
- Artefactos: Product Backlog, Sprint Backlog, Incremento
- Eventos: Sprint Planning, Daily, Sprint Review, Sprint Retrospective

### Sprint
Periodo de tiempo fijo (1-4 semanas; típicamente 2) con un objetivo claro.
- Entrada: Sprint Goal + Sprint Backlog priorizado
- Salida: Incremento funcionando (software usable)
- Reglas: No se cambian los objetivos durante el sprint salvo casos críticos

### Historia de usuario (User Story)
Formato para capturar necesidades desde el usuario:
- “Como [rol], quiero [acción], para [beneficio].”
- Criterios de aceptación: condiciones medibles para darla por terminada
- Definition of Ready (DoR): está lista para empezar (clara, estimable, con dependencias resueltas)
- Definition of Done (DoD): cumple criterios, pasó tests, código en main, deploy OK y documentado

### Épica / Tarea / Subtarea / Bug
- Épica: iniciativa grande que agrupa historias (ej.: “Módulo de Ventas”)
- Historia: necesidad del usuario con valor concreto (ej.: “Como cajero…”) 
- Tarea: trabajo técnico para completar la historia (backend, frontend, devops)
- Subtarea: paso pequeño dentro de una tarea
- Bug: error que rompe una funcionalidad existente

### Kanban vs Scrum (rápido)
- Scrum: sprints fijos, compromiso por iteración
- Kanban: flujo continuo, límite de trabajo en progreso (WIP)

### Métricas ágiles
- Velocidad: puntos de historia completados por sprint (sirve para planificar)
- Burndown: gráfico del trabajo pendiente día a día
- Lead time/Cycle time: tiempo desde idea hasta producción / desde inicio hasta entrega

---

## 2) Jira (estructura práctica para este ERP)

Tipos y jerarquía recomendada:
- Épica → Historia → Tarea → Subtarea → Bug
- Estimación: Story Points para historias; horas para tareas/subtareas
- Flujo de estados típico: To Do → In Progress → In Review → Testing → Done

Campos útiles:
- Prioridad (Must/Should/Could/Won’t)
- Enlace a diseño (Figma), PR, documento técnico
- Dependencias (bloquea/está bloqueado por)

Ejemplos de épicas por sprint del ERP:
- Sprint 0: Setup DevOps y base del proyecto
- Sprint 1: Core (Auth, Usuarios/Roles, Dashboard)
- Sprint 2: Inventario (Productos, Stock, Kardex, Import/Export)
- Sprint 3: Ventas (POS, Facturación, Reportes)

---

## 3) DevOps (cultura + prácticas + herramientas)

Definición: colaboración entre desarrollo y operaciones para entregar software de forma rápida, confiable y segura.

Pilares:
- CI (Integración Continua): cada cambio se construye y se prueba automáticamente
- CD (Entrega/Despliegue Continuo): cambios pasan a entornos automáticamente si los tests aprueban
- IaC (Infraestructura como Código): servidores y configs versionados (Docker, Terraform)
- Observabilidad: logs, métricas y trazas para entender el sistema en producción

Prácticas clave para el ERP:
- Entornos: Dev / Staging / Prod (idénticos con Docker)
- Pipelines: build → test → security scan → package → deploy
- Monitoreo: errores (Sentry), rendimiento (APM), colas (Horizon)
- Seguridad: secretos en “secrets” del repositorio; HTTPS obligatorio

---

## 4) Git y versionado

Conceptos clave:
- Commit: unidad de cambio con mensaje claro
- Branch: línea de trabajo aislada (feature/, fix/, chore/)
- Pull Request (PR): propuesta de cambio para revisión
- Merge vs Rebase: unir ramas preservando historial vs reescribirlo
- Tag/Releases: marcar versiones (v1.2.3)

Estrategias comunes:
- GitFlow: main, develop, feature, release, hotfix
- Trunk-based: main estable + feature flags

Buenas prácticas:
- Commits pequeños y atómicos; “Conventional Commits”
- PRs cortos con descripción, screenshots y checklists
- Resolver conflictos localmente y con tests verdes

---

## 5) Arquitectura y patrones

- Monolito: una sola aplicación (simple, menos despliegues)
- Monolito Modular: módulos internos bien delimitados (ideal para MVP del ERP)
- Microservicios: servicios pequeños y autónomos (más complejidad operativa)

Patrones y principios:
- MVC (Models, Views, Controllers)
- REST y Webhooks/Event-Driven
- SOLID, DRY, KISS, YAGNI
- DDD (Domain-Driven Design) y Clean Architecture (capas con dependencias claras)

Principios para escalar bien:
- Modularidad: separar dominios (Inventario, Ventas, CRM) con límites claros y contratos estables.
- Bounded Contexts (DDD): que cada módulo hable su lenguaje y no filtre detalles internos.
- Estabilidad de contratos: APIs y eventos versionados; evita romper clientes.
- Feature Flags: activar/desactivar funcionalidades sin redeploy.
- Backward compatibility: despliegues que no rompan datos ni consumidores antiguos.

---

## 6) APIs y Web

- HTTP: protocolo de la web (métodos GET/POST/PUT/PATCH/DELETE)
- REST: recursos con endpoints claros y stateless
- Status codes: 200 OK, 201 Created, 400 Bad Request, 401 Unauthorized, 403 Forbidden, 404 Not Found, 422 Unprocessable, 500 Server Error
- Idempotencia: misma operación produce el mismo resultado (importante en PUT/DELETE)
- Autenticación/Autorización: JWT, OAuth2, 2FA
- CORS: control de orígenes para el frontend
- Paginación y filtros: evitar respuestas gigantes; usar parámetros estándar
- Documentación: OpenAPI/Swagger como contrato de la API

Estrategias de evolución:
- Versionado: /api/v1 vs /api/v2; o versionado por encabezados.
- Deprecación planificada: comunicar fechas y migraciones.
- Rate limiting y cuotas por tenant para proteger el sistema.
- Idempotency keys para operaciones sensibles (pagos, facturación).

---

## 7) Bases de datos

- Relacionales (PostgreSQL): tablas, relaciones, ACID
- NoSQL (Mongo/Redis): documentos, clave-valor, colas/cache
- ACID: Atomicidad, Consistencia, Aislamiento, Durabilidad
- Transacciones: todas las operaciones se confirman o ninguna
- Índices: aceleran consultas (trade-off: más escritura)
- Normalización: evitar duplicidad; desnormalizar estratégicamente para lecturas
- ORM y Migrations: modelos y cambios versionados (Eloquent)
- JSONB (PostgreSQL): campos flexibles para personalización por tenant

Multi-tenant a escala:
- Por esquema: un schema por empresa (aislamiento fuerte, mantenimiento más complejo).
- Por columna: tenant_id en cada tabla (simple, requiere buen scoping).
- Por base de datos: DB por empresa (máximo aislamiento, más costos de operación).
- Particionamiento: por rango/fecha/tenant para tablas muy grandes (ventas, movimientos).
- Estrategia de migraciones: migrar por lote y con ventanas de mantenimiento.

---

## 8) Testing y calidad

Tipos de pruebas:
- Unitarias: una función/clase aislada
- Integración: interacción entre componentes (API + DB)
- E2E: flujo completo desde la UI hasta la base de datos
- Contract/API: garantizar que el contrato no cambia (OpenAPI)

Prácticas:
- TDD cuando aporte claridad; si no, al menos cubrir casos críticos
- Mocks/Stubs: aislar dependencias lentas (red, disco)
- Cobertura: métrica orientativa, no objetivo absoluto (>70% como guía)
- Linting/Format: ESLint/Prettier, PHP-CS-Fixer
- Code Review: checklist de seguridad, rendimiento y claridad

Calidad a escala:
- Contratos de API con tests de compatibilidad (pruebas de snapshot OpenAPI).
- Pruebas de performance (k6/Gatling) con escenarios realistas.
- Tests de migraciones de base de datos (rollback/rollback seguro).
- Matriz de navegadores/dispositivos para UI crítica (POS).
- Sonar/quality gates: fallar el pipeline si baja la calidad.

---

## 9) Seguridad (resumen OWASP)

- Control de acceso roto: validar permisos en backend siempre
- Autenticación rota: políticas de contraseñas, 2FA, bloqueo por intentos
- Inyección (SQL/NoSQL): usar ORM y queries parametrizadas
- XSS: sanear entradas y escapar salidas
- CSRF: tokens anti-CSRF en formularios
- Exposición de datos sensibles: cifrar en tránsito (HTTPS) y en reposo (claves)
- Gestión de secretos: nunca en el repo; usar variables de entorno/secret manager
- Dependencias: revisar CVEs (npm audit/composer audit)

Seguridad avanzada para producción:
- Principio de mínimo privilegio: roles/permiso granulares y claves rotadas.
- Secret management: Vault/Parameter Store, nunca en plaintext.
- Escaneo SAST/DAST: análisis estático y dinámico en CI.
- Seguridad de contenedores: imágenes mínimas, escaneo de vulnerabilidades.
- Auditoría y trazabilidad: logs inmutables y retención acorde a compliance.
- Cumplimiento (compliance): GDPR/LGPD/PCI si procesa pagos o datos personales.

---

## 10) Rendimiento y escalabilidad

- Caché: Redis para respuestas frecuentes y sesiones
- CDN: servir assets estáticos más cerca del usuario
- Colas/Workers: procesar en background (envío de emails, facturación)
- Paginación/Batching: evitar cargas masivas
- Escalado horizontal vs vertical: más instancias vs máquinas más grandes
- Medición antes de optimizar: APM, perfiles de consultas, Lighthouse en frontend

Resiliencia y disponibilidad:
- Circuit Breaker y Retry con backoff para llamadas externas.
- Timeout y bulkheads para evitar efectos dominó.
- Colas y procesos idempotentes para reintentos seguros.
- Blue/Green y Canary releases para desplegar sin downtime.
- Auto-escalado: métricas que disparen más réplicas cuando sube la carga.

---

## 11) Frontend (Angular + Tailwind)

- SPA: aplicación de una sola página con rutas de cliente
- SSR/SSG: renderizado en servidor/estático para SEO y velocidad
- Componentes: UI modular y reutilizable
- Estado: servicios, RxJS; considerar NgRx para dominios complejos
- PWA: offline con Service Workers e IndexedDB (POS)
- Accesibilidad (A11y): etiquetas, contraste, teclado

Escala en Frontend:
- Design System: componentes compartidos y versionados.
- Monorepo o Nx: gestionar libs compartidas entre módulos.
- Lazy loading por módulo (Inventory, Sales) y prefetch inteligente.
- Error boundaries y logging de UI.
- i18n a gran escala: extracción/gestión de traducciones y revisión.

---

## 12) Backend (Laravel)

- Controladores/Servicios/Repositorios: separar responsabilidades
- Jobs/Queues: trabajos asíncronos (Horizon para monitoreo)
- Eventos/Listeners: desacoplar reacciones a acciones de negocio
- Policies/Middlewares: autorización y cross-cutting concerns
- Seeds/Factories: datos de prueba consistentes

Robustez en backend:
- Validaciones a nivel DTO/FormRequest y a nivel dominio.
- Jobs idempotentes con deduplicación.
- Eventos de dominio y outbox pattern para publicar de manera confiable.
- Módulos como paquetes internos (composer path repos) para mayor aislamiento.
- Estrategias anti N+1 y caché por consulta y por vista.

---

## 13) Infra y Cloud

- Contenedores: Docker para ambientes reproducibles
- Orquestación: Docker Compose (MVP), luego Kubernetes si escala
- IaC: Terraform/Ansible para describir infraestructura
- Monitoreo: logs estructurados, métricas, alertas (Prometheus/Grafana/Sentry)
- Backups y DRP: copias programadas y plan de recuperación

Estrategias de despliegue:
- Blue/Green, Canary y Rolling updates.
- Infra reproducible (Terraform) y configuración declarativa (Ansible).
- Observabilidad 3 pilares: logs, métricas, trazas (OpenTelemetry).
- Gestión de costos: etiquetar recursos por tenant/módulo/ambiente.
- Política de retención y archivado de datos fríos.

---

## 14) Analítica y métricas de servicio

- SLI: indicador de nivel de servicio (p. ej., latencia P95)
- SLO: objetivo (p. ej., P95 < 200ms)
- SLA: acuerdo con el cliente (p. ej., 99.5% uptime)
- KPIs de negocio: ventas/día, ticket promedio, rotación de stock

Producto a escala:
- Feature adoption: qué funciones usan los clientes por segmento.
- Embudos (funnels) de onboarding y conversión.
- Cohortes: retención por grupo de alta.
- Alertas de negocio: caída de ventas, rotación, inventario crítico.

---

## 15) Glosario rápido (A–Z)

- ACID: propiedades de transacciones en BD relacional
- APM: Application Performance Monitoring
- API: interfaz para que dos sistemas hablen
- Backend/Frontend: servidor/cliente (navegador)
- CI/CD: automatización de integración y despliegue
- Clean Architecture: arquitectura en capas con dependencias hacia adentro
- DDD: diseño guiado por el dominio
- DevOps: cultura de colaboración dev + ops con automatización
- DoD/DoR: definición de Hecho/Preparado
- Epic/Story/Task: jerarquía de trabajo en Jira
- Git: sistema de control de versiones distribuido
- IaC: infraestructura como código
- JWT: token firmado para autenticar peticiones
- Kanban/Scrum: marcos de trabajo ágiles
- KPI: indicador clave de negocio
- Microservicio/Monolito: estilos de arquitectura
- PWA: app web progresiva con capacidades nativas
- Queue (cola): procesamiento asíncrono
- REST: estilo de arquitectura para APIs HTTP
- SLA/SLO/SLI: métricas y acuerdos de servicio
- SOLID/DRY/KISS/YAGNI: principios de diseño y simplicidad
- Webhook: notificación HTTP saliente ante un evento

Conceptos adicionales clave:
- Bounded Context: límite de un modelo de dominio en DDD.
- Canary Release: despliegue gradual a un porcentaje pequeño de usuarios.
- Circuit Breaker: corta llamadas a servicios con fallos recurrentes.
- Data Lake vs Data Warehouse: almacenamiento crudo vs modelado para BI.
- Event Sourcing: estado derivado de eventos (avanzado, usar con cuidado).
- Feature Flag: interruptor de funciones en runtime.
- Idempotency Key: clave para evitar operaciones duplicadas.
- Observabilidad: capacidad de inferir estado interno con señales (logs/métricas/trazas).
- Outbox Pattern: publicar eventos confiables desde la BD.
- Rate Limiting: limitar peticiones por usuario/tenant/IP.
- SLA/Error Budget: margen de error permitido para innovar.

---


