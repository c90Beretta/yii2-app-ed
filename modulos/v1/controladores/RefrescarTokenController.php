<?php

namespace v1\controladores;

use app\modelos\RefreshTokenUsuario;
use app\modelos\Sesion;
use eDesarrollos\data\Respuesta;
use eDesarrollos\rest\JsonController;
use Yii;
use yii\db\Expression;

class RefrescarTokenController extends JsonController {

  /**
   * Segundos durante los que un refresh token ya usado se sigue aceptando.
   * Cubre renovaciones simultáneas legítimas (varias pestañas, StrictMode,
   * interceptor y useAuth a la vez); pasado el margen, reutilizarlo da 401.
   */
  private const MARGEN_REUTILIZACION = 30;

  public $accionesPermitidas = ["post"];

  public static function mostrarEnOpenapi(): bool {
    return false;
  }

  public function actionPost() {
    $req = Yii::$app->getRequest();

    $token = trim($req->getBodyParam("refreshToken", ""));

    $refreshToken = RefreshTokenUsuario::find()
      ->andWhere(["token" => $token])
      ->andWhere(['>=', 'expiracion', new Expression('NOW()')])
      ->andWhere([
        'OR',
        ['eliminado' => null],
        ['>=', 'eliminado', new Expression("NOW() - INTERVAL '" . self::MARGEN_REUTILIZACION . " seconds'")],
      ])
      ->one();

    if ($refreshToken === null) {
      $respuesta = (new Respuesta())
        ->esError(401)
        ->mensaje("Refresh token inválido");
      $respuesta->errores = ["refreshToken" => "El refresh token no es válido o expiró."];
      return $respuesta;
    }

    $modelo = Sesion::find()
      ->andWhere(["id" => $refreshToken->idUsuario])
      ->andWhere('eliminado is null')
      ->one();

    /** @var \app\models\Sesion $modelo */
    if ($modelo === null) {
      $modelo = new Sesion();
      $modelo->addError("correo", "No se encontró el Usuario.");
      return new Respuesta($modelo);
    }


    $this->marcarRefreshTokenUsado($token);

    return new Respuesta($modelo);
  }

  /**
   * Registra el primer uso del refresh token. La condición sobre "eliminado"
   * conserva la hora del primer uso, de la que depende el margen.
   */
  private function marcarRefreshTokenUsado(string $token): void {
    RefreshTokenUsuario::updateAll(
      ['eliminado' => new Expression('NOW()')],
      [
        'AND',
        ['token' => $token],
        ['eliminado' => null],
      ]
    );
  }
}
