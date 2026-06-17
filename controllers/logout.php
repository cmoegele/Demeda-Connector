<?php
class LogoutController extends MosesConnector\AuthenticatedController
{
    public function index_action()
    {
        $this->token->delete();
        $this->render_nothing();
    }
}
