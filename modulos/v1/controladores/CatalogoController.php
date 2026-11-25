<?php

namespace v1\controladores;

use app\modelos\Alimento;
use app\modelos\CondicionVulnerabilidad;
use app\modelos\Configuracion;
use app\modelos\Diagnostico;
use app\modelos\Escolaridad;
use app\modelos\Estado;
use app\modelos\EstadoCivil;
use app\modelos\EstadoOcupacion;
use app\modelos\EstadoRegistro;
use app\modelos\EstatusMigratorio;
use app\modelos\Idioma;
use app\modelos\Insumo;
use app\modelos\InstitucionCanalizacion;
use app\modelos\MedioTransporte;
use app\modelos\Municipio;
use app\modelos\Modulo;
use app\modelos\MotivoEgreso;
use app\modelos\MotivoMovilidad;
use app\modelos\Nacionalidad;
use app\modelos\Ocupacion;
use app\modelos\Pais;
use app\modelos\Parentesco;
use app\modelos\Permiso;
use app\modelos\PrioridadAtencion;
use app\modelos\Servicio;
use app\modelos\Sexo;
use app\modelos\TipoAlbergue;
use app\modelos\TipoApoyo;
use app\modelos\TipoAtencionMedica;
use app\modelos\TipoComida;
use app\modelos\TipoDiscapacidad;
use app\modelos\TipoDocumento;
use app\modelos\TipoEspacio;
use app\modelos\TipoIngreso;
use app\modelos\TipoPersonaMovilidad;
use app\modelos\TrabajadorSocial;
use eDesarrollos\data\Respuesta;
use eDesarrollos\rest\AuthController;
use yii\db\Expression;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

/**
 * Punto de entrada para catálogos simples configurados explícitamente.
 *
 * Nunca descubre tablas desde la base de datos: cada catálogo debe declarar
 * su modelo, llave primaria, campos editables y permisos.
 */
class CatalogoController extends AuthController {

  public const CAMPO_TEXTO = 'texto';
  public const CAMPO_BOOLEANO = 'booleano';

  private $catalogoActual = null;

  public $accionesPermitidas = [
    'index',
    'post',
    'put',
    'delete',
    'importar-vista-previa',
    'importar-aplicar',
  ];
  public $importacionHabilitada = true;

  public $permisosAccion = [
    'index' => Permiso::MENU_CATALOGOS,
    'post' => Permiso::CONFIGURACION_EDITAR,
    'put' => Permiso::CONFIGURACION_EDITAR,
  ];

  public function beforeAction($action) {
    $identificador = trim((string)\Yii::$app->request->get('catalogo', ''));
    if ($identificador !== '') {
      $catalogo = $this->catalogosEditables()[$identificador] ?? null;
      if ($catalogo === null) {
        throw new NotFoundHttpException('El catálogo solicitado no está disponible.');
      }

      $this->catalogoActual = $catalogo;
      $this->modelClass = $catalogo['modelo'];
      $this->modeloID = $catalogo['llavePrimaria'];
      $this->nombreSingular = $catalogo['nombre'];
      $this->nombrePlural = $catalogo['nombre'];
      $this->permisosAccion = $this->permisosCatalogo($catalogo);

      $esImportacion = in_array($action->id, ['importar-vista-previa', 'importar-aplicar'], true);
      if ($esImportacion && !$catalogo['permiteCrear']) {
        throw new ForbiddenHttpException('Este catálogo no permite importar registros.');
      }
    }

    return parent::beforeAction($action);
  }

  public function actionIndex() {
    if ($this->catalogoActual === null) {
      $catalogos = array_filter($this->catalogosEditables(), function ($catalogo) {
        return $this->puede($this->permisosCatalogo($catalogo)['index'])
          && $this->puede($this->permisoMenu($catalogo));
      });

      return (new Respuesta())->detalle([
        'catalogos' => array_values(array_map(function ($catalogo) {
          return $this->describirCatalogo($catalogo);
        }, $catalogos))]);
    }

    return parent::actionIndex();
  }

  public function actionPost() {
    return $this->guardarCatalogo(true);
  }

  public function actionPut() {
    return $this->guardarCatalogo(false);
  }

