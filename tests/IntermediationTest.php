<?php

declare(strict_types=1);

namespace Twila\Credicarro\Tests;

use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Twila\Credicarro\Errors\CredicarroApiException;
use Twila\Credicarro\Errors\CredicarroBusinessRuleException;
use Twila\Credicarro\Errors\CredicarroValidationException;
use Twila\Credicarro\Proposals\ActionOwner;
use Twila\Credicarro\Proposals\BiometryStatus;
use Twila\Credicarro\Proposals\DepositAccountType;
use Twila\Credicarro\Proposals\DocumentStatus;
use Twila\Credicarro\Proposals\DocumentType;
use Twila\Credicarro\Proposals\PendingActionKind;
use Twila\Credicarro\Proposals\ProposalDetails;
use Twila\Credicarro\Proposals\ProposalParticipant;
use Twila\Credicarro\Proposals\ProposalSellerState;
use Twila\Credicarro\Proposals\ProposalStep;
use Twila\Credicarro\Proposals\SellerCompany;
use Twila\Credicarro\Proposals\SellerDecision;
use Twila\Credicarro\Proposals\SellerDepositAccount;
use Twila\Credicarro\Proposals\SellerDetails;
use Twila\Credicarro\Proposals\SellerNotificationRequest;
use Twila\Credicarro\Proposals\SellerPersonType;
use Twila\Credicarro\Webhooks\CredicarroWebhookEvent;
use Twila\Credicarro\Webhooks\ProposalEventReason;

final class IntermediationTest extends TestCase
{
    private const ID = TestClientFactory::UUID;

    private const SELLER_WIRE = [
        'cnpj' => '11222333000181',
        'tipo_pessoa' => 'JURIDICA',
        'decisao' => 'ACEITO',
        'data_decisao' => '2026-10-12T15:10:00-03:00',
        'status_ativo' => [
            'enum_etapa' => 14,
            'etapa' => 'DADOS_EMPRESA',
            'enum_situacao' => 1,
            'situacao' => 'AGUARDANDO_ENVIO',
            'enum_responsavel_acao' => 2,
            'responsavel_acao' => 'INTEGRADOR',
        ],
        'etapas_concluidas' => [
            ['enum_etapa' => 13, 'etapa' => 'ACEITE_VENDEDOR', 'data' => '2026-10-12T15:10:00-03:00'],
        ],
        'documentos' => [
            ['enum_tipo' => 11, 'tipo' => 'CARTAO_CNPJ', 'enum_status' => 1, 'status' => 'VALIDO'],
        ],
        'empresa' => [
            'razao_social' => 'Loja Exemplo LTDA',
            'nome_fantasia' => 'Loja Exemplo',
            'cnpj' => '11222333000181',
            'data_abertura' => '2020-01-01',
        ],
    ];

    /**
     * @param array<string, mixed> $participants
     */
    private function fetch(array $participants): ProposalDetails
    {
        $wire = array_merge([
            'id_proposta' => self::ID,
            'numero' => 1,
            'id_simulacao' => self::ID,
            'enum_status' => 2,
            'status' => 'APROVADA',
            'tipo' => 'Financing',
            'data_criacao' => '2026-10-12T14:05:08-03:00',
            'intermediacao' => true,
        ], $participants);

        $h = TestClientFactory::harness([TestClientFactory::json(200, $wire)]);

        return $h->client->proposals->get(self::ID);
    }

    /**
     * @param array<string, mixed> $extra
     * @return array<string, mixed>
     */
    private static function participant(int $step, string $stepName, int $owner, array $extra = []): array
    {
        return array_merge([
            'cpf' => '98765432100',
            'status_ativo' => [
                'enum_etapa' => $step,
                'etapa' => $stepName,
                'enum_situacao' => 1,
                'situacao' => 'AGUARDANDO_ENVIO',
                'enum_responsavel_acao' => $owner,
                'responsavel_acao' => 'X',
            ],
            'etapas_concluidas' => [],
            'documentos' => [],
        ], $extra);
    }

