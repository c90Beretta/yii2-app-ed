<?php

use app\modelos\Grupo;
use app\modelos\Modulo;
use app\modelos\Permiso;
use Ramsey\Uuid\Uuid;
use yii\db\Expression;
use yii\db\Migration;
use yii\db\Query;

/**
 * Registra los módulos y permisos de catálogos, albergues y espacios, crea los
 * grupos de la especificación (roles) y les asigna la matriz inicial.
 */
class m261122_120000_agrega_permisos_roles_albergue extends Migration {

  public function safeUp() {
    $ahora = new Expression('now()');

    foreach ($this->modulos() as $id => $nombre) {
      if (!(new Query())->from('Modulo')->where(['id' => $id])->exists()) {
        $this->insert('Modulo', [
          'id' => $id,
          'nombre' => $nombre,
          'creado' => $ahora,
        ]);
      }
    }

    foreach ($this->permisos() as $id => [$idModulo, $nombre, $descripcion]) {
      if (!(new Query())->from('Permiso')->where(['id' => $id])->exists()) {
        $this->insert('Permiso', [
          'id' => $id,
          'idModulo' => $idModulo,
          'nombre' => $nombre,
          'descripcion' => $descripcion,
          'creado' => $ahora,
        ]);
      }
    }

    foreach ($this->grupos() as $nombre => [$descripcion, $permisos]) {
      $idGrupo = $this->obtenerOCrearGrupo($nombre, $descripcion);

      foreach ($permisos as $idPermiso) {
        $this->asignarPermiso($idGrupo, $idPermiso);
      }
    }
  }

  public function safeDown() {
    $permisos = array_keys($this->permisos());
    $gruposNuevos = array_diff(array_keys($this->grupos()), [Grupo::ADMINISTRADORES]);
    $idsGrupos = (new Query())
      ->from('Grupo')
      ->select('id')
      ->where(['nombre' => $gruposNuevos])
      ->column();

    $this->delete('PermisoGrupo', ['idPermiso' => $permisos]);
    $this->delete('PermisoUsuario', ['idPermiso' => $permisos]);
    $this->delete('PermisoGrupo', ['idGrupo' => $idsGrupos]);
    $this->delete('GrupoUsuario', ['idGrupo' => $idsGrupos]);
    $this->delete('Grupo', ['id' => $idsGrupos]);
    $this->delete('Permiso', ['id' => $permisos]);
    $this->delete('Modulo', ['id' => array_keys($this->modulos())]);
  }

  private function obtenerOCrearGrupo(string $nombre, string $descripcion): string {
    $idGrupo = (new Query())
      ->from('Grupo')
      ->select('id')
      ->where(['nombre' => $nombre, 'eliminado' => null])
      ->scalar();

    if ($idGrupo !== false) {
      return $idGrupo;
    }

    $idGrupo = Uuid::uuid4()->toString();
    $this->insert('Grupo', [
      'id' => $idGrupo,
      'nombre' => $nombre,
      'descripcion' => $descripcion,
      'creado' => new Expression('now()'),
    ]);

    return $idGrupo;
  }

  private function asignarPermiso(string $idGrupo, string $idPermiso): void {
    $asignado = (new Query())
      ->from('PermisoGrupo')
      ->where([
        'idGrupo' => $idGrupo,
        'idPermiso' => $idPermiso,
        'eliminado' => null,
      ])
      ->exists();

    if ($asignado) {
      return;
    }

    $ahora = new Expression('now()');
    $this->insert('PermisoGrupo', [
      'id' => Uuid::uuid4()->toString(),
      'idGrupo' => $idGrupo,
      'idPermiso' => $idPermiso,
      'asignado' => $ahora,
      'creado' => $ahora,
    ]);
  }

  private function modulos(): array {
    return [
      Modulo::CATALOGO => 'Catálogos del albergue',
      Modulo::ALBERGUE => 'Albergue',
      Modulo::ESPACIO => 'Espacio',
    ];
  }

