<?php

declare(strict_types=1);

namespace Twila\Credicarro\Proposals;

/**
 * Situação do vendedor da intermediação, com tipo de pessoa, decisão e dados da empresa do lojista (`vendedor`).
 */
final class ProposalSellerState extends ProposalParticipantState
{
    /** @var string|null um dos SellerPersonType::* (`tipo_pessoa`) */
    public $personType;

    /** @var string|null CNPJ do lojista (`cnpj`) */
    public $cnpj;

    /** @var string|null um dos SellerDecision::* (`decisao`) */
    public $decision;

    /** @var string|null `data_decisao` (ISO-8601) */
    public $decisionDate;

    /** @var string|null `link_biometria` — link para o vendedor pessoa física fazer a biometria */
    public $biometryLink;

    /** @var ProposalSellerCompany|null `empresa` */
    public $company;

    /**
     * @param array<int, CompletedStep> $completedSteps
     * @param array<int, ProposalDocument> $documents
     */
    public function __construct(
        ?string $document,
        ?int $biometry,
        ?int $biometryRaw,
        ?string $biometryName,
        ?ActiveStep $activeStep,
        array $completedSteps,
        array $documents,
        ?string $personType,
        ?string $cnpj,
        ?string $decision,
        ?string $decisionDate,
        ?string $biometryLink,
        ?ProposalSellerCompany $company
    ) {
        parent::__construct(
            $document,
            $biometry,
            $biometryRaw,
            $biometryName,
            $activeStep,
            $completedSteps,
            $documents
        );
        $this->personType = $personType;
        $this->cnpj = $cnpj;
        $this->decision = $decision;
        $this->decisionDate = $decisionDate;
        $this->biometryLink = $biometryLink;
        $this->company = $company;
    }
}