    public function testRequestSellerNotificationPostsBodyAndAccepts202(): void
    {
        $h = TestClientFactory::harness([new Response(202)]);

        $h->client->proposals->requestSellerNotification(
            self::ID,
            new SellerNotificationRequest(SellerPersonType::INDIVIDUAL, 'vendedor@exemplo.com', '+55 (11) 99999-9999')
        );

        $request = $h->lastApiRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame(
            '/integration/v2/proposal/' . self::ID . '/seller/notification',
            $request->getUri()->getPath()
        );
        self::assertSame(
            ['tipo_pessoa' => 'FISICA', 'email' => 'vendedor@exemplo.com', 'celular' => '+55 (11) 99999-9999'],
            TestClientFactory::bodyOf($request)
        );
        self::assertFalse($request->hasHeader('Idempotency-Key'));
    }

    public function testSendSellerIndividualSendsOnlyTheCpf(): void
    {
        $h = TestClientFactory::harness([new Response(201)]);

        $h->client->proposals->sendSeller(
            self::ID,
            SellerDetails::individual('Maria da Silva', '98765432100', 'vendedor@exemplo.com', '+55 (11) 99999-9999')
        );

        $request = $h->lastApiRequest();
        self::assertSame('/integration/v2/proposal/' . self::ID . '/seller', $request->getUri()->getPath());
        self::assertSame([
            'tipo_pessoa' => 'FISICA',
            'nome' => 'Maria da Silva',
            'cpf' => '98765432100',
            'email' => 'vendedor@exemplo.com',
            'celular' => '+55 (11) 99999-9999',
        ], TestClientFactory::bodyOf($request));
        self::assertFalse($request->hasHeader('Idempotency-Key'));
    }

    public function testSendSellerCompanySendsOnlyTheCnpj(): void
    {
        $h = TestClientFactory::harness([new Response(201)]);

        $h->client->proposals->sendSeller(
            self::ID,
            SellerDetails::company('Loja Exemplo LTDA', '11222333000181', 'contato@exemplo.com', '+55 (11) 99999-9999')
        );

        $body = TestClientFactory::bodyOf($h->lastApiRequest());
        self::assertSame('JURIDICA', $body['tipo_pessoa']);
        self::assertSame('11222333000181', $body['cnpj']);
        self::assertArrayNotHasKey('cpf', $body);
    }

    public function testSendSellerRequiresTheDocumentOfThePersonTypeLocally(): void
    {
        $h = TestClientFactory::harness([]);

        try {
            $h->client->proposals->sendSeller(
                self::ID,
                new SellerDetails(SellerPersonType::COMPANY, 'Loja', 'a@b.com', '+55 (11) 99999-9999', '98765432100')
            );
            self::fail('Esperava CredicarroValidationException.');
        } catch (CredicarroValidationException $e) {
            self::assertSame('Validation.Field.Required', $e->getErrorCode());
            self::assertSame([], $h->apiRequests());
        }
    }

    public function testUnknownPersonTypeIsRejectedLocally(): void
    {
        $h = TestClientFactory::harness([]);

        $this->expectException(CredicarroValidationException::class);
        $h->client->proposals->requestSellerNotification(
            self::ID,
            new SellerNotificationRequest('OUTRO', 'vendedor@exemplo.com', '+55 (11) 99999-9999')
        );
    }

    public function testSendSellerDecisionPostsDecision(): void
    {
        $h = TestClientFactory::harness([new Response(204)]);

        $h->client->proposals->sendSellerDecision(self::ID, SellerDecision::ACCEPTED);

        $request = $h->lastApiRequest();
        self::assertSame('/integration/v2/proposal/' . self::ID . '/seller/decision', $request->getUri()->getPath());
        self::assertSame(['decisao' => 'ACEITO'], TestClientFactory::bodyOf($request));
    }

    public function testSendSellerDecisionRejectsInformedLocally(): void
    {
        $h = TestClientFactory::harness([]);

        $this->expectException(CredicarroValidationException::class);
        $h->client->proposals->sendSellerDecision(self::ID, SellerDecision::INFORMED);
    }

    public function testSendSellerDecisionSurfacesSelfManagedRule(): void
    {
        $h = TestClientFactory::harness([
            TestClientFactory::json(422, ['tipo' => 'Seller.Integration.DecisionOnlySelfManaged']),
        ]);

        try {
            $h->client->proposals->sendSellerDecision(self::ID, SellerDecision::REJECTED);
            self::fail('Esperava CredicarroBusinessRuleException.');
        } catch (CredicarroBusinessRuleException $e) {
            self::assertSame('Seller.Integration.DecisionOnlySelfManaged', $e->getErrorCode());
        }
    }