  public function actionDelete() {
    if ($this->catalogoActual === null) {
      throw new NotFoundHttpException('Debe seleccionar un catálogo.');
    }

    if (!$this->catalogoActual['permiteEliminar']) {
      throw new ForbiddenHttpException('Este catálogo no permite eliminar registros.');
    }

    $modelo = $this->buscarRegistroVigente();
    $modelo->eliminado = new Expression('now()');
    if (!$modelo->save(false, ['eliminado', 'idUsuarioModificador'])) {
      return (new Respuesta($modelo))
        ->esError()
        ->mensaje("No se pudo eliminar el registro de {$this->catalogoActual['nombre']}");
    }

    return (new Respuesta())->mensaje("Registro de {$this->catalogoActual['nombre']} eliminado");
  }

  public function buscador(&$query, $request) {
    if ($this->catalogoActual === null) {
      return;
    }

    $id = trim((string)$request->get($this->modeloID, ''));
    if ($id !== '') {
      $query->andWhere([$this->modeloID => $id]);
    }

    $activo = trim((string)$request->get('activo', ''));
    if ($activo !== '' && (new $this->modelClass())->hasAttribute('activo')) {
      $query->andWhere(['activo' => filter_var($activo, FILTER_VALIDATE_BOOLEAN)]);
    }

    // Filtros exactos que el catálogo declara (por ejemplo, municipio por estado).
    foreach ($this->catalogoActual['filtros'] ?? [] as $atributo) {
      $valor = trim((string)$request->get($atributo, ''));
      if ($valor !== '') {
        $query->andWhere([$atributo => $valor]);
      }
    }

    $buscar = trim((string)$request->get('buscar', ''));
    if ($buscar === '') {
      return;
    }

    $condiciones = ['OR'];
    foreach ($this->catalogoActual['campos'] as $campo) {
      $esTexto = ($campo['tipo'] ?? self::CAMPO_TEXTO) === self::CAMPO_TEXTO;
      $esBuscable = $campo['buscable'] ?? ($campo['editable'] ?? false);
      if ($esBuscable && $esTexto) {
        $condiciones[] = ['ilike', $campo['id'], $buscar];
      }
    }
    if (count($condiciones) > 1) {
      $query->andWhere($condiciones);
    }
  }

  private function guardarCatalogo(bool $esAlta) {
    if ($this->catalogoActual === null) {
      throw new NotFoundHttpException('Debe seleccionar un catálogo.');
    }

    $modelo = $this->catalogoActual['llaveGenerada']
      ? $this->modeloConLlaveGenerada($esAlta)
      : $this->modeloConLlaveNatural();

    $datos = [];
    foreach ($this->catalogoActual['campos'] as $campo) {
      $id = $campo['id'];
      if (($campo['editable'] ?? false) && $this->req->getBodyParam($id, null) !== null) {
        $datos[$id] = $this->req->getBodyParam($id);
      }
    }

    $this->prepararModeloAccionActual($modelo);
    $modelo->load($datos, '');
    if ($modelo->hasAttribute('idUsuario')) {
      $modelo->idUsuario = $this->usuario->id;
    }

    if (!$modelo->save()) {
      return (new Respuesta($modelo))
        ->esError()
        ->mensaje("Hubo un problema al guardar {$this->catalogoActual['nombre']}");
    }

    $modelo->refresh();
    return (new Respuesta($modelo))->mensaje("{$this->catalogoActual['nombre']} guardado");
  }

  /**
   * Catálogos con UUID: el alta siempre crea un registro nuevo y la edición
   * exige un registro vigente.
   */
  private function modeloConLlaveGenerada(bool $esAlta) {
    if (!$esAlta) {
      $modelo = $this->buscarRegistroVigente();
      $modelo->modificado = new Expression('now()');
      return $modelo;
    }

    if (!$this->catalogoActual['permiteCrear']) {
      throw new ForbiddenHttpException('Este catálogo no permite agregar registros.');
    }

    $modelo = new $this->modelClass();
    $modelo->uuid();
    $modelo->creado = new Expression('now()');
    return $modelo;
  }

  /**
   * Catálogos con llave capturada (por ejemplo Configuración): se actualiza
   * el registro si la llave existe y se crea en caso contrario.
   */
  private function modeloConLlaveNatural() {
    $llave = $this->catalogoActual['llavePrimaria'];
    $valorLlave = trim((string)$this->req->getBodyParam($llave, ''));
    $modelo = $valorLlave !== '' ? $this->modelClass::findOne([$llave => $valorLlave]) : null;

    if ($modelo === null) {
      $modelo = new $this->modelClass();
      $modelo->creado = new Expression('now()');
    } else {
      $modelo->modificado = new Expression('now()');
    }

    return $modelo;
  }