  private function permisos(): array {
    return [
      Permiso::MENU_ALBERGUE => [Modulo::MENU, 'Ver Albergues', 'Permite ver el menú Albergues.'],
      Permiso::MENU_ESPACIO => [Modulo::MENU, 'Ver Espacios', 'Permite ver el menú Espacios.'],
      Permiso::CATALOGO_VER => [Modulo::CATALOGO, 'Consultar catálogos', 'Permite consultar los catálogos, también en las listas de selección de los formularios.'],
      Permiso::CATALOGO_CREAR => [Modulo::CATALOGO, 'Crear registros de catálogo', 'Permite agregar registros a los catálogos.'],
      Permiso::CATALOGO_EDITAR => [Modulo::CATALOGO, 'Editar registros de catálogo', 'Permite actualizar registros de los catálogos.'],
      Permiso::CATALOGO_ELIMINAR => [Modulo::CATALOGO, 'Eliminar registros de catálogo', 'Permite eliminar registros de los catálogos que lo admiten.'],
      Permiso::CATALOGO_IMPORTAR => [Modulo::CATALOGO, 'Importar catálogos', 'Permite importar registros a los catálogos.'],
      Permiso::CATALOGO_EXPORTAR => [Modulo::CATALOGO, 'Exportar catálogos', 'Permite exportar registros de los catálogos.'],
      Permiso::ALBERGUE_VER => [Modulo::ALBERGUE, 'Consultar albergues', 'Permite consultar albergues, también en las listas de selección.'],
      Permiso::ALBERGUE_CREAR => [Modulo::ALBERGUE, 'Crear albergue', 'Permite registrar albergues.'],
      Permiso::ALBERGUE_EDITAR => [Modulo::ALBERGUE, 'Editar albergue', 'Permite actualizar albergues.'],
      Permiso::ALBERGUE_ELIMINAR => [Modulo::ALBERGUE, 'Eliminar albergue', 'Permite eliminar albergues.'],
      Permiso::ESPACIO_VER => [Modulo::ESPACIO, 'Consultar espacios', 'Permite consultar los espacios de los albergues.'],
      Permiso::ESPACIO_CREAR => [Modulo::ESPACIO, 'Crear espacio', 'Permite registrar áreas, dormitorios, habitaciones y camas.'],
      Permiso::ESPACIO_EDITAR => [Modulo::ESPACIO, 'Editar espacio', 'Permite actualizar espacios y su estado de ocupación.'],
      Permiso::ESPACIO_ELIMINAR => [Modulo::ESPACIO, 'Eliminar espacio', 'Permite eliminar espacios.'],
    ];
  }

  /**
   * Matriz inicial de permisos por grupo. Se ajusta después desde Grupos.
   */
  private function grupos(): array {
    return [
      Grupo::ADMINISTRADORES => [
        'Usuarios con permisos de administración.',
        array_keys($this->permisos()),
      ],
      Grupo::COORDINADORES_ALBERGUE => [
        'Coordinan la operación de un albergue: espacios y ocupación.',
        [
          Permiso::CATALOGO_VER,
          Permiso::MENU_ALBERGUE,
          Permiso::ALBERGUE_VER,
          Permiso::ALBERGUE_EDITAR,
          Permiso::MENU_ESPACIO,
          Permiso::ESPACIO_VER,
          Permiso::ESPACIO_CREAR,
          Permiso::ESPACIO_EDITAR,
          Permiso::ESPACIO_ELIMINAR,
        ],
      ],
      Grupo::SUPERVISORES => [
        'Supervisan la información de los albergues sin modificarla.',
        [
          Permiso::MENU_CATALOGOS,
          Permiso::CATALOGO_VER,
          Permiso::CATALOGO_EXPORTAR,
          Permiso::MENU_ALBERGUE,
          Permiso::ALBERGUE_VER,
          Permiso::MENU_ESPACIO,
          Permiso::ESPACIO_VER,
        ],
      ],
      Grupo::CAPTURISTAS => [
        'Capturan el registro de personas en el albergue.',
        [
          Permiso::CATALOGO_VER,
          Permiso::ALBERGUE_VER,
          Permiso::ESPACIO_VER,
        ],
      ],
      Grupo::CONSULTA => [
        'Consultan la información sin modificarla.',
        [
          Permiso::CATALOGO_VER,
          Permiso::MENU_ALBERGUE,
          Permiso::ALBERGUE_VER,
          Permiso::MENU_ESPACIO,
          Permiso::ESPACIO_VER,
        ],
      ],
    ];
  }
}