    public function testSendSellerDepositAccountPostsBodyAndIsRetried(): void
    {
        $h = TestClientFactory::harness([TestClientFactory::json(503, []), new Response(204)]);

        $h->client->proposals->sendSellerDepositAccount(
            self::ID,
            new SellerDepositAccount('11222333000181', '001', '1234', '5', '123456', '7', DepositAccountType::CHECKING)
        );

        $requests = $h->apiRequests();
        self::assertCount(2, $requests);
        self::assertSame(
            '/integration/v2/proposal/' . self::ID . '/seller/deposit-account',
            $requests[1]->getUri()->getPath()
        );
        self::assertSame([
            'documentoTitular' => '11222333000181',
            'codigoBanco' => '001',
            'agencia' => '1234',
            'digitoAgencia' => '5',
            'conta' => '123456',
            'digitoConta' => '7',
            'tipoConta' => 'CORRENTE',
        ], TestClientFactory::bodyOf($requests[1]));
        self::assertFalse($requests[1]->hasHeader('Idempotency-Key'));
    }

    public function testSendSellerCompanyPostsBody(): void
    {
        $h = TestClientFactory::harness([new Response(204)]);

        $h->client->proposals->sendSellerCompany(self::ID, new SellerCompany(
            'Loja Exemplo LTDA',
            'Loja Exemplo',
            '11222333000181',
            'contato@exemplo.com',
            '+55 (11) 99999-9999',
            '2020-01-01'
        ));

        $request = $h->lastApiRequest();
        self::assertSame('/integration/v2/proposal/' . self::ID . '/seller/company', $request->getUri()->getPath());
        self::assertSame([
            'razao_social' => 'Loja Exemplo LTDA',
            'nome_fantasia' => 'Loja Exemplo',
            'cnpj' => '11222333000181',
            'email' => 'contato@exemplo.com',
            'telefone' => '+55 (11) 99999-9999',
            'data_abertura' => '2020-01-01',
        ], TestClientFactory::bodyOf($request));
    }

    /**
     * @return array<string, array{0: callable(\Twila\Credicarro\CredicarroClient): void}>
     */
    public static function notRetriedProvider(): array
    {
        return [
            'notification' => [static function ($c): void {
                $c->proposals->requestSellerNotification(
                    self::ID,
                    new SellerNotificationRequest(SellerPersonType::INDIVIDUAL, 'v@exemplo.com', '+55 (11) 99999-9999')
                );
            }],
            'seller' => [static function ($c): void {
                $c->proposals->sendSeller(
                    self::ID,
                    SellerDetails::individual('Maria', '98765432100', 'v@exemplo.com', '+55 (11) 99999-9999')
                );
            }],
            'decision' => [static function ($c): void {
                $c->proposals->sendSellerDecision(self::ID, SellerDecision::ACCEPTED);
            }],
            'company' => [static function ($c): void {
                $c->proposals->sendSellerCompany(
                    self::ID,
                    new SellerCompany('Loja', 'Loja', '11222333000181', 'a@b.com', '+55 (11) 99999-9999', '2020-01-01')
                );
            }],
        ];
    }

    /**
     * @dataProvider notRetriedProvider
     * @param callable(\Twila\Credicarro\CredicarroClient): void $call
     */
    public function testSellerStepRoutesWithoutReplaceSemanticsAreNotRetried(callable $call): void
    {
        $h = TestClientFactory::harness([TestClientFactory::json(503, []), new Response(204)]);

        try {
            $call($h->client);
            self::fail('Esperava CredicarroApiException.');
        } catch (CredicarroApiException $e) {
            self::assertSame(503, $e->getStatusCode());
        }

        self::assertCount(1, $h->apiRequests());
        self::assertFalse($h->lastApiRequest()->hasHeader('Idempotency-Key'));
    }

    public function testInvalidProposalIdIsRejectedLocally(): void
    {
        $h = TestClientFactory::harness([]);

        $this->expectException(CredicarroValidationException::class);
        $h->client->proposals->sendSellerDecision('nao-e-uuid', SellerDecision::ACCEPTED);
    }

