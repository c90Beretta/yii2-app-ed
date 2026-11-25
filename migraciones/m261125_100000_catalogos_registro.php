<?php

use app\modelos\Grupo;
use app\modelos\Modulo;
use app\modelos\Permiso;
use Ramsey\Uuid\Uuid;
use yii\db\Expression;
use yii\db\Migration;
use yii\db\Query;

/**
 * Catálogos que requiere el registro de personas:
 * - Estado y Municipio, precargados con el catálogo del INEGI (migraciones/datos).
 * - TipoApoyo, con su pantalla y permisos por tabla como los demás catálogos.
 */
class m261125_100000_catalogos_registro extends Migration {

  private const RECURSO_TIPO_APOYO = 'TIPO_APOYO';
  private const NOMBRE_TIPO_APOYO = 'Tipos de apoyo';

  private const ACCIONES = [
    'CREAR' => ['Crear en %s', 'Permite agregar registros al catálogo %s.'],
    'EDITAR' => ['Editar en %s', 'Permite actualizar registros del catálogo %s.'],
    'ELIMINAR' => ['Eliminar en %s', 'Permite eliminar registros del catálogo %s.'],
    'IMPORTAR' => ['Importar %s', 'Permite importar registros al catálogo %s.'],
    'EXPORTAR' => ['Exportar %s', 'Permite exportar registros del catálogo %s.'],
  ];

  public function safeUp() {
    $this->crearCatalogo('Estado');
    $this->crearCatalogo('TipoApoyo');

    $this->createTable('Municipio', [
      'id' => $this->string(36)->notNull(),
      'idEstado' => $this->string(36)->notNull(),
      'clave' => $this->string(3),
      'nombre' => $this->string(150)->notNull(),
      'activo' => $this->boolean()->notNull()->defaultValue(true),
      'idUsuarioCreador' => $this->string(36),
      'idUsuarioModificador' => $this->string(36),
      'creado' => 'timestamp(0) with time zone DEFAULT CURRENT_TIMESTAMP',
      'modificado' => $this->timestamp()->append('with time zone'),
      'eliminado' => $this->timestamp()->append('with time zone'),
    ]);
    $this->addPrimaryKey('MunicipioPK', 'Municipio', 'id');
    $this->addForeignKey('MunicipioIdEstadoFK', 'Municipio', 'idEstado', 'Estado', 'id');
    $this->addForeignKey('MunicipioIdUsuarioCreadorFK', 'Municipio', 'idUsuarioCreador', 'Usuario', 'id');
    $this->addForeignKey('MunicipioIdUsuarioModificadorFK', 'Municipio', 'idUsuarioModificador', 'Usuario', 'id');
    $this->createIndex('idx-Municipio-idEstado', 'Municipio', 'idEstado');
    $this->execute('CREATE UNIQUE INDEX "MunicipioNombreUnico" ON "Municipio" ("idEstado", lower("nombre")) WHERE "eliminado" IS NULL');

    $idsEstado = $this->cargarEstados();
    $this->cargarMunicipios($idsEstado);
    $this->cargarTiposApoyo();
    $this->crearPermisosTipoApoyo();
  }

  public function safeDown() {
    $permisos = $this->permisosTipoApoyo();
    $this->delete('PermisoGrupo', ['idPermiso' => array_keys($permisos)]);
    $this->delete('PermisoUsuario', ['idPermiso' => array_keys($permisos)]);
    $this->delete('Permiso', ['id' => array_keys($permisos)]);
    $this->delete('Modulo', ['id' => self::RECURSO_TIPO_APOYO]);

    $this->dropTable('Municipio');
    $this->dropTable('TipoApoyo');
    $this->dropTable('Estado');
  }

  private function crearCatalogo(string $tabla): void {
    $this->createTable($tabla, [
      'id' => $this->string(36)->notNull(),
      'clave' => $this->string(50),
      'nombre' => $this->string(150)->notNull(),
      'descripcion' => $this->string(500),
      'activo' => $this->boolean()->notNull()->defaultValue(true),
      'idUsuarioCreador' => $this->string(36),
      'idUsuarioModificador' => $this->string(36),
      'creado' => 'timestamp(0) with time zone DEFAULT CURRENT_TIMESTAMP',
      'modificado' => $this->timestamp()->append('with time zone'),
      'eliminado' => $this->timestamp()->append('with time zone'),
    ]);
    $this->addPrimaryKey("{$tabla}PK", $tabla, 'id');
    $this->addForeignKey("{$tabla}IdUsuarioCreadorFK", $tabla, 'idUsuarioCreador', 'Usuario', 'id');
    $this->addForeignKey("{$tabla}IdUsuarioModificadorFK", $tabla, 'idUsuarioModificador', 'Usuario', 'id');
    $this->execute("CREATE UNIQUE INDEX \"{$tabla}NombreUnico\" ON \"{$tabla}\" (lower(\"nombre\")) WHERE \"eliminado\" IS NULL");
    $this->execute("CREATE UNIQUE INDEX \"{$tabla}ClaveUnica\" ON \"{$tabla}\" (\"clave\") WHERE \"eliminado\" IS NULL AND \"clave\" IS NOT NULL");
  }

