# Manual de Melichinkul

Melichinkul lleva la flota, los conductores, los mantenimientos, el kilometraje y el stock de repuestos. El menú izquierdo abre cada módulo. En el celular, el menú se abre con el botón de la esquina superior.

## Asistente

**Quién puede:** rol `administrator`

El asistente está en el menú, bajo el nombre Asistente. Sirve para dos cosas:

- Preguntar datos de la flota, los conductores, las alertas, los mantenimientos, el kilometraje, los repuestos o las compras. La respuesta sale de una consulta de solo lectura. No modifica la base.
- Preguntar cómo se usa una pantalla. La respuesta sale de este manual y solo describe las pantallas que el usuario puede abrir.

No guarda contraseñas ni lee sesiones. Si la pregunta es ambigua, conviene nombrar la patente, el conductor o el repuesto.

## Vehículos

**Quién puede:** permiso `vehicles.view`

En Vehículos se ve la flota: patente, marca, modelo, conductor actual y estado. Al abrir un móvil se ve su ficha, el historial, los documentos y las alertas de ese vehículo.

Para crear un móvil hace falta el permiso `vehicles.create`. Para editarlo, `vehicles.edit`. Para eliminarlo, `vehicles.delete`. La exportación está en `vehicles.export`.

El buscador de la barra superior encuentra un móvil por patente u otros datos visibles.

## Conductores y documentos

**Quién puede:** permiso `drivers.view`

En Conductores se ve el nombre, el RUT, el contacto y el estado de la licencia. La ficha muestra los vehículos asignados y los documentos cargados.

Los documentos se agregan en Editar conductor, con el permiso `drivers.edit`. Hay tres tipos:

- Carnet de identidad.
- Licencia de conducir vigente. Hay que indicar la nueva fecha de vencimiento.
- Otro documento, por ejemplo un certificado de antecedentes.

El carnet y la licencia aceptan una imagen o un PDF. Si el escaneo trae las dos caras juntas, basta con subir esa imagen. Si van separadas, se agrega el reverso. El reverso no es obligatorio. Cada cara se puede ver y descargar desde la ficha.

## Licencias y alertas

**Quién puede:** permiso `alerts.view`

La licencia se considera por vencer cuando faltan 60 días o menos. Si ya venció, la alerta es de licencia vencida. El aviso no se cierra a mano: se cierra al cargar la licencia vigente con un vencimiento a más de 60 días, o al actualizar esa fecha en la ficha del conductor. Si la fecha nueva sigue dentro de los 60 días, el aviso continúa.

El correo a los administradores y al conductor sale una vez al día, solo los días que corresponden:

- Entre 31 y 60 días: los lunes.
- Entre 16 y 30 días: lunes, miércoles y viernes.
- Con 15 días o menos, o ya vencida: todos los días.

En pantalla, el administrador que está conectado ve un aviso a las 09:35, a las 13:00 y a las 17:00, hora de Chile. El aviso es una ventana con una fila por conductor: en rojo las licencias vencidas y en amarillo las por vencer, con los días que faltan o los que lleva vencida. Puede aplazarlo de 1 a 7 días. Al cumplirse el plazo, si la licencia sigue por vencer o vencida, el aviso vuelve.

En Alertas, la fila de una licencia lleva a la ficha del conductor para subir el documento. No tiene botón de cerrar.

## Documentos de circulación

**Quién puede:** permiso `alerts.view`

El permiso de circulación, la revisión técnica, el SOAP y el análisis de gases siguen el mismo aviso que la licencia. Son los documentos que, vencidos, no dejan circular el móvil, sea camioneta, camión u otro tipo. El extintor, el seguro adicional y los certificados de grúa, carga o transporte no usan este aviso.

Se toma la fecha vigente de cada documento. Si hay más de un registro activo del mismo tipo, manda el que vence más tarde. La alerta aparece cuando faltan 60 días o menos. Si ya venció, queda como documento vencido. No se cierra a mano: se cierra al dejar ese documento con un vencimiento a más de 60 días. Si la fecha nueva sigue dentro de los 60 días, el aviso continúa.

El correo a los administradores y al conductor asignado al móvil sale una vez al día, solo los días que corresponden:

- Entre 31 y 60 días: los lunes.
- Entre 16 y 30 días: lunes, miércoles y viernes.
- Con 15 días o menos, o ya vencido: todos los días.

En pantalla, el administrador que está conectado ve un aviso a las 09:35, a las 13:00 y a las 17:00, hora de Chile. El aviso es una ventana con una fila por vehículo y sus documentos: en rojo los vencidos y en amarillo los por vencer, con los días que faltan o los que lleva vencido. Puede aplazarlo de 1 a 7 días. Al cumplirse el plazo, si el documento sigue por vencer o vencido, el aviso vuelve.

En Alertas, la fila lleva a editar ese documento. No tiene botón de cerrar. Un móvil inactivo deja de avisar.

## Mantenimientos

**Quién puede:** permiso `maintenances.view`

