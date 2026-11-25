<?php

namespace app\modelos;

use Yii;
use yii\db\Expression;

/**
 * Ingreso de una persona a un albergue. Los campos que se capturan dependen
 * del tipo de albergue: el familiar registra la situación migratoria y el de
 * familiares de pacientes hospitalizados, los datos del paciente.
 *
 * @property string $id
 * @property string $folio
 * @property string $idPersona
 * @property string $idAlbergue
 * @property string $idEstadoRegistro
 * @property string $fechaIngreso
 * @property string|null $idTipoIngreso
 * @property string|null $idTipoApoyo
 * @property string|null $idPrioridadAtencion
 * @property string|null $idMedioTransporte
 * @property string|null $motivoIngreso
 * @property string|null $idUsuarioResponsable
 * @property string|null $contactoNombre
 * @property string|null $contactoTelefono
 * @property string|null $idEstatusMigratorio
 * @property string|null $idTipoPersonaMovilidad
 * @property string|null $idMotivoMovilidad
 * @property string|null $idPaisProcedencia
 * @property string|null $idPaisDestino
 * @property string|null $expediente
 * @property string|null $clasificacion
 * @property string|null $nombrePaciente
 * @property int|null $edadPaciente
 * @property string|null $idSexoPaciente
 * @property string|null $camaServicio
 * @property string|null $idDiagnostico
 * @property string|null $diagnosticoDetalle
 * @property string|null $idTrabajadorSocial
 * @property string|null $observaciones
 * @property string|null $idEstanciaTitular
 * @property string|null $idParentesco
 * @property string|null $fechaEgreso
 * @property string|null $idMotivoEgreso
 * @property string|null $destino
 * @property string|null $idInstitucionReceptora
 * @property string|null $idUsuarioEgreso
 * @property string|null $observacionesEgreso
 * @property string|null $idUsuarioCreador
 * @property string|null $idUsuarioModificador
 * @property string|null $creado
 * @property string|null $modificado
 * @property string|null $eliminado
 *
 * @property Persona $persona
 * @property Albergue $albergue
 * @property EstadoRegistro $estadoRegistro
 * @property Estancia|null $estanciaTitular
 * @property Estancia[] $acompanantes
 * @property Parentesco|null $parentesco
 * @property AsignacionEspacio|null $asignacionActual
 */
class Estancia extends ModeloBase {

  /**
   * Minutos de tolerancia para una fecha de ingreso adelantada (diferencias
   * de reloj entre el equipo de captura y el servidor).
   */
  private const TOLERANCIA_FECHA_FUTURA = 10;

  /**
   * Columna de referencia => modelo del catálogo.
   */
  private const REFERENCIAS = [
    'idTipoIngreso' => TipoIngreso::class,
    'idTipoApoyo' => TipoApoyo::class,
    'idPrioridadAtencion' => PrioridadAtencion::class,
    'idMedioTransporte' => MedioTransporte::class,
    'idEstatusMigratorio' => EstatusMigratorio::class,
    'idTipoPersonaMovilidad' => TipoPersonaMovilidad::class,
    'idMotivoMovilidad' => MotivoMovilidad::class,
    'idPaisProcedencia' => Pais::class,
    'idPaisDestino' => Pais::class,
    'idSexoPaciente' => Sexo::class,
    'idDiagnostico' => Diagnostico::class,
    'idTrabajadorSocial' => TrabajadorSocial::class,
    'idParentesco' => Parentesco::class,
  ];

  /**
   * Campos que sólo aplican al albergue de familiares de pacientes.
   */
  public const CAMPOS_HOSPITALARIO = [
    'expediente',
    'clasificacion',
    'nombrePaciente',
    'edadPaciente',
    'idSexoPaciente',
    'camaServicio',
    'idDiagnostico',
    'diagnosticoDetalle',
    'idTrabajadorSocial',
  ];