  private function buscarRegistroVigente() {
    $llave = $this->catalogoActual['llavePrimaria'];
    $valorLlave = trim((string)$this->req->getBodyParam($llave, ''));
    $modelo = null;

    if ($valorLlave !== '') {
      $modelo = $this->modelClass::findOne([
        $llave => $valorLlave,
        'eliminado' => null,
      ]);
    }

    if ($modelo === null) {
      throw new NotFoundHttpException("No se encontró el registro de {$this->catalogoActual['nombre']}.");
    }

    return $modelo;
  }

  private function describirCatalogo(array $catalogo): array {
    $permisos = $this->permisosCatalogo($catalogo);

    return [
      'id' => $catalogo['id'],
      'nombre' => $catalogo['nombre'],
      'descripcion' => $catalogo['descripcion'],
      'llavePrimaria' => $catalogo['llavePrimaria'],
      'permisoMenu' => $this->permisoMenu($catalogo),
      'campos' => $catalogo['campos'],
      'permiteCrear' => $catalogo['permiteCrear'],
      'permiteEliminar' => $catalogo['permiteEliminar'],
      'acciones' => [
        'crear' => $catalogo['permiteCrear'] && $this->puede($permisos['post']),
        'editar' => $this->puede($permisos['put']),
        'eliminar' => $catalogo['permiteEliminar'] && $this->puede($permisos['delete'] ?? null),
        'importar' => $catalogo['permiteCrear'] && $this->puede($permisos['importar-aplicar']),
        'exportar' => $this->puede($this->permisosExportacion($catalogo)),
      ],
    ];
  }

  private function catalogosEditables(): array {
    $catalogos = [
      'configuracion' => [
        'id' => 'configuracion',
        'nombre' => 'Configuración de ejemplo',
        'descripcion' => 'Catálogo de prueba con edición directa en la tabla.',
        'modelo' => Configuracion::class,
        'recurso' => Modulo::CONFIGURACION,
        'llavePrimaria' => 'clave',
        'llaveGenerada' => false,
        'permiteCrear' => true,
        'permiteEliminar' => false,
        'campos' => [
          ['id' => 'clave', 'titulo' => 'Clave', 'editable' => true],
          ['id' => 'valor', 'titulo' => 'Valor', 'editable' => true],
          ['id' => 'creado', 'titulo' => 'Creado', 'editable' => false],
          ['id' => 'modificado', 'titulo' => 'Modificado', 'editable' => false],
        ],
      ],
      'trabajador-social' => [
        'id' => 'trabajador-social',
        'nombre' => TrabajadorSocial::nombrePlural(),
        'descripcion' => 'Trabajadores sociales que atienden a familiares de pacientes hospitalizados.',
        'modelo' => TrabajadorSocial::class,
        'recurso' => 'TRABAJADOR_SOCIAL',
        'llavePrimaria' => 'id',
        'llaveGenerada' => true,
        'permiteCrear' => true,
        'permiteEliminar' => true,
        'campos' => [
          ['id' => 'nombre', 'titulo' => 'Nombre', 'editable' => true, 'requerido' => true, 'maximo' => 200],
          ['id' => 'curp', 'titulo' => 'CURP', 'editable' => true, 'maximo' => 18],
          ['id' => 'activo', 'titulo' => 'Activo', 'editable' => true, 'tipo' => self::CAMPO_BOOLEANO],
        ],
      ],
    ];

    foreach ($this->catalogosDeLista() as $id => [$modelo, $descripcion, $esSistema, $recurso]) {
      $catalogos[$id] = $this->configurarCatalogoDeLista($id, $modelo, $descripcion, $esSistema, $recurso);
    }

    return array_merge($catalogos, $this->catalogosGeograficos());
  }

