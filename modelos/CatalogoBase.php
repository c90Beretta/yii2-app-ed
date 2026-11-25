<?php

namespace app\modelos;

/**
 * Base de los catálogos de lista del sistema de albergues.
 *
 * Cada catálogo tiene su propia tabla con la misma estructura; la subclase
 * sólo declara la tabla y sus nombres. Los catálogos se exponen por
 * CatalogoController.
 *
 * @property string $id
 * @property string|null $clave
 * @property string $nombre
 * @property string|null $descripcion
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
abstract class CatalogoBase extends ModeloBase {

  public function rules() {
    return [
      // trim antes de default: así un texto vacío queda en null y no en ''.
      [['nombre', 'clave', 'descripcion'], 'trim'],
      [['clave', 'descripcion'], 'default', 'value' => null],
      [['activo'], 'default', 'value' => true],
      [['id', 'nombre'], 'required'],
      [['activo'], 'boolean'],
      [['creado', 'modificado', 'eliminado'], 'safe'],
      [['id', 'idUsuarioCreador', 'idUsuarioModificador'], 'string', 'max' => 36],
      [['clave'], 'string', 'max' => 50],
      [['nombre'], 'string', 'max' => 150],
      [['descripcion'], 'string', 'max' => 500],
      [['nombre'], 'validarNombreUnico'],
      [['clave'], 'validarClaveUnica'],
      [['idUsuarioCreador'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['idUsuarioCreador' => 'id']],
      [['idUsuarioModificador'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['idUsuarioModificador' => 'id']],
    ];
  }

  public function validarNombreUnico($atributo): void {
    $query = static::find()
      ->andWhere(['lower([[nombre]])' => mb_strtolower((string)$this->nombre)])
      ->andWhere(['eliminado' => null]);

    if (!$this->isNewRecord) {
      $query->andWhere(['!=', 'id', $this->id]);
    }

    if ($query->exists()) {
      $this->addError($atributo, 'Ya existe un registro con ese nombre.');
    }
  }

  public function validarClaveUnica($atributo): void {
    if ($this->clave === null || $this->clave === '') {
      return;
    }

    $query = static::find()
      ->andWhere(['clave' => $this->clave])
      ->andWhere(['eliminado' => null]);

    if (!$this->isNewRecord) {
      $query->andWhere(['!=', 'id', $this->id]);
    }

    if ($query->exists()) {
      $this->addError($atributo, 'Ya existe un registro con esa clave.');
    }
  }

  public function attributeLabels() {
    return [
      'id' => 'ID',
      'clave' => 'Clave',
      'nombre' => 'Nombre',
      'descripcion' => 'Descripción',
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
      'clave',
      'nombre',
      'descripcion',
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

  /**
   * Busca un registro vigente por su clave de sistema.
   *
   * @return static|null
   */
  public static function porClave(string $clave) {
    return static::find()
      ->andWhere(['clave' => $clave])
      ->andWhere(['eliminado' => null])
      ->one();
  }
}
