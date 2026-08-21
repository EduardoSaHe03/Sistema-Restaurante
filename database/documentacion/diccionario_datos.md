# Diccionario de datos - sistema restaurante

Este documento resume la primera base de datos funcional. Laravel conserva `users` y `roles` como tablas de autenticacion; las tablas nuevas agregan la operacion del restaurante.

## Seguridad y personal

- `roles`: perfiles principales del sistema: administrador, supervisor, cajero, mesero, cocina y barra.
- `permisos`: acciones autorizables por modulo.
- `role_permisos`: permisos asignados a cada rol.
- `empleados`: informacion laboral ligada a `users`.
- `accesos_sistema`: registro de inicios de sesion exitosos, fallidos o bloqueados.

## Configuracion y catalogo

- `configuracion_restaurante`: datos generales, moneda, impuesto, propina, folios y configuracion de impresoras.
- `estaciones_preparacion`: destinos operativos como `COCINA`, `BARRA`, `POSTRES`, `CAFETERIA` y `ENTREGA_DIRECTA`.
- `areas`: zonas fisicas del restaurante.
- `mesas`: mesas por area, estado, capacidad y mesero responsable.
- `categorias`: agrupadores del menu.
- `productos`: platillos y bebidas. Cada producto tiene `estacion_preparacion_id` para enrutarlo automaticamente.
- `modificadores`, `modificador_opciones`, `producto_modificadores`: personalizacion de productos.

## Ordenes

- `ordenes`: encabezado de la comanda, mesa, mesero, estado general y totales.
- `orden_detalles`: productos individuales de la orden. Esta tabla guarda estacion, estado, observaciones y tiempos por producto.
- `orden_detalle_modificadores`: opciones elegidas para cada producto enviado.
- `historial_estados_ordenes`: cambios de estado del encabezado.
- `historial_estados_productos`: cambios de estado por producto.

## Caja y tickets

- `metodos_pago`: efectivo, tarjeta, transferencia, pago mixto y cortesia.
- `cajas`: apertura y cierre por cajero/turno.
- `pagos`: pagos registrados contra ordenes.
- `pago_detalles`: metodos usados en un pago, permitiendo pagos mixtos.
- `tickets`: impresion, reimpresion y tickets de cancelacion.
- `movimientos_caja`: entradas, salidas, ventas, propinas, devoluciones y cortes.

## Operacion

- `notificaciones`: avisos para usuarios, por ejemplo productos listos o cuentas solicitadas.
- `movimientos_sistema`: auditoria general de acciones importantes.
- `dispositivos`: servidor, pantallas, tabletas y caja con ultimo estado conocido.
- `respaldos`: historial de respaldos manuales y automaticos.
