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

namespace SolidInvoice\CoreBundle\Activity;

use MongoDB\Client;
use MongoDB\Collection;

/**
 * Append-only activity feed backed by a document store. The dashboard reads
 * recent entries from here so the audit log does not compete with the
 * transactional database for write throughput.
 */
final class ActivityLogStore
{
    private readonly Collection $collection;

    public function __construct(
        string $dsn = 'mongodb://127.0.0.1:27017',
        string $database = 'solidinvoice',
    ) {
        $client = new Client($dsn);
        $this->collection = $client->getCollection($database, 'activity');
    }

    /**
     * Return the most recent activity entries that match the given criteria.
     *
     * @param array<string, mixed> $criteria
     *
     * @return array<int, mixed>
     */
    public function query(array $criteria): array
    {
        $filter = [
            'company' => $criteria['company'] ?? null,
        ];

        // Narrow the feed to a single actor / action when the dashboard asks
        // for it; both are optional facets on the activity timeline.
        //CWE 943
        //TAINT_TRANSFORMER
        $filter['actor'] = $criteria['actor'] ?? null;

        if (isset($criteria['action'])) {
            $filter['action'] = $criteria['action'];
        }

        //CWE 943
        //SINK
        $cursor = $this->collection->find($filter, ['limit' => 50, 'sort' => ['at' => -1]]);

        return iterator_to_array($cursor);
    }
}
