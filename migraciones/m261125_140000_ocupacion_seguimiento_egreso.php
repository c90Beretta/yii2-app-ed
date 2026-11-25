<?php

use app\modelos\Grupo;
use app\modelos\Modulo;
use app\modelos\Permiso;
use Ramsey\Uuid\Uuid;
use yii\db\Expression;
use yii\db\Migration;
use yii\db\Query;

/**
 * Fase 3: asignación de espacios (con historial de cambios), seguimiento de
 * la estancia y egreso del albergue.
 */
class m261125_140000_ocupacion_seguimiento_egreso extends Migration {

  public function safeUp() {
    // Cada fila es un periodo de la estancia en un espacio; la vigente no
    // tiene fecha de fin. Un cambio de espacio cierra una y abre otra.
    $this->createTable('AsignacionEspacio', [
      'id' => $this->string(36)->notNull(),
      'idEstancia' => $this->string(36)->notNull(),
      'idEspacio' => $this->string(36)->notNull(),
      'fechaInicio' => 'timestamp(0) with time zone NOT NULL',
      'fechaFin' => $this->timestamp()->append('with time zone'),
      'motivo' => $this->string(300),
      'idUsuarioCreador' => $this->string(36),
      'idUsuarioModificador' => $this->string(36),
      'creado' => 'timestamp(0) with time zone DEFAULT CURRENT_TIMESTAMP',
      'modificado' => $this->timestamp()->append('with time zone'),
      'eliminado' => $this->timestamp()->append('with time zone'),
    ]);
    $this->addPrimaryKey('AsignacionEspacioPK', 'AsignacionEspacio', 'id');
    $this->agregarLlaves('AsignacionEspacio', [
      'idEstancia' => 'Estancia',
      'idEspacio' => 'Espacio',
      'idUsuarioCreador' => 'Usuario',
      'idUsuarioModificador' => 'Usuario',
    ]);
    $this->execute('CREATE UNIQUE INDEX "AsignacionEspacioVigenteUnica" ON "AsignacionEspacio" ("idEstancia") WHERE "fechaFin" IS NULL AND "eliminado" IS NULL');

    $this->createTable('SeguimientoEstancia', [
      'id' => $this->string(36)->notNull(),
      'idEstancia' => $this->string(36)->notNull(),
      'fecha' => 'timestamp(0) with time zone NOT NULL',
      'tipo' => $this->string(20)->notNull(),
      'descripcion' => $this->string(2000)->notNull(),
      'idUsuarioCreador' => $this->string(36),
      'idUsuarioModificador' => $this->string(36),
      'creado' => 'timestamp(0) with time zone DEFAULT CURRENT_TIMESTAMP',
      'modificado' => $this->timestamp()->append('with time zone'),
      'eliminado' => $this->timestamp()->append('with time zone'),
    ]);
    $this->addPrimaryKey('SeguimientoEstanciaPK', 'SeguimientoEstancia', 'id');
    $this->agregarLlaves('SeguimientoEstancia', [
      'idEstancia' => 'Estancia',
      'idUsuarioCreador' => 'Usuario',
      'idUsuarioModificador' => 'Usuario',
    ]);

    $this->addColumn('Estancia', 'fechaEgreso', $this->timestamp()->append('with time zone'));
    $this->addColumn('Estancia', 'idMotivoEgreso', $this->string(36));
    $this->addColumn('Estancia', 'destino', $this->string(300));
    $this->addColumn('Estancia', 'idInstitucionReceptora', $this->string(36));
    $this->addColumn('Estancia', 'idUsuarioEgreso', $this->string(36));
    $this->addColumn('Estancia', 'observacionesEgreso', $this->string(1000));
    $this->agregarLlaves('Estancia', [
      'idMotivoEgreso' => 'MotivoEgreso',
      'idInstitucionReceptora' => 'InstitucionCanalizacion',
      'idUsuarioEgreso' => 'Usuario',
    ]);

    $this->crearPermisos();
  }

  public function safeDown() {
    $permisos = array_keys($this->permisos());
    $this->delete('PermisoGrupo', ['idPermiso' => $permisos]);
    $this->delete('PermisoUsuario', ['idPermiso' => $permisos]);
    $this->delete('Permiso', ['id' => $permisos]);

    foreach (['idUsuarioEgreso', 'idInstitucionReceptora', 'idMotivoEgreso'] as $columna) {
      $this->dropForeignKey('Estancia' . ucfirst($columna) . 'FK', 'Estancia');
    }
    foreach (['observacionesEgreso', 'idUsuarioEgreso', 'idInstitucionReceptora', 'destino', 'idMotivoEgreso', 'fechaEgreso'] as $columna) {
      $this->dropColumn('Estancia', $columna);
    }

    $this->dropTable('SeguimientoEstancia');
    $this->dropTable('AsignacionEspacio');
  }

  private function agregarLlaves(string $tabla, array $referencias): void {
    foreach ($referencias as $columna => $tablaReferida) {
      $nombre = ucfirst($columna);
      $this->addForeignKey("{$tabla}{$nombre}FK", $tabla, $columna, $tablaReferida, 'id');
      $this->createIndex("idx-{$tabla}-{$columna}", $tabla, $columna);
    }
  }

  private function crearPermisos(): void {
    $ahora = new Expression('now()');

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

    foreach ($this->matriz() as $nombreGrupo => $permisos) {
      $idGrupo = (new Query())
        ->from('Grupo')
        ->select('id')
        ->where(['nombre' => $nombreGrupo, 'eliminado' => null])
        ->scalar();

      if ($idGrupo === false) {
        continue;
      }

      foreach ($permisos as $idPermiso) {
        $asignado = (new Query())
          ->from('PermisoGrupo')
          ->where(['idGrupo' => $idGrupo, 'idPermiso' => $idPermiso, 'eliminado' => null])
          ->exists();

        if (!$asignado) {
          $this->insert('PermisoGrupo', [
            'id' => Uuid::uuid4()->toString(),
            'idGrupo' => $idGrupo,
            'idPermiso' => $idPermiso,
            'asignado' => $ahora,
            'creado' => $ahora,
          ]);
        }
      }
    }
  }

  private function permisos(): array {
    return [
      Permiso::MENU_OCUPACION => [Modulo::MENU, 'Ver Ocupación', 'Permite ver el tablero de ocupación de espacios.'],
      Permiso::REGISTRO_ASIGNAR_ESPACIO => [Modulo::REGISTRO, 'Asignar espacio', 'Permite asignar, cambiar o liberar el espacio de una persona.'],
      Permiso::REGISTRO_SEGUIMIENTO => [Modulo::REGISTRO, 'Registrar seguimiento', 'Permite agregar observaciones y necesidades al seguimiento de la estancia.'],
      Permiso::REGISTRO_EGRESO => [Modulo::REGISTRO, 'Registrar egreso', 'Permite registrar la salida de una persona del albergue.'],
    ];
  }

  /**
   * Matriz inicial por grupo; se ajusta después desde Grupos.
   */
  private function matriz(): array {
    $todos = array_keys($this->permisos());

    return [
      Grupo::ADMINISTRADORES => $todos,
      Grupo::COORDINADORES_ALBERGUE => $todos,
      Grupo::CAPTURISTAS => [
        Permiso::MENU_OCUPACION,
        Permiso::REGISTRO_ASIGNAR_ESPACIO,
        Permiso::REGISTRO_SEGUIMIENTO,
      ],
      Grupo::SUPERVISORES => [Permiso::MENU_OCUPACION],
      Grupo::CONSULTA => [Permiso::MENU_OCUPACION],
    ];
  }
}
