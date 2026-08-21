# Sistema de Restaurante

Sistema integral para la operación y administración de un restaurante, desarrollado con Laravel y orientado a un entorno cliente-servidor en red local.

> Versión de portafolio sanitizada. No contiene información, credenciales, menú, precios, empleados, documentos, respaldos ni datos operativos reales de ningún restaurante.

## Funcionalidades principales

- Gestión de mesas y cuentas
- Toma de pedidos desde tablets para meseros
- Acceso de meseros mediante PIN
- Servicio rápido y órdenes para llevar
- Gestión de productos y categorías
- Notas y modificadores por producto
- Cocina y barra mediante pantallas KDS
- Estados de preparación en tiempo real
- Caja y cobro de órdenes
- Apertura y cierre de turno
- Corte de caja
- Gestión de métodos de pago
- Impresión y reimpresión de tickets
- Auditoría de impresión
- Gestión de inventario
- Control de insumos y existencias
- Recetas y consumo automático de inventario
- Compras y proveedores
- Conteos y movimientos de inventario
- Mermas
- Costos de productos y recetas
- Reportes de ventas
- Gestión de usuarios, roles y permisos
- Cambio de mesa
- Cambio de mesero
- Unión de cuentas
- Control de operaciones sensibles
- Respaldos del sistema
- Monitoreo del estado del sistema
- Comunicación en tiempo real
- PWA para dispositivos móviles y tablets
- Pruebas automatizadas de seguridad, inventario, caja y operación

## Tecnologías

- PHP
- Laravel
- MySQL
- Blade
- JavaScript
- HTML5
- CSS3
- Vite
- Laravel Reverb / WebSockets
- Composer
- NPM
- PHPUnit / Pest
- Git y GitHub

## Arquitectura

El proyecto utiliza la estructura estándar de Laravel:

- `app/` - lógica de aplicación, modelos, controladores y servicios
- `config/` - configuración
- `database/` - migraciones, factories y seeders genéricos
- `resources/` - vistas Blade, JavaScript y CSS
- `routes/` - rutas web, consola y broadcasting
- `public/` - recursos públicos
- `tests/` - pruebas automatizadas

## Áreas del sistema

### Administración
- Dashboard administrativo
- Gestión de usuarios y permisos
- Inventario
- Productos
- Proveedores
- Reportes
- Mesas
- Configuración

### Meseros
- Inicio de sesión mediante PIN
- Selección de mesas
- Captura de productos
- Notas y opciones
- Revisión de pedidos
- Servicio rápido

### Cocina y barra
- Recepción de órdenes
- Estados de preparación
- Visualización de notas
- Actualización en tiempo real

### Caja
- Cobro de órdenes
- Métodos de pago
- Impresión de tickets
- Apertura y cierre de caja
- Historial de operaciones

## Seguridad

El proyecto incorpora controles como:

- Autenticación y autorización
- Roles y permisos
- Protección CSRF
- Control de sesiones
- Validación de operaciones
- Protección de acciones sensibles
- Auditoría
- Idempotencia en operaciones críticas
- Validaciones de producción

## Configuración

Las credenciales reales no forman parte del repositorio.

El archivo `.env.example` sirve únicamente como referencia para configurar un entorno local.

## Nota de portafolio

Este repositorio fue preparado exclusivamente para demostrar arquitectura, desarrollo, funcionalidades y prácticas de ingeniería de software.

La versión pública fue sanitizada para excluir toda información operativa o identificable del restaurante original.

## Pruebas en la versión pública

El repositorio incluye pruebas automatizadas del sistema.

El flujo de integración continua de esta versión pública ejecuta únicamente las pruebas que no dependen de información, seeders, infraestructura ni scripts de despliegue excluidos durante el proceso de sanitización.

La suite interna completa también contempla escenarios de producción, instalación Windows, respaldos, simulaciones operativas y datos de inicialización que no forman parte del repositorio público.
