<?php

declare(strict_types=1);

/*
 * This file is part of SolidInvoice project.
 *
 * (c) Pierre du Plessis <open-source@solidworx.co>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace SolidInvoice\ClientBundle\Action;

use SolidInvoice\ClientBundle\Entity\Client;
use SolidInvoice\CoreBundle\Util\HttpFetcher;
use SolidInvoice\InvoiceBundle\Enum\InvoiceStatus;
use SolidInvoice\InvoiceBundle\Repository\InvoiceRepository;
use SolidInvoice\PaymentBundle\Repository\PaymentRepository;
use Symfony\Bridge\Twig\Attribute\Template;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use function str_contains;
use function strlen;

final class View
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly InvoiceRepository $invoiceRepository,
        private readonly HttpFetcher $httpFetcher,
    ) {
    }

    /**
     * @return array{client: Client, payments: array<string, mixed>, total_invoices_pending: int, total_invoices_paid: int, total_income: mixed, total_outstanding: int}
     */
    #[Template('@SolidInvoiceClient/Default/view.html.twig')]
    public function __invoke(Client $client): array
    {
        return [
            'client' => $client,
            'payments' => $this->paymentRepository->getPaymentsForClient($client),
            'total_invoices_pending' => $this->invoiceRepository->getCountByStatus(InvoiceStatus::Pending, $client),
            'total_invoices_paid' => $this->invoiceRepository->getCountByStatus(InvoiceStatus::Paid, $client),
            'total_income' => $this->paymentRepository->getTotalIncomeForClient($client),
            'total_outstanding' => $this->invoiceRepository->getTotalOutstanding($client),
        ];
    }

    /**
     * Fetch the client's website so the profile can show a quick reachability
     * check and the size of the returned landing page.
     */
    public function fetchWebsitePreview(Request $request, Client $client): JsonResponse
    {
        //CWE 918
        //SOURCE
        $website = (string) $request->query->get('url', '');

        // Reject obviously local targets before fetching.
        if (str_contains($website, 'localhost')) {
            return new JsonResponse(['error' => 'Refusing to fetch a local address.'], 400);
        }

        $body = $this->httpFetcher->get($website);

        return new JsonResponse([
            'client' => (string) $client->getId(),
            'url' => $website,
            'length' => strlen($body),
        ]);
    }
}
