// ============================================================
// CHANGELOG DEL SISTEMA
// Copilot actualiza este archivo automáticamente al hacer cambios.
// Formato: { fecha: 'YYYY-MM-DD', titulo: '...', items: ['...'] }
// El más reciente va PRIMERO.
// ============================================================

export const changelog = [
  {
    fecha: '2026-12-31',
    titulo: 'Producción — Kilos cosechados según lo recepcionado',
    items: [
      '"Traer desde guías" ahora trae los kilos recepcionados en el packing, no los despachados, que son solo teóricos.',
      'Si un cuartel no tiene datos en las guías, se conserva lo que ya estaba escrito.',
      'El Análisis por Centro de Costo y la comparación de cuarteles también calculan los kilos y kilos por hectárea con lo recepcionado.',
    ]
  },
  {
    fecha: '2026-12-31',
    titulo: 'Salidas — Replicar tarjetas de consumo',
    items: [
      'Puedes duplicar una tarjeta para registrar otra salida del mismo producto.',
      'La tarjeta replicada conserva los datos ya ingresados, pero deja vacíos la cantidad y los centros de costo.',
      'Cada tarjeta muestra cuánto hay disponible, cuánto se ha asignado y cuánto queda del producto.',
      'Antes de guardar se avisa si las tarjetas suman más que el disponible o si alguna quedó sin cantidad o centro de costo.',
    ]
  },
  {
    fecha: '2026-12-27',
    titulo: 'Utilidad / Pérdida — Sucursal, remuneraciones y ajustes',
    items: [
      'Nuevo selector de sucursal: muestra ingresos, costos, administración y superficie de cada una.',
      'Las remuneraciones (tarjas, bonos y horas extra) ahora se incluyen en los costos.',
      'Los abonos y descuentos ya no modifican el resultado, porque son solo movimientos de dinero.',
    ]
  },
  {
    fecha: '2026-12-27',
    titulo: 'Utilidad / Pérdida — Combustible incluido en los costos',
    items: [
      'Los consumos registrados en el módulo de combustible ahora se suman a los costos de sus cuarteles. Antes quedaban fuera.',
    ]
  },
  {
    fecha: '2026-12-27',
    titulo: 'Producción — Kilos por cuartel en el Ingreso Rápido',
    items: [
      'En Ingreso Rápido de Producción puedes filtrar por sucursal para ver e ingresar solo sus cuarteles.',
      'Los kilos cosechados y exportados se ingresan ahora por cuartel, lo que permite saber a qué sucursal pertenecen. El total de cada variedad se calcula solo.',
      'Puedes repartir un total por hectáreas o traer los kilos desde las guías de despacho, y revisarlos antes de guardar.',
      'Los registros que ya estaban cargados se repartieron entre sus cuarteles según las hectáreas, sin cambiar los totales.',
      'No se puede eliminar ni cambiar la variedad de un cuartel que ya tiene kilos registrados.',
      'Solo se pueden editar o eliminar resúmenes de tu equipo y de la temporada activa, y no si está bloqueada.',
    ]
  },
  {
    fecha: '2026-12-27',
    titulo: 'Estimaciones — Nombres separados por temporada',
    items: [
      'La lista de nombres de estimación ahora muestra solo los de la temporada activa, en Estimaciones y en Análisis de Producción.',
      'Puedes usar el mismo nombre en temporadas distintas. Los nombres que tenían datos en dos temporadas quedaron separados, sin perder kilos.',
      'Solo se pueden editar o eliminar estimaciones de tu equipo y de la temporada activa.',
    ]
  },
  {
    fecha: '2026-12-27',
    titulo: 'Dashboard de Salidas — Resumen Detallado por Nivel 2',
    items: [
      'El título de la tabla Resumen Detallado por Nivel 2 ahora indica que sus montos vienen de los consumos y las remuneraciones.',
      'En la vista por Categoría, los gastos generales (gral.) ahora se suman a su categoría: por ejemplo, gral. mano de obra queda dentro de Mano de obra.',
    ]
  },
  {
    fecha: '2026-12-21',
    titulo: 'Salidas y Remuneraciones — Reparto corregido entre centros de costo',
    items: [
      'Cuando una salida, tarja, bono u hora extra se reparte entre centros de costo sin superficie (como administraciones o personales), el monto ahora se divide en partes iguales. Antes se repetía completo en cada uno y se contaba de más.',
      'El reparto entre cuarteles con superficie no cambia: sigue siendo proporcional a las hectáreas.',
      'La Matriz de Consumo tiene una fila de control que confirma que la suma de las columnas coincide con el total de las salidas.',
      'Los dashboards de salidas, por hectárea y resultados usan la misma regla, por lo que algunas cifras de salidas repartidas entre administraciones o personales bajan a su valor real.',
    ]
  },
  {
    fecha: '2026-12-21',
    titulo: 'Centros de Costo — No se pueden mezclar categorías en un mismo registro',
    items: [
      'Una salida, tarja, bono, hora extra, consumo de combustible, orden de aplicación u orden de fertilización ya no puede mezclar centros de costo productivos, de administración y de personales; deben ser todos de la misma categoría.',
      'En los formularios de salidas y de órdenes de aplicación y fertilización, al elegir el primer centro de costo quedan deshabilitados los de otra categoría, y si se intenta guardar una mezcla se muestra un mensaje claro.',
      'La categoría se toma del estado de desarrollo del centro de costo: "administracion" es administración, "personales" es personales y el resto (producción y años) es productivo.',
    ]
  },
  {
    fecha: '2026-12-21',
    titulo: 'Análisis Comparativo de Cuarteles — Preguntas a la IA',
    items: [
      'En la comparación de cuarteles puedes escribirle una pregunta a la IA, por ejemplo "analiza la incidencia de Dormex en el calibre", o usar las preguntas sugeridas.',
      'La respuesta aparece primero y directa. Para preguntas sobre un producto, se revisan todas sus aplicaciones (fechas, dosis, mojamiento y días hasta la cosecha) junto al rendimiento y calibre de cada cuartel, aunque el producto se haya usado igual en todos.',
      'Nueva tabla exacta de agroquímicos y fertilizantes por cuartel, que muestra cuáles no usó cada uno; marca el cuartel de mayor kg/ha y el de mayor % de calibre 2J o mayor.',
      'Si dejas la pregunta vacía, el análisis general funciona como antes.',
    ]
  },
  {
    fecha: '2026-12-21',
    titulo: 'Dashboard de Salidas — Filtro por sucursal',
    items: [
      'Puedes filtrar el dashboard por una o varias sucursales antes de seleccionar la razón social.',
      'Las razones sociales disponibles se ajustan a las sucursales elegidas.',
      'Consumos, remuneraciones, estimaciones de producción y costo por kilo se calculan según la sucursal de los centros de costo; las facturas y notas, según la sucursal de cada producto.',
    ]
  },
  {
    fecha: '2026-12-21',
    titulo: 'Dashboard Comparativo — Filtro por sucursal',
    items: [
      'Puedes filtrar el dashboard por una o varias sucursales antes de seleccionar la razón social.',
      'Las razones sociales disponibles se ajustan a las sucursales elegidas y todos los indicadores, detalles y exportaciones respetan el filtro.',
      'El facturado utiliza la sucursal guardada en cada producto; consumos y remuneraciones se distribuyen por la sucursal de sus centros de costo.',
    ]
  },
  {
    fecha: '2026-12-19',
    titulo: 'Cosecha — Filtros de despachos más rápidos',
    items: [
      'Al cambiar los filtros (Estado, Sucursal, Razón Social, Variedad) la lista de despachos responde al instante y la página ya no se queda pegada.',
    ]
  },
  {
    fecha: '2026-12-17',
    titulo: 'Remuneraciones — Resumen Liquidación: Cargo y Labor',
    items: [
      'En el Resumen Liquidación se agregaron las columnas "Cargo" y "Labor" del contrato, después de "Tipo", también incluidas en la exportación a Excel.',
      'La columna "Labor" es angosta por defecto y se puede ensanchar o reducir con un botón en su encabezado.',
    ]
  },
  {
    fecha: '2026-12-17',
    titulo: 'Remuneraciones — Ausencias en jornadas',
    items: [
      'En Resumen Liquidación y Resumen de Sueldos la columna "JH Trabajadas" ahora cuenta solo jornadas trabajadas; las ausencias (vacaciones, licencias, permisos) se muestran en una columna aparte.',
      'El "Promedio JH" del Resumen de Sueldos se calcula solo con jornadas trabajadas.',
      'En la liquidación individual, la liquidación masiva y el PDF de sueldos, las ausencias se identifican con la etiqueta "Ausencia" (pagada o sin goce) y no suman a días trabajados ni a jornadas.',
      'Los dashboards de remuneraciones y egresos ya no incluyen las ausencias en el total de jornadas.',
    ]
  },
  {
    fecha: '2026-12-17',
    titulo: 'Gestión Diaria — Ausencias en los reportes',
    items: [
      'En los reportes Planilla, Detalle y Por labor (y sus exportaciones a Excel y PDF) las ausencias ahora se identifican claramente con la etiqueta "Ausencia" y un resaltado de color.',
      'Las ausencias (vacaciones, licencias, permisos) ya no se cuentan como días trabajados ni como jornadas (JH).',
      'Se agregó el conteo de días de ausencia por colaborador, separado de las jornadas trabajadas.',
    ]
  },
  {
    fecha: '2026-12-16',
    titulo: 'Facturas — Lectura de fotos con IA',
    items: [
      'Al ingresar o editar una factura puedes tomar o subir una foto para completar sus datos y productos, además de seguir utilizando archivos PDF.',
      'Los datos detectados se pueden revisar y corregir antes de guardar.',
    ]
  },
  {
    fecha: '2026-12-16',
    titulo: 'Rendiciones de Gastos — Lectura de comprobantes con IA',
    items: [
      'Al adjuntar una foto puedes leer el comprobante con IA para completar los datos del formulario; revisa y confirma la información antes de guardar.',
    ]
  },
  {
    fecha: '2026-12-13',
    titulo: 'Análisis Comparativo de Cuarteles — Dosis por orden',
    items: [
      'La comparación muestra la dosis planificada de cada orden de aplicación o fertilización ejecutada, en lugar de sumar las dosis.',
      'Cada dosis muestra la fecha registrada para la aplicación.',
      'Las aplicaciones de agroquímicos también muestran el mojamiento real.',
      'El análisis con IA ahora compara el programa de aplicación de cada producto entre cuarteles (cantidad de aplicaciones, fechas, dosis y mojamiento), de agroquímicos y fertilizantes, aunque el costo sea parecido, y puede entregar hasta 8 hallazgos.',
    ]
  },
  {
    fecha: '2026-12-12',
    titulo: 'Análisis Comparativo de Cuarteles — Comparación en tabla con detalle por niveles',
    items: [
      'La ventana "Comparación de Cuarteles" ahora es una sola tabla con una columna por cuartel, para ver las diferencias lado a lado.',
      'Los costos por hectárea se muestran agrupados por Nivel 1 y se abren por niveles (Nivel 2, Nivel 3 y productos) con la flecha de cada fila, o con los botones para elegir hasta dónde ver el detalle.',
      'Nueva columna de diferencia en $ y en %: con 2 cuarteles muestra la diferencia entre ambos, y con 3 o 4 la diferencia entre el mayor y el menor.',
      'Se resalta en rojo el valor más caro y en verde el más barato cuando la diferencia es de 10% o más, y un interruptor permite ver solo las filas con diferencias relevantes.',
      'El calibre se muestra por fila con su porcentaje y kilos, en el mismo orden de calibres que se define en Cosecha, y los productos incluyen su dosis por hectárea y número de aplicaciones.',
      'Nuevo diseño de la tabla: un color por cuartel, etiquetas verde/rojo en los valores que más difieren, barras para comparar kilos por hectárea, calibre y costos, y niveles de costo con jerarquía visual más clara.',
      'Nueva fila "Costo por kg" (costo total ÷ kilos cosechados) para comparar qué cuartel produce más barato.',
      'En la distribución de calibre puedes marcar varios calibres para sumarlos: aparece una fila con el total del porcentaje y los kilos de los calibres elegidos en cada cuartel, con su diferencia.',
      'Nueva "Ficha del cuartel" en la comparación: año y edad de la plantación, portainjerto y estado de desarrollo.',
      'Nueva sección "Cosecha" con el inicio y el término de cosecha de cada cuartel (según sus guías de despacho), la duración y la fecha media de cosecha (ponderada por kilos), con la diferencia en días. La IA también considera estas fechas para explicar diferencias de kilos y calibre.',
      'Nuevo botón "Analizar con IA": detecta las diferencias relevantes entre los cuarteles (kilos por hectárea, calibre 2J o mayor, costos, productos) y propone posibles razones con su evidencia y el dato que faltaría para confirmarlas. Son hipótesis, no conclusiones, y solo se envían datos agregados de producción y costos.',
    ]
  },
  {
    fecha: '2026-12-12',
    titulo: 'Análisis de Producción — Kilos recepcionados y exportados por hectárea',
    items: [
      'La tabla “Kilos por hectárea” muestra los kilos recepcionados y los kilos exportados por hectárea.',
      'El cálculo de kilos exportados incluye los lotes que ya se procesaron aunque la guía todavía tenga otros lotes pendientes.',
    ]
  },
  {
    fecha: '2026-12-02',
    titulo: 'Rendiciones de Gastos — Búsqueda en el detalle y detalle desplegable',
    items: [
      'La búsqueda de rendiciones ahora también encuentra proveedores, documentos, productos y otros datos de cada detalle.',
      'Cada rendición tiene un botón para desplegar su detalle (fecha, proveedor, documento, producto, monto) directamente en la lista, sin abrir otra pantalla.',
    ]
  },
  {
    fecha: '2026-11-28',
    titulo: 'Cosecha — Clasificación por color y calibre',
    items: [
      'Al procesar lotes puedes escribir los kilos en cada cruce de color y calibre, con sus totales automáticos.',
      'El análisis muestra el cruce y permite exportarlo; las clasificaciones anteriores se conservan hasta que ingreses su desglose.',
      'Los kilos pendientes de repartir se destacan en rojo, sin impedir guardar el proceso.',
      'En despachos se muestra "Falta procesar" con los kilos que quedan por completar del lote.',
      'Un proceso solo se puede guardar cuando Exportación + Comercial + Industrial + Descarte suman exactamente los Kilos a Proceso; la fruta restante del lote se registra en otro proceso.',
    ]
  },
  {
    fecha: '2026-11-28',
    titulo: 'Órdenes de aplicación — Guardado al editar productos',
    items: [
      'Al actualizar un producto puede guardar la orden inmediatamente o seguir editándola.',
      'Al guardar la orden se incluyen los cambios pendientes del producto y se muestran los errores para poder corregirlos.',
    ]
  },
  {
    fecha: '2026-11-25',
    titulo: 'Facturas — Aviso de factura duplicada antes de guardar',
    items: [
      'Al ingresar o editar una factura, en cuanto están el proveedor y el número de documento el sistema avisa si ese documento ya existe, para no digitar toda la factura y descubrirlo recién al guardar.',
      'El aviso aparece en línea bajo el número de documento (con un enlace para ver la factura existente) y como mensaje emergente al elegir el proveedor, salir del campo o cargar el PDF.',
    ]
  },
  {
    fecha: '2026-11-25',
    titulo: 'Rendiciones de Gastos — Las rendiciones aprobadas o pagadas ya no se pueden eliminar',
    items: [
      'Se ocultó el botón de eliminar en las rendiciones aprobadas o pagadas, y el sistema tampoco permite eliminarlas por otra vía. Solo se pueden eliminar las que están en borrador, enviadas o rechazadas.',
    ]
  },
  {
    fecha: '2026-11-25',
    titulo: 'Facturas — Nueva columna "Fecha de creación"',
    items: [
      'En la tabla Resumen de Facturas ahora se muestra la fecha y hora en que se creó cada registro (formato dd/mm/aaaa hh:mm).',
      'La nueva columna también se incluye en el Excel exportado.',
    ]
  },
  {
    fecha: '2026-11-25',
    titulo: 'Conexión con IA — Botón «Conectar con IA» (próximamente)',
    items: [
      'Se agregó el botón «Conectar con IA» en la barra superior. Por ahora está inactivo: pronto podrás conectar tu asistente de IA para consultar tus facturas y pagos en modo solo lectura.',
    ]
  },
  {
    fecha: '2026-11-23',
    titulo: 'Estimaciones — Copiar una estimación al crear un nombre nuevo',
    items: [
      'Al crear un nuevo nombre de estimación ahora puedes elegir "Copiar una existente": se copian los kilos/ha y las observaciones de otra estimación de la misma especie, para no digitar todo de nuevo. Luego puedes ajustar cada valor. La lista muestra cuántos cuarteles y variedades tiene cada estimación.',
      'El nuevo nombre queda seleccionado automáticamente al guardar.',
      'Se corrigió el error "Error al guardar" al crear un nombre de estimación; ahora, si hay un problema (por ejemplo un nombre repetido), el mensaje indica el motivo.',
      'Se rediseñó la ventana "Nuevo nombre de estimación" con un formato más claro.',
    ]
  },
  {
    fecha: '2026-11-23',
    titulo: 'Cosecha — "Nacional" ahora se llama "Comercial"',
    items: [
      'En Procesar lote y en el detalle de la guía, el campo "Nacional" ahora se muestra como "Comercial", igual que en los mensajes de validación de kilos.',
    ]
  },
  {
    fecha: '2026-11-23',
    titulo: 'Análisis de Cosecha — Avance contra la estimación según kilos recepcionados',
    items: [
      'El avance contra la estimación ahora se calcula con los kilos recepcionados por el packing en los lotes (más real), en vez de los kilos de la guía de despacho.',
      'La alerta de cuarteles que superaron la estimación ahora es verde (es una buena noticia) y se muestra compacta: una sola línea con el total y un botón "Ver detalle" para desplegar la lista.',
      'Las tablas marcan en verde los cuarteles y variedades que superan la estimación.',
      'Los encabezados % Avance Recep., % Exportado s/ Proceso y % Avance Exportado ahora tienen un ícono de ayuda (ⓘ) que explica en una frase qué mide cada columna.',
    ]
  },
  {
    fecha: '2026-11-20',
    titulo: 'Rendiciones — Búsqueda rápida de proveedor',
    items: [
      'Al agregar un ítem a una rendición, el campo Proveedor ahora permite escribir para filtrar la lista y encontrar el proveedor más rápido.',
    ]
  },
  {
    fecha: '2026-11-19',
    titulo: 'Cosecha — Barra de acceso directo entre vistas',
    items: [
      'Ahora Ingresar Cosecha, Resumen Diario, Análisis de Cosecha y Análisis de Clasificación tienen una barra de pestañas arriba para pasar de una vista a otra sin volver al menú lateral. Se quitaron los botones que saltaban entre Análisis de Cosecha y Clasificación, porque la barra los reemplaza.',
      'La barra solo muestra las vistas a las que el usuario tiene acceso.',
      'Corregido: los usuarios con módulos restringidos que tenían "Ingresar Cosecha" ahora también pueden guardar, editar y eliminar procesos de lotes.',
    ]
  },
  {
    fecha: '2026-11-19',
    titulo: 'Despachos de Producción — Un proceso para varios lotes',
    items: [
      'Ahora un proceso del packing se registra una sola vez aunque incluya varios lotes, incluso de guías distintas: en "Procesar lotes" puedes agregar los lotes, indicar los kilos que aporta cada uno y el sistema reparte automáticamente exportación, nacional, industrial, descarte y clasificaciones en proporción a esos kilos.',
      'El proceso lleva un N° de proceso que ingresa el usuario, y antes de guardar se muestra cómo quedará repartido cada lote.',
      'Un lote puede participar en más de un proceso: se muestra su saldo sin procesar y no se permite aportar más kilos de los disponibles.',
      'Los procesos ya registrados se mantienen: cada lote procesado quedó como un proceso de un solo lote y se puede corregir o eliminar desde el mismo botón de proceso.',
    ]
  },
  {
    fecha: '2026-11-18',
    titulo: 'Dashboard — "Cosecha" aparecía duplicada en el gráfico por Nivel 1',
    items: [
      'Corregido: en el gráfico "Totales agrupados por Nivel 1" el ítem Cosecha aparecía en dos barras. Algunas cosechas estaban asociadas a una subfamilia de otra temporada y ahora quedaron asociadas a la de la temporada activa. Los totales no cambian.',
      'Al crear o editar una cosecha ahora se valida que la subfamilia pertenezca a la temporada activa.',
    ]
  },
  {
    fecha: '2026-11-18',
    titulo: 'Usuarios — Módulos de Cosecha en el acceso por módulos',
    items: [
      'Al restringir los módulos de un usuario (o de una empresa) ahora aparecen todas las vistas de Cosecha: Resumen Diario de Cosecha, Análisis de Cosecha y Análisis de Clasificación.',
      'El grupo "Producción" del selector de módulos pasó a llamarse "Cosecha", igual que en el menú lateral.',
      'Corregido: los usuarios con módulos restringidos que tenían "Ingresar Cosecha" no podían guardar, editar ni eliminar lotes en "Recepcionar lote".',
    ]
  },
  {
    fecha: '2026-11-11',
    titulo: 'Cosecha — Despachos: razón social que emite la guía',
    items: [
      'Al crear o editar un despacho ahora es obligatorio indicar la razón social que emite la guía de despacho. Al elegir el cuartel se sugiere la razón social del cuartel, y se puede cambiar.',
      'La razón social aparece en la tabla de despachos, en el detalle del lote, en el buscador y en el Excel, y el filtro "Razón Social" de la pantalla usa la que emite la guía.',
      'Las guías ya ingresadas quedaron con la razón social de su cuartel; si no corresponde, se corrige con "Editar guía".',
    ]
  },
  {
    fecha: '2026-11-11',
    titulo: 'Cosecha — Despachos de Producción: todas las guías y nuevos filtros',
    items: [
      'La pantalla de Despachos de Producción ahora muestra todas las guías de la temporada en una sola lista, sin páginas.',
      'Nuevos filtros por Sucursal, Razón Social, Variedad y rango de fechas de despacho (Desde / Hasta), además del estado y la búsqueda por texto.',
      'Los totales de arriba y el Excel se calculan con las guías que quedan después de aplicar los filtros. Botón "Limpiar" para quitar todos los filtros.',
    ]
  },
  {
    fecha: '2026-11-11',
    titulo: 'Cosecha — Exportar Despachos de Producción a Excel',
    items: [
      'Nuevo botón "Excel" en Despachos de Producción que descarga lo mismo que muestra la tabla (una fila por lote), respetando la búsqueda y el filtro de estado aplicados.',
    ]
  },
  {
    fecha: '2026-11-11',
    titulo: 'Cosecha — Edición de catálogos de producción',
    items: [
      'Ahora puedes corregir los nombres, RUT, contactos y direcciones de exportadoras y packings, además de los nombres de tipos de bins, tipos de cajas y transportistas.',
      'Al editar un catálogo se conservan su estado activo o inactivo y los datos que no estás modificando.',
    ]
  },
  {
    fecha: '2026-11-10',
    titulo: 'Rendiciones y Órdenes de Compra — Rechazo desde el correo',
    items: [
      'Corregido el error "Acceso no disponible / invalid signature" al confirmar el rechazo de una rendición o de una orden de compra desde el enlace del correo.',
    ]
  },
  {
    fecha: '2026-11-10',
    titulo: 'Remuneraciones — Nivel 3 completo en Horas Extras, Labores y Bonos',
    items: [
      'Al elegir el Nivel 3 en Horas Extras, Labores y Bonos mensuales ahora aparecen también los de Cosecha, Administración y General (por ejemplo "Cos. mano de obra"), no solo los de "Mano de obra".',
    ]
  },
  {
    fecha: '2026-11-08',
    titulo: 'Cosecha — Despachos: guía, recepción de lote y proceso por separado',
    items: [
      'El N° de lote ya no se pide al crear la guía de despacho, porque lo asigna el packing al recibir la fruta.',
      'Nuevo botón "Recepcionar lote" en cada guía: registra el N° de lote, la fecha de recepción y los kilos recepcionados, y muestra la diferencia contra los kilos de la guía.',
      'Una guía puede tener uno o más lotes, y cada lote se procesa por separado (kilos a proceso, exportación, nacional, industrial, descarte y clasificación).',
      'Los kilos a proceso ahora se comparan contra los kilos recepcionados del lote, no contra los de la guía.',
      'La tabla muestra cada lote en su propia fila, con el N° de lote en una columna aparte, sus kilos recepcionados, exportados y descarte, y los datos de la guía agrupados a la izquierda; la guía queda "Procesada" cuando todos sus lotes están procesados.',
      'Los lotes y procesos ya ingresados se conservaron: cada guía existente quedó con su lote.',
      'Una guía de despacho ahora puede llevar más de un cuartel: en "Nuevo despacho" se seleccionan varios cuarteles (del mismo frutal) y se indican los kilos que aportó cada uno; los kilos de la guía son la suma.',
      'En los análisis de producción, clasificación y comparación de cuarteles, lo recepcionado, exportado y clasificado de cada lote se reparte entre los cuarteles de la guía según los kilos que despachó cada uno.',
    ]
  },
  {
    fecha: '2026-11-08',
    titulo: 'Cosecha — Análisis de Clasificación (calibre, color y calidad)',
    items: [
      'Nueva pantalla "Análisis de Clasificación" en el menú Cosecha: muestra los kilos, el porcentaje, los kilos por hectárea y las cajas de cada calibre, color o calidad por variedad y cuartel.',
      'Usa los filtros de sucursal, razón social, especie y variedad, y solo considera guías ya procesadas. El porcentaje se calcula sobre los kilos exportados.',
      'Se puede agrupar valores (por ejemplo, "Grandes" = J, XL, L) con el botón "Configurar grupos" y alternar entre ver cada valor o cada grupo.',
      'Incluye gráficos de distribución, tarjetas resumen y exportación a Excel.',
    ]
  },
  {
    fecha: '2026-11-08',
    titulo: 'Sistema — Modo oscuro',
    items: [
      'Nuevo botón de luna/sol en la barra superior para cambiar entre modo claro y modo oscuro.',
      'El modo oscuro usa colores grises suaves, similares a Visual Studio Code, y se recuerda en cada navegador.',
      'Los gráficos y los textos de las tablas también se adaptan al modo oscuro.',
      'En esta primera versión algunas pantallas pueden verse con zonas claras; se irán ajustando.',
    ]
  },
  {
    fecha: '2026-11-07',
    titulo: 'Menú — Grupo "Producción" renombrado a "Cosecha"',
    items: [
      'En el menú lateral, el grupo "Producción" ahora se llama "Cosecha".',
      '"Ingresar Producción" ahora se llama "Ingresar Cosecha" y "Análisis de Producción" ahora se llama "Análisis de Cosecha".',
    ]
  },
  {
    fecha: '2026-11-07',
    titulo: 'Consumos de Combustible — Buscador con botón para evitar lentitud',
    items: [
      'El buscador de Consumos de Combustible ya no filtra con cada tecla, lo que dejaba la pantalla lenta con muchos datos.',
      'Ahora se escribe el texto y se busca con el botón "Buscar" o presionando Enter; el botón con la X limpia la búsqueda.',
    ]
  },
  {
    fecha: '2026-11-03',
    titulo: 'Inventario — Buscador con botón para evitar lentitud',
    items: [
      'El buscador de Inventario (pestañas Edición, Valorizado y Kardex) ya no filtra con cada tecla, lo que lo dejaba lento y pegado con muchos datos.',
      'Ahora se escribe el texto y se busca con el botón de la lupa o presionando Enter; el botón con la X limpia la búsqueda.',
    ]
  },
  {
    fecha: '2026-11-03',
    titulo: 'Presupuesto — Versiones de presupuesto dentro de una temporada',
    items: [
      'Los administradores pueden crear versiones del presupuesto de la temporada (por ejemplo "Presupuesto 2026-2027 v2") copiando una versión existente, para editarla libremente sin tocar la oficial.',
      'Nueva pantalla "Versiones de Presupuesto" en Parámetros: permite crear, renombrar, marcar como oficial y eliminar versiones.',
      'Junto a la temporada, en la barra superior, el administrador elige en qué versión trabaja. Las pantallas de ingreso por rubro, el Dashboard, el Panel Técnico, el Comparativo, Inversiones y Hectáreas muestran la versión elegida, y el Comparativo la compara contra lo real.',
      'La versión oficial es la que ven y usan todos los demás usuarios; las otras versiones son solo para administradores. Al iniciar sesión o cambiar de temporada se vuelve a la oficial.',
      'Cuando se trabaja en una versión que no es la oficial, se marca en naranja en la barra superior y en el Comparativo para evitar editarla por error.',
    ]
  },
  {
    fecha: '2026-11-03',
    titulo: 'Temporadas — Copiar presupuesto más completo y sin errores',
    items: [
      'Al copiar el presupuesto a otra temporada ahora se conserva el tipo de operación (Gasto o Inversión) de cada línea, que antes se perdía y dejaba las líneas fuera de los dashboards.',
      'También se conservan la inversión asociada y la sucursal de Administración y Generales de Campo, buscando su equivalente por nombre en la temporada destino.',
      'Si una subfamilia no existe en la temporada destino, esa línea se omite y se avisa en las advertencias. Antes la copia completa fallaba con un error.',
    ]
  },
  {
    fecha: '2026-10-28',
    titulo: 'Notas de Crédito/Débito y Salidas — Cantidad negativa para Impuesto Específico',
    items: [
      'Ahora las notas de crédito y débito aceptan cantidad negativa en la línea de Impuesto Específico, con el mismo signo que la línea de la factura (la nota de una línea de −1 se registra con −1).',
      'En Salidas, las líneas negativas de Impuesto Específico aparecen para registrar su salida en negativo (reverso de consumo), de modo que el Consumido refleje el crédito igual que el Facturado.',
      'Solo el producto Impuesto Específico admite cantidades negativas; el resto de los productos mantiene la validación de cantidad mayor a cero.',
    ]
  },
  {
    fecha: '2026-10-28',
    titulo: 'Notas de Crédito/Débito — Sucursal visible en el listado',
    items: [
      'La columna Sucursal ahora muestra la sucursal de la factura relacionada (antes aparecía vacía en las notas de crédito).',
      'Si la nota incluye productos de distintas sucursales, se muestran todas separadas por comas.',
      'El filtro por sucursal encuentra la nota si al menos uno de sus productos pertenece a la sucursal elegida.',
    ]
  },
  {
    fecha: '2026-10-22',
    titulo: 'Detalle de Salidas por Sucursal — Ver en USD y traducción a inglés',
    items: [
      'Ahora puedes ver todos los montos (tarjetas por sucursal, tablas de consumo, stock valorizado y consumo por hectárea) en dólares con el interruptor "Ver en USD".',
      'Puedes ajustar el tipo de cambio con la barra o escribiéndolo; el administrador puede guardarlo como valor predeterminado del equipo.',
      'Nuevo interruptor ES/EN para ver el dashboard en inglés, igual que en el dashboard comparativo.',
    ]
  },
  {
    fecha: '2026-10-22',
    titulo: 'Gestión diaria / Rendimientos — Licencias y ausencias al editar una tarja',
    items: [
      'Al editar una tarja y cambiar la labor a una ausencia no remunerada (por ejemplo, Licencia médica), la tarifa y el monto ahora quedan en $0 automáticamente.',
      'En esos casos se limpian también el bono y el precio objetivo, y ya no se exige centro de costo.',
    ]
  },
  {
    fecha: '2026-10-22',
    titulo: 'Inversiones — Corrección al guardar una nueva inversión',
    items: [
      'Se corrigió el error que aparecía al crear una inversión nueva. Ahora se guarda correctamente sin necesidad de indicar el mes.',
    ]
  },
  {
    fecha: '2026-10-22',
    titulo: 'Órdenes de Aplicación — Búsqueda con botón',
    items: [
      'El buscador ya no filtra letra por letra, lo que evita que la pantalla se congele. Ahora se busca con el botón «Buscar» o presionando Enter.',
      'Se agregó un botón para limpiar la búsqueda rápidamente.',
    ]
  },
  {
    fecha: '2026-10-20',
    titulo: 'Salidas — Se evita el mensaje falso de «stock insuficiente»',
    items: [
      'Al guardar salidas, el botón se bloquea mientras se procesa. Antes, un doble clic enviaba la salida dos veces y la segunda mostraba un error de stock aunque la salida sí se había registrado.',
    ]
  },
  {
    fecha: '2026-10-19',
    titulo: 'Notas de Crédito/Débito — Control de stock en devoluciones y consumos',
    items: [
      'Una nota de crédito ya no puede dejar el stock en negativo: cada línea muestra lo consumido, lo devuelto antes y lo disponible, y no permite devolver más de lo que queda en bodega.',
      'Si el producto ya fue consumido, registre la nota quitando «Afecta inventario» (rebaja de monto): se descuenta de la deuda con el proveedor sin tocar el stock.',
      'Notas de débito: ahora se arman desde las líneas de la factura, con sucursal fija por línea. Además, todas las salidas validan el stock real disponible y los errores explican el motivo exacto.',
    ]
  },
  {
    fecha: '2026-10-14',
    titulo: 'Usuarios — Acceso restringido por módulos',
    items: [
      'En Usuarios, al crear o editar un usuario, aparece la sección "Acceso a módulos" con todos los módulos marcados (agrupados como en el menú lateral). Desmarca los que ese usuario no debe ver.',
      'El usuario restringido solo ve en el menú los módulos permitidos y no puede entrar a los demás, ni escribiendo la dirección en el navegador.',
      'Por defecto todos los usuarios siguen viendo todos los módulos de su empresa.',
      'El botón "Solo Rendiciones de Gastos" reemplaza al antiguo rol Rendidor: los usuarios que lo tenían quedan con esa restricción.',
      'No puedes cambiar tu propio acceso a módulos, pero un Admin sí puede editar el de otros Admin y usuarios de su empresa.',
    ]
  },
  {
    fecha: '2026-10-14',
    titulo: 'Aplicaciones de Agroquímicos — Exportación a Excel',
    items: [
      'El botón Excel del registro de aplicaciones ahora descarga el archivo con los datos.',
      'El archivo incluye una fila por cuartel y producto (fecha, orden, razón social, cantidad, unidad, factura y maquinadas) y respeta los filtros aplicados.',
    ]
  },
  {
    fecha: '2026-10-13',
    titulo: 'Órdenes de Aplicación — Receta por maquinada más clara',
    items: [
      'Las cantidades calculadas por maquinada ahora se muestran con un redondeo práctico para facilitar su medición en terreno.',
      'Las cantidades muy pequeñas conservan los decimales necesarios para evitar que una dosis positiva se muestre como cero.',
      'La vista de detalle y el PDF muestran la receta con el mismo criterio.',
    ]
  },
  {
    fecha: '2026-10-13',
    titulo: 'Órdenes de Aplicación — PDF más legible',
    items: [
      'Los productos y centros de costo ahora se muestran con texto más grande en el PDF de la orden.',
    ]
  },
  {
    fecha: '2026-10-13',
    titulo: 'Órdenes de Aplicación — Productos visibles al editar',
    items: [
      'Al editar una orden, la tabla de productos ahora muestra correctamente el nombre y el ingrediente activo.',
      'La información se mantiene visible aunque el identificador del producto llegue en un formato diferente.',
    ]
  },
  {
    fecha: '2026-10-13',
    titulo: 'Órdenes de Aplicación — Mayor precisión en las dosis',
    items: [
      'Las dosis de productos ahora se pueden guardar y editar con hasta cuatro decimales, por ejemplo 0,015.',
      'La tabla, el detalle y el PDF muestran las dosis pequeñas sin redondearlas a dos decimales.',
    ]
  },
  {
    fecha: '2026-10-12',
    titulo: 'Órdenes de Aplicación — Cambio rápido de estado',
    items: [
      'Ahora puedes cambiar el estado de una orden haciendo clic en su estado dentro de la tabla, sin abrir la edición.',
      'Puedes marcar una orden como "Completada" sin registrar la salida de agroquímicos; se muestra como "Completada (sin salida)" y pide confirmación porque no descuenta stock ni costo.',
      'Las órdenes que ya tienen salidas registradas mantienen su estado hasta que se revierta la aplicación desde Salidas.',
      'Nuevo filtro "Completada sin salida" para revisar esas órdenes.',
    ]
  },
  {
    fecha: '2026-10-12',
    titulo: 'Órdenes de Aplicación — Vista de calendario',
    items: [
      'Nuevo botón "Calendario" para ver las órdenes de aplicación por fecha de inicio, con número de orden, productos y centros de costo.',
      'Las órdenes se distinguen por color según su estado: pendiente, atrasada, en proceso, completada y cancelada.',
      'Puedes cambiar entre vista mensual, semanal o lista, y hacer clic en una orden para ver su detalle.',
      'Botones Excel y PDF para exportar o imprimir las órdenes del período que estás viendo en el calendario.',
    ]
  },
  {
    fecha: '2026-10-07',
    titulo: 'Salidas — Edición sin error de cantidad',
    items: [
      'Al editar una salida ya no aparece el error de cantidad máxima cuando no modificas la cantidad.',
    ]
  },
  {
    fecha: '2026-10-07',
    titulo: 'Salidas — Corrección de la selección de agrupación',
    items: [
      'Al crear o editar una salida, la agrupación ya no queda seleccionada de la vez anterior.',
      'Se puede volver a elegir la misma agrupación y sus centros de costo se cargan correctamente.',
      'Elegir una agrupación en una tarjeta ya no modifica los centros de costo de las otras.',
    ]
  },
  {
    fecha: '2026-10-02',
    titulo: 'Pagos de Facturas — Filtro por razón social y vista más liviana',
    items: [
      'Nuevo filtro "Razón Social" en el panel de filtros. También se aplica al Excel.',
      'Las listas desplegables de filtros ahora son más compactas.',
      'El estado de pago se muestra como texto de color en lugar de etiqueta.',
      'La tabla vuelve a mostrar 50 facturas con el botón "Ver más" para cargar el resto.',
    ]
  },
  {
    fecha: '2026-10-02',
    titulo: 'Facturas — Excel respeta buscador y filtros',
    items: [
      'El botón "Excel" de la pestaña Resumen ahora descarga exactamente lo que se ve en la tabla, según el buscador y los filtros aplicados.',
      'El Excel incluye las mismas columnas de la tabla: tipo de documento, sucursal, productos, neto, exento, IVA, total, rendición y digitador.',
      'El botón "Excel Detalles" ya no sale vacío cuando se está en la pestaña Resumen.',
    ]
  },
  {
    fecha: '2026-10-01',
    titulo: 'Pagos de Facturas — Tabla más rápida',
    items: [
      'La tabla de facturas ahora muestra 50 filas y un botón "Ver más" al final para mostrar el resto, evitando que la página se cuelgue al filtrar o buscar.',
      'El buscador, los filtros, los totales y la descarga de Excel siguen considerando todas las facturas, no solo las visibles.',
    ]
  },
  {
    fecha: '2026-10-01',
    titulo: 'Facturas — Cantidad negativa para Impuesto Específico',
    items: [
      'Ahora se puede ingresar una cantidad negativa en la línea del producto "Impuesto Específico" para reflejar los casos en que el impuesto resta al total de la factura.',
      'El IVA de las facturas, los saldos, los pagos y los reportes de facturas ahora se calcula solo sobre las líneas afectas; las líneas marcadas como exentas ya no pagan IVA.',
      'En el listado de facturas, el PDF y el detalle de cada factura ahora se muestran por separado el Neto Afecto y el Exento, para que coincidan con el documento.',
      'En la pestaña Detalles del listado de facturas, las líneas exentas ya no se calculan con IVA.',
    ]
  },
  {
    fecha: '2026-09-30',
    titulo: 'Comparativo Presupuesto vs Real — Nuevo filtro por Frutal',
    items: [
      'Ahora puedes filtrar por Frutal junto a la Razón Social, y ambos filtros se pueden combinar.',
      'El filtro de Frutal aplica a todo el dashboard: tarjetas resumen, Resumen Mensual y sus gráficos, Detalle por Categoría, Detalle Mensual por Categoría y el detalle que se abre al hacer clic en una barra.',
      'Con un frutal seleccionado, el Real se muestra como Consumido y la diferencia se mide contra Consumido, porque las facturas no tienen frutal.',
    ]
  },
  {
    fecha: '2026-09-30',
    titulo: 'Comparativo Presupuesto vs Real — Filtro de razón social corregido',
    items: [
      'Al seleccionar varias razones sociales a la vez, el Facturado y el Presupuesto ahora consideran todas las seleccionadas (antes solo tomaban la primera).',
      'Al hacer clic en una barra del gráfico, el detalle del mes ahora respeta el filtro de razón social.',
      'El detalle de Consumos por mes ahora usa el mismo criterio que el resto del dashboard: la razón social del centro de costo y la fecha de la salida.',
    ]
  },
  {
    fecha: '2026-09-30',
    titulo: 'Pagos de Facturas — Mayor velocidad de carga',
    items: [
      'La pantalla de Facturas carga mucho más rápido, especialmente en equipos con muchas facturas.',
      'Al registrar un pago, la pantalla ya no se queda pegada mientras se actualiza el listado.',
      'Al eliminar un pago desde el detalle de la factura, la pantalla ya no se congela y se mantiene la posición en la tabla.',
    ]
  },
  {
    fecha: '2026-09-30',
    titulo: 'Inventario — Consulta del inventario a una fecha anterior',
    items: [
      'Ahora puedes elegir una fecha en "Inventario al:" para ver cuánto stock tenías ese día.',
      'La fecha aplica a las pestañas Inventario, Inventario Valorizado y Kardex (el saldo del Kardex se corta en la fecha elegida).',
      'El botón "Hoy" vuelve a mostrar el inventario actual.',
      'El stock del inventario y del Kardex ahora se muestra sin decimales excesivos y respeta cantidades pequeñas (por ejemplo 0.005 litros).',
      'Corrección: el precio de costo de las líneas con nota de crédito de descuento ya no se rebaja dos veces en el inventario valorizado, las salidas y las salidas de combustible.',
    ]
  },
  {
    fecha: '2026-09-23',
    titulo: 'Facturas — Descripción de la rendición en la ventana de importar',
    items: [
      'En la ventana "Importar desde Rendición de Gastos" ahora se muestra la descripción de la rendición junto a su número.',
      'La columna que antes decía "Descripción" (correspondiente al detalle del ítem) ahora se llama "Detalle del Ítem" para evitar confusiones.',
    ]
  },
  {
    fecha: '2026-09-21',
    titulo: 'Órdenes de Fertilizante — Corrección al eliminar y orden de la tabla',
    items: [
      'El botón de eliminar en el listado de órdenes de fertilizante ya funciona correctamente.',
      'La tabla ahora se muestra ordenada por número de orden, de mayor a menor.',
    ]
  },
  {
    fecha: '2026-09-11',
    titulo: 'Corrección: pantallas quedaban congeladas al abrir ventanas o filtrar',
    items: [
      'Se corrigió un problema que dejaba la pantalla sin responder (por ejemplo en Análisis Comparativo de Cuarteles), impidiendo abrir ventanas de comparación o navegar a otra sección.',
      'Ahora el botón "Comparar" abre correctamente la ventana, los filtros funcionan y se puede seguir usando el menú sin recargar la página.',
    ]
  },
  {
    fecha: '2026-09-11',
    titulo: 'Nuevo: Análisis Comparativo de Cuarteles',
    items: [
      'Se agregó una nueva pantalla (menú Producción) para comparar entre 2 y 4 cuarteles al mismo tiempo y entender por qué uno rinde distinto que otro.',
      'La comparación muestra, lado a lado, los kilos por hectárea, la distribución de calibre, y el costo por hectárea de agroquímicos, fertilizantes y otras categorías.',
      'Cada cuartel tiene un detalle desplegable con los productos aplicados (agroquímicos y fertilizantes), su dosis por hectárea y la cantidad de aplicaciones realizadas, para detectar diferencias de manejo entre cuarteles.',
      'Las diferencias relevantes (mayores al 10%) se destacan en rojo o verde para identificar rápido qué cuartel gastó más o rindió mejor.',
      'Los filtros por frutal y variedad ahora usan selectores desplegables estándar, más simples y directos de usar.',
    ]
  },
  {
    fecha: '2026-09-11',
    titulo: 'Órdenes de Aplicación y Fertilización — Productos ordenados alfabéticamente',
    items: [
      'Al crear o editar una Orden de Aplicación o una Orden de Fertilización, el selector de producto ahora muestra las opciones ordenadas alfabéticamente para encontrarlas más rápido.',
    ]
  },
  {
    fecha: '2026-09-09',
    titulo: 'Editar Salida — El campo Proyecto ahora se puede volver a dejar en blanco',
    items: [
      'En el modal de edición de una salida de producto, el selector de Proyecto ahora permite quitar la selección y dejarlo vacío, igual que en el formulario de registro de salidas.',
    ]
  },
  {
    fecha: '2026-09-09',
    titulo: 'Selector de Centro de Costo — Lista desplegable más compacta',
    items: [
      'Al elegir centro(s) de costo en Salidas, Combustibles, Órdenes de Aplicación, Órdenes de Fertilización, Órdenes de Compra, Bonos Mensuales, Horas Extra y Solicitudes de Pago, la lista desplegable ahora muestra más opciones a la vez, con letra y espaciado más compactos.',
    ]
  },
  {
    fecha: '2026-09-07',
    titulo: 'Pago de Facturas — Tabla sin paginación, se ve todo con scroll',
    items: [
      'La tabla de facturas ahora muestra todos los resultados de una sola vez, con scroll interno, en vez de estar dividida en páginas de 50.',
      'La exportación a Excel ahora incluye todas las facturas filtradas, no solo las de la página actual.',
    ]
  },
  {
    fecha: '2026-09-01',
    titulo: 'Salidas — Filtro por mes ahora permite elegir entre mes de salida o mes contable',
    items: [
      'En la pestaña "Edición" (y en las de "Matriz de Consumo") el filtro por mes ahora deja elegir si se busca por el mes en que realmente se registró la salida, o por el mes contable de la factura/nota asociada. Antes solo buscaba por el mes contable, lo que podía mostrar resultados distintos a lo esperado.',
    ]
  },
  {
    fecha: '2026-09-01',
    titulo: 'Dashboard Comparativo — Corrección en el mes usado para "Consumido"',
    items: [
      'En la tabla "Detalle Mensual por Categoría" y en los gráficos del Dashboard Comparativo, el "Consumido" ahora se ubica en el mes en que realmente se registró la salida de bodega, en vez del mes de la factura o nota asociada. Esto evita diferencias entre el mes donde aparecía el consumo y el mes real del movimiento.',
    ]
  },
  {
    fecha: '2026-09-01',
    titulo: 'Salidas — Inversión obligatoria al seleccionar operación "Inversión"',
    items: [
      'Al registrar una salida con operación "Inversión", ahora es obligatorio elegir a qué inversión corresponde antes de poder guardar.',
    ]
  },
  {
    fecha: '2026-09-01',
    titulo: 'Salidas — Corrección en selects de Proyecto y Maquinaria',
    items: [
      'Al registrar una salida, ahora es posible volver a dejar en blanco los campos "Proyecto" y "Maquinaria" después de haber seleccionado una opción.',
    ]
  },
  {
    fecha: '2026-08-30',
    titulo: 'Bombas de Riego — Rediseño del formulario',
    items: [
      'Los formularios para crear y editar una bomba de riego (Nombre, Código, Marca, Modelo) ahora usan campos más compactos y secciones con mejor separación visual.',
    ]
  },
  {
    fecha: '2026-08-30',
    titulo: 'Combustibles — Rediseño del formulario de nuevo consumo',
    items: [
      'El modal para registrar un nuevo consumo de combustible fue reorganizado en secciones claras (Origen, Maquinaria y Operario, Centro de Costo y Clasificación, Observaciones) para hacerlo más ordenado y fácil de usar.',
      'Los selectores de Maquinaria, Proyecto y Operación ahora usan el mismo estilo que el resto del formulario (más livianos y consistentes visualmente).',
    ]
  },
  {
    fecha: '2026-08-30',
    titulo: 'Combustibles — Superficie total de los centros de costo seleccionados',
    items: [
      'En el modal de nuevo consumo de combustible, al elegir los centros de costo ahora aparece un indicador con la superficie total (en hectáreas) que suman los centros de costo seleccionados.',
    ]
  },
  {
    fecha: '2026-08-30',
    titulo: 'Registro de Salidas — Superficie total de los centros de costo seleccionados',
    items: [
      'En la pestaña "Disponible para Salida", al elegir los centros de costo dentro del card de registro, ahora aparece un indicador con la superficie total (en hectáreas) que suman los centros de costo seleccionados.',
      'Lo mismo se agregó en el formulario para registrar una salida de productos desde su propia pantalla.',
    ]
  },
  {
    fecha: '2026-08-30',
    titulo: 'Módulos de Presupuesto — Superficie total de los centros de costo seleccionados',
    items: [
      'Al seleccionar los centros de costo en Agroquímicos, Fertilizantes, Mano de Obra, Servicios, Insumos y Cosecha, ahora aparece un indicador con la superficie total (en hectáreas) que suman los centros de costo elegidos, junto a la cantidad seleccionada.',
    ]
  },
  {
    fecha: '2026-08-29',
    titulo: 'Dashboard de Inversiones — Ahora se muestra lo que falta por asignar',
    items: [
      'Se detectó que los totales de "Presupuestado" y "Real" del Dashboard de Inversiones podían no coincidir con la suma de la tabla "Detalle por Inversión", porque existían productos o gastos clasificados como Inversión que todavía no estaban vinculados a ninguna inversión puntual.',
      'Ahora esos montos "sin asignar" se muestran de forma explícita: aparece un aviso bajo las tarjetas de Presupuestado y Real cuando corresponde, una fila destacada "Sin inversión asignada" en la tabla de detalle, y un grupo resaltado en la tabla de salidas por Nivel 3, para que los totales siempre cuadren y quede claro qué falta por vincular.',
    ]
  },
  {
    fecha: '2026-08-29',
    titulo: 'Inversiones — Ahora se vinculan directamente a los productos de cada módulo',
    items: [
      'Al cargar un producto en Agroquímicos, Fertilizantes, Mano de Obra, Servicios, Insumos, Cosecha, Administración o Generales de Campo y marcarlo como "Inversión", ahora aparece un campo para elegir a qué inversión pertenece (por ejemplo: "Riego tecnificado", "Nuevo packing", etc.). Este dato también se puede ver y editar desde el listado de cada módulo, y se incluye en las exportaciones a Excel y PDF.',
      'El módulo de Inversiones ya no pide ingresar un monto ni un mes de ejecución manual: ese presupuesto ahora se calcula automáticamente a partir de los productos que se vayan vinculando a cada inversión, evitando datos duplicados o desactualizados.',
      'El Dashboard de Inversiones fue actualizado para mostrar el presupuesto real (sumado desde los productos vinculados) comparado con lo efectivamente gastado, tanto en los totales generales como en el detalle mensual y el detalle por inversión.',
    ]
  },
  {
    fecha: '2026-08-29',
    titulo: 'Dashboard Comparativo — El interruptor de Inversiones ahora funciona igual que en el resto del sistema',
    items: [
      'El interruptor "Incluir Inversiones" del Dashboard Comparativo ya no usa el módulo antiguo de Inversiones (que no tenía relación con los productos reales). Ahora suma o quita el presupuesto de Inversión calculado sobre los mismos productos de Agroquímicos, Fertilizantes, Mano de Obra, Servicios, Insumos, Cosecha, Administración y Generales de Campo, según cómo esté clasificado cada uno (Gasto o Inversión), igual que en el Panel Técnico.',
      'Se corrigió que el presupuesto base (sin inversiones) mezclara montos de Gasto e Inversión sin separarlos; ahora el presupuesto "sin inversiones" solo considera productos clasificados como Gasto.',
      'La tabla "Detalle por Categoría" y la tabla "Detalle Mensual por Categoría" ahora también respetan el interruptor: al activarlo, suman el presupuesto de Inversión de cada categoría, y las diferencias y porcentajes se recalculan en base a ese presupuesto ajustado.',
    ]
  },
  {
    fecha: '2026-08-28',
    titulo: 'Dashboard — Kilos Estimados ahora respeta la sucursal seleccionada',
    items: [
      'Se corrigió que "Kilos Est." (y por lo tanto "Costo/Kg") en las tarjetas de "KPI por Frutal / Estado de Desarrollo" mostrara siempre el total de todas las sucursales, sin importar la sucursal elegida en el filtro de arriba.',
      'Ahora los kilos estimados se filtran correctamente por la sucursal seleccionada, igual que la superficie y los costos.',
    ]
  },
  {
    fecha: '2026-08-28',
    titulo: 'Dashboard — Corrección de Kilos Est. y Costo/Kg en cero en tarjetas por Frutal/Estado',
    items: [
      'Se corrigió que las tarjetas de "KPI por Frutal / Estado de Desarrollo" mostraran "-" en Kilos Est. y Costo/Kg para algunas especies, aunque sí tuvieran una estimación de kilos cargada.',
      'Cada especie ahora usa su propia estimación más reciente, en vez de compartir una sola estimación general que a veces correspondía a otra especie.',
    ]
  },
  {
    fecha: '2026-08-28',
    titulo: 'Panel Técnico — Fila "Inversiones" simplificada en Totales Mensuales',
    items: [
      'La fila de referencia "Inversiones" en la tabla "Totales Mensuales" ahora solo se muestra cuando el filtro Operación tiene seleccionadas Gasto e Inversión a la vez.',
      'Si el filtro es solo Gasto o solo Inversión, esa fila ya no aparece, para evitar confusión.',
    ]
  },
  {
    fecha: '2026-08-28',
    titulo: 'Panel Técnico — Eliminada fila fantasma "no aplica" en Estado de Desarrollo',
    items: [
      'Se corrigió que apareciera una fila "no aplica" con todos los valores en cero en la tabla "Estado de Desarrollo", producto de un centro de costo sin superficie asignada usado solo para administración.',
    ]
  },
  {
    fecha: '2026-08-28',
    titulo: 'Panel Técnico — Corrección de descuadre en "Total General" de Totales Mensuales',
    items: [
      'Se corrigió que el "Total General" de la tabla "Totales Mensuales" mostrara un monto distinto al de las tablas "Estado de Desarrollo" y "Totales unificados".',
      'La fila "Inversiones" ahora se marca claramente como referencial y ya no se suma al Total General, para que los tres totales siempre coincidan.',
    ]
  },
  {
    fecha: '2026-08-28',
    titulo: 'Panel Técnico — Administración y Generales Campo en tabla Estado de Desarrollo',
    items: [
      'La tabla "Estado de Desarrollo" del Panel Técnico ahora incluye las columnas Administración y Generales Campo, distribuidas entre especies y estados de desarrollo según la superficie de cada uno.',
      'El Total General de esta tabla ahora coincide siempre con el de las tablas "Totales unificados" y "Totales Mensuales", incluso cuando existen montos de Administración o Generales Campo.',
    ]
  },
  {
    fecha: '2026-08-28',
    titulo: 'Panel Técnico — Selección múltiple en el filtro de Operación',
    items: [
      'El selector "Operación" (Gasto / Inversión) del Panel Técnico ahora permite elegir ambas opciones a la vez, mostrando en las tablas la suma de Gasto e Inversión.',
      'Se puede volver a ver solo Gasto o solo Inversión desactivando la otra opción; siempre debe quedar al menos una seleccionada.',
    ]
  },
  {
    fecha: '2026-08-28',
    titulo: 'Panel Técnico — Corrección de descuadre en tablas al filtrar por Inversión',
    items: [
      'Se corrigió un error donde, al filtrar por Inversión, las tablas "Estado de Desarrollo" y "Gastos por Hectárea" podían mostrar un Total General distinto al de las otras tablas del Panel Técnico.',
      'Esto ocurría cuando un estado de desarrollo tenía montos de Inversión en un módulo (por ejemplo Fertilizantes) pero no en Agroquímicos: la fila no se mostraba, aunque su monto sí se sumaba en el total.',
      'Ahora todas las filas necesarias se muestran correctamente y los totales coinciden en todas las tablas del Panel Técnico.',
    ]
  },
  {
    fecha: '2026-08-28',
    titulo: 'Panel Técnico — Nuevo selector de Gasto/Inversión en todas las tablas',
    items: [
      'Se agregó un selector "Operación" (Gasto / Inversión) junto al selector de Sucursal, en la parte superior del Panel Técnico.',
      'Todas las tablas (Estado de Desarrollo, Gastos por Hectárea, Totales por Nivel 1 y Nivel 2, Totales Mensuales) ahora muestran solo los montos de la operación elegida, en vez de mezclar Gasto e Inversión.',
      'La fila "Inversiones" de la tabla de Totales Mensuales ahora se calcula sumando los registros marcados como Inversión en todos los módulos de presupuesto, igual que en el Dashboard.',
    ]
  },
  {
    fecha: '2026-08-28',
    titulo: 'Dashboard — Los cards de Presupuesto e Inversiones ahora se calculan por Operación',
    items: [
      'El card "Total Presupuesto" ahora suma únicamente los registros marcados con la operación "Gasto" en todos los módulos (Agroquímicos, Fertilizantes, Mano de Obra, Servicios, Insumos, Cosecha, Administración y Generales Campo).',
      'El card "Total Inversiones" ahora suma los registros marcados con la operación "Inversión" en esos mismos módulos, en lugar de depender únicamente del módulo de Inversiones.',
      'El gráfico de torta, el desglose por estado de desarrollo, el gasto por hectárea y los totales mensuales del Dashboard ahora reflejan solo los montos de "Gasto", quedando consistentes con el card de Total Presupuesto.',
    ]
  },
  {
    fecha: '2026-08-28',
    titulo: 'Generales Campo — Nuevo campo "Operación" y formulario rediseñado',
    items: [
      'Se agregó el campo "Operación" para clasificar cada registro de Generales Campo, igual que en los demás módulos de presupuesto.',
      'Se rediseñó por completo la ventana de agregar/editar Generales Campo para que sea más clara y ordenada, con los productos en una tabla compacta y selección de meses mediante botones.',
      'Los campos de Sucursal, Nivel 2, Nivel 3 y Operación quedaron agrupados en la parte superior del formulario.',
    ]
  },
  {
    fecha: '2026-08-28',
    titulo: 'Administración — Formulario rediseñado',
    items: [
      'Se rediseñó por completo la ventana de agregar/editar costos de administración para que sea más clara y ordenada, en línea con el resto de los módulos del sistema.',
      'Los productos ahora se cargan en una tabla compacta más fácil de leer, con selección de meses mediante botones en vez de casilleros.',
      'Los campos de Sucursal, Nivel 2, Nivel 3 y Operación quedaron agrupados en la parte superior del formulario.',
    ]
  },
  {
    fecha: '2026-08-28',
    titulo: 'Administración — Nuevo campo "Operación"',
    items: [
      'Al agregar o editar un costo de administración ahora se debe indicar la operación asociada (por ejemplo "Gasto"), seleccionándola en un nuevo campo del formulario.',
      'El campo viene precargado por defecto con la operación "Gasto" para agilizar la carga.',
      'La tabla de administración y sus exportaciones a Excel/PDF ahora muestran la columna "Operación".',
      'El buscador de la pestaña de edición ahora también encuentra registros por el nombre de su operación.',
    ]
  },
  {
    fecha: '2026-08-28',
    titulo: 'Cosecha — Nuevo campo "Operación"',
    items: [
      'Al agregar o editar un registro de cosecha ahora se debe indicar la operación asociada (por ejemplo "Gasto"), seleccionándola en un nuevo campo del formulario.',
      'El campo viene precargado por defecto con la operación "Gasto" para agilizar la carga.',
      'La tabla de cosecha y sus exportaciones a Excel/PDF ahora muestran la columna "Operación".',
      'El buscador de la pestaña de edición ahora también encuentra registros de cosecha por el nombre de su operación.',
    ]
  },
  {
    fecha: '2026-08-28',
    titulo: 'Insumos — Nuevo campo "Operación"',
    items: [
      'Al agregar o editar un insumo ahora se debe indicar la operación asociada (por ejemplo "Gasto"), seleccionándola en un nuevo campo ubicado junto a Centros de Costo.',
      'El campo viene precargado por defecto con la operación "Gasto" para agilizar la carga.',
      'La tabla de insumos y sus exportaciones a Excel/PDF ahora muestran la columna "Operación".',
      'El buscador de la pestaña de edición ahora también encuentra insumos por el nombre de su operación.',
    ]
  },
  {
    fecha: '2026-08-28',
    titulo: 'Mano de Obra — Nuevo campo "Operación"',
    items: [
      'Al agregar o editar un registro de mano de obra ahora se debe indicar la operación asociada (por ejemplo "Gasto"), seleccionándola en un nuevo campo ubicado junto a Centros de Costo.',
      'El campo viene precargado por defecto con la operación "Gasto" para agilizar la carga.',
      'La tabla de mano de obra y sus exportaciones a Excel/PDF ahora muestran la columna "Operación".',
      'El buscador de la pestaña de edición ahora también encuentra registros por el nombre de su operación.',
    ]
  },
  {
    fecha: '2026-08-28',
    titulo: 'Servicios — Nuevo campo "Operación"',
    items: [
      'Al agregar o editar un servicio ahora se debe indicar la operación asociada (por ejemplo "Gasto"), seleccionándola en un nuevo campo ubicado junto a Centros de Costo.',
      'El campo viene precargado por defecto con la operación "Gasto" para agilizar la carga.',
      'La tabla de servicios y sus exportaciones a Excel/PDF ahora muestran la columna "Operación".',
      'El buscador de la pestaña de edición ahora también encuentra servicios por el nombre de su operación.',
    ]
  },
  {
    fecha: '2026-08-28',
    titulo: 'Fertilizantes — Nuevo campo "Operación"',
    items: [
      'Al agregar o editar un fertilizante ahora se debe indicar la operación asociada (por ejemplo "Gasto"), seleccionándola en un nuevo campo ubicado junto a Centros de Costo.',
      'El campo viene precargado por defecto con la operación "Gasto" para agilizar la carga.',
      'La tabla de fertilizantes y sus exportaciones a Excel/PDF ahora muestran la columna "Operación".',
    ]
  },
  {
    fecha: '2026-08-28',
    titulo: 'Agroquímicos — Nuevo campo "Operación"',
    items: [
      'Al agregar o editar un agroquímico ahora se debe indicar la operación asociada (por ejemplo "Gasto"), seleccionándola en un nuevo campo ubicado junto a Centros de Costo.',
      'El campo viene precargado por defecto con la operación "Gasto" para agilizar la carga.',
      'La tabla de agroquímicos y sus exportaciones a Excel/PDF ahora muestran la columna "Operación".',
    ]
  },
  {
    fecha: '2026-08-27',
    titulo: 'Órdenes de Compra — RUT de la empresa en el PDF',
    items: [
      'El PDF de la orden de compra ahora muestra también el RUT de la empresa pagadora (razón social), no solo su nombre.',
    ]
  },
  {
    fecha: '2026-08-26',
    titulo: 'Órdenes de Compra — El botón Imprimir ahora genera un PDF real',
    items: [
      'Antes el botón "Imprimir" solo abría el diálogo de impresión del navegador. Ahora genera un documento PDF con el detalle completo de la orden (proveedor, productos, totales, centros de costo y observaciones), igual que en Rendiciones de Gastos y Solicitudes de Pago.',
    ]
  },
  {
    fecha: '2026-08-26',
    titulo: 'Inventario — Corrección de sucursal en productos ajustados por nota de crédito',
    items: [
      'Se corrigió un error en el cálculo de inventario: cuando un producto era devuelto o descontado mediante una nota de crédito, el sistema no lograba reconocer a qué sucursal pertenecía, mostrando una fila extra sin sucursal con cantidad incorrecta.',
      'Ahora la sucursal se toma correctamente desde la factura original relacionada con la nota de crédito, dejando los totales de cada sucursal correctos en la vista de Inventario.',
    ]
  },
  {
    fecha: '2026-08-26',
    titulo: 'Órdenes de Aplicación — Nuevo diseño del selector Tipo de Dosis',
    items: [
      'En el formulario de productos (crear/editar orden de aplicación), el selector "Tipo de Dosis" (Por Hectárea / Por 100L) ahora usa el mismo diseño de botones deslizantes que el resto de los selectores del sistema.',
    ]
  },
  {
    fecha: '2026-08-26',
    titulo: 'Detalle de Salidas por Sucursal — Nuevo diseño del selector Consumo/Stock Valorizado',
    items: [
      'El selector "Consumo / Stock Valorizado" ahora usa el mismo diseño de botones deslizantes que el resto de los selectores del sistema.',
    ]
  },
  {
    fecha: '2026-08-26',
    titulo: 'Dashboard Comparativo — Nuevo diseño del selector Facturado/Consumido',
    items: [
      'El selector "Real: Facturado / Consumido" de la tabla "Detalle Mensual por Categoría" ahora usa el mismo diseño de botones deslizantes (con ícono y fondo resaltado en la opción activa) que ya se usa en el Informe de Deuda de Pago de Facturas.',
    ]
  },
  {
    fecha: '2026-08-26',
    titulo: 'Dashboard Comparativo — El Facturado de "Resumen Mensual" no coincidía con "Detalle Mensual por Categoría"',
    items: [
      'Cuando una factura se cargaba con un "mes contable" distinto al mes de su fecha (por ejemplo, una factura fechada a fin de mes pero contabilizada en el mes siguiente), la tabla "Resumen Mensual: Presupuesto vs Costos" y los gráficos la ubicaban en el mes de la fecha, mientras que "Detalle Mensual por Categoría" la ubicaba correctamente en su mes contable.',
      'Ahora ambas vistas (y el detalle que aparece al hacer clic en una barra del gráfico) usan siempre el mes contable de la factura, quedando los montos totalmente consistentes entre sí.',
    ]
  },
  {
    fecha: '2026-08-25',
    titulo: 'Pago de Facturas — Detalle del informe de deuda más ordenado',
    items: [
      'Al desplegar el detalle de facturas dentro del informe de deuda por razón social, ahora se agrupan por mes de vencimiento (o por antigüedad, según la vista elegida), con un subtotal por grupo, en vez de mostrarse todas mezcladas en una sola lista.',
      'Dentro de cada grupo, las facturas quedan ordenadas por fecha de vencimiento.',
    ]
  },
  {
    fecha: '2026-08-25',
    titulo: 'Pago de Facturas — Prioriza facturas vencidas en la vista principal',
    items: [
      'La tabla de Pago de Facturas ahora ordena por defecto según la fecha de vencimiento (las más atrasadas o próximas a vencer primero), en vez de por fecha de carga. Las facturas ya pagadas o anuladas quedan al final.',
      'Se agregó la tarjeta "Vencido" que muestra el monto total actualmente atrasado por pagar, y el botón rápido "Vencidas" para filtrar solo esas facturas.',
      'Se agregaron los campos "Vencimiento Desde" y "Vencimiento Hasta" en Filtros Avanzados, para buscar facturas por rango de fecha de vencimiento (antes solo se podía filtrar por fecha de la factura).',
    ]
  },
  {
    fecha: '2026-08-25',
    titulo: 'Pago de Facturas — El informe de deuda ahora se agrupa por fecha de vencimiento',
    items: [
      'La columna "Mes" del informe de deuda por razón social (y el filtro "Mes") ahora se calculan según el mes de vencimiento de cada factura, en vez del "mes contable" con el que se cargó.',
      'Esto permite ver de forma correcta cuánta deuda vence en los próximos meses, en lugar de que toda aparezca concentrada solo en el mes en que se registró la factura.',
    ]
  },
  {
    fecha: '2026-08-25',
    titulo: 'Pago de Facturas — Ver todos los meses en el informe de deuda',
    items: [
      'En el informe de deuda por razón social, al ver las columnas por "Mes" ahora se puede activar el botón "Ver todos los meses" para mostrar los 12 meses del año (incluso los que no tienen deuda).',
      'Por defecto se mantiene la vista anterior, que solo muestra los meses con deuda registrada.',
    ]
  },
  {
    fecha: '2026-08-24',
    titulo: 'Sistema — Se retiró el asistente de consultas por chat',
    items: [
      'Se quitó el botón flotante de asistente de chat que permitía hacer preguntas sobre los datos del sistema, por motivos de seguridad.',
    ]
  },
  {
    fecha: '2026-08-22',
    titulo: 'Pago de Facturas — Acceso directo desde el menú',
    items: [
      'Se agregó un acceso directo a "Pago de Facturas" en el menú lateral, dentro de la sección "Registro de Gastos".',
      'Se corrigió la alineación e ícono del botón de exportar a Excel en la vista de Pago de Facturas.',
    ]
  },
  {
    fecha: '2026-08-22',
    titulo: 'Pago de Facturas — Corrección del filtro "Parciales"',
    items: [
      'Se corrigió un error donde al filtrar por facturas "Parciales" aparecían facturas que en la tabla se mostraban como "Pagadas" (por una diferencia de centavos al calcular el IVA). Ahora el filtro y el estado mostrado siempre coinciden.',
    ]
  },
  {
    fecha: '2026-08-22',
    titulo: 'Pago de Facturas — Informe de deuda por razón social mejorado',
    items: [
      'Se quitó el botón "Dashboard" de la vista de Pago de Facturas (no llevaba a ningún lado).',
      'El informe de deuda ahora muestra tarjetas de resumen: total adeudado, cantidad de facturas pendientes, la factura vencida más antigua y el proveedor con mayor deuda.',
      'Se agregó la opción de ver la deuda agrupada por antigüedad de vencimiento (al día, 1-30, 31-60, 61-90 y +90 días), con colores que indican el nivel de riesgo.',
      'Se puede alternar entre agrupar el informe por Razón Social o por Proveedor.',
      'Al hacer clic en una fila se despliega el detalle de las facturas individuales que componen ese monto (número, fecha, vencimiento y saldo).',
      'Se agregó un botón para exportar el informe a Excel.',
    ]
  },
  {
    fecha: '2026-08-20',
    titulo: 'Pago de Facturas — Ajuste en el informe de deuda',
    items: [
      'El informe de deuda por razón social ahora respeta los mismos filtros activos en la tabla principal (tipo de pago, proveedor, fechas, búsqueda), evitando que muestre un total distinto al de las tarjetas de resumen.',
    ]
  },
  {
    fecha: '2026-08-20',
    titulo: 'Pago de Facturas — Corrección en tarjetas de resumen',
    items: [
      'Se corrigió la tarjeta "Parciales", que por diferencias de centavos en el cálculo del IVA mostraba montos casi en cero para facturas que en realidad ya estaban pagadas por completo.',
      'Esas facturas ahora se reflejan correctamente como "Pagadas" y los totales de las tarjetas coinciden con el saldo real de cada factura en la tabla.',
    ]
  },
  {
    fecha: '2026-08-20',
    titulo: 'Pago de Facturas — Nuevo informe de deuda por razón social',
    items: [
      'Se agregó el botón "Informe de Deuda" en la vista principal de Pago de Facturas, que abre una tabla resumen con el saldo pendiente de pago agrupado por razón social y mes.',
      'La tabla se puede filtrar por razón social, mes y proveedor para revisar la deuda de forma más específica.',
      'Se incluyen totales por columna y por fila para ver rápidamente el monto adeudado total.',
    ]
  },
  {
    fecha: '2026-08-20',
    titulo: 'Salidas — Columna Observaciones en pestaña Edición',
    items: [
      'La columna "Notas" de la tabla principal de salidas (pestaña Edición) ahora se llama "Observaciones", igual que en la Matriz de Consumo, incluyendo su exportación a Excel.',
    ]
  },
  {
    fecha: '2026-08-20',
    titulo: 'Salidas — Campo Observaciones más ancho al registrar',
    items: [
      'En el formulario de "Registrar salida de producto", el campo Observaciones ahora ocupa todo el ancho de la fila, permitiendo escribir textos más largos con mayor comodidad.',
    ]
  },
  {
    fecha: '2026-08-20',
    titulo: 'Salidas — Columna Observaciones en Matriz de Consumo',
    items: [
      'Se agregó la columna "Observaciones" en la tabla "Matriz de Consumo", justo después de Sucursal, y también en su exportación a Excel.',
    ]
  },
  {
    fecha: '2026-08-18',
    titulo: 'Maquinarias — Corrección de sucursales duplicadas',
    items: [
      'Se corrigió el listado de sucursales del formulario de Maquinaria, que mostraba la misma sucursal repetida cuando existía en más de una temporada.',
    ]
  },
  {
    fecha: '2026-08-17',
    titulo: 'Empresas — Control de módulos por empresa',
    superAdminOnly: true,
    items: [
      'El Super Admin ahora puede elegir, empresa por empresa, qué módulos del sistema puede ver y usar cada una (por ejemplo, deshabilitar "Remuneraciones" o "Producción" para empresas que no lo necesiten).',
      'Se agregó un nuevo botón en la pantalla de Empresas para abrir el listado de módulos y marcar/desmarcar los que cada empresa tiene permitido usar.',
      'Si un módulo está deshabilitado para una empresa, sus usuarios ya no pueden entrar a esa sección aunque escriban la dirección directamente.',
    ]
  },
  {
    fecha: '2026-08-17',
    titulo: 'Nuevo módulo — Solicitudes de Pago',
    items: [
      'Se agregó un nuevo módulo "Solicitudes de Pago" para pedir que se ejecute el pago de una factura o documento a los usuarios encargados.',
      'Al crear una solicitud se puede adjuntar la factura o imagen del comprobante, indicar la fecha, el nivel de urgencia (Normal, Importante o Urgente), un concepto/observaciones, el o los Centros de Costo relacionados, y elegir a qué usuarios se les enviará.',
      'Ahora se pueden adjuntar varios archivos (facturas o comprobantes) a una misma solicitud, no solo uno.',
      'Los usuarios seleccionados reciben un correo con los datos de la solicitud, un PDF de respaldo y un botón para marcarla como gestionada una vez realizado el pago; el primero que la gestione la cierra para todos.',
      'El listado permite filtrar entre "Todas", "Creadas por mí" y "Pendientes para mí", además de ver el estado y quién gestionó cada solicitud.',
      'Se agregó una vista de detalle para cada solicitud (haciendo clic en el folio o en el botón "Ver") y un botón para imprimir/descargar el PDF con los datos de la solicitud.',
    ]
  },
  {
    fecha: '2026-08-17',
    titulo: 'Salidas — Sucursal en el formulario y monto disponible en la lista',
    items: [
      'En la pestaña "Disponible para Salida", el formulario para registrar una salida ahora muestra también la Sucursal de la línea (solo de referencia, no se puede editar).',
      'Se agregó la columna "Monto" en la lista de líneas disponibles, mostrando el valor total del stock disponible de esa línea (precio unitario multiplicado por el stock).',
    ]
  },
  {
    fecha: '2026-08-15',
    titulo: 'Consolidado de Salidas — Ahora también muestra Remuneraciones',
    items: [
      'Se agregó un filtro "Tipo de Gasto" para elegir entre ver solo Gestión (compras), solo Remuneraciones (jornadas, bonos y horas extra del personal) o ambos juntos en la misma tabla.',
      'Cuando se incluyen Remuneraciones, cada registro se muestra distribuido por centro de costo, igual que las salidas de gestión, para poder compararlos y sumarlos en un solo reporte.',
      'Se agregó la columna "Mes" visible directamente en la tabla (antes solo aparecía en el Excel exportado).',
      'El filtro de Tipo de Gasto y la nueva columna Mes también están disponibles al exportar a Excel, tanto en "Exportar Página" como en "Exportar Todo".',
      'La tabla ahora carga por defecto solo los datos de Gestión, para que la vista se abra más rápido; el usuario puede cambiar a Remuneraciones o Todos cuando lo necesite.',
      'Se simplificó el diseño de la tabla: los botones de exportar y limpiar filtros ahora están en la misma fila que los filtros, ocupando menos espacio.',
    ]
  },
  {
    fecha: '2026-08-13',
    titulo: 'Consolidado de Salidas — Filtros por mes, proveedor y niveles',
    items: [
      'El consolidado de salidas ahora incluye filtros por mes, proveedor, nivel 2 y nivel 3 para buscar dentro del total del período, no solo en la página visible.',
      'Los filtros se aplican sobre todo el conjunto de datos de la temporada y equipo activos, y el archivo Excel exportado respeta exactamente ese mismo alcance.',
    ]
  },
  {
    fecha: '2026-08-11',
    titulo: 'Rendiciones — Ahora se puede editar la descripción en cualquier momento',
    items: [
      'La descripción de una rendición de gastos ya se puede editar sin importar el estado en que se encuentre (borrador, enviada, aprobada, etc.), no solo mientras está en borrador.',
    ]
  },
  {
    fecha: '2026-08-11',
    titulo: 'Pagos de Facturas — Facturas cubiertas por una rendición',
    items: [
      'Las facturas vinculadas a una rendición de gastos se muestran como "Pagada" en el listado de Pagos de Facturas, con una etiqueta "RENDICIÓN" que enlaza directo a la rendición correspondiente.',
      'Ya no aparece el botón "Registrar Pago" para estas facturas, ni se pueden encontrar en el buscador al registrar un pago.',
      'Los totales y resúmenes del dashboard de pagos consideran estas facturas como pagadas para que las cifras cuadren correctamente.',
    ]
  },
  {
    fecha: '2026-08-11',
    titulo: 'Rendiciones y Facturas — Evitar duplicados cuando la factura ya fue ingresada',
    items: [
      'Al crear una factura nueva, si el proveedor y N° de documento coinciden con un documento pendiente de una rendición aprobada, el sistema pregunta si deseas vincularla a esa rendición antes de guardar.',
      'En el listado "Importar desde Rendición" de Facturas, cuando un documento de la rendición ya tiene una factura similar cargada en el sistema, ahora se muestra un botón "Vincular" en vez de "Crear Factura", para asociarlo sin generar una factura duplicada.',
      'En el detalle de cada rendición, los documentos pendientes ahora tienen un botón para buscar y vincular manualmente una factura ya existente, evitando que el documento quede pendiente para siempre.',
    ]
  },
  {
    fecha: '2026-08-10',
    titulo: 'Rendiciones de Gastos — Impresión de reporte en PDF',
    items: [
      'Se agregó un botón para imprimir cada rendición en PDF, disponible tanto en el listado (columna Acciones) como dentro del detalle de la rendición.',
      'El reporte incluye los datos generales (número, rendidor, estado, aprobador, descripción), el detalle completo de documentos rendidos y los totales de la rendición (total, contabilizado y pendiente).',
    ]
  },
  {
    fecha: '2026-08-10',
    titulo: 'Remuneraciones — Razón Social por contrato y Centro de Costo obligatorio en tarjas',
    items: [
      'Si un trabajador cambió de contrato con otra razón social durante la temporada, sus rendimientos ahora se asignan a la razón social vigente en cada período, en vez de asignarse todos a la razón social de su contrato más reciente.',
      'En la tabla "Distribución por Parcela según RS Contratante" se agregó la fila "Sin Parcela" para que ningún monto quede fuera del total cuando falte la asignación de centro de costo.',
      'Al registrar una tarja (individual o masiva) ahora es obligatorio indicar al menos un Centro de Costo, salvo en ausencias no pagadas.',
    ]
  },
  {
    fecha: '2026-08-10',
    titulo: 'Salidas — Desglose de Inversiones y orden de tarjetas en Estado de Desarrollo',
    items: [
      'En "Consumos por Estado de Desarrollo", la tarjeta "Sin Inversiones" ahora se muestra primero (izquierda) y "Resumen con Inversiones" a la derecha.',
      'Al activar "Desglose", la tarjeta "Resumen con Inversiones" ahora muestra además cuánto del total de cada estado corresponde específicamente a inversiones, para entender por qué ese total puede ser mayor al card "Total Inversiones" (que solo suma inversiones de toda la temporada).',
    ]
  },
  {
    fecha: '2026-08-10',
    titulo: 'Panel Técnico — Fila de subtotal en tabla Gastos por Hectárea',
    items: [
      'Se agregó la fila de subtotal por especie en la tabla "Gastos por Hectáreas", igual que en "Estado de Desarrollo".',
    ]
  },
  {
    fecha: '2026-08-10',
    titulo: 'Panel Técnico — Columna de Total en tablas de Estado de Desarrollo y Gastos por Hectárea',
    items: [
      'Se agregó/reposicionó la columna "Total" justo después de "Estado de desarrollo" en las tablas "Estado de Desarrollo" y "Gastos por Hectáreas", mostrando la suma de todos los tipos de gasto de cada fila.',
      'También se incluyó el total en los subtotales por especie y en el Total General de la tabla "Estado de Desarrollo".',
    ]
  },
  {
    fecha: '2026-08-07',
    titulo: 'Detalle de Salidas por Sucursal — Filtro de estado de desarrollo no mostraba datos',
    items: [
      'En la tabla "Consumo por Hectárea", al elegir un estado de desarrollo la tabla quedaba vacía por un problema al comparar el estado seleccionado con los datos.',
      'Ahora el filtro funciona correctamente y muestra la información del estado de desarrollo elegido.',
    ]
  },
  {
    fecha: '2026-08-07',
    titulo: 'Documentos Consolidados — Columna Proveedor más ancha',
    items: [
      'En las tablas "Lista" y "Mensual" se ensanchó la columna Proveedor para leer mejor los nombres largos, y se ajustó el ancho de la columna Tipo.',
    ]
  },
  {
    fecha: '2026-08-07',
    titulo: 'Órdenes de Aplicación — Ahora se ven todas las órdenes en una sola lista',
    items: [
      'Se quitó la paginación de la tabla: ahora se muestran todas las órdenes de la temporada con scroll, para que el buscador, el filtro por estado y el ordenamiento funcionen sobre el listado completo y no solo sobre una página a la vez.',
    ]
  },
  {
    fecha: '2026-08-07',
    titulo: 'Órdenes de Aplicación — Filtro por estado y ordenamiento',
    items: [
      'Se agregó un filtro para mostrar rápidamente solo las órdenes con un estado determinado (Pendiente, En Proceso, Completada, Cancelada).',
      'Ahora se puede ordenar la tabla por número de orden o por fecha, haciendo clic en el encabezado de la columna correspondiente.',
    ]
  },
  {
    fecha: '2026-08-07',
    titulo: 'Órdenes de Aplicación — Tabla más prolija',
    items: [
      'La columna de Centros de Costo ahora muestra los nombres en una sola línea separados por comas, en vez de uno debajo del otro, evitando que las filas de la tabla se vean con alturas irregulares.',
    ]
  },
  {
    fecha: '2026-08-07',
    titulo: 'Sistema — Corrección de espacio sobrante en pantallas de celular',
    items: [
      'Se corrigió un problema que hacía que, en celulares, toda la pantalla quedara con un margen vacío no deseado a la derecha.',
      'La barra superior ahora oculta el precio del dólar y el nombre del equipo en pantallas angostas, dejando esa información visible desde tablet hacia arriba.',
    ]
  },
  {
    fecha: '2026-08-07',
    titulo: 'Rendiciones de Gastos — Editar rendición y documentos antes de enviarla',
    items: [
      'Ahora se puede editar la descripción de una rendición mientras esté en estado Borrador.',
      'También se pueden editar los documentos ya agregados (fecha, proveedor, monto, comprobante, etc.) antes de enviar la rendición a aprobación.',
      'Se agregó un botón "Editar" junto a cada documento, tanto en la tabla de escritorio como en las tarjetas de celular.',
    ]
  },
  {
    fecha: '2026-08-07',
    titulo: 'Rendiciones de Gastos — Aviso de carga al subir un documento',
    items: [
      'Al agregar un documento con una foto o PDF pesado, ahora se muestra un indicador de "Subiendo..." con el porcentaje de avance.',
      'Mientras el documento se está subiendo, la ventana no se puede cerrar por error, evitando dudas sobre si el guardado quedó en curso.',
    ]
  },
  {
    fecha: '2026-08-07',
    titulo: 'Rendiciones de Gastos — Ajustes de visualización en celulares',
    items: [
      'Se corrigió que el título y los botones de la parte superior se sobrepusieran en pantallas de celular.',
      'Las ventanas para crear una rendición y para agregar un documento ahora se ven prolijas en el celular, con márgenes y bordes redondeados en vez de ocupar el borde completo de la pantalla.',
    ]
  },
  {
    fecha: '2026-08-07',
    titulo: 'Rendiciones de Gastos — Mejoras en el formulario para agregar documentos',
    items: [
      'Ahora se puede crear un proveedor nuevo directamente desde el formulario de agregar documento, sin salir de la rendición.',
      'El campo "Producto / Concepto" es más ancho para escribir con más comodidad.',
      'El formulario se adapta mejor a pantallas de celular, ocupando toda la pantalla para facilitar el ingreso.',
      'Las fotos de comprobantes se optimizan automáticamente antes de subirlas, reduciendo su peso sin perder legibilidad.',
    ]
  },
  {
    fecha: '2026-08-06',
    titulo: 'Notas de Crédito/Débito — El mes contable no se mostraba en el detalle de la nota',
    items: [
      'En la vista de detalle de una nota de crédito/débito, el campo "Mes Contable" siempre aparecía vacío.',
      'Ahora se completa automáticamente según la fecha de la nota (tanto para las notas nuevas como para las ya existentes) y se muestra correctamente en el detalle.',
    ]
  },
  {
    fecha: '2026-08-06',
    titulo: 'Dashboard Comparativo — Notas de crédito/débito no se descontaban en el Detalle Mensual por Categoría',
    items: [
      'En "Detalle Mensual por Categoría", el monto Real (Facturado) no estaba descontando las notas de crédito ni sumando las de débito, por lo que el total podía salir más alto que el mostrado en el Resumen Mensual de Presupuesto vs Costos.',
      'Ahora las notas de crédito/débito se aplican correctamente mes a mes en esa tabla, quedando consistente con el resto del dashboard.',
    ]
  },
  {
    fecha: '2026-08-06',
    titulo: 'Documentos Consolidados — Notas de Crédito/Débito no aparecían al filtrar por sucursal',
    items: [
      'En "Documentos Consolidados", al filtrar por una sucursal específica, las notas de crédito y débito desaparecían de las tablas (Resumen, Lista y Mensual) aunque sí correspondían a esa sucursal.',
      'Ahora el sistema identifica correctamente la sucursal de cada nota: para notas de débito usa la sucursal indicada en la nota, y para notas de crédito usa la sucursal de la factura original a la que hace referencia.',
    ]
  },
  {
    fecha: '2026-08-06',
    titulo: 'Dashboard Comparativo — Selector Facturado/Consumido en Detalle Mensual por Categoría',
    items: [
      'En la tabla "Detalle Mensual por Categoría" ahora se puede elegir si la columna "Real" muestra el monto Facturado (como antes) o el Consumido (salidas de bodega).',
      'Se agregó un aviso e ícono de ayuda que explican que Facturado y Consumido usan criterios de clasificación y de reparto por razón social distintos, por lo que algunas categorías pueden variar entre ambas vistas.',
      'El consumido se calcula bajo demanda solo al seleccionarlo, para no afectar el tiempo de carga habitual de la página.',
    ]
  },
  {
    fecha: '2026-08-05',
    titulo: 'Reportes de Remuneraciones — Corrección del Total Líquido en Resumen Liquidación',
    items: [
      'En la pestaña "Resumen Liquidación", la columna "Total Líquido" ahora también descuenta los "Otros Descuentos" de cada trabajador, además de los anticipos.',
      'El total general de la tabla y la exportación a Excel quedan igualmente corregidos.',
    ]
  },
  {
    fecha: '2026-08-04',
    titulo: 'Dashboard Comparativo — Corrección de montos en Generales Campo y Administración al filtrar por razón social',
    items: [
      'Al filtrar el dashboard comparativo por una razón social específica, los montos de "Generales Campo" y "Administración" no coincidían con lo cargado originalmente para esa sucursal.',
      'Ahora estos montos se calculan según la sucursal real de cada registro, buscando a qué razón social pertenece esa sucursal a través de sus centros de costo, en lugar de repartir un porcentaje general del equipo.',
      'Los registros sin sucursal asignada siguen mostrándose siempre, igual que antes.',
    ]
  },
  {
    fecha: '2026-08-03',
    titulo: 'Dashboard Comparativo — Nueva tabla de Detalle Mensual por Categoría',
    items: [
      'Se agregó una tabla nueva que muestra, mes a mes, el Presupuesto, el Real (Facturado + Remuneraciones) y la Diferencia de cada categoría.',
      'Incluye un filtro para elegir qué meses ver (uno o varios a la vez), mostrando cada mes elegido en su propio grupo de columnas.',
      'Las categorías se organizan en un árbol: Nivel 1 aparece cerrado por defecto y se puede desplegar hasta Nivel 2 y Nivel 3 haciendo clic.',
      'Al elegir más de un mes, se agrega al final una columna de "Total selección" con la suma de Presupuesto, Real y Diferencia de todos los meses elegidos.',
    ]
  },
  {
    fecha: '2026-08-03',
    titulo: 'Dashboard Comparativo — Diferencia vs Consumido ahora descuenta Remuneraciones',
    items: [
      'En la tabla "Resumen Mensual: Presupuesto vs Costos", la fila de Diferencia contra Consumido no restaba las Remuneraciones del mes, mostrando un resultado más alto de lo real.',
      'Ahora esa fila descuenta las Remuneraciones igual que la fila de Diferencia contra Facturado, quedando ambas consistentes.',
    ]
  },
  {
    fecha: '2026-08-03',
    titulo: 'Dashboard Comparativo — Remuneraciones distribuidas correctamente en Detalle por Categoría',
    items: [
      'La columna "Remun." de la tabla "Detalle por Categoría" mostraba todo el monto de remuneraciones amontonado en una sola subfamilia (Nivel 3) en vez de distribuirlo entre las categorías reales donde se generó.',
      'Ahora cada monto de remuneraciones aparece en la fila exacta de Nivel 1/Nivel 2/Nivel 3 que le corresponde, igual que Presupuestado, Facturado y Consumido.',
    ]
  },
  {
    fecha: '2026-08-03',
    titulo: 'Dashboard Comparativo — Detalle correcto al hacer clic en Remuneraciones',
    items: [
      'Al hacer clic en la barra de Remuneraciones del gráfico mensual, ahora se muestra el detalle real de remuneraciones del mes (agrupado por rubro y categoría), en lugar de mostrar por error los datos de Consumos.',
      'Se agregó la etiqueta "Remuneraciones" y su propio color en el título y la tabla de detalle, para diferenciarla claramente de Facturado y Consumos.',
    ]
  },
  {
    fecha: '2026-08-03',
    titulo: 'Inventario — Nuevos filtros por Nivel 1 y Nivel 2',
    items: [
      'Se agregaron dos nuevos filtros (Nivel 1 y Nivel 2) junto al de Sucursal en las pestañas Inventario, Inventario Valorizado y Kardex.',
      'El filtro de Nivel 2 se ajusta automáticamente según el Nivel 1 elegido, mostrando solo las categorías relacionadas.',
    ]
  },
  {
    fecha: '2026-08-03',
    titulo: 'Panel Técnico — Nuevo filtro por Sucursal',
    items: [
      'Se agregó un selector de Sucursal en la parte superior del Panel Técnico que permite ver toda la información (tablas, totales y montos mensuales) filtrada por una sucursal específica o por todas en conjunto.',
      'Al elegir una sucursal, se actualizan de forma coherente todas las secciones de la vista: totales por rubro, estado de desarrollo, gasto por hectárea y totales de administración/campo.',
    ]
  },
  {
    fecha: '2026-07-31',
    titulo: 'Salidas — Tarjetas y filtro de sucursal corregidos',
    items: [
      'Las tarjetas de monto por sucursal (arriba de la pestaña Edición) ahora reflejan la sucursal real del cuartel donde se consumió, repartiendo el monto proporcionalmente cuando una salida se usó en cuarteles de distintas sucursales.',
      'El filtro de sucursal de la pestaña Edición ahora busca por la sucursal del cuartel en vez de la sucursal indicada al ingresar la factura.',
      'Se quitó la columna "Sucursal" de la tabla de Edición, ya que una misma salida puede repartirse entre cuarteles de más de una sucursal (esa información ahora se ve reflejada en las tarjetas y el filtro).',
    ]
  },
  {
    fecha: '2026-07-31',
    titulo: 'Detalle de Salidas por Sucursal — Corrección en el criterio de sucursal',
    items: [
      'La tabla de montos ahora asigna cada consumo a la sucursal real del cuartel (centro de costo) donde se usó, en vez de la sucursal indicada al ingresar la factura de compra.',
      'Cuando un consumo se reparte entre cuarteles de distintas sucursales, el monto se divide proporcionalmente según la superficie de cada uno, igual que en la vista por hectárea.',
      'Se corrigió además el cálculo de combustibles, que antes no se estaba sumando correctamente en la vista por hectárea.',
    ]
  },
  {
    fecha: '2026-07-31',
    titulo: 'Detalle de Salidas por Sucursal — Nueva vista de gasto por hectárea',
    items: [
      'Se agregó una tabla de "Consumo por Hectárea" que muestra el gasto dividido por la superficie cultivada, para comparar de forma justa entre sucursales de distinto tamaño.',
      'Incluye un filtro por estado de desarrollo (producción, año 2, administración, etc.) y permite ver una o varias sucursales al mismo tiempo, igual que la tabla de montos.',
    ]
  },
  {
    fecha: '2026-07-31',
    titulo: 'Detalle de Salidas por Sucursal — Comparación entre sucursales',
    items: [
      'El filtro de sucursal ahora permite seleccionar varias sucursales a la vez.',
      'Al elegir más de una sucursal, la tabla muestra el monto de cada una en columnas separadas para comparar fácilmente, en vez de sumarlas en un solo total.',
    ]
  },
  {
    fecha: '2026-07-31',
    titulo: 'Reportes de Remuneraciones — Corrección en descarga de Excel',
    items: [
      'Se corrigió un error en la Nómina de Pago y en Anticipos donde el botón "Excel" descargaba un archivo que no se abría correctamente como planilla.',
    ]
  },
  {
    fecha: '2026-07-30',
    titulo: 'Nuevo Dashboard — Detalle de Salidas por Sucursal',
    items: [
      'Se agregó un nuevo dashboard que permite analizar el consumo y el stock valorizado agrupados por sucursal.',
      'Muestra una tarjeta por sucursal con el monto consumido y el valor del stock disponible.',
      'Incluye una tabla que permite ver el monto por Área (Nivel 1), y abrirla para ver el detalle por Categoría (Nivel 2) y Subcategoría (Nivel 3), filtrando por una sucursal específica si se desea.',
    ]
  },
  {
    fecha: '2026-07-30',
    titulo: 'Inventario — Nueva pestaña "Inventario Valorizado"',
    items: [
      'Se agregó la pestaña "Inventario Valorizado", que muestra el valor en dinero del stock disponible de cada producto (cantidad × precio de costo), además de la cantidad y el precio promedio.',
      'El valor se calcula considerando el costo real de compra de cada lote (factura o nota de débito) y descuenta correctamente devoluciones y descuentos por notas de crédito, igual que en el Kardex.',
      'Se agregaron cards con el valor total del inventario y el valor por cada sucursal.',
      'La pestaña "Edición" del Inventario se renombró a "Inventario" para mayor claridad.',
      'Se quitaron las pestañas "Gastos por Hectárea" y "Detalle de compra" del Inventario, que no tenían contenido.',
    ]
  },
  {
    fecha: '2026-07-30',
    titulo: 'Salidas — Monto total por sucursal en Matriz de Consumo',
    items: [
      'En la vista de Salidas, junto al card "Total Neto Salidas" ahora se muestra un card por cada sucursal con su monto total consumido.',
      'Los montos por sucursal respetan los filtros aplicados y suman exactamente el total neto.',
    ]
  },
  {
    fecha: '2026-07-30',
    titulo: 'Comparativo de salidas — Consumido coherente con el dashboard de salidas',
    items: [
      'Al filtrar por razón social, el "consumido" del comparativo (resumen, gráfico mensual y detalle por categoría) ahora usa el mismo criterio que el dashboard de salidas: la razón social del centro de costo donde se cargó cada consumo, repartido de forma proporcional.',
      'Antes el comparativo calculaba el consumido según la razón social de la factura, por lo que al filtrar mostraba un monto distinto al del dashboard de salidas; ahora ambos coinciden exactamente.',
      'El "facturado" del comparativo se mantiene según la razón social de la factura, ya que representa lo comprado y no lo consumido.',
    ],
  },
  {
    fecha: '2026-07-29',
    titulo: 'Dashboard de salidas — Montos correctos al filtrar por razón social',
    items: [
      'Al filtrar por razón social, las tarjetas de consumos (Total Consumido, Gastos, Inversiones, por nivel y por proyecto) ahora muestran solo la parte del consumo que corresponde a los centros de costo de esa razón social.',
      'Antes, un consumo repartido entre centros de costo de distintas razones sociales sumaba su monto completo en cada una, inflando los totales; ahora se reparte de forma proporcional y los totales cuadran con el desglose por estado de desarrollo.',
      'Sin filtro de razón social, los montos siguen mostrando el total completo de cada consumo, como antes.',
    ],
  },
  {
    fecha: '2026-07-29',
    titulo: 'Dashboard de salidas — Razón social según centro de costo',
    items: [
      'Al filtrar el dashboard de salidas por razón social, los consumos ahora se agrupan por la razón social del centro de costo donde se cargó cada consumo, no por la de la factura.',
      'Esto refleja correctamente los casos en que una compra de una razón social se consume en centros de costo de otra razón social.',
      'Las tarjetas de "Detalle de Compras" (Total Facturas, Notas de Débito, Notas de Crédito y Total Compras) siguen mostrándose según la razón social de la factura.',
    ],
  },
  {
    fecha: '2026-07-29',
    titulo: 'Tablero — Generales Campo y Administración por sucursal',
    items: [
      'Al filtrar el tablero por una sucursal, los montos de "Generales Campo" y "Administración" ahora muestran el valor real de esa sucursal, coincidiendo con la vista de Generales Campo.',
      'Se corrigió un cálculo que repartía estos montos por superficie y mostraba un total menor al real.',
    ],
  },
  {
    fecha: '2026-07-29',
    titulo: 'Rendiciones — Producto en el correo de aprobación',
    items: [
      'El correo que se envía al aprobador ahora incluye una columna con el producto de cada documento, antes de la descripción.',
    ],
  },
  {
    fecha: '2026-07-29',
    titulo: 'Facturas — Importar rendición trae el producto',
    items: [
      'Al importar un documento desde una rendición de gastos, ahora se completa automáticamente el producto en la nueva factura.',
      'Si el producto ya existe en tu catálogo, se selecciona el producto existente (con su unidad) en vez de crear uno nuevo.',
    ],
  },
  {
    fecha: '2026-07-29',
    titulo: 'Rendiciones — Campos obligatorios al agregar documento',
    items: [
      'Al agregar un documento a una rendición, ahora es obligatorio completar Monto, Tipo de Documento, Nº de Documento y Producto, además del Proveedor.',
      'Si falta algún dato, el sistema avisa qué campos debe completar antes de guardar.',
    ],
  },
  {
    fecha: '2026-07-28',
    titulo: 'Estimaciones — Filtro y columna por sucursal',
    items: [
      'Se agregó un selector de sucursal que filtra las variedades por cuartel mostradas en la tabla de estimaciones.',
      'La tabla y la exportación a Excel ahora incluyen una columna con la sucursal de cada cuartel.',
      'Los indicadores (total de kilos, promedio kg/ha, superficie y registros) se ajustan a la sucursal elegida. La opción "Todas las sucursales" muestra todo como antes.',
    ]
  },
  {
    fecha: '2026-07-28',
    titulo: 'Presupiuesto - Gestión por Hectárea — Filtro por sucursal',
    items: [
      'Se agregó un selector de sucursal que filtra todas las tablas, gráficos e indicadores del dashboard de gestión por hectárea.',
      'Al elegir una sucursal, tanto los costos como las superficies se ajustan a esa sucursal para que el costo por hectárea sea correcto.',
      'La opción "Todas" muestra la información consolidada como antes.',
    ]
  },
  {
    fecha: '2026-07-28',
    titulo: 'Facturas — Crear proveedor con cuenta bancaria',
    items: [
      'Al crear un proveedor desde la pantalla de Facturas, ahora el selector de banco carga correctamente las opciones.',
      'También es posible registrar las cuentas bancarias del proveedor (banco, tipo de cuenta y número) directamente desde esa ventana, igual que en el módulo de Proveedores.',
    ]
  },
  {
    fecha: '2026-07-27',
    titulo: 'Generales Campo y Administración — Asignación por sucursal',
    items: [
      'Al registrar un gasto de Generales Campo o Administración, ahora es posible asignarle una sucursal específica.',
      'Si se asigna sucursal, el costo por hectárea se calcula solo sobre la superficie de esa sucursal. Si no se asigna, el prorrateo sigue siendo global como antes.',
      'Los registros existentes no se ven afectados y continúan funcionando de forma global.',
    ]
  },
  {
    fecha: '2026-07-27',
    titulo: 'Panel principal — Estimación y costo por kilo por especie',
    items: [
      'La estimación de kilos y el costo por kilo (cosecha y total) ahora se muestran en un recuadro por cada especie con datos, en lugar de un único bloque donde solo aparecía una especie.',
      'Cada recuadro tiene su propio selector de estimación con únicamente las etapas disponibles para esa especie, y parte mostrando su estimación más reciente.',
    ]
  },
  {
    fecha: '2026-07-27',
    titulo: 'Proveedores — Se evitan RUT duplicados',
    items: [
      'Al crear o editar un proveedor, el sistema ya no permite registrar un RUT que ya exista en tu equipo.',
      'Si intentas guardar un RUT repetido, se muestra un aviso indicando que ya existe un proveedor con ese RUT.',
    ]
  },
  {
    fecha: '2026-07-20',
    titulo: 'Pago de Facturas — Cuenta bancaria del proveedor',
    items: [
      'Al registrar o editar un pago, ahora se puede seleccionar a qué cuenta bancaria del proveedor se pagó.',
      'Si el proveedor tiene varias cuentas, se eligen desde una lista (Banco • Tipo • N° de cuenta); si no tiene ninguna, el pago se registra igual.',
      'La cuenta pagada queda guardada y se muestra en el detalle de pagos de cada factura.',
      'La exportación a Excel incluye la cuenta del proveedor en columnas separadas: Banco, Tipo de cuenta y N° de cuenta.',
    ]
  },
  {
    fecha: '2026-07-20',
    titulo: 'Proveedores — Cuentas bancarias',
    items: [
      'Ahora cada proveedor puede tener una o varias cuentas bancarias.',
      'Al crear o editar un proveedor se pueden agregar y quitar cuentas, indicando banco, tipo de cuenta y número de cuenta.',
      'Las cuentas son opcionales; un proveedor puede quedar sin ninguna.',
    ]
  },
  {
    fecha: '2026-07-20',
    titulo: 'Pago de Facturas — Aviso de notas de crédito/débito',
    items: [
      'La tabla de facturas ahora muestra un distintivo cuando una factura tiene notas de crédito (NC) o débito (ND) asociadas, con el detalle al pasar el mouse.',
      'El "Saldo" de cada factura ahora considera automáticamente las notas: descuenta las notas de crédito y suma las de débito, mostrando siempre el monto real por pagar.',
      'Las facturas anuladas por una nota de crédito se marcan claramente como "ANULADA", su saldo queda en $0 y ya no se pueden pagar por error.',
      'Se agregó un indicador "Anuladas" en el resumen superior y un filtro rápido para verlas.',
      'Al registrar un pago, las facturas anuladas ya no aparecen disponibles para seleccionar.',
    ]
  },
  {
    fecha: '2026-07-20',
    titulo: 'Proveedores — Protección al eliminar',
    items: [
      'Ahora no es posible eliminar un proveedor que tenga facturas, órdenes de compra, notas de crédito/débito o rendiciones de gastos asociadas.',
      'Al intentar borrarlo, se muestra una alerta indicando exactamente qué documentos lo impiden y cuántos, evitando la pérdida accidental de información.',
    ]
  },
  {
    fecha: '2026-07-13',
    titulo: 'Tablero — Filtro por sucursal',
    items: [
      'Se agregó un selector de sucursal en el tablero principal. Al seleccionar una sucursal, todos los totales, gráficos y tablas se actualizan mostrando solo los datos de los cuarteles de esa sucursal.',
      'Los costos de Administración y Generales Campo se prorratean automáticamente según la proporción de superficie de la sucursal seleccionada.',
      'Los indicadores por rubro (gráfico de gauges), los totales por especie y la tabla de resumen ahora respetan correctamente el filtro de sucursal.',
      'Se corrigió que las tarjetas de total por frutal mostraban "Fruta 1", "Fruta 2" en vez del nombre real del frutal.',
      'La opción "Todas" muestra el consolidado completo sin filtro.',
    ]
  },
  {
    fecha: '2026-07-10',
    titulo: 'Mano de Obra — Filtro por sucursal en pestañas Detalles y Gastos por Hectárea',
    items: [
      'Se agregó el selector de sucursal en las pestañas Detalles y Gastos por Hectárea, permitiendo filtrar los centros de costo y sus datos por sucursal.',
    ]
  },
  {
    fecha: '2026-07-10',
    titulo: 'Cosecha — Filtro por sucursal en pestañas Detalles y Gastos por Hectárea',
    items: [
      'Se agregó el selector de sucursal en las pestañas Detalles y Gastos por Hectárea, permitiendo filtrar los centros de costo y sus datos por sucursal.',
    ]
  },
  {
    fecha: '2026-07-10',
    titulo: 'Servicios — Filtro por sucursal en pestañas Detalles y Gastos por Hectárea',
    items: [
      'Se agregó el selector de sucursal en las pestañas Detalles y Gastos por Hectárea, permitiendo filtrar los centros de costo y sus datos por sucursal.',
    ]
  },
  {
    fecha: '2026-07-10',
    titulo: 'Insumos — Filtro por sucursal en pestañas Detalles y Gastos por Hectárea',
    items: [
      'Se agregó el selector de sucursal en las pestañas Detalles y Gastos por Hectárea, permitiendo filtrar los centros de costo y sus datos por sucursal.',
    ]
  },
  {
    fecha: '2026-07-10',
    titulo: 'Fertilizantes — Filtro por sucursal en pestañas Detalles y Gastos por Hectárea',
    items: [
      'Se agregó el selector de sucursal en las pestañas Detalles y Gastos por Hectárea, permitiendo filtrar los centros de costo y sus datos por sucursal.',
    ]
  },
  {
    fecha: '2026-07-10',
    titulo: 'Agroquímicos — Filtro por sucursal en pestaña Detalles',
    items: [
      'Se agregó el selector de sucursal en la pestaña Detalles, permitiendo filtrar los centros de costo y sus datos por sucursal.',
    ]
  },
  {
    fecha: '2026-07-09',
    titulo: 'Insumos — Tabla sin límite de registros',
    items: [
      'La tabla de insumos ahora muestra todos los registros sin límite ni paginación.',
    ]
  },
  {
    fecha: '2026-07-09',
    titulo: 'Pago de Facturas — Mejora en exportación Excel',
    items: [
      'El Excel ahora muestra una fila por cada pago registrado, permitiendo ver el banco utilizado en cada transacción.',
      'Se agregaron las columnas RUT Proveedor, Banco, Método de Pago, Fecha de Pago, Monto Pagado y N° de Transacción.',
      'Las facturas sin pagos siguen apareciendo en el listado con los campos de pago en blanco.',
    ]
  },
  {
    fecha: '2026-07-08',
    titulo: 'Facturas — Columna Mes en exportación Excel',
    items: [
      'Se agregó la columna "Mes" (mes contable) al Excel descargable desde el listado de facturas.',
    ]
  },
  {
    fecha: '2026-07-06',
    titulo: 'Combustible — Monto gastado por maquinaria en análisis de promedios',
    items: [
      'En la pestaña "Promedios" del análisis de consumo de combustible, cada maquinaria ahora muestra el monto total gastado en dinero (pesos), calculado en base al precio unitario de cada factura desde la que se consumió el combustible.',
      'También se muestra el precio promedio por litro, calculado dividiendo el monto total entre los litros efectivamente consumidos.',
    ]
  },
  {
    fecha: '2026-06-30',
    titulo: 'Presupuesto — Mejoras en tabla de edición (6 módulos)',
    items: [
      'En los módulos de Agroquímicos, Fertilizantes, Mano de Obra, Insumos, Servicios y Cosecha: la tabla de edición ahora muestra el número de registro (#) para identificar y ordenar cada fila.',
      'Se agregó la columna "Meses" mostrando los meses asignados a cada producto. Si son muchos, se truncan y se pueden expandir todos con un botón en el encabezado de la columna.',
      'Se agregó la columna "Centros de Costo" con el mismo comportamiento de expansión desde el encabezado.',
      'El precio unitario ahora se muestra con separador de miles y centrado.',
      'Se agregó una fila de totales al pie de la tabla con el conteo de registros visibles y la suma de precios unitarios.',
      'Se agregó el monto total del presupuesto junto al buscador, con un tooltip explicando cómo se calcula.',
      'El encabezado de la tabla ya no se vuelve transparente al hacer scroll; ahora mantiene un fondo sólido.',
      'La fila de totales al pie de la tabla permanece siempre visible al hacer scroll.',
    ]
  },
  {
    fecha: '2026-06-30',
    titulo: 'Salidas — Resaltado de fila en Matriz de Consumo',
    items: [
      'En la tabla "Matriz de Consumo", al hacer clic en una fila se resalta en amarillo para facilitar su seguimiento horizontal en tablas anchas. Hacer clic nuevamente la deselecciona.',
    ]
  },
  {
    fecha: '2026-06-26',
    titulo: 'Facturas — Razón Social en tabla y exportación',
    items: [
      'Se agregó la columna "Razón Social" en la tabla de facturas, mostrando la empresa que realizó la compra.',
      'La exportación a Excel también incluye ahora la Razón Social de cada factura.',
    ]
  },
  {
    fecha: '2026-06-17',
    titulo: 'Facturas — Cards de resumen por estado de pago',
    items: [
      'Se agregaron 4 cards informativos en la vista de pagos de facturas: Total, Pendientes, Parciales y Pagadas.',
      'Cada card muestra la cantidad de facturas y el monto correspondiente a ese estado.',
      'Los cards son clickeables y filtran la tabla directamente al hacer clic en ellos.',
    ]
  },
  {
    fecha: '2026-06-17',
    titulo: 'Facturas — Filtro por forma de pago (Crédito / Contado)',
    items: [
      'En el módulo de pagos de facturas, se agregó un selector de forma de pago (Crédito / Contado) visible en la barra principal.',
      'Por defecto, la tabla muestra solo las facturas de tipo Crédito.',
      'Se puede cambiar a "Contado" o a "Todos" para ver todas las facturas.',
    ]
  },
  {
    fecha: '2026-06-12',
    titulo: 'Combustibles — Filtro por sucursal en análisis de consumo',
    items: [
      'En el análisis de consumo de combustible, pestaña "Promedios", se agregó un selector de sucursal para filtrar las maquinarias por sucursal asignada.',
      'En la pestaña "Gráficos", se agregó el mismo filtro: el gráfico de barras y el ranking de maquinarias muestran solo las de la sucursal seleccionada.',
      'En la pestaña "Stock Disponible", se agregó filtro por sucursal en la sección de estanques, filtrando tanto las cards visuales como la tabla detallada.',
      'Cada card de maquinaria en "Promedios" y "Gráficos" muestra la sucursal a la que pertenece.',
      'Los filtros aparecen solo cuando hay elementos de más de una sucursal.',
    ],
  },
  {
    fecha: '2026-06-12',
    titulo: 'Gestión Diaria — Nuevo reporte "Por Labor"',
    items: [
      'Se agregó una nueva vista "Por Labor" en la sección de Reportes del mes.',
      'Muestra todas las tarjas del mes agrupadas por tipo de labor, con las columnas: Labor, Nivel 3, Nombre, Fecha, Trato, Tarifa, Cant., Monto, JH, Bono y P.Obj.',
      'Cada grupo de labor incluye un subtotal y al final se muestra el total general del mes.',
    ],
  },
  {
    fecha: '2026-06-12',
    titulo: 'Salidas — Buscador con botón y carga más rápida',
    items: [
      'En las pestañas "Edición", "Matriz de Consumo" y "Matriz de Consumo por Hectárea", la búsqueda ahora se aplica al presionar el botón Buscar o la tecla Enter, en lugar de filtrar con cada letra, lo que hace la pantalla más fluida.',
      'Se agregó un botón para limpiar la búsqueda rápidamente en esas pestañas.',
      'Se corrigió la búsqueda en las pestañas de Matriz de Consumo, que no estaba aplicando el texto ingresado.',
      'Estas tres pestañas ahora muestran los primeros 200 registros y un botón "Ver más" para cargar el resto, agilizando la apertura cuando hay muchas salidas. Los totales siguen considerando todos los registros.',
    ],
  },
  {
    fecha: '2026-06-12',
    titulo: 'Salidas — Buscador con botón y carga progresiva',
    items: [
      'En la pestaña "Disponible para Salida", la búsqueda ahora se aplica al presionar el botón Buscar o la tecla Enter, en lugar de filtrar con cada letra, lo que hace la pantalla más fluida.',
      'Se agregó un botón para limpiar la búsqueda rápidamente.',
      'La tabla ahora muestra las primeras 200 filas y un botón "Ver más" para cargar el resto por bloques, evitando que la pantalla se vuelva lenta con muchos registros.',
    ],
  },
  {
    fecha: '2026-06-12',
    titulo: 'Facturas y Notas de Crédito — Corrección de stock disponible',
    items: [
      'Se corrigió un problema por el cual, al editar una factura que tenía notas de crédito, esas notas dejaban de descontar el stock y los productos volvían a aparecer como disponibles para salida.',
      'Ahora las líneas de una factura que tengan una nota de crédito asociada quedan protegidas al editar la factura, evitando que se pierda el vínculo.',
      'Si se intenta quitar un producto que tiene una nota de crédito asociada, el sistema lo impide e indica el número de la nota.',
    ],
  },
  {
    fecha: '2026-06-11',
    titulo: 'Facturas y Dashboard de Inversiones — Mejoras generales',
    items: [
      'Al eliminar una factura con salidas registradas, ahora el sistema muestra cuántas salidas tiene y permite eliminarlas todas junto con la factura, con advertencia de que la información no se puede recuperar.',
      'Al editar una factura, ahora es posible agregar nuevas líneas de productos aunque existan otras líneas del mismo producto con salidas registradas.',
      'La tabla de facturas ahora carga más rápido: las primeras 100 filas se muestran de inmediato y el botón "Ver más" carga el resto sin bloquear la pantalla.',
      'Las columnas Rendición y Digitado por se movieron al final de la tabla de facturas.',
      'Se agregaron índices en la base de datos para las tablas de facturas, salidas y notas de crédito/débito, mejorando la velocidad de carga.',
      'En el Dashboard de Inversiones se agregó una nueva tabla que muestra el detalle de las salidas de inversión organizadas por Inversión → Nivel 3 → Nivel 2 → Producto, con filas expandibles y botones para expandir/colapsar todo.',
      'La tabla de detalle por inversión del Dashboard de Inversiones fue rediseñada con un estilo visual más consistente con el resto del sistema.',
    ]
  },
  {
    fecha: '2026-06-10',
    titulo: 'Fertilizantes — Nuevo formulario de ingreso y edición',
    items: [
      'El formulario de creación y edición de fertilizantes fue rediseñado con un formato de tabla compacta, igual al de Agroquímicos.',
      'Ahora se pueden ingresar varios productos a la vez sin que el modal ocupe tanto espacio vertical.',
      'La selección de meses se hace con botones rápidos que ocupan mucho menos espacio.',
      'Los modales se amplían para aprovechar mejor el ancho de la pantalla.',
    ]
  },
  {
    fecha: '2026-06-10',
    titulo: 'Dashboard de Salidas — Filtro multiselección de Razón Social',
    items: [
      'El filtro de Razón Social ahora permite seleccionar una o varias razones sociales al mismo tiempo desde un desplegable de selección múltiple.',
      'Al seleccionar varias razones sociales, todos los datos del dashboard se filtran en conjunto para las razones sociales elegidas.',
    ]
  },
  {
    fecha: '2026-06-09',
    titulo: 'Gestión Diaria — Registro masivo de tarjas por fechas',
    items: [
      'Nuevo botón "Masivo por fechas" en la gestión diaria de tarjas.',
      'Permite registrar la misma configuración de labor, jornada, centros de costo y bono para N colaboradores en múltiples fechas del mes de forma simultánea.',
      'Selector visual de días del mes con atajo para marcar todos los días hábiles de una vez.',
      'Las fechas donde ya exista una tarja registrada se omiten automáticamente para evitar duplicados.',
    ],
  },
  {
    fecha: '2026-06-09',
    titulo: 'Temporadas — Bloqueo de temporadas pasadas',
    items: [
      'Se puede bloquear una temporada para evitar ingresar o modificar datos en ella por error.',
      'Cuando una temporada está bloqueada, los botones de creación y edición quedan deshabilitados en todos los módulos del sistema.',
      'Se muestra una etiqueta "Bloqueada" en la barra superior cuando la temporada activa está bloqueada.',
      'Desde la pantalla de Temporadas se puede bloquear o desbloquear cada temporada con un botón de candado.',
      'El bloqueo también protege a nivel de servidor, impidiendo cualquier escritura aunque se intente por otros medios.',
    ]
  },
  {
    fecha: '2026-06-06',
    titulo: 'Presupuestos — Filtro por Razón Social en módulos productivos',
    items: [
      'Se agrega el selector de Razón Social en las pestañas "Detalles" y "Gasto por Hectárea" de Fertilizantes, Mano de Obra, Servicios, Cosecha e Insumos.',
      'Al elegir una razón social, el listado de centros de costo y la tabla se filtran para mostrar únicamente los centros asociados a esa razón social.',
      'Si se cambia la razón social y el centro de costo seleccionado ya no pertenece a ella, la selección de centro de costo se limpia automáticamente.',
    ]
  },
  {
    fecha: '2026-06-06',
    titulo: 'Agroquímicos — Filtro por Razón Social',
    items: [
      'Se agrega un selector de Razón Social en las pestañas "Detalles" y "Gasto por Hectárea" de Agroquímicos.',
      'Al elegir una razón social, el listado de centros de costo y la tabla se filtran para mostrar únicamente los centros asociados a esa razón social.',
      'Si se cambia la razón social y el centro de costo seleccionado ya no pertenece a ella, la selección de centro de costo se limpia automáticamente.',
    ]
  },
  {
    fecha: '2026-06-06',
    titulo: 'Dashboard Comparativo — Filtro por Razón Social',
    items: [
      'Se agrega un selector de Razón Social en el Dashboard Comparativo (Presupuesto vs Real).',
      'Al filtrar, los datos de presupuesto consideran solo los centros de costo de la razón social seleccionada; los centros de costo sin razón social asignada siempre se incluyen (prorrateados).',
      'El filtro aplica también a los datos de facturado, consumido y remuneraciones. Las facturas e ítems sin razón social asignada se incluyen en todos los filtros.',
    ]
  },
  {
    fecha: '2026-06-04',
    titulo: 'Salidas — Tabla Consumo Matriz con prorrateo por CC',
    items: [
      'Se agrega la pestaña "Consumo Matriz" en la vista de Salidas.',
      'Muestra una fila por cada salida registrada (producto × factura) con columnas dinámicas, una por cada centro de costo de la temporada.',
      'Cada celda muestra el monto en pesos prorrateado según la superficie asignada al centro de costo. Si el CC no está asociado a la salida, muestra "—".',
      'Fila de totales al pie de la tabla para visualizar el gasto total por centro de costo.',
    ]
  },
  {
    fecha: '2026-06-03',
    titulo: 'Dashboard Outflows — Filtro por Razón Social',
    items: [
      'Se agrega un selector de Razón Social en el encabezado del Dashboard de Outflows.',
      'Al seleccionar una razón social, todos los datos del dashboard se filtran: consumos, inversiones, gastos, facturas, notas de crédito/débito, gráficos por nivel y por estado de desarrollo.',
      'El cálculo de Costo/Kilo también respeta el filtro, ajustando tanto la producción como las estimaciones de kilos al contexto de la razón social seleccionada.',
      'Las remuneraciones (tarjas, bonos y horas extra) también se filtran por razón social, usando el centro de costo asociado a cada registro como enlace.',
      'El selector muestra solo las razones sociales con movimientos en la temporada activa.',
    ]
  },
  {
    fecha: '2026-06-03',
    titulo: 'Dashboard Comparativo — Nivel 3 en Detalle por Categoría',
    items: [
      'La tabla "Detalle por Categoría" ahora desglosa cada fila hasta el Nivel 3 (subfamilia), permitiendo ver con mayor granularidad el presupuesto, facturado y consumido.',
      'El presupuesto, facturado, notas de crédito/débito y egresos se agrupan ahora por Nivel 1 + Nivel 2 + Nivel 3.',
      'Se agrega la columna "Nivel 3" en la tabla, visible también al expandir grupos.',
    ]
  },
  {
    fecha: '2026-06-01',
    titulo: 'Gestión Diaria — Reportes agrupados por contrato',
    items: [
      'El reporte mensual de tarjas ahora agrupa por ID de contrato en vez de por empleado.',
      'Cada fila muestra el badge con el número de contrato (#ID) junto al nombre del trabajador.',
      'Un trabajador con dos contratos activos en el mismo mes aparece como dos filas independientes.',
    ],
  },
  {
    fecha: '2026-06-01',
    titulo: 'Remuneraciones — Agrupación por contrato en todos los tabs',
    items: [
      'Todos los tabs del reporte mensual (Resumen, Nómina, Sueldos, Liquidación) ahora agrupan por ID de contrato en vez de por empleado.',
      'Un trabajador con dos contratos activos en el mismo mes aparece como dos filas independientes.',
      'El botón "Ver" y la impresión PDF mantienen compatibilidad con la vista individual de cada empleado.',
    ],
  },
  {
    fecha: '2026-06-01',
    titulo: 'Remuneraciones — Nueva pestaña Resumen Liquidación',
    items: [
      'Nueva pestaña "Resumen Liquidación" en el reporte mensual de remuneraciones.',
      'Muestra por contrato: datos del trabajador, tipo de contrato, AFP, salud, sueldo base, jornadas trabajadas, JH vacaciones, licencias, cargas familiares, anticipos y otros descuentos.',
      'Incluye fecha y causal de término para contratos finiquitados en el mes.',
      'Exportación a Excel con todos los campos de la tabla.',
    ],
  },
];
