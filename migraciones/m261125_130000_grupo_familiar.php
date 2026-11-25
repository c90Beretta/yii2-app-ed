<?php

use yii\db\Migration;

/**
 * Grupo familiar: las personas que llegan juntas se ligan al registro de un
 * titular del mismo albergue, con su parentesco respecto a él. El grupo es
 * el titular más los registros que apuntan a él (un solo nivel).
 */
class m261125_130000_grupo_familiar extends Migration {

  public function safeUp() {
    $this->addColumn('Estancia', 'idEstanciaTitular', $this->string(36));
    $this->addColumn('Estancia', 'idParentesco', $this->string(36));

    $this->addForeignKey('EstanciaIdEstanciaTitularFK', 'Estancia', 'idEstanciaTitular', 'Estancia', 'id');
    $this->createIndex('idx-Estancia-idEstanciaTitular', 'Estancia', 'idEstanciaTitular');
    $this->addForeignKey('EstanciaIdParentescoFK', 'Estancia', 'idParentesco', 'Parentesco', 'id');
    $this->createIndex('idx-Estancia-idParentesco', 'Estancia', 'idParentesco');
  }

  public function safeDown() {
    $this->dropForeignKey('EstanciaIdParentescoFK', 'Estancia');
    $this->dropForeignKey('EstanciaIdEstanciaTitularFK', 'Estancia');
    $this->dropColumn('Estancia', 'idParentesco');
    $this->dropColumn('Estancia', 'idEstanciaTitular');
  }
}