    public function testGetMapsIntermediationAndCompanySeller(): void
    {
        $proposal = $this->fetch(['vendedor' => self::SELLER_WIRE]);

        self::assertTrue($proposal->isIntermediation);
        $seller = $proposal->seller;
        self::assertInstanceOf(ProposalSellerState::class, $seller);
        self::assertSame(SellerPersonType::COMPANY, $seller->personType);
        self::assertSame('11222333000181', $seller->cnpj);
        self::assertSame('11222333000181', $seller->document);
        self::assertSame(SellerDecision::ACCEPTED, $seller->decision);
        self::assertSame('2026-10-12T15:10:00-03:00', $seller->decisionDate);
        self::assertNull($seller->biometryLink);
        self::assertNotNull($seller->activeStep);
        self::assertSame(ProposalStep::COMPANY_DETAILS, $seller->activeStep->step);
        self::assertSame('DADOS_EMPRESA', $seller->activeStep->stepName);
        self::assertSame(ProposalStep::SELLER_ACCEPTANCE, $seller->completedSteps[0]->step);
        self::assertSame(DocumentType::CNPJ_CARD, $seller->documents[0]->type);
        self::assertSame(DocumentStatus::VALID, $seller->documents[0]->status);
        self::assertNotNull($seller->company);
        self::assertSame('Loja Exemplo LTDA', $seller->company->legalName);
        self::assertSame('Loja Exemplo', $seller->company->tradeName);
        self::assertSame('11222333000181', $seller->company->cnpj);
        self::assertSame('2020-01-01', $seller->company->openingDate);
    }

    public function testGetMapsIndividualSellerWithBiometryLink(): void
    {
        $proposal = $this->fetch(['vendedor' => self::participant(4, 'ANALISE_BIOMETRIA', 1, [
            'tipo_pessoa' => 'FISICA',
            'decisao' => 'ACEITO',
            'enum_biometria' => 1,
            'biometria' => 'SESSAO_CRIADA',
            'link_biometria' => 'https://onboarding.exemplo.com/sessao/def456',
        ])]);

        $seller = $proposal->seller;
        self::assertNotNull($seller);
        self::assertSame(SellerPersonType::INDIVIDUAL, $seller->personType);
        self::assertSame('98765432100', $seller->document);
        self::assertNull($seller->cnpj);
        self::assertSame(BiometryStatus::SESSION_CREATED, $seller->biometry);
        self::assertSame('https://onboarding.exemplo.com/sessao/def456', $seller->biometryLink);
        self::assertNull($seller->company);
        self::assertSame(ActionOwner::CUSTOMER, $seller->activeStep !== null ? $seller->activeStep->actionOwner : null);
    }

    public function testProposalWithoutSellerIsNotIntermediation(): void
    {
        $h = TestClientFactory::harness([TestClientFactory::json(200, [
            'id_proposta' => self::ID,
            'numero' => 1,
            'id_simulacao' => self::ID,
            'enum_status' => 1,
            'status' => 'EM_ANALISE',
            'tipo' => 'Financing',
            'data_criacao' => '2026-10-12T14:05:08-03:00',
        ])]);

        $proposal = $h->client->proposals->get(self::ID);

        self::assertFalse($proposal->isIntermediation);
        self::assertNull($proposal->seller);
    }

    public function testStoreInSellerNotificationStepAsksForTheSeller(): void
    {
        $actions = $this->fetch(['loja' => self::participant(3, 'NOTIFICACAO_VENDEDOR', 2)])->getPendingActions();

        self::assertCount(1, $actions);
        self::assertSame(ProposalParticipant::STORE, $actions[0]->participant);
        self::assertSame(ProposalStep::SELLER_NOTIFICATION, $actions[0]->step);
        self::assertSame(PendingActionKind::NOTIFY_SELLER, $actions[0]->kind);
    }

