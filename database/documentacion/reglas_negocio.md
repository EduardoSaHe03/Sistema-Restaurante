# Reglas de negocio iniciales

1. `users` es la identidad de acceso; `empleados` agrega datos laborales sin duplicar usuarios.
2. El acceso a pantallas se controla por `roles` y puede afinarse con `permisos`.
3. Cada producto tiene una estacion de preparacion obligatoria.
4. Una orden puede mezclar productos de cocina, barra, postres, cafeteria o entrega directa.
5. El estado general de `ordenes` no sustituye el estado individual de `orden_detalles`.
6. Cocina y barra consultan `orden_detalles` filtrando por `estacion_preparacion_id`.
7. Los productos agregados despues del primer envio usan `es_ampliacion = true` y `numero_envio` para no reenviar lo anterior.
8. Cancelaciones, descuentos y cortes deben dejar rastro en `movimientos_sistema` y/o `movimientos_caja`.
9. Los pagos pueden dividirse por metodo en `pago_detalles`; una orden solo debe cerrarse cuando `saldo_pendiente` llegue a cero.
10. Los tickets no reemplazan pagos; son el comprobante imprimible de una orden/pago.
11. Los productos agotados se manejan desactivando temporalmente `productos.disponible`.
12. Los respaldos deben registrar estado, ruta, tamano y usuario que los inicio.
