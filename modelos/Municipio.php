<?php

namespace app\modelos;

/**
 * Municipios por entidad federativa (catálogo del INEGI).
 *
 * @property string $id
 * @property string $idEstado
 * @property string|null $clave
 * @property string $nombre
 * @property bool $activo
 * @property string|null $idUsuarioCreador
 * @property string|null $idUsuarioModificador
 * @property string|null $creado
 * @property string|null $modificado
 * @property string|null $eliminado
 *
 * @property Estado $estado
 */
class Municipio extends ModeloBase {

  public static function tableName() {
    return 'Municipio';
  }

  public static function nombreSingular() {
    return 'Municipio';
  }

  public static function nombrePlural() {
    return 'Municipios';
  }

  public function rules() {
    return [
      // trim antes de default: así un texto vacío queda en null y no en ''.
      [['nombre', 'clave'], 'trim'],
      [['clave'], 'default', 'value' => null],
      [['activo'], 'default', 'value' => true],
      [['id', 'idEstado', 'nombre'], 'required'],
      [['activo'], 'boolean'],
      [['creado', 'modificado', 'eliminado'], 'safe'],
      [['id', 'idEstado', 'idUsuarioCreador', 'idUsuarioModificador'], 'string', 'max' => 36],
      [['clave'], 'string', 'max' => 3],
      [['nombre'], 'string', 'max' => 150],
      [['idEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['idEstado' => 'id']],
    ];
  }

  public function attributeLabels() {
    return [
      'id' => 'ID',
      'idEstado' => 'Estado',
      'clave' => 'Clave',
      'nombre' => 'Nombre',
      'activo' => 'Activo',
      'creado' => 'Creado',
      'modificado' => 'Modificado',
      'eliminado' => 'Eliminado',
    ];
  }

  public function fields() {
    return [
      'id',
      'idEstado',
      'clave',
      'nombre',
      'activo',
    ];
  }

  public function extraFields() {
    return [
      'estado',
    ];
  }

  public function getEstado() {
    return $this->hasOne(Estado::class, ['id' => 'idEstado']);
  }
}
