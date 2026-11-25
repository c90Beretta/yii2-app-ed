<?php

namespace app\modelos;

use yii\db\Expression;

/**
 * Modelo de la tabla "Albergue".
 *
 * @property string $id
 * @property string $nombre
 * @property string $idTipoAlbergue
 * @property string|null $ubicacion
 * @property int|null $capacidad
 * @property string|null $responsable
 * @property bool $activo
 * @property string|null $idUsuarioCreador
 * @property string|null $idUsuarioModificador
 * @property string|null $creado
 * @property string|null $modificado
 * @property string|null $eliminado
 *
 * @property TipoAlbergue $tipoAlbergue
 * @property Espacio[] $espacios
 * @property Usuario[] $usuarios
 * @property Usuario|null $creador
 * @property Usuario|null $modificador
 */
class Albergue extends ModeloBase {

  public static function tableName() {
    return 'Albergue';
  }

  public static function nombreSingular() {
    return 'Albergue';
  }

  public static function nombrePlural() {
    return 'Albergues';
  }

  public function rules() {
    return [
      // trim antes de default: así un texto vacío queda en null y no en ''.
      [['nombre', 'ubicacion', 'responsable'], 'trim'],
      [['ubicacion', 'capacidad', 'responsable'], 'default', 'value' => null],
      [['activo'], 'default', 'value' => true],
      [['id', 'nombre', 'idTipoAlbergue'], 'required'],
      [['capacidad'], 'integer', 'min' => 0],
      [['activo'], 'boolean'],
      [['creado', 'modificado', 'eliminado'], 'safe'],
      [['id', 'idTipoAlbergue', 'idUsuarioCreador', 'idUsuarioModificador'], 'string', 'max' => 36],
      [['nombre', 'responsable'], 'string', 'max' => 200],
      [['ubicacion'], 'string', 'max' => 500],
      [['nombre'], 'validarNombreUnico'],
      [['idTipoAlbergue'], 'exist', 'skipOnError' => true, 'targetClass' => TipoAlbergue::class, 'targetAttribute' => ['idTipoAlbergue' => 'id'], 'filter' => ['eliminado' => null]],
      [['idUsuarioCreador'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['idUsuarioCreador' => 'id']],
      [['idUsuarioModificador'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['idUsuarioModificador' => 'id']],
    ];
  }

  /**
   * @param string $atributo
   */
  public function validarNombreUnico($atributo): void {
    $query = static::find()
      ->andWhere(['lower([[nombre]])' => mb_strtolower((string)$this->nombre)])
      ->andWhere(['eliminado' => null]);

    if (!$this->isNewRecord) {
      $query->andWhere(['!=', 'id', $this->id]);
    }

    if ($query->exists()) {
      $this->addError($atributo, 'Ya existe un albergue con ese nombre.');
    }
  }

  public function attributeLabels() {
    return [
      'id' => 'ID',
      'nombre' => 'Nombre',
      'idTipoAlbergue' => 'Tipo de albergue',
      'ubicacion' => 'Ubicación',
      'capacidad' => 'Capacidad',
      'responsable' => 'Responsable',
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
      'idTipoAlbergue',
      'ubicacion',
      'capacidad',
      'responsable',
      'activo',
      'creado',
      'modificado',
    ];
  }

  public function extraFields() {
    return [
      'tipoAlbergue',
      'espacios',
      'usuarios',
      'creador',
      'modificador',
    ];
  }

  public function getTipoAlbergue() {
    return $this->hasOne(TipoAlbergue::class, ['id' => 'idTipoAlbergue']);
  }

  public function getEspacios() {
    return $this->hasMany(Espacio::class, ['idAlbergue' => 'id'])
      ->andWhere(['eliminado' => null]);
  }

  public function getUsuarios() {
    return $this->hasMany(Usuario::class, ['idAlbergue' => 'id'])
      ->andWhere(['eliminado' => null]);
  }

  /**
   * Baja lógica del albergue. No procede si aún tiene espacios o usuarios
   * asignados, para no dejar registros huérfanos.
   */
  public function eliminar(): bool {
    if ($this->getEspacios()->exists()) {
      $this->addError('id', 'No se puede eliminar el albergue porque tiene espacios registrados.');
      return false;
    }

    if ($this->getUsuarios()->exists()) {
      $this->addError('id', 'No se puede eliminar el albergue porque tiene usuarios asignados.');
      return false;
    }

    $this->eliminado = new Expression('now()');
    return $this->save(false, ['eliminado', 'idUsuarioModificador']);
  }
}
