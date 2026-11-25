<?php

namespace app\modelos;

/**
 * Catálogo de trabajadores sociales (tabla "TrabajadorSocial").
 *
 * @property string $id
 * @property string $nombre
 * @property string|null $curp
 * @property bool $activo
 * @property string|null $idUsuarioCreador
 * @property string|null $idUsuarioModificador
 * @property string|null $creado
 * @property string|null $modificado
 * @property string|null $eliminado
 *
 * @property Usuario|null $creador
 * @property Usuario|null $modificador
 */
class TrabajadorSocial extends ModeloBase {

  public const PATRON_CURP = Persona::PATRON_CURP;

  public static function tableName() {
    return 'TrabajadorSocial';
  }

  public static function nombreSingular() {
    return 'Trabajador social';
  }

  public static function nombrePlural() {
    return 'Trabajadores sociales';
  }

  public function rules() {
    return [
      // trim antes de default: así un texto vacío queda en null y no en ''.
      [['nombre', 'curp'], 'trim'],
      [['curp'], 'default', 'value' => null],
      [['activo'], 'default', 'value' => true],
      [['id', 'nombre'], 'required'],
      [['curp'], 'filter', 'filter' => 'mb_strtoupper', 'skipOnEmpty' => true],
      [['activo'], 'boolean'],
      [['creado', 'modificado', 'eliminado'], 'safe'],
      [['id', 'idUsuarioCreador', 'idUsuarioModificador'], 'string', 'max' => 36],
      [['nombre'], 'string', 'max' => 200],
      [['curp'], 'string', 'length' => 18],
      [['curp'], 'match', 'pattern' => self::PATRON_CURP, 'message' => 'La CURP no tiene un formato válido.'],
      [['curp'], 'validarCurpUnica'],
      [['idUsuarioCreador'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['idUsuarioCreador' => 'id']],
      [['idUsuarioModificador'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['idUsuarioModificador' => 'id']],
    ];
  }

  public function validarCurpUnica($atributo): void {
    $query = static::find()
      ->andWhere(['curp' => $this->curp])
      ->andWhere(['eliminado' => null]);

    if (!$this->isNewRecord) {
      $query->andWhere(['!=', 'id', $this->id]);
    }

    if ($query->exists()) {
      $this->addError($atributo, 'Ya existe un trabajador social con esa CURP.');
    }
  }

  public function attributeLabels() {
    return [
      'id' => 'ID',
      'nombre' => 'Nombre',
      'curp' => 'CURP',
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
      'nombre',
      'curp',
      'activo',
      'creado',
      'modificado',
    ];
  }

  public function extraFields() {
    return [
      'creador',
      'modificador',
    ];
  }
}
