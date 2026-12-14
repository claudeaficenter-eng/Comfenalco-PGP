{{--
  Documentación del dashboard: fórmulas, consultas, reglas de datos y guía para desarrolladores.
  Lo que viene del controlador (CUPS, estados, festivos, SQL base) se mantiene al día solo;
  el resto es texto: actualizarlo cuando cambie el código.
--}}
@extends('layouts.app', ['activo' => 'documentacion'])
@section('titulo', 'Documentación')

@section('contenido')
@php
  $thD = 'px-3 py-2 font-label text-label-md text-on-surface-variant bg-surface-container-low text-left';
  $tdD = 'px-3 py-1.5 align-top';
  $indice = [
      'resumen'    => ['clipboard-list', 'Qué es el dashboard'],
      'archivos'   => ['folder-tree',    'Mapa de archivos'],
      'datos'      => ['database',       'Fuente de datos (GCI)'],
      'formulas'   => ['calculator',     'Fórmulas e indicadores'],
      'consultas'  => ['code',           'Consultas SQL'],
      'cache'      => ['refresh-cw',     'Caché y actualización'],
      'hallazgos'  => ['bug',            'Hallazgos y datos útiles'],
      'pendientes' => ['circle-help',    'Pendientes por definir'],
      'guia'       => ['wrench',         'Guía para desarrolladores'],
  ];
  $minutos = config('pgp.cache_minutos');
  $maxArch = config('pgp.cache_max_archivos');

  // Textos multilínea (en variables: los atributos de componentes no deben llevar comillas escapadas ni etiquetas <x-…>)
  $fDias  = "Días hábiles = lunes a viernes del mes − festivos\nCupo diario = Cupo ÷ días hábiles";
  $fColor = "r = Válidas del día ÷ Cupo diario\nr > 1 → rojo · 0,9 ≤ r ≤ 1 → naranja · r < 0,9 → ámbar";
  $fCap   = "Aperturados = espacios de agenda del mes\nBloqueados = espacios con bloqueo\nAsignados = espacios sin bloqueo con cita no cancelada\n"
          . "Disponibles = máx(0, Aperturados − Bloqueados − Asignados)\nOcupación % = (Asignados + Bloqueados) ÷ Aperturados × 100";
  $sqlResumen = "SELECT C.CITESTADO AS EST, COUNT(*) AS N\n  {filtro base}\n GROUP BY C.CITESTADO;\n\n"
              . "SELECT COUNT(DISTINCT C.CITPACIENTE) AS P\n  {filtro base}\n   AND C.CITESTADO <> 1;";
  $sqlDia = "SELECT C.CITFECHA AS F, C.CITESTADO AS EST, COUNT(*) AS N\n  {filtro base}\n GROUP BY C.CITFECHA, C.CITESTADO;";
  $sqlJor = "SELECT J.DESCRIPCION AS JOR, C.CITESTADO AS EST, COUNT(*) AS N\n  {filtro base}\n GROUP BY J.DESCRIPCION, C.CITESTADO;";
  $cmds = <<<'TXT'
$php = 'C:\laragon\bin\php\php-8.2.28-Win32-vs16-x64\php.exe'
& $php artisan test              # pruebas
& $php artisan pgp:comparar      # compara con dashboard-pgp (paridad)
& $php artisan gci:esquema       # explorador de tablas de GCI
& $php artisan route:list        # rutas
TXT;
  $ejConsulta = '$x = $cache->recordar("mi-dato|{$f->cups}|{$f->mes}", fn () => $servicio->miConsulta($f->codids, $f->mes));';
  $ejIconos = '<' . 'x-icono n="calendar-check" c="w-5 h-5" />' . "\n" . '<' . 'x-icono-chip n="target" tono="bg-surface-container text-primary" />';
  $ejBuild = "\$env:Path = 'C:\\laragon\\bin\\nodejs\\node-v18;' + \$env:Path\nnpm run build";
@endphp

