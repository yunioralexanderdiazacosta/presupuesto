# CONTEXT.md

## Descripción general
Este proyecto es un sistema de gestión presupuestaria agrícola desarrollado en Laravel + Vue (Inertia.js). Permite administrar presupuestos, inversiones, temporadas, equipos y otros recursos relacionados con la gestión agrícola.

## Estructura principal
- **app/Http/Controllers/**: Lógica de backend y endpoints.
- **app/Models/**: Modelos Eloquent.
- **resources/js/Pages/**: Vistas principales de Inertia/Vue.
- **resources/js/Components/**: Componentes reutilizables Vue.
- **database/migrations/**: Migraciones de base de datos.
- **routes/web.php**: Rutas web principales.

## Lógica y reglas de negocio clave
- Todas las entidades  (inversiones, presupuestos, servicios, agroquimicos etc.) deben estar filtradas por temporada (`season`) y equipo (`team`).
- El usuario solo puede ver y operar sobre los datos de su equipo y temporada activa (eliegida siemprea al incio de la sesion en el mal llamado "select-budget").
- Los módulos deben ser escalables y seguir el patrón de "servicios o invoices" para facilitar el mantenimiento.
- Los componentes compartidos deben ser robustos ante props faltantes.
- En facturas se puede autocompletar desde PDF con texto o desde una foto JPG/PNG; las fotos usan la misma extracción de campos y líneas de producto que los PDF. Los datos se revisan antes de guardar.
- Todos los selects en formularios deben implementarse usando el componente Multiselect de Vue (`@vueform/multiselect`), nunca el nativo ni otros plugins.
- Al guardar o editar cualquier entidad mediante formularios, siempre se debe mostrar un mensaje de confirmación usando SweetAlert (Swal.fire), siguiendo el estándar visual del sistema.
- En la comparación de cuarteles, las dosis por producto corresponden a lo indicado en cada orden con salida registrada, no a una dosis efectivamente aplicada; la fecha proviene de la salida. Se conserva la unidad y la base de la orden (por hectárea o por 100 litros). Para fertilizantes, la orden relaciona los cuarteles aunque la salida solo guarde el primero.
- El mojamiento real de una aplicación de agroquímicos usa maquinadas × volumen del equipo ÷ superficie total de los cuarteles de la orden, redondeado a litros por hectárea, igual que en el Libro de Campo.
- El análisis con IA de cuarteles compara el programa de aplicación de cada producto (agroquímicos y fertilizantes) entre cuarteles, sin importar su costo: diferencias de tipo `aplicaciones` con número de órdenes, dosis de la orden, mojamiento real y fechas (se marcan si cambia el número de aplicaciones, la dosis varía 10% o más, la primera o última aplicación difiere 15 días o más, o el producto no se usó en todos; máximo 15 productos y 10 aplicaciones por cuartel). `consumo_acumulado` es el total consumido por hectárea y no debe interpretarse como dosis de una aplicación.

### Jerarquía de niveles y filtrado por equipo
- **Estructura jerárquica**: El sistema usa una jerarquía de 4 niveles: `Level1` -> `Level2` -> `Level3` -> `Level4`
- **Relación con team**: El `team_id` se encuentra en `Level1`, no en los niveles inferiores
- **Filtrado correcto**: Para filtrar entidades por equipo en niveles inferiores, usar relaciones:
  ```php
  // ❌ INCORRECTO: Level3 no tiene team_id directamente
  $level3s = Level3::where('team_id', $teamId)->get();
  
  // ✅ CORRECTO: Filtrar a través de las relaciones
  $level3s = Level3::whereHas('level2.level1', function($query) use ($teamId) {
      $query->where('team_id', $teamId);
  })->get();
  ```
- **Productos**: Los productos SÍ tienen `team_id` directo, además de `level3_id`
- **Combustibles**: Para obtener productos de combustible del equipo:
  1. Buscar `Level3` con nombre 'combustible' que pertenezcan al team (vía level2.level1)
  2. Filtrar productos por esos level3_ids Y por team_id del usuario
- **Despachos de producción (guía → lote → proceso)**: la guía (`production_dispatches`) solo registra el despacho. El lote (`production_lots`) es un documento aparte que asigna el packing al recepcionar: una guía tiene 1..N lotes, cada uno con su N° de lote, fecha y `kg_received` (puede diferir de `kg_dispatched`). El **proceso** (`production_processes`, N° ingresado por el usuario) se informa una sola vez y puede incluir lotes de distintas guías del mismo frutal. `App\Services\ProductionProcessService` lo guarda y **prorratea** exportación/nacional/industrial/descarte y clasificaciones entre sus lotes en proporción a los kg que cada lote aporta (`App\Support\ProportionalSplit`, el resto del redondeo va a las partes con mayor fracción); la parte de cada lote queda en `production_process_lots` y en `production_dispatch_items` (con `production_process_id`). Un lote puede estar en varios procesos: sus campos de proceso (`kg_to_process`, `kg_exported`...) son la suma de sus partes (`ProductionLot::syncFromProcesses()`), su saldo es `kg_received - kg_to_process` y queda `processed` apenas tiene un proceso. `ProductionDispatch::syncFromLots()` recalcula el estado de la guía (`dispatched` sin lotes, `received` con lotes pendientes, `processed` con todos procesados) y sus totales (`kg_received` = suma de `kg_to_process`, más exportado/nacional/industrial/descarte), que son los que leen los análisis de producción. Los análisis siguen leyendo por guía/lote, no por proceso. Al crear, editar o eliminar procesos, lotes o guías se debe mantener todo sincronizado (el servicio lo hace).
- **Avisos de kilos del lote**: en despachos se compara `kg_received` de cada lote procesado con la suma de sus kilos de exportación, comercial, industrial y descarte, acumulados de todos sus procesos; si faltan kilos se muestra la diferencia. Ese faltante no es necesariamente igual al saldo disponible para otro proceso (`kg_received - kg_to_process`).
- **Cuarteles de una guía**: una guía puede llevar varios cuarteles (todos del mismo frutal). Se guardan en `production_dispatch_cost_centers` (cuartel-variedad + `kg_dispatched` de ese cuartel); `production_dispatches.kg_dispatched` es la suma y `production_dispatches.cost_center_variety_id` quedó solo como dato histórico (nullable, ya no se lee). Los kg del proceso (recepción, exportación, clasificación) se reparten entre los cuarteles en proporción a sus kg despachados: usar `App\Support\DispatchAllocation` (`forSeason()` y `SHARE_SQL`) en cualquier análisis por cuartel, nunca `production_dispatches.cost_center_variety_id`. `forSeason()` también entrega `kg_lots` (suma de `production_lots.kg_received` de la guía, repartida igual); el Análisis de Cosecha compara la estimación contra `kg_lots`, no contra los kg de la guía. Los kg de la guía son **teóricos** y los del lote son el peso real de romana (pueden ser mayores): los kilos cosechados por cuartel (Resumen de Producción, análisis y comparación por centro de costo) salen de lo recepcionado (`kg_lots`, `receivedByCostCenter()`).
- **Nombres de estimación**: `estimate_status` pertenece a una especie y a una temporada (`season_id`). Filtrar siempre por la temporada activa; un mismo nombre puede existir en temporadas distintas. Los dashboards toman como estimación más reciente la de mayor id dentro de la temporada.
- **Ingreso rápido de producción**: `production_summaries` es por variedad (precio y costo comercial), pero los kilos se ingresan siempre por cuartel en `production_summary_cost_centers` (`cost_center_variety_id`), de donde se obtiene la sucursal (`cost_centers.branch_id`). `kg_harvested` y `kg_exported` del resumen son la suma del detalle: guardar con `ProductionSummary::saveDetail()`, nunca escribir los totales a mano.
- **Utilidad / Pérdida** (`ProfitLossController`): el costo de cada centro de costo son sus consumos (`outflows`, que ya incluyen el combustible) más las remuneraciones como haberes (tarjas, bonos y horas extra). Anticipos, abonos y descuentos son movimientos de dinero y no cuentan. La sucursal se toma del centro de costo; los ingresos por sucursal salen del detalle por cuartel de producción. Los centros de costo sin variedad que no son de administración quedan fuera.
- **Color y calibre**: los catálogos son por equipo y frutal y distinguen los tipos `color` y `caliber`, independientemente de sus nombres. Cuando existen ambos, los procesos nuevos ingresan una matriz color × calibre; con solo uno se mantiene el ingreso independiente. Cada combinación se guarda como un ítem `caliber` con `color_value`; los totales por color se derivan de esos ítems, sin duplicar kilos. Los ítems antiguos con `color_value` nulo siguen siendo clasificaciones independientes y no permiten reconstruir el cruce. Al editar se conservan hasta que el usuario ingrese el cruce. El análisis muestra los kilos exportados sin cruce, incluidos procesos históricos y clasificaciones incompletas.

## Flujo típico de usuario
1. El usuario inicia sesión y selecciona una temporada activa.
2. Navega por el menú lateral para acceder a módulos como Inversiones, Presupuestos, etc.
3. Puede crear, editar y eliminar recursos, siempre dentro del contexto de su equipo y temporada.


## Convenciones y patrones
	- Para cada flujo principal, debe existir un FormRequest dedicado (por ejemplo, `FormFuelOutflowRequest.php`) para centralizar y reutilizar las validaciones de entrada.
- Controladores de acción única para endpoints principales.
	- Cada entidad principal debe tener su carpeta con controladores de acción única para CRUD.
	- Además, puede existir un controlador principal (por ejemplo, `InvestmentsController`, `FuelOutflowController`) para orquestación, carga de vistas principales, endpoints agregados, reportes o lógica especial.
		- Ejemplo: `FuelOutflowController@index` carga la tabla principal y catálogos, mientras que las acciones CRUD están en `FuelOutflows/`.
		- Este patrón es descriptivo: define la arquitectura recomendada, no implica copiar código entre controladores, sino separar responsabilidades y mantener la lógica organizada y escalable.
	- Cada entidad principal (por ejemplo, Invoices, Outflows, FuelOutflows) debe tener su propia carpeta en `app/Http/Controllers/Entidad/`.
	- Dentro de esa carpeta, cada acción (crear, editar, eliminar, mostrar, almacenar, actualizar) debe tener su propio archivo controlador, siguiendo el patrón:
		- `CreateEntidadController.php`, `StoreEntidadController.php`, `EditEntidadController.php`, `UpdateEntidadController.php`, `DeleteEntidadController.php`, `ShowEntidadController.php`.
	- Ejemplo: para FuelOutflows, los controladores estarán en `app/Http/Controllers/FuelOutflows/` y cada acción en su archivo correspondiente.
- Uso de Inertia.js para comunicación backend/frontend.
- Componentes Vue modulares y reutilizables.
- Migraciones claras y reversibles.
- **Patrón de modales y formularios:** Para formularios complejos, el componente del modal (`CreateXModal.vue`, `EditXModal.vue`, etc.) debe encargarse únicamente del header, footer y slots, mientras que el formulario real (inputs, selects, lógica de negocio) debe estar en un componente aparte (por ejemplo, `XForm.vue`). El modal siempre debe estar montado y abrirse/cerrarse usando Bootstrap JS (`$('#modalId').modal('show')`). Esto permite máxima escalabilidad, reutilización y consistencia entre módulos.
- **Estilo de botones de acción:** Los botones principales de acción (Agregar, Guardar, Actualizar, etc.) deben estar alineados a la derecha y tener un ancho apropiado al contenido del texto, NO deben ocupar todo el ancho del contenedor (evitar `w-100` o `col-12` para botones). Esto mejora la usabilidad y mantiene la consistencia visual del sistema.

## Expectativas y buenas prácticas
- Todo nuevo módulo debe respetar el filtrado por season y team.
- La UI debe ser consistente y clara.
- El código debe ser limpio, comentado y fácil de mantener.
- Documentar cualquier lógica especial o excepción en este archivo.

### Sistema de Unidades en Application Orders

Al editar un producto, los cambios se incorporan al formulario de la orden. Se ofrece guardar la orden inmediatamente o seguir editando; al guardar la orden también se incorpora cualquier edición de producto pendiente.

**Regla fundamental**: Las órdenes de aplicación (`application_orders`) SIEMPRE trabajan con la **unidad base del producto**.

**Filosofía del sistema:**
- El usuario es responsable de hacer los cálculos de conversión de unidades
- El sistema NO hace conversiones automáticas
- Todas las cantidades se almacenan y calculan en la unidad base del producto
- El `unit_id` en `application_order_products` es el mismo que el del producto base

**Flujo correcto:**

1. **En Application Orders**:
   ```php
   // El usuario ingresa cantidades YA calculadas en la unidad base
   // Ejemplo: Producto base en LT, usuario ingresa dosis en LT
   $product = Product::find($productId);
   
   ApplicationOrderProduct::create([
       'product_id' => $productId,
       'unit_id' => $product->unit_id, // SIEMPRE la unidad base del producto
       'dosis_por_hectarea' => 0.020, // Usuario ingresa 0.020 LT (no 20 cc)
       'cantidad_total' => 0.060, // 0.020 LT × 3 ha = 0.060 LT
   ]);
   ```

2. **En el Frontend**:
   - Se muestra la unidad base del producto
   - NO hay conversiones automáticas
   - El usuario debe calcular manualmente si trabaja con unidades alternativas

3. **Ejemplo práctico**:
   ```
   Producto: Glifosato 5 LT (unidad base: litros)
   Hectáreas: 3 ha
   
   Usuario calcula:
   - Necesita 20 cc/ha
   - 20 cc = 0.020 LT
   - Total: 0.020 LT/ha × 3 ha = 0.060 LT
   
   Usuario ingresa en la orden: 0.020 LT/ha (dosis ya convertida)
   Sistema calcula: 0.060 LT total
   Se guarda: unit_id = LT (unidad base del producto)
   ```

**IMPORTANTE**: 
- ❌ NO usar `convertToBaseUnit()` en Application Orders
- ❌ NO permitir selección de unidad alternativa en el formulario
- ✅ Mostrar siempre la unidad base del producto
- ✅ Responsabilidad del usuario hacer conversiones manuales

### Notas de Crédito/Débito (NC/ND)

**Modelo de datos** (`CreditDebitNote` + `CreditDebitNoteItem`):
- `type`: ENUM a nivel de BD, solo acepta `'credito'` o `'debito'` (español, minúsculas, sin acentos). **Los valores `'NC'`/`'ND'` nunca existen en la base de datos** — si ves código que compara contra ellos (`in_array($tipo, ['NC', ...])`), es una comparación defensiva muerta que nunca se cumple; no es necesaria ni debe copiarse en código nuevo.
- `invoice_id`: obligatorio para NC (crédito), opcional para ND (débito). Toda NC/ND referencia conceptualmente la factura que la origina.
- `affects_inventory` (boolean): determina el subtipo real de la nota:
  - **NC "financiera"** (`type=credito`, `affects_inventory=false`): el descuento **ya fue aplicado directamente** al `unit_price` del `invoice_product` original (ver `StoreCreditDebitNoteController`, que ajusta y guarda `original_unit_price`). **No debe restarse de nuevo** en ningún cálculo de total facturado, o se estaría descontando dos veces. Se identifica en código como `is_financial = !affects_inventory && tipo_credito`.
  - **NC "de inventario"** (`type=credito`, `affects_inventory=true`): sí debe restarse del total facturado y sí afecta el stock disponible (devuelve cantidad).
  - **ND** (`type=debito`): siempre suma al total facturado. Se crea a partir de **líneas de la factura** (igual que la NC): cada ítem guarda `invoice_product_id`, y su `product_id` y `branch_id` se copian de esa línea (`StoreCreditDebitNoteController`); la sucursal es fija por línea y no se elige en el formulario. Factura y línea son obligatorias para una ND. Las ND antiguas pueden tener productos fuera de la factura o `branch_id` nulo.
- `is_annulment` (boolean, solo aplica a `credito`): anula la factura completa; fuerza `affects_inventory=true` y excluye el `invoice_product` asociado del stock disponible por completo (ver `HasInventory::hasAnnulmentNote`).
- `credit_debit_note_items.branch_id`: **solo se guarda para ND** (débito). Para NC (crédito) queda siempre `null`; la sucursal real de una NC debe resolverse a través de `invoice_product_id → invoice_products.branch_id` (la línea de factura que la NC referencia), nunca desde el item de la nota directamente.
- `credit_debit_notes.month_id`: columna agregada para poder agrupar por "mes contable" sin parsear fechas, **pero actualmente ningún controlador la completa al crear o editar una nota** (`StoreCreditDebitNoteController` / la actualización correspondiente no la incluyen), por lo que siempre queda `NULL`. Cualquier query que agrupe/filtre por `credit_debit_notes.month_id` en vez de `MONTH(credit_debit_notes.date)` descarta silenciosamente todas las notas. Mientras no se popule este campo al guardar, **usar siempre `MONTH(date)`** para agrupar notas por mes.

**Regla general para calcular "Facturado" (dinero)**: Facturado = Facturas + ND − NC de inventario. Las NC financieras NO se restan aparte (ya están descontadas del precio unitario de la factura).

**Regla general para calcular inventario/stock**: solo cuentan los movimientos con `affects_inventory=1` (tanto ND como NC). Una ND con `affects_inventory=0` es solo un ajuste de monto y **no** aparece como stock disponible para salidas.

**Disponibilidad por lote (`App\Services\InventoryAvailabilityService`)** — fuente única para validar movimientos:
- Disponible de una línea de factura = cantidad facturada − consumos (`outflows`, que es el kardex maestro de todas las salidas: genéricas, agroquímicos, fertilizantes y combustible) − NC de crédito con `affects_inventory=1`. Las NC financieras no restan cantidad.
- Disponible de un item de ND = cantidad de la ND (solo si `affects_inventory=1`) − consumos.
- `assertCanConsume()` se usa en Store/Update de salidas genéricas, agroquímicos, fertilizantes y combustible (dentro de transacción con `lockForUpdate`). Al editar, solo se bloquea si la cantidad **aumenta** respecto de la anterior (se puede corregir a la baja un lote que ya quedó negativo por datos antiguos).
- **Agroquímicos**: cada línea de factura genera un registro por cuartel (cantidad prorrateada) y **un solo** `outflow` de kardex con el total, vinculado al último registro de cuartel de esa línea. Al editar, el kardex se recalcula como la suma de los cuarteles de su línea (nunca con la cantidad de un cuartel suelto). Al eliminar un cuartel (`DeleteAgrochemicalOutflowController`), el kardex de su grupo se conserva: se recalcula con la suma de los cuarteles restantes, se vincula al último cuartel restante y se quita el centro de costo eliminado; solo si no quedan cuarteles en el grupo el kardex se borra (cascade). Todo ocurre en una transacción.
- `assertCanReturn()` se usa al crear una NC de inventario: **no se puede devolver más de lo que queda en bodega**. Si la mercadería ya se consumió, la NC debe registrarse como financiera (sin «Afecta inventario»), o corregirse primero el consumo si fue un error. Igual criterio que Business Central/Odoo.
- **Anulación total** (`is_annulment`): se bloquea si alguna línea de la factura ya tiene consumos o devoluciones.
- **NC financiera**: el monto acumulado por línea no puede superar el valor vigente de la línea (`amount × unit_price`), para no dejar precios negativos. En el formulario la cantidad queda fija en lo facturado (`amount`) y el usuario ingresa el **monto total neto a rebajar** por línea (`FormItems.vue`); el `unit_price` del ítem es el descuento por unidad = monto ÷ cantidad facturada (2 decimales). Las líneas sin descuento no se envían. No se autocompleta con el 100% de la factura.
- **Eliminar una ND** cuyos items ya fueron consumidos está bloqueado (dejaría salidas huérfanas).
- **Editar una factura**: una línea con consumos/devoluciones no puede quedar con cantidad menor a lo ya utilizado.
- **NC financiera y costo de lo ya consumido (comportamiento intencional)**: al bajar el `unit_price` de la línea, **todas** las unidades de esa línea pasan a costar el precio rebajado, incluidas las consumidas antes de la NC; los reportes de consumo las muestran en el mes en que se consumieron. Es el costo real (igual que el ajuste de costo de Business Central). Para no alterar temporadas cerradas, crear o eliminar una NC financiera está bloqueado si la factura pertenece a una temporada con `is_locked=1` (`FormCreditDebitNoteRequest::invoiceSeasonIsLocked`).

**Estado actual del código (auditoría 2026-08-06)**: esta lógica está duplicada manualmente en al menos 12 archivos (`ComparativeOutflowsDashboardController`, `ConsolidatedDocumentsController`, `FuelOutflowController`, `HectareDashboardController`, `InvestmentDashboardController`, `InvoicePaymentController`, `KardexController`, `OutflowsController`, `ProductStockLinesController`, `HasInventory` trait, `Api/GetComparativeMonthlyDetailController`, `Invoices/UpdateInvoiceController`), cada una reimplementando a mano la normalización de `type`, el filtro de `affects_inventory` y la agrupación por mes. Esto ha causado bugs recurrentes (notas que desaparecen de reportes o no se restan) porque cada punto de código puede olvidar alguna de estas reglas. Antes de tocar cualquiera de estos controladores, revisar esta sección para no repetir los mismos errores.

**Mejoras recomendadas (pendientes, no implementadas aún)**:
1. Agregar constantes `CreditDebitNote::TYPE_CREDIT = 'credito'` / `TYPE_DEBIT = 'debito'` y dejar de comparar contra `'NC'/'ND'` en código nuevo.
2. Agregar un scope `affectingInventory()` y un método `signedAmount()` (o similar) en el modelo `CreditDebitNote`/`CreditDebitNoteItem` para centralizar el signo (crédito resta, débito suma) y evitar reimplementarlo en cada controlador.
3. Poblar `month_id` automáticamente al crear/editar la nota (derivarlo de `date`), y correr un backfill para los registros existentes con `month_id = null`.
4. Migrar los ~12 call-sites de forma oportunista (cuando se toquen por otra razón), no en un solo refactor grande, para no arriesgar romper reportes que hoy funcionan.

### Versiones de presupuesto

Cada temporada tiene una o más **versiones de presupuesto** (`budget_versions`); una sola es la **oficial** (`is_official`). Las 8 tablas de líneas (`agrochemicals`, `fertilizers`, `supplies`, `services`, `harvests`, `man_powers`, `administrations`, `fields`) tienen `budget_version_id` obligatorio. Cuarteles, niveles, inversiones, estimaciones, sucursales y todo lo real (facturas, salidas, nómina) son **compartidos** por todas las versiones.

- **Versión activa**: `App\Support\ActiveBudgetVersion::current()/id()`. Solo los administradores pueden elegir una versión distinta de la oficial (se guarda en sesión como `budget_version_id`); los demás usuarios siempre usan la oficial. Cambiar de temporada, iniciar o cerrar sesión la reinicia.
- **Lectura**: los 8 modelos usan el trait `BelongsToBudgetVersion`, que aplica un filtro automático por versión activa (respeta alias, ej. `Agrochemical::from('agrochemicals as a')`). No hay que agregar `where` por versión en consultas Eloquent.
- **Lo que NO pasa por el filtro automático** y debe filtrarse a mano:
  - `DB::table('administrations as a')` / `DB::table('fields as f')` y similares → usar `ActiveBudgetVersion::table('fields as f')`.
  - Consultas que **agregan directo sobre una tabla de items** sin pasar por las líneas (ej. contar líneas por cuartel) → usar `ActiveBudgetVersion::pivot('fertilizer_items')`. Consultar items por `where('<fk>', $id)` o `whereIn('<fk>', $ids)` de líneas ya filtradas es seguro.
  - SQL directo (`DB::select`, `selectRaw`): agregar `AND (? IS NULL OR budget_version_id = ?)` con `ActiveBudgetVersion::id()`.
- **Escritura**: toda línea nueva queda en la versión activa (hook `creating` del trait). Como el filtro aplica también al route-model binding, no se puede editar ni borrar una línea de otra versión (404).
- **Leer otra versión a propósito** (copiar, comparar, borrar temporada): `->withoutGlobalScopes()` explícito. Ver `BudgetCopyService` y `DeleteSeasonController`.
- **Copiar presupuesto**: `App\Services\BudgetCopyService` es la única lógica de copia (entre temporadas y para crear una versión nueva). Misma temporada: conserva todos los ids. Otra temporada: traduce cuarteles, subfamilias, sucursales e inversiones por nombre; una línea sin subfamilia equivalente se omite con advertencia (`subfamily_id` es obligatorio).
- **Gestión**: pantalla `budget-versions.index` y controladores en `BudgetVersions/`, solo administradores. No se puede eliminar la oficial. Crear, editar, marcar oficial y eliminar se bloquean si la temporada está bloqueada.
- **Guardas**: `tests/Unit/ActiveBudgetVersionTest.php` falla si un modelo de línea pierde el trait. Un modelo/consulta nueva de presupuesto que se salte el filtro duplica los totales en silencio cuando hay 2+ versiones.

### Exportación a Excel
- **Formato de datos numéricos**: Al exportar datos a Excel usando el componente `ExportExcelButton`, los valores numéricos (como totales, precios, cantidades) deben exportarse como números puros (sin formatear con `toLocaleString`).
- **Razón**: Si se exportan como strings formateados, el componente ExportExcelButton los reconvierte y elimina el separador de miles. Al enviar números puros, Excel los formatea automáticamente con separador de miles (coma) según su configuración regional.
- **Ejemplo correcto**:
  ```javascript
  const excelData = computed(() => {
    return items.value.map(item => {
      const totalNum = Number(item.total);
      return {
        ...item,
        total: isNaN(totalNum) ? '' : totalNum // Número puro, no formateado
      };
    });
  });
  ```
- **En la tabla HTML**: Usar `toLocaleString('es-ES')` para mostrar con punto de miles y coma decimal.
- **En Excel**: Exportar números puros para que Excel aplique su formato numérico automáticamente.

### Comparaciones de IDs en JavaScript (Frontend)
- **REGLA CRÍTICA**: En producción, MySQL puede devolver IDs como **strings** (`"3"`) mientras que los mapeos PHP (`->map()`) los pasan como **integers** (`3`). La comparación estricta `===` entre ambos falla silenciosamente.
- **SIEMPRE** usar `String()` al comparar IDs en JavaScript, especialmente en `.find()`, `.filter()`, `.includes()`:
  ```javascript
  // ❌ INCORRECTO: Falla en producción por diferencia de tipos (int vs string)
  const item = items.find(i => i.value === someId);

  // ✅ CORRECTO: Funciona siempre
  const item = items.find(i => String(i.value) === String(someId));
  ```
- Esto aplica a **todos** los componentes que comparan IDs provenientes de props de Inertia contra datos de relaciones Eloquent (cost_center_variety_id, fruit_id, team_id, etc.).
- **Causa raíz**: El driver MySQL de producción puede tener configuración PDO distinta (`ATTR_STRINGIFY_FETCHES`) a la de desarrollo local.

### Acceso por módulos (empresa y usuario)
- **Catálogo único**: `config/modules.php` lista los módulos (`key` = ruta `.index`, `section`, `prefixes` opcionales con rutas de apoyo como APIs o pestañas). El primer nivel del menú se deriva de `section` en `ModuleAccess::GROUPS`.
- **Dos niveles de bloqueo, una sola lógica** (`app/Support/ModuleAccess.php`, middleware `CheckModuleAccess`):
  - Por empresa: `team_disabled_modules` (lo gestiona el Super Admin).
  - Por usuario: `users.restrict_modules` + `user_modules` (lista **permitida**; lo gestiona el Admin en Usuarios). Si no está restringido, ve todo.
- Super Admin nunca se restringe. Rutas básicas (home, perfil, FAQ, selección de temporada, lookups comunes) siempre están permitidas.
- **Menú lateral**: el backend comparte `moduleAccess.blockedUris` y `AppLayout.vue` oculta enlaces y grupos sin enlaces visibles. El 403 real lo aplica el middleware, nunca el frontend.
- **Reglas de edición**: un Admin edita el acceso de cualquier usuario de su empresa (incluidos otros Admin), pero nunca el suyo propio; el Super Admin edita a cualquiera salvo a otros Super Admin (`ModuleAccess::canManageModules`).
- **Rendidor** ya no es un rol: es un usuario restringido solo a `expense-reports.index`.
- **Agregar un módulo nuevo**: registrarlo en `config/modules.php` con sus `prefixes` de apoyo; si no está en el catálogo, un usuario restringido no podrá entrar.

### Conexión con asistentes de IA (servidor MCP de solo lectura)
- **Qué es**: botón «Conectar con IA» (`AppLayout.vue` → `Components/Mcp/McpConnectModal.vue`) que entrega la URL del servidor MCP (`APP_URL/mcp`) para conectar Claude, ChatGPT, Copilot o Gemini. El asistente consulta facturas y pagos con los permisos del usuario que autoriza.
- **Autorización**: OAuth 2.1 con PKCE sobre Laravel Passport 12 (Laravel 10 no admite `laravel/mcp` ni Passport 13). Las rutas por defecto de Passport están desactivadas (`AuthServiceProvider::register`); solo existen las de `routes/mcp.php`: metadatos `/.well-known/*`, registro dinámico de clientes `/oauth/register` (solo clientes públicos con `redirect_uri` en la lista blanca de `config/mcp.php`), `/oauth/authorize` (pantalla `Pages/Mcp/Authorize.vue`), `/oauth/token` y `/mcp`.
- **Aislamiento**: los tokens Passport solo se aceptan en `/mcp` (guard `api`, alcance `mcp:read`); no sirven para el resto del sistema. Cada herramienta (`app/Services/Mcp/Tools`) filtra por `team_id` del usuario y `season_id` (la temporada indicada debe ser de su empresa; si no se indica, la predeterminada) y exige que el módulo `invoice-payments.index` no esté bloqueado (`ModuleAccess`).
- **Cifras**: salen de `Invoice::calculateDebt()` (misma fuente que «Pago de Facturas»). Las herramientas solo leen; nunca deben escribir.
- **Agregar una herramienta**: extender `McpTool`, registrarla en `McpServer::defaultTools()` y cubrirla en `tests/Feature/Mcp/McpServerTest.php`. Evitar devolver textos libres (observaciones) para no exponer contenido que pueda actuar como instrucciones al asistente.
- **Revocación y auditoría**: el usuario revoca desde el mismo modal (`mcp.connections.*`); una cuenta suspendida pierde el acceso al instante. Cada consulta queda en `storage/logs/mcp.log` (canal `mcp`). Comandos programados: `passport:purge` y `mcp:prune-clients`.
- **Pruebas**: `tests/Feature/Mcp` corre solo contra una base `*_test` (usa `DatabaseTransactions`): `$env:DB_DATABASE='presupuesto_test'; php artisan test --filter=McpServerTest`. `php artisan serve` ignora ese override; para probar a mano usar `php -S` con el script `vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`.

## Notas adicionales
- Si tienes dudas sobre la lógica o reglas, consulta este archivo antes de implementar cambios.
- Actualiza este archivo si agregas reglas o flujos nuevos.

---

> Este archivo sirve como referencia viva para el equipo y para cualquier asistente de IA que colabore en el proyecto.
