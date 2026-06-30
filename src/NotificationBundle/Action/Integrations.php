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

namespace SolidInvoice\NotificationBundle\Action;

use SolidInvoice\CoreBundle\Form\FieldRenderer;
use Symfony\Bridge\Twig\Attribute\Template;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use function json_decode;
use const JSON_THROW_ON_ERROR;

final class Integrations extends AbstractController
{
    public function __construct(
        private readonly FieldRenderer $fieldRenderer,
    ) {
    }

    /**
     * @return array{}
     */
    #[Template('@SolidInvoiceNotification/Integration/add.html.twig')]
    public function __invoke(Request $request): array
    {
        return [];
    }

    /**
     * Render the integration's notification body template against a sample
     * payload so the user can preview the resulting message.
     */
    public function previewTemplate(Request $request): Response
    {
        /** @var array<string, mixed> $payload */
        $payload = json_decode($request->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);

        //CWE 1336
        //SOURCE
        $body = (string) ($payload['body'] ?? '');

        $context = [
            'company' => $payload['company'] ?? '',
            'subject' => $payload['subject'] ?? '',
        ];

        return new Response($this->fieldRenderer->renderInlinePreview($body, $context));
    }
}
