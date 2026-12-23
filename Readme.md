# Custom Contact

> **Thelia 3 (2.0.0)**: Twig templates for the back office, the front and the emails, `#[Route]` attributes instead of
> `routing.xml`, and a 404 on an unknown form code. **Breaking:** the Smarty loops and the OpenAPI controller of 1.0.x are removed.

This module allows you to create custom contact

## Installation

### Manually

* Copy the module into ```<thelia_root>/local/modules/``` directory and be sure that the name of the module is CustomContact.
* Activate it in your thelia administration panel

### Composer

Add it in your main thelia composer.json file

```
composer require thelia/custom-contact-module:~2.0
```

## Usage

To create a new custom contact form : 
go to ***your-site***/admin/module/CustomContact

Each form have : 
* a title
* a code
* a field configuration (look behind)
* the receiver email
* a return url (default : /default_success)

Example basic of field configuration (Json):

```
[
    {
        "label": "Nom",
        "required": false
    },
    {
        "label": "Prénom",
        "required": true
    }
]
```

## Version 2 (Thelia 3.4)

* The forms are listed in the module configuration screen and edited in `/admin/custom_contact`.
* The public form is `/custom_contact/<code>` (Twig templates in `templates/frontOffice/flexy/custom_contact/`).
* The Smarty loops `custom_contact_loop` and `custom_contact_field_loop` are gone.
* A hidden `_customer_email` field is a honeypot: a submission that fills it is ignored.
* Attachments are limited to PDF, JPG and PNG files of 5 MB at most each, 10 files and 10 MB in total.