  /**
   * @return array<string, string> clave INEGI de la entidad => id
   */
  private function cargarEstados(): array {
    $ids = [];
    $filas = [];
    foreach ($this->leerCsv('estados_inegi.csv') as $fila) {
      $id = Uuid::uuid4()->toString();
      $ids[$fila['clave']] = $id;
      $filas[] = [$id, $fila['clave'], $fila['nombre'], $fila['abreviatura'], true];
    }

    $this->batchInsert('Estado', ['id', 'clave', 'nombre', 'descripcion', 'activo'], $filas);
    return $ids;
  }

  private function cargarMunicipios(array $idsEstado): void {
    $filas = [];
    foreach ($this->leerCsv('municipios_inegi.csv') as $fila) {
      $idEstado = $idsEstado[$fila['claveEstado']] ?? null;
      if ($idEstado === null) {
        throw new \RuntimeException("Municipio {$fila['nombre']} con entidad desconocida {$fila['claveEstado']}.");
      }

      $filas[] = [Uuid::uuid4()->toString(), $idEstado, $fila['nombre'], true];
    }

    foreach (array_chunk($filas, 500) as $lote) {
      $this->batchInsert('Municipio', ['id', 'idEstado', 'nombre', 'activo'], $lote);
    }
  }

  private function cargarTiposApoyo(): void {
    $valores = [
      'HOSPEDAJE' => 'Hospedaje',
      'ALIMENTACION' => 'Alimentación',
      'HOSPEDAJE_ALIMENTACION' => 'Hospedaje y alimentación',
      'ASEO_PERSONAL' => 'Aseo personal',
      'ROPA' => 'Ropa',
      'TRASLADO' => 'Traslado',
      'OTRO' => 'Otro',
    ];

    $filas = [];
    foreach ($valores as $clave => $nombre) {
      $filas[] = [Uuid::uuid4()->toString(), $clave, $nombre, true];
    }

    $this->batchInsert('TipoApoyo', ['id', 'clave', 'nombre', 'activo'], $filas);
  }

  private function crearPermisosTipoApoyo(): void {
    $ahora = new Expression('now()');

    if (!(new Query())->from('Modulo')->where(['id' => self::RECURSO_TIPO_APOYO])->exists()) {
      $this->insert('Modulo', [
        'id' => self::RECURSO_TIPO_APOYO,
        'nombre' => 'Catálogo: ' . self::NOMBRE_TIPO_APOYO,
        'creado' => $ahora,
      ]);
    }

    foreach ($this->permisosTipoApoyo() as $id => [$idModulo, $nombre, $descripcion]) {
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

    $this->asignar(Grupo::ADMINISTRADORES, array_keys($this->permisosTipoApoyo()));
    $this->asignar(Grupo::SUPERVISORES, [
      Permiso::catalogoMenu(self::RECURSO_TIPO_APOYO),
      Permiso::catalogoExportar(self::RECURSO_TIPO_APOYO),
    ]);
  }

  private function permisosTipoApoyo(): array {
    $nombre = self::NOMBRE_TIPO_APOYO;
    $permisos = [
      Permiso::catalogoMenu(self::RECURSO_TIPO_APOYO) => [
        Modulo::MENU,
        "Ver {$nombre}",
        "Permite ver el catálogo {$nombre} en el menú Catálogos.",
      ],
    ];

    foreach (self::ACCIONES as $accion => [$titulo, $descripcion]) {
      $permisos[self::RECURSO_TIPO_APOYO . '_' . $accion] = [
        self::RECURSO_TIPO_APOYO,
        sprintf($titulo, $nombre),
        sprintf($descripcion, $nombre),
      ];
    }

    return $permisos;
  }

  private function asignar(string $nombreGrupo, array $permisos): void {
    $idGrupo = (new Query())
      ->from('Grupo')
      ->select('id')
      ->where(['nombre' => $nombreGrupo, 'eliminado' => null])
      ->scalar();

    if ($idGrupo === false) {
      return;
    }

    $ahora = new Expression('now()');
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

  /**
   * @return array<int, array<string, string>>
   */
  private function leerCsv(string $archivo): array {
    $ruta = __DIR__ . '/datos/' . $archivo;
    $manejador = fopen($ruta, 'r');
    if ($manejador === false) {
      throw new \RuntimeException("No se pudo leer {$ruta}.");
    }

    $encabezados = fgetcsv($manejador, 0, ',', '"', '\\');
    $filas = [];
    while (($datos = fgetcsv($manejador, 0, ',', '"', '\\')) !== false) {
      if ($datos === [null]) {
        continue;
      }
      $filas[] = array_combine($encabezados, $datos);
    }
    fclose($manejador);

    return $filas;
  }
}
