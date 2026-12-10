/**
 * ブラウザ側 WebAuthn（パスキー）共通ヘルパー。
 *
 * サーバー（lbuchs/webauthn）が返す challenge / user.id / excludeCredentials[].id /
 * allowCredentials[].id は base64url 文字列として json_encode される想定（ByteBufferの
 * JsonSerializable実装による）。composer install 後、実際の出力形式を一度
 *   php -r "require 'src/bootstrap.php'; var_dump(json_encode((new TakeoffAuth\WebAuthnService())->registrationOptions('1','a@example.com','テスト')));"
 * 等で確認し、想定と異なる場合はこのファイルのデコード処理を合わせて調整すること。
 */

function b64urlToBuffer(b64url) {
    const b64 = b64url.replace(/-/g, '+').replace(/_/g, '/').padEnd(b64url.length + (4 - (b64url.length % 4)) % 4, '=');
    const bin = atob(b64);
    const bytes = new Uint8Array(bin.length);
    for (let i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
    return bytes.buffer;
}

function bufferToB64(buffer) {
    const bytes = new Uint8Array(buffer);
    let bin = '';
    for (let i = 0; i < bytes.byteLength; i++) bin += String.fromCharCode(bytes[i]);
    return btoa(bin);
}

/** サーバーから受け取った publicKey オプション（JSON）を navigator.credentials.create() に渡せる形へ変換 */
function toCreateOptions(publicKey) {
    const opts = structuredClone(publicKey);
    opts.challenge = b64urlToBuffer(publicKey.challenge);
    opts.user.id = b64urlToBuffer(publicKey.user.id);
    if (Array.isArray(opts.excludeCredentials)) {
        opts.excludeCredentials = opts.excludeCredentials.map((c) => ({ ...c, id: b64urlToBuffer(c.id) }));
    }
    return opts;
}

/** サーバーから受け取った publicKey オプション（JSON）を navigator.credentials.get() に渡せる形へ変換 */
function toGetOptions(publicKey) {
    const opts = structuredClone(publicKey);
    opts.challenge = b64urlToBuffer(publicKey.challenge);
    if (Array.isArray(opts.allowCredentials)) {
        opts.allowCredentials = opts.allowCredentials.map((c) => ({ ...c, id: b64urlToBuffer(c.id) }));
    }
    return opts;
}

async function postJson(url, body) {
    const res = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body),
    });
    const data = await res.json();
    if (!res.ok) {
        throw new Error(data.error || `リクエストに失敗しました (${res.status})`);
    }
    return data;
}

/**
 * パスキー新規登録の共通フロー。
 * optionsUrl: options取得エンドポイント（例: /member/register-options.php）
 * verifyUrl: 検証エンドポイント（例: /member/register-verify.php）
 * optionsBody: optionsUrlへのPOST本文（例: {name, email, company_name, agreed_to_terms}）
 */
async function createPasskey(optionsUrl, verifyUrl, optionsBody) {
    const { publicKey } = await postJson(optionsUrl, optionsBody);
    const credential = await navigator.credentials.create({ publicKey: toCreateOptions(publicKey) });

    return postJson(verifyUrl, {
        clientDataJSON: bufferToB64(credential.response.clientDataJSON),
        attestationObject: bufferToB64(credential.response.attestationObject),
    });
}

/**
 * パスキーログインの共通フロー。
 * optionsUrl: options取得エンドポイント（例: /member/login-options.php）
 * verifyUrl: 検証エンドポイント（例: /member/login-verify.php）
 * optionsBody: optionsUrlへのPOST本文（例: {email}）
 */
async function getPasskey(optionsUrl, verifyUrl, optionsBody) {
    const { publicKey } = await postJson(optionsUrl, optionsBody);
    const credential = await navigator.credentials.get({ publicKey: toGetOptions(publicKey) });

    return postJson(verifyUrl, {
        credentialId: bufferToB64(credential.rawId),
        clientDataJSON: bufferToB64(credential.response.clientDataJSON),
        authenticatorData: bufferToB64(credential.response.authenticatorData),
        signature: bufferToB64(credential.response.signature),
    });
}
