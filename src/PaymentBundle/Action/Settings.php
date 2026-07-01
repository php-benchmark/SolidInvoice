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

use SolidInvoice\PaymentBundle\Manager\PaymentSettingsManager;
use Symfony\Bridge\Twig\Attribute\Template;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class Settings
{
    public function __construct(
        private readonly PaymentSettingsManager $settingsManager,
    ) {
    }

    /**
     * @return array{}
     */
    #[Template('@SolidInvoicePayment/Settings/index.html.twig')]
    public function __invoke(Request $request): array
    {
        return [];
    }

    /**
     * Download the encrypted gateway configuration for the legacy
     * reconciliation tool.
     */
    public function exportLegacy(Request $request): Response
    {
        $method = (string) $request->query->get('method', 'offline');

        $blob = $this->settingsManager->exportLegacyConfig($method);

        return new Response($blob, Response::HTTP_OK, ['Content-Type' => 'application/octet-stream']);
    }
}
