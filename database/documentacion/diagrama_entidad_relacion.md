# Diagrama entidad-relacion resumido

```mermaid
erDiagram
    roles ||--o{ users : asigna
    roles }o--o{ permisos : autoriza
    users ||--|| empleados : perfil
    areas ||--o{ mesas : contiene
    users ||--o{ mesas : atiende
    estaciones_preparacion ||--o{ categorias : predetermina
    categorias ||--o{ productos : agrupa
    estaciones_preparacion ||--o{ productos : enruta
    productos }o--o{ modificadores : permite
    modificadores ||--o{ modificador_opciones : define
    mesas ||--o{ ordenes : recibe
    users ||--o{ ordenes : toma
    ordenes ||--o{ orden_detalles : contiene
    productos ||--o{ orden_detalles : vende
    estaciones_preparacion ||--o{ orden_detalles : prepara
    orden_detalles ||--o{ orden_detalle_modificadores : personaliza
    ordenes ||--o{ pagos : cobra
    cajas ||--o{ pagos : registra
    pagos ||--o{ pago_detalles : divide
    metodos_pago ||--o{ pago_detalles : usa
    ordenes ||--o{ tickets : imprime
    cajas ||--o{ movimientos_caja : registra
    users ||--o{ notificaciones : recibe
```
