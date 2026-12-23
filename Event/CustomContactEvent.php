<?php

declare(strict_types=1);

namespace CustomContact\Event;

use CustomContact\Model\CustomContact;

class CustomContactEvent
{
    public const SUBMIT = 'custom_contact_event_submit_form';

    /**
     * @param array<string, mixed> $fields
     * @param array<string, mixed> $fileFields
     */
    public function __construct(
        private CustomContact $customContact,
        private array $fields,
        private array $fileFields,
    ) {
    }

    public function getCustomContact(): CustomContact
    {
        return $this->customContact;
    }

    public function setCustomContact(CustomContact $customContact): self
    {
        $this->customContact = $customContact;

        return $this;
    }

    /** @return array<string, mixed> */
    public function getFields(): array
    {
        return $this->fields;
    }

    /** @param array<string, mixed> $fields */
    public function setFields(array $fields): self
    {
        $this->fields = $fields;

        return $this;
    }

    /** @return array<string, mixed> */
    public function getFileFields(): array
    {
        return $this->fileFields;
    }

    /** @param array<string, mixed> $fileFields */
    public function setFileFields(array $fileFields): self
    {
        $this->fileFields = $fileFields;

        return $this;
    }
}
