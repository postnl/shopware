<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO\Request;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\ContactDTO;

#[CoversClass(ContactDTO::class)]
class ContactDTOTest extends TestCase
{
    public function testGettersAndSetters(): void
    {
        $contact = new ContactDTO(
            firstName: 'John',
            lastName: 'Doe',
            email: 'john@example.com',
            languageCode: 'NL',
            phone: '0612345678',
            companyName: 'Company A'
        );

        $this->assertSame('John', $contact->getFirstName());
        $this->assertSame('Doe', $contact->getLastName());
        $this->assertSame('john@example.com', $contact->getEmail());
        $this->assertSame('NL', $contact->getLanguageCode());
        $this->assertSame('0612345678', $contact->getPhone());
        $this->assertSame('Company A', $contact->getCompanyName());

        $contact->setFirstName('Jane');
        $contact->setLastName('Smith');
        $contact->setEmail('jane@example.com');
        $contact->setLanguageCode('EN');
        $contact->setPhone('0687654321');
        $contact->setCompanyName('Company B');

        $this->assertSame('Jane', $contact->getFirstName());
        $this->assertSame('Smith', $contact->getLastName());
        $this->assertSame('jane@example.com', $contact->getEmail());
        $this->assertSame('EN', $contact->getLanguageCode());
        $this->assertSame('0687654321', $contact->getPhone());
        $this->assertSame('Company B', $contact->getCompanyName());
    }

    public function testDefaults(): void
    {
        $contact = new ContactDTO();

        $this->assertNull($contact->getFirstName());
        $this->assertNull($contact->getLastName());
        $this->assertNull($contact->getEmail());
        $this->assertNull($contact->getLanguageCode());
        $this->assertNull($contact->getPhone());
        $this->assertNull($contact->getCompanyName());
    }
}
