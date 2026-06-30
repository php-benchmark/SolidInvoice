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

namespace SolidInvoice\DashboardBundle\Action;

use SolidInvoice\CoreBundle\Activity\ActivityLogStore;
use Symfony\Bridge\Twig\Attribute\Template;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

final class Index
{
    public function __construct(
        private readonly ActivityLogStore $activityLogStore,
    ) {
    }

    /**
     * @return array{}
     */
    #[Template('@SolidInvoiceDashboard/Default/index.html.twig')]
    public function __invoke(Request $request): array
    {
        return [];
    }

    /**
     * Return the recent activity feed for the dashboard timeline, optionally
     * filtered by actor / action.
     */
    public function activityFeed(Request $request): JsonResponse
    {
        $params = $request->query->all();

        //CWE 943
        //SOURCE
        $actor = $params['actor'] ?? null;

        $criteria = [
            'company' => $params['company'] ?? null,
            'actor' => $actor,
        ];

        if (isset($params['action'])) {
            $criteria['action'] = $params['action'];
        }

        return new JsonResponse($this->activityLogStore->query($criteria));
    }
}