    public function testInformedSellerAwaitsTheDecision(): void
    {
        $actions = $this->fetch(['vendedor' => self::participant(13, 'ACEITE_VENDEDOR', 1, [
            'tipo_pessoa' => 'FISICA',
            'decisao' => 'INFORMADO',
        ])])->getPendingActions();

        self::assertCount(1, $actions);
        self::assertSame(ProposalParticipant::SELLER, $actions[0]->participant);
        self::assertSame(ProposalStep::SELLER_ACCEPTANCE, $actions[0]->step);
        self::assertSame(PendingActionKind::SEND_SELLER_DECISION, $actions[0]->kind);
    }

    public function testSellerDepositAccountStepUsesTheSellerRoute(): void
    {
        $actions = $this->fetch([
            'comprador' => self::participant(5, 'CONTA_RECEBIMENTO', 2),
            'vendedor' => self::participant(5, 'CONTA_RECEBIMENTO', 2, ['tipo_pessoa' => 'FISICA']),
        ])->getPendingActions();

        self::assertCount(2, $actions);
        self::assertSame(PendingActionKind::SEND_DEPOSIT_ACCOUNT, $actions[0]->kind);
        self::assertSame(PendingActionKind::SEND_SELLER_DEPOSIT_ACCOUNT, $actions[1]->kind);
    }

    public function testSellerDocumentsVehicleAndCompanySteps(): void
    {
        $documents = $this->fetch(['vendedor' => self::participant(6, 'ENVIO_DOCUMENTOS', 2, [
            'documentos' => [['enum_tipo' => 11, 'tipo' => 'CARTAO_CNPJ', 'enum_status' => 5, 'status' => 'PENDENTE']],
        ])])->getPendingActions();
        $vehicle = $this->fetch(['vendedor' => self::participant(8, 'DADOS_VEICULO', 2)])->getPendingActions();
        $company = $this->fetch(['vendedor' => self::SELLER_WIRE])->getPendingActions();

        self::assertSame(PendingActionKind::SEND_DOCUMENTS, $documents[0]->kind);
        self::assertSame([DocumentType::CNPJ_CARD], $documents[0]->documentTypes);
        self::assertSame(PendingActionKind::SEND_VEHICLE_DETAILS, $vehicle[0]->kind);
        self::assertSame(ProposalParticipant::SELLER, $company[0]->participant);
        self::assertSame(PendingActionKind::SEND_SELLER_COMPANY, $company[0]->kind);
    }

    public function testClosedProposalProducesNoSellerActions(): void
    {
        $actions = $this->fetch([
            'loja' => self::participant(3, 'NOTIFICACAO_VENDEDOR', 0),
            'vendedor' => self::participant(13, 'ACEITE_VENDEDOR', 0, ['decisao' => 'INFORMADO']),
        ])->getPendingActions();

        self::assertSame([], $actions);
    }

    public function testWebhookMapsSellerEventAndSellerState(): void
    {
        $event = CredicarroWebhookEvent::parseUnverified((string) json_encode([
            'id_proposta' => self::ID,
            'enum_status' => 2,
            'status' => 'APROVADA',
            'motivo_evento' => 'VENDEDOR_ACEITOU',
            'motivo_recusa' => null,
            'data_evento' => '2026-10-12T17:20:31.512+00:00',
            'comprador' => null,
            'loja' => null,
            'vendedor' => self::SELLER_WIRE,
        ]));

        self::assertSame(ProposalEventReason::SELLER_ACCEPTED, $event->eventReason);
        self::assertInstanceOf(ProposalSellerState::class, $event->seller);
        self::assertSame(SellerDecision::ACCEPTED, $event->seller->decision);
        self::assertNotNull($event->seller->company);
        self::assertSame(
            ProposalEventReason::SELLER_REJECTED,
            ProposalEventReason::fromWireName('VENDEDOR_RECUSOU')
        );
    }

    public function testSellerDataIsMaskedInDumps(): void
    {
        $seller = SellerDetails::individual('Maria', '98765432100', 'v@exemplo.com', '+55 (11) 99999-9999');
        $account = new SellerDepositAccount(
            '98765432100',
            '001',
            '1234',
            '5',
            '123456',
            '7',
            DepositAccountType::CHECKING
        );

        $sellerDump = print_r($seller, true);
        $accountDump = print_r($account, true);

        self::assertStringNotContainsString('98765432100', $sellerDump);
        self::assertStringNotContainsString('v@exemplo.com', $sellerDump);
        self::assertStringNotContainsString('123456', $accountDump);
    }
}
