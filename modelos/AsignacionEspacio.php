<?php

namespace app\modelos;

use Yii;
use yii\db\Expression;

/**
 * Periodo de una estancia en un espacio del albergue. La asignación vigente
 * no tiene fecha de fin; un cambio de espacio cierra la vigente y abre otra,
 * así el historial muestra los cambios de espacio.
 *
 * @property string $id
 * @property string $idEstancia
 * @property string $idEspacio
 * @property string $fechaInicio
 * @property string|null $fechaFin
 * @property string|null $motivo
 * @property string|null $idUsuarioCreador
 * @property string|null $idUsuarioModificador
 * @property string|null $creado
 * @property string|null $modificado
 * @property string|null $eliminado
 *
 * @property Estancia $estancia
 * @property Espacio $espacio
 */
class AsignacionEspacio extends ModeloBase {

  public static function tableName() {
    return 'AsignacionEspacio';
  }

  public static function nombreSingular() {
    return 'Asignación de espacio';
  }

  public static function nombrePlural() {
    return 'Asignaciones de espacio';
  }

  public function rules() {
    return [
      [['motivo'], 'trim'],
      [['motivo', 'fechaFin'], 'default', 'value' => null],
      [['id', 'idEstancia', 'idEspacio', 'fechaInicio'], 'required'],
      [['id', 'idEstancia', 'idEspacio', 'idUsuarioCreador', 'idUsuarioModificador'], 'string', 'max' => 36],
      [['motivo'], 'string', 'max' => 300],
      [['fechaInicio', 'fechaFin', 'creado', 'modificado', 'eliminado'], 'safe'],
      [['idEstancia'], 'exist', 'skipOnError' => true, 'targetClass' => Estancia::class, 'targetAttribute' => ['idEstancia' => 'id'], 'filter' => ['eliminado' => null]],
      [['idEspacio'], 'exist', 'skipOnError' => true, 'targetClass' => Espacio::class, 'targetAttribute' => ['idEspacio' => 'id'], 'filter' => ['eliminado' => null]],
    ];
  }

  /**
   * Asigna la estancia a un espacio y cierra la asignación anterior, si la
   * hay. Devuelve la asignación nueva; si no procede, con sus errores.
   */
  public static function asignar(Estancia $estancia, string $idEspacio, ?string $motivo): self {
    $asignacion = new self();
    $asignacion->uuid();
    $asignacion->idEstancia = $estancia->id;
    $asignacion->idEspacio = $idEspacio;
    $asignacion->motivo = $motivo;
    $asignacion->fechaInicio = new Expression('now()');
    $asignacion->creado = new Expression('now()');

    if (!$estancia->admiteEspacio()) {
      $asignacion->addError('idEstancia', "El registro {$estancia->folio} ya no está en el albergue; no se le puede asignar espacio.");
      return $asignacion;
    }

    $transaccion = Yii::$app->db->beginTransaction();
    try {
      // Bloquea el espacio para que dos asignaciones simultáneas no rebasen la capacidad.
      $espacio = Espacio::findBySql(
        'SELECT * FROM "Espacio" WHERE "id" = :id AND "eliminado" IS NULL FOR UPDATE',
        [':id' => $idEspacio]
      )->one();

      $error = self::validarEspacio($estancia, $espacio);
      if ($error !== null) {
        $transaccion->rollBack();
        $asignacion->addError('idEspacio', $error);
        return $asignacion;
      }

      $anterior = $estancia->asignacionActual;
      if ($anterior !== null) {
        $anterior->cerrar();
      }

      if (!$asignacion->save()) {
        $transaccion->rollBack();
        return $asignacion;
      }

      $espacio->actualizarEstadoOcupacion();
      if ($anterior !== null && $anterior->espacio !== null) {
        $anterior->espacio->actualizarEstadoOcupacion();
      }

      $transaccion->commit();
    } catch (\Throwable $e) {
      $transaccion->rollBack();
      throw $e;
    }

    return $asignacion;
  }

  private static function validarEspacio(Estancia $estancia, ?Espacio $espacio): ?string {
    if ($espacio === null) {
      return 'No se encontró el espacio.';
    }

    if ($espacio->idAlbergue !== $estancia->idAlbergue) {
      return 'El espacio debe ser del albergue del registro.';
    }

    if (!$espacio->activo) {
      return "El espacio {$espacio->nombre} está inactivo.";
    }

    $estado = $espacio->estadoOcupacion;
    if ($estado !== null && $estado->clave === EstadoOcupacion::MANTENIMIENTO) {
      return "El espacio {$espacio->nombre} está en mantenimiento.";
    }

    $actual = $estancia->asignacionActual;
    if ($actual !== null && $actual->idEspacio === $espacio->id) {
      return 'La persona ya está asignada a ese espacio.';
    }

    $ocupados = $espacio->getOcupados();
    if ($ocupados >= $espacio->capacidad) {
      return "El espacio {$espacio->nombre} está lleno ({$ocupados} de {$espacio->capacidad}).";
    }

    return null;
  }

  /**
   * Termina la asignación (salida del espacio). No recalcula el estado del
   * espacio; quien la llama lo hace al final de su transacción.
   *
   * @param string|Expression|null $fecha
   */
  public function cerrar($fecha = null): bool {
    $this->fechaFin = $fecha ?? new Expression('now()');
    $this->modificado = new Expression('now()');
    return $this->save(false, ['fechaFin', 'modificado', 'idUsuarioModificador']);
  }

  public function attributeLabels() {
    return [
      'id' => 'ID',
      'idEstancia' => 'Registro',
      'idEspacio' => 'Espacio',
      'fechaInicio' => 'Desde',
      'fechaFin' => 'Hasta',
      'motivo' => 'Motivo',
      'creado' => 'Creado',
      'modificado' => 'Modificado',
      'eliminado' => 'Eliminado',
    ];
  }

  public function fields() {
    return [
      'id',
      'idEstancia',
      'idEspacio',
      'fechaInicio',
      'fechaFin',
      'motivo',
      'idUsuarioCreador',
      'creado',
    ];
  }

  public function extraFields() {
    return [
      'estancia',
      'espacio',
      'creador',
    ];
  }

  public function getEstancia() {
    return $this->hasOne(Estancia::class, ['id' => 'idEstancia']);
  }

  public function getEspacio() {
    return $this->hasOne(Espacio::class, ['id' => 'idEspacio']);
  }
}