  /**
   * Campos que sólo aplican al albergue familiar.
   */
  /**
   * Datos del egreso: sólo los asigna la acción de egreso, nunca el
   * formulario del registro.
   */
  public const CAMPOS_EGRESO = [
    'fechaEgreso',
    'idMotivoEgreso',
    'destino',
    'idInstitucionReceptora',
    'idUsuarioEgreso',
    'observacionesEgreso',
  ];

  public const CAMPOS_FAMILIAR = [
    'idEstatusMigratorio',
    'idTipoPersonaMovilidad',
    'idMotivoMovilidad',
    'idPaisProcedencia',
    'idPaisDestino',
  ];

  public static function tableName() {
    return 'Estancia';
  }

  public static function nombreSingular() {
    return 'Registro';
  }

  public static function nombrePlural() {
    return 'Registros';
  }

  public function rules() {
    $reglas = [
      // trim antes de default: así un texto vacío queda en null y no en ''.
      [['motivoIngreso', 'contactoNombre', 'contactoTelefono', 'expediente', 'clasificacion', 'nombrePaciente', 'camaServicio', 'diagnosticoDetalle', 'observaciones'], 'trim'],
      [[
        'motivoIngreso',
        'idUsuarioResponsable',
        'contactoNombre',
        'contactoTelefono',
        'expediente',
        'clasificacion',
        'nombrePaciente',
        'edadPaciente',
        'camaServicio',
        'diagnosticoDetalle',
        'observaciones',
      ], 'default', 'value' => null],
      [array_keys(self::REFERENCIAS), 'default', 'value' => null],
      [['idEstanciaTitular'], 'default', 'value' => null],
      [['idEstadoRegistro'], 'default', 'value' => function () {
        $activo = EstadoRegistro::porClave(EstadoRegistro::ACTIVO);
        return $activo === null ? null : $activo->id;
      }],
      [['id', 'idPersona', 'idAlbergue', 'idEstadoRegistro', 'fechaIngreso'], 'required'],
      [['fechaIngreso'], 'validarFechaIngreso'],
      [['motivoIngreso', 'diagnosticoDetalle'], 'string', 'max' => 500],
      [['contactoNombre', 'nombrePaciente'], 'string', 'max' => 200],
      [['contactoTelefono'], 'string', 'max' => 30],
      [['expediente', 'clasificacion'], 'string', 'max' => 50],
      [['camaServicio'], 'string', 'max' => 100],
      [['observaciones'], 'string', 'max' => 1000],
      [['edadPaciente'], 'integer', 'min' => 0, 'max' => Persona::EDAD_MAXIMA],
      [['nombrePaciente'], 'validarDatosPaciente', 'skipOnEmpty' => false],
      [['idEstadoRegistro'], 'validarIngresoActivo'],
      [['idEstadoRegistro'], 'validarEstadoEgreso'],
      // Egreso: '!' evita la asignación masiva; los llena EgresoController.
      [['!destino', '!observacionesEgreso'], 'trim'],
      [['!destino'], 'string', 'max' => 300],
      [['!observacionesEgreso'], 'string', 'max' => 1000],
      [['!idMotivoEgreso', '!idInstitucionReceptora', '!idUsuarioEgreso'], 'string', 'max' => 36],
      [['!fechaEgreso'], 'safe'],
      [['!idMotivoEgreso'], 'exist', 'skipOnError' => true, 'targetClass' => MotivoEgreso::class, 'targetAttribute' => ['idMotivoEgreso' => 'id'], 'filter' => ['eliminado' => null]],
      [['!idInstitucionReceptora'], 'exist', 'skipOnError' => true, 'targetClass' => InstitucionCanalizacion::class, 'targetAttribute' => ['idInstitucionReceptora' => 'id'], 'filter' => ['eliminado' => null]],
      [['idEstanciaTitular'], 'validarTitular', 'skipOnEmpty' => false],
      [['creado', 'modificado', 'eliminado'], 'safe'],
      [array_merge(['id', 'idPersona', 'idAlbergue', 'idEstadoRegistro', 'idUsuarioResponsable', 'idUsuarioCreador', 'idUsuarioModificador', 'idEstanciaTitular'], array_keys(self::REFERENCIAS)), 'string', 'max' => 36],
      // El folio lo genera beforeSave; '!' evita que llegue desde la petición.
      [['!folio'], 'string', 'max' => 20],
      [['idPersona'], 'exist', 'skipOnError' => true, 'targetClass' => Persona::class, 'targetAttribute' => ['idPersona' => 'id'], 'filter' => ['eliminado' => null]],
      [['idAlbergue'], 'exist', 'skipOnError' => true, 'targetClass' => Albergue::class, 'targetAttribute' => ['idAlbergue' => 'id'], 'filter' => ['eliminado' => null]],
      [['idEstadoRegistro'], 'exist', 'skipOnError' => true, 'targetClass' => EstadoRegistro::class, 'targetAttribute' => ['idEstadoRegistro' => 'id'], 'filter' => ['eliminado' => null]],
      [['idUsuarioResponsable'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['idUsuarioResponsable' => 'id']],
      [['idUsuarioCreador'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['idUsuarioCreador' => 'id']],
      [['idUsuarioModificador'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['idUsuarioModificador' => 'id']],
    ];

    foreach (self::REFERENCIAS as $atributo => $clase) {
      $reglas[] = [[$atributo], 'exist', 'skipOnError' => true, 'targetClass' => $clase, 'targetAttribute' => [$atributo => 'id'], 'filter' => ['eliminado' => null]];
    }

    return $reglas;
  }

  public function validarFechaIngreso($atributo): void {
    $marca = strtotime((string)$this->$atributo);
    if ($marca === false) {
      $this->addError($atributo, 'La fecha de ingreso no es válida.');
      return;
    }

    if ($marca > time() + self::TOLERANCIA_FECHA_FUTURA * 60) {
      $this->addError($atributo, 'La fecha de ingreso no puede ser posterior a este momento.');
    }
  }

  /**
   * En el albergue para familiares de pacientes hospitalizados el nombre del
   * paciente es obligatorio.
   */
  public function validarDatosPaciente($atributo): void {
    if (!$this->esHospitalario()) {
      return;
    }

    if ($this->$atributo === null || $this->$atributo === '') {
      $this->addError($atributo, 'Captura el nombre del paciente.');
    }
  }

  /**
   * Una persona no puede tener dos ingresos activos al mismo tiempo.
   */
  public function validarIngresoActivo($atributo): void {
    $activo = EstadoRegistro::porClave(EstadoRegistro::ACTIVO);
    if ($activo === null || $this->$atributo !== $activo->id || !$this->idPersona) {
      return;
    }

    $query = static::find()
      ->with('albergue')
      ->andWhere(['idPersona' => $this->idPersona])
      ->andWhere(['idEstadoRegistro' => $activo->id])
      ->andWhere(['eliminado' => null]);

    if (!$this->isNewRecord) {
      $query->andWhere(['!=', 'id', $this->id]);
    }

    $otroIngreso = $query->one();
    if ($otroIngreso !== null) {
      $this->addError($atributo, "La persona ya tiene un ingreso activo (folio {$otroIngreso->folio}, {$otroIngreso->albergue->nombre}).");
    }
  }

  /**
   * El titular debe ser otro registro del mismo albergue. Si se elige a un
   * acompañante, el registro se liga a su titular (el grupo tiene un solo
   * nivel). Sin titular no hay parentesco.
   */
  public function validarTitular($atributo): void {
    if ($this->$atributo === null || $this->$atributo === '') {
      $this->$atributo = null;
      $this->idParentesco = null;
      return;
    }

    $titular = static::findOne(['id' => $this->$atributo, 'eliminado' => null]);
    if ($titular !== null && $titular->idEstanciaTitular !== null) {
      $titular = static::findOne(['id' => $titular->idEstanciaTitular, 'eliminado' => null]);
    }

    if ($titular === null) {
      $this->addError($atributo, 'No se encontró el registro del titular.');
      return;
    }

    $this->$atributo = $titular->id;

    if ($titular->id === $this->id) {
      $this->addError($atributo, 'Un registro no puede ser su propio titular.');
      return;
    }

    if ($titular->idAlbergue !== $this->idAlbergue) {
      $this->addError($atributo, 'El titular debe estar registrado en el mismo albergue.');
      return;
    }

    if ($this->idPersona && $titular->idPersona === $this->idPersona) {
      $this->addError($atributo, 'La persona no puede ser su propio titular.');
      return;
    }

    if ($this->isNewRecord) {
      $activo = EstadoRegistro::porClave(EstadoRegistro::ACTIVO);
      if ($activo !== null && $titular->idEstadoRegistro !== $activo->id) {
        $this->addError($atributo, "El registro del titular (folio {$titular->folio}) ya no está activo.");
        return;
      }
    } elseif ($this->getAcompanantes()->exists()) {
      $this->addError($atributo, 'Este registro es titular de un grupo familiar; no puede integrarse a otro.');
      return;
    }

    if ($this->idParentesco === null || $this->idParentesco === '') {
      $this->addError('idParentesco', 'Indica el parentesco con el titular.');
    }
  }

  /**
   * Integrantes del grupo familiar (titular primero), resumidos para la
   * pantalla del registro. Vacío si el registro no pertenece a un grupo.
   */
  public function getGrupoFamiliar(): array {
    $idTitular = $this->idEstanciaTitular ?? $this->id;
    $registros = static::find()
      ->with(['persona', 'parentesco', 'estadoRegistro'])
      ->andWhere(['eliminado' => null])
      ->andWhere(['OR', ['id' => $idTitular], ['idEstanciaTitular' => $idTitular]])
      ->orderBy(['fechaIngreso' => SORT_ASC, 'folio' => SORT_ASC])
      ->all();

    if (count($registros) < 2) {
      return [];
    }

    usort($registros, function (Estancia $a, Estancia $b) use ($idTitular) {
      return ($b->id === $idTitular) <=> ($a->id === $idTitular);
    });

    return array_map(function (Estancia $registro) use ($idTitular) {
      return [
        'id' => $registro->id,
        'folio' => $registro->folio,
        'idPersona' => $registro->idPersona,
        'nombreCompleto' => $registro->persona === null ? null : $registro->persona->nombreCompleto,
        'edad' => $registro->persona === null ? null : $registro->persona->edad,
        'esTitular' => $registro->id === $idTitular,
        'parentesco' => $registro->parentesco === null ? null : $registro->parentesco->nombre,
        'estadoRegistro' => $registro->estadoRegistro === null ? null : $registro->estadoRegistro->nombre,
        'claveEstadoRegistro' => $registro->estadoRegistro === null ? null : $registro->estadoRegistro->clave,
        'fechaIngreso' => $registro->fechaIngreso,
      ];
    }, $registros);
  }

  /**
   * El estado Egresado va siempre con los datos de egreso: se llega a él con
   * "Registrar egreso" y se sale con "Cancelar egreso".
   */
  public function validarEstadoEgreso($atributo): void {
    $estado = EstadoRegistro::findOne(['id' => $this->$atributo]);
    $esEgresado = $estado !== null && $estado->clave === EstadoRegistro::EGRESADO;
    $tieneEgreso = $this->fechaEgreso !== null && $this->fechaEgreso !== '';

    if ($esEgresado && !$tieneEgreso) {
      $this->addError($atributo, 'Para egresar a la persona usa "Registrar egreso".');
    }

    if (!$esEgresado && $tieneEgreso) {
      $this->addError($atributo, 'El registro tiene egreso; para reactivarlo usa "Cancelar egreso".');
    }
  }

  public function claveEstado(): ?string {
    $estado = EstadoRegistro::findOne(['id' => $this->idEstadoRegistro]);
    return $estado === null ? null : $estado->clave;
  }

  /**
   * Sólo los registros vigentes en el albergue ocupan espacio.
   */
  public function admiteEspacio(): bool {
    return !in_array($this->claveEstado(), [EstadoRegistro::EGRESADO, EstadoRegistro::DUPLICADO], true);
  }

  /**
   * Días transcurridos desde el ingreso hasta el egreso (o hasta hoy).
   */
  public function getDiasEstancia(): ?int {
    if (!$this->fechaIngreso) {
      return null;
    }

    $ingreso = new \DateTimeImmutable((string)$this->fechaIngreso);
    $fin = $this->fechaEgreso ? new \DateTimeImmutable((string)$this->fechaEgreso) : new \DateTimeImmutable();
    if ($fin < $ingreso) {
      return 0;
    }

    $zona = new \DateTimeZone(Yii::$app->timeZone);
    return (int)$ingreso->setTimezone($zona)->setTime(0, 0)
      ->diff($fin->setTimezone($zona)->setTime(0, 0))
      ->days;
  }

  /**
   * Termina la asignación de espacio vigente y actualiza el estado del espacio.
   *
   * @param string|Expression|null $fecha
   */
  public function liberarEspacio($fecha = null): void {
    $asignacion = $this->asignacionActual;
    if ($asignacion === null) {
      return;
    }

    $asignacion->cerrar($fecha);
    if ($asignacion->espacio !== null) {
      $asignacion->espacio->actualizarEstadoOcupacion();
    }

    unset($this->asignacionActual);
  }

  public function esHospitalario(): bool {
    $albergue = Albergue::findOne(['id' => $this->idAlbergue, 'eliminado' => null]);
    if ($albergue === null || $albergue->tipoAlbergue === null) {
      return false;
    }

    return $albergue->tipoAlbergue->clave === TipoAlbergue::HOSPITALARIO;
  }

  /**
   * Quita los datos que no corresponden al tipo de albergue del ingreso.
   */
  public function limpiarCamposDeOtroTipo(): void {
    $campos = $this->esHospitalario() ? self::CAMPOS_FAMILIAR : self::CAMPOS_HOSPITALARIO;
    foreach ($campos as $campo) {
      $this->$campo = null;
    }
  }

  public function beforeSave($insert) {
    if ($insert && ($this->folio === null || $this->folio === '')) {
      $consecutivo = Yii::$app->db->createCommand('SELECT nextval(\'"EstanciaFolioSeq"\')')->queryScalar();
      $this->folio = date('Y') . '-' . str_pad((string)$consecutivo, 6, '0', STR_PAD_LEFT);
    }

    return parent::beforeSave($insert);
  }

  /**
   * Baja lógica del ingreso; la persona se conserva. Si era titular de un
   * grupo familiar, sus acompañantes quedan sin grupo (su parentesco era
   * respecto a este registro).
   */
  public function eliminar(): bool {
    $transaccion = static::getDb()->beginTransaction();
    try {
      static::updateAll(
        ['idEstanciaTitular' => null, 'idParentesco' => null, 'modificado' => new Expression('now()')],
        ['idEstanciaTitular' => $this->id]
      );
      $this->liberarEspacio();

      $this->eliminado = new Expression('now()');
      if (!$this->save(false, ['eliminado', 'idUsuarioModificador'])) {
        $transaccion->rollBack();
        return false;
      }

      $transaccion->commit();
      return true;
    } catch (\Throwable $e) {
      $transaccion->rollBack();
      throw $e;
    }
  }

  public function attributeLabels() {
    return [
      'id' => 'ID',
      'folio' => 'Folio',
      'idPersona' => 'Persona',
      'idAlbergue' => 'Albergue',
      'idEstadoRegistro' => 'Estado del registro',
      'fechaIngreso' => 'Fecha de ingreso',
      'idTipoIngreso' => 'Tipo de ingreso',
      'idTipoApoyo' => 'Tipo de apoyo',
      'idPrioridadAtencion' => 'Prioridad de atención',
      'idMedioTransporte' => 'Medio de transporte',
      'motivoIngreso' => 'Motivo de ingreso',
      'idUsuarioResponsable' => 'Responsable del ingreso',
      'contactoNombre' => 'Nombre del contacto',
      'contactoTelefono' => 'Teléfono del contacto',
      'idEstatusMigratorio' => 'Condición migratoria',
      'idTipoPersonaMovilidad' => 'Tipo de persona en movilidad',
      'idMotivoMovilidad' => 'Motivo de movilidad',
      'idPaisProcedencia' => 'País de procedencia',
      'idPaisDestino' => 'País de destino',
      'expediente' => 'Expediente',
      'clasificacion' => 'Clasificación',
      'nombrePaciente' => 'Nombre del paciente',
      'edadPaciente' => 'Edad del paciente',
      'idSexoPaciente' => 'Sexo del paciente',
      'camaServicio' => 'Cama o servicio',
      'idDiagnostico' => 'Diagnóstico',
      'diagnosticoDetalle' => 'Detalle del diagnóstico',
      'idTrabajadorSocial' => 'Trabajador social',
      'observaciones' => 'Observaciones',
      'idEstanciaTitular' => 'Titular del grupo familiar',
      'idParentesco' => 'Parentesco con el titular',
      'fechaEgreso' => 'Fecha de egreso',
      'idMotivoEgreso' => 'Motivo de egreso',
      'destino' => 'Destino',
      'idInstitucionReceptora' => 'Institución receptora',
      'idUsuarioEgreso' => 'Responsable del egreso',
      'observacionesEgreso' => 'Observaciones finales',
      'creado' => 'Creado',
      'modificado' => 'Modificado',
      'eliminado' => 'Eliminado',
    ];
  }

  public function fields() {
    return [
      'id',
      'folio',
      'idPersona',
      'idAlbergue',
      'idEstadoRegistro',
      'fechaIngreso',
      'idTipoIngreso',
      'idTipoApoyo',
      'idPrioridadAtencion',
      'idMedioTransporte',
      'motivoIngreso',
      'idUsuarioResponsable',
      'contactoNombre',
      'contactoTelefono',
      'idEstatusMigratorio',
      'idTipoPersonaMovilidad',
      'idMotivoMovilidad',
      'idPaisProcedencia',
      'idPaisDestino',
      'expediente',
      'clasificacion',
      'nombrePaciente',
      'edadPaciente',
      'idSexoPaciente',
      'camaServicio',
      'idDiagnostico',
      'diagnosticoDetalle',
      'idTrabajadorSocial',
      'observaciones',
      'idEstanciaTitular',
      'idParentesco',
      'fechaEgreso',
      'idMotivoEgreso',
      'destino',
      'idInstitucionReceptora',
      'idUsuarioEgreso',
      'observacionesEgreso',
      'diasEstancia',
      'creado',
      'modificado',
    ];
  }

  public function extraFields() {
    return [
      'persona',
      'albergue',
      'estadoRegistro',
      'tipoIngreso',
      'tipoApoyo',
      'prioridadAtencion',
      'medioTransporte',
      'usuarioResponsable',
      'estatusMigratorio',
      'tipoPersonaMovilidad',
      'motivoMovilidad',
      'paisProcedencia',
      'paisDestino',
      'sexoPaciente',
      'diagnostico',
      'trabajadorSocial',
      'estanciaTitular',
      'parentesco',
      'grupoFamiliar',
      'asignacionActual',
      'asignaciones',
      'seguimientos',
      'motivoEgreso',
      'institucionReceptora',
      'usuarioEgreso',
      'creador',
      'modificador',
    ];
  }

  public function getPersona() {
    return $this->hasOne(Persona::class, ['id' => 'idPersona']);
  }

  public function getAlbergue() {
    return $this->hasOne(Albergue::class, ['id' => 'idAlbergue']);
  }

  public function getEstadoRegistro() {
    return $this->hasOne(EstadoRegistro::class, ['id' => 'idEstadoRegistro']);
  }

  public function getTipoIngreso() {
    return $this->hasOne(TipoIngreso::class, ['id' => 'idTipoIngreso']);
  }

  public function getTipoApoyo() {
    return $this->hasOne(TipoApoyo::class, ['id' => 'idTipoApoyo']);
  }

  public function getPrioridadAtencion() {
    return $this->hasOne(PrioridadAtencion::class, ['id' => 'idPrioridadAtencion']);
  }

  public function getMedioTransporte() {
    return $this->hasOne(MedioTransporte::class, ['id' => 'idMedioTransporte']);
  }

  public function getUsuarioResponsable() {
    return $this->hasOne(Usuario::class, ['id' => 'idUsuarioResponsable']);
  }

  public function getEstatusMigratorio() {
    return $this->hasOne(EstatusMigratorio::class, ['id' => 'idEstatusMigratorio']);
  }

  public function getTipoPersonaMovilidad() {
    return $this->hasOne(TipoPersonaMovilidad::class, ['id' => 'idTipoPersonaMovilidad']);
  }

  public function getMotivoMovilidad() {
    return $this->hasOne(MotivoMovilidad::class, ['id' => 'idMotivoMovilidad']);
  }

  public function getPaisProcedencia() {
    return $this->hasOne(Pais::class, ['id' => 'idPaisProcedencia']);
  }

  public function getPaisDestino() {
    return $this->hasOne(Pais::class, ['id' => 'idPaisDestino']);
  }

  public function getSexoPaciente() {
    return $this->hasOne(Sexo::class, ['id' => 'idSexoPaciente']);
  }

  public function getDiagnostico() {
    return $this->hasOne(Diagnostico::class, ['id' => 'idDiagnostico']);
  }

  public function getTrabajadorSocial() {
    return $this->hasOne(TrabajadorSocial::class, ['id' => 'idTrabajadorSocial']);
  }

  public function getEstanciaTitular() {
    return $this->hasOne(Estancia::class, ['id' => 'idEstanciaTitular']);
  }

  public function getAcompanantes() {
    return $this->hasMany(Estancia::class, ['idEstanciaTitular' => 'id'])
      ->andWhere(['eliminado' => null]);
  }

  public function getParentesco() {
    return $this->hasOne(Parentesco::class, ['id' => 'idParentesco']);
  }

  public function getAsignacionActual() {
    return $this->hasOne(AsignacionEspacio::class, ['idEstancia' => 'id'])
      ->andWhere(['fechaFin' => null, 'eliminado' => null]);
  }

  /**
   * Historial de espacios, del más reciente al más antiguo.
   */
  public function getAsignaciones() {
    return $this->hasMany(AsignacionEspacio::class, ['idEstancia' => 'id'])
      ->andWhere(['eliminado' => null])
      ->orderBy(new Expression('"fechaInicio" DESC, "fechaFin" DESC NULLS FIRST'));
  }

  public function getSeguimientos() {
    return $this->hasMany(SeguimientoEstancia::class, ['idEstancia' => 'id'])
      ->andWhere(['eliminado' => null])
      ->orderBy(['fecha' => SORT_DESC, 'creado' => SORT_DESC]);
  }

  public function getMotivoEgreso() {
    return $this->hasOne(MotivoEgreso::class, ['id' => 'idMotivoEgreso']);
  }

  public function getInstitucionReceptora() {
    return $this->hasOne(InstitucionCanalizacion::class, ['id' => 'idInstitucionReceptora']);
  }

  public function getUsuarioEgreso() {
    return $this->hasOne(Usuario::class, ['id' => 'idUsuarioEgreso']);
  }
}
