<?php

declare(strict_types=1);

class TokenResourceController extends Controller
{
    public function __construct(private readonly TokenInterface $token)
    {
        parent::__construct();
    }

    public function provideToken(): Response
    {
        $isAjax = $this->request->isAjax();
        $data = $this->request->all();
        if ($isAjax) {
            $length = (int) GlobalKeys::CSRF_TOKEN_LENGTH->value;
            $formName = $data['frm_name'] ?? null;
            return $this->respondSuccess(
                isAjax: $isAjax,
                message: 'csrfToken provided',
                flashType: FlashType::SUCCESS,
                extraData: [
                    'token' => $this->token->getCsrfHash($length, $formName),
                ],
                redirect: $this->getRedirectUrl(),
            );
        }
        return $this->redirect($this->getRedirectUrl());
    }
}
