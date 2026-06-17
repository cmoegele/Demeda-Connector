<?php
class LoginController extends PluginController
{
    public function index_action()
    {
        if (empty($_SERVER['PHP_AUTH_USER']) || empty($_SERVER['PHP_AUTH_PW'])) {
            return $this->fail('Missing authentication credentials');
        }

        $user = MosesConnector\User::findOneBySQL(
            'username = ? AND password = ?',
            [$_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW']]
        );

        if (!$user) {
            return $this->fail('Invalid credentials');
        }

        $token = MosesConnector\AuthToken::create([
            'user_id' => $user->id,
            'expires' => strtotime('+24 hours'),
        ]);

        $this->render_json([
            'accessToken' => $token->id,
            'expirationDate' => date('Y-m-d\TH:i:s', $token->expires),
        ]);
    }

    private function fail($reason)
    {
        $this->set_status(401);
        $this->response->add_header(
            'www-authenticate',
            'Digest realm="Moses Connector"'
        );
        $this->render_json([
            'error' => $reason,
        ]);
    }
}
