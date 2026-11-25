<?php

namespace app\modelos;

use yii\db\Expression;

/**
 * Modelo de la tabla "Espacio": áreas, dormitorios, habitaciones y camas de
 * un albergue, organizados en jerarquía mediante idEspacioPadre.
 *
 * @property string $id
 * @property string $idAlbergue
 * @property string|null $idEspacioPadre
 * @property string $idTipoEspacio
 * @property string $idEstadoOcupacion
 * @property string $nombre
 * @property int $capacidad
 * @property string|null $observaciones
 * @property bool $activo
 * @property string|null $idUsuarioCreador
 * @property string|null $idUsuarioModificador
 * @property string|null $creado
 * @property string|null $modificado
 * @property string|null $eliminado
 *
 * @property Albergue $albergue
 * @property Espacio|null $espacioPadre
 * @property Espacio[] $espaciosHijos
 * @property TipoEspacio $tipoEspacio
 * @property EstadoOcupacion $estadoOcupacion
 * @property Usuario|null $creador
 * @property Usuario|null $modificador
 */
class Espacio extends ModeloBase {

  private const PROFUNDIDAD_MAXIMA = 10;

  public static function tableName() {
    return 'Espacio';
  }

  public static function nombreSingular() {
    return 'Espacio';
  }

  public static function nombrePlural() {
    return 'Espacios';
  }

