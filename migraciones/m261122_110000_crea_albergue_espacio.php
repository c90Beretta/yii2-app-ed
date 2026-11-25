<?php

use yii\db\Migration;

/**
 * Crea los albergues, sus espacios (áreas, dormitorios, habitaciones y camas)
 * y agrega a Usuario los datos de cargo, institución y albergue asignado.
 */
class m261122_110000_crea_albergue_espacio extends Migration {

  public function safeUp() {
    $this->createTable('Albergue', [
      'id' => $this->string(36)->notNull(),
      'nombre' => $this->string(200)->notNull(),
      'idTipoAlbergue' => $this->string(36)->notNull(),
      'ubicacion' => $this->string(500),
      'capacidad' => $this->integer(),
      'responsable' => $this->string(200),
      'activo' => $this->boolean()->notNull()->defaultValue(true),
      'idUsuarioCreador' => $this->string(36),
      'idUsuarioModificador' => $this->string(36),
      'creado' => 'timestamp(0) with time zone DEFAULT CURRENT_TIMESTAMP',
      'modificado' => $this->timestamp()->append('with time zone'),
      'eliminado' => $this->timestamp()->append('with time zone'),
    ]);
    $this->addPrimaryKey('AlberguePK', 'Albergue', 'id');
    $this->addForeignKey('AlbergueIdTipoAlbergueFK', 'Albergue', 'idTipoAlbergue', 'TipoAlbergue', 'id');
    $this->addForeignKey('AlbergueIdUsuarioCreadorFK', 'Albergue', 'idUsuarioCreador', 'Usuario', 'id');
    $this->addForeignKey('AlbergueIdUsuarioModificadorFK', 'Albergue', 'idUsuarioModificador', 'Usuario', 'id');
    $this->createIndex('idx-Albergue-idTipoAlbergue', 'Albergue', 'idTipoAlbergue');
    $this->execute('CREATE UNIQUE INDEX "AlbergueNombreUnico" ON "Albergue" (lower("nombre")) WHERE "eliminado" IS NULL');

    $this->createTable('Espacio', [
      'id' => $this->string(36)->notNull(),
      'idAlbergue' => $this->string(36)->notNull(),
      'idEspacioPadre' => $this->string(36),
      'idTipoEspacio' => $this->string(36)->notNull(),
      'idEstadoOcupacion' => $this->string(36)->notNull(),
      'nombre' => $this->string(100)->notNull(),
      'capacidad' => $this->integer()->notNull()->defaultValue(1),
      'observaciones' => $this->string(500),
      'activo' => $this->boolean()->notNull()->defaultValue(true),
      'idUsuarioCreador' => $this->string(36),
      'idUsuarioModificador' => $this->string(36),
      'creado' => 'timestamp(0) with time zone DEFAULT CURRENT_TIMESTAMP',
      'modificado' => $this->timestamp()->append('with time zone'),
      'eliminado' => $this->timestamp()->append('with time zone'),
    ]);
    $this->addPrimaryKey('EspacioPK', 'Espacio', 'id');
    $this->addForeignKey('EspacioIdAlbergueFK', 'Espacio', 'idAlbergue', 'Albergue', 'id');
    $this->addForeignKey('EspacioIdEspacioPadreFK', 'Espacio', 'idEspacioPadre', 'Espacio', 'id');
    $this->addForeignKey('EspacioIdTipoEspacioFK', 'Espacio', 'idTipoEspacio', 'TipoEspacio', 'id');
    $this->addForeignKey('EspacioIdEstadoOcupacionFK', 'Espacio', 'idEstadoOcupacion', 'EstadoOcupacion', 'id');
    $this->addForeignKey('EspacioIdUsuarioCreadorFK', 'Espacio', 'idUsuarioCreador', 'Usuario', 'id');
    $this->addForeignKey('EspacioIdUsuarioModificadorFK', 'Espacio', 'idUsuarioModificador', 'Usuario', 'id');
    $this->createIndex('idx-Espacio-idAlbergue', 'Espacio', 'idAlbergue');
    $this->createIndex('idx-Espacio-idEspacioPadre', 'Espacio', 'idEspacioPadre');
    $this->execute('CREATE UNIQUE INDEX "EspacioNombreUnico" ON "Espacio" ("idAlbergue", COALESCE("idEspacioPadre", \'\'), lower("nombre")) WHERE "eliminado" IS NULL');

    $this->addColumn('Usuario', 'cargo', $this->string(150));
    $this->addColumn('Usuario', 'institucion', $this->string(200));
    $this->addColumn('Usuario', 'idAlbergue', $this->string(36));
    $this->addForeignKey('UsuarioIdAlbergueFK', 'Usuario', 'idAlbergue', 'Albergue', 'id');
    $this->createIndex('idx-Usuario-idAlbergue', 'Usuario', 'idAlbergue');
  }

  public function safeDown() {
    $this->dropIndex('idx-Usuario-idAlbergue', 'Usuario');
    $this->dropForeignKey('UsuarioIdAlbergueFK', 'Usuario');
    $this->dropColumn('Usuario', 'idAlbergue');
    $this->dropColumn('Usuario', 'institucion');
    $this->dropColumn('Usuario', 'cargo');

    $this->dropTable('Espacio');
    $this->dropTable('Albergue');
  }
}
