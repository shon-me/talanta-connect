<?php

namespace Database\Seeders;

use App\Models\LegalDocument;
use Illuminate\Database\Seeder;

class LegalDocumentSeeder extends Seeder
{
    public function run(): void
    {
        $documents = [
            [
                'slug' => 'about',
                'title' => 'About Talanta Connect',
                'content' => <<<'MARKDOWN'
Talanta Connect is a centralized platform designed to connect brands and creators for fast, transparent, and high-impact digital marketing collaborations.

## The problem we address

Brands and content creators often manage partnerships across scattered messages, emails, and informal agreements. That fragmentation can make it harder to find suitable partners, track campaign work, and coordinate payments.

## How Talanta Connect helps

- **Smart matching:** connect brands with creators whose niche, audience, and experience suit campaign goals.
- **Clearer workflows:** organize campaigns, proposals, deliverables, and collaboration progress in one place.
- **Trusted transactions:** support clear milestones and payment workflows between brands and creators.

## Our purpose

Talanta Connect aims to help formalize creator work and support decent work and economic growth, in line with the intent of UN Sustainable Development Goal 8.

The platform is a connection and workflow service. Each brand and creator remains responsible for the accuracy of their profile, their agreements, and the content or services they provide.
MARKDOWN,
            ],
            [
                'slug' => 'contact',
                'title' => 'Contact Talanta Connect',
                'content' => <<<'MARKDOWN'
## Governing company

TATUZI TECH SOLUTIONS

## Director

GERSHON NGETICH

## Email

[Email TATUZI TECH SOLUTIONS](mailto:ngetichgershon@gmail.com)
MARKDOWN,
            ],
            [
                'slug' => 'privacy-policy',
                'title' => 'Privacy Policy',
                'content' => <<<'MARKDOWN'
**Effective date:** 2 December 2026

This draft describes how Talanta Connect handles personal information when people use the platform. Before publication, replace the bracketed operator and contact details and have this policy reviewed for the laws that apply to the operating entity.

## Who operates the service

Talanta Connect is operated by **[insert the registered legal name and address of the operating entity]**. Privacy questions and requests can be sent to **[insert privacy contact email]**.

## Information we handle

Depending on how you use the platform, information may include:

- Account details such as name, email address, password hash, phone number, address, profile image, account status, and role.
- Brand and creator profile information, including biographies, categories, and information you choose to add.
- Campaigns, proposals, collaboration details, descriptions, budgets, amounts, currencies, due dates, and completion or approval states.
- Wallet balances, transaction amounts and statuses, payment or withdrawal method type and details you submit, and provider references needed to process or reconcile transactions.
- Authentication, session, and technical information needed to operate, secure, and troubleshoot the service. Hosting configuration may also create server or diagnostic logs.
- Your cookie preference, stored in your browser. The current app does not send this preference to the platform database.

Do not submit passwords, full card numbers, government identity numbers, or other sensitive information unless a specific feature asks for it and explains why.

## Why information is used

We use information to create and secure accounts, provide profiles and discovery, coordinate campaigns and proposals, support payment and withdrawal workflows, provide customer support, meet legal obligations, and protect the platform against misuse.

## Sharing and service providers

Information is available to the people and organizations who need it to use the service: for example, profile information is shown to support discovery and collaboration, and transaction details are used to support payment workflows. Infrastructure, email, and payment providers may process information on the operator's behalf. The operator should document the actual providers and applicable safeguards before launch.

We do not sell personal information. The app code currently has no analytics or advertising integration.

## Retention and security

Information is kept only for as long as needed for the purposes above, legitimate business records, dispute resolution, and legal requirements. The operator should set and publish concrete retention periods for accounts, financial records, and logs before launch.

We use access controls and technical safeguards appropriate to the service, but no online service can guarantee absolute security. Contact the privacy address above if you believe information has been exposed.

## Your choices and requests

Subject to applicable law, you may ask to access, correct, delete, or restrict use of your information, or raise an objection or complaint. Contact **[insert privacy contact email]**. We may need to verify your identity before acting on a request.

## Updates

This policy may be updated as the service changes. The current version and its last updated date are shown on this page.
MARKDOWN,
            ],
            [
                'slug' => 'terms-of-service',
                'title' => 'Terms of Service',
                'content' => <<<'MARKDOWN'
**Effective date:** 2 December 2026

These draft terms govern access to Talanta Connect. Before publication, replace the bracketed legal details and have the terms reviewed for the laws that apply to the operating entity.

## The service and operator

Talanta Connect provides tools for brands and creators to discover one another, organize campaigns and proposals, and coordinate collaboration and payment workflows. The service is operated by **[insert the registered legal name and address of the operating entity]**.

## Accounts

Provide accurate account and profile information, keep your sign-in details secure, and promptly update information that changes. You are responsible for activity carried out through your account. Do not impersonate another person or create an account you are not authorized to use.

## Using the platform

Use the platform lawfully and respectfully. Do not interfere with the service, attempt unauthorized access, upload malicious material, misuse another person's information, or post content that you do not have the right to use.

## Brand and creator relationships

Brands and creators are responsible for deciding whether to work together, agreeing on deliverables and deadlines, and ensuring that their content, advertising disclosures, and business practices comply with applicable requirements. Talanta Connect provides workflow tools and is not a party to agreements between users unless a separate written agreement says otherwise.

## Payments

Payment and withdrawal features depend on the methods, providers, and workflows made available in the service. Users must provide accurate payment details and are responsible for any applicable provider charges, taxes, and records. Do not submit payment credentials that the platform does not request. Any fees or payment-specific terms must be displayed before the relevant transaction.

## Suspension and ending access

We may restrict access when reasonably needed to protect users, investigate suspected misuse, comply with law, or maintain the service. You may stop using the service and request account handling through **[insert support contact email]**. This section should be aligned with the operator's account deletion and retention procedures before launch.

## Service availability and liability

The service is provided subject to applicable law. To the extent permitted by law, Talanta Connect does not guarantee uninterrupted availability or the results of a user relationship. Nothing in these terms limits a right or remedy that cannot legally be limited.

## Changes and governing law

We may update these terms and will publish the current version here. The governing law and dispute forum are **[insert the applicable jurisdiction and dispute forum after legal review]**.

## Contact

Questions about these terms can be sent to **[insert support contact email]**.
MARKDOWN,
            ],
            [
                'slug' => 'personal-data',
                'title' => 'Personal Data and Sensitive Information',
                'content' => <<<'MARKDOWN'
**Effective date:** 2 December 2026

This collection register is based on the fields currently implemented in Talanta Connect. The operator should review it whenever a new data field, integration, or workflow is introduced.

## Personal information currently represented in the application

- **Account and identity:** name, email, password hash, phone number, address, profile image, active status, and account role.
- **Brand and creator profiles:** biography, profile categories, and profile associations.
- **Campaign and collaboration records:** campaign title and description, budget, creator/brand associations, proposal description and amount, currency, due date, and workflow status.
- **Financial and payment records:** wallet currency and balance, transaction amount and currency, transaction type and status, payment/withdrawal method type and the user-submitted method details, and provider reference.
- **Authentication and operation:** email verification state, authentication tokens, session state, and technical or diagnostic logs according to the deployed hosting configuration.

## Potentially sensitive data

Payment or withdrawal method details and financial transaction records may be sensitive. The application stores method details in structured fields supplied by users; users should enter only details needed by the selected method. The current schema does not define fields for government identity numbers or full card numbers. If such data is later required, document the purpose, access controls, retention, and safeguards before collecting it.

## Purposes and access

Information is used to provide accounts, profiles, discovery, campaign and proposal workflows, payment operations, support, security, and legal recordkeeping. Users can see information made available for their interactions. Staff and administrators have access according to their platform roles and operational duties.

## Browser storage and cookies

The app uses browser local storage for the authentication token and cookie preference. The cookie preference is stored on the device and is not currently recorded in the application database. The app code currently has no analytics or advertising cookies.

## Retention and rights

Retention periods, deletion processes, responsible service providers, and the privacy contact must be set by the operating entity and reflected in the Privacy Policy. Requests to access, correct, or delete information should be directed to **[insert privacy contact email]**, subject to applicable legal and financial recordkeeping requirements.
MARKDOWN,
            ],
            [
                'slug' => 'cookie-policy',
                'title' => 'Cookie and Browser Storage Policy',
                'content' => <<<'MARKDOWN'
**Effective date:** 2 December 2026

Talanta Connect currently uses browser local storage for essential application functions: keeping the authentication token available between visits and remembering the cookie preference you select. These are browser storage entries and are not currently sent to the application database as cookie-consent records.

The application code currently has no analytics or advertising cookie integration. If optional cookies or similar tracking technologies are introduced, this policy and the consent choices will be updated before they are enabled.

You can clear browser storage through your browser settings. Clearing the authentication token may sign you out; clearing the preference will show the notice again.

For privacy questions, contact **[insert privacy contact email]**.
MARKDOWN,
            ],
        ];

        foreach ($documents as $document) {
            LegalDocument::query()->firstOrCreate(
                ['slug' => $document['slug']],
                ['title' => $document['title'], 'content' => $document['content']]
            );
        }
    }
}