  public function rules() {
    return [
      // trim antes de default: así un texto vacío queda en null y no en ''.
      [['nombre', 'observaciones'], 'trim'],
      [['idEspacioPadre', 'observaciones'], 'default', 'value' => null],
      [['activo'], 'default', 'value' => true],
      [['capacidad'], 'default', 'value' => 1],
      [['idEstadoOcupacion'], 'default', 'value' => function () {
        $disponible = EstadoOcupacion::porClave(EstadoOcupacion::DISPONIBLE);
        return $disponible === null ? null : $disponible->id;
      }],
      [['id', 'idAlbergue', 'idTipoEspacio', 'idEstadoOcupacion', 'nombre', 'capacidad'], 'required'],
      [['capacidad'], 'integer', 'min' => 1],
      [['activo'], 'boolean'],
      [['creado', 'modificado', 'eliminado'], 'safe'],
      [['id', 'idAlbergue', 'idEspacioPadre', 'idTipoEspacio', 'idEstadoOcupacion', 'idUsuarioCreador', 'idUsuarioModificador'], 'string', 'max' => 36],
      [['nombre'], 'string', 'max' => 100],
      [['observaciones'], 'string', 'max' => 500],
      [['idAlbergue'], 'exist', 'skipOnError' => true, 'targetClass' => Albergue::class, 'targetAttribute' => ['idAlbergue' => 'id'], 'filter' => ['eliminado' => null]],
      [['idTipoEspacio'], 'exist', 'skipOnError' => true, 'targetClass' => TipoEspacio::class, 'targetAttribute' => ['idTipoEspacio' => 'id'], 'filter' => ['eliminado' => null]],
      [['idEstadoOcupacion'], 'exist', 'skipOnError' => true, 'targetClass' => EstadoOcupacion::class, 'targetAttribute' => ['idEstadoOcupacion' => 'id'], 'filter' => ['eliminado' => null]],
      [['idEspacioPadre'], 'validarEspacioPadre', 'skipOnEmpty' => true],
      [['nombre'], 'validarNombreUnico'],
      [['capacidad', 'activo', 'idEstadoOcupacion'], 'validarOcupacion'],
      [['idUsuarioCreador'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['idUsuarioCreador' => 'id']],
      [['idUsuarioModificador'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['idUsuarioModificador' => 'id']],
    ];
  }

  /**
   * El espacio padre debe existir, pertenecer al mismo albergue y no ser el
   * propio espacio ni uno de sus descendientes.
   */
  public function validarEspacioPadre($atributo): void {
    $padre = static::findOne([
      'id' => $this->idEspacioPadre,
      'eliminado' => null,
    ]);

    if ($padre === null) {
      $this->addError($atributo, 'El espacio superior no existe.');
      return;
    }

    if ($padre->idAlbergue !== $this->idAlbergue) {
      $this->addError($atributo, 'El espacio superior debe pertenecer al mismo albergue.');
      return;
    }

    if ($this->isNewRecord) {
      return;
    }

    $actual = $padre;
    $profundidad = 0;
    while ($actual !== null && $profundidad < self::PROFUNDIDAD_MAXIMA) {
      if ($actual->id === $this->id) {
        $this->addError($atributo, 'Un espacio no puede quedar dentro de sí mismo.');
        return;
      }

      $actual = $actual->espacioPadre;
      $profundidad++;
    }
  }

  public function validarNombreUnico($atributo): void {
    $query = static::find()
      ->andWhere(['idAlbergue' => $this->idAlbergue])
      ->andWhere(['idEspacioPadre' => $this->idEspacioPadre])
      ->andWhere(['lower([[nombre]])' => mb_strtolower((string)$this->nombre)])
      ->andWhere(['eliminado' => null]);

    if (!$this->isNewRecord) {
      $query->andWhere(['!=', 'id', $this->id]);
    }

    if ($query->exists()) {
      $this->addError($atributo, 'Ya existe un espacio con ese nombre en la misma ubicación.');
    }
  }

  /**
   * Con personas asignadas el espacio no puede desactivarse, pasar a
   * mantenimiento ni quedar con menos capacidad que ocupantes.
   */
  public function validarOcupacion($atributo): void {
    if ($this->isNewRecord || $this->hasErrors($atributo)) {
      return;
    }

    $ocupados = $this->getOcupados();
    if ($ocupados === 0) {
      return;
    }

    if ($atributo === 'capacidad' && (int)$this->capacidad < $ocupados) {
      $this->addError($atributo, "La capacidad no puede ser menor que las personas asignadas ({$ocupados}).");
    }

    if ($atributo === 'activo' && !$this->activo) {
      $this->addError($atributo, "No se puede desactivar: hay {$ocupados} persona(s) asignada(s).");
    }

    if ($atributo === 'idEstadoOcupacion') {
      $estado = EstadoOcupacion::findOne(['id' => $this->idEstadoOcupacion]);
      if ($estado !== null && $estado->clave === EstadoOcupacion::MANTENIMIENTO) {
        $this->addError($atributo, "No se puede poner en mantenimiento: hay {$ocupados} persona(s) asignada(s).");
      }
    }
  }

  /**
   * Personas asignadas actualmente a este espacio (sin contar sus subespacios).
   */
  public function getOcupados(): int {
    return (int)$this->getAsignacionesVigentes()->count();
  }

  /**
   * Resumen de las personas asignadas, para el tablero de ocupación.
   */
  public function getOcupantes(): array {
    $asignaciones = $this->getAsignacionesVigentes()
      ->with(['estancia.persona.sexo'])
      ->orderBy(['fechaInicio' => SORT_ASC])
      ->all();

    return array_map(function (AsignacionEspacio $asignacion) {
      $estancia = $asignacion->estancia;
      $persona = $estancia === null ? null : $estancia->persona;
      return [
        'idEstancia' => $asignacion->idEstancia,
        'folio' => $estancia === null ? null : $estancia->folio,
        'nombreCompleto' => $persona === null ? null : $persona->nombreCompleto,
        'edad' => $persona === null ? null : $persona->edad,
        'sexo' => $persona === null || $persona->sexo === null ? null : $persona->sexo->nombre,
        'desde' => $asignacion->fechaInicio,
      ];
    }, $asignaciones);
  }

  /**
   * Ajusta el estado entre Disponible y Ocupado según las personas asignadas.
   * Mantenimiento no se toca, y Reservado se conserva mientras haya lugar.
   */
  public function actualizarEstadoOcupacion(): void {
    $actual = $this->estadoOcupacion;
    $claveActual = $actual === null ? null : $actual->clave;
    if ($claveActual === EstadoOcupacion::MANTENIMIENTO) {
      return;
    }

    $nuevaClave = $claveActual;
    if ($this->getOcupados() >= $this->capacidad) {
      $nuevaClave = EstadoOcupacion::OCUPADO;
    } elseif ($claveActual === EstadoOcupacion::OCUPADO || $claveActual === null) {
      $nuevaClave = EstadoOcupacion::DISPONIBLE;
    }

    if ($nuevaClave === $claveActual) {
      return;
    }

    $nuevo = EstadoOcupacion::porClave($nuevaClave);
    if ($nuevo === null) {
      return;
    }

    $this->idEstadoOcupacion = $nuevo->id;
    $this->modificado = new Expression('now()');
    $this->save(false, ['idEstadoOcupacion', 'modificado', 'idUsuarioModificador']);
    unset($this->estadoOcupacion);
  }

  public function getAsignacionesVigentes() {
    return $this->hasMany(AsignacionEspacio::class, ['idEspacio' => 'id'])
      ->andWhere(['fechaFin' => null, 'eliminado' => null]);
  }

  public function attributeLabels() {
    return [
      'id' => 'ID',
      'idAlbergue' => 'Albergue',
      'idEspacioPadre' => 'Espacio superior',
      'idTipoEspacio' => 'Tipo de espacio',
      'idEstadoOcupacion' => 'Estado de ocupación',
      'nombre' => 'Nombre',
      'capacidad' => 'Capacidad',
      'observaciones' => 'Observaciones',
      'activo' => 'Activo',
      'idUsuarioCreador' => 'Usuario creador',
      'idUsuarioModificador' => 'Usuario modificador',
      'creado' => 'Creado',
      'modificado' => 'Modificado',
      'eliminado' => 'Eliminado',
    ];
  }

  public function fields() {
    return [
      'id',
      'idAlbergue',
      'idEspacioPadre',
      'idTipoEspacio',
      'idEstadoOcupacion',
      'nombre',
      'capacidad',
      'observaciones',
      'activo',
      'creado',
      'modificado',
    ];
  }

  public function extraFields() {
    return [
      'albergue',
      'espacioPadre',
      'espaciosHijos',
      'tipoEspacio',
      'estadoOcupacion',
      'ruta',
      'ocupados',
      'ocupantes',
      'creador',
      'modificador',
    ];
  }

  public function getAlbergue() {
    return $this->hasOne(Albergue::class, ['id' => 'idAlbergue']);
  }

  public function getEspacioPadre() {
    return $this->hasOne(Espacio::class, ['id' => 'idEspacioPadre']);
  }

  public function getEspaciosHijos() {
    return $this->hasMany(Espacio::class, ['idEspacioPadre' => 'id'])
      ->andWhere(['eliminado' => null]);
  }

  public function getTipoEspacio() {
    return $this->hasOne(TipoEspacio::class, ['id' => 'idTipoEspacio']);
  }

  public function getEstadoOcupacion() {
    return $this->hasOne(EstadoOcupacion::class, ['id' => 'idEstadoOcupacion']);
  }

  /**
   * Ubicación legible del espacio dentro del albergue, por ejemplo
   * "Área hombres › Dormitorio 1 › Cama 3".
   */
  public function getRuta(): string {
    $nombres = [$this->nombre];
    $actual = $this->espacioPadre;
    $profundidad = 0;

    while ($actual !== null && $profundidad < self::PROFUNDIDAD_MAXIMA) {
      array_unshift($nombres, $actual->nombre);
      $actual = $actual->espacioPadre;
      $profundidad++;
    }

    return implode(' › ', $nombres);
  }

  /**
   * Baja lógica del espacio. No procede si contiene otros espacios.
   */
  public function eliminar(): bool {
    if ($this->getEspaciosHijos()->exists()) {
      $this->addError('id', 'No se puede eliminar el espacio porque contiene otros espacios.');
      return false;
    }

    $ocupados = $this->getOcupados();
    if ($ocupados > 0) {
      $this->addError('id', "No se puede eliminar el espacio porque tiene {$ocupados} persona(s) asignada(s).");
      return false;
    }

    $this->eliminado = new Expression('now()');
    return $this->save(false, ['eliminado', 'idUsuarioModificador']);
  }
}
