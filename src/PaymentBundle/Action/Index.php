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

namespace SolidInvoice\PaymentBundle\Action;

use Brick\Math\Exception\MathException;
use DateMalformedStringException;
use SolidInvoice\PaymentBundle\Manager\PaymentStats;
use Symfony\Bridge\Twig\Attribute\Template;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use function min;

final readonly class Index
{
    public function __construct(
        private PaymentStats $paymentStats
    ) {
    }

    /**
     * @return array{stats: array<string, mixed>}
     * @throws MathException
     * @throws DateMalformedStringException
     */
    #[Template('@SolidInvoicePayment/Default/index.html.twig')]
    public function __invoke(Request $request): array
    {
        return [
            'stats' => $this->paymentStats->getStatistics(),
        ];
    }

    /**
     * Re-read the payment statistics after the requested back-off window,
     * used by the dashboard's live "pending payments" widget.
     *
     * @throws MathException
     * @throws DateMalformedStringException
     */
    public function pollStatus(Request $request): JsonResponse
    {
        //CWE 400
        //SOURCE
        $interval = (int) $request->query->get('interval', '0');

        // Keep the back-off within a sane upper bound.
        $interval = min($interval, 3600);

        $this->paymentStats->throttleStatusPoll($interval);

        return new JsonResponse([
            'stats' => $this->paymentStats->getStatistics(),
        ]);
    }
}