<div class="grid grid-cols-12 gap-4 items-start">

  <!-- Índice -->
  <nav aria-label="Índice de la documentación" class="col-span-3 sticky top-4 bg-surface-container-lowest border border-outline-variant rounded-lg p-4 flex flex-col gap-1">
    <p class="font-label text-label-md text-on-surface-variant uppercase px-2 pb-1">Contenido</p>
    @foreach ($indice as $id => [$ico, $tit])
      <a href="#{{ $id }}" class="flex items-center gap-2 px-2 py-1.5 rounded text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface font-label text-label-lg">
        <x-icono :n="$ico" c="w-4 h-4" />{{ $tit }}
      </a>
    @endforeach
    <p class="font-body text-label-md text-on-surface-variant px-2 pt-3 border-t border-outline-variant mt-2">
      Los ejemplos usan los filtros actuales: <strong>{{ $f->cups }}</strong> · <strong>{{ nombreMes($f->mes) }}</strong>.
    </p>
  </nav>

  <!-- Contenido -->
  <article class="col-span-9 bg-surface-container-lowest border border-outline-variant rounded-lg p-6 flex flex-col gap-4">

  {{-- ============================== 1. Resumen ============================== --}}
  <x-doc-seccion id="resumen" icono="clipboard-list" titulo="Qué es el dashboard" />

  <x-callout tipo="resumen" titulo="En una frase">
    <p>Compara las <strong>citas de Comfenalco Valle EPS</strong> agendadas en GCI para un CUPS y un mes contra el
    <strong>cupo del PGP</strong> (pago global prospectivo) de la nota técnica, para saber cuánto falta o cuánto se pasó.</p>
  </x-callout>

  <x-callout tipo="info" titulo="Cómo funciona">
    <ul class="list-disc pl-5 flex flex-col gap-1">
      <li><strong>Laravel {{ app()->version() }}</strong> (el mismo estándar de los proyectos Bolivar) sobre PHP {{ PHP_VERSION }}, servido por Laragon. Base de datos: <strong>GCI en Firebird</strong>, por PDO.</li>
      <li><strong>Solo lectura</strong>: el dashboard nunca escribe en GCI.</li>
      <li>Las consultas devuelven <strong>conteos</strong>; ningún dato de pacientes sale de la capa de datos ni se muestra.</li>
      <li>Estilos con Tailwind 3 compilado por Vite, y fuentes e íconos locales: <strong>no depende de internet</strong>.</li>
      <li>Filtros por URL: <x-c>?mes=AAAA-MM&amp;cups=931001</x-c>. Valores inválidos caen al mes actual y al CUPS 931001.</li>
      <li>Sin inicio de sesión por ahora: todos ven lo mismo. Está preparado para agregar Breeze y roles.</li>
    </ul>
  </x-callout>

  {{-- ============================== 2. Archivos ============================== --}}
  <x-doc-seccion id="archivos" icono="folder-tree" titulo="Mapa de archivos" />
  @php
    $archivos = [
        ['config/pgp.php',                         'Parámetros del PGP: entidad, CUPS (IDs y cupo), prioritarios, estados de cita, festivos y caché.'],
        ['config/gci.php',                         'Credenciales de GCI (leídas de .env).'],
        ['app/Services/Gci/GciConnection.php',     'Conexión PDO a GCI (Firebird). Se abre solo si algún dato no está en caché.'],
        ['app/Services/Gci/GciCache.php',          'Caché en archivos de los resultados de GCI, con limpieza automática.'],
        ['app/Services/Pgp/CitasService.php',      'Consultas de citas: resumen del mes, por día y por jornada.'],
        ['app/Services/Pgp/CapacidadService.php',  'Capacidad de agenda: espacios, bloqueos y citas cruzados en PHP.'],
        ['app/Services/Pgp/Indicadores.php',       'Todas las fórmulas del Resumen (solo números).'],
        ['app/Services/Pgp/Calendario.php',        'Rango del mes, mes anterior y días hábiles.'],
        ['app/Services/Pgp/Filtros.php',           'Valida ?mes y ?cups de la URL.'],
        ['app/Http/Controllers/',                  'Un controlador por página: Resumen, Distribución, Exportar, Documentación y Conexión.'],
        ['app/Providers/AppServiceProvider.php',   'Registra los servicios en el contenedor.'],
        ['app/Console/Commands/',                  'Comandos de artisan: gci:esquema y pgp:comparar.'],
        ['app/Support/Icono.php · app/helpers.php','Íconos Lucide en línea y funciones de formato (n0, p1, pct, nombreMes…).'],
        ['resources/views/',                       'Vistas Blade: layouts/app, páginas y components/ (callout, icono, badge-variacion…).'],
        ['resources/css · resources/fonts · resources/icons', 'Estilos Tailwind, fuentes e íconos.'],
        ['routes/web.php',                         'Rutas de las páginas.'],
        ['tests/',                                 'Pruebas: Unit (fórmulas, calendario, caché) y Feature (páginas con GCI falso).'],
        ['storage/app/cache-gci/',                 'Resultados guardados de GCI (se crea y limpia sola).'],
        ['.env',                                   'Credenciales de GCI. No se sube a git.'],
    ];
  @endphp
  <div class="overflow-x-auto rounded-md border border-outline-variant">
    <table class="w-full font-body text-body-md border-collapse">
      <thead><tr><th class="{{ $thD }}">Archivo</th><th class="{{ $thD }}">Para qué sirve</th></tr></thead>
      <tbody class="divide-y divide-outline-variant">
        @foreach ($archivos as [$a, $d])
          <tr><td class="{{ $tdD }} whitespace-nowrap"><x-c>{{ $a }}</x-c></td><td class="{{ $tdD }}">{{ $d }}</td></tr>
        @endforeach
      </tbody>
    </table>
  </div>

  {{-- ============================== 3. Datos ============================== --}}
  <x-doc-seccion id="datos" icono="database" titulo="Fuente de datos (GCI)" sub="Tablas de Firebird que usa el dashboard y cómo se relacionan." />
  @php
    $tablas = [
        ['CIT_CITA',         'Citas. Una fila por cita.', 'CITFECHA, CITHORA, CITESTADO, CITENTIDAD, CITCUPSQX, CITJORNADA, CITESPECIALISTA, CITPACIENTE'],
        ['GE_TERCEROS',      'Terceros: aquí está el nombre de la entidad (EPS).', 'TERID = CIT_CITA.CITENTIDAD · TERNOMBRECOMERCIAL'],
        ['GE_CODIGOS',       'Catálogo de códigos (CUPS).', 'CODID = CIT_CITA.CITCUPSQX · CODCUPS · CODNOMBRE'],
        ['CIT_JORNADAS_MA',  'Jornadas (agendas) de atención.', 'ID = CIT_CITA.CITJORNADA · DESCRIPCION'],
        ['CIT_HORARIOS',     'Horario abierto por especialista y jornada.', 'REGISTRO, IDJORNADA, IDESPECIALISTA'],
        ['CIT_HORARIOSDET',  'Detalle: un espacio de agenda por fila (fecha + hora).', 'REGISTRO, FECHACONSULTA, HORA'],
        ['CIT_BLOQUEOHORA',  'Espacios bloqueados.', 'IDJORNADA, IDESPECIALISTA, FECHA, HORA'],
    ];
  @endphp
  <div class="overflow-x-auto rounded-md border border-outline-variant">
    <table class="w-full font-body text-body-md border-collapse">
      <thead><tr><th class="{{ $thD }}">Tabla</th><th class="{{ $thD }}">Contenido</th><th class="{{ $thD }}">Columnas que se usan</th></tr></thead>
      <tbody class="divide-y divide-outline-variant">
        @foreach ($tablas as [$t, $d, $col])
          <tr><td class="{{ $tdD }}"><x-c>{{ $t }}</x-c></td><td class="{{ $tdD }}">{{ $d }}</td><td class="{{ $tdD }} font-mono text-mono-sm text-on-surface-variant">{{ $col }}</td></tr>
        @endforeach
      </tbody>
    </table>
  </div>

  <x-callout tipo="peligro" titulo="Reglas de SQL en GCI (Firebird, dialecto 1)">
    <ul class="list-disc pl-5 flex flex-col gap-1">
      <li>Filtrar fechas <strong>por rango de timestamp</strong>: <x-c>CITFECHA >= '2026-08-01 00:00:00' AND CITFECHA &lt; '2026-09-01 00:00:00'</x-c>.</li>
      <li><strong>No usar</strong> <x-c>CAST(... AS DATE)</x-c> ni <x-c>CURRENT_DATE</x-c>: el dialecto 1 no los admite. Para "hoy" sirve <x-c>CAST('TODAY' AS TIMESTAMP)</x-c>.</li>
      <li>Las fechas llegan como texto <x-c>2026-12-18 00:00:00</x-c> y las horas como <x-c>08:20</x-c>.</li>
      <li>PDO devuelve los nombres de columna <strong>en mayúsculas</strong>: usar <x-c>$r['N']</x-c>, no <x-c>$r['n']</x-c>.</li>
      <li>No usar Eloquent ni el query builder con GCI: SQL escrita a mano en los servicios, vía <x-c>GciConnection::select()</x-c>.</li>
    </ul>
  </x-callout>

  <x-callout tipo="atencion" titulo="El CUPS se filtra por ID, no por código">
    <p><x-c>CIT_CITA.CITCUPSQX</x-c> guarda el <strong><x-c>GE_CODIGOS.CODID</x-c></strong> (un número interno), no el código CUPS.
    Por eso cada CUPS en <x-c>config/pgp.php</x-c> tiene su lista de <x-c>codids</x-c>. Además, 4 códigos cambian de dígito entre GCI y Comfenalco
    (por ejemplo 937401 sale como 937400), así que filtrar por texto daría resultados equivocados.</p>
  </x-callout>

  <h3 class="font-headline text-headline-md mt-2">CUPS del PGP <span class="font-body text-body-sm text-on-surface-variant font-normal">(generado desde config/pgp.php)</span></h3>
  <div class="overflow-x-auto rounded-md border border-outline-variant">
    <table class="w-full font-body text-body-md border-collapse">
      <thead><tr>
        <th class="{{ $thD }}">CUPS</th><th class="{{ $thD }}">Nombre</th><th class="{{ $thD }}">CODID en GCI</th><th class="{{ $thD }} text-right">Cupo mensual</th>
      </tr></thead>
      <tbody class="divide-y divide-outline-variant">
        @foreach (config('pgp.cups') as $cod => $info)
          <tr class="{{ (string) $cod === $f->cups ? 'bg-accent-container' : '' }}">
            <td class="{{ $tdD }} font-mono text-mono-sm">{{ $cod }}</td>
            <td class="{{ $tdD }}">{{ $info['nombre'] }}</td>
            <td class="{{ $tdD }} font-mono text-mono-sm">{{ implode(', ', $info['codids']) }}</td>
            <td class="{{ $tdD }} text-right tabular-nums">{{ n0($info['cupo']) }}</td>
          </tr>
        @endforeach
      </tbody>
      <tfoot><tr class="border-t-2 border-on-surface font-semibold">
        <td class="{{ $tdD }}" colspan="3">Total</td>
        <td class="{{ $tdD }} text-right tabular-nums">{{ n0(array_sum(array_column(config('pgp.cups'), 'cupo'))) }}</td>
      </tr></tfoot>
    </table>
  </div>

  <div class="grid grid-cols-2 gap-4 items-start">
    <div class="flex flex-col gap-2">
      <h3 class="font-headline text-headline-md">Estados de cita <span class="font-body text-body-sm text-on-surface-variant font-normal">(CITESTADO)</span></h3>
      <div class="rounded-md border border-outline-variant overflow-hidden">
        <table class="w-full font-body text-body-md border-collapse">
          <thead><tr><th class="{{ $thD }}">Valor</th><th class="{{ $thD }}">Estado</th><th class="{{ $thD }}">¿Válida?</th></tr></thead>
          <tbody class="divide-y divide-outline-variant">
            @foreach (config('pgp.estados') as $k => $nom)
              <tr><td class="{{ $tdD }} font-mono text-mono-sm">{{ $k }}</td><td class="{{ $tdD }}">{{ $nom }}</td>
                <td class="{{ $tdD }}">
                  @if ($k === 1)
                    <span class="inline-flex items-center gap-1 text-on-error-container"><x-icono n="circle-x" c="w-4 h-4" />No</span>
                  @else
                    <span class="inline-flex items-center gap-1 text-on-success-container"><x-icono n="circle-check" c="w-4 h-4" />Sí</span>
                  @endif
                </td></tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
    <div class="flex flex-col gap-2">
      <h3 class="font-headline text-headline-md">Festivos cargados</h3>
      <div class="flex flex-wrap gap-1.5">
        @foreach ($festivos as $fe)
          <span class="px-2 py-0.5 rounded-full bg-surface-container font-mono text-mono-sm">{{ $fe }}</span>
        @endforeach
      </div>
      @if (substr($ultimoFest, 0, 7) < date('Y-m', strtotime('+4 months')))
        <x-callout tipo="atencion" titulo="La lista de festivos se acaba pronto">
          <p>El último festivo cargado es <x-c>{{ $ultimoFest }}</x-c>. Para meses posteriores
          los festivos se contarían como días hábiles y el cupo diario saldría más bajo. Ampliar <x-c>festivos</x-c> en <x-c>config/pgp.php</x-c>.</p>
        </x-callout>
      @endif
    </div>
  </div>

  {{-- ============================== 4. Fórmulas ============================== --}}
  <x-doc-seccion id="formulas" icono="calculator" titulo="Fórmulas e indicadores" sub="Qué calcula cada número del Resumen y dónde está en el código. Todas viven en app/Services/Pgp/Indicadores.php." />

  <x-callout tipo="nota" titulo="Dos totales distintos: “citas agendadas” y “citas válidas”">
    <ul class="list-disc pl-5 flex flex-col gap-1">
      <li><strong>Citas agendadas (total)</strong>: todas las citas del mes en cualquier estado, <em>incluidas las canceladas</em>. Sirve para controlar todo lo que entró y para cuadrar con los exports de GCI.</li>
      <li><strong>Citas válidas</strong>: el total menos las canceladas. Es lo que <strong>cuenta contra el cupo</strong> y lo que usan la ejecución, los disponibles y la gráfica por día.</li>
    </ul>
  </x-callout>

  <x-formula titulo="Cupo PGP del mes" formula="Cupo = config('pgp.cups')[cups]['cupo']" donde="config/pgp.php">
    No se calcula: es la CANT. ESP. de la nota técnica de agosto 2026, y se asume igual para todos los meses. Para {{ $f->cups }}: {{ n0($f->cupo) }}.
  </x-formula>
  <x-formula titulo="Días hábiles y cupo diario" :formula="$fDias" donde="Calendario::diasHabiles() · Indicadores::resumen() → cupoDiario">
    Para {{ nombreMes($f->mes) }}: {{ $habiles }} días hábiles → cupo diario de {{ n0(round($cupoDiario)) }}. Los sábados no cuentan como hábiles.
  </x-formula>
  <x-formula titulo="Citas agendadas (total)" formula="Total = Σ citas del mes en todos los estados" donde="CitasService::resumenMes() → 'total'">
    Las citas con un estado fuera de la lista (si llegara a aparecer uno nuevo) también se suman al total.
  </x-formula>
  <x-formula titulo="Citas válidas" formula="Válidas = Total − Canceladas (CITESTADO = 1)" donde="CitasService::resumenMes() → 'sinCanc'" />
  <x-formula titulo="Reserva de prioritarios" formula="Prioritarios = config('pgp.prioritarios')[mes][cups]   (null si no hay dato)" donde="Filtros::prioritarios()">
    Hoy la lista está vacía: la tarjeta sale como “Pendiente” y no se descuenta nada. Vendrá del Excel de quejas de TRANQUI.
  </x-formula>
  <x-formula titulo="Disponibles sin pasar PGP" formula="Disponibles = Cupo − Válidas − Prioritarios" donde="Indicadores::resumen() → 'disponibles'">
    Si da negativo, la tarjeta cambia a rojo: “Agendado por encima del PGP” y muestra el exceso con +.
  </x-formula>
  <x-formula titulo="% ejecución del PGP" formula="% ejecución = Válidas ÷ Cupo × 100" donde="Indicadores::resumen() → 'ejec'">
    La diferencia contra el mes anterior se muestra en puntos porcentuales (pts).
  </x-formula>
  <x-formula titulo="Inasistencia" formula="Inasistencia = Incumplidas ÷ (Atendidas + Incumplidas) × 100" donde="Indicadores::resumen() → 'inas'">
    Solo usa citas que ya pasaron (atendidas o incumplidas). Que suba es malo (insignia roja). Ver el hallazgo sobre inasistencia más abajo.
  </x-formula>
  <x-formula titulo="Cancelación" formula="Cancelación = Canceladas ÷ Total × 100" donde="Indicadores::resumen() → 'canc'">Que suba es malo.</x-formula>
  <x-formula titulo="Sesiones por paciente" formula="Sesiones = Válidas ÷ pacientes distintos (sin canceladas)" donde="Indicadores::resumen() → 'ses'">
    Pacientes distintos = COUNT(DISTINCT CITPACIENTE) sobre citas no canceladas.
  </x-formula>
  <x-formula titulo="Variación vs mes anterior" formula="Variación = (Actual − Anterior) ÷ Anterior × 100" donde="app/helpers.php → variacion() · components/badge-variacion">
    Si el mes anterior es 0, sale “sin dato previo”. Por debajo de 0,05 la insignia sale gris (sin cambio).
  </x-formula>
  <x-formula titulo="Color de cada día en la gráfica" :formula="$fColor" donde="Indicadores::resumen() → grafica.columnas">
    Cada punto equivale a “unidad” citas (máximo 14 puntos por columna). Solo se grafican días hábiles; las citas en días no hábiles se avisan debajo.
  </x-formula>
  <x-formula titulo="Capacidad del mes" :formula="$fCap" donde="CapacidadService::capacidadAgenda() · Indicadores::resumen() → ocupPct">
    Se mide en las jornadas donde se agenda este CUPS, para todas las entidades (no solo Comfenalco). Un espacio con bloqueo cuenta como bloqueado aunque tenga cita.
  </x-formula>

  {{-- ============================== 5. Consultas ============================== --}}
  <x-doc-seccion id="consultas" icono="code" titulo="Consultas SQL" sub="Están en app/Services/Pgp. Solo leen conteos o llaves, nunca datos de pacientes." />

  <x-callout tipo="consulta" titulo="Filtro base de las citas: fromCitasPgp() · SQL real para los filtros actuales" :plegable="true">
    <p>Lo comparten <x-c>resumenMes()</x-c>, <x-c>citasPorDia()</x-c> y <x-c>citasPorJornada()</x-c> en <x-c>CitasService</x-c>:</p>
    <x-codigo :codigo="$sqlBase" />
  </x-callout>

  <x-callout tipo="consulta" titulo="resumenMes(): totales por estado y pacientes distintos" :plegable="false">
    <x-codigo :codigo="$sqlResumen" />
    <p>Se ejecuta para el mes elegido y para el anterior (variaciones). Con los conteos por estado se arman total, canceladas, válidas, atendidas e incumplidas.</p>
  </x-callout>

  <x-callout tipo="consulta" titulo="citasPorDia(): citas por día y estado" :plegable="false">
    <x-codigo :codigo="$sqlDia" />
    <p>Alimenta la gráfica del Resumen, la tabla de Distribución diaria y el CSV de Exportar.</p>
  </x-callout>

  <x-callout tipo="consulta" titulo="citasPorJornada(): citas por jornada" :plegable="false">
    <x-codigo :codigo="$sqlJor" />
  </x-callout>

  @php
    $sqlCap = <<<'SQL'