  /**
   * Catálogos de lista: identificador => [modelo, descripción, es de sistema,
   * recurso]. El recurso da nombre al módulo y a los permisos de la tabla
   * (MENU_CATALOGOS_<RECURSO>, <RECURSO>_CREAR...) y debe coincidir con la
   * migración m261124_120000_permisos_por_catalogo; algunos son más cortos
   * que el identificador porque Permiso.id admite 36 caracteres.
   * Los de sistema conservan sus claves porque la lógica de la aplicación
   * depende de ellas: no se agregan ni eliminan registros desde la interfaz.
   */
  private function catalogosDeLista(): array {
    return [
      'tipo-albergue' => [TipoAlbergue::class, 'Tipos de albergue que definen el formulario de registro.', true, 'TIPO_ALBERGUE'],
      'pais' => [Pais::class, 'Países de origen, procedencia y destino.', false, 'PAIS'],
      'nacionalidad' => [Nacionalidad::class, 'Nacionalidades de las personas registradas.', false, 'NACIONALIDAD'],
      'idioma' => [Idioma::class, 'Idiomas que habla la persona.', false, 'IDIOMA'],
      'sexo' => [Sexo::class, 'Sexo o género de la persona.', false, 'SEXO'],
      'estado-civil' => [EstadoCivil::class, 'Estado civil de la persona.', false, 'ESTADO_CIVIL'],
      'tipo-documento' => [TipoDocumento::class, 'Tipos de documento de identificación.', false, 'TIPO_DOCUMENTO'],
      'tipo-persona-movilidad' => [TipoPersonaMovilidad::class, 'Clasificación de la persona en movilidad.', false, 'PERSONA_MOVILIDAD'],
      'motivo-movilidad' => [MotivoMovilidad::class, 'Motivos por los que la persona se desplaza.', false, 'MOTIVO_MOVILIDAD'],
      'condicion-vulnerabilidad' => [CondicionVulnerabilidad::class, 'Condiciones que requieren atención prioritaria.', false, 'VULNERABILIDAD'],
      'tipo-discapacidad' => [TipoDiscapacidad::class, 'Tipos de discapacidad.', false, 'TIPO_DISCAPACIDAD'],
      'servicio' => [Servicio::class, 'Servicios que otorga el albergue.', false, 'SERVICIO'],
      'institucion-canalizacion' => [InstitucionCanalizacion::class, 'Instituciones a las que se canaliza a las personas.', false, 'INSTITUCION'],
      'tipo-ingreso' => [TipoIngreso::class, 'Tipos de ingreso al albergue.', false, 'TIPO_INGRESO'],
      'motivo-egreso' => [MotivoEgreso::class, 'Motivos de salida del albergue.', false, 'MOTIVO_EGRESO'],
      'tipo-espacio' => [TipoEspacio::class, 'Tipos de espacio: áreas, dormitorios, habitaciones y camas.', false, 'TIPO_ESPACIO'],
      'estado-ocupacion' => [EstadoOcupacion::class, 'Estados de ocupación de los espacios.', true, 'ESTADO_OCUPACION'],
      'estado-registro' => [EstadoRegistro::class, 'Estados del registro de una persona.', true, 'ESTADO_REGISTRO'],
      'parentesco' => [Parentesco::class, 'Parentescos entre integrantes de un grupo familiar.', false, 'PARENTESCO'],
      'escolaridad' => [Escolaridad::class, 'Nivel de escolaridad.', false, 'ESCOLARIDAD'],
      'ocupacion' => [Ocupacion::class, 'Ocupación de la persona.', false, 'OCUPACION'],
      'estatus-migratorio' => [EstatusMigratorio::class, 'Situación migratoria de la persona.', false, 'ESTATUS_MIGRATORIO'],
      'tipo-atencion-medica' => [TipoAtencionMedica::class, 'Tipos de atención médica.', false, 'TIPO_ATENCION_MEDICA'],
      'diagnostico' => [Diagnostico::class, 'Diagnósticos o padecimientos frecuentes.', false, 'DIAGNOSTICO'],
      'insumo' => [Insumo::class, 'Insumos que se entregan a las personas.', false, 'INSUMO'],
      'medio-transporte' => [MedioTransporte::class, 'Medios de transporte de llegada.', false, 'MEDIO_TRANSPORTE'],
      'prioridad-atencion' => [PrioridadAtencion::class, 'Prioridad de atención de un caso.', false, 'PRIORIDAD_ATENCION'],
      'tipo-comida' => [TipoComida::class, 'Tiempos de comida para la programación de alimentos.', true, 'TIPO_COMIDA'],
      'alimento' => [Alimento::class, 'Alimentos para la programación y el control diario.', false, 'ALIMENTO'],
      'tipo-apoyo' => [TipoApoyo::class, 'Tipos de apoyo que se otorgan al ingresar al albergue.', false, 'TIPO_APOYO'],
    ];
  }

