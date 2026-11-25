<?php

use app\modelos\Grupo;
use app\modelos\Modulo;
use app\modelos\Permiso;
use Ramsey\Uuid\Uuid;
use yii\db\Expression;
use yii\db\Migration;
use yii\db\Query;

/**
 * Registro de personas: Persona (datos de identidad y demográficos) y
 * Estancia (cada ingreso a un albergue, con los datos del formulario
 * familiar o del de familiares de pacientes hospitalizados).
 */
class m261125_110000_crea_persona_estancia extends Migration {

  public function safeUp() {
    $this->createTable('Persona', [
      'id' => $this->string(36)->notNull(),
      'nombre' => $this->string(100)->notNull(),
      'primerApellido' => $this->string(100),
      'segundoApellido' => $this->string(100),
      'curp' => $this->string(18),
      'idTipoDocumento' => $this->string(36),
      'numeroDocumento' => $this->string(50),
      'fechaNacimiento' => $this->date(),
      'edadAproximada' => $this->smallInteger(),
      'idSexo' => $this->string(36),
      'idNacionalidad' => $this->string(36),
      'idIdioma' => $this->string(36),
      'idEstadoCivil' => $this->string(36),
      'idEscolaridad' => $this->string(36),
      'idOcupacion' => $this->string(36),
      'idPaisOrigen' => $this->string(36),
      'domicilio' => $this->string(300),
      'idEstado' => $this->string(36),
      'idMunicipio' => $this->string(36),
      'telefono' => $this->string(30),
      'idUsuarioCreador' => $this->string(36),
      'idUsuarioModificador' => $this->string(36),
      'creado' => 'timestamp(0) with time zone DEFAULT CURRENT_TIMESTAMP',
      'modificado' => $this->timestamp()->append('with time zone'),
      'eliminado' => $this->timestamp()->append('with time zone'),
    ]);
    $this->addPrimaryKey('PersonaPK', 'Persona', 'id');
    $this->agregarLlaves('Persona', [
      'idTipoDocumento' => 'TipoDocumento',
      'idSexo' => 'Sexo',
      'idNacionalidad' => 'Nacionalidad',
      'idIdioma' => 'Idioma',
      'idEstadoCivil' => 'EstadoCivil',
      'idEscolaridad' => 'Escolaridad',
      'idOcupacion' => 'Ocupacion',
      'idPaisOrigen' => 'Pais',
      'idEstado' => 'Estado',
      'idMunicipio' => 'Municipio',
      'idUsuarioCreador' => 'Usuario',
      'idUsuarioModificador' => 'Usuario',
    ]);
    $this->execute('CREATE UNIQUE INDEX "PersonaCurpUnica" ON "Persona" (upper("curp")) WHERE "eliminado" IS NULL AND "curp" IS NOT NULL');
    $this->execute('CREATE INDEX "idx-Persona-nombreCompleto" ON "Persona" (lower("nombre"), lower("primerApellido"))');

    $this->execute('CREATE SEQUENCE "EstanciaFolioSeq"');

    $this->createTable('Estancia', [
      'id' => $this->string(36)->notNull(),
      'folio' => $this->string(20)->notNull(),
      'idPersona' => $this->string(36)->notNull(),
      'idAlbergue' => $this->string(36)->notNull(),
      'idEstadoRegistro' => $this->string(36)->notNull(),
      'fechaIngreso' => 'timestamp(0) with time zone NOT NULL',
      'idTipoIngreso' => $this->string(36),
      'idTipoApoyo' => $this->string(36),
      'idPrioridadAtencion' => $this->string(36),
      'idMedioTransporte' => $this->string(36),
      'motivoIngreso' => $this->string(500),
      'idUsuarioResponsable' => $this->string(36),
      'contactoNombre' => $this->string(200),
      'contactoTelefono' => $this->string(30),
      // Albergue familiar: situación migratoria al momento del ingreso.
      'idEstatusMigratorio' => $this->string(36),
      'idTipoPersonaMovilidad' => $this->string(36),
      'idMotivoMovilidad' => $this->string(36),
      'idPaisProcedencia' => $this->string(36),
      'idPaisDestino' => $this->string(36),
      // Familiares de pacientes hospitalizados: datos del paciente.
      'expediente' => $this->string(50),
      'clasificacion' => $this->string(50),
      'nombrePaciente' => $this->string(200),
      'edadPaciente' => $this->smallInteger(),
      'idSexoPaciente' => $this->string(36),
      'camaServicio' => $this->string(100),
      'idDiagnostico' => $this->string(36),
      'diagnosticoDetalle' => $this->string(500),
      'idTrabajadorSocial' => $this->string(36),
      'observaciones' => $this->string(1000),
      'idUsuarioCreador' => $this->string(36),
      'idUsuarioModificador' => $this->string(36),
      'creado' => 'timestamp(0) with time zone DEFAULT CURRENT_TIMESTAMP',
      'modificado' => $this->timestamp()->append('with time zone'),
      'eliminado' => $this->timestamp()->append('with time zone'),
    ]);
    $this->addPrimaryKey('EstanciaPK', 'Estancia', 'id');
    $this->agregarLlaves('Estancia', [
      'idPersona' => 'Persona',
      'idAlbergue' => 'Albergue',
      'idEstadoRegistro' => 'EstadoRegistro',
      'idTipoIngreso' => 'TipoIngreso',
      'idTipoApoyo' => 'TipoApoyo',
      'idPrioridadAtencion' => 'PrioridadAtencion',
      'idMedioTransporte' => 'MedioTransporte',
      'idUsuarioResponsable' => 'Usuario',
      'idEstatusMigratorio' => 'EstatusMigratorio',
      'idTipoPersonaMovilidad' => 'TipoPersonaMovilidad',
      'idMotivoMovilidad' => 'MotivoMovilidad',
      'idPaisProcedencia' => 'Pais',
      'idPaisDestino' => 'Pais',
      'idSexoPaciente' => 'Sexo',
      'idDiagnostico' => 'Diagnostico',
      'idTrabajadorSocial' => 'TrabajadorSocial',
      'idUsuarioCreador' => 'Usuario',
      'idUsuarioModificador' => 'Usuario',
    ]);
    $this->createIndex('EstanciaFolioUnico', 'Estancia', 'folio', true);
    $this->createIndex('idx-Estancia-fechaIngreso', 'Estancia', 'fechaIngreso');

    $this->crearPermisos();
  }