-- 1. Jornadas donde se agenda el CUPS en el mes (si no hay, se usa el mes anterior)
SELECT DISTINCT C.CITJORNADA AS J FROM CIT_CITA C
 WHERE C.CITFECHA >= :ini AND C.CITFECHA < :fin AND C.CITCUPSQX IN (:codids);

-- 2. Bloqueos del mes en esas jornadas
SELECT H.IDJORNADA, H.IDESPECIALISTA, H.FECHA, H.HORA FROM CIT_BLOQUEOHORA H
 WHERE H.FECHA >= :ini AND H.FECHA < :fin AND H.IDJORNADA IN (:jornadas);

-- 3. Citas no canceladas del mes en esas jornadas (todas las entidades)
SELECT E.CITJORNADA, E.CITESPECIALISTA, E.CITFECHA, E.CITHORA FROM CIT_CITA E
 WHERE E.CITFECHA >= :ini AND E.CITFECHA < :fin AND E.CITJORNADA IN (:jornadas) AND E.CITESTADO <> 1;

-- 4. Espacios de agenda del mes en esas jornadas
SELECT A.IDJORNADA, A.IDESPECIALISTA, B.FECHACONSULTA, B.HORA
  FROM CIT_HORARIOS A INNER JOIN CIT_HORARIOSDET B ON B.REGISTRO = A.REGISTRO
 WHERE B.FECHACONSULTA >= :ini AND B.FECHACONSULTA < :fin AND A.IDJORNADA IN (:jornadas);
