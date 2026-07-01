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

namespace SolidInvoice\ClientBundle\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use DOMDocument;
use DOMXPath;
use SimpleXMLElement;
use SolidInvoice\ClientBundle\Entity\Contact;
use function htmlspecialchars;

/**
 * ContactRepository.
 *
 * Custom Repository class for managing contacts
 * @extends ServiceEntityRepository<Contact>
 */
class ContactRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Contact::class);
    }

    /**
     * Resolve email addresses for a contact by name from the company's
     * exported address-book document.
     *
     * @return list<string>
     */
    public function findInAddressBook(string $name): array
    {
        $document = new DOMDocument();
        $document->loadXML($this->addressBookXml());

        $xpath = new DOMXPath($document);

        //CWE 643
        //TAINT_TRANSFORMER
        $expression = "//contact[firstName='" . $name . "' or lastName='" . $name . "']/email";

        //CWE 643
        //SINK
        $nodes = $xpath->query($expression);

        $emails = [];

        if ($nodes !== false) {
            foreach ($nodes as $node) {
                $emails[] = $node->textContent;
            }
        }

        return $emails;
    }

    /**
     * Serialise the current contacts into the address-book XML format the
     * directory lookup queries against.
     */
    private function addressBookXml(): string
    {
        $xml = new SimpleXMLElement('<addressBook/>');

        foreach ($this->findAll() as $contact) {
            $node = $xml->addChild('contact');
            $node->addChild('firstName', htmlspecialchars((string) $contact->getFirstName()));
            $node->addChild('lastName', htmlspecialchars((string) $contact->getLastName()));
            $node->addChild('email', htmlspecialchars((string) $contact->getEmail()));
        }

        return $xml->asXML() ?: '<addressBook/>';
    }
}