  /**
   * Estados y municipios del INEGI: de sólo lectura y sin pantalla ni permiso
   * de menú; sólo alimentan las listas de selección (CATALOGO_VER).
   */
  private function catalogosGeograficos(): array {
    return [
      'estado' => [
        'id' => 'estado',
        'nombre' => Estado::nombrePlural(),
        'descripcion' => 'Entidades federativas (catálogo del INEGI).',
        'modelo' => Estado::class,
        'recurso' => 'ESTADO',
        'llavePrimaria' => 'id',
        'llaveGenerada' => true,
        'permiteCrear' => false,
        'permiteEliminar' => false,
        'campos' => [
          ['id' => 'clave', 'titulo' => 'Clave', 'editable' => false, 'buscable' => true],
          ['id' => 'nombre', 'titulo' => 'Nombre', 'editable' => false, 'buscable' => true],
        ],
      ],
      'municipio' => [
        'id' => 'municipio',
        'nombre' => Municipio::nombrePlural(),
        'descripcion' => 'Municipios por entidad federativa (catálogo del INEGI).',
        'modelo' => Municipio::class,
        'recurso' => 'MUNICIPIO',
        'llavePrimaria' => 'id',
        'llaveGenerada' => true,
        'permiteCrear' => false,
        'permiteEliminar' => false,
        'filtros' => ['idEstado'],
        'campos' => [
          ['id' => 'nombre', 'titulo' => 'Nombre', 'editable' => false, 'buscable' => true],
        ],
      ],
    ];
  }

  private function configurarCatalogoDeLista(string $id, string $modelo, string $descripcion, bool $esSistema, string $recurso): array {
    return [
      'id' => $id,
      'nombre' => $modelo::nombrePlural(),
      'descripcion' => $descripcion,
      'modelo' => $modelo,
      'recurso' => $recurso,
      'llavePrimaria' => 'id',
      'llaveGenerada' => true,
      'permiteCrear' => !$esSistema,
      'permiteEliminar' => !$esSistema,
      'campos' => [
        ['id' => 'clave', 'titulo' => 'Clave', 'editable' => !$esSistema, 'maximo' => 50],
        ['id' => 'nombre', 'titulo' => 'Nombre', 'editable' => true, 'requerido' => true, 'maximo' => 150],
        ['id' => 'descripcion', 'titulo' => 'Descripción', 'editable' => true, 'maximo' => 500],
        ['id' => 'activo', 'titulo' => 'Activo', 'editable' => true, 'tipo' => self::CAMPO_BOOLEANO],
      ],
    ];
  }

  /**
   * Permisos de cada acción. Configuración conserva los de la plantilla; los
   * catálogos del albergue usan permisos por tabla, salvo la consulta
   * (CATALOGO_VER), que también alimenta las listas de selección.
   */
  private function permisosCatalogo(array $catalogo): array {
    $recurso = $catalogo['recurso'];

    if ($recurso === Modulo::CONFIGURACION) {
      return [
        'index' => $this->esExportacion()
          ? $this->permisosExportacion($catalogo)
          : Permiso::MENU_CATALOGOS,
        'post' => Permiso::CONFIGURACION_EDITAR,
        'put' => Permiso::CONFIGURACION_EDITAR,
        'importar-vista-previa' => [
          Permiso::MENU_CATALOGOS,
          Permiso::catalogoImportar($recurso),
        ],
        'importar-aplicar' => [
          Permiso::MENU_CATALOGOS,
          Permiso::catalogoImportar($recurso),
        ],
      ];
    }

    return [
      'index' => $this->esExportacion()
        ? $this->permisosExportacion($catalogo)
        : Permiso::CATALOGO_VER,
      'post' => Permiso::catalogoCrear($recurso),
      'put' => Permiso::catalogoEditar($recurso),
      'delete' => Permiso::catalogoEliminar($recurso),
      'importar-vista-previa' => Permiso::catalogoImportar($recurso),
      'importar-aplicar' => Permiso::catalogoImportar($recurso),
    ];
  }

  private function permisosExportacion(array $catalogo): array {
    $recurso = $catalogo['recurso'];

    if ($recurso === Modulo::CONFIGURACION) {
      return [
        Permiso::MENU_CATALOGOS,
        Permiso::catalogoExportar($recurso),
      ];
    }

    return [
      Permiso::CATALOGO_VER,
      Permiso::catalogoExportar($recurso),
    ];
  }

  /**
   * Permiso que muestra el catálogo en el menú y en la pantalla Catálogos.
   */
  private function permisoMenu(array $catalogo): string {
    if ($catalogo['recurso'] === Modulo::CONFIGURACION) {
      return Permiso::MENU_CATALOGOS;
    }

    return Permiso::catalogoMenu($catalogo['recurso']);
  }

  private function esExportacion(): bool {
    $formato = strtolower((string)\Yii::$app->request->get('formato', 'json'));
    return !in_array($formato, ['json', 'xml', 'html'], true);
  }
}
