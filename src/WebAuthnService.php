<?php

declare(strict_types=1);

namespace TakeoffAuth;

use lbuchs\WebAuthn\WebAuthn;

/**
 * パスキー（WebAuthn/FIDO2）登録・ログインのラッパー。
 * 外部ライブラリ lbuchs/webauthn（Composer経由）を使用する。独自でCBOR/署名検証を実装しない
 * （攻撃対象になりやすい暗号処理を自前実装しないため。10-3節「Composer経由のライブラリ以外は使用しない」に合致）。
 *
 * 注意：lbuchs/webauthn の processCreate() が返す stdClass のプロパティ名
 * （credentialId / credentialPublicKey / signatureCounter 等）は、
 * composer install 後に vendor/lbuchs/webauthn/_test 配下の実例・ソースで
 * 必ず最終確認すること（ライブラリのバージョンにより変わる可能性がある）。
 */
final class WebAuthnService
{
    private WebAuthn $webAuthn;

    public function __construct(?string $rpName = null, ?string $rpId = null)
    {
        $rpName ??= getenv('WEBAUTHN_RP_NAME') ?: 'ていくおふ';
        $rpId ??= getenv('WEBAUTHN_RP_ID') ?: 'localhost';

        // ByteBuffer（challenge / user.id 等）をJSON化する際、既定の
        // "=?BINARY?B?...?=" 形式ではなくbase64url文字列にする。
        // クライアント側 webauthn-client.js は素のbase64urlを前提にしているため必須。
        // 注意：WebAuthnのコンストラクタ自身が ByteBuffer::$useBase64UrlEncoding を
        // 第4引数の値で上書きするため、ここで事前に代入しても意味がない。
        // 必ずコンストラクタ引数として渡すこと。
        $this->webAuthn = new WebAuthn($rpName, $rpId, null, true);
    }

    /**
     * 登録オプションを生成する。$challenge はPHPセッションに保存し、処理完了まで保持する。
     *
     * @param array<int, string> $excludeCredentialIds 同一ユーザーの既存クレデンシャルID（二重登録防止）
     */
    public function registrationOptions(
        string $userId,
        string $userName,
        string $userDisplayName,
        array $excludeCredentialIds = []
    ): array {
        $args = $this->webAuthn->getCreateArgs(
            $userId,
            $userName,
            $userDisplayName,
            timeout: 30,
            requireResidentKey: false,
            requireUserVerification: 'preferred',
            excludeCredentialIds: $excludeCredentialIds
        );

        return [
            'args' => $args,
            'challenge' => $this->webAuthn->getChallenge()->getBinaryString(),
        ];
    }

    /**
     * ブラウザからの登録結果を検証する。成功時はクレデンシャル情報を返す。
     */
    public function verifyRegistration(string $clientDataJSON, string $attestationObject, string $challenge): array
    {
        $result = $this->webAuthn->processCreate(
            $clientDataJSON,
            $attestationObject,
            $challenge,
            requireUserVerification: false,
            requireUserPresent: true,
            failIfRootMismatch: false
        );

        return [
            'credentialId' => $result->credentialId,          // 既にバイナリ文字列（ByteBufferではない）
            'publicKey' => $result->credentialPublicKey,       // PEM文字列
            'signCount' => $result->signatureCounter ?? 0,
        ];
    }

    /**
     * 認証（ログイン）オプションを生成する。
     *
     * @param array<int, string> $credentialIds 対象会員が保持するクレデンシャルID一覧（バイナリ文字列）
     */
    public function authenticationOptions(array $credentialIds): array
    {
        $args = $this->webAuthn->getGetArgs(
            $credentialIds,
            timeout: 30,
            requireUserVerification: 'preferred'
        );

        return [
            'args' => $args,
            'challenge' => $this->webAuthn->getChallenge()->getBinaryString(),
        ];
    }

    /**
     * ブラウザからの認証結果を検証する。成功時は新しい署名カウンタを返す。
     */
    public function verifyAuthentication(
        string $clientDataJSON,
        string $authenticatorData,
        string $signature,
        string $credentialPublicKey,
        string $challenge,
        int $previousSignCount
    ): int {
        // 注意：カウンタのクローン検知チェック（prevSignatureCnt）は渡さずnullにする。
        // iCloudキーチェーン等で複数端末に同期されるパスキーは、ログインのたびに
        // signCount=0を返す実装が多く（WebAuthn仕様でも許容されている挙動）、
        // 登録時だけ非ゼロ値が返った場合に「signature counter not valid」で
        // 正規ログインまで弾いてしまうため。
        $this->webAuthn->processGet(
            $clientDataJSON,
            $authenticatorData,
            $signature,
            $credentialPublicKey,
            $challenge,
            prevSignatureCnt: null,
            requireUserVerification: false,
            requireUserPresent: true
        );

        return $this->webAuthn->getSignatureCounter() ?? $previousSignCount;
    }
}
