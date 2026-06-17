<?php
namespace MosesConnector;

class AuthenticatedController extends \PluginController
{
    protected $token;

    public function before_filter(&$action, &$args)
    {
        parent::before_filter($action, $args);

        // No token in request
        $request_token = $this->detectToken();
        if (!$request_token) {
            throw new \AccessDeniedException();
        }

        // Invalid token
        $this->token = AuthToken::find($request_token);
        if (!$this->token) {
            throw new \AccessDeniedException();
        }

        // Expired token
        if ($this->token->expires < time()) {
            $this->token->delete();

            throw new \AccessDeniedException();
        }
    }

    private function detectToken()
    {
        // Token in url parameter?
        if ($token = \Request::get('token')) {
            return $token;
        }

        // Token in Authorization header?
        if (
            isset($_SERVER['HTTP_AUTHORIZATION'])
            && preg_match('/^Token (.+)$/', $_SERVER['HTTP_AUTHORIZATION'], $matched) === 1
        ) {
            return $matched[1];
        }

        // No token found
        return false;
    }
}
