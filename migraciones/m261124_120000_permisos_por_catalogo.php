<?php

use app\modelos\Grupo;
use app\modelos\Modulo;
use app\modelos\Permiso;
use Ramsey\Uuid\Uuid;
use yii\db\Expression;
use yii\db\Migration;
use yii\db\Query;

/**
 * Sustituye los permisos generales de catálogos por permisos por tabla:
 * uno de menú por catálogo (módulo MENU) y, en un módulo por catálogo,
 * CREAR, EDITAR, ELIMINAR, IMPORTAR y EXPORTAR. CATALOGO_VER se conserva
 * para consultar los catálogos desde las listas de selección.
 */
class m261124_120000_permisos_por_catalogo extends Migration {

  private const ACCIONES = [
    'CREAR' => ['Crear en %s', 'Permite agregar registros al catálogo %s.'],
    'EDITAR' => ['Editar en %s', 'Permite actualizar registros del catálogo %s.'],
    'ELIMINAR' => ['Eliminar en %s', 'Permite eliminar registros del catálogo %s.'],
    'IMPORTAR' => ['Importar %s', 'Permite importar registros al catálogo %s.'],
    'EXPORTAR' => ['Exportar %s', 'Permite exportar registros del catálogo %s.'],
  ];

  /**
   * Permisos generales que se retiran, con los grupos que los tenían.
   */
  private const PERMISOS_GENERALES = [
    'CATALOGO_CREAR' => ['Crear registros de catálogo', 'Permite agregar registros a los catálogos.'],
    'CATALOGO_EDITAR' => ['Editar registros de catálogo', 'Permite actualizar registros de los catálogos.'],
    'CATALOGO_ELIMINAR' => ['Eliminar registros de catálogo', 'Permite eliminar registros de los catálogos que lo admiten.'],
    'CATALOGO_IMPORTAR' => ['Importar catálogos', 'Permite importar registros a los catálogos.'],
    'CATALOGO_EXPORTAR' => ['Exportar catálogos', 'Permite exportar registros de los catálogos.'],
  ];

  public function safeUp() {
    $ahora = new Expression('now()');
    $permisosNuevos = [];

    foreach (array_keys($this->catalogos()) as $recurso) {
      $id = Permiso::catalogoMenu($recurso);
      if (strlen($id) > 36) {
        throw new \RuntimeException("El permiso {$id} excede los 36 caracteres de Permiso.id.");
      }
    }

    foreach ($this->catalogos() as $recurso => $nombre) {
      $this->insertarModulo($recurso, "Catálogo: {$nombre}");

      $idMenu = Permiso::catalogoMenu($recurso);
      $this->insertarPermiso($idMenu, Modulo::MENU, "Ver {$nombre}", "Permite ver el catálogo {$nombre} en el menú Catálogos.");
      $permisosNuevos[] = $idMenu;

      foreach (self::ACCIONES as $accion => [$titulo, $descripcion]) {
        $idPermiso = strtoupper($recurso) . '_' . $accion;
        $this->insertarPermiso($idPermiso, $recurso, sprintf($titulo, $nombre), sprintf($descripcion, $nombre));
        $permisosNuevos[] = $idPermiso;
      }
    }

    $idAdministradores = $this->idGrupo(Grupo::ADMINISTRADORES);
    if ($idAdministradores !== null) {
      foreach ($permisosNuevos as $idPermiso) {
        $this->asignarPermiso($idAdministradores, $idPermiso, $ahora);
      }
    }

    $idSupervisores = $this->idGrupo(Grupo::SUPERVISORES);
    if ($idSupervisores !== null) {
      foreach (array_keys($this->catalogos()) as $recurso) {
        $this->asignarPermiso($idSupervisores, Permiso::catalogoMenu($recurso), $ahora);
        $this->asignarPermiso($idSupervisores, Permiso::catalogoExportar($recurso), $ahora);
      }
    }

    $generales = array_keys(self::PERMISOS_GENERALES);
    $this->delete('PermisoGrupo', ['idPermiso' => $generales]);
    $this->delete('PermisoUsuario', ['idPermiso' => $generales]);
    $this->delete('Permiso', ['id' => $generales]);
  }

