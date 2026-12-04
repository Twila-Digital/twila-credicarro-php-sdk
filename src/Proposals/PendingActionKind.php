<?php

declare(strict_types=1);

namespace Twila\Credicarro\Proposals;

/**
 * Ação que o integrador precisa executar (resultado de `ProposalDetails::getPendingActions()`).
 */
final class PendingActionKind
{
    /** Etapa `ENVIO_DOCUMENTOS` (6): `uploadDocument()` com os tipos `PENDING`. */
    public const SEND_DOCUMENTS = 'SendDocuments';

    /** Etapa `CORRECAO_DOCUMENTOS` (7): `uploadDocument()` com os tipos `INVALID`. */
    public const CORRECT_DOCUMENTS = 'CorrectDocuments';

    /** Etapa `DADOS_VEICULO` (8): `sendVehicleDetails()`. */
    public const SEND_VEHICLE_DETAILS = 'SendVehicleDetails';

    /** Etapa `CONTA_RECEBIMENTO` (5) do comprador: `sendDepositAccount()`. */
    public const SEND_DEPOSIT_ACCOUNT = 'SendDepositAccount';

    /** Etapa `NOTIFICACAO_VENDEDOR` (3) da loja: `requestSellerNotification()` ou `sendSeller()`. */
    public const NOTIFY_SELLER = 'NotifySeller';

    /**
     * Etapa `ACEITE_VENDEDOR` (13) do vendedor: `sendSellerDecision()` só na notificação própria; na notificação pela
     * Credicarro, aguarde o vendedor.
     */
    public const SEND_SELLER_DECISION = 'SendSellerDecision';

    /** Etapa `CONTA_RECEBIMENTO` (5) do vendedor: `sendSellerDepositAccount()`. */
    public const SEND_SELLER_DEPOSIT_ACCOUNT = 'SendSellerDepositAccount';

    /** Etapa `DADOS_EMPRESA` (14) do vendedor lojista: `sendSellerCompany()`. */
    public const SEND_SELLER_COMPANY = 'SendSellerCompany';

    private function __construct()
    {
    }
}