En Mantenimientos se programan y se revisan los trabajos de cada móvil. El calendario muestra las fechas. Un trabajo se crea con `maintenances.create` y se edita con `maintenances.edit`. La aprobación usa `maintenances.approve`.

Al crear un mantenimiento se indica el vehículo, el tipo (preventivo, correctivo o inspección), la prioridad (alta, media o baja), el mecánico responsable, el motivo del ingreso y la descripción de lo que hay que revisar. Se pueden adjuntar fotos y videos del problema. Al guardarlo se avisa por correo al mecánico y a los supervisores.

Los estados son: Recién ingresado (el mecánico lo ve como Pendiente), En reparación, Pendiente Repuestos, Pendiente de decisión, Terminado y Vehículo dado de baja.

En el detalle de un mantenimiento, quien tiene `maintenances.edit` puede sumar mecánicos de apoyo. Ellos también pueden anotar tareas en el mismo mantenimiento y reciben un aviso.

Las plantillas y el checklist se administran desde Plantillas y Checklist. Crear o cambiar una plantilla o un ítem del checklist usa `maintenances.create`.

## Tablero

**Quién puede:** permiso `maintenances.view`

El Tablero muestra cada vehículo con un dibujo según su tipo: furgón (Partner, Berlingo, Combo), camioneta (F150), camión con pluma (camiones y grúas) y minicargador. Se actualiza solo cada 30 segundos. Al hacer clic en un vehículo se abre su ficha; en el taller, el clic abre su mantenimiento.

Arriba está el Taller, con cuatro columnas: Recién ingresado, En reparación, Pendiente Repuestos y Pendiente de decisión. Si un vehículo tiene varios mantenimientos abiertos, se muestra en la columna del más avanzado. Abajo está En operación, agrupado por tipo.

Los colores son: rojo, fuera de servicio (en reparación, esperando repuestos, pendiente de decisión o con un documento de circulación vencido); amarillo, operativo con aviso (recién ingresado al taller, mantención del plan próxima o vencida, o documento de circulación por vencer); verde, operativo.

El administrador, el supervisor y el administrativo pueden arrastrar un vehículo en operación y soltarlo en el Taller. Se abre una ventana para pedir el mantenimiento: tipo, prioridad, fecha, mecánico responsable, motivo del ingreso, qué hay que revisar y fotos o videos. Al guardarlo, el vehículo pasa a Recién ingresado y se avisa al mecánico y a los supervisores. Un vehículo que ya tiene un mantenimiento abierto no se puede enviar de nuevo. El mecánico ve el tablero, pero no puede arrastrar. Por ahora los vehículos no se mueven entre columnas del taller: el estado se cambia desde el mantenimiento.

## Tareas pendientes

**Quién puede:** permiso `maintenances.pending_tasks`

Tareas pendientes lista los mantenimientos abiertos. El mecánico ve solo los suyos, como responsable o como apoyo. El administrador, el supervisor y el administrativo ven todos.

El orden es por prioridad (alta primero), luego por estado (primero los que están en reparación o esperando repuestos, luego los recién ingresados, y al final los pendientes de decisión) y luego por fecha programada, de la más antigua a la más nueva. Cada fila muestra el motivo del ingreso.

## Registrar trabajos

**Quién puede:** permiso `maintenances.record_work`

Registrar trabajos es la pantalla del mecánico. Solo la puede usar un mecánico asignado al mantenimiento, como responsable o como apoyo. Arriba está el estado. Se cambia con la lista y el botón Guardar.

Antes de anotar tareas conviene escribir el diagnóstico inicial: lo que se encontró al revisar el vehículo.

Cada tarea lleva una descripción, la hora inicial y la hora final, en formato de 24 horas (por ejemplo 08:30 y 14:45). Las horas trabajadas se calculan solas. La hora final debe ser posterior a la inicial. Las tareas quedan con fecha, hora y el nombre de quien las escribió, y no se editan ni se borran. Se listan en el orden en que se registraron.

En la misma pantalla se anota:

- Mano de obra externa: rectificado, especialista de la marca u otro trabajo hecho fuera del taller. Lleva la pieza o el trabajo, al menos una imagen y, si se conoce, el costo. Solo el administrador o el supervisor puede corregirla o borrarla.
- Repuestos de bodega: descuentan stock al cerrar el mantenimiento.
- Lo comprado para esta reparación: el producto, el proveedor, el número de documento, el precio, la cantidad y, si se tiene, el comprobante.

El mecánico no ve el costo de la mano de obra. El administrador y el supervisor sí lo ven.

## Hora hombre

**Quién puede:** rol `administrator`, rol `supervisor`

En la lista de Mantenimientos, el botón Hora hombre abre la pantalla que fija el valor de una hora de trabajo del taller. Cada tarea guarda el valor vigente al momento de anotarla. Un cambio solo afecta a las tareas nuevas. La mano de obra de un mantenimiento es la suma de las horas de cada tarea por su valor.

## Terminar y volver a abrir un mantenimiento