  public function safeDown() {
    $permisos = array_keys($this->permisos());
    $this->delete('PermisoGrupo', ['idPermiso' => $permisos]);
    $this->delete('PermisoUsuario', ['idPermiso' => $permisos]);
    $this->delete('Permiso', ['id' => $permisos]);
    $this->delete('Modulo', ['id' => Modulo::REGISTRO]);

    $this->dropTable('Estancia');
    $this->execute('DROP SEQUENCE "EstanciaFolioSeq"');
    $this->dropTable('Persona');
  }

  /**
   * Llave foránea e índice por cada columna de referencia.
   */
  private function agregarLlaves(string $tabla, array $referencias): void {
    foreach ($referencias as $columna => $tablaReferida) {
      $nombre = ucfirst($columna);
      $this->addForeignKey("{$tabla}{$nombre}FK", $tabla, $columna, $tablaReferida, 'id');
      $this->createIndex("idx-{$tabla}-{$columna}", $tabla, $columna);
    }
  }

  private function crearPermisos(): void {
    $ahora = new Expression('now()');

    if (!(new Query())->from('Modulo')->where(['id' => Modulo::REGISTRO])->exists()) {
      $this->insert('Modulo', [
        'id' => Modulo::REGISTRO,
        'nombre' => 'Registro de personas',
        'creado' => $ahora,
      ]);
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
      Permiso::MENU_REGISTRO => [Modulo::MENU, 'Ver Registro de personas', 'Permite ver el menú Registro de personas.'],
      Permiso::REGISTRO_VER => [Modulo::REGISTRO, 'Consultar registros', 'Permite consultar personas e ingresos a los albergues.'],
      Permiso::REGISTRO_CREAR => [Modulo::REGISTRO, 'Registrar ingreso', 'Permite registrar personas e ingresos a los albergues.'],
      Permiso::REGISTRO_EDITAR => [Modulo::REGISTRO, 'Editar registro', 'Permite actualizar los datos de una persona y de su ingreso.'],
      Permiso::REGISTRO_ELIMINAR => [Modulo::REGISTRO, 'Eliminar registro', 'Permite eliminar un ingreso registrado por error.'],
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
        Permiso::MENU_REGISTRO,
        Permiso::REGISTRO_VER,
        Permiso::REGISTRO_CREAR,
        Permiso::REGISTRO_EDITAR,
      ],
      Grupo::SUPERVISORES => [
        Permiso::MENU_REGISTRO,
        Permiso::REGISTRO_VER,
      ],
      Grupo::CONSULTA => [
        Permiso::MENU_REGISTRO,
        Permiso::REGISTRO_VER,
      ],
    ];
  }
}
