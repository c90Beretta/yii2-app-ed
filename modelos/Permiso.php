<?php

namespace app\modelos;

use Yii;

/**
 * This is the model class for table "ModuloPermiso".
 *
 * @property string $id
 * @property string|null $idModulo
 * @property string|null $nombre
 * @property string|null $descripcion
 * @property string|null $idUsuarioCreador
 * @property string|null $idUsuarioModificador
 * @property string|null $creado
 * @property string|null $modificado
 * @property string|null $eliminado
 *
 * @property Modulo $modulo
 */
class Permiso extends ModeloBase {

  public const MENU_CATALOGOS = 'MENU_CATALOGOS';
  public const MENU_ADMINISTRACION = 'MENU_ADMINISTRACION';
  public const MENU_ADMINISTRACION_USUARIO = 'MENU_ADMINISTRACION_USUARIO';
  public const MENU_ADMINISTRACION_PERMISO = 'MENU_ADMINISTRACION_PERMISO';
  public const MENU_ADMINISTRACION_GRUPO = 'MENU_ADMINISTRACION_GRUPO';
  public const MENU_ADMINISTRACION_CONFIGURACION = 'MENU_ADMINISTRACION_CONFIGURACION';
  public const MENU_ADMINISTRACION_BITACORA = 'MENU_ADMINISTRACION_BITACORA';
  public const MENU_ALBERGUE = 'MENU_ALBERGUE';
  public const MENU_ESPACIO = 'MENU_ESPACIO';
  public const MENU_REGISTRO = 'MENU_REGISTRO';
  public const MENU_OCUPACION = 'MENU_OCUPACION';

  public const USUARIO_CREAR = 'USUARIO_CREAR';
  public const USUARIO_EDITAR = 'USUARIO_EDITAR';
  public const USUARIO_ELIMINAR = 'USUARIO_ELIMINAR';
  public const PERMISO_CREAR = 'PERMISO_CREAR';
  public const PERMISO_EDITAR = 'PERMISO_EDITAR';
  public const PERMISO_ELIMINAR = 'PERMISO_ELIMINAR';
  public const GRUPO_CREAR = 'GRUPO_CREAR';
  public const GRUPO_EDITAR = 'GRUPO_EDITAR';
  public const GRUPO_ELIMINAR = 'GRUPO_ELIMINAR';
  public const CONFIGURACION_EDITAR = 'CONFIGURACION_EDITAR';
  public const CONFIGURACION_IMPORTAR = 'CONFIGURACION_IMPORTAR';
  public const CONFIGURACION_EXPORTAR = 'CONFIGURACION_EXPORTAR';
  public const BITACORA_VER = 'BITACORA_VER';
  public const CATALOGO_VER = 'CATALOGO_VER';
  /**
   * Permisos generales de catálogo retirados por la migración
   * m261124_120000_permisos_por_catalogo en favor de permisos por tabla.
   * Se conservan sólo porque m261122_120000 los crea.
   */
  public const CATALOGO_CREAR = 'CATALOGO_CREAR';
  public const CATALOGO_EDITAR = 'CATALOGO_EDITAR';
  public const CATALOGO_ELIMINAR = 'CATALOGO_ELIMINAR';
  public const CATALOGO_IMPORTAR = 'CATALOGO_IMPORTAR';
  public const CATALOGO_EXPORTAR = 'CATALOGO_EXPORTAR';
  public const ALBERGUE_VER = 'ALBERGUE_VER';
  public const ALBERGUE_CREAR = 'ALBERGUE_CREAR';
  public const ALBERGUE_EDITAR = 'ALBERGUE_EDITAR';
  public const ALBERGUE_ELIMINAR = 'ALBERGUE_ELIMINAR';
  public const ESPACIO_VER = 'ESPACIO_VER';
  public const ESPACIO_CREAR = 'ESPACIO_CREAR';
  public const ESPACIO_EDITAR = 'ESPACIO_EDITAR';
  public const ESPACIO_ELIMINAR = 'ESPACIO_ELIMINAR';
  public const REGISTRO_VER = 'REGISTRO_VER';
  public const REGISTRO_CREAR = 'REGISTRO_CREAR';
  public const REGISTRO_EDITAR = 'REGISTRO_EDITAR';
  public const REGISTRO_ELIMINAR = 'REGISTRO_ELIMINAR';
  public const REGISTRO_ASIGNAR_ESPACIO = 'REGISTRO_ASIGNAR_ESPACIO';
  public const REGISTRO_SEGUIMIENTO = 'REGISTRO_SEGUIMIENTO';
  public const REGISTRO_EGRESO = 'REGISTRO_EGRESO';