**Quién puede:** permiso `maintenances.record_work`

Para terminar un mantenimiento, el mecánico elige Terminado y debe ingresar el kilometraje actual del vehículo. Ese kilometraje no puede ser menor al último registrado ni superarlo en más de 50.000 km. Al guardar, se actualiza el kilometraje del vehículo y queda una lectura en su historial.

Si el vehículo tiene plan de mantención, al terminar aparecen los ítems del plan para marcar los que se hicieron, por ejemplo el cambio de aceite. Así el plan cuenta desde ese día y ese kilometraje.

Solo el administrador o el supervisor puede volver a abrir un mantenimiento terminado. Debe escribir por qué. Sigue siendo el mismo número de mantenimiento y lo marcado del plan se deshace.

## Pendiente de decisión

**Quién puede:** permiso `maintenances.record_work`, rol `administrator`, rol `supervisor`

Se usa cuando el diagnóstico ya está hecho y falta que la empresa decida si se repara el vehículo o se da de baja. Por ejemplo, hay que cambiar la caja de cambios y no está claro si conviene comprarla.

El mecánico lo marca en Registrar trabajos eligiendo Pendiente de decisión. El administrador o el supervisor lo hace desde el detalle del mantenimiento, en Dejar pendiente de decisión. Hay que escribir qué hay que decidir y por qué. El costo estimado de la reparación es opcional. Se avisa por correo y en la campana a los administradores y supervisores.

Mientras espera, el mecánico no puede cambiar el estado, pero puede seguir anotando tareas.

En el detalle del mantenimiento, el administrador o el supervisor decide:

- Reparar: elige si sigue como Pendiente Repuestos o En reparación. El mantenimiento sigue abierto.
- Dar de baja el vehículo: el vehículo queda dado de baja y el mantenimiento se cierra como Vehículo dado de baja, sin pedir kilometraje. No cuenta como mantenimiento terminado en los costos.

El pedido y la decisión quedan en las tareas con la etiqueta Decisión.

## Plan de mantención

**Quién puede:** permiso `vehicles.view`

El plan de mantención define cada cuánto toca un trabajo preventivo, por kilometraje, por meses o por ambos. Si tiene los dos, toca con lo que ocurra primero. Ver el plan usa `vehicles.view`. Crear o cambiar ítems, ajustar un vehículo o anotar algo hecho usa `vehicles.edit`.

En el menú Plan de mantención están los ítems generales, que aplican a toda la flota, por ejemplo cambio de aceite cada 10.000 km o 12 meses. Un ítem se puede desactivar sin borrarlo.

En la ficha de cada vehículo, la pestaña Plan de mantención muestra el estado de cada ítem: al día, próximo, vencido o sin registro. Ahí se puede:

- Cambiar el intervalo de un ítem general solo para ese vehículo, o desactivarlo para ese vehículo.
- Agregar ítems propios del vehículo, por ejemplo la grúa de un camión.
- Anotar que algo se hizo, con la fecha y el kilometraje, si se hizo fuera de un mantenimiento.

Un ítem pasa a próximo cuando faltan 1.000 km o menos, o 15 días o menos. Pasa a vencido cuando se cumple el kilometraje o la fecha. Si nunca se registró, queda sin registro y no avisa. Los vehículos dados de baja no se revisan.

Todos los días a las 09:30 se generan las alertas de mantención próxima y vencida. La vencida es crítica y se envía en el resumen por correo de alertas críticas. Desde la alerta se puede crear el mantenimiento preventivo con los datos ya cargados. La alerta se cierra al marcar el ítem como hecho.

## Kilometraje

**Quién puede:** permiso `mileage.view`

En Kilometraje se registran las lecturas, se revisa el historial y se ven los gráficos. Una lectura nueva usa `mileage.create`. Corregir una lectura usa `mileage.edit`. La importación masiva usa `mileage.import`.

## Repuestos, compras e inventario

**Quién puede:** permiso `spare_parts.view`

En Repuestos está el catálogo y el stock. Crear un repuesto usa `spare_parts.create`. Editarlo, `spare_parts.edit`. Ajustar el stock a mano usa `spare_parts.adjust_stock`.

Los proveedores están en Proveedores (`suppliers.view` para verlos, `suppliers.create` para crearlos). Las compras están en Compras (`purchases.view` para verlas y `purchases.create` para ingresarlas). Los movimientos de inventario están en Movimientos (`inventory.view_movements`).

Una alerta de stock bajo aparece en Alertas cuando el saldo llega al mínimo configurado en el repuesto.

## Reportes

**Quién puede:** permiso `reports.view`

En Reportes se descargan el estado de la flota y el resumen ejecutivo en PDF.

## Usuarios, roles y auditoría

**Quién puede:** permiso `users.manage`

En el menú de administración se administran los usuarios y, con `roles.manage`, los roles. Los roles son administrador, supervisor, administrativo, técnico y visor. El administrador tiene todos los permisos.

La auditoría de cambios usa `audit.view`. El registro de accesos está en la misma sección.
