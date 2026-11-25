<?php

namespace app\modelos;

use yii\db\Expression;

/**
 * Nota de seguimiento de una estancia: observaciones sobre la permanencia de
 * la persona y necesidades detectadas.
 *
 * @property string $id
 * @property string $idEstancia
 * @property string $fecha
 * @property string $tipo
 * @property string $descripcion
 * @property string|null $idUsuarioCreador
 * @property string|null $idUsuarioModificador
 * @property string|null $creado
 * @property string|null $modificado
 * @property string|null $eliminado
 *
 * @property Estancia $estancia
 */
class SeguimientoEstancia extends ModeloBase {

  public const OBSERVACION = 'OBSERVACION';
  public const NECESIDAD = 'NECESIDAD';

  public const TIPOS = [
    self::OBSERVACION => 'Observación',
    self::NECESIDAD => 'Necesidad detectada',
  ];

  public static function tableName() {
    return 'SeguimientoEstancia';
  }

  public static function nombreSingular() {
    return 'Seguimiento';
  }

  public static function nombrePlural() {
    return 'Seguimientos';
  }

  public function rules() {
    return [
      [['descripcion'], 'trim'],
      [['tipo'], 'default', 'value' => self::OBSERVACION],
      [['fecha'], 'default', 'value' => new Expression('now()')],
      [['id', 'idEstancia', 'tipo', 'descripcion', 'fecha'], 'required'],
      [['tipo'], 'in', 'range' => array_keys(self::TIPOS), 'message' => 'El tipo de seguimiento no es válido.'],
      [['descripcion'], 'string', 'max' => 2000],
      [['id', 'idEstancia', 'idUsuarioCreador', 'idUsuarioModificador'], 'string', 'max' => 36],
      [['fecha'], 'validarFecha'],
      [['creado', 'modificado', 'eliminado'], 'safe'],
      [['idEstancia'], 'exist', 'skipOnError' => true, 'targetClass' => Estancia::class, 'targetAttribute' => ['idEstancia' => 'id'], 'filter' => ['eliminado' => null]],
    ];
  }

  public function validarFecha($atributo): void {
    if ($this->$atributo instanceof Expression) {
      return;
    }

    $marca = strtotime((string)$this->$atributo);
    if ($marca === false) {
      $this->addError($atributo, 'La fecha no es válida.');
      return;
    }

    if ($marca > time() + 10 * 60) {
      $this->addError($atributo, 'La fecha no puede ser posterior a este momento.');
    }
  }

  public function eliminar(): bool {
    $this->eliminado = new Expression('now()');
    return $this->save(false, ['eliminado', 'idUsuarioModificador']);
  }

  public function attributeLabels() {
    return [
      'id' => 'ID',
      'idEstancia' => 'Registro',
      'fecha' => 'Fecha',
      'tipo' => 'Tipo',
      'descripcion' => 'Descripción',
      'creado' => 'Creado',
      'modificado' => 'Modificado',
      'eliminado' => 'Eliminado',
    ];
  }

  public function fields() {
    return [
      'id',
      'idEstancia',
      'fecha',
      'tipo',
      'nombreTipo' => function () {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
      },
      'descripcion',
      'idUsuarioCreador',
      'creado',
    ];
  }

  public function extraFields() {
    return [
      'estancia',
      'creador',
    ];
  }

  public function getEstancia() {
    return $this->hasOne(Estancia::class, ['id' => 'idEstancia']);
  }
}
