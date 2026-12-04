<?php

declare(strict_types=1);

namespace Twila\Credicarro\Proposals;

use Twila\Credicarro\Internal\Masking\MasksSensitiveData;

/**
 * Pedido de notificação do vendedor da intermediação pela Credicarro.
 */
final class SellerNotificationRequest
{
    use MasksSensitiveData;

    /** @var string um dos SellerPersonType::* (`tipo_pessoa`) */
    public $personType;

    /** @var string e-mail do vendedor, que recebe o convite (`email`) */
    public $email;

    /** @var string celular no formato `+55 (DD) 99999-9999` (`celular`) */
    public $phoneNumber;

    public function __construct(string $personType, string $email, string $phoneNumber)
    {
        $this->personType = $personType;
        $this->email = $email;
        $this->phoneNumber = $phoneNumber;
    }

    /**
     * @return array<string, string>
     */
    protected function sensitiveFields(): array
    {
        return [
            'email' => 'full',
            'phoneNumber' => 'full',
        ];
    }
}