  public const ADMINISTRACION = [
    self::MENU_ADMINISTRACION,
    self::MENU_ADMINISTRACION_USUARIO,
    self::MENU_ADMINISTRACION_PERMISO,
    self::MENU_ADMINISTRACION_GRUPO,
    self::MENU_ADMINISTRACION_CONFIGURACION,
    self::USUARIO_CREAR,
    self::USUARIO_EDITAR,
    self::USUARIO_ELIMINAR,
    self::PERMISO_CREAR,
    self::PERMISO_EDITAR,
    self::PERMISO_ELIMINAR,
    self::GRUPO_CREAR,
    self::GRUPO_EDITAR,
    self::GRUPO_ELIMINAR,
    self::CONFIGURACION_EDITAR,
    self::MENU_ADMINISTRACION_BITACORA,
    self::BITACORA_VER,
  ];
  /**
   * {@inheritdoc}
   */

  public static function tableName() {
    return 'Permiso';
  }

  public static function catalogoMenu(string $recurso): string {
    return 'MENU_CATALOGOS_' . strtoupper($recurso);
  }

  public static function catalogoCrear(string $recurso): string {
    return strtoupper($recurso) . '_CREAR';
  }

  public static function catalogoEditar(string $recurso): string {
    return strtoupper($recurso) . '_EDITAR';
  }

  public static function catalogoEliminar(string $recurso): string {
    return strtoupper($recurso) . '_ELIMINAR';
  }

  public static function catalogoImportar(string $recurso): string {
    return strtoupper($recurso) . '_IMPORTAR';
  }

  public static function catalogoExportar(string $recurso): string {
    return strtoupper($recurso) . '_EXPORTAR';
  }

  /**
   * {@inheritdoc}
   */
  public function rules() {
    return [
      [['id'], 'required'],
      [['creado', 'modificado', 'eliminado'], 'safe'],
      [['id'], 'string', 'max' => 36],
      [['idUsuarioCreador', 'idUsuarioModificador'], 'string', 'max' => 36],
      [['idModulo'], 'string', 'max' => 50],
      [['nombre'], 'string', 'max' => 200],
      [['descripcion'], 'string', 'max' => 500],
      [['id'], 'unique'],
      [['idModulo'], 'exist', 'skipOnError' => true, 'targetClass' => Modulo::class, 'targetAttribute' => ['idModulo' => 'id']],
      [['idUsuarioCreador'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['idUsuarioCreador' => 'id']],
      [['idUsuarioModificador'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['idUsuarioModificador' => 'id']],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function attributeLabels() {
    return [
      'id' => 'ID',
      'idModulo' => 'Id Modulo',
      'nombre' => 'Nombre',
      'descripcion' => 'Descripcion',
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
      'idModulo',
      'nombre',
      'descripcion',
      'idUsuarioCreador',
      'idUsuarioModificador',
      'creado',
      'modificado',
      'eliminado',
    ];
  }

  public function extraFields() {
    return [
      'modulo',
      'creador',
      'modificador',
    ];
  }


  /**
   * Gets query for [[Modulo]].
   *
   * @return \yii\db\ActiveQuery
   */
  public function getModulo() {
    return $this->hasOne(Modulo::class, ['id' => 'idModulo']);
  }
}
