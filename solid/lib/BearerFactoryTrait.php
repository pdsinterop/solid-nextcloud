<?php

namespace OCA\Solid;

use DateInterval;
use OCP\IDBConnection;
use Pdsinterop\Solid\Auth\Utils\Bearer;
use Pdsinterop\Solid\Auth\Utils\JtiValidator;

trait BearerFactoryTrait
{
    ////////////////////////////// CLASS PROPERTIES \\\\\\\\\\\\\\\\\\\\\\\\\\\\

    private IDBConnection $connection;
    private DateInterval $validFor;

    //////////////////////////////// PUBLIC API \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\

    final public function getBearer(): Bearer
    {
        $interval = $this->getBearerValidFor();

        $replayDetector = new JtiReplayDetector($interval, $this->connection);

        $jtiValidator = new JtiValidator($replayDetector);

        $bearer = new Bearer($jtiValidator);
        $privateKey = $this->config->getPrivateKey();
        $privateKey = \openssl_pkey_get_private($privateKey);
        $publicKey = \openssl_pkey_get_details($privateKey)['key'];
        $keyInfo = \openssl_pkey_get_details(\openssl_pkey_get_public($publicKey));
        $serverJwk = [
            'alg' => 'RS256',
            'kty' => 'RSA',
            'n' => Base64Url::encode($keyInfo['rsa']['n']),
            'e' => Base64Url::encode($keyInfo['rsa']['e']),
            'key_ops' => ['verify']
        ];
        $bearer->keyCache = [$this->urlGenerator->getBaseUrl() => [$serverJwk]];
        if (getenv('ALLOW_INSECURE_TLS') == 1) { // used in the CI with self-signed certificates;
            $bearer->allowInsecureTls();
        }
        return $bearer;
    }

    final public function getBearerValidFor(): DateInterval
    {
        static $validFor;

        if ($validFor === null) {
            $validFor = new DateInterval('PT10M');
        }

        return $validFor;
    }

    ////////////////////////////// UTILITY METHODS \\\\\\\\\\\\\\\\\\\\\\\\\\\\\
}