  public function safeDown() {
    $ahora = new Expression('now()');

    foreach (self::PERMISOS_GENERALES as $id => [$nombre, $descripcion]) {
      $this->insertarPermiso($id, Modulo::CATALOGO, $nombre, $descripcion);
    }

    $idAdministradores = $this->idGrupo(Grupo::ADMINISTRADORES);
    if ($idAdministradores !== null) {
      foreach (array_keys(self::PERMISOS_GENERALES) as $idPermiso) {
        $this->asignarPermiso($idAdministradores, $idPermiso, $ahora);
      }
    }

    $idSupervisores = $this->idGrupo(Grupo::SUPERVISORES);
    if ($idSupervisores !== null) {
      $this->asignarPermiso($idSupervisores, 'CATALOGO_EXPORTAR', $ahora);
    }

    $recursos = array_keys($this->catalogos());
    $permisos = array_map([Permiso::class, 'catalogoMenu'], $recursos);
    foreach ($recursos as $recurso) {
      foreach (array_keys(self::ACCIONES) as $accion) {
        $permisos[] = strtoupper($recurso) . '_' . $accion;
      }
    }

    $this->delete('PermisoGrupo', ['idPermiso' => $permisos]);
    $this->delete('PermisoUsuario', ['idPermiso' => $permisos]);
    $this->delete('Permiso', ['id' => $permisos]);
    $this->delete('Modulo', ['id' => $recursos]);
  }

  private function insertarModulo(string $id, string $nombre): void {
    if ((new Query())->from('Modulo')->where(['id' => $id])->exists()) {
      return;
    }

    $this->insert('Modulo', [
      'id' => $id,
      'nombre' => $nombre,
      'creado' => new Expression('now()'),
    ]);
  }

  private function insertarPermiso(string $id, string $idModulo, string $nombre, string $descripcion): void {
    if ((new Query())->from('Permiso')->where(['id' => $id])->exists()) {
      return;
    }

    $this->insert('Permiso', [
      'id' => $id,
      'idModulo' => $idModulo,
      'nombre' => $nombre,
      'descripcion' => $descripcion,
      'creado' => new Expression('now()'),
    ]);
  }

  private function idGrupo(string $nombre): ?string {
    $id = (new Query())
      ->from('Grupo')
      ->select('id')
      ->where(['nombre' => $nombre, 'eliminado' => null])
      ->scalar();

    return $id === false ? null : $id;
  }

  private function asignarPermiso(string $idGrupo, string $idPermiso, Expression $ahora): void {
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

    $this->insert('PermisoGrupo', [
      'id' => Uuid::uuid4()->toString(),
      'idGrupo' => $idGrupo,
      'idPermiso' => $idPermiso,
      'asignado' => $ahora,
      'creado' => $ahora,
    ]);
  }

  /**
   * Recurso de cada catálogo y su nombre. Debe coincidir con el recurso
   * declarado en CatalogoController. Los ids de permiso admiten 36
   * caracteres, por eso algunos recursos son más cortos que el catálogo.
   */
  private function catalogos(): array {
    return [
      'TRABAJADOR_SOCIAL' => 'Trabajadores sociales',
      'TIPO_ALBERGUE' => 'Tipos de albergue',
      'PAIS' => 'Países',
      'NACIONALIDAD' => 'Nacionalidades',
      'IDIOMA' => 'Idiomas',
      'SEXO' => 'Sexo / género',
      'ESTADO_CIVIL' => 'Estados civiles',
      'TIPO_DOCUMENTO' => 'Tipos de documento',
      'PERSONA_MOVILIDAD' => 'Tipos de persona en movilidad',
      'MOTIVO_MOVILIDAD' => 'Motivos de movilidad',
      'VULNERABILIDAD' => 'Condiciones de vulnerabilidad',
      'TIPO_DISCAPACIDAD' => 'Tipos de discapacidad',
      'SERVICIO' => 'Servicios otorgados',
      'INSTITUCION' => 'Instituciones de canalización',
      'TIPO_INGRESO' => 'Tipos de ingreso',
      'MOTIVO_EGRESO' => 'Motivos de egreso',
      'TIPO_ESPACIO' => 'Tipos de espacio',
      'ESTADO_OCUPACION' => 'Estados de ocupación',
      'ESTADO_REGISTRO' => 'Estados del registro',
      'PARENTESCO' => 'Parentescos',
      'ESCOLARIDAD' => 'Escolaridades',
      'OCUPACION' => 'Ocupaciones',
      'ESTATUS_MIGRATORIO' => 'Estatus migratorios',
      'TIPO_ATENCION_MEDICA' => 'Tipos de atención médica',
      'DIAGNOSTICO' => 'Diagnósticos frecuentes',
      'INSUMO' => 'Insumos',
      'MEDIO_TRANSPORTE' => 'Medios de transporte',
      'PRIORIDAD_ATENCION' => 'Prioridades de atención',
      'TIPO_COMIDA' => 'Tipos de comida',
      'ALIMENTO' => 'Alimentos',
    ];
  }
}
