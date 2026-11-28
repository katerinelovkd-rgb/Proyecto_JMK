# EatFit — Correcciones del proyecto

## Cómo abrir el proyecto actualizado

1. Descomprime el archivo ZIP en una carpeta nueva y abre `Proyecto_JMK` en Visual Studio Code. Si ya tenías registros nuevos en tu instalación anterior, conserva una copia de su `database/database.sqlite` y cópiala a la carpeta `database` de esta versión antes de ejecutar las migraciones.
2. Abre una terminal en esa carpeta (donde está el archivo `artisan`).
3. Ejecuta:

    ```sh
    php artisan optimize:clear
    php artisan migrate
    php artisan serve
    ```

4. Ingresa al panel `/admin` con tu cuenta habitual. Se conserva la base de datos original.

No es necesario ejecutar `migrate:fresh`: ese comando eliminaría los registros existentes. El proyecto conserva las dependencias incluidas en el ZIP original.

## Cambios realizados

| Corrección | Implementación |
| --- | --- |
| Inventario | Se descuenta al registrar un pedido. Las ediciones ajustan las diferencias y la eliminación devuelve únicamente las unidades descontadas. Si no hay inventario suficiente, se cancela el guardado completo. |
| Productos | El precio debe ser un entero no negativo y el nombre no puede contener números. El precio unitario del pedido se obtiene automáticamente desde el catálogo y no se puede editar manualmente. |
| Estado del pedido | El nombre de un estado no puede contener números. El estado de cada pedido puede cambiarse desde un selector en el listado; el cambio se guarda automáticamente sin tocar el inventario ni los detalles. |
| Clientes | Se solicita un teléfono de 10 dígitos. Al registrar o editar un cliente se regresa al listado, con una notificación personalizada. Si coinciden el nombre, ambos apellidos y el teléfono de otro cliente, se rechaza el registro con el aviso «El cliente ya está registrado». |
| Pedidos | Todos los productos y cantidades se agregan, editan y consultan en Pedidos. El recurso independiente Detalle de pedidos se desactivó en el panel, pero se conserva su tabla y su relación. |
| Identificación única | El usuario del panel conserva su código `USR-...`. Para clientes, se utiliza el teléfono y una restricción única sobre la combinación de nombre, ambos apellidos y teléfono. Un teléfono por sí solo no es exclusivo. |
| Eliminación de productos | Se bloquea la eliminación individual o masiva de cualquier producto que tenga detalles de pedidos asociados. Un producto sin pedidos puede eliminarse con su inventario. |

## Consideraciones sobre registros anteriores

El inventario de los pedidos existentes no se modifica retroactivamente, porque la versión anterior del sistema no descontaba las cantidades y pueden existir registros con cantidades superiores a la existencia disponible. Al guardar de nuevo un pedido anterior, se valida y descuenta su cantidad completa; en adelante las ediciones solamente ajustan las diferencias. Al eliminar un pedido anterior sin guardar de nuevo, no se añaden al inventario cantidades que nunca se habían descontado.

Los clientes anteriores no pierden sus pedidos. Aparecen con «Sin teléfono» hasta que se complete su número al editarlos. Las migraciones comprueban si las columnas e índices ya existen, para recuperarse de intentos de migración incompletos. La migración de teléfono es independiente para que también se aplique cuando la migración de inventario ya se había ejecutado.

## Verificación rápida

1. Desde Productos, registra un artículo con precio `100`. Intenta guardar otro con precio `100.50`: debe rechazarse.
2. Crea en Inventarios una existencia de 15 unidades para el artículo.
3. Desde Pedidos, crea un pedido de 3 unidades. El inventario debe quedar en 12.
4. Edita el pedido y aumenta la cantidad a 5. Debe quedar en 10.
5. Intenta pedir 100 unidades: se debe mostrar una notificación de inventario insuficiente y conservar el stock de 10.
6. Intenta eliminar el producto mientras esté asociado al pedido: debe rechazarse.
7. Elimina el pedido y verifica que el inventario vuelva a 15.
8. Registra un cliente con nombre, apellidos y teléfono de 10 dígitos; comprueba que regreses al listado.
9. Intenta registrar los mismos cuatro datos: deberá mostrarse «El cliente ya está registrado» y no se debe guardar el duplicado. Con un nombre distinto o un teléfono distinto, el registro estará permitido.
10. Cambia el estado de un pedido desde el selector de la tabla de pedidos: debe actualizarse sin alterar las existencias.
11. Intenta registrar o editar un producto con el nombre «Café 2», o un estado con el nombre «11»: deben rechazarse. Se admiten nombres con letras acentuadas.

## Pruebas automatizadas

Se incluyen `tests/Feature/PedidoInventarioTest.php` y `tests/Feature/ClienteTelefonoTest.php`, con pruebas de inventario, precios, identificación de usuario, teléfono, duplicados, notificaciones y migraciones repetibles.

Para ejecutarlas:

```sh
php artisan test --filter=PedidoInventarioTest
php artisan test --filter=ClienteTelefonoTest
```

Las pruebas usan SQLite en memoria y no deben ejecutarse con una configuración de pruebas que apunte a la base de datos real. Se recomienda ejecutarlas antes de entregar el proyecto.

Nota: el entorno donde se realizaron las correcciones no contaba con PHP, por lo que la ejecución de estas pruebas debe realizarse en tu computadora.