SQL;
  @endphp
  <x-callout tipo="consulta" titulo="capacidadAgenda(): espacios, bloqueos y citas" :plegable="false">
    <x-codigo :codigo="$sqlCap" />
    <p>Las consultas 2 y 3 se guardan como conjuntos con la llave <x-c>jornada|especialista|fecha|hora</x-c> (<x-c>CapacidadService::llave()</x-c>);
    luego se recorre cada espacio (4) y se clasifica como bloqueado, asignado o libre.</p>
  </x-callout>

  <x-callout tipo="consejo" titulo="Por qué la capacidad se cruza en PHP">
    <p>La versión inicial hacía todo en una sola consulta con subconsultas <x-c>EXISTS</x-c> por cada espacio (~19.500 en el mes) y tardaba
    <strong>~35 s</strong>. Con 3 consultas simples y el cruce en PHP tarda <strong>~0,25 s</strong>, con resultados idénticos
    (verificado en 931001 y 890211 para nov y dic 2026). Evitar subconsultas correlacionadas contra <x-c>CIT_CITA</x-c> o <x-c>CIT_BLOQUEOHORA</x-c>.</p>
  </x-callout>

  {{-- ============================== 6. Caché ============================== --}}
  <x-doc-seccion id="cache" icono="refresh-cw" titulo="Caché y actualización" />

  <x-callout tipo="info" titulo="Cómo se actualizan los datos">
    <ul class="list-disc pl-5 flex flex-col gap-1">
      <li>Cada resultado de GCI se guarda en <x-c>storage/app/cache-gci/</x-c> durante <strong>{{ $minutos }} minutos</strong> (<x-c>PGP_CACHE_MINUTOS</x-c> en .env). En ese tiempo, otras cargas no consultan GCI.</li>
      <li>La página se <strong>recarga sola</strong> cada {{ $minutos }} minutos mientras la pestaña está visible; si estaba oculta, al volver a ella.</li>
      <li><strong>Actualizar ahora</strong> agrega <x-c>?actualizar=1</x-c>: ignora la caché y consulta GCI de una vez.</li>
      <li>El encabezado muestra la hora del dato <strong>más antiguo</strong> de la página. En el peor caso un dato tiene ~{{ $minutos * 2 }} minutos.</li>
      <li>Si una consulta falla, no se guarda nada (no queda un error en caché).</li>
    </ul>
  </x-callout>

  <x-callout tipo="nota" titulo="Limpieza automática">
    <p>Cada vez que se consulta GCI, <x-c>GciCache::limpiar()</x-c> borra los archivos vencidos y los temporales huérfanos, y si quedan más de
    <strong>{{ $maxArch }}</strong> (<x-c>PGP_CACHE_MAX_ARCHIVOS</x-c>), borra los más viejos. Se usa esta caché propia y no la de Laravel porque la de Laravel no borra sola los vencidos.</p>
    <p>Llaves: <x-c>resumen|cups|mes</x-c>, <x-c>dias|cups|mes</x-c>, <x-c>jornadas|cups|mes</x-c>, <x-c>capacidad|cups|mes</x-c> (el nombre del archivo es su md5).</p>
  </x-callout>

  {{-- ============================== 7. Hallazgos ============================== --}}
  <x-doc-seccion id="hallazgos" icono="bug" titulo="Hallazgos y datos útiles" />

  <x-callout tipo="hallazgo" titulo="El export de GCI no cuadra con “citas válidas”">
    <p>Agosto 2026, CUPS 931001, Comfenalco: <strong>7.357</strong> citas en total, de las cuales <strong>3.844</strong> están canceladas y
    <strong>3.513</strong> son válidas. Los exports de GCI incluyen canceladas, por eso se comparan con el <em>total</em> de la tarjeta “Citas agendadas”.</p>
    <p>Si el export además incluye otras entidades, el número sube: con todas las aseguradoras ese mes fueron <strong>7.958</strong>
    (Positiva 510, Colsanitas 36, Bolívar 23, AXA 19, Compensar 13).</p>
  </x-callout>

  <x-callout tipo="hallazgo" titulo="La inasistencia casi nunca se marca como incumplida">
    <p>La cita no atendida suele quedarse en estado 0 (Asignada) aunque ya pasó la fecha. En noviembre 2026, TF tuvo 3.946 atendidas,
    <strong>7 incumplidas</strong> y <strong>780 asignadas con fecha pasada</strong>. La fórmula actual da ~0,2 %; contando las asignadas pasadas da ~16,6 %
    (el 17 % que usa la planeación). Pendiente decidir si se corrige.</p>
  </x-callout>

  <x-callout tipo="info" titulo="Cancelaciones masivas en agosto 2026">
    <p>La mayoría de las canceladas de agosto tienen como causa <strong>TERREMOTO / TEMBLOR / CATÁSTROFE NATURAL</strong> (~970 entre mayúsculas y minúsculas)
    o el texto genérico <x-c>&lt;Motivo&gt;</x-c> (786). La causa está en <x-c>CIT_CITA.CITCANCELACAUSA</x-c> y es texto libre.</p>
  </x-callout>

  <x-callout tipo="nota" titulo="Entidad">
    <p>Se filtra con <x-c>GE_TERCEROS.TERNOMBRECOMERCIAL CONTAINING '{{ config('pgp.entidad') }}'</x-c>. En agosto 2026 solo hay un tercero con
    “COMFENALCO” en el nombre (TERID 18), así que el filtro no deja citas por fuera.</p>
  </x-callout>

  <x-callout tipo="nota" titulo="Capacidad mezcla entidades">
    <p>Los espacios de agenda son compartidos entre aseguradoras, así que “Capacidad del mes” cuenta citas de <strong>todas</strong> las entidades.
    Los indicadores de cupo solo cuentan Comfenalco.</p>
  </x-callout>

  <x-callout tipo="nota" titulo="Arrastre del mes siguiente">
    <p>Las terapias se agendan pocos días antes: medido el 2-dic-2026, enero tenía 3 citas de TF y febrero 0. El arrastre real de un mes
    solo existe cerca de su día 1; para planear antes hace falta el arrastre proyectado.</p>
  </x-callout>

  {{-- ============================== 8. Pendientes ============================== --}}
  <x-doc-seccion id="pendientes" icono="circle-help" titulo="Pendientes por definir" />
  <x-callout tipo="pregunta" titulo="Prioritarios (Excel de quejas TRANQUI)"><p>TRANQUI no se puede consultar en vivo; la reserva saldrá del Excel de quejas. Mientras <x-c>prioritarios</x-c> esté vacío, no se descuenta nada.</p></x-callout>
  <x-callout tipo="pregunta" titulo="CODID 594"><p>Hoy se suma a 938301 (neuro TO), pero se comporta como TO integral (938303). Falta confirmar.</p></x-callout>
  <x-callout tipo="pregunta" titulo="Jornadas ARL con entidad Comfenalco"><p>En Distribución diaria se marcan con la insignia ARL. Falta definir si cuentan contra el PGP.</p></x-callout>
  <x-callout tipo="pregunta" titulo="Cupo por mes"><p>El cupo es el de la nota técnica de agosto 2026 y se usa igual para todos los meses.</p></x-callout>

  {{-- ============================== 9. Guía ============================== --}}
  <x-doc-seccion id="guia" icono="wrench" titulo="Guía para desarrolladores" />

  <x-callout tipo="info" titulo="Comandos (PHP 8.2 de Laragon)" :plegable="true">
    <p>El PHP de consola por defecto de Laragon es 8.1; Laravel 12 necesita 8.2. Usar la ruta completa o cambiar la versión en Laragon → PHP:</p>
    <x-codigo lenguaje="powershell" :codigo="$cmds" />
  </x-callout>

  <x-callout tipo="consejo" titulo="Agregar o cambiar un CUPS" :plegable="false">
    <p>Editar <x-c>cups</x-c> en <x-c>config/pgp.php</x-c>. Para encontrar el <x-c>codid</x-c>:</p>
    <x-codigo codigo="SELECT CODID, CODCUPS, CODNOMBRE FROM GE_CODIGOS WHERE CODCUPS = '931001';" />
    <p>La clave del arreglo es el código CUPS (PHP la convierte a número: comparar con <x-c>(string) $c</x-c>).</p>
  </x-callout>

  <x-callout tipo="consejo" titulo="Nueva consulta a GCI" :plegable="false">
    <p>Agregar el método en un servicio de <x-c>app/Services</x-c> (recibe <x-c>GciConnection</x-c> por constructor y devuelve conteos), y llamarlo desde el controlador con caché:</p>
    <x-codigo lenguaje="php" :codigo="$ejConsulta" />
    <p>La llave debe incluir todo lo que cambia el resultado. Las fórmulas van en <x-c>Indicadores</x-c> (con prueba unitaria), no en la vista.</p>
  </x-callout>

  <x-callout tipo="consejo" titulo="Íconos" :plegable="false">
    <p>Íconos <strong>Lucide</strong> (lucide-static 0.460.0, licencia ISC) en <x-c>resources/icons/</x-c>:</p>
    <x-codigo lenguaje="blade" :codigo="$ejIconos" />
    <p>Para uno nuevo, copiar su <x-c>.svg</x-c> desde lucide.dev/icons a esa carpeta. Toman el color del texto.</p>
  </x-callout>

  <x-callout tipo="atencion" titulo="Recompilar estilos" :plegable="false">
    <p>Si se usan clases de Tailwind nuevas, hay que recompilar. Node viene con Laragon:</p>
    <x-codigo lenguaje="powershell" :codigo="$ejBuild" />
    <p>Vite 6 + Tailwind 3 porque el Node de Laragon es 18 (Vite 7 pide Node 20). El manifiesto de Vite evita que el navegador use CSS viejo.</p>
  </x-callout>

  <x-callout tipo="info" titulo="Conexión a GCI" :plegable="false">
    <p><x-c>GciConnection</x-c> lee <x-c>config/gci.php</x-c>, que toma de <x-c>.env</x-c> las llaves
    <x-c>GCI_HOST</x-c>, <x-c>GCI_PORT</x-c>, <x-c>GCI_DATABASE</x-c>, <x-c>GCI_USER</x-c>, <x-c>GCI_PASSWORD</x-c> y <x-c>GCI_CHARSET</x-c>, y arma:</p>
    <x-codigo lenguaje="dsn" codigo="firebird:dbname=HOST/PUERTO:RUTA_BD;charset=CHARSET" />
    <p>Requiere la extensión <x-c>pdo_firebird</x-c>. Para probarla: <a href="{{ route('conexion', $f->query()) }}">Conexión GCI</a>.</p>
  </x-callout>

  <x-callout tipo="peligro" titulo="Reglas que no se deben romper">
    <ul class="list-disc pl-5 flex flex-col gap-1">
      <li>No escribir en GCI (<x-c>INSERT</x-c>, <x-c>UPDATE</x-c>, <x-c>DELETE</x-c>): el dashboard es de solo lectura.</li>
      <li>No sacar datos de pacientes (nombres, documentos) de la capa de datos: solo conteos.</li>
      <li>Credenciales solo en <x-c>.env</x-c>; no subir <x-c>.env</x-c> ni <x-c>storage/</x-c> a git.</li>
    </ul>
  </x-callout>

  </article>
</div>
@endsection
